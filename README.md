<p align="center">
  <img src="logo.png" width="120" alt="DevRakit">
</p>

<h1 align="center">DevRakit</h1>

<p align="center">
  <b>Build. Organize. Ship.</b>
</p>

<p align="center">
  A lightweight, self-hosted project roadmap and task manager.
</p>

![Version](https://img.shields.io/badge/version-1.0.0-green)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED)
![Database](https://img.shields.io/badge/Database-SQLite-003B57)
![Architecture](https://img.shields.io/badge/Architecture-AMD64-blue)

## Tentang DevRakit

Aplikasi personal untuk mengelola project, roadmap, dan
task checklist secara mandiri.

Dibangun menggunakan native PHP, SQLite, CSS, dan JavaScript
tanpa framework atau database server terpisah.

## Fitur

- Setup administrator pertama.
- Tidak ada registrasi publik.
- Manajemen banyak project.
- Manajemen phase dan task.
- Checklist dan progress otomatis.
- Dark mode dan light mode.
- Penyimpanan data menggunakan SQLite.
- Pengaturan password.
- Logout otomatis setelah 30 menit tidak aktif.

## Platform Support

| Platform | Architecture | Status |
|---|---|---|
| Linux PC | AMD64 | Tested |
| Windows + Docker Desktop | AMD64 | Not tested |
| Armbian | ARM64 | Planned |
| CasaOS pada STB | ARM64 | Planned |
| STB B860H | ARM64 | Planned |

## Docker Hub

https://hub.docker.com/r/aryasatyan666/devrakit

## 1. Quick Installation

Pastikan Docker sudah terpasang.

```bash
docker pull aryasatyan666/devrakit:1.0.0
```

Jalankan container:

```bash
docker run -d \
  --name devrakit \
  -p 8080:80 \
  -v devrakit_data:/app/data \
  --restart unless-stopped \
  aryasatyan666/devrakit:1.0.0
```

Buka aplikasi melalui browser:

http://localhost:8080

## 2. Initial Setup

Ambil kode setup administrator:

```bash
docker exec -u www-data devrakit \
  php /app/bin/account.php setup-code
```

Masukkan kode pada halaman Initial Setup.

Buat username dan password administrator.
Gunakan password minimal 12 byte dan maksimal 72 byte.

Tidak ada password default.

## 3. Build from Source

```bash
git clone https://github.com/aryasatyan666/DevRakit.git
cd DevRakit
docker compose up -d --build
docker compose ps
```

Gunakan metode ini sebagai alternatif Quick Installation,
bukan dijalankan bersamaan pada port yang sama.

Untuk setup admin melalui Docker Compose:

```bash
docker compose exec -u www-data devrakit \
  php /app/bin/account.php setup-code
```

## 4. Cara Penggunaan

1. Buka My Projects.
2. Klik New Project.
3. Tambahkan Phase.
4. Tambahkan Task.
5. Centang task yang sudah selesai.
6. Progress akan dihitung otomatis.
7. Gunakan Settings untuk mengganti tema atau password.

## 5. Data dan Backup

Data tersimpan di Docker named volume sehingga tidak
hilang saat container direstart.

Backup untuk instalasi Quick Installation:

```bash
docker stop devrakit
docker cp devrakit:/app/data/devrakit.sqlite ./devrakit-backup.sqlite
docker start devrakit
```

Jangan menghapus volume apabila ingin mempertahankan data.

## 6. Reset Password

```bash
docker exec -u www-data devrakit \
  php /app/bin/account.php reset-password
```

Login menggunakan password sementara, lalu segera
ubah password melalui Settings.

Untuk instalasi Docker Compose, gunakan
`docker compose exec -u www-data devrakit` sebagai
pengganti `docker exec -u www-data devrakit`.

## 7. HTTPS dan Domain

Untuk akses melalui internet, gunakan HTTPS melalui
reverse proxy atau Cloudflare Tunnel.

Aktifkan COOKIE_SECURE=1 ketika menggunakan HTTPS.

Jangan langsung membuka port HTTP ke internet.

## Roadmap

- [x] Core project management
- [x] Roadmap and task checklist
- [x] Administrator authentication
- [x] Dark and light themes
- [x] SQLite persistent storage
- [x] Docker AMD64 release
- [ ] ARM64 Docker image
- [ ] Armbian support
- [ ] CasaOS integration
- [ ] STB B860H testing

---

<p align="center">
  <b>DevRakit — Build. Organize. Ship.</b>
</p>
