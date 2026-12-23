<?php
/**
 * @var array $page
 * @var array|null $block
 * @var string $type
 * @var array $plan
 * @var array $links shortlinks, for link and product blocks
 */

use Bioz\Core\SocialIcons;
use Bioz\Models\BioBlock;
use Bioz\Models\Link;
use Bioz\Services\BioService;

$base = '/dashboard/bio/' . (int) $page['id'];
$action = $block === null ? $base . '/blocks' : $base . '/blocks/' . (int) $block['id'];
$data = $block === null ? [] : BioBlock::data($block);
$value = static function (string $key, $default = '') use ($block) {
    return old($key, $block[$key] ?? $default);
};
$meta = static function (string $key, $default = '') use ($data) {
    return old($key, $data[$key] ?? $default);
};
// Lists are edited as one entry per line.
$lines = static function (string $key) use ($meta): string {
    $list = $meta($key, []);
    return is_array($list) ? implode("\n", $list) : (string) $list;
};
$rowsOf = static function () use ($data): array {
    $items = old('items', $data['items'] ?? []);
    return array_values(is_array($items) ? $items : []);
};
// After a validation error, unchecked boxes are simply absent from old input.
$resubmitted = old('title', null) !== null;
$sample = !empty($data['sample']);
// Saving a template sample is how it gets published, so show it by default.
$active = $resubmitted ? old('is_active', '') === '1' : ($block === null || $block['is_active'] || $sample);

$titleLabels = [
    'link' => 'Judul tombol', 'whatsapp' => 'Teks tombol', 'product' => 'Nama produk atau jasa', 'announcement' => 'Judul pengumuman',
    'social' => 'Judul (opsional)', 'embed' => 'Judul (opsional)', 'profile' => 'Judul', 'divider' => 'Label (opsional)',
    'schedule' => 'Judul (opsional)', 'faq' => 'Judul (opsional)', 'recipe' => 'Nama resep', 'code' => 'Label kode',
];
$placeholders = [
    'link' => 'Contoh: Materi Statistika Dasar', 'whatsapp' => 'Contoh: Pesan lewat WhatsApp', 'schedule' => 'Contoh: Jadwal les',
    'faq' => 'Contoh: Sering ditanyakan', 'recipe' => 'Contoh: Nasi goreng kampung', 'code' => 'Contoh: Kode voucher, ID game',
];
$help = [
    'whatsapp' => 'Pengunjung membuka chat WhatsApp dengan pesan yang sudah terisi.',
    'schedule' => 'Jadwal mengajar, bimbingan, live, atau jam buka. Baris kosong diabaikan.',
    'faq' => 'Jawab pertanyaan yang sering masuk. Baris kosong diabaikan.',
    'recipe' => 'Bahan bisa dicentang pengunjung sambil memasak, dan resep diberi data terstruktur untuk mesin pencari.',
    'code' => 'ID game, kode kreator, atau voucher yang bisa disalin sekali ketuk.',
    'embed' => 'Pemutar video atau musik langsung di halaman.',
];
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card mx-auto max-w-xl space-y-4 p-5">
    <div class="flex items-center gap-3">
        <span class="icon-badge"><?= icon(BioBlock::ICONS[$type], 'h-5 w-5') ?></span>
        <div>
            <p class="font-bold"><?= e(BioBlock::TYPES[$type]) ?></p>
            <?php if (isset($help[$type])): ?><p class="text-sm text-slate-500"><?= e($help[$type]) ?></p><?php endif; ?>
        </div>
    </div>
    <?php if ($sample): ?>
        <p class="alert alert-warning"><?= icon('pencil', 'h-4 w-4 shrink-0') ?> <span>Ini blok contoh. Ganti isinya dengan milik Anda, lalu simpan.</span></p>
    <?php endif; ?>
    <?= field_error('quota') ?><?= field_error('type') ?>

    <div>
        <label class="label" for="title"><?= e($titleLabels[$type]) ?></label>
        <input class="input" id="title" name="title" maxlength="190" value="<?= e($value('title')) ?>" placeholder="<?= e($placeholders[$type] ?? '') ?>"<?= isset(BioService::TITLE_REQUIRED[$type]) ? ' required' : '' ?>>
        <?= field_error('title') ?>
    </div>

    <?php if (in_array($type, ['link', 'product'], true)): ?>
        <div>
            <label class="label" for="url">URL tujuan</label>
            <input class="input" id="url" name="url" inputmode="url" maxlength="2048" placeholder="https://" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
        <?php if ($links !== []): ?>
            <div>
                <label class="label" for="link_id">Atau pakai shortlink Anda <span class="font-normal text-slate-500">(klik tercatat di statistik shortlink)</span></label>
                <select class="input" id="link_id" name="link_id">
                    <option value="0">— tidak —</option>
                    <?php foreach ($links as $link): ?>
                        <option value="<?= (int) $link['id'] ?>"<?= selected($link['id'], $value('link_id', 0)) ?>>/<?= e($link['slug']) ?> — <?= e(str_limit($link['title'] ?: $link['destination_url'], 50)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('link_id') ?>
                <p class="hint">Jika dipilih, tombol mengikuti pengaturan shortlink (password, jadwal, UTM) dan URL di atas diabaikan.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($type === 'whatsapp'): ?>
        <div>
            <label class="label" for="phone">Nomor WhatsApp</label>
            <input class="input" id="phone" name="phone" type="tel" inputmode="tel" maxlength="20" placeholder="081234567890" value="<?= e($meta('phone')) ?>">
            <?= field_error('phone') ?>
            <p class="hint">Nomor berawalan 0 otomatis diubah ke 62.</p>
        </div>
        <div>
            <label class="label" for="message">Pesan awal <span class="font-normal text-slate-500">(opsional)</span></label>
            <textarea class="input" id="message" name="message" rows="3" maxlength="300" placeholder="Halo, saya mau tanya soal…"><?= e($meta('message')) ?></textarea>
            <?= field_error('message') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['link', 'whatsapp'], true)): ?>
        <?php $current = (string) $meta('icon'); ?>
        <fieldset>
            <legend class="label">Ikon <span class="font-normal text-slate-500">(opsional)</span></legend>
            <div class="flex flex-wrap gap-2">
                <?php foreach (['' => $type === 'whatsapp' ? 'Logo WhatsApp' : 'Tanpa ikon'] + BioService::LINK_ICONS as $name => $label): ?>
                    <label title="<?= e($label) ?>">
                        <input type="radio" class="peer sr-only" name="icon" value="<?= e($name) ?>"<?= checked($current === (string) $name) ?>>
                        <span class="option-tile h-11 w-11 justify-center p-0">
                            <?php if ($name === '' && $type === 'whatsapp'): ?>
                                <?= SocialIcons::svg('whatsapp', 'h-5 w-5') ?>
                            <?php else: ?>
                                <?= icon($name === '' ? 'circle-x' : $name, 'h-5 w-5') ?>
                            <?php endif; ?>
                            <span class="sr-only"><?= e($label) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= field_error('icon') ?>
        </fieldset>
    <?php endif; ?>

    <?php if ($type === 'product'): ?>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="price">Harga (Rp)</label>
                <input class="input" id="price" name="price" inputmode="decimal" placeholder="150.000" value="<?= e(old('price', ($block['price'] ?? null) !== null ? format_number($block['price']) : '')) ?>">
                <?= field_error('price') ?>
            </div>
            <div>
                <label class="label" for="marketplace">Marketplace</label>
                <select class="input" id="marketplace" name="marketplace">
                    <option value="">Otomatis dari URL</option>
                    <?php foreach (Link::MARKETPLACES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= selected($key, $value('marketplace')) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('marketplace') ?>
            </div>
        </div>
        <div>
            <label class="label" for="cta_label">Teks tombol <span class="font-normal text-slate-500">(opsional)</span></label>
            <input class="input" id="cta_label" name="cta_label" maxlength="40" placeholder="Beli sekarang" value="<?= e($value('cta_label')) ?>">
        </div>
        <?php $affiliate = $resubmitted ? old('affiliate', '1') : (($data['affiliate'] ?? true) ? '1' : '0'); ?>
        <div>
            <input type="hidden" name="affiliate" value="0">
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" class="mt-0.5" name="affiliate" value="1"<?= checked((string) $affiliate === '1') ?>>
                <span>Ini link afiliasi (halaman menampilkan keterangan komisi). Hapus centang untuk produk atau jasa sendiri.</span>
            </label>
        </div>
    <?php endif; ?>

    <?php if ($type === 'schedule' || $type === 'faq'): ?>
        <?php
        $rows = $rowsOf();
        $max = $type === 'schedule' ? BioService::MAX_SCHEDULE_ROWS : BioService::MAX_FAQ_ROWS;
        $count = min($max, max($type === 'schedule' ? 5 : 3, count($rows) + 2));
        ?>
        <fieldset class="space-y-3">
            <legend class="label"><?= $type === 'schedule' ? 'Jadwal' : 'Pertanyaan dan jawaban' ?></legend>
            <?php for ($i = 0; $i < $count; $i++): $row = $rows[$i] ?? []; ?>
                <?php if ($type === 'schedule'): ?>
                    <div class="grid grid-cols-[10rem_1fr] gap-2">
                        <input class="input" name="items[<?= $i ?>][when]" maxlength="60" placeholder="Senin 19.00" aria-label="Waktu <?= $i + 1 ?>" value="<?= e($row['when'] ?? '') ?>">
                        <input class="input" name="items[<?= $i ?>][what]" maxlength="150" placeholder="Kegiatan" aria-label="Kegiatan <?= $i + 1 ?>" value="<?= e($row['what'] ?? '') ?>">
                    </div>
                <?php else: ?>
                    <div class="space-y-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <input class="input" name="items[<?= $i ?>][q]" maxlength="200" placeholder="Pertanyaan" aria-label="Pertanyaan <?= $i + 1 ?>" value="<?= e($row['q'] ?? '') ?>">
                        <textarea class="input" name="items[<?= $i ?>][a]" rows="2" maxlength="1000" placeholder="Jawaban" aria-label="Jawaban <?= $i + 1 ?>"><?= e($row['a'] ?? '') ?></textarea>
                    </div>
                <?php endif; ?>
            <?php endfor; ?>
            <p class="hint">Maksimal <?= $max ?> baris. Simpan untuk mendapatkan baris kosong tambahan.</p>
            <?= field_error('items') ?>
        </fieldset>
    <?php endif; ?>

    <?php if ($type === 'recipe'): ?>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="servings">Porsi</label>
                <input class="input" id="servings" name="servings" maxlength="30" placeholder="2 porsi" value="<?= e($meta('servings')) ?>">
                <?= field_error('servings') ?>
            </div>
            <div>
                <label class="label" for="minutes">Lama (menit)</label>
                <input class="input" id="minutes" name="minutes" inputmode="numeric" maxlength="5" placeholder="30" value="<?= e($meta('minutes') ?: '') ?>">
                <?= field_error('minutes') ?>
            </div>
        </div>
        <div>
            <label class="label" for="ingredients">Bahan <span class="font-normal text-slate-500">(satu per baris)</span></label>
            <textarea class="input" id="ingredients" name="ingredients" rows="6" required placeholder="2 piring nasi&#10;3 siung bawang putih"><?= e($lines('ingredients')) ?></textarea>
            <?= field_error('ingredients') ?>
        </div>
        <div>
            <label class="label" for="steps">Cara membuat <span class="font-normal text-slate-500">(satu langkah per baris)</span></label>
            <textarea class="input" id="steps" name="steps" rows="6" required placeholder="Tumis bumbu hingga harum.&#10;Masukkan nasi, aduk rata."><?= e($lines('steps')) ?></textarea>
            <?= field_error('steps') ?>
        </div>
    <?php endif; ?>

    <?php if ($type === 'code'): ?>
        <div>
            <label class="label" for="code">Kode atau ID</label>
            <input class="input font-mono" id="code" name="code" maxlength="60" required placeholder="1234567890 (2012)" value="<?= e($meta('code')) ?>">
            <?= field_error('code') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['announcement', 'recipe', 'code'], true)): ?>
        <div>
            <label class="label" for="url">
                <?= $type === 'recipe' ? 'Video atau resep lengkap' : 'Tautan' ?> <span class="font-normal text-slate-500">(opsional)</span>
            </label>
            <input class="input" id="url" name="url" inputmode="url" maxlength="2048" placeholder="https://" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, ['profile', 'announcement', 'recipe', 'schedule', 'code'], true)): ?>
        <?php $textLabel = ['recipe' => ['Deskripsi singkat', 500, 3], 'schedule' => ['Catatan', 300, 2], 'code' => ['Catatan', 200, 2]][$type] ?? ['Teks', 1000, 4]; ?>
        <div>
            <label class="label" for="text"><?= $textLabel[0] ?><?php if ($type !== 'profile'): ?> <span class="font-normal text-slate-500">(opsional)</span><?php endif; ?></label>
            <textarea class="input" id="text" name="text" rows="<?= $textLabel[2] ?>" maxlength="<?= $textLabel[1] ?>"><?= e($meta('text')) ?></textarea>
            <?= field_error('text') ?>
        </div>
    <?php endif; ?>

    <?php if (in_array($type, BioService::IMAGE_TYPES, true)): ?>
        <div>
            <label class="label" for="image"><?= $type === 'link' ? 'Gambar kecil (opsional)' : ($type === 'product' ? 'Foto produk' : 'Foto masakan (opsional)') ?></label>
            <?php if (!empty($block['image_path'])): ?>
                <img class="mb-2 h-20 w-20 rounded-lg object-cover" src="/media/<?= e($block['image_path']) ?>" alt="Gambar saat ini">
                <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Hapus gambar</label>
            <?php endif; ?>
            <input class="input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
            <?= field_error('image') ?>
            <p class="hint">Gambar dikompres otomatis.</p>
        </div>
    <?php endif; ?>

    <?php if ($type === 'social'): ?>
        <?php
        $items = $rowsOf();
        $count = max(4, min(BioService::MAX_SOCIALS, count($items) + 2));
        $defaults = ['instagram', 'tiktok', 'whatsapp', 'youtube'];
        ?>
        <fieldset class="space-y-2">
            <legend class="label">Akun media sosial</legend>
            <p class="hint">Isi username (mis. @tokosaya), nomor WhatsApp (08…), email, atau URL lengkap. Baris kosong diabaikan.</p>
            <?php for ($i = 0; $i < $count; $i++): ?>
                <div class="grid grid-cols-[9rem_1fr] gap-2">
                    <select class="input" name="items[<?= $i ?>][platform]" aria-label="Platform <?= $i + 1 ?>">
                        <?php foreach (SocialIcons::platforms() as $platform => $label): ?>
                            <option value="<?= $platform ?>"<?= selected($platform, $items[$i]['platform'] ?? ($defaults[$i] ?? 'website')) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="input" name="items[<?= $i ?>][url]" maxlength="2048" aria-label="Akun <?= $i + 1 ?>" value="<?= e($items[$i]['url'] ?? '') ?>">
                </div>
            <?php endfor; ?>
            <?= field_error('items') ?>
        </fieldset>
    <?php endif; ?>

    <?php if ($type === 'embed'): ?>
        <div>
            <label class="label" for="url">Tautan YouTube, Vimeo, atau Spotify</label>
            <input class="input" id="url" name="url" inputmode="url" required maxlength="2048" placeholder="https://youtu.be/…" value="<?= e($value('url')) ?>">
            <?= field_error('url') ?>
        </div>
    <?php endif; ?>

    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"<?= checked($active) ?>> Tampilkan di halaman</label>

    <div class="flex justify-end gap-2">
        <?= csrf_field() ?>
        <?php if ($block === null): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
        <a class="btn-ghost" href="<?= $base ?>#blocks">Batal</a>
        <button class="btn-primary"><?= icon('check', 'h-4 w-4') ?> <?= $block === null ? 'Tambah' : 'Simpan' ?></button>
    </div>
</form>
<?php if ($block !== null): ?>
    <form method="post" action="<?= e($action) ?>/delete" class="mx-auto mt-4 max-w-xl text-right" data-confirm="Hapus blok?">
        <?= csrf_field() ?>
        <button class="btn-danger"><?= icon('trash-2', 'h-4 w-4') ?> Hapus blok</button>
    </form>
<?php endif; ?>
