-- Bioz migration 006: default plans (editable later from the Super Admin panel).
-- NULL in max_links / max_bio_pages means unlimited.

INSERT IGNORE INTO plans
    (code, name, description, price_monthly, price_yearly, trial_days,
     max_links, max_bio_pages, max_blocks_per_page, max_team_members, max_api_keys, max_custom_domains,
     analytics_days, api_access, api_rate_per_minute,
     feature_custom_alias, feature_product_blocks, feature_utm_builder, feature_advanced_analytics, feature_export,
     feature_link_password, feature_link_expiry, feature_routing, feature_webhooks, feature_custom_domain,
     feature_remove_branding, sort_order)
VALUES
    ('free', 'Free', 'Untuk mulai membagikan link dan halaman bio.', 0, 0, 0,
     25, 2, 20, 1, 0, 0,
     7, 'none', 30,
     0, 0, 0, 0, 0,
     0, 1, 0, 0, 0,
     0, 1),
    ('starter', 'Starter', 'Untuk kreator dan affiliate marketer: alias kustom, produk, dan UTM.', 25000, 0, 14,
     500, 10, 50, 1, 2, 0,
     90, 'read', 120,
     1, 1, 1, 1, 1,
     1, 1, 1, 0, 0,
     1, 2),
    ('premium', 'Premium', 'Tanpa batas link dan halaman, tim, API penuh, webhook, dan domain sendiri.', 100000, 0, 0,
     NULL, NULL, 100, 10, 10, 3,
     365, 'full', 600,
     1, 1, 1, 1, 1,
     1, 1, 1, 1, 1,
     1, 3);
