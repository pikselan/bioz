-- Bioz migration 002: global slug registry and short / affiliate links.

-- One namespace shared by short links and bio pages (bioz.my.id/{slug}).
-- Binary collation: generated Base62 slugs are case-sensitive.
-- A row with target_id NULL is a released slug, reusable only by the same workspace,
-- so another tenant can never take over a link that was already shared.
CREATE TABLE slugs (
    slug VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    target_type ENUM('link', 'bio') NOT NULL,
    target_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (slug),
    KEY idx_slugs_workspace (workspace_id),
    CONSTRAINT fk_slugs_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE links (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    slug VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    is_custom TINYINT(1) NOT NULL DEFAULT 0,
    title VARCHAR(190) NOT NULL DEFAULT '',
    destination_url TEXT NOT NULL,
    kind ENUM('standard', 'affiliate') NOT NULL DEFAULT 'standard',
    redirect_type SMALLINT UNSIGNED NOT NULL DEFAULT 302,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    suspended_at DATETIME NULL,
    suspended_reason VARCHAR(255) NULL,
    password_hash VARCHAR(255) NULL,
    expires_at DATETIME NULL,
    expired_url TEXT NULL,
    product_name VARCHAR(190) NULL,
    product_price DECIMAL(15, 2) NULL,
    currency CHAR(3) NOT NULL DEFAULT 'IDR',
    marketplace VARCHAR(20) NULL,
    sub_id VARCHAR(100) NULL,
    sub_id_param VARCHAR(32) NULL,
    utm_source VARCHAR(100) NULL,
    utm_medium VARCHAR(100) NULL,
    utm_campaign VARCHAR(100) NULL,
    utm_term VARCHAR(100) NULL,
    utm_content VARCHAR(100) NULL,
    show_interstitial TINYINT(1) NOT NULL DEFAULT 0,
    disclosure_text VARCHAR(500) NULL,
    routing_rules TEXT NULL,
    click_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    last_clicked_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_links_slug (slug),
    KEY idx_links_workspace (workspace_id, deleted_at, created_at),
    KEY idx_links_clicks (workspace_id, deleted_at, click_count),
    CONSTRAINT fk_links_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
