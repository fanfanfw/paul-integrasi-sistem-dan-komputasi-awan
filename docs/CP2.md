# Checkpoint 2 · Autentikasi dan UI

## 1. Identitas

**Risky Paulus Sianturi (1222601)** · Kelompok: individu\
Integrasi stok Toko About Cotton · 25IF1504 · STMIK Bandung

## 2. Akun uji

| Email | Role | Password demo |
| --- | --- | --- |
| `staf@demo` | Staf | `Cotton-Demo-2026!` |
| `admin@demo` | Admin | `Cotton-Demo-2026!` |

## 3. Peta akses

| Halaman dan API | Staf | Admin |
| --- | --- | --- |
| Login dan logout · `POST /api/login`, `POST /api/logout` | Ya | Ya |
| POS keep · `POST /api/reservations`, `GET /api/products` | Buat keep; katalog dan stok jual | Buat keep; stok per gudang |
| Daftar, filter tanggal, dan detail · `GET /api/reservations[/{id}]` | Keep milik sendiri | Semua keep |
| Bayar/batal · `PATCH /api/reservations/{id}/pay` atau `/cancel` | — | Ya |
| Stok gudang dan log · `/api/transfers`, `/api/products`, `/api/sync-log` | — | Mutasi, tambah/edit produk, baca log |

## 4. Tangkapan layar

::: {.gallery}
![1. Login dengan akun hasil seeder.](assets/cp2/01-login.png)

![2. POS staf: 2 unit KAOS-01, total Rp150.000.](assets/cp2/02-pos-keep.png)
:::

# Bukti demo CP2

::: {.gallery}
![3. Buku admin: keep baru muncul dan bisa disaring per tanggal.](assets/cp2/03-buku-reservasi.png)

![4. Detail keep: reseller, status, batas waktu, serta aksi admin.](assets/cp2/04-detail.png)
:::

::: {.gallery}
![5. Stok kurang: POS memperlihatkan pesan dari respons 409.](assets/cp2/05-stok-kurang.png)

::: {.http-proof}
![6. HTTP 401: “Token Bearer diperlukan” saat membuka daftar keep tanpa token.](assets/cp2/06-api-401.png)

![7. HTTP 403: token staf sah, tetapi log hanya tersedia untuk admin.](assets/cp2/07-api-403.png)
:::
:::

## 5. Alur data

POS mengirim `POST /api/reservations` dengan JWT. Keep tersimpan dan
langsung terbaca dari API buku; event `reservation.created` menurunkan
stok jual `KAOS-01` dari 30 menjadi 28, lalu Inventory mengirim saldo 28
ke Jubelio Mock. Token kedaluwarsa mengembalikan pengguna ke login.

## 6. Pembagian tugas

Risky Paulus Sianturi mengerjakan kontrak, JWT dan role, UI Blade, integrasi,
pengujian, tangkapan layar, dan laporan secara individu.
