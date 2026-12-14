# Integrasi stok Toko About Cotton

**Checkpoint 1 · Integrasi Sistem dan Komputasi Awan (25IF1504) · STMIK Bandung**

**Risky Paulus Sianturi (1222601)** — proyek individu. Pembagian tugas:
Risky mengerjakan analisis mitra, kontrak, tiga layanan, integrasi RabbitMQ,
pengujian, dan bahan demo.

## Akun uji CP2

Seeder Reservation menyediakan `admin@demo` (admin) dan `staf@demo` (staf).
Password kedua akun: `Cotton-Demo-2026!` (khusus demo lokal).

| Halaman / API | Staf | Admin |
| --- | --- | --- |
| POS (`POST /api/reservations`) dan katalog Inventory (`GET /api/products`, `GET /api/stock/{sku}`) | Buat keep, baca katalog dan saldo jual | Buat keep, baca katalog dan saldo A/B |
| Keep dan detail (`GET /api/reservations`, `GET /api/reservations/{id}`) | Milik sendiri | Semua, termasuk data CP1 |
| Bayar atau batal (`PATCH /api/reservations/{id}/pay` dan `/cancel`) | — | Ya |
| Stok gudang (`POST /api/transfers`; `POST /api/products`; `PATCH /api/products/{sku}`) | — | Mutasi, tambah, dan edit produk |
| Log simulasi (`GET /api/sync-log`, Jubelio Mock) | — | Ya |

| Layanan | URL lokal | Tanggung jawab |
| --- | --- | --- |
| Reservation | `http://localhost:8001` | Pencatatan keep, bayar, batal, kedaluwarsa, dan pencatatan notifikasi stok |
| Inventory | `http://localhost:8002` | Katalog, stok dua gudang, mutasi, dan jumlah stok yang bisa dijual |
| Jubelio Mock | `http://localhost:8003` | Simulasi pembaruan stok ke kanal penjualan; halaman log di `/` |
| RabbitMQ Management | `http://localhost:15672` | Exchange, antrean, dan aktivitas pesan |

## Jalankan dari repo bersih

Prasyarat: Docker Engine dan plugin Docker Compose, Bash, Git, `curl`, serta
Node 22 dengan npm untuk menjalankan Spectral. Composer dan PHP aplikasi
berjalan di container. Tersedia tiga port layanan, port AMQP `5672`, dan
port dashboard `15672`. Pada Linux, ekspor UID/GID agar container memakai
identitas pemilik berkas.

```bash
cp .env.example .env
export WWWUSER="$(id -u)" WWWGROUP="$(id -g)"
./bin/setup
docker compose up -d --wait        # bisa juga: ./bin/sail up -d --wait

for app in inventory-service reservation-service jubelio-mock; do
    APP_SERVICE="$app" ./bin/sail artisan migrate --seed
done
docker compose ps
```

`bin/setup` memasang `vendor/` dari lock file, menyiapkan `.env` tiap layanan,
dan mengisi `APP_KEY` yang kosong sebelum Sail menyala. Build Sail pertama
mengunduh paket dan bisa memakan beberapa menit.
Sepuluh produk seed memakai data contoh. MySQL dan RabbitMQ menyimpan data
dalam volume lokal Compose. Bila port bentrok, sesuaikan `*_PORT` di `.env`
dan gunakan port pengganti pada URL demo. `docker compose down` menghentikan
stack sambil mempertahankan volume.

## Pengujian dan lint

```bash
for app in inventory-service reservation-service jubelio-mock; do
    APP_SERVICE="$app" ./bin/sail artisan test || exit
done
npx --yes @stoplight/spectral-cli lint '*/openapi.yaml' --fail-severity=warn
```

Feature test menggunakan SQLite in-memory, `Http::fake` untuk panggilan
REST, dan publisher yang di-mock pada kasus API. Demo berikut memakai
MySQL, HTTP, dan RabbitMQ sungguhan.

## Demo CP1: buat keep dan lihat event

1. Lihat `available` awal, lalu buka RabbitMQ di
   `http://localhost:15672/#/queues` dengan `RABBITMQ_USER` dan
   `RABBITMQ_PASSWORD` dari `.env`. Pilih queue `inventory.reservation`.
   Hentikan consumer Inventory sebentar supaya pesan terlihat menunggu.

   ```bash
   curl -sS http://localhost:8002/api/stock/KAOS-01
   docker compose stop inventory-consumer
   ```

2. Kirim permintaan valid. Status `201` dan ID keep menunjukkan catatan
   tersimpan. Segarkan halaman queue; `Ready` bertambah setelah publisher
   mengirim. Di **Get messages**, pilihan *Nack message requeue true*
   memperlihatkan routing key `reservation.created` dan payload sambil
   mengembalikan pesan ke antrean.

   ```bash
   curl -i -H 'Content-Type: application/json' \
     -d '{"sku":"KAOS-01","qty":2,"reseller_name":"Reseller Demo"}' \
     http://localhost:8001/api/reservations
   ```

3. Jalankan consumer lagi. Setelah queue dikonsumsi, `available` turun
   dua unit, misalnya `30 → 28` dari data awal. Refresh halaman Jubelio
   Mock `http://localhost:8003/` untuk melihat nilai yang sama dan log PUT.
   Daftar reservasi menampilkan keep dengan status `reserved`.

   ```bash
   docker compose start inventory-consumer
   curl -sS http://localhost:8002/api/stock/KAOS-01
   curl -sS http://localhost:8001/api/reservations
   ```

4. Tunjukkan respons gagal: keep dengan jumlah melebihi saldo memberi
   `409 Conflict`, `Content-Type: application/problem+json`, dan detail
   `Stok tidak cukup`.

   ```bash
   curl -i -H 'Content-Type: application/json' \
     -d '{"sku":"KAOS-01","qty":999,"reseller_name":"Reseller Demo"}' \
     http://localhost:8001/api/reservations
   ```

Opsional saat demo: batalkan keep dengan
`curl -i -X PATCH http://localhost:8001/api/reservations/ID/cancel` (ganti
`ID` dengan hasil langkah 2). Event membebaskan kuota yang di-keep dan
simulator menerima saldo baru.

## Berkas penilaian

- OpenAPI: [`Inventory`](inventory-service/openapi.yaml),
  [`Reservation`](reservation-service/openapi.yaml),
  [`Jubelio Mock`](jubelio-mock/openapi.yaml).
- [Kontrak event](docs/events.md) dan [penjelasan kode untuk tanya jawab](docs/penjelasan.md).
- [Analisis CP1 (PDF)](docs/deliverables/CP1%20-%20Analisis%20-%20Risky%20Paulus%20Sianturi.pdf)
  dan [slide CP1 (PDF)](docs/deliverables/CP1%20-%20Slides%20-%20Risky%20Paulus%20Sianturi.pdf).
- [Sumber analisis](docs/CP1-Analisis.md) dan [sumber slide](docs/CP1-Slides.md).
