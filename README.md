<p align="center">
  <img src="logo.png" width="120" alt="DevRakit">
</p>

<h1 align="center">DevRakit</h1>

<p align="center">
  Build. Organize. Ship.
</p>

<p align="center">
  A lightweight, self-hosted project roadmap and task manager.
</p>

![Version](https://img.shields.io/badge/version-1.0.0-green)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED)
![Database](https://img.shields.io/badge/Database-SQLite-003B57)

## Docker Hub

https://hub.docker.com/r/aryasatyan666/devrakit
# DevRakit v1.0

**Build. Organize. Ship.**

Aplikasi personal untuk mengelola banyak project dan roadmap. Native PHP, SQLite, CSS, JavaScript, tanpa framework atau database server terpisah.

## Fitur
- Setup admin sekali; tidak ada register publik.
- My Projects: tambah, edit, hapus project.
- Roadmap: tambah, edit, hapus phase dan task; checklist otomatis menghitung progress.
- Settings: Dark (default) / Light, ganti password.
- Tema dan data tersimpan di SQLite. Logout otomatis setelah 30 menit tidak aktif.
- Tombol reset password hanya tersedia lewat terminal server.

## 1. Jalankan di Armbian/CasaOS

Pastikan Docker dan Docker Compose plugin sudah tersedia. Ekstrak ZIP ke folder server, buka terminal, lalu:

```bash
cd DevRakit
docker compose up -d --build
docker compose ps
```

Buka **http://IP-STB:8080** melalui browser dalam jaringan lokal. Lihat IP STB dengan `hostname -I`.

Jika port 8080 dipakai aplikasi lain, buat file `.env`:

```env
PORT=8081
```

Jalankan lagi `docker compose up -d`. Pada mesin ARM, build memerlukan image PHP Docker yang tersedia untuk arsitektur OS; cek dengan `uname -m` dan `docker info`. Jangan mengatur platform x86_64 secara paksa di STB ARM.

## 2. Buat admin pertama

Jalankan:

```bash
docker compose exec -u www-data devrakit php /app/bin/account.php setup-code
```

Salin kode yang muncul ke halaman Initial setup. Isi username, password unik yang panjang (minimal 12 byte, maksimal 72 byte), dan konfirmasi. Setelah berhasil, setup terkunci. Tidak ada password default.

## 3. Cara pakai

1. My Projects → New project, isi nama dan deskripsi.
2. Open project → + Phase.
3. + Add task → isi nama → Add atau Enter.
4. Klik lingkaran checklist untuk menandai selesai atau mengembalikan ke belum selesai.
5. Ikon pensil: edit. Ikon tempat sampah: hapus (ada konfirmasi).
6. Settings → Appearance → Dark / Light.
7. Settings → Account → Change password.

## 4. Hubungkan domain (opsional, setelah setup)

Jangan langsung membuka port HTTP ke internet. Selesaikan setup lewat LAN dulu. Gunakan HTTPS melalui reverse proxy atau tunnel yang sudah dikonfigurasi. Jika memakai Cloudflare Tunnel, arahkan hostname yang Anda punya (misalnya devrakit.basecamp.biz.id) ke HTTP internal STB port 8080.

Untuk akses HTTPS melalui proxy, set `COOKIE_SECURE=1` di file `.env`, lalu `docker compose up -d`. Jika sudah mengaktifkan opsi ini, akses langsung melalui HTTP LAN tidak dapat login; pakai hostname HTTPS. Batasi akses dengan firewall atau Cloudflare Access bila memungkinkan. Jika tunnel berjalan di host yang sama, dapat memakai `BIND_IP=127.0.0.1`; jika tunnel berjalan di container terpisah, sesuaikan jaringan Docker.

## 5. Data dan backup

Data berada di Docker named volume `devrakit_data`. Restart atau rebuild tidak menghapus data.

Backup konsisten: hentikan aplikasi, salin database dari container yang dihentikan, lalu jalankan lagi.

```bash
docker compose stop devrakit
docker compose cp devrakit:/app/data/devrakit.sqlite ./devrakit-backup.sqlite
docker compose start devrakit
```

Simpan backup di tempat pribadi. **Jangan memakai `docker compose down -v` untuk update**, karena volume dan data akan hilang.

Update:
```bash
docker compose up -d --build
```

Lupa password:
```bash
docker compose exec -u www-data devrakit php /app/bin/account.php reset-password
```
Password sementara muncul di terminal. Login lalu segera ubah di Settings. Sesi sebelumnya menjadi tidak valid.

## 6. Pengujian sebelum dipakai

```bash
docker compose exec devrakit php -l /app/public/index.php
docker compose exec devrakit php -l /app/src/bootstrap.php
docker compose exec devrakit php -l /app/bin/account.php
```

Uji lewat browser: setup admin, buat project, buat phase, tambah task, checklist/uncheck, edit/hapus task, ubah tema, logout/login dan restart container. Pastikan data dan tema tetap tersimpan.

Catatan: paket dibuat untuk self-host. PHP/Docker belum dijalankan di lingkungan pembuatan; lakukan uji di perangkat sebelum membuka akses internet.
