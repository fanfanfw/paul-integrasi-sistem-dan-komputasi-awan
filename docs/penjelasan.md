# Penjelasan kode · persiapan tanya jawab CP1

**Risky Paulus Sianturi · 1222601**

## Mulai dari alur keep

1. Karyawan membuat keep dengan `POST /api/reservations`. Reservation
   membaca stok dari Inventory lewat `GET /api/stock/{sku}`. Status
   `409` berarti produk ada tetapi `available` lebih kecil dari `qty`.
2. Jika cukup, Reservation menyimpan keep dan pesan `reservation.created`
   dalam transaksi yang sama. API bisa langsung mengembalikan `201`
   sebelum pesan dikonsumsi.
3. RabbitMQ mengantar pesan ke Inventory. Inventory menambah
   `reserved_qty` dan mencatat pembaruan yang akan dikirim ke Jubelio
   Mock. Saldo `available` sekarang menjadi `(stok A + stok B) − reserved_qty`.
4. Inventory mengirim `PUT` ke simulator. Halaman log menampilkan
   hasil sinkron terakhir dan riwayat pembaruan.

## Tempat membaca kode

| Bagian | Berkas | Penjelasan |
| --- | --- | --- |
| Menyiapkan lingkungan | `bin/setup`, `bin/sail`, `compose.yaml` | `setup` memasang dependensi dan menyiapkan `.env` serta `APP_KEY` lokal per aplikasi sebelum startup. `sail` memilih service lewat `APP_SERVICE`. Compose memberi tiap layanan jaringan yang sama dan database sendiri. |
| Inisialisasi MySQL | `docker/mysql/init.sql` | Membuat database Inventory dan Jubelio; database Reservation dibuat saat container pertama kali diinisialisasi. Aplikasi mengakses database masing-masing. |
| Kontrak | `*/openapi.yaml`, `docs/problem.yaml`, `docs/events.md` | OpenAPI menyebut jalur, struktur sukses dan galat; kontrak event menetapkan isi pesan dan rutenya. Keduanya di-commit sebelum endpoint. |
| Format galat | `*/bootstrap/app.php`, `shared/ProblemDetails.php` | Callback yang sama dipasang di tiap Laravel. Untuk jalur `/api`, galat membawa `type`, `title`, `status`, `detail`, dan `instance` dengan media type `application/problem+json`. |
| API Inventory | `inventory-service/routes/api.php`, `app/Models/Product.php` pada layanan itu | Routes menangani pembacaan dan validasi input transfer. Model menghitung saldo jual dari stok fisik dan reservasi. |
| Mutasi dan event keep | `inventory-service/app/Stock/StockChanges.php` | Transaksi mengunci baris SKU sebelum perubahan saldo. Transfer mengubah posisi A/B, sementara totalnya tetap. Event keep mengubah kuota yang dipesan. Jika stok A melintasi batas minimum ke bawah, Inventory mengirim `stock.below_minimum`. |
| Seed stok | `inventory-service/database/seeders/DatabaseSeeder.php` | Sepuluh produk demo. Seeder menambah SKU yang belum ada, sehingga dijalankan ulang tanpa menimpa saldo terakhir. |
| API Reservation | `reservation-service/routes/api.php`, `app/Models/Reservation.php` pada layanan itu | Routes menerima dan memvalidasi input. Model menyimpan SKU, reseller, jumlah, status, dan kapan keep berakhir. |
| Aturan keep | `reservation-service/app/Reservations/Keeps.php`, `routes/console.php` | Keep dibuat dengan batas tiga hari. Bayar dan batal hanya untuk status `reserved` yang masih aktif. `reservations:expire` mencari keep yang sudah jatuh tempo; scheduler menjalankannya setiap menit. |
| Notifikasi | `reservation-service/app/Reservations/StockNotifications.php` | Mencatat pesan mutasi dan stok minimum dalam `inventory_notifications` untuk penggunaan admin. |
| Sinkron stok jual | `inventory-service/app/Stock/JubelioStock.php` | Mengirim saldo terbaru ke mock via HTTP, maksimal tiga percobaan per putaran, masing-masing timeout tiga detik. |
| Simulator | `jubelio-mock/routes/api.php`, `routes/web.php`, `resources/views/stock-log.blade.php` | PUT memperbarui saldo dan menambah log dalam satu transaksi; Blade membaca saldo dan 30 log terakhir milik simulator. |
| Pengiriman pesan | `shared/Outbox.php`, `shared/EventWorker.php`, `bin/consume` | Outbox adalah tabel pesan keluar. Worker membaca tabel itu dan menerbitkan pesan ke RabbitMQ, atau mengirim PUT untuk perubahan stok. Untuk pesan masuk, worker memvalidasi payload dan melakukan ACK setelah transaksi sukses. Jalankan satu worker untuk tiap layanan konsumen. |
| Tes | `*/tests/Feature/`, `*/phpunit.xml`, `*/tests/TestCase.php` | Migrations membangun SQLite di memori. `TestCase` menghentikan tes sebelum mutasi bila konfigurasi memakai database lain. Fake REST dan mock publisher menguji hasil API secara terpisah; demo menguji hubungan antarlayanan. |

## Pertanyaan latihan

**Kenapa ada REST dan RabbitMQ?** Cek stok perlu hasil sekarang sebelum
menerima keep, jadi pakai REST. Penyampaian perubahan status dan pencatatan
notifikasi bisa dilakukan setelah permintaan selesai, jadi pakai antrean.

**Bagaimana jika pesan yang sama datang lagi?** Konsumen mencatat `event_id`
ke `processed_events` dalam transaksi yang juga menyimpan efeknya. Primary
key memastikan ID yang sama hanya berlaku sekali. Jika worker berhenti
setelah transaksi sukses tetapi sebelum ACK, pengiriman ulang tidak
mengubah stok dua kali.

**Kenapa bayar tidak mengubah `available`?** Unit itu sudah dikurangi dari
saldo jual saat keep dibuat. Ketika dibayar, stok fisik turun dan kuota
reservasi dilepas dengan jumlah yang sama. CP1 mengambil dari A dahulu,
lalu dari B jika perlu. Batal atau kedaluwarsa hanya melepas kuota.

**Apa yang terjadi saat broker atau simulator lambat?** Perubahan lokal
meninggalkan pesan di outbox. Event baru dihapus setelah broker menerima,
dan pembaruan stok baru dihapus setelah PUT berhasil. Simulator bisa
mencatat dua log jika PUT yang berhasil dikirim lagi; nilai akhir tetap
sama. Jika mock tidak tersedia, pembaruan yang berikutnya menunggu
pengiriman sesuai urutan.

**Apakah cek stok mencegah semua overselling?** Belum. Ada jeda antara
cek REST, event, dan pembaruan simulator. Dua permintaan bisa sama-sama
membaca saldo lama. Penguncian baris di Inventory menjaga transaksi
lokal, sedangkan penguncian lintas layanan berada di luar CP1.
