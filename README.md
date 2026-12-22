# Bioz

SaaS shortlink, link afiliasi, dan halaman bio untuk **bioz.my.id**. PHP native (7.3+), MariaDB/MySQL, tanpa framework dan tanpa Docker.

> **Status:** Batch 1–4 selesai (akun, shortlink, halaman bio, billing, admin, analitik). REST API, `docs/API.md`, dan README lengkap dibuat di batch 5. Rincian ada di [`progress.md`](progress.md).

## Struktur

```
bin/         migrate.php, build-schema.php (CLI)
config/      config.php (dari .env), routes.php, reserved_slugs.php
controllers/ HTTP controller
core/        kernel, router, database, sesi, CSRF, rate limiter, mailer, view
cron/        cleanup.php
database/    migrations/*.sql dan schema.sql (hasil generate)
deploy/      contoh konfigurasi Nginx
models/      akses tabel
services/    logika bisnis (akun, paket, auth API)
views/       template PHP
public/      SATU-SATUNYA folder yang boleh diakses web (front controller + aset)
resources/   sumber CSS Tailwind
storage/     upload, log, sesi (harus writable)
tests/       lint dan test suite tanpa dependensi
```

## Prasyarat

- PHP **7.3 atau lebih baru** dengan `pdo_mysql`, `mbstring`, `openssl`, `json`, `fileinfo` (dan `gd` untuk upload gambar di batch 3)
- MariaDB 10.11+ atau MySQL 8.0+
- Apache (`mod_rewrite`, `AllowOverride All`) atau Nginx + PHP-FPM
- Node.js hanya bila ingin membangun ulang CSS; hasil build sudah ikut di repo

## Instalasi lokal

```bash
cp .env.example .env          # isi DB_*, set APP_ENV=local, APP_URL boleh kosong
mysql -e "CREATE DATABASE bioz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php bin/migrate.php           # atau impor database/schema.sql
php -S 127.0.0.1:8000 -t public public/router.php
```

Dengan `MAIL_DRIVER=log`, email ditulis ke `storage/logs/mail-*.log`. Bila `APP_ENV=local`, tautan verifikasi dan reset juga ditampilkan di layar.

## Produksi

1. Unggah seluruh proyek, lalu arahkan **document root ke `public/`**.
   - Shared hosting yang tidak bisa mengubah document root: unggah ke `public_html/`. File `.htaccess` di root meneruskan semua permintaan ke `public/` dan memblokir folder kode.
   - VPS Nginx: lihat [`deploy/nginx.conf.example`](deploy/nginx.conf.example).
2. Buat `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://bioz.my.id` (dipakai untuk tautan email), `APP_KEY` acak, `FORCE_HTTPS=true`, dan `MAIL_DRIVER=smtp` atau `mail`.
3. Pastikan `storage/` dapat ditulis oleh PHP.
4. `php bin/migrate.php` (ulangi setiap kali memperbarui kode).
   Daftar lewat `/register`, lalu jadikan akun itu super admin: `php bin/make-admin.php email@anda.com`.
5. Cron setiap 5 menit: `*/5 * * * * php /path/bioz/cron/cleanup.php >/dev/null 2>&1`
6. Di belakang CDN atau reverse proxy, isi `TRUSTED_PROXIES` supaya IP asli terbaca.

## Pengujian

```bash
php tests/lint.php   # parse + load semua file
php tests/run.php    # perlu database berakhiran _test (default bioz_test; DIHAPUS setiap run)
```

`database/schema.sql` dibuat dari migrasi: setelah menambah migrasi jalankan `php bin/build-schema.php`.

## Membangun ulang CSS

```bash
npm install && npm run build
```
