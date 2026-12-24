<?php

declare(strict_types=1);

use Bioz\Core\Application;

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

/** HTML escape for any scalar value (null becomes empty string). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Inline SVG icon (core/Icons) in the colour of the surrounding text. */
function icon(string $name, string $class = 'h-5 w-5'): string
{
    return \Bioz\Core\Icons::svg($name, $class);
}

/** A schema.org block. "<" is hex-escaped so user text cannot close the tag. */
function json_ld(array $node): string
{
    return '<script type="application/ld+json">'
        . json_encode(['@context' => 'https://schema.org'] + $node, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . '</script>';
}

/** JSON for embedding inside HTML attributes or <script type="application/json">. */
function json_attr($value): string
{
    return (string) json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function now_utc(int $offsetSeconds = 0): string
{
    return gmdate('Y-m-d H:i:s', time() + $offsetSeconds);
}

/** "Y-m-d H:i:s" (UTC) from the database -> ISO 8601 for the API. */
function iso_utc(?string $utc): ?string
{
    return $utc === null || $utc === '' ? null : str_replace(' ', 'T', $utc) . 'Z';
}

/** Plan quota: null means unlimited. */
function format_limit($limit): string
{
    return $limit === null ? 'Tanpa batas' : number_format((float) $limit, 0, ',', '.');
}

/** Absolute public URL for a path, based on APP_URL or the current request. */
function absolute_url(string $path = '/'): string
{
    return Application::instance()->absoluteUrl($path);
}

/** Cache-busted URL for a file in public/assets. */
function asset(string $path): string
{
    $file = Application::instance()->config()->get('base_path') . '/public/assets/' . $path;
    $version = is_file($file) ? substr((string) filemtime($file), -8) : '1';
    return '/assets/' . $path . '?v=' . $version;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Application::instance()->csrf()->token()) . '">';
}

/** Previously submitted value after a failed validation. */
function old(string $key, $default = '')
{
    $old = Application::instance()->session()->getFlash('_old');
    if (is_array($old) && array_key_exists($key, $old)) {
        return $old[$key];
    }
    return $default;
}

/** First validation error message for a field, rendered as a small paragraph. */
function field_error(string $key): string
{
    $errors = Application::instance()->session()->getFlash('_errors');
    if (!is_array($errors) || empty($errors[$key])) {
        return '';
    }
    return '<p class="field-error">' . e($errors[$key][0]) . '</p>';
}

function format_idr($amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function format_number($number): string
{
    return number_format((float) $number, 0, ',', '.');
}

/** Format a UTC datetime string in the application timezone. */
function format_datetime(?string $utc, string $format = 'd M Y H:i'): string
{
    if ($utc === null || $utc === '') {
        return '—';
    }
    $date = new DateTime($utc, new DateTimeZone('UTC'));
    $date->setTimezone(new DateTimeZone((string) Application::instance()->config()->get('app.timezone', 'Asia/Jakarta')));
    $text = $date->format($format);
    // Month names in Indonesian; only these four differ from English.
    return strpos($format, 'M') === false ? $text : strtr($text, ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']);
}

function format_date(?string $utc): string
{
    return format_datetime($utc, 'd M Y');
}

/** Value for <input type="datetime-local"> in the application timezone. */
function datetime_local(?string $utc): string
{
    return $utc ? format_datetime($utc, 'Y-m-d\TH:i') : '';
}

/** Parse a local (app timezone) datetime from a form into a UTC string. */
function local_to_utc(?string $local): ?string
{
    if ($local === null || trim($local) === '') {
        return null;
    }
    $timezone = new DateTimeZone((string) Application::instance()->config()->get('app.timezone', 'Asia/Jakarta'));
    try {
        $date = new DateTime(trim($local), $timezone);
    } catch (Exception $exception) {
        return null;
    }
    $date->setTimezone(new DateTimeZone('UTC'));
    return $date->format('Y-m-d H:i:s');
}

/** "150.000", "Rp 150.000", "1500,50" or "1500.50" -> decimal string; null when empty; false when invalid. */
function parse_price($input)
{
    $value = preg_replace('/^rp\.?|\s+/i', '', trim((string) $input));
    if ($value === '' || $value === null) {
        return null;
    }
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $value)) {
        $value = str_replace(['.', ','], ['', '.'], $value);
    } elseif (preg_match('/^\d+,\d{1,2}$/', $value)) {
        $value = str_replace(',', '.', $value);
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
        return false;
    }
    return (float) $value <= 9999999999999 ? number_format((float) $value, 2, '.', '') : false;
}

/** Black or white text, whichever reads better on the #rrggbb background. */
function contrast_color(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) {
        return '#ffffff';
    }
    $channel = static function (int $offset) use ($hex) {
        $value = hexdec(substr($hex, $offset, 2)) / 255;
        return $value <= 0.03928 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
    };
    $luminance = 0.2126 * $channel(0) + 0.7152 * $channel(2) + 0.0722 * $channel(4);
    return $luminance > 0.36 ? '#0f172a' : '#ffffff';
}

function str_limit(string $value, int $limit = 80): string
{
    return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit - 1) . '…' : $value;
}

/** Selected/checked attribute helpers. */
function selected($value, $current): string
{
    return (string) $value === (string) $current ? ' selected' : '';
}

function checked($condition): string
{
    return $condition ? ' checked' : '';
}
