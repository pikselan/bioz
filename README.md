# Bioz

SaaS shortlink, link afiliasi, dan halaman bio untuk **bioz.my.id**. PHP native (7.3+), MariaDB/MySQL, tanpa framework, tanpa Composer, dan tanpa Docker.

- REST API: [`docs/API.md`](docs/API.md)
- Status pengerjaan dan hal yang belum diuji: [`progress.md`](progress.md)

## Fitur

- **Shortlink & afiliasi:** alias kustom, redirect 302/301, kedaluwarsa, password, routing negara/perangkat/OS, UTM dan sub-ID, halaman disclosure, badge marketplace.
- **Halaman bio:** blok link, produk, media sosial, teks, pengumuman, video/musik, pemisah; urut seret; tema terang/gelap; gambar dikompres otomatis.
- **Analitik:** klik dan kunjungan harian, sumber, perangkat, negara, CTR per blok, ekspor CSV/XLSX. Alamat IP pengunjung tidak disimpan.
- **Billing prabayar:** transfer manual, Midtrans, Xendit, Tripay, masa coba dan masa tenggang.
- **Tim & domain kustom:** peran owner/admin/editor/viewer; domain sendiri dengan verifikasi DNS.
- **Developer:** REST API dengan scope dan rate limit, webhook bertanda tangan.
- **Panel super admin:** pengguna, pembayaran, paket dan harga, laporan penyalahgunaan, domain diblokir, pengaturan, log audit.

## Paket bawaan

Semua angka dan fitur bisa diubah di **Admin → Paket**.

| | Free | Starter | Premium |
|---|---|---|---|
| Harga per bulan | Rp0 | Rp25.000 | Rp100.000 |
| Shortlink | 25 | 500 | tanpa batas |
| Halaman bio | 2 | 10 | tanpa batas |
| Blok per halaman | 20 | 50 | 100 |
| Riwayat analitik | 7 hari | 90 hari | 365 hari |
| Alias, produk, UTM, password, routing, ekspor | – | ✓ | ✓ |
| Anggota tim | 1 | 1 | 10 |
| API | – | baca | baca dan tulis |
| Webhook, domain kustom (3) | – | – | ✓ |
| Masa coba | – | 14 hari | – |

Jadwal kedaluwarsa tersedia di semua paket. Label "Dibuat dengan Bioz" bisa dihapus mulai Starter.

## Persyaratan

- PHP **7.3 atau lebih baru** dengan `pdo_mysql`, `mbstring`, `openssl`, `json`, `fileinfo`
- `gd` untuk upload gambar; `curl` untuk payment gateway dan webhook; `zip` untuk ekspor XLSX
- `exif` (opsional) untuk memutar foto ponsel dengan benar
- MariaDB 10.11+ atau MySQL 8.0+
- Apache 2.4 (`mod_rewrite`, `AllowOverride All`) atau Nginx + PHP-FPM
- Node.js hanya bila ingin membangun ulang CSS; hasil build sudah ikut di repo

## Instalasi lokal

```bash
cp .env.example .env          # isi DB_*, set APP_ENV=local, APP_URL boleh kosong
mysql -e "CREATE DATABASE bioz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php bin/migrate.php
php -S 127.0.0.1:8000 -t public public/router.php
```

Dengan `MAIL_DRIVER=log`, email ditulis ke `storage/logs/mail-*.log`. Bila `APP_ENV=local`, tautan verifikasi dan reset juga ditampilkan di layar.

Jadikan akun Anda super admin setelah mendaftar lewat `/register`:

```bash
php bin/make-admin.php email@anda.com
```

## Produksi

### 1. Unggah kode

- **VPS:** letakkan proyek di mis. `/var/www/bioz` dan arahkan **document root ke `public/`**. Contoh Nginx: [`deploy/nginx.conf.example`](deploy/nginx.conf.example). Apache: `DocumentRoot /var/www/bioz/public` dengan `AllowOverride All`.
- **Shared hosting** yang tidak bisa mengubah document root: unggah seluruh proyek ke `public_html/`. `.htaccess` di root meneruskan permintaan ke `public/` dan memblokir folder kode. Setelah unggah, pastikan `https://domain/.env` menjawab **403**.

### 2. Konfigurasi

```bash
cp .env.example .env
php -r "echo bin2hex(random_bytes(32));"   # untuk APP_KEY
```

Minimal isi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://bioz.my.id`, `APP_KEY`, `FORCE_HTTPS=true`, `DB_*`, `MAIL_*`. Penjelasan tiap variabel ada di `.env.example`.

Pastikan `storage/` (termasuk `logs`, `sessions`, `uploads`) dapat ditulis oleh PHP.

### 3. Database

```bash
php bin/migrate.php
```

Tanpa SSH: impor `database/schema.sql` lewat phpMyAdmin (hanya untuk instalasi baru).

### 4. Super admin

Daftar lewat `/register`, lalu `php bin/make-admin.php email@anda.com`. Tanpa SSH, jalankan di phpMyAdmin:

```sql
UPDATE users SET role = 'super_admin', email_verified_at = UTC_TIMESTAMP() WHERE email = 'email@anda.com';
```

Panel ada di `/admin`.

### 5. Cron (wajib)

```
*/5 * * * * php /path/ke/bioz/cron/cleanup.php >/dev/null 2>&1
```

Cron mengirim ulang webhook, mengakhiri langganan dan invoice yang lewat waktu, dan membersihkan data lama.

### 6. Memperbarui

Cadangkan database, unggah kode baru, lalu `php bin/migrate.php`.

## Email

`MAIL_DRIVER=smtp` (disarankan) memakai `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ENCRYPTION` (`tls` atau `ssl`). `MAIL_DRIVER=mail` memakai fungsi `mail()` server. Atur SPF dan DKIM domain pengirim agar email verifikasi tidak masuk spam.

## Pembayaran

Pilih dengan `BILLING_GATEWAY`. Paket bersifat prabayar: tidak ada penagihan otomatis.

| Gateway | Variabel | URL callback yang didaftarkan |
|---|---|---|
| `manual` | `MANUAL_PAYMENT_INSTRUCTIONS` (atau isi di Admin → Pengaturan) | – |
| `midtrans` | `MIDTRANS_SERVER_KEY`, `MIDTRANS_SIGNATURE_KEY` | `https://bioz.my.id/api/v1/webhooks/billing/midtrans` |
| `xendit` | `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN` | `https://bioz.my.id/api/v1/webhooks/billing/xendit` |
| `tripay` | `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`, `TRIPAY_MERCHANT_CODE`, `TRIPAY_CHANNELS` | `https://bioz.my.id/api/v1/webhooks/billing/tripay` |

- `BILLING_PRODUCTION=false` memakai sandbox gateway. **Uji satu transaksi sandbox sampai paket aktif** sebelum membuka penjualan.
- Transfer manual: pelanggan melaporkan transfer, lalu super admin mengonfirmasi di Admin → Pembayaran. Penjualan tertutup selama instruksi rekening kosong.
- Harga tahunan bernilai 0 berarti hanya dijual bulanan.

Aturan langganan: masa tenggang 7 hari; perpanjangan dihitung dari akhir periode lama; upgrade mengubah sisa nilai menjadi tambahan waktu; downgrade menunggu periode habis; satu masa coba per workspace; refund tidak otomatis mencabut akses.

## Domain kustom

Pelanggan Premium menambah domain di **Dashboard → Domain**, lalu memasang record `TXT _bioz-verify.<domain>` dan `CNAME` ke `bioz.my.id`.

Yang harus disiapkan pengelola server untuk tiap domain:

1. Web server meneruskan domain itu ke Bioz (`server_name` di Nginx, `ServerAlias` di Apache, atau alias domain di cPanel).
2. Sertifikat SSL (mis. `certbot`, atau lewat CDN). Bioz tidak menerbitkan sertifikat sendiri.

## Keamanan

- Password di-hash bcrypt; token sesi, email, dan API key hanya disimpan sebagai hash.
- CSRF di semua form, CSP `script-src 'self'`, rate limit pada login, pendaftaran, API, dan laporan.
- URL tujuan divalidasi (hanya `http`/`https` publik) dan bisa diblokir per domain.
- Di belakang CDN atau reverse proxy, isi `TRUSTED_PROXIES` supaya IP asli dan HTTPS terbaca. Jangan isi `*` bila server bisa diakses langsung.
- Jangan commit `.env`. Jangan jalankan `APP_DEBUG=true` di produksi.

## Cadangan

Cadangkan database **dan** `storage/uploads/` (atau `UPLOAD_PATH`):

```bash
mysqldump --single-transaction bioz | gzip > bioz-$(date +%F).sql.gz
tar czf bioz-uploads-$(date +%F).tar.gz storage/uploads
```

Simpan juga salinan `.env`.

## Struktur

```
bin/         migrate.php, build-schema.php, make-admin.php (CLI)
config/      config.php (dari .env), routes.php, reserved_slugs.php
controllers/ HTTP controller; Api/ untuk REST dan callback pembayaran
core/        kernel, router, database, sesi, CSRF, rate limiter, mailer, view
cron/        cleanup.php
database/    migrations/*.sql dan schema.sql (hasil generate)
deploy/      contoh konfigurasi Nginx
docs/        API.md
models/      akses tabel
services/    logika bisnis; Payments/ untuk gateway
views/       template PHP
public/      SATU-SATUNYA folder yang boleh diakses web (front controller + aset)
resources/   sumber CSS Tailwind
storage/     upload, log, sesi (harus writable)
tests/       lint dan test suite tanpa dependensi
```

## Pengujian

```bash
php tests/lint.php   # parse + load semua file
php tests/run.php    # perlu database berakhiran _test (default bioz_test; DIHAPUS setiap run)
php tests/run.php ApiTest   # sebagian saja
```

`database/schema.sql` dibuat dari migrasi: setelah menambah migrasi jalankan `php bin/build-schema.php`.

## Membangun ulang CSS

```bash
npm install && npm run build
```

## Pemecahan masalah

| Gejala | Periksa |
|---|---|
| Semua halaman selain beranda 404 | `mod_rewrite`/`AllowOverride`, atau `try_files` di Nginx |
| Galat 500 | `storage/logs/`, hak tulis `storage/`, kredensial database |
| "Sesi kedaluwarsa" terus muncul | `APP_URL`, `SESSION_SECURE`, `TRUSTED_PROXIES` di belakang proxy |
| Email tidak terkirim | `MAIL_DRIVER` masih `log`, kredensial SMTP, `storage/logs/` |
| Webhook tidak diulang / langganan tidak berakhir | cron belum jalan |
| API key ditolak di Apache + CGI | pastikan `public/.htaccess` ikut terunggah (meneruskan header `Authorization`) |
