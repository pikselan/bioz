<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Geo;
use Bioz\Core\Request;
use Bioz\Core\UserAgent;

/**
 * Click and view tracking without storing IP addresses: visitors are counted
 * with a keyed hash of IP + user agent that changes every day.
 */
final class AnalyticsService extends Service
{
    /**
     * Record one event after the response has been sent. Bots and HEAD requests
     * are ignored.
     *
     * @param array $target workspace_id and any of link_id, page_id, block_id
     */
    public function track(Request $request, string $type, array $target): void
    {
        $agent = UserAgent::parse($request->userAgent());
        if ($agent['device'] === 'bot' || $request->method() === 'HEAD') {
            return;
        }
        $location = Geo::locate($request);
        $referrer = strtolower((string) parse_url($request->header('referer'), PHP_URL_HOST));
        $event = [
            'workspace_id' => (int) $target['workspace_id'],
            'link_id' => $target['link_id'] ?? null,
            'page_id' => $target['page_id'] ?? null,
            'block_id' => $target['block_id'] ?? null,
            'event_type' => $type,
            'occurred_at' => now_utc(),
            'referrer_host' => substr(preg_replace('/^www\./', '', $referrer), 0, 190),
            'device' => $agent['device'],
            'os' => $agent['os'],
            'browser' => $agent['browser'],
            'country' => $location['country'],
            'region' => $location['region'],
        ];
        $identity = $request->ip() . '|' . $request->userAgent();
        $this->app->defer(function () use ($event, $identity) {
            $this->write($event, $identity);
        });
    }

    private function write(array $event, string $identity): void
    {
        $date = format_datetime($event['occurred_at'], 'Y-m-d');
        $secret = (string) $this->app->config()->get('app.key') ?: $this->app->get(SettingsService::class)->secret('visitor_secret');
        $hash = hash_hmac('sha256', $identity, hash_hmac('sha256', $date, $secret));

        // Unique = first event of this type for this target by this visitor today.
        $column = $event['event_type'] === 'view' ? 'page_id' : ($event['link_id'] !== null ? 'link_id' : 'block_id');
        $seen = $this->db()->value(
            "SELECT 1 FROM click_events WHERE $column = ? AND local_date = ? AND visitor_hash = ? AND event_type = ? LIMIT 1",
            [(int) $event[$column], $date, $hash, $event['event_type']]
        );
        $this->db()->insert('click_events', $event + [
            'local_date' => $date,
            'visitor_hash' => $hash,
            'is_unique' => $seen === null ? 1 : 0,
        ]);

        if ($event['event_type'] === 'click') {
            if ($event['link_id'] !== null) {
                $this->db()->run('UPDATE links SET click_count = click_count + 1, last_clicked_at = ? WHERE id = ?', [now_utc(), $event['link_id']]);
            }
            if ($event['block_id'] !== null) {
                $this->db()->run('UPDATE bio_blocks SET click_count = click_count + 1 WHERE id = ?', [$event['block_id']]);
            }
        } elseif ($event['event_type'] === 'view') {
            $this->db()->run('UPDATE bio_pages SET view_count = view_count + 1 WHERE id = ?', [$event['page_id']]);
        }
    }

    /** Requested range clamped to what the plan keeps visible. */
    public function clampDays(array $plan, int $days): int
    {
        return max(1, min($days > 0 ? $days : 30, (int) $plan['analytics_days']));
    }

    /** First local date (inclusive) of a range of $days ending today. */
    public function since(int $days): string
    {
        return format_datetime(now_utc(-($days - 1) * 86400), 'Y-m-d');
    }

    /**
     * @param array $filter link_id or page_id
     * @return array totals, daily series, top lists; breakdowns only when $advanced
     */
    public function summary(int $workspaceId, int $days, array $filter = [], bool $advanced = false): array
    {
        list($where, $params) = $this->scope($workspaceId, $days, $filter);
        $totals = $this->db()->one(
            "SELECT
                COALESCE(SUM(event_type = 'click'), 0) AS clicks,
                COALESCE(SUM(event_type = 'view'), 0) AS views,
                COALESCE(SUM(event_type = 'click' AND is_unique = 1), 0) AS unique_clicks,
                COALESCE(SUM(event_type = 'view' AND is_unique = 1), 0) AS unique_views,
                COUNT(DISTINCT visitor_hash) AS visitors,
                COALESCE(SUM(event_type = 'interstitial'), 0) AS interstitials
             FROM click_events WHERE $where",
            $params
        );
        $totals = array_map('intval', $totals);

        $rows = $this->db()->all(
            "SELECT local_date AS date, SUM(event_type = 'click') AS clicks, SUM(event_type = 'view') AS views
             FROM click_events WHERE $where GROUP BY local_date",
            $params
        );
        $byDate = array_column($rows, null, 'date');
        $daily = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = format_datetime(now_utc(-$i * 86400), 'Y-m-d');
            $daily[] = ['date' => $date, 'clicks' => (int) ($byDate[$date]['clicks'] ?? 0), 'views' => (int) ($byDate[$date]['views'] ?? 0)];
        }

        $summary = [
            'days' => $days,
            'since' => $this->since($days),
            'totals' => $totals,
            'daily' => $daily,
            'top_links' => $this->topLinks($workspaceId, $days, $filter),
            'top_blocks' => $this->topBlocks($workspaceId, $days, $filter),
        ];
        if ($advanced) {
            foreach (['referrers' => 'referrer_host', 'countries' => 'country', 'devices' => 'device', 'os' => 'os', 'browsers' => 'browser'] as $key => $column) {
                $summary[$key] = $this->db()->all(
                    "SELECT COALESCE($column, '') AS label, COUNT(*) AS total FROM click_events
                     WHERE $where AND event_type IN ('click', 'view') GROUP BY COALESCE($column, '') ORDER BY total DESC LIMIT 10",
                    $params
                );
            }
        }
        return $summary;
    }

    private function scope(int $workspaceId, int $days, array $filter, string $prefix = ''): array
    {
        $where = [$prefix . 'workspace_id = ?', $prefix . 'local_date >= ?'];
        $params = [$workspaceId, $this->since($days)];
        foreach (['link_id', 'page_id'] as $key) {
            if (!empty($filter[$key])) {
                $where[] = $prefix . $key . ' = ?';
                $params[] = (int) $filter[$key];
            }
        }
        return [implode(' AND ', $where), $params];
    }

    private function topLinks(int $workspaceId, int $days, array $filter): array
    {
        list($where, $params) = $this->scope($workspaceId, $days, $filter, 'e.');
        $rows = $this->db()->all(
            "SELECT l.id, l.slug, l.title, COUNT(*) AS clicks, SUM(e.is_unique) AS unique_clicks
             FROM click_events e INNER JOIN links l ON l.id = e.link_id
             WHERE $where AND e.event_type = 'click' GROUP BY l.id, l.slug, l.title ORDER BY clicks DESC LIMIT 10",
            $params
        );
        return array_map(static function ($row) {
            return ['id' => (int) $row['id'], 'slug' => $row['slug'], 'title' => $row['title'],
                'clicks' => (int) $row['clicks'], 'unique_clicks' => (int) $row['unique_clicks']];
        }, $rows);
    }

    /** Clicks per bio block with click-through rate against its page's views. */
    private function topBlocks(int $workspaceId, int $days, array $filter): array
    {
        list($where, $params) = $this->scope($workspaceId, $days, $filter, 'e.');
        $rows = $this->db()->all(
            "SELECT b.id, b.title, b.type, p.id AS page_id, p.slug AS page_slug, COUNT(*) AS clicks
             FROM click_events e
             INNER JOIN bio_blocks b ON b.id = e.block_id
             INNER JOIN bio_pages p ON p.id = b.page_id
             WHERE $where AND e.event_type = 'click' GROUP BY b.id, b.title, b.type, p.id, p.slug ORDER BY clicks DESC LIMIT 15",
            $params
        );
        if ($rows === []) {
            return [];
        }
        list($viewWhere, $viewParams) = $this->scope($workspaceId, $days, [], '');
        $views = array_column($this->db()->all(
            "SELECT page_id, COUNT(*) AS views FROM click_events WHERE $viewWhere AND event_type = 'view' GROUP BY page_id",
            $viewParams
        ), 'views', 'page_id');

        return array_map(static function ($row) use ($views) {
            $pageViews = (int) ($views[$row['page_id']] ?? 0);
            return ['id' => (int) $row['id'], 'title' => $row['title'], 'type' => $row['type'], 'page_slug' => $row['page_slug'],
                'clicks' => (int) $row['clicks'], 'ctr' => $pageViews > 0 ? round($row['clicks'] * 100 / $pageViews, 1) : null];
        }, $rows);
    }

    /** Raw events for CSV/XLSX export, newest first. */
    public function exportRows(int $workspaceId, int $days, array $filter = [], int $limit = 50000): array
    {
        list($where, $params) = $this->scope($workspaceId, $days, $filter, 'e.');
        return $this->db()->all(
            "SELECT e.occurred_at, e.event_type, l.slug AS link_slug, p.slug AS page_slug, b.title AS block_title,
                    e.referrer_host, e.device, e.os, e.browser, e.country, e.region, e.is_unique
             FROM click_events e
             LEFT JOIN links l ON l.id = e.link_id
             LEFT JOIN bio_pages p ON p.id = e.page_id
             LEFT JOIN bio_blocks b ON b.id = e.block_id
             WHERE $where ORDER BY e.id DESC LIMIT ?",
            array_merge($params, [$limit])
        );
    }

    public function purgeOlderThan(int $days): int
    {
        return $this->db()->delete('click_events', 'occurred_at < ?', [now_utc(-$days * 86400)]);
    }
}
