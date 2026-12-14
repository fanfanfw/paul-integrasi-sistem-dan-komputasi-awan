<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About Cotton · Reservasi &amp; stok</title>
    <link rel="stylesheet" href="/workbench.css">
    <script type="module" src="/workbench.js"></script>
</head>
<body data-inventory-port="{{ config('workbench.inventory_port') }}" data-jubelio-port="{{ config('workbench.jubelio_port') }}">
    <a class="skip" href="#content">Langsung ke konten</a>
    <header class="site-header">
        <div class="site-header-inner">
            <a href="#pos" class="brand">About Cotton <span>Reservasi &amp; stok</span></a>
            <div class="account" id="account" hidden>
                <span id="account-name"></span>
                <button type="button" id="logout" class="secondary">Keluar</button>
            </div>
        </div>
    </header>
    <div class="workspace">
        <nav aria-label="Menu utama" id="menu" hidden>
            <a href="#pos">POS keep</a>
            <a href="#milik" data-role="staf">Keep saya</a>
            <a href="#buku" data-role="admin">Buku reservasi</a>
            <a href="#stok" data-role="admin">Stok gudang</a>
            <a href="#sinkron" data-role="admin">Log Jubelio</a>
        </nav>
        <main id="content" tabindex="-1">
            <div id="message" class="notice" role="status" hidden></div>
            <div id="error" class="notice danger" role="alert" hidden></div>
            <noscript>Aktifkan JavaScript untuk masuk dan menggunakan layanan About Cotton.</noscript>

            <section data-view="login" class="signin" hidden>
                <div class="signin-intro">
                    <h1>Masuk ke ruang kerja</h1>
                    <p>Catat barang yang di-keep, pantau reservasi, dan lihat posisi stok Gudang A dan B.</p>
                </div>
                <form id="login" class="form-stack">
                    <label>Email akun <input name="email" required autocomplete="username" maxlength="255" autocapitalize="none" spellcheck="false"></label>
                    <label>Password <input name="password" type="password" required autocomplete="current-password" maxlength="72"></label>
                    <button>Masuk</button>
                </form>
            </section>

            <section data-view="pos" hidden>
                <h1>POS keep</h1>
                <p class="intro">Simpan barang untuk reseller. Unit yang di-keep akan mengurangi stok siap jual.</p>
                <form id="keep" class="pos-form">
                    <div class="form-stack">
                        <label>Produk <select name="sku" required id="product-select"><option value="">Memuat produk…</option></select></label>
                        <label>Jumlah unit <input name="qty" type="number" min="1" max="1000000" value="1" required></label>
                        <label>Nama reseller <input name="reseller_name" required maxlength="120" autocomplete="off"></label>
                    </div>
                    <div class="ticket">
                        <h2>Ringkasan keep</h2>
                        <dl>
                            <div><dt>Stok siap jual</dt><dd id="available">—</dd></div>
                            <div><dt>Harga satuan</dt><dd id="unit-price">—</dd></div>
                            <div class="total"><dt>Total</dt><dd id="total">—</dd></div>
                        </dl>
                        <button id="save-keep">Simpan keep</button>
                        <a id="created-detail" hidden>Lihat detail keep</a>
                    </div>
                </form>
            </section>

            <section data-view="history" hidden>
                <h1 id="history-title">Buku reservasi</h1>
                <p class="intro" id="history-intro">Lihat keep dan statusnya berdasarkan tanggal pencatatan (UTC).</p>
                <form id="filter" class="toolbar">
                    <label>Dari tanggal <input name="from" type="date"></label>
                    <label>Sampai tanggal <input name="to" type="date"></label>
                    <button>Saring</button>
                    <button type="button" class="secondary" id="reset-filter">Hapus filter</button>
                </form>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar reservasi">
                    <table>
                        <thead><tr><th scope="col">Keep</th><th scope="col">Reseller / SKU</th><th scope="col">Unit</th><th scope="col">Tanggal (UTC)</th><th scope="col">Status</th></tr></thead>
                        <tbody id="reservations"></tbody>
                    </table>
                </div>
            </section>

            <section data-view="detail" hidden>
                <a id="back-history" href="#buku">Kembali ke daftar keep</a>
                <h1 id="detail-title">Detail keep</h1>
                <dl class="facts" id="detail"></dl>
                <div id="detail-actions" class="toolbar" data-role="admin" hidden>
                    <button type="button" data-action="pay">Tandai dibayar</button>
                    <button type="button" data-action="cancel" class="secondary">Batalkan keep</button>
                </div>
            </section>

            <section data-view="stock" hidden>
                <h1>Stok gudang</h1>
                <p class="intro">Bandingkan saldo fisik A/B dan stok siap jual setelah dikurangi keep.</p>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Saldo gudang">
                    <table>
                        <thead><tr><th scope="col">SKU</th><th scope="col">Produk</th><th scope="col">Gudang A / Min.</th><th scope="col">Gudang B</th><th scope="col">Keep</th><th scope="col">Siap jual</th><th scope="col">Tindakan</th></tr></thead>
                        <tbody id="warehouse"></tbody>
                    </table>
                </div>
                <div class="stock-actions">
                    <form id="transfer" class="form-stack">
                        <h2>Mutasi gudang</h2>
                        <label>Produk <select name="sku" required id="transfer-product"></select></label>
                        <div class="two">
                            <label>Arah <select name="direction"><option value="AB">Gudang A ke B</option><option value="BA">Gudang B ke A</option></select></label>
                            <label>Jumlah unit <input name="qty" type="number" min="1" max="1000000" required></label>
                        </div>
                        <button>Simpan mutasi</button>
                    </form>
                    <form id="product" class="form-stack">
                        <h2 id="product-title">Tambah produk</h2>
                        <label>SKU <input name="sku" required maxlength="64" pattern="[A-Z0-9][A-Z0-9_\-]*"></label>
                        <label>Nama produk <input name="name" required maxlength="120"></label>
                        <div class="two">
                            <label>Ukuran <input name="size" required maxlength="10"></label>
                            <label>Harga (Rp) <input name="price" type="number" min="0" max="1000000000" required></label>
                        </div>
                        <div class="two" id="initial-stock">
                            <label>Saldo awal A <input name="stock_a" type="number" min="0" max="1000000" value="0" required></label>
                            <label>Saldo awal B <input name="stock_b" type="number" min="0" max="1000000" value="0" required></label>
                        </div>
                        <label>Batas minimum A <input name="min_stock_a" type="number" min="0" max="1000000" value="0" required></label>
                        <div class="toolbar">
                            <button>Simpan produk</button>
                            <button type="button" class="secondary" id="reset-product" hidden>Batal edit</button>
                        </div>
                    </form>
                </div>
            </section>

            <section data-view="sync" hidden>
                <h1>Log Jubelio</h1>
                <p class="intro">Saldo jual yang diterima simulator Jubelio/Shopee. Waktu ditampilkan dalam UTC.</p>
                <button type="button" class="secondary" id="refresh-sync">Muat ulang log</button>
                <h2>Stok jual terakhir</h2>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Stok simulator">
                    <table>
                        <thead><tr><th scope="col">SKU</th><th scope="col">Siap jual</th><th scope="col">Diperbarui (UTC)</th></tr></thead>
                        <tbody id="sync-stocks"></tbody>
                    </table>
                </div>
                <h2>30 pembaruan terakhir</h2>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Riwayat sinkronisasi">
                    <table>
                        <thead><tr><th scope="col">SKU</th><th scope="col">Siap jual</th><th scope="col">Waktu sinkron (UTC)</th></tr></thead>
                        <tbody id="sync-logs"></tbody>
                    </table>
                </div>
            </section>
            <section data-view="denied" hidden>
                <h1>Akses ditolak</h1>
                <p>Halaman ini hanya tersedia untuk admin.</p>
                <a href="#pos">Kembali ke POS keep</a>
            </section>
        </main>
    </div>
</body>
</html>
