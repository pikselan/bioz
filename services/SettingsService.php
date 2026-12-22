<?php

declare(strict_types=1);

namespace Bioz\Services;

/** Runtime settings stored in app_settings (editable by the super admin). */
final class SettingsService extends Service
{
    public function get(string $name, string $default = ''): string
    {
        $value = $this->db()->value('SELECT value FROM app_settings WHERE name = ?', [$name]);
        return $value === null ? $default : (string) $value;
    }

    public function set(string $name, string $value): void
    {
        $this->db()->run(
            'INSERT INTO app_settings (name, value, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)',
            [$name, $value, now_utc()]
        );
    }

    /** Random secret created on first use (used when APP_KEY is empty). */
    public function secret(string $name): string
    {
        $value = $this->get($name);
        if ($value === '') {
            $this->db()->run(
                'INSERT IGNORE INTO app_settings (name, value, updated_at) VALUES (?, ?, ?)',
                [$name, bin2hex(random_bytes(32)), now_utc()]
            );
            $value = $this->get($name);
        }
        return $value;
    }
}
