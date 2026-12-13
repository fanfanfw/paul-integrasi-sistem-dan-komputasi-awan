<p class="kicker">Checkpoint 1 · Dokumen analisis · 25IF1504</p>

# Integrasi Stok Toko About Cotton

**Risky Paulus Sianturi · NIM 1222601**\
Pengerjaan individu · Integrasi Sistem dan Komputasi Awan · STMIK Bandung

## 1. Konteks mitra

Toko About Cotton adalah usaha retail pakaian yang berjualan secara langsung
dan daring. Proposal calon mitra mencantumkan lokasi Jl. RD Rangga Kencana
No. 61. Toko menggunakan Jubelio untuk persediaan dan transaksi serta
sinkronisasi stok dan pesanan dengan Shopee. [1, 2]

Ketika reseller meminta barang di-*keep* sebelum pembayaran, karyawan
menyisihkan barang dan mencatat pesanan secara manual. Barang bisa ditahan
karena pesanan reseller belum lengkap. Komunikasi dengan reseller dan
koordinasi karyawan berlangsung lewat WhatsApp. [1, 2]

| Sistem atau lokasi | Peran dalam proses yang ada |
| --- | --- |
| Jubelio | Mengelola informasi stok dan transaksi yang tersinkron dengan marketplace. |
| Shopee | Menerima stok dari Jubelio dan mengirim data pesanan marketplace. |
| WhatsApp | Menerima komunikasi pesanan reseller dan membantu koordinasi karyawan. |
| Catatan keep manual | Menyimpan informasi seperti nama reseller, barang, jumlah, dan status pembayaran. |
| Gudang A | Menyatu dengan toko, sehingga menjadi lokasi yang langsung melayani kebutuhan di toko. |
| Gudang B | Berada di bangunan terpisah; pengambilan dan perpindahan stok perlu dikoordinasikan. |

## Fokus proyek

Prototipe menguji dua perubahan: memasukkan jumlah keep ke perhitungan
stok jual dan mencatat perpindahan stok A/B beserta sinyal batas minimum
Gudang A. Dataset kaos dan transaksi demo disiapkan khusus untuk pengujian.
Jubelio Mock memodelkan penerimaan saldo jual; toko, Shopee, Jubelio, dan
WhatsApp tidak dihubungi oleh prototipe.

# 2. Silo data dan dampaknya

## Keep reseller terpisah dari stok yang dijual

Data permintaan awal ada di WhatsApp, keputusan menyisihkan barang ada pada
karyawan, dan status keep berada di catatan manual. Jubelio dan Shopee
membaca stok yang tersinkron di antara keduanya. Aliran tersebut belum
memuat pengurangan jumlah barang yang di-keep. [1, 2]

Akibatnya, pelanggan Shopee berpotensi melakukan checkout untuk barang
yang sudah disisihkan bagi reseller. Karyawan perlu mencocokkan kembali
pesanan dengan barang fisik. Pihak yang terdampak adalah reseller yang
menunggu pemenuhan, pembeli marketplace yang sudah memesan, dan karyawan
yang menangani benturan. Kekurangan barang dapat berujung pada keterlambatan
atau pembatalan; sumber tidak mencantumkan frekuensi ataupun besaran dampak. [1, 2]

## Saldo antar lokasi belum cukup terlihat

Informasi bahwa sebuah produk masih ada secara total belum menjawab
apakah unitnya berada di Gudang A atau Gudang B. Jika Gudang A kosong,
karyawan perlu mengambil barang dari bangunan lain dan pelanggan di toko
menunggu lebih lama. Koordinasi mutasi masih melibatkan tindakan manusia.
Pencatatan posisi per gudang dan batas minimum Gudang A membantu karyawan
melihat kebutuhan pengisian ulang lebih awal. [1, 2]

## Analisis sistem terdistribusi

Tugas 2 menyimpulkan bahwa lanskap ini hanya terintegrasi sebagian.
Pertukaran pesan otomatis telah terjadi pada Jubelio–Shopee, sementara
alur keep dan mutasi masih bergantung pada tindakan manual. Dari sudut
pandang Coulouris, koordinasi semua komponen belum berlangsung lewat
pertukaran pesan antarsistem. Dari sudut pandang Tanenbaum, sistem belum
terasa koheren saat angka stok jual berbeda dari kondisi barang fisik. [3]

Prioritas kualitasnya adalah **konsistensi data**. Kekeliruan yang perlu
dihindari adalah menganggap jaringan selalu andal. Pengiriman data dapat
terlambat atau gagal, sehingga angka lama bisa tetap dibaca. Rancangan
memakai timeout REST, retry, dan antrean untuk menghadapi gangguan itu,
dengan tetap mengakui jeda sebelum saldo di setiap layanan sama. [3]

# 3. Pendekatan integrasi

## Keep reseller ↔ pengelola persediaan Jubelio

**RPI melalui REST** dipilih dalam Tugas 3 untuk pembaruan kuota stok jual.
Dari sisi **ketepatan waktu**, perubahan keep perlu tercermin sesegera
mungkin. Dari sisi **keterikatan**, kedua pihak bertukar data lewat kontrak
JSON dan dapat mengelola model internalnya sendiri. Dari sisi **intervensi**,
memanggil API menghindari perubahan langsung pada tabel SaaS pihak ketiga. [4]

Di prototipe, tanggung jawab stok dipusatkan di Inventory. Reservation
memanggil `GET` untuk memutuskan apakah keep dapat diterima. Perubahan keep
diterapkan lewat event; Inventory lalu melakukan `PUT` saldo ke simulator.
Trade-off REST adalah ketergantungan pada waktu respons dan ketersediaan
layanan tujuan. Cek keep berhenti dengan galat yang jelas jika Inventory
tidak tersedia. Sinkron ke simulator memakai retry dan timeout. Kuota,
izin, dan kemampuan API Jubelio asli masih perlu divalidasi bila solusi
dikembangkan di luar demo.

## Stok multi-gudang ↔ layanan pencatatan/notifikasi

**Messaging** dipilih untuk menyebarkan hasil mutasi. Dari sisi
**sinkron/asinkron**, mutasi dapat disimpan tanpa menunggu penerima
notifikasi. Dari sisi **ketepatan waktu**, notifikasi dapat tertunda
sebentar sampai konsumen tersedia. Dari sisi **teknologi antarmuka**,
payload JSON melalui broker memisahkan kontrak event dari aplikasi atau
perangkat yang membuat pencatatan. [4]

Tugas 3 memetakan pasangan ini sebagai stok multi-gudang ↔ Jubelio.
Prototipe menempatkan saldo fisik dan transaksi perpindahan di Inventory;
hasil mutasi dan sinyal minimum dikirim ke Reservation untuk catatan
admin. Pemindahan A/B tidak mengubah total stok jual. Karena itu simulator
hanya menerima PUT bila `available` berubah. Trade-off messaging ialah
pengoperasian broker, jeda konsistensi, dan kemungkinan pengiriman ulang
yang harus ditangani konsumen.

## Alternatif

File transfer cocok untuk pertukaran terjadwal, tetapi memperbesar jeda
antara keep dan pembaruan saldo. Basis data bersama memberi akses langsung,
namun mengikat layanan pada skema yang sama dan tidak sesuai untuk
integrasi SaaS tertutup. REST dan messaging memenuhi kebutuhan waktu dan
batas tanggung jawab masing-masing.

# 4. Rancangan arsitektur

![Gambar 1. Tiga layanan di Docker Compose. Garis utuh: REST; garis putus-putus: event melalui RabbitMQ. Label menuju broker adalah exchange, label keluar broker adalah queue.](assets/arsitektur.png)

| Layanan | Batas tanggung jawab dan penyimpanan |
| --- | --- |
| `reservation-service` · 8001 | Mengelola keep, status `reserved`, `paid`, `cancelled`, dan `expired`, serta catatan notifikasi stok. Database `reservation`. |
| `inventory-service` · 8002 | Mengelola SKU, ukuran, harga, saldo fisik A/B, batas minimum, mutasi, dan `reserved_qty`. Database `inventory`. |
| `jubelio-mock` · 8003 | Menyimpan nilai stok jual yang diterima dan log sinkronisasi. Database `jubelio`. |

## Jalur sinkron

1. **Reservation → Inventory.** `GET /api/stock/{sku}` digunakan sebelum keep
   dibuat. Jika SKU tidak ada, Reservation mengembalikan `404`; jika saldo
   kurang, `409`. Galat memakai Problem Details.
2. **Inventory → Jubelio Mock.** `PUT /api/stock/{sku}` mengirim `available`
   setiap saldo jual berubah. Simulator menyimpan nilai akhir dan log
   permintaan. Pembaruan tidak mengubah data gudang pada Inventory.

## Jalur asinkron

1. **Reservation → RabbitMQ → Inventory.** `reservation.events` membawa
   event keep dibuat, dibayar, dibatalkan, atau kedaluwarsa. Inventory
   memperbarui kuota reservasi berdasarkan status.
2. **Inventory → RabbitMQ → Reservation.** `inventory.events` membawa mutasi
   gudang dan penurunan stok A melewati batas minimum. Reservation mencatat
   keduanya sebagai notifikasi admin.

MySQL berjalan dalam satu container dengan database terpisah. Pertukaran
antarlayanan lewat HTTP dan RabbitMQ. Kontrak OpenAPI menetapkan struktur
HTTP; kontrak event mendefinisikan routing key dan tipe payload.

# 5. Perilaku prototipe dan pembuktian

## Saldo selama siklus keep

Rumus stok jual ialah **`available = (A + B) − reserved_qty`**. Saat keep
dibuat, kuota reservasi bertambah setelah event diproses. Batal dan
kedaluwarsa mengembalikan kuota. Pembayaran mengurangi stok fisik dan kuota
reservasi dalam jumlah sama, sehingga saldo jual tidak dikurangi dua kali.
Aturan prototipe mengambil stok dari Gudang A lebih dahulu, lalu Gudang B
jika perlu. Batas kedaluwarsa keep prototipe adalah tiga hari.

## Kegagalan dan pengiriman ulang

Perubahan bisnis dan pencatatan pesan keluar dilakukan dalam satu
transaksi lokal. Worker mengirim dari tabel pesan keluar dan menghapus
pesan setelah mendapat konfirmasi broker atau respons PUT yang berhasil.
Konsumen menyimpan `event_id` pada `processed_events` saat menerapkan
perubahan. Pengiriman ulang dengan ID sama tidak memotong saldo dua kali.

Ada jeda antara cek REST dan penerapan event. Dua keep yang datang
berdekatan dapat membaca nilai saldo yang sama. Sistem CP1 belum
menjamin alokasi serentak lintas layanan. Retry membantu menghadapi
gangguan sementara; backlog masih mungkin terjadi jika layanan
tujuan tidak segera pulih.

## Yang ditunjukkan saat demo

1. Jalankan tiga layanan dan RabbitMQ. Buka diagram dan sebutkan beda tiap jalur.
2. Buat keep `KAOS-01` sejumlah dua unit. Tunjukkan `201` dan event
   `reservation.created` di antrean yang penerimanya dijeda.
3. Nyalakan kembali konsumen. Lihat jumlah tersedia berubah dari 30 ke 28
   pada seed awal, lalu saldo 28 tercatat di log simulator.
4. Kirim keep yang melampaui saldo. Tunjukkan `409` Problem Details.
   Jalankan feature test dengan Sail dan lint kontrak dengan Spectral.

## Sumber konteks mitra

1. *PROPOSAL CALON MITRA.pdf*, bagian identitas, latar belakang, dan usulan solusi.
2. *Laporan_Peta_Silo_TOKO_ABOUT_COTTON.pdf*, Tugas 1, hlm. 1.
3. *P02_tugas 2.pdf*, Tugas 2, analisis sistem terdistribusi dan konsistensi.
4. *P03_Lembar_Kerja_Tugas_3_Toko_About_Cotton.pdf*, langkah 2–5,
   pilihan dan kriteria gaya integrasi.
