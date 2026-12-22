<?php

declare(strict_types=1);

namespace Bioz\Services;

use Bioz\Core\Database;
use Bioz\Core\Geo;
use Bioz\Core\Request;
use Bioz\Core\UrlGuard;
use Bioz\Core\UserAgent;
use Bioz\Core\ValidationException;
use Bioz\Models\BlockedDomain;
use Bioz\Models\CustomDomain;
use Bioz\Models\Link;
use Bioz\Models\Slug;
use PDOException;

/**
 * Short and affiliate links. save() methods only change the keys present in
 * $input, so the web forms and the API share one set of rules.
 */
final class LinkService extends Service
{
    const SLUG_LENGTH = 6;
    const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    const ALIAS_PATTERN = '/^[a-z0-9][a-z0-9_-]{2,63}$/i';
    const DEFAULT_DISCLOSURE = 'Link ini adalah link afiliasi. Kami dapat menerima komisi dari pembelian Anda, tanpa biaya tambahan bagi Anda.';
    const ROUTE_TYPES = ['country' => 'Negara', 'device' => 'Perangkat', 'os' => 'Sistem operasi'];
    const MAX_ROUTES = 10;

    public function create(array $workspace, int $userId, array $input): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(PlanService::class)->effectivePlan($workspaceId);
        if (trim((string) ($input['url'] ?? '')) === '') {
            throw ValidationException::single('url', 'URL tujuan wajib diisi.');
        }
        $alias = trim((string) ($input['alias'] ?? ''));
        if ($alias !== '') {
            $this->model(PlanService::class)->assertFeature($plan, 'feature_custom_alias', 'Custom alias', 'alias');
            $alias = $this->validateAlias($alias, $workspaceId);
        }
        $data = $this->prepare($plan, $input, null, $alias);

        try {
            $link = $this->db()->transaction(function () use ($workspaceId, $userId, $plan, $data, $alias) {
                $plans = $this->model(PlanService::class);
                $links = $this->model(Link::class);
                $plans->lockWorkspace($workspaceId);
                $plans->assertQuota($plan['max_links'], $links->countActive($workspaceId), 'shortlink');

                $slug = $alias !== '' ? $alias : $this->generateSlug();
                $id = $links->create($data + [
                    'workspace_id' => $workspaceId,
                    'user_id' => $userId,
                    'slug' => $slug,
                    'is_custom' => $alias !== '' ? 1 : 0,
                    'created_at' => now_utc(),
                ]);
                $this->model(Slug::class)->claim($slug, $workspaceId, 'link', $id);
                return $links->find($id);
            });
        } catch (PDOException $exception) {
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('alias', 'Alias sudah dipakai. Pilih yang lain.', 'alias_taken');
            }
            throw $exception;
        }

        $this->app->get(AuditService::class)->log('link.created', 'link', $link['id'], ['slug' => $link['slug']], $workspaceId);
        $this->app->get(WebhookService::class)->dispatch($workspaceId, 'link.created', $this->present($link));
        return $link;
    }

    public function update(array $workspace, array $link, array $input): array
    {
        $workspaceId = (int) $workspace['id'];
        $plan = $this->model(PlanService::class)->effectivePlan($workspaceId);
        $alias = trim((string) ($input['alias'] ?? ''));
        if ($alias !== '' && strtolower($alias) !== strtolower($link['slug'])) {
            $this->model(PlanService::class)->assertFeature($plan, 'feature_custom_alias', 'Custom alias', 'alias');
            $alias = $this->validateAlias($alias, $workspaceId);
        } else {
            $alias = '';
        }
        $data = $this->prepare($plan, $input, $link, $alias !== '' ? $alias : $link['slug']);

        try {
            $updated = $this->db()->transaction(function () use ($link, $data, $alias, $workspaceId) {
                if ($alias !== '') {
                    $slugs = $this->model(Slug::class);
                    $slugs->release($link['slug'], 'link', (int) $link['id']);
                    $slugs->claim($alias, $workspaceId, 'link', (int) $link['id']);
                    $data['slug'] = $alias;
                    $data['is_custom'] = 1;
                }
                $links = $this->model(Link::class);
                $links->updateById((int) $link['id'], $data);
                return $links->find((int) $link['id']);
            });
        } catch (PDOException $exception) {
            if (Database::isDuplicateKey($exception)) {
                throw ValidationException::single('alias', 'Alias sudah dipakai. Pilih yang lain.', 'alias_taken');
            }
            throw $exception;
        }

        $this->app->get(AuditService::class)->log('link.updated', 'link', $link['id'], ['slug' => $updated['slug']], $workspaceId);
        $this->app->get(WebhookService::class)->dispatch($workspaceId, 'link.updated', $this->present($updated));
        return $updated;
    }

    public function delete(array $link): void
    {
        $this->db()->transaction(function () use ($link) {
            $this->model(Link::class)->updateById((int) $link['id'], ['deleted_at' => now_utc(), 'is_active' => 0]);
            $this->model(Slug::class)->release($link['slug'], 'link', (int) $link['id']);
            // Bio buttons pointing at it fall back to their own URL.
            $this->db()->update('bio_blocks', ['link_id' => null], 'link_id = ?', [(int) $link['id']]);
        });
        $workspaceId = (int) $link['workspace_id'];
        $this->app->get(AuditService::class)->log('link.deleted', 'link', $link['id'], ['slug' => $link['slug']], $workspaceId);
        $this->app->get(WebhookService::class)->dispatch($workspaceId, 'link.deleted', $this->present($link));
    }

    private function validateAlias(string $alias, int $workspaceId): string
    {
        $alias = strtolower($alias);
        if (!preg_match(self::ALIAS_PATTERN, $alias)) {
            throw ValidationException::single('alias', 'Alias 3–64 karakter: huruf, angka, "-" atau "_", diawali huruf/angka.');
        }
        if (Slug::isReserved($alias)) {
            throw ValidationException::single('alias', 'Alias ini dipakai sistem.', 'alias_reserved');
        }
        if (!$this->model(Slug::class)->isAvailable($alias, $workspaceId)) {
            throw ValidationException::single('alias', 'Alias sudah dipakai. Pilih yang lain.', 'alias_taken');
        }
        return $alias;
    }

    public function generateSlug(): string
    {
        $slugs = $this->model(Slug::class);
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $length = self::SLUG_LENGTH + intdiv($attempt, 5);
            $slug = '';
            for ($i = 0; $i < $length; $i++) {
                $slug .= self::ALPHABET[random_int(0, 61)];
            }
            if ($slugs->isUnused($slug)) {
                return $slug;
            }
        }
        throw new \RuntimeException('Could not generate a unique slug');
    }

    /** Validate $input into column values, keeping $existing values for absent keys. */
    private function prepare(array $plan, array $input, ?array $existing, string $slug): array
    {
        $data = ['updated_at' => now_utc()];
        $has = static function (string $key) use ($input) {
            return array_key_exists($key, $input);
        };
        $text = static function (string $key, int $max, string $label) use ($input) {
            $value = trim((string) (is_scalar($input[$key] ?? '') ? ($input[$key] ?? '') : ''));
            if (mb_strlen($value) > $max) {
                throw ValidationException::single($key, $label . ' maksimal ' . $max . ' karakter.');
            }
            return $value;
        };
        // Gated values may be kept or cleared without the feature, but not set.
        $gate = function (string $feature, string $label, string $field, $new, $old) use ($plan) {
            if ($new !== null && $new !== '' && $new !== 0 && (string) $new !== (string) $old) {
                $this->model(PlanService::class)->assertFeature($plan, $feature, $label, $field);
            }
        };

        if ($has('url')) {
            $data['destination_url'] = $this->checkDestination((string) $input['url'], 'url', $slug);
        }
        if ($has('kind')) {
            $data['kind'] = (string) $input['kind'] === 'affiliate' ? 'affiliate' : 'standard';
        }
        $kind = $data['kind'] ?? ($existing['kind'] ?? 'standard');
        if ($has('redirect_type')) {
            if (!in_array((int) $input['redirect_type'], [301, 302], true)) {
                throw ValidationException::single('redirect_type', 'Tipe redirect harus 301 atau 302.');
            }
            $data['redirect_type'] = (int) $input['redirect_type'];
        }
        if ($has('is_active')) {
            $data['is_active'] = $this->toBool($input['is_active']);
        }

        if ($has('expires_at')) {
            $raw = trim((string) $input['expires_at']);
            $value = $raw === '' ? null : local_to_utc($raw);
            if ($raw !== '' && $value === null) {
                throw ValidationException::single('expires_at', 'Tanggal kedaluwarsa tidak valid.');
            }
            if ($value !== null && $value !== ($existing['expires_at'] ?? null) && $value <= now_utc()) {
                throw ValidationException::single('expires_at', 'Waktu kedaluwarsa harus di masa depan.');
            }
            // The form resubmits minute precision; keep the stored seconds then.
            if ($value !== null && ($existing['expires_at'] ?? null) !== null && substr($value, 0, 16) === substr($existing['expires_at'], 0, 16)) {
                $value = $existing['expires_at'];
            }
            $gate('feature_link_expiry', 'Jadwal kedaluwarsa', 'expires_at', $value, $existing['expires_at'] ?? null);
            $data['expires_at'] = $value;
        }
        if ($has('expired_url')) {
            $value = trim((string) $input['expired_url']);
            $value = $value === '' ? null : $this->checkDestination($value, 'expired_url', $slug);
            $gate('feature_link_expiry', 'Jadwal kedaluwarsa', 'expired_url', $value, $existing['expired_url'] ?? null);
            $data['expired_url'] = $value;
        }

        if (!empty($input['remove_password']) && $this->toBool($input['remove_password'])) {
            $data['password_hash'] = null;
        }
        if ($has('password') && (string) $input['password'] !== '') {
            $password = (string) $input['password'];
            $this->model(PlanService::class)->assertFeature($plan, 'feature_link_password', 'Link berpassword', 'password');
            if (strlen($password) < 4 || strlen($password) > 72) {
                throw ValidationException::single('password', 'Password link 4–72 karakter.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        }

        foreach (['product_name' => [190, 'Nama produk'], 'sub_id' => [100, 'Sub-ID'], 'sub_id_param' => [32, 'Parameter sub-ID'],
                  'utm_source' => [100, 'UTM source'], 'utm_medium' => [100, 'UTM medium'], 'utm_campaign' => [100, 'UTM campaign'],
                  'utm_term' => [100, 'UTM term'], 'utm_content' => [100, 'UTM content']] as $key => $rule) {
            if (!$has($key)) {
                continue;
            }
            $value = $text($key, $rule[0], $rule[1]);
            if ($value !== '' && $key === 'sub_id_param' && !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $value)) {
                throw ValidationException::single($key, 'Parameter sub-ID hanya huruf, angka, dan "_".');
            }
            $value = $value === '' ? null : $value;
            if ($key !== 'product_name') {
                $gate('feature_utm_builder', 'UTM builder & sub-ID', $key, $value, $existing[$key] ?? null);
            }
            $data[$key] = $value;
        }

        if ($has('product_price')) {
            $price = parse_price($input['product_price']);
            if ($price === false) {
                throw ValidationException::single('product_price', 'Harga tidak valid. Contoh: 150000 atau 150.000');
            }
            $data['product_price'] = $price;
        }
        if ($has('marketplace')) {
            $value = (string) $input['marketplace'];
            if ($value !== '' && !isset(Link::MARKETPLACES[$value])) {
                throw ValidationException::single('marketplace', 'Marketplace tidak dikenal.');
            }
            $data['marketplace'] = $value === '' ? null : $value;
        }
        $destination = $data['destination_url'] ?? ($existing['destination_url'] ?? '');
        if ($kind === 'affiliate' && ($data['marketplace'] ?? ($existing['marketplace'] ?? null)) === null) {
            $data['marketplace'] = self::detectMarketplace($destination);
        }

        if ($has('show_interstitial')) {
            $data['show_interstitial'] = $this->toBool($input['show_interstitial']);
        }
        if ($has('disclosure_text')) {
            $value = $text('disclosure_text', 500, 'Teks disclosure');
            $data['disclosure_text'] = $value === '' ? null : $value;
        }

        if ($has('routing_rules')) {
            $rules = $this->parseRoutes($input['routing_rules'], $slug);
            $json = $rules === [] ? null : json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $gate('feature_routing', 'Routing geo/perangkat', 'routing_rules', $json, $existing['routing_rules'] ?? null);
            $data['routing_rules'] = $json;
        }

        if ($has('title') || $existing === null) {
            $title = $text('title', 190, 'Judul');
            if ($title === '') {
                $title = mb_substr((string) (($data['product_name'] ?? $existing['product_name'] ?? '') ?: UrlGuard::host($destination)), 0, 190);
            }
            $data['title'] = $title;
        }
        return $data;
    }

    private function toBool($value): int
    {
        return in_array($value, [true, 1, '1', 'on', 'true', 'yes'], true) ? 1 : 0;
    }

    /** URL guard plus the block list and loop protection. */
    public function checkDestination(string $url, string $field, string $ownSlug = ''): string
    {
        $url = UrlGuard::normalize($url, $field);
        $host = UrlGuard::host($url);
        if ($this->model(BlockedDomain::class)->match($host) !== null) {
            throw ValidationException::single($field, 'Domain tujuan diblokir karena dilaporkan berbahaya.', 'domain_blocked');
        }
        $appHost = $this->app->appHost();
        $internal = $appHost !== '' && ($host === $appHost || $host === 'www.' . $appHost);
        if ($internal || $this->model(CustomDomain::class)->findVerified($host) !== null) {
            $segment = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $row = $segment === '' ? null : $this->model(Slug::class)->resolve($segment);
            if (($row !== null && $row['target_type'] === 'link') || ($ownSlug !== '' && strcasecmp($segment, $ownSlug) === 0)) {
                throw ValidationException::single($field, 'Tujuan tidak boleh mengarah ke shortlink Bioz (mencegah redirect berputar).');
            }
        }
        return $url;
    }

    /** @param mixed $input list of {type, value, url} */
    private function parseRoutes($input, string $slug): array
    {
        if ($input === null || $input === '' || $input === []) {
            return [];
        }
        if (!is_array($input)) {
            throw ValidationException::single('routing_rules', 'Aturan routing tidak valid.');
        }
        $rules = [];
        foreach (array_values($input) as $index => $rule) {
            if (!is_array($rule)) {
                throw ValidationException::single('routing_rules', 'Aturan routing tidak valid.');
            }
            $type = (string) ($rule['type'] ?? '');
            $value = trim((string) ($rule['value'] ?? ''));
            $url = trim((string) ($rule['url'] ?? ''));
            if ($value === '' && $url === '') {
                continue;
            }
            $number = $index + 1;
            $normalized = self::normalizeRouteValue($type, $value);
            if ($normalized === null) {
                throw ValidationException::single('routing_rules', 'Aturan #' . $number . ': nilai tidak valid (negara = kode 2 huruf; perangkat = mobile/desktop/tablet; OS = android/ios/windows/macos/linux).');
            }
            $rules[] = ['type' => $type, 'value' => $normalized, 'url' => $this->checkDestination($url, 'routing_rules', $slug)];
        }
        if (count($rules) > self::MAX_ROUTES) {
            throw ValidationException::single('routing_rules', 'Maksimal ' . self::MAX_ROUTES . ' aturan routing.');
        }
        return $rules;
    }

    private static function normalizeRouteValue(string $type, string $value): ?string
    {
        switch ($type) {
            case 'country':
                return preg_match('/^[a-z]{2}$/i', $value) ? strtoupper($value) : null;
            case 'device':
                return in_array(strtolower($value), ['mobile', 'desktop', 'tablet'], true) ? strtolower($value) : null;
            case 'os':
                $names = ['android' => 'Android', 'ios' => 'iOS', 'windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux'];
                return $names[strtolower($value)] ?? null;
        }
        return null;
    }

    public static function detectMarketplace(string $url): ?string
    {
        $host = UrlGuard::host($url);
        if (preg_match('/(^|\.)(shopee\.[a-z.]+|shp\.ee)$/', $host)) {
            return 'shopee';
        }
        if (preg_match('/(^|\.)(tokopedia\.com|tokopedia\.link|tkp\.me)$/', $host)) {
            return 'tokopedia';
        }
        if (preg_match('/(^|\.)tiktok\.com$/', $host)) {
            return 'tiktok';
        }
        return null;
    }

    /** Final destination for one visitor: routing rules, then UTM and sub-ID parameters. */
    public function destinationFor(array $link, Request $request): string
    {
        $url = (string) $link['destination_url'];
        $rules = json_decode((string) $link['routing_rules'], true);
        if (is_array($rules) && $rules !== []) {
            $agent = UserAgent::parse($request->userAgent());
            $country = Geo::locate($request)['country'];
            foreach ($rules as $rule) {
                $actual = ['country' => $country, 'device' => $agent['device'], 'os' => $agent['os']][$rule['type'] ?? ''] ?? null;
                if ($actual !== null && $actual === ($rule['value'] ?? null)) {
                    $url = (string) $rule['url'];
                    break;
                }
            }
        }
        $params = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $key) {
            $params[$key] = $link[$key];
        }
        if (!empty($link['sub_id_param'])) {
            $params[$link['sub_id_param']] = $link['sub_id'] ?: $link['slug'];
        }
        return UrlGuard::withQuery($url, $params);
    }

    public function shortUrl(array $link): string
    {
        return absolute_url('/' . $link['slug']);
    }

    /** Public representation (API and webhooks). */
    public function present(array $link): array
    {
        return [
            'id' => (int) $link['id'],
            'slug' => $link['slug'],
            'short_url' => $this->shortUrl($link),
            'title' => $link['title'],
            'url' => $link['destination_url'],
            'kind' => $link['kind'],
            'redirect_type' => (int) $link['redirect_type'],
            'status' => Link::status($link),
            'is_active' => (bool) $link['is_active'],
            'expires_at' => iso_utc($link['expires_at']),
            'expired_url' => $link['expired_url'],
            'has_password' => $link['password_hash'] !== null,
            'show_interstitial' => (bool) $link['show_interstitial'],
            'disclosure_text' => $link['disclosure_text'],
            'product_name' => $link['product_name'],
            'product_price' => $link['product_price'] === null ? null : (float) $link['product_price'],
            'currency' => $link['currency'],
            'marketplace' => $link['marketplace'],
            'sub_id' => $link['sub_id'],
            'sub_id_param' => $link['sub_id_param'],
            'utm_source' => $link['utm_source'],
            'utm_medium' => $link['utm_medium'],
            'utm_campaign' => $link['utm_campaign'],
            'utm_term' => $link['utm_term'],
            'utm_content' => $link['utm_content'],
            'routing_rules' => json_decode((string) $link['routing_rules'], true) ?: [],
            'clicks' => (int) $link['click_count'],
            'last_clicked_at' => iso_utc($link['last_clicked_at']),
            'created_at' => iso_utc($link['created_at']),
            'updated_at' => iso_utc($link['updated_at']),
        ];
    }
}
