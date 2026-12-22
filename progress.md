# Progress Bioz

**Diperbarui:** 22 Desember 2026
**Perkiraan total:** ± 25% (batch 1 dari 5 selesai; batch 2–5 belum dimulai)

Keterangan: `[x]` selesai dan teruji · `[~]` sebagian · `[ ]` belum

## Fase

| Batch | Cakupan | Status |
|---|---|---|
| 1 | Struktur, skema DB, konfigurasi, auth, router | `[x]` Selesai |
| 2 | Shortlink & afiliasi, redirect | `[ ]` Berikutnya |
| 3 | Bio builder & kompresi upload | `[ ]` |
| 4 | Billing/kuota, admin, analitik | `[ ]` |
| 5 | REST API, `docs/API.md`, README lengkap | `[ ]` |

## Batch 1: detail

- [x] Struktur `config/ core/ controllers/ models/ services/ public/`, autoloader PSR-4 tanpa Composer
- [x] 6 migrasi + `database/schema.sql` (utf8mb4_unicode_ci), 3 paket awal (Free, Pro, Business)
- [x] Konfigurasi `.env`, router, kernel HTTP, halaman error HTML/JSON
- [x] Daftar (honeypot, rate limit), masuk/keluar, verifikasi email, lupa/reset password
- [x] Kelola sesi/perangkat (cabut satu atau semua), ubah profil dan password
- [x] Workspace per akun + peran (owner/admin/editor/viewer), pergantian workspace
- [x] Keamanan: CSRF, Argon2id (fallback bcrypt), rate limit berbasis DB, CSP dan header HTTP, escape output
- [x] Halaman publik (beranda, harga), dashboard awal, tema terang/gelap/ikuti perangkat, responsif
- [x] Rewrite Apache (`.htaccess`), contoh Nginx, cron pembersihan
- [~] API key Bearer: model, middleware, scope, batas per paket, dan header rate limit sudah teruji. UI pembuatan key dan endpoint `/api/v1` ada di batch 5.
- [~] README: panduan instalasi dasar sudah ada; versi lengkap di batch 5.

## Pengujian yang sudah dilakukan

- `tests/run.php`: **24 lulus, 0 gagal** (164 assertion) di PHP 7.3.33, 7.4.33, dan 8.0.30, database MariaDB 10.11.20, tanpa warning.
- `tests/lint.php`: semua file PHP bersih di 7.3; juga bersih di 8.2 dan 8.4.
- Alur daftar → verifikasi → masuk → keluar diuji lewat HTTP nyata; screenshot Chromium desktop dan mobile (tanpa error konsol atau pelanggaran CSP).

## Belum diuji (keterbatasan lingkungan pengembangan)

- Suite penuh di PHP 8.2–8.4: koneksi DB di runtime WASM yang dipakai rusak pada versi itu.
- Apache `.htaccess` dan Nginx + PHP-FPM sungguhan.
- MySQL 8 (baru MariaDB 10.11).
- Pengiriman email via SMTP atau `mail()` ke server nyata (baru driver `log`/`array`).

## Keputusan arsitektur

- Slug shortlink dan halaman bio berbagi satu tabel `slugs` (peka huruf besar/kecil), jadi tidak mungkin bentrok. Slug yang dilepas hanya bisa dipakai lagi oleh workspace yang sama.
- Setiap data konten memuat `workspace_id`; pencarian memakai `findForWorkspace()`.
- Link dan halaman bio memakai soft delete. Token email, token sesi, dan API key hanya disimpan sebagai hash. Analitik tidak menyimpan alamat IP.
- Waktu disimpan UTC dan ditampilkan sesuai `APP_TIMEZONE` (Asia/Jakarta).
- CSP `script-src 'self'`: tanpa JS inline atau CDN. Tailwind di-build statis dan hasilnya di-commit.
- `APP_URL` kosong di produksi otomatis menjadi `https://bioz.my.id`, sehingga tautan email tidak pernah diambil dari header `Host`.
- Email dikirim setelah respons (deferred) agar lama SMTP tidak membocorkan apakah email terdaftar.

## Blocker

Tidak ada.

## Tugas berikutnya (batch 2)

- [ ] CRUD shortlink: slug Base62 otomatis atau alias (sesuai paket), reserved route, nonaktif, jadwal kedaluwarsa, hapus
- [ ] Validasi URL ketat (tolak `javascript:`, `data:`, `file:`, host internal)
- [ ] Redirect 302 (default) / 301, link berpassword, interstitial/disclosure
- [ ] Mode afiliasi: nama produk, harga, badge marketplace, sub-ID/UTM otomatis
- [ ] Routing geo/perangkat, pencatatan klik asinkron
- [ ] Penegakan kuota link per paket
