# Bioz REST API v1

Alamat dasar: `https://bioz.my.id/api/v1`

API dipakai dari server ke server (CORS tidak diaktifkan, jadi jangan menaruh API key di JavaScript browser).

- [Autentikasi](#autentikasi)
- [Format](#format)
- [Galat](#galat)
- [Akun](#akun)
- [Shortlink](#shortlink)
- [Halaman bio](#halaman-bio)
- [Analitik](#analitik)
- [Webhook keluar](#webhook-keluar)
- [Notifikasi pembayaran (masuk)](#notifikasi-pembayaran-masuk)

## Autentikasi

Buat API key di **Dashboard → API & Webhook** (pemilik dan admin workspace). Key hanya ditampilkan sekali. Kirim di setiap permintaan:

```
Authorization: Bearer bioz_0123456789abcdef...
```

Key terikat pada satu workspace dan pada pengguna yang membuatnya. Key tidak berlaku lagi bila dicabut, kedaluwarsa, atau pengguna itu dikeluarkan dari workspace.

### Akses per paket (bawaan, bisa diubah super admin)

| Paket | Akses | Batas permintaan | Jumlah key |
|---|---|---|---|
| Free | tidak ada | – | 0 |
| Starter | baca saja | 120/menit | 2 |
| Premium | baca dan tulis | 600/menit | 10 |

Respons untuk API key yang valid memuat `X-RateLimit-Limit`, `X-RateLimit-Remaining`, dan `X-RateLimit-Reset`. Bila terlampaui, API menjawab `429` dengan `Retry-After` (detik).

Membuat shortlink juga dibatasi 300 per jam per workspace, dan halaman bio 30 per jam.

### Izin (scope)

| Scope | Boleh |
|---|---|
| `read` | membaca akun, shortlink, dan halaman bio |
| `links:write` | membuat, mengubah, menghapus shortlink |
| `bio:write` | membuat, mengubah, menghapus halaman bio dan blok |
| `analytics:read` | membaca analitik |

Scope tulis juga mensyaratkan paket dengan akses penuh, email pemilik key sudah diverifikasi, dan perannya bukan `viewer`.

## Format

- Body permintaan `POST` dan `PATCH` harus JSON dengan `Content-Type: application/json`. Field yang tidak dikenal ditolak.
- Bila hosting Anda memblokir `PATCH`/`DELETE`, kirim `POST` dengan header `X-HTTP-Method-Override: PATCH` (atau `DELETE`).
- Data tunggal: `{"data": {...}}`. Daftar: `{"data": [...], "meta": {"page", "per_page", "total", "total_pages"}}`.
- Parameter daftar: `page` (mulai 1) dan `per_page` (bawaan 20, maksimal 100).
- Waktu pada respons dalam UTC (`2026-12-22T10:00:00Z`). Pada permintaan, sertakan zona (`2027-01-31T23:59:00+07:00`); tanpa zona dianggap waktu aplikasi (bawaan Asia/Jakarta).

## Galat

```json
{ "code": "validation_failed", "message": "URL wajib diisi.", "errors": { "url": ["URL wajib diisi."] } }
```

`errors` hanya ada untuk galat validasi. Pakai `code`, bukan `message`, untuk logika program.

| HTTP | `code` | Arti |
|---|---|---|
| 400 | `invalid_json` | Body bukan JSON yang valid |
| 401 | `unauthenticated`, `invalid_api_key` | Key tidak ada, salah, dicabut, atau kedaluwarsa |
| 403 | `plan_has_no_api_access`, `plan_read_only` | Paket tidak mengizinkan |
| 403 | `insufficient_scope` | Key tidak punya scope yang diperlukan |
| 403 | `email_unverified`, `forbidden`, `account_inactive` | Akun, peran, atau workspace tidak boleh |
| 404 | `not_found` | Data tidak ada di workspace ini |
| 405 | `method_not_allowed` | Metode salah |
| 415 | `unsupported_media_type` | Body tidak dikirim sebagai JSON |
| 422 | `validation_failed` | Isian tidak valid |
| 422 | `quota_exceeded`, `plan_feature_required` | Kuota penuh atau fitur tidak ada di paket |
| 422 | `alias_taken`, `alias_reserved`, `domain_blocked` | Alias dipakai/dipesan sistem, atau domain tujuan diblokir |
| 429 | `rate_limited` | Terlalu banyak permintaan |
| 500 | `server_error` | Kesalahan di server |

## Akun

### `GET /me` — scope `read`

Mengembalikan pengguna, workspace (beserta peran), paket aktif, pemakaian (`links`, `bio_pages`, `members`, `api_keys`, `custom_domains`), dan info API key yang dipakai.

```bash
curl https://bioz.my.id/api/v1/me -H "Authorization: Bearer $BIOZ_KEY"
```

## Shortlink

| Metode dan path | Scope | Keterangan |
|---|---|---|
| `GET /links` | `read` | Daftar |
| `POST /links` | `links:write` | Buat → `201` |
| `GET /links/{id}` | `read` | Detail |
| `PATCH /links/{id}` | `links:write` | Ubah; hanya field yang dikirim |
| `DELETE /links/{id}` | `links:write` | Hapus → `204` |
| `GET /links/{id}/analytics` | `analytics:read` | Lihat [Analitik](#analitik) |

Parameter `GET /links`: `q` (cari di judul, slug, URL, nama produk), `status` (`active`, `disabled`, `expired`, `suspended`), `kind` (`standard`, `affiliate`), `sort` (`clicks`; bawaan terbaru).

### Field

| Field | Tipe | Keterangan |
|---|---|---|
| `url` | teks | **Wajib saat membuat.** `http`/`https` publik |
| `alias` | teks | 3–64 karakter, disimpan dengan huruf kecil; tanpa ini slug dibuat acak. Paket Starter ke atas |
| `title` | teks | Bawaan: nama produk atau host tujuan |
| `kind` | `standard` \| `affiliate` | Bawaan `standard` |
| `redirect_type` | `301` \| `302` | Bawaan `302` |
| `is_active` | boolean | |
| `show_interstitial`, `disclosure_text` | boolean, teks | Halaman antara untuk disclosure afiliasi |
| `product_name`, `product_price` | teks, angka | |
| `marketplace` | `shopee` \| `tokopedia` \| `tiktok` \| `other` | Dideteksi otomatis untuk link afiliasi |
| `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` | teks | Paket dengan UTM builder |
| `sub_id`, `sub_id_param` | teks | Sub-ID ditambahkan ke URL tujuan dengan nama parameter `sub_id_param` |
| `expires_at`, `expired_url` | waktu, URL | Paket dengan jadwal kedaluwarsa |
| `password`, `remove_password` | teks 4–72, boolean | Paket dengan link berpassword |
| `routing_rules` | array | Maks. 10 aturan `{"type": "country"\|"device"\|"os", "value": "...", "url": "..."}` |

Nilai routing: negara = kode 2 huruf; perangkat = `mobile`, `desktop`, `tablet`; OS = `android`, `ios`, `windows`, `macos`, `linux`.

```bash
curl -X POST https://bioz.my.id/api/v1/links \
  -H "Authorization: Bearer $BIOZ_KEY" -H "Content-Type: application/json" \
  -d '{"url":"https://shopee.co.id/produk-123","alias":"sepatu","kind":"affiliate","product_price":150000}'
```

```json
{
  "data": {
    "id": 12,
    "slug": "sepatu",
    "short_url": "https://bioz.my.id/sepatu",
    "title": "shopee.co.id",
    "url": "https://shopee.co.id/produk-123",
    "kind": "affiliate",
    "redirect_type": 302,
    "status": "active",
    "is_active": true,
    "expires_at": null,
    "expired_url": null,
    "has_password": false,
    "show_interstitial": false,
    "disclosure_text": null,
    "product_name": null,
    "product_price": 150000,
    "currency": "IDR",
    "marketplace": "shopee",
    "sub_id": null,
    "sub_id_param": null,
    "utm_source": null,
    "utm_medium": null,
    "utm_campaign": null,
    "utm_term": null,
    "utm_content": null,
    "routing_rules": [],
    "clicks": 0,
    "last_clicked_at": null,
    "created_at": "2026-12-22T10:00:00Z",
    "updated_at": "2026-12-22T10:00:00Z"
  }
}
```

## Halaman bio

| Metode dan path | Scope | Keterangan |
|---|---|---|
| `GET /bio-pages` | `read` | Daftar (tanpa blok) |
| `POST /bio-pages` | `bio:write` | Buat → `201`; `slug` dan `display_name` wajib |
| `GET /bio-pages/{id}` | `read` | Detail beserta `blocks` |
| `PATCH /bio-pages/{id}` | `bio:write` | Ubah pengaturan |
| `DELETE /bio-pages/{id}` | `bio:write` | Hapus → `204` |
| `POST /bio-pages/{id}/blocks` | `bio:write` | Tambah blok → `201`; `type` wajib |
| `PATCH /bio-pages/{id}/blocks/{blockId}` | `bio:write` | Ubah blok |
| `DELETE /bio-pages/{id}/blocks/{blockId}` | `bio:write` | Hapus blok → `204` |
| `POST /bio-pages/{id}/blocks/reorder` | `bio:write` | `{"block_ids": [3, 1, 2]}` berisi **semua** blok halaman |

Gambar (avatar dan gambar blok) hanya bisa diunggah dari dashboard.

### Field halaman

`slug`, `display_name` (maks. 100), `bio` (maks. 500), `theme` (`auto`, `light`, `dark`), `accent_color` (`#rrggbb`), `button_style` (`rounded`, `pill`, `square`), `background` (`gradient`, `plain`, `dots`), `is_published`, `is_indexable` (boleh tampil di mesin pencari; default `true`), `show_branding` (mematikannya perlu paket Starter ke atas), `seo_title`, `seo_description`.

Template peran (dosen, kuliner, gaming, dan lainnya) hanya tersedia di dashboard.

### Blok

| `type` | Field |
|---|---|
| `link` | `title` (wajib), `url` atau `link_id` (salah satu wajib), `icon` |
| `whatsapp` | `title` (wajib), `phone` (wajib; `0812…` otomatis menjadi `62812…`), `message` (pesan awal, maks. 300), `icon` |
| `product` | `title` (wajib), `url` atau `link_id`, `price`, `marketplace`, `cta_label`, `affiliate` (default `true`; `false` untuk produk sendiri, tanpa catatan afiliasi). Paket Starter ke atas |
| `social` | `items`: `[{"platform": "instagram", "url": "@namaku"}]`, maks. 12 |
| `schedule` | `items`: `[{"when": "Senin 19.00", "what": "Les Matematika"}]` (maks. 14 baris), `title`, `text` (catatan) |
| `faq` | `items`: `[{"q": "Bisa online?", "a": "Bisa."}]` (maks. 10), `title` |
| `recipe` | `title` (wajib), `ingredients` dan `steps` (wajib; array teks atau satu teks dengan satu butir per baris; maks. 40 bahan, 30 langkah), `servings`, `minutes`, `text`, `url` |
| `code` | `title` (wajib, mis. "Kode voucher"), `code` (wajib, maks. 60), `text`, `url` |
| `profile` | `title` dan/atau `text` |
| `announcement` | `title` (wajib), `text`, `url` |
| `embed` | `url` YouTube, Vimeo, atau Spotify; `title` |
| `divider` | `title` (opsional) |

Semua jenis menerima `is_active`. Pada `PATCH`, field yang tidak dikirim tidak berubah. Jumlah blok per halaman dibatasi paket.

Platform `items` pada `social`: `instagram`, `tiktok`, `youtube`, `x`, `facebook`, `whatsapp`, `telegram`, `threads`, `linkedin`, `github`, `shopee`, `tokopedia`, `spotify`, `discord`, `twitch`, `pinterest`, `website`, `email`, `phone`. Kolom `url` menerima URL lengkap; username (`@namaku`) diterima untuk `instagram`, `tiktok`, `youtube`, `x`, `threads`, `telegram`, `facebook`, `twitch`, `github`, `linkedin`, `pinterest`, `shopee`, dan `tokopedia`; nomor untuk `whatsapp` dan `phone`; alamat untuk `email`.

Nilai `icon`: `globe`, `book-open`, `graduation-cap`, `file-text`, `download`, `calendar-days`, `video`, `music`, `mic`, `gamepad-2`, `utensils`, `shopping-bag`, `gift`, `camera`, `briefcase`, `code`, `users`, `mail`, `phone`, `map-pin`, `heart`, `star`. String kosong menghapus ikon.

```bash
curl -X POST https://bioz.my.id/api/v1/bio-pages/3/blocks \
  -H "Authorization: Bearer $BIOZ_KEY" -H "Content-Type: application/json" \
  -d '{"type":"link","title":"Katalog","url":"https://tokopedia.com/tokosaya"}'
```

## Analitik

`GET /analytics` (seluruh workspace) dan `GET /links/{id}/analytics`, scope `analytics:read`.

Parameter: `days` (bawaan 30, dibatasi riwayat paket), serta `link_id` atau `page_id` untuk `GET /analytics`.

Respons `data`:

| Field | Isi |
|---|---|
| `days`, `since` | Rentang yang dipakai |
| `totals` | `clicks`, `views`, `unique_clicks`, `unique_views`, `visitors`, `interstitials` |
| `daily` | `[{date, clicks, views}]` |
| `top_links` | `[{id, slug, title, clicks, unique_clicks}]` |
| `top_blocks` | `[{id, title, type, page_slug, clicks, ctr}]` |
| `referrers`, `countries`, `devices`, `os`, `browsers` | `[{label, total}]`; hanya paket dengan analitik lanjutan |

## Webhook keluar

Paket Premium. Atur di **Dashboard → API & Webhook** (maksimal 5 per workspace). Bioz mengirim `POST` berisi JSON ke URL Anda:

```json
{ "id": "evt_5f0c…", "event": "link.created", "created_at": "2026-12-22T10:00:00Z", "data": { } }
```

| Kejadian | `data` |
|---|---|
| `link.created`, `link.updated`, `link.deleted` | objek shortlink seperti pada API |
| `bio.updated` | `{id, slug, url}` — saat pengaturan halaman atau bloknya berubah |
| `invoice.paid` | `{number, amount, plan, billing_cycle, period_end}` |
| `subscription.updated` | `{plan, status, trial_ends_at, current_period_end}` — saat paket atau masa coba mulai berlaku atau diperpanjang (tidak saat berakhir) |
| `ping` | `{message}` — dari tombol "Kirim uji"; tidak diulang bila gagal |

Header: `X-Bioz-Event`, `X-Bioz-Delivery`, dan `X-Bioz-Signature: t=<unix>,v1=<hex>`. Nilai `v1` adalah HMAC-SHA256 dari `<t>.<body mentah>` dengan secret webhook. Contoh verifikasi:

```php
$body = file_get_contents('php://input');
if (!preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $_SERVER['HTTP_X_BIOZ_SIGNATURE'] ?? '', $m)
    || abs(time() - (int) $m[1]) > 300
    || !hash_equals(hash_hmac('sha256', $m[1] . '.' . $body, $secret), $m[2])) {
    http_response_code(403);
    exit;
}
```

Jawab dengan status `2xx` dalam 10 detik; redirect tidak diikuti dan tujuan harus beralamat publik. Kiriman yang gagal diulang lewat cron setelah 1 menit, 5 menit, 30 menit, 2 jam, dan 12 jam (total 6 percobaan). Setelah 20 kegagalan beruntun webhook dinonaktifkan. `id` yang sama bisa terkirim lebih dari sekali, jadi abaikan yang sudah diproses.

## Notifikasi pembayaran (masuk)

Endpoint ini untuk payment gateway dan sistem tepercaya milik pengelola Bioz, bukan untuk pelanggan API.

- `POST /webhooks/billing/midtrans`, `/webhooks/billing/xendit`, `/webhooks/billing/tripay`: callback gateway; diperiksa dengan tanda tangan atau token gateway masing-masing.
- `POST /webhooks/billing`: format generik (misalnya pengecek mutasi bank). Aktif bila `BILLING_WEBHOOK_SECRET` diisi.

```
X-Bioz-Signature: sha256=<HMAC-SHA256 dari body mentah dengan BILLING_WEBHOOK_SECRET>
```

```json
{ "event_id": "mutasi-8812", "invoice": "BZ-261222-7KQ4M2PA", "status": "paid", "amount": 25000, "reference": "TRX-1", "method": "bank_transfer" }
```

`status`: `paid`, `failed`, `pending`, atau `refunded`. Setiap `event_id` diproses sekali. Jawaban `{"success": true, "result": "..."}` dengan `result`: `paid`, `already_settled`, `duplicate`, `unknown_invoice`, `gateway_mismatch`, `amount_mismatch`, `failed`, `refunded`, atau `ignored`. Tanda tangan salah dijawab `403`.
