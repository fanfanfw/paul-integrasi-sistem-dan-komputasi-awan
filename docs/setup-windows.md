# Setup demo di Windows (tanpa Docker Desktop)

Docker berjalan di dalam Ubuntu (WSL2). Tidak ada Docker Desktop, dan semua
data proyek tersimpan di disk virtual Ubuntu, terpisah dari file Windows.

> Lakukan setup pertama **sehari sebelum demo** (butuh internet, ±10–20 menit).
> Backup data penting sebelum menginstal apa pun.

## 1. Pasang WSL2 + Ubuntu (sekali saja)

PowerShell **sebagai Administrator**, lalu restart laptop:

```powershell
wsl --install -d Ubuntu
```

Setelah restart, buka aplikasi **Ubuntu** dari Start Menu dan buat username/password Linux.

## 2. Pasang Docker di dalam Ubuntu (sekali saja)

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER" && exit
```

Buka aplikasi Ubuntu lagi (agar grup `docker` aktif).

## 3. Clone dan jalankan (sekali saja)

```bash
git clone https://github.com/fanfanfw/paul-integrasi-sistem-dan-komputasi-awan.git ~/about-cotton
cd ~/about-cotton
./bin/demo-up
```

Clone di dalam Ubuntu (`~`), **bukan** di `C:\`. Bila repo private, `git clone`
meminta login GitHub: isi password dengan Personal Access Token, bukan password akun.

Bila berhasil muncul: `Siap. Buka http://localhost:8001 ...`

## Hari demo

Buka Ubuntu, lalu:

```bash
cd ~/about-cotton && ./bin/demo-up
```

| Yang dibuka | Alamat |
| --- | --- |
| UI (POS, buku reservasi) | http://localhost:8001 |
| Inventory API | http://localhost:8002 |
| Jubelio Mock (log sinkron) | http://localhost:8003 |
| RabbitMQ Management | http://localhost:15672 (user/password di `~/about-cotton/.env`) |

Akun uji: `admin@demo` dan `staf@demo`, password `Cotton-Demo-2026!`.

Urutan demo lengkap ada di [README](../README.md).

## Bila ada masalah

| Gejala | Solusi |
| --- | --- |
| `Cannot connect to the Docker daemon` | `sudo service docker start`, lalu ulangi `./bin/demo-up` |
| `permission denied` saat menjalankan docker | Tutup Ubuntu dan buka lagi (langkah 2 belum aktif) |
| Port sudah dipakai | Ubah `RESERVATION_PORT` dst. di `~/about-cotton/.env`, lalu `./bin/demo-up` |
| Ambil versi terbaru repo | `cd ~/about-cotton && git pull && ./bin/demo-up` |
| Hentikan semua container | `cd ~/about-cotton && docker compose down` |

## Bersihkan total setelah selesai

PowerShell:

```powershell
wsl --unregister Ubuntu
```

Ini menghapus Ubuntu beserta Docker, image, dan database demo. File Windows tidak tersentuh.
