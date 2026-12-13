# Barang sudah di-keep, stok masih terbaca tersedia

**Integrasi stok Toko About Cotton** · Risky Paulus Sianturi (1222601)\
Pengerjaan individu · Integrasi Sistem dan Komputasi Awan · STMIK Bandung

- **Keep reseller:** pesanan disampaikan lewat WhatsApp dan keep dicatat manual.
  Stok yang terbaca di Jubelio dan Shopee belum dikurangi oleh keep itu.
- **Dua gudang:** Gudang A menyatu dengan toko. Jika kosong, karyawan
  mengambil barang dari Gudang B di bangunan terpisah.

**Target CP1:** perlihatkan pengaruh keep ke stok jual dan pisahkan saldo
per gudang. Stok dan reseller yang dipakai saat demo adalah data contoh.

# Tiga layanan, dua jalur integrasi

![Arsitektur integrasi stok Toko About Cotton.](assets/arsitektur.png)

- **REST:** Reservation mengecek stok; Inventory memperbarui stok jual di simulator.
- **RabbitMQ:** menyampaikan perubahan status keep dan stok gudang sebagai event.
- **Rumus:** `available = (A + B) − reserved_qty`.

# Kontrak disepakati sebelum kode

| Kontrak | Contoh dalam demo |
| --- | --- |
| OpenAPI | `POST /api/reservations` menerima `sku`, `qty`, dan `reseller_name`. |
| Problem Details | `409`, media type `application/problem+json`, detail **Stok tidak cukup**. |
| Kontrak event | `ReservationCreated` → exchange `reservation.events` → routing key `reservation.created`. |

**Payload inti:** `event_id`, `occurred_at`, `reservation_id`, `sku`,
`qty`, `reseller_name`. Konsumen menyimpan `event_id` untuk menahan duplikasi.

# Demo langsung: satu keep, satu event

1. Baca `KAOS-01` di Inventory. Dari seed awal, stok jual **30**.
2. Jeda konsumen Inventory. Buat keep dua unit: **201**, lalu lihat
   `reservation.created` di antrean `inventory.reservation`.
3. Nyalakan konsumen; periksa stok **28** dan pembaruan yang sama di Jubelio Mock.
4. Minta 999 unit: **409 Problem Details**. Jalankan `sail artisan test`.

**Yang perlu diperhatikan:** respons `201` tercatat sebelum event selesai
diterapkan; saldo mengikuti setelah konsumen memproses event.

# Rencana Checkpoint 2

- **Login dan logout:** JWT, kata sandi ter-hash, dan respons `401` untuk token tidak valid.
- **Akses staf dan admin:** staf membuat serta melihat keep sendiri;
  admin mengelola buku reservasi, stok, dan produk. API menolak akses
  tanpa hak dengan `403`.
- **UI Blade:** POS keep, buku reservasi dengan filter dan detail,
  serta tampilan stok gudang.
- **Bukti demo:** keep dari POS muncul di buku lewat API; uji pesan
  stok kurang, token kedaluwarsa, dan pembatasan role.
