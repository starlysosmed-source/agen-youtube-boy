<?php
const SETTING_DEFAULTS = [
    'store_name' => 'PremiumKuy',
    'tagline' => 'Bayar, langsung aktif.',
    'meta_description' => 'Toko aplikasi dan akun premium dengan proses otomatis 24 jam. Bayar pakai QRIS, pesanan langsung terkirim.',
    'accent' => '#8ecdf7',
    'logo' => '',
    'wa_admin' => '',
    'email_admin' => '',
    'instagram' => '',
    'tiktok' => '',
    'invoice_prefix' => 'PK',
    'order_expiry_minutes' => '30',
    'refund_fee_under' => '10',
    'refund_fee_over' => '20',
    'payment_driver' => 'simulasi',
    'payment_secret' => '',
    'payment_fee' => '0',
    'payment_qr_static' => '',
    'notify_driver' => 'log',
    'wa_gateway_url' => '',
    'wa_gateway_token' => '',
    'meta_pixel_id' => '',
    'page_terms' => '',
    'page_privacy' => '',
];

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int $n): string
{
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function setting(string $k, ?string $default = null): ?string
{
    static $cache;
    if ($cache === null || $k === "\0reset") {
        $cache = [];
        foreach (q('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = $r['v'];
        }
        if ($k === "\0reset") {
            return null;
        }
    }
    return $cache[$k] ?? $default ?? (SETTING_DEFAULTS[$k] ?? null);
}

function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
    setting("\0reset");
}

function url(string $path = '/'): string
{
    return rtrim((string) config('base_url'), '/') . $path;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('toko_sess');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => str_starts_with((string) config('base_url'), 'https'),
        'path' => '/',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $sent = (string) ($_POST['_csrf'] ?? '');
    if ($sent === '' || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Sesi formulir tidak berlaku. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    start_session();
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Render views/$name.php di dalam layout (admin/* memakai layout admin). */
function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $name . '.php';
    $content = ob_get_clean();
    $title = $data['title'] ?? null;
    require __DIR__ . '/../views/' . (str_starts_with($name, 'admin/') ? 'admin/layout' : 'layout') . '.php';
}

function not_found(): never
{
    http_response_code(404);
    view('halaman', ['title' => 'Halaman tidak ditemukan', 'heading' => 'Halaman tidak ditemukan',
        'html' => '<p>Alamat yang kamu buka tidak ada. <a href="' . e(url('/produk')) . '">Lihat semua produk</a>.</p>']);
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

/** true bila kunci ini sudah mencapai $max kejadian dalam $seconds terakhir. */
function throttle_blocked(string $key, int $max, int $seconds): bool
{
    $n = q('SELECT COUNT(*) FROM throttle WHERE k = ? AND hit_at > ?', [$key, date('Y-m-d H:i:s', time() - $seconds)])->fetchColumn();
    return $n >= $max;
}

function throttle_add(string $key): void
{
    q('INSERT INTO throttle (k, hit_at) VALUES (?, ?)', [$key, now()]);
    if (random_int(1, 50) === 1) {
        q('DELETE FROM throttle WHERE hit_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

/** Catat satu kejadian; false bila batas sudah terlampaui. */
function throttle_hit(string $key, int $max, int $seconds): bool
{
    if (throttle_blocked($key, $max, $seconds)) {
        return false;
    }
    throttle_add($key);
    return true;
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'item';
}

function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    $slug = slugify($base);
    $try = $slug;
    $i = 2;
    while (q("SELECT 1 FROM `$table` WHERE slug = ? AND id <> ?", [$try, $ignoreId])->fetch()) {
        $try = $slug . '-' . $i++;
    }
    return $try;
}

function wa_link(string $text = ''): string
{
    $n = preg_replace('/\D/', '', (string) setting('wa_admin'));
    return $n === '' ? url('/kontak') : 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function tanggal(?string $dt, bool $withTime = false): string
{
    if (!$dt) {
        return '-';
    }
    static $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t) . ($withTime ? date(', H.i', $t) . ' WIB' : '');
}
