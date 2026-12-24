# Progress Bioz

**Diperbarui:** 24 Desember 2026
**Status:** kelima batch, batch lanjutan 6 (audiens, SEO, visual), dan batch 7 (shortlink tamu) selesai dikerjakan. Sebelum dipakai di produksi, uji dulu hal di bagian "Belum diuji".

Keterangan: `[x]` selesai dan teruji · `[~]` sebagian · `[ ]` belum

## Fase

| Batch | Cakupan | Status |
|---|---|---|
| 1 | Struktur, skema DB, konfigurasi, auth, router | `[x]` Selesai |
| 2 | Shortlink & afiliasi, redirect | `[x]` Selesai |
| 3 | Bio builder & kompresi upload | `[x]` Selesai |
| 4 | Billing/kuota, admin, analitik | `[x]` Selesai |
| 5 | REST API, `docs/API.md`, README lengkap | `[x]` Selesai |
| 6 | Audiens lebih luas, SEO, visual SVG | `[x]` Selesai |
| 7 | Shortlink tamu di banner beranda | `[x]` Selesai |

## Batch 1: fondasi

- [x] Struktur `config/ core/ controllers/ models/ services/ public/`, autoloader PSR-4 tanpa Composer
- [x] 6 migrasi + `database/schema.sql` (utf8mb4_unicode_ci), paket awal Free (Rp0), Starter (Rp25.000), Premium (Rp100.000)
- [x] Daftar, masuk/keluar, verifikasi email, reset password, kelola sesi/perangkat, profil
- [x] Workspace + peran (owner/admin/editor/viewer), CSRF, rate limit, CSP, tema terang/gelap/otomatis

## Batch 2: shortlink & afiliasi

- [x] CRUD shortlink: slug Base62 atau alias, reserved route, nonaktif, jadwal kedaluwarsa, hapus, kuota
- [x] Validasi URL (tolak `javascript:`, `data:`, `file:`, host internal, domain diblokir)
- [x] Redirect 302/301, link berpassword, interstitial/disclosure, badge marketplace, UTM/sub-ID
- [x] Routing geo/perangkat, pencatatan klik setelah respons, unik harian tanpa menyimpan IP

## Batch 3: halaman bio

- [x] Builder blok (link, produk, sosial, teks, pengumuman, embed, pemisah), urut seret, tema, pratinjau
- [x] Upload gambar dikompres ulang (WebP bila didukung GD, jika tidak JPEG/PNG)

## Batch 4: billing, admin, analitik

- [x] Billing prabayar: invoice, transfer manual + konfirmasi admin, webhook bertanda tangan, masa coba, masa tenggang
- [~] Midtrans, Xendit, Tripay: diuji dengan server tiruan; belum dengan sandbox asli
- [x] Analitik (ringkasan, harian, sumber, perangkat, negara) dan ekspor CSV/XLSX sesuai paket
- [x] Panel super admin: pengguna, pembayaran, paket & harga, laporan & moderasi, domain diblokir, pengaturan, log audit
- [x] Laporan penyalahgunaan publik (`/report`)
- [x] Tim (tambah/ubah peran/keluarkan anggota) dan domain kustom (verifikasi TXT)

## Batch 5: API dan dokumentasi

- [x] REST API `/api/v1`: akun, shortlink, halaman bio & blok, analitik; API key dengan scope dan rate limit
- [x] Webhook keluar bertanda tangan dengan pengiriman ulang
- [x] Dashboard "API & Webhook"
- [x] `docs/API.md` dan `README.md`

## Batch 6: audiens, SEO, visual

- [x] 12 peran (`config/personas.php`) dengan halaman `/untuk/<peran>`, template bio, dan pertanyaan peran saat daftar
- [x] Blok baru: tombol WhatsApp, jadwal, tanya jawab, resep, kode/ID; ikon pada tombol link; produk bisa ditandai milik sendiri
- [x] Bagikan & QR (SVG/PNG, dibuat di browser) untuk halaman bio dan shortlink
- [x] SEO: `robots.txt`, `sitemap.xml`, kanonik, Open Graph + gambar, data terstruktur, opsi noindex
- [x] Visual SVG: ikon Lucide di seluruh antarmuka, latar hero dan ajakan, ilustrasi alur; beranda dan halaman harga ditata ulang
- [ ] Ukur dengan Google Search Console dan Rich Results Test setelah tayang (belum bisa dari lingkungan ini)

## Batch 7: shortlink tamu

- [x] Form "Coba shortlink tanpa daftar" di banner beranda; pengguna masuk diarahkan ke dashboard
- [x] Alias acak huruf kecil saja (7 karakter), kedaluwarsa tepat 3 hari, satu link aktif per perangkat (cookie perangkat + hash IP, hanya hash yang disimpan)
- [x] Link tamu tinggal di workspace sistem khusus (migrasi 008) sehingga alur slug/redirect/analitik yang ada terpakai; yang kedaluwarsa dibersihkan `cron/cleanup.php`

## Pengujian

- `tests/run.php`: **90 lulus, 0 gagal** di PHP 7.3.33 dan 8.0.30, MariaDB 10.11.
- `tests/lint.php`: semua file PHP bersih di 7.3 dan 8.4.
- `database/schema.sql` berhasil diimpor ke database kosong.
- Alur API dicoba lewat HTTP (buat, ubah, hapus shortlink; galat 400/401/404).
- Screenshot Chromium desktop dan mobile halaman utama, halaman audiens, halaman bio, dan dashboard (tanpa error konsol atau pelanggaran CSP).
- Dialog bagikan diuji di Chromium: QR hasil render terbaca oleh dekoder (OpenCV), unduhan SVG/PNG berjalan.

## Belum diuji (keterbatasan lingkungan pengembangan)

- Apache `.htaccess` dan Nginx + PHP-FPM sungguhan (pengembangan memakai PHP-WASM).
- Suite penuh di PHP 8.1 ke atas: koneksi database di runtime WASM yang dipakai rusak pada versi baru.
- MySQL 8 (baru MariaDB 10.11).
- Email lewat SMTP atau `mail()` ke server nyata (baru driver `log`/`array`).
- Sandbox payment gateway asli.

## Keputusan arsitektur

- Slug shortlink dan halaman bio berbagi satu tabel `slugs` (peka huruf besar/kecil), jadi tidak bisa bentrok. Slug yang dilepas hanya bisa dipakai lagi oleh workspace yang sama.
- Setiap data konten memuat `workspace_id`; pencarian selalu dibatasi workspace.
- Link dan halaman bio memakai soft delete. Token email, token sesi, dan API key hanya disimpan sebagai hash.
- Waktu disimpan UTC dan ditampilkan sesuai `APP_TIMEZONE` (Asia/Jakarta).
- CSP `script-src 'self'`: tanpa JS inline atau CDN. Tailwind di-build statis dan hasilnya di-commit.

## Aturan yang dipilih (bisa diubah)

- Prabayar, tanpa perpanjangan otomatis; masa tenggang 7 hari.
- Perpanjangan dihitung dari akhir periode lama; upgrade mengubah sisa nilai menjadi tambahan waktu; downgrade menunggu periode habis.
- Satu masa coba per workspace. Refund tidak langsung mencabut akses.
- Paket tanpa batas waktu (diberikan admin) hanya bisa diganti oleh admin.
- Batas selain harga, shortlink, dan halaman bio pada Starter/Premium adalah usulan; ubah di Admin → Paket.

## Kemungkinan lanjutan (di luar 5 batch)

- [ ] Undangan tim lewat email (sekarang anggota harus sudah punya akun)
- [ ] Unggah gambar lewat API
- [ ] Penerbitan SSL otomatis untuk domain kustom
