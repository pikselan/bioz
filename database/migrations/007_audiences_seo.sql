-- Bioz migration 007: blocks for educators, creators and sellers; SEO options.

ALTER TABLE bio_blocks
    MODIFY type ENUM('profile', 'social', 'link', 'product', 'embed', 'announcement', 'divider',
                     'schedule', 'faq', 'recipe', 'code', 'whatsapp') NOT NULL,
    MODIFY data MEDIUMTEXT NULL;

ALTER TABLE bio_pages
    ADD COLUMN is_indexable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_published;

ALTER TABLE users
    ADD COLUMN persona VARCHAR(40) NULL AFTER role;

-- The Starter plan is no longer described as affiliate-only.
UPDATE plans SET description = 'Untuk kreator, afiliator, dan penjual: alias kustom, kartu produk, dan UTM.'
WHERE code = 'starter' AND description = 'Untuk kreator dan affiliate marketer: alias kustom, produk, dan UTM.';
