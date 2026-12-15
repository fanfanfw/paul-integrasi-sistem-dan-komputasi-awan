# Integrasi stok Toko About Cotton

**Checkpoint 2 · Integrasi Sistem dan Komputasi Awan (25IF1504) · STMIK Bandung**

**Risky Paulus Sianturi (1222601)** — proyek individu. Pembagian tugas:
Risky mengerjakan analisis mitra, kontrak, tiga layanan, integrasi RabbitMQ,
autentikasi, UI, pengujian, dan bahan demo.

## Akun uji CP2

Seeder Reservation menyediakan `admin@demo` (admin) dan `staf@demo` (staf).
Password kedua akun: `Cotton-Demo-2026!` (khusus demo lokal).

| Halaman / API | Staf | Admin |
| --- | --- | --- |
| Sesi (`POST /api/login`, `GET /api/me`, `POST /api/logout`) | Ya | Ya |
| POS (`POST /api/reservations`) dan katalog Inventory (`GET /api/products`, `GET /api/stock/{sku}`) | Buat keep, baca katalog dan saldo jual | Buat keep, baca katalog dan saldo A/B |
| Keep dan detail (`GET /api/reservations`, `GET /api/reservations/{id}`) | Milik sendiri | Semua, termasuk data CP1 |
| Bayar atau batal (`PATCH /api/reservations/{id}/pay` dan `/cancel`) | — | Ya |
| Stok gudang (`POST /api/transfers`; `POST /api/products`; `PATCH /api/products/{sku}`) | — | Mutasi, tambah, dan edit produk |
| Log simulasi (`GET /api/sync-log`, Jubelio Mock) | — | Ya |

| Layanan | URL lokal | Tanggung jawab |
| --- | --- | --- |
| Reservation | `http://localhost:8001` | UI, login, keep, bayar, batal, kedaluwarsa, dan notifikasi stok |
| Inventory | `http://localhost:8002` | Katalog, stok dua gudang, mutasi, dan jumlah stok yang bisa dijual |
| Jubelio Mock | `http://localhost:8003` | Simulator stok jual; `/` mengarahkan ke **Log Jubelio** di UI Reservation |
| RabbitMQ Management | `http://localhost:15672` | Exchange, antrean, dan aktivitas pesan |

## Jalankan dari repo bersih

Prasyarat: Docker Engine dan plugin Docker Compose, Bash, Git, OpenSSL, `curl`,
`jq` (untuk demo curl), serta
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

`bin/setup` memasang `vendor/` dari lock file dan mengisi password basis
data/broker serta `JWT_SECRET` yang masih kosong di `.env` root. Script juga
menyiapkan `.env`, `APP_KEY`, dan direktori blacklist sebelum Sail menyala.
Build Sail pertama bisa memakan beberapa menit. Jika melanjutkan basis data
CP1, pertahankan `.env` yang sudah ada (lewati `cp`) agar password volume
tetap cocok. Migrasi menambahkan pemilik keep tanpa mengubah keep CP1.
Sepuluh produk seed memakai data contoh. MySQL dan RabbitMQ menyimpan data
dalam volume lokal Compose. Bila port bentrok, sesuaikan `*_PORT` di `.env`
dan gunakan port pengganti pada URL demo. `docker compose down` menghentikan
stack sambil mempertahankan volume.

### Singkat: satu perintah

Langkah di atas sudah digabung dalam `./bin/demo-up` (aman dijalankan
berulang, termasuk di hari demo). Script ini membuat `.env` bila belum ada.

### Windows

Ikuti [docs/setup-windows.md](docs/setup-windows.md): WSL2 + Docker di
Ubuntu, tanpa Docker Desktop, lalu `./bin/demo-up`.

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

## Demo UI CP2

1. Buka `http://localhost:8001`, lalu masuk sebagai **staf**. Di **POS keep**
   pilih `KAOS-01`, masukkan 2 unit dan nama reseller, periksa total, lalu
   pilih **Simpan keep**. Buka **Keep saya** dan detailnya. Buku seluruh toko
   dan menu admin tidak tersedia untuk staf.
2. Ulangi dengan 999 unit untuk melihat pesan **Stok tidak cukup**. Pilih
   **Keluar**, lalu masuk sebagai **admin**. Di **Buku reservasi**, saring
   menurut tanggal pencatatan (UTC), buka detail, lalu coba **Tandai dibayar**
   atau **Batalkan keep**. Di **Stok gudang**, admin bisa melihat saldo A/B,
   memindahkan stok, dan menambah atau mengedit produk.
3. Di **Log Jubelio**, lihat saldo jual `KAOS-01` berubah, misalnya `30 → 28`
   dari seed awal. Bila belum ada, pilih **Muat ulang log**. Buku membaca
   keep langsung dari API; stok jual menyusul setelah event diproses.
4. Untuk memperlihatkan event, jalankan `docker compose stop inventory-consumer`
   sebelum menyimpan keep. Di RabbitMQ Management pilih antrean
   `inventory.reservation` dan **Get messages → Nack message requeue true**.
   Payload `reservation.created` tetap berada di antrean. Jalankan kembali
   consumer dengan `docker compose start inventory-consumer`.

### Bukti 401 dan 403 dari API

```bash
curl -i http://localhost:8001/api/reservations

STAFF_TOKEN=$(curl -fsS -H 'Content-Type: application/json' \
  -d '{"email":"staf@demo","password":"Cotton-Demo-2026!"}' \
  http://localhost:8001/api/login | jq -er .access_token)
curl -i -H "Authorization: Bearer $STAFF_TOKEN" http://localhost:8003/api/sync-log
curl -i -X POST -H "Authorization: Bearer $STAFF_TOKEN" http://localhost:8002/api/transfers
curl -fsS -X POST -H "Authorization: Bearer $STAFF_TOKEN" http://localhost:8001/api/logout
unset STAFF_TOKEN
```

Permintaan pertama menghasilkan `401`; permintaan log dan transfer memakai
token sah tanpa hak admin sehingga menghasilkan `403`. Kedua galat
menggunakan `application/problem+json`. Jika token kedaluwarsa, UI
menampilkan pesan sesi dan mengembalikan pengguna ke login.

## Berkas penilaian

- OpenAPI: [`Inventory`](inventory-service/openapi.yaml),
  [`Reservation`](reservation-service/openapi.yaml),
  [`Jubelio Mock`](jubelio-mock/openapi.yaml).
- [Kontrak event](docs/events.md) dan [penjelasan kode untuk tanya jawab](docs/penjelasan.md).
- [Laporan CP2 (PDF)](docs/deliverables/CP2%20-%20Risky%20Paulus%20Sianturi.pdf)
  dan [tangkapan layar CP2](docs/assets/cp2/).
- [Analisis CP1 (PDF)](docs/deliverables/CP1%20-%20Analisis%20-%20Risky%20Paulus%20Sianturi.pdf)
  dan [slide CP1 (PDF)](docs/deliverables/CP1%20-%20Slides%20-%20Risky%20Paulus%20Sianturi.pdf).
- [Sumber analisis](docs/CP1-Analisis.md) dan [sumber slide](docs/CP1-Slides.md).
- Petunjuk demo CP1 tanpa autentikasi tersimpan pada `git show cp1:README.md`.
