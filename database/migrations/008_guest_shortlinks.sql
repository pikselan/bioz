-- Bioz migration 008: guest trial shortlinks from the homepage.
-- Guest links live in one system workspace (workspaces.is_guest_system = 1;
-- UNIQUE over a nullable column allows many NULLs but only one system row)
-- so the ordinary slug, redirect, and analytics paths keep working.
-- guest_*_hash columns store SHA-256 hashes only, never raw device/IP data.

ALTER TABLE workspaces
    ADD COLUMN is_guest_system TINYINT(1) NULL DEFAULT NULL AFTER status,
    ADD UNIQUE KEY uq_workspaces_guest_system (is_guest_system);

ALTER TABLE links
    ADD COLUMN is_guest_trial TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN guest_device_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN guest_ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD KEY idx_links_guest_device (guest_device_hash, expires_at),
    ADD KEY idx_links_guest_ip (guest_ip_hash, expires_at),
    ADD KEY idx_links_guest_trial (is_guest_trial, expires_at);
