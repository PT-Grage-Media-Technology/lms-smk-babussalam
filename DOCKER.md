# Docker Setup

Project ini memakai PHP lama dengan fungsi `mysql_*`, jadi container web memakai PHP 5.6.

## Jalankan

```bash
docker compose up -d --build
```

Akses aplikasi:

- Web: http://localhost:8080
- phpMyAdmin: http://localhost:8081

Database lokal Docker:

- Host dari aplikasi: `db`
- Host dari laptop: `127.0.0.1:3307`
- Database: `diponegoro_db`
- User: `diponegoro_db`
- Password: `diponegoro@123smk`
- Root password: `root`

## Kalau database pernah terlanjur salah

Import `diponegoro.sql` hanya berjalan saat volume database pertama kali dibuat. Kalau sebelumnya container sudah pernah jalan dengan database lama, reset volume dulu:

```bash
docker compose down -v
docker compose up -d --build
```

## Cek log

```bash
docker compose logs -f web
docker compose logs -f db
```
