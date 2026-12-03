<?php
declare(strict_types=1);

function cfg(string $key)
{
    return $GLOBALS['CONFIG'][$key] ?? null;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function base_url(): string
{
    $b = (string) cfg('base_url');
    if ($b !== '') return rtrim($b, '/');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https://' : 'http://') . $host;
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------- Persian text & numbers ----------

const FA_DIGITS = ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'];

function fa($s): string
{
    return strtr((string) $s, FA_DIGITS);
}

function en_digits($s): string
{
    static $map = null;
    if ($map === null) {
        $map = array_flip(FA_DIGITS);
        foreach (['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'] as $i => $d) $map[$d] = (string) $i;
    }
    return strtr((string) $s, $map);
}

function money($n, bool $unit = true): string
{
    return fa(number_format((int) $n, 0, '', '٬')) . ($unit ? ' تومان' : '');
}

/** Parse a user-typed number: "۱۲۰٬۰۰۰", "120,000 تومان" → 120000. */
function to_int($v): int
{
    $s = preg_replace('/[^0-9\-]/', '', en_digits((string) $v));
    return $s === '' || $s === '-' ? 0 : (int) $s;
}

/** Normalise Persian/Arabic text for search and matching. */
function norm($s): string
{
    $s = en_digits((string) $s);
    $s = strtr($s, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا', 'ٱ' => 'ا', 'ؤ' => 'و', 'ـ' => '', "\u{200C}" => ' ']);
    $s = mb_strtolower($s);
    $s = preg_replace('/[\x{064B}-\x{065F}]/u', '', $s);
    $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/** Part numbers are compared without spaces, dashes or case: "BKR 6E-11" → "bkr6e11". */
function sku_norm($s): string
{
    return preg_replace('/[^a-z0-9]/', '', strtolower(en_digits((string) $s)));
}

function slugify($s): string
{
    $s = str_replace(' ', '-', norm($s));
    return trim(mb_substr($s, 0, 80), '-');
}

function phone_norm($s): string
{
    $d = preg_replace('/\D/', '', en_digits((string) $s));
    if (str_starts_with($d, '98')) $d = '0' . substr($d, 2);
    if (strlen($d) === 10 && $d[0] === '9') $d = '0' . $d;
    return $d;
}

function valid_mobile(string $p): bool
{
    return (bool) preg_match('/^09\d{9}$/', $p);
}

// ---------- Jalali dates ----------

function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function jdate($ts, bool $time = false): string
{
    if (!$ts) return '';
    $t = is_numeric($ts) ? (int) $ts : strtotime((string) $ts);
    [$y, $m, $d] = gregorian_to_jalali((int) date('Y', $t), (int) date('n', $t), (int) date('j', $t));
    $out = sprintf('%04d/%02d/%02d', $y, $m, $d);
    if ($time) $out .= ' ' . date('H:i', $t);
    return fa($out);
}

// ---------- settings ----------

function setting(string $key, $default = [])
{
    $cache = &$GLOBALS['__settings'];
    if (!isset($cache) || !array_key_exists($key, $cache)) {
        $v = val('SELECT value FROM settings WHERE key = ?', [$key]);
        $cache[$key] = $v === null ? null : json_decode((string) $v, true);
    }
    $v = $cache[$key];
    if (is_array($default) && $default) return array_replace($default, is_array($v) ? $v : []);
    return $v ?? $default;
}

function save_setting(string $key, $value): void
{
    q('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value',
        [$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
    unset($GLOBALS['__settings'][$key]);
}

// ---------- HTTP ----------

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $msg, int $code = 400, array $extra = []): never
{
    json_out(['ok' => false, 'error' => $msg] + $extra, $code);
}

function read_json(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '[]', true);
    return is_array($d) ? $d : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_ok(?string $t): bool
{
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

/** Requests that change state must carry the session token (header for fetch, field for forms). */
function require_csrf(): void
{
    $t = $_SERVER['HTTP_X_CSRF'] ?? ($_POST['_csrf'] ?? null);
    if (!csrf_ok($t)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json') || isset($_SERVER['HTTP_X_CSRF'])) {
            json_error('نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.', 419);
        }
        http_response_code(419);
        exit('نشست منقضی شده است. صفحه را دوباره بارگذاری کنید.');
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Returns false once $max hits happen within $window seconds for this IP and bucket. */
function rate_limit(string $bucket, int $max, int $window): bool
{
    $key = $bucket . ':' . client_ip();
    q('DELETE FROM hits WHERE at < ?', [time() - 86400]);
    $n = (int) val('SELECT COUNT(*) FROM hits WHERE key = ? AND at > ?', [$key, time() - $window]);
    if ($n >= $max) return false;
    q('INSERT INTO hits(key, at) VALUES(?, ?)', [$key, time()]);
    return true;
}

// ---------- views ----------

function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include ROOT . '/app/views/' . $name . '.php';
    return (string) ob_get_clean();
}

function page(string $name, array $vars = [], array $meta = []): never
{
    $content = view($name, $vars);
    echo view('layout', ['content' => $content, 'meta' => $meta + ['title' => '', 'description' => '', 'canonical' => '', 'page' => $name]]);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    page('404', [], ['title' => 'صفحه پیدا نشد', 'noindex' => true]);
}

function asset(string $path): string
{
    $f = ROOT . '/assets/' . $path;
    return '/assets/' . $path . (is_file($f) ? '?v=' . filemtime($f) : '');
}
