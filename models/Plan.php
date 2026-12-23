<?php

declare(strict_types=1);

namespace Bioz\Models;

final class Plan extends Model
{
    protected $table = 'plans';

    /** Limit columns editable by the super admin. */
    const LIMITS = [
        'max_links' => 'Maksimum shortlink',
        'max_bio_pages' => 'Maksimum halaman bio',
        'max_blocks_per_page' => 'Maksimum blok per halaman',
        'max_team_members' => 'Maksimum anggota tim',
        'max_api_keys' => 'Maksimum API key',
        'max_custom_domains' => 'Maksimum domain kustom',
        'analytics_days' => 'Riwayat analitik (hari)',
        'api_rate_per_minute' => 'Rate limit API per menit',
    ];

    /** Feature flag columns. */
    const FEATURES = [
        'feature_custom_alias' => 'Custom alias shortlink',
        'feature_product_blocks' => 'Kartu produk di halaman bio',
        'feature_utm_builder' => 'UTM builder & sub-ID otomatis',
        'feature_advanced_analytics' => 'Analitik lanjutan',
        'feature_export' => 'Ekspor CSV/XLSX',
        'feature_link_password' => 'Link berpassword',
        'feature_link_expiry' => 'Jadwal kedaluwarsa',
        'feature_routing' => 'Routing geo/perangkat',
        'feature_webhooks' => 'Webhook',
        'feature_custom_domain' => 'Domain kustom',
        'feature_remove_branding' => 'Hapus label "Dibuat dengan Bioz"',
    ];

    public function findByCode(string $code): ?array
    {
        return $this->db->one('SELECT * FROM plans WHERE code = ?', [$code]);
    }

    public function allOrdered(): array
    {
        return $this->db->all('SELECT * FROM plans ORDER BY sort_order, id');
    }

    public function publicPlans(): array
    {
        return $this->db->all('SELECT * FROM plans WHERE is_active = 1 AND is_public = 1 ORDER BY sort_order, id');
    }

    public function free(): array
    {
        $plan = $this->findByCode('free');
        if ($plan === null) {
            throw new \RuntimeException('The "free" plan is missing; run php bin/migrate.php');
        }
        return $plan;
    }

    public function subscriberCounts(): array
    {
        $rows = $this->db->all('SELECT plan_id, COUNT(*) AS total FROM subscriptions GROUP BY plan_id');
        return array_column($rows, 'total', 'plan_id');
    }
}
