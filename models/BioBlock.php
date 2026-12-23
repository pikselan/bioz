<?php

declare(strict_types=1);

namespace Bioz\Models;

final class BioBlock extends Model
{
    protected $table = 'bio_blocks';

    const TYPES = [
        'link' => 'Tombol link',
        'whatsapp' => 'Tombol WhatsApp',
        'product' => 'Produk / jasa',
        'social' => 'Media sosial',
        'schedule' => 'Jadwal',
        'faq' => 'Tanya jawab',
        'recipe' => 'Resep',
        'code' => 'Kode / ID',
        'profile' => 'Judul & teks',
        'embed' => 'Video / musik',
        'announcement' => 'Pengumuman',
        'divider' => 'Pemisah',
    ];

    /** Icon name (core/Icons) shown for each block type. */
    const ICONS = [
        'link' => 'link-2',
        'whatsapp' => 'message-circle',
        'product' => 'shopping-bag',
        'social' => 'share-2',
        'schedule' => 'calendar-clock',
        'faq' => 'circle-question-mark',
        'recipe' => 'chef-hat',
        'code' => 'ticket',
        'profile' => 'file-text',
        'embed' => 'square-play',
        'announcement' => 'megaphone',
        'divider' => 'minus',
    ];

    /** Types with a clickable destination that is tracked through /b/{id}. */
    const CLICKABLE = ['link', 'whatsapp', 'product', 'announcement', 'recipe', 'code'];

    public function listForPage(int $pageId, bool $activeOnly = false): array
    {
        return $this->db->all(
            'SELECT * FROM bio_blocks WHERE page_id = ?' . ($activeOnly ? ' AND is_active = 1' : '') . ' ORDER BY position, id',
            [$pageId]
        );
    }

    public function findOnPage(int $id, int $pageId): ?array
    {
        return $this->db->one('SELECT * FROM bio_blocks WHERE id = ? AND page_id = ?', [$id, $pageId]);
    }

    public function countForPage(int $pageId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM bio_blocks WHERE page_id = ?', [$pageId]);
    }

    public function nextPosition(int $pageId): int
    {
        return (int) $this->db->value('SELECT COALESCE(MAX(position), 0) + 1 FROM bio_blocks WHERE page_id = ?', [$pageId]);
    }

    /** Number the blocks of a page 1..n following $ids (which must all belong to it). */
    public function reorder(int $pageId, array $ids): void
    {
        $position = 1;
        foreach ($ids as $id) {
            $this->db->update($this->table, ['position' => $position++], 'id = ? AND page_id = ?', [(int) $id, $pageId]);
        }
    }

    public static function data(array $block): array
    {
        $data = json_decode((string) ($block['data'] ?? ''), true);
        return is_array($data) ? $data : [];
    }
}
