<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log sinkron stok · About Cotton</title>
    <style>
        body { font: 1rem/1.55 system-ui, sans-serif; color: #18342f; max-width: 54rem; margin: 3rem auto; padding: 0 1rem; }
        h1, h2 { line-height: 1.15; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
        th, td { padding: .6rem; text-align: left; border-bottom: 1px solid #c0d0cc; }
        th { background: #eaf5f2; }
    </style>
</head>
<body>
<main>
    <p>About Cotton · Simulator Jubelio/Shopee</p>
    <h1>Log sinkron stok</h1>
    <p>Segarkan halaman untuk melihat pembaruan dari Inventory. Waktu ditampilkan dalam UTC.</p>
    <h2>Stok jual terakhir</h2>
    <table>
        <thead><tr><th scope="col">SKU</th><th scope="col">Tersedia</th><th scope="col">Diperbarui</th></tr></thead>
        <tbody>
        @forelse ($stocks as $stock)
            <tr><td>{{ $stock->sku }}</td><td>{{ $stock->available }}</td><td>{{ $stock->updated_at }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada stok tersinkron.</td></tr>
        @endforelse
        </tbody>
    </table>
    <h2>30 pembaruan terakhir</h2>
    <table>
        <thead><tr><th scope="col">SKU</th><th scope="col">Tersedia</th><th scope="col">Waktu sinkron</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr><td>{{ $log->sku }}</td><td>{{ $log->available }}</td><td>{{ $log->created_at }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada pembaruan.</td></tr>
        @endforelse
        </tbody>
    </table>
</main>
</body>
</html>
