<?php
// Satu pintu masuk untuk semua halaman.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false; // php -S: berkas statis dilayani langsung
}
require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/pages.php';
require __DIR__ . '/../src/admin.php';

$base = rtrim((string) parse_url((string) config('base_url'), PHP_URL_PATH), '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$routes = [
    ['GET', '#^/$#', 'page_home'],
    ['GET', '#^/produk$#', 'page_catalog'],
    ['GET', '#^/produk/([a-z0-9-]+)$#', 'page_product'],
    ['GET|POST', '#^/beli/(\d+)$#', 'page_checkout'],
    ['GET|POST', '#^/invoice/([A-Za-z0-9-]{5,40})$#', 'page_invoice'],
    ['GET', '#^/invoice/([A-Za-z0-9-]{5,40})/status$#', 'page_invoice_status'],
    ['POST', '#^/invoice/([A-Za-z0-9-]{5,40})/simulasi$#', 'page_invoice_simulate'],
    ['POST', '#^/invoice/([A-Za-z0-9-]{5,40})/ulasan$#', 'page_invoice_review'],
    ['POST', '#^/webhook/bayar$#', 'page_webhook'],
    ['GET', '#^/cek-invoice$#', 'page_check_invoice'],
    ['GET', '#^/cek-refund$#', 'page_check_refund'],
    ['GET', '#^/(cara-order|faq|kontak|syarat|privasi|leaderboard)$#', 'page_static'],
    ['GET', '#^/artikel$#', 'page_articles'],
    ['GET', '#^/artikel/([a-z0-9-]+)$#', 'page_article'],
    ['GET', '#^/sitemap\.xml$#', 'page_sitemap'],
    ['GET|POST', '#^/admin(?:/(.*))?$#', 'admin_dispatch'],
];

if ($method === 'HEAD') {
    $method = 'GET';
}
foreach ($routes as [$m, $re, $fn]) {
    if (preg_match($re, $path, $args)) {
        if (!in_array($method, explode('|', $m), true)) {
            http_response_code(405);
            header('Allow: ' . str_replace('|', ', ', $m));
            exit('Metode tidak diizinkan.');
        }
        if ($fn !== 'page_webhook') {
            expire_orders();
        }
        $fn(...array_slice($args, 1));
        exit;
    }
}
not_found();
