-- Bioz migration 004: subscriptions, invoices, analytics events and moderation.

CREATE TABLE subscriptions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    status ENUM('trial', 'active', 'past_due', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
    billing_cycle ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    trial_ends_at DATETIME NULL,
    current_period_start DATETIME NULL,
    current_period_end DATETIME NULL,
    cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
    cancelled_at DATETIME NULL,
    gateway VARCHAR(20) NOT NULL DEFAULT 'manual',
    gateway_reference VARCHAR(190) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscriptions_workspace (workspace_id),
    KEY idx_subscriptions_status (status, current_period_end),
    CONSTRAINT fk_subscriptions_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
    CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    number VARCHAR(32) NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    billing_cycle ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    amount INT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'IDR',
    status ENUM('pending', 'awaiting_confirmation', 'paid', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
    gateway VARCHAR(20) NOT NULL DEFAULT 'manual',
    gateway_reference VARCHAR(190) NULL,
    payment_url VARCHAR(500) NULL,
    payment_method VARCHAR(50) NULL,
    customer_note VARCHAR(500) NULL,
    due_at DATETIME NOT NULL,
    paid_at DATETIME NULL,
    confirmed_by INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_invoices_number (number),
    KEY idx_invoices_workspace (workspace_id, created_at),
    KEY idx_invoices_status (status),
    CONSTRAINT fk_invoices_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
    CONSTRAINT fk_invoices_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotency log for payment gateway webhooks.
CREATE TABLE payment_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    gateway VARCHAR(20) NOT NULL,
    event_id VARCHAR(190) NOT NULL,
    event_type VARCHAR(60) NOT NULL,
    invoice_number VARCHAR(32) NOT NULL DEFAULT '',
    payload MEDIUMTEXT NOT NULL,
    result VARCHAR(190) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_events (gateway, event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Privacy friendly click / view log. No IP addresses: visitor_hash rotates daily.
CREATE TABLE click_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    workspace_id INT UNSIGNED NOT NULL,
    link_id BIGINT UNSIGNED NULL,
    page_id INT UNSIGNED NULL,
    block_id BIGINT UNSIGNED NULL,
    event_type ENUM('click', 'view', 'interstitial') NOT NULL,
    occurred_at DATETIME NOT NULL,
    local_date DATE NOT NULL,
    visitor_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    is_unique TINYINT(1) NOT NULL DEFAULT 0,
    referrer_host VARCHAR(190) NOT NULL DEFAULT '',
    device VARCHAR(10) NOT NULL DEFAULT 'other',
    os VARCHAR(30) NOT NULL DEFAULT '',
    browser VARCHAR(30) NOT NULL DEFAULT '',
    country CHAR(2) NULL,
    region VARCHAR(80) NULL,
    PRIMARY KEY (id),
    KEY idx_events_workspace (workspace_id, local_date, event_type),
    KEY idx_events_link (link_id, local_date, visitor_hash),
    KEY idx_events_page (page_id, local_date, visitor_hash),
    KEY idx_events_block (block_id, local_date, visitor_hash),
    KEY idx_events_purge (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE abuse_reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    link_id BIGINT UNSIGNED NULL,
    page_id INT UNSIGNED NULL,
    reported_url VARCHAR(500) NOT NULL,
    reason ENUM('phishing', 'malware', 'spam', 'fraud', 'adult', 'copyright', 'other') NOT NULL,
    details TEXT NULL,
    reporter_email VARCHAR(190) NULL,
    reporter_hash CHAR(64) NOT NULL DEFAULT '',
    status ENUM('open', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    handled_by INT UNSIGNED NULL,
    handled_at DATETIME NULL,
    resolution_note VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_reports_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Destination hosts that may not be shortened (matched including subdomains).
CREATE TABLE blocked_domains (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    domain VARCHAR(190) NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blocked_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
