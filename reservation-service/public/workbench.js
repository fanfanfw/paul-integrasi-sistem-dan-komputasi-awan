const byId = id => document.getElementById(id);
const keepForm = byId('keep');
const productForm = byId('product');
const filterForm = byId('filter');
const tokenKey = 'about-cotton-token';
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const utc = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' });
const statuses = { reserved: 'Di-keep', paid: 'Dibayar', cancelled: 'Dibatalkan', expired: 'Kedaluwarsa' };
let user;
let products = [];
let detailId;
let editingSku;

function serviceOrigin(port) {
    const address = new URL(location.origin);
    address.port = port;
    return address.origin;
}

const inventory = serviceOrigin(document.body.dataset.inventoryPort);
const jubelio = serviceOrigin(document.body.dataset.jubelioPort);

async function api(path, { origin = '', method = 'GET', body, publicRequest = false } = {}) {
    const headers = { Accept: 'application/json' };
    const token = sessionStorage.getItem(tokenKey);
    if (!publicRequest && token) headers.Authorization = `Bearer ${token}`;
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    const response = await fetch(`${origin}/api${path}`, {
        method, headers, body: body === undefined ? undefined : JSON.stringify(body),
        credentials: 'omit', cache: 'no-store',
    });
    const result = response.status === 204 ? null : await response.json().catch(() => ({}));
    if (!publicRequest && token !== sessionStorage.getItem(tokenKey)) {
        throw new DOMException('Sesi sudah berubah.', 'AbortError');
    }
    if (!response.ok) {
        throw Object.assign(new Error(result.detail || `Layanan mengembalikan HTTP ${response.status}.`), {
            status: response.status, sessionFailed: !publicRequest && response.status === 401,
        });
    }
    return result;
}

function notice(id, text = '') {
    const element = byId(id);
    element.textContent = text;
    element.hidden = !text;
}

function clearNotices() {
    notice('message');
    notice('error');
}

function show(view, nav = view) {
    for (const panel of document.querySelectorAll('[data-view]')) panel.hidden = panel.dataset.view !== view;
    byId('menu').hidden = !user;
    byId('account').hidden = !user;
    byId('account-name').textContent = user ? `${user.name} · ${user.role.toUpperCase()}` : '';
    for (const link of byId('menu').querySelectorAll('a')) {
        if (link.dataset.role) link.hidden = user?.role !== link.dataset.role;
        if (link.hash === `#${nav}`) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    }
}

function endSession() {
    sessionStorage.removeItem(tokenKey);
    user = null;
    products = [];
    detailId = null;
    for (const id of ['reservations', 'detail', 'warehouse', 'sync-stocks', 'sync-logs']) byId(id).replaceChildren();
    for (const form of [keepForm, filterForm, byId('transfer')]) form.reset();
    for (const id of ['product-select', 'transfer-product']) selectProducts(id);
    editProduct();
    byId('created-detail').hidden = true;
    byId('detail-actions').hidden = true;
    clearNotices();
    history.replaceState(null, '', '#login');
    show('login');
    byId('login').elements.email.focus();
}

function handleError(error) {
    if (error.name === 'AbortError') return;
    if (error.sessionFailed) {
        endSession();
        notice('error', `401 · ${error.message}`);
    } else if (error.status === 403) {
        notice('error', `403 · ${error.message}`);
    } else if (error.status === 409 && error.message === 'Stok tidak cukup') {
        notice('error', 'Stok tidak cukup. Kurangi jumlah unit atau pilih produk lain.');
    } else {
        notice('error', error instanceof TypeError ? 'Tidak dapat menghubungi layanan. Periksa koneksi dan coba lagi.' : error.message);
    }
}

function go(view) {
    if (location.hash === `#${view}`) void renderRoute();
    else location.hash = view;
}

function submit(id, action) {
    const form = byId(id);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter || form.querySelector('button');
        button.disabled = true;
        clearNotices();
        try {
            await action(form, Object.fromEntries(new FormData(form)));
        } catch (error) {
            handleError(error);
        } finally {
            button.disabled = false;
        }
    });
}

function rows(id, records, columns, mapper, empty) {
    const body = byId(id);
    body.replaceChildren();
    for (const record of records) {
        const tr = body.insertRow();
        for (const value of mapper(record)) tr.insertCell().append(value);
    }
    if (!records.length) {
        const cell = body.insertRow().insertCell();
        cell.colSpan = columns;
        cell.textContent = empty;
    }
}

function statusLabel(value) {
    const label = document.createElement('span');
    label.className = 'status';
    label.dataset.state = value;
    label.textContent = statuses[value] || value;
    return label;
}

function detailLink(id) {
    const link = document.createElement('a');
    link.href = `#detail/${id}`;
    link.textContent = `#${id}`;
    link.setAttribute('aria-label', `Lihat detail keep ${id}`);
    return link;
}

function selectProducts(id) {
    const select = byId(id);
    const previous = select.value;
    select.replaceChildren(new Option(products.length ? 'Pilih produk' : 'Belum ada produk', ''));
    for (const product of products) select.add(new Option(`${product.sku} · ${product.name} (${product.size})`, product.sku));
    if (products.some(product => product.sku === previous)) select.value = previous;
}

function updateTotal() {
    const product = products.find(item => item.sku === keepForm.elements.sku.value);
    const quantity = keepForm.elements.qty.valueAsNumber;
    byId('available').textContent = product ? `${product.available} unit` : '—';
    byId('unit-price').textContent = product ? rupiah.format(product.price) : '—';
    byId('total').textContent = product && quantity > 0 ? rupiah.format(quantity * product.price) : '—';
}

async function loadPos() {
    products = await api('/products', { origin: inventory });
    selectProducts('product-select');
    updateTotal();
}

async function loadHistory(dates = {}) {
    const query = new URLSearchParams();
    for (const [name, value] of Object.entries(dates)) {
        if (value) query.set(name, value);
    }
    const records = await api(`/reservations${query.size ? `?${query}` : ''}`);
    rows('reservations', records, 5, keep => [
        detailLink(keep.id), `${keep.reseller_name} · ${keep.sku}`, keep.qty,
        utc.format(new Date(keep.created_at)), statusLabel(keep.status),
    ], 'Belum ada keep untuk rentang tanggal ini.');
}

function renderDetail(keep) {
    byId('detail-title').textContent = `Detail keep #${keep.id}`;
    const facts = [
        ['Reseller', keep.reseller_name], ['SKU', keep.sku], ['Jumlah', `${keep.qty} unit`],
        ['Status', statusLabel(keep.status)], ['Dicatat (UTC)', utc.format(new Date(keep.created_at))],
        ['Berlaku sampai (UTC)', utc.format(new Date(keep.expires_at))],
    ];
    const list = byId('detail');
    list.replaceChildren();
    for (const [name, value] of facts) {
        const row = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = name;
        description.append(value);
        row.append(term, description);
        list.append(row);
    }
    byId('detail-actions').hidden = !(user?.role === 'admin' && keep.status === 'reserved' && Date.parse(keep.expires_at) > Date.now());
}

function editProduct(product) {
    editingSku = product?.sku;
    productForm.reset();
    byId('product-title').textContent = product ? `Edit ${product.sku}` : 'Tambah produk';
    productForm.elements.sku.readOnly = Boolean(product);
    byId('initial-stock').hidden = Boolean(product);
    byId('reset-product').hidden = !product;
    for (const input of byId('initial-stock').querySelectorAll('input')) input.disabled = Boolean(product);
    if (product) {
        for (const key of ['sku', 'name', 'size', 'price', 'min_stock_a']) productForm.elements[key].value = product[key];
        productForm.elements.name.focus();
    }
}

async function loadWarehouse() {
    products = await api('/products', { origin: inventory });
    selectProducts('transfer-product');
    rows('warehouse', products, 7, product => {
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.className = 'secondary';
        edit.textContent = 'Edit';
        edit.setAttribute('aria-label', `Edit ${product.sku}`);
        edit.addEventListener('click', () => editProduct(product));
        const stockA = document.createElement('span');
        stockA.textContent = `${product.stock_a} / ${product.min_stock_a}`;
        if (product.stock_a < product.min_stock_a) {
            stockA.className = 'low';
            stockA.append(' · rendah');
        }
        return [product.sku, `${product.name} · ${product.size}`, stockA, product.stock_b, product.reserved_qty, product.available, edit];
    }, 'Belum ada produk. Tambahkan SKU untuk mulai mencatat stok.');
}

async function loadSync() {
    const data = await api('/sync-log', { origin: jubelio });
    rows('sync-stocks', data.stocks, 3, row => [row.sku, row.available, utc.format(new Date(row.updated_at))], 'Belum ada stok tersinkron.');
    rows('sync-logs', data.logs, 3, row => [row.sku, row.available, utc.format(new Date(row.created_at))], 'Belum ada pembaruan.');
}

async function renderRoute() {
    clearNotices();
    if (!user) {
        show('login');
        return;
    }
    let route = location.hash.slice(1);
    if (user.role !== 'admin' && ['buku', 'stok', 'sinkron'].includes(route)) {
        show('denied');
        notice('error', '403 · Akses ini hanya untuk admin.');
        return;
    }
    if (user.role === 'admin' && route === 'milik') {
        route = 'buku';
        history.replaceState(null, '', '#buku');
    }
    try {
        if (route === 'buku' || route === 'milik') {
            filterForm.reset();
            byId('history-title').textContent = route === 'buku' ? 'Buku reservasi' : 'Keep saya';
            show('history', route);
            rows('reservations', [], 5, null, 'Memuat keep…');
            await loadHistory();
        } else if (/^detail\/\d+$/.test(route)) {
            detailId = route.split('/')[1];
            byId('detail-title').textContent = 'Memuat detail keep…';
            byId('detail').replaceChildren();
            byId('detail-actions').hidden = true;
            const back = user.role === 'admin' ? 'buku' : 'milik';
            byId('back-history').href = `#${back}`;
            show('detail', back);
            await api(`/reservations/${detailId}`).then(renderDetail);
        } else if (route === 'stok') {
            show('stock', route);
            await loadWarehouse();
        } else if (route === 'sinkron') {
            show('sync', route);
            await loadSync();
        } else {
            show('pos');
            await loadPos();
        }
    } catch (error) {
        handleError(error);
    }
}

submit('login', async (form, body) => {
    const session = await api('/login', { method: 'POST', body, publicRequest: true });
    sessionStorage.setItem(tokenKey, session.access_token);
    user = session.user;
    form.reset();
    go('pos');
});

byId('logout').addEventListener('click', async event => {
    const button = event.currentTarget;
    button.disabled = true;
    clearNotices();
    try {
        await api('/logout', { method: 'POST' });
        endSession();
        notice('message', 'Anda sudah keluar.');
    } catch (error) {
        handleError(error);
    } finally {
        button.disabled = false;
    }
});

keepForm.addEventListener('input', updateTotal);
submit('keep', async (_, body) => {
    byId('created-detail').hidden = true;
    body.qty = Number(body.qty);
    const keep = await api('/reservations', { method: 'POST', body });
    notice('message', `Keep #${keep.id} disimpan. Stok jual diperbarui setelah event diproses.`);
    byId('created-detail').href = `#detail/${keep.id}`;
    byId('created-detail').hidden = false;
    keepForm.elements.reseller_name.value = '';
});

submit('filter', (_, formData) => loadHistory(formData));
byId('reset-filter').addEventListener('click', () => go(location.hash.slice(1)));
for (const button of byId('detail-actions').querySelectorAll('button')) {
    button.addEventListener('click', async () => {
        clearNotices();
        const buttons = byId('detail-actions').querySelectorAll('button');
        for (const action of buttons) action.disabled = true;
        try {
            const keep = await api(`/reservations/${detailId}/${button.dataset.action}`, { method: 'PATCH' });
            renderDetail(keep);
            notice('message', `Status keep #${keep.id}: ${statuses[keep.status]}.`);
        } catch (error) {
            handleError(error);
        } finally {
            for (const action of buttons) action.disabled = false;
        }
    });
}

submit('transfer', async (form, { sku, direction, qty }) => {
    const [from, to] = direction;
    await api('/transfers', { origin: inventory, method: 'POST', body: { sku, from, to, qty: Number(qty) } });
    notice('message', `Mutasi ${qty} unit ${sku} dari Gudang ${from} ke ${to} tersimpan.`);
    form.reset();
    await loadWarehouse();
});

submit('product', async (_, body) => {
    for (const key of ['price', 'min_stock_a', 'stock_a', 'stock_b']) {
        if (key in body) body[key] = Number(body[key]);
    }
    const path = editingSku ? `/products/${encodeURIComponent(editingSku)}` : '/products';
    const product = await api(path, { origin: inventory, method: editingSku ? 'PATCH' : 'POST', body });
    editProduct();
    notice('message', `Produk ${product.sku} tersimpan.`);
    await loadWarehouse();
});
byId('reset-product').addEventListener('click', () => editProduct());
byId('refresh-sync').addEventListener('click', () => go('sinkron'));

window.addEventListener('hashchange', () => {
    if (location.hash !== '#content') void renderRoute();
});

if (sessionStorage.getItem(tokenKey)) {
    try {
        user = await api('/me');
    } catch (error) {
        show('login');
        handleError(error);
    }
}
if (user) await renderRoute();
else if (byId('error').hidden) show('login');
