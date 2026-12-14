# Kontrak event · Checkpoint 1

Kedua exchange RabbitMQ bertipe `topic` dan durable. Publisher mengirim JSON
(`content_type: application/json`) secara persisten dan menunggu konfirmasi broker.
Queue durable dengan satu konsumen aktif diikat seperti pada tabel berikut.

| Nama event | Exchange | Routing key | Penerbit → penerima (queue) |
| --- | --- | --- | --- |
| `ReservationCreated` | `reservation.events` | `reservation.created` | Reservation → Inventory (`inventory.reservation`) |
| `ReservationPaid` | `reservation.events` | `reservation.paid` | Reservation → Inventory (`inventory.reservation`) |
| `ReservationCancelled` | `reservation.events` | `reservation.cancelled` | Reservation → Inventory (`inventory.reservation`) |
| `ReservationExpired` | `reservation.events` | `reservation.expired` | Reservation → Inventory (`inventory.reservation`) |
| `StockTransferred` | `inventory.events` | `stock.transferred` | Inventory → Reservation (`reservation.inventory`) |
| `StockBelowMinimum` | `inventory.events` | `stock.below_minimum` | Inventory → Reservation (`reservation.inventory`) |

## Isi pesan

Semua pesan memuat field berikut:

| Field | Tipe | Keterangan |
| --- | --- | --- |
| `event_id` | string UUID | Identitas unik pesan; dipertahankan saat kirim ulang. |
| `occurred_at` | string ISO 8601 | Waktu kejadian (UTC). |
| `reservation_id` | integer atau `null` | ID keep; `null` untuk kejadian tanpa keep. |
| `sku` | string | Kode produk, misalnya `KAOS-01`. |
| `qty` | integer positif | Jumlah unit yang terlibat. |
| `reseller_name` | string atau `null` | Nama reseller; `null` untuk kejadian tanpa keep. |

`StockTransferred` menambahkan `transfer_id` (integer), `from` dan `to`
(string `A`/`B`). `StockBelowMinimum` menambahkan `stock_a` dan `min_stock_a`
(integer nonnegatif) dan terbit ketika saldo Gudang A turun dari minimal
ambang menjadi di bawah ambang, akibat transfer atau pembayaran keep.

Contoh `reservation.created`:

```json
{
  "event_id": "bc5caa0f-8b14-4d22-ad6a-a08138faf608",
  "occurred_at": "2026-12-13T10:00:00Z",
  "reservation_id": 1,
  "sku": "KAOS-01",
  "qty": 2,
  "reseller_name": "Reseller Demo"
}
```

## Efek dan pengiriman ulang

Pada CP2, isi pesan tetap sama dan tidak membawa JWT pengguna. Worker
Inventory memakai token layanan berumur pendek khusus PUT ke Jubelio Mock,
supaya sinkron tetap berjalan untuk event kedaluwarsa atau setelah sesi
pengguna berakhir. Cek stok sinkron saat membuat keep meneruskan token pengguna.

- `created` menambah `reserved_qty`; `cancelled` dan `expired` melepasnya.
- `paid` melepas `reserved_qty` dan mengurangi stok fisik sejumlah yang sama,
  mengambil dari A sebelum B. Akibatnya `available` tidak berubah saat dibayar.
- Transfer memindahkan stok fisik antara A dan B; total `available` tetap.
- Kedua event stok dicatat sebagai notifikasi admin di Reservation.
- Perubahan lokal dan pesan keluar dicatat dalam satu transaksi. Konsumen
  melakukan ACK setelah transaksi lokal sukses; `processed_events` dengan
  `event_id` unik mencegah efek yang sama diterapkan dua kali.
- Payload yang gagal validasi dicatat lalu ditolak tanpa masuk antrean
  lagi, sehingga tidak menghalangi pesan berikutnya.
- Jika `available` berubah, Inventory mencatat pembaruan untuk dikirim
  berurutan via PUT ke simulator: maksimal 3 percobaan per putaran, timeout
  3 detik per percobaan. Entri tetap tersimpan bila satu putaran gagal.
- Cek REST `available` mendahului penerapan event. Ada jeda konsistensi:
  dua keep yang cepat atau bersamaan bisa membaca stok yang sama. CP1
  belum memiliki penguncian stok lintas layanan.
