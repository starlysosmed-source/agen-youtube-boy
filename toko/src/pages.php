<?php
// Halaman pembeli.

/** Teks polos dari admin menjadi HTML aman: "## " judul, "- " daftar, baris kosong memisah paragraf. */
function prose(string $text): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $block) {
        $lines = preg_split('/\R/', trim($block));
        if (str_starts_with($lines[0], '## ')) {
            $out .= '<h2>' . e(substr(array_shift($lines), 3)) . '</h2>';
            if (!$lines) {
                continue;
            }
        }
        if (count(array_filter($lines, fn($l) => str_starts_with($l, '- '))) === count($lines)) {
            $out .= '<ul><li>' . implode('</li><li>', array_map(fn($l) => e(substr($l, 2)), $lines)) . '</li></ul>';
        } else {
            $out .= '<p>' . implode('<br>', array_map('e', $lines)) . '</p>';
        }
    }
    return $out;
}

/** Produk aktif yang punya varian aktif, lengkap dengan harga termurah dan stok. */
function product_list(string $where = '', array $params = [], string $order = 'p.sold_count DESC, p.id DESC', int $limit = 200): array
{
    return q("SELECT p.*, c.name AS category_name,
                (SELECT MIN(v.price) FROM variants v WHERE v.product_id = p.id AND v.is_active = 1) AS min_price,
                (SELECT COUNT(*) FROM stock_items s JOIN variants v ON v.id = s.variant_id
                  WHERE v.product_id = p.id AND v.is_active = 1 AND s.status = 'available') AS stock,
                (SELECT COUNT(*) FROM variants v WHERE v.product_id = p.id AND v.is_active = 1 AND v.delivery_mode = 'manual') AS manual_variants
              FROM products p LEFT JOIN categories c ON c.id = p.category_id
              WHERE p.is_active = 1 AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id = p.id AND v.is_active = 1) $where
              ORDER BY $order LIMIT $limit", $params)->fetchAll();
}

function approved_reviews(?int $productId = null, int $limit = 6): array
{
    return q('SELECT * FROM reviews WHERE is_approved = 1' . ($productId ? ' AND product_id = ' . $productId : '') . " ORDER BY id DESC LIMIT $limit")->fetchAll();
}

function page_home(): void
{
    view('home', [
        'categories' => q('SELECT * FROM categories ORDER BY sort, name')->fetchAll(),
        'products' => product_list('', [], 'p.sold_count DESC, p.id DESC', 8),
        'reviews' => approved_reviews(),
        'faqs' => q('SELECT * FROM faqs ORDER BY sort, id LIMIT 5')->fetchAll(),
    ]);
}

function page_catalog(): void
{
    $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
    $cat = (string) ($_GET['kategori'] ?? '');
    $sort = (string) ($_GET['urut'] ?? 'terlaris');
    $orders = ['terlaris' => 'p.sold_count DESC, p.id DESC', 'termurah' => 'min_price ASC', 'termahal' => 'min_price DESC', 'terbaru' => 'p.id DESC'];
    $where = '';
    $params = [];
    if ($search !== '') {
        $where .= ' AND p.name LIKE ?';
        $params[] = '%' . addcslashes($search, '%_\\') . '%';
    }
    if ($cat !== '') {
        $where .= ' AND c.slug = ?';
        $params[] = $cat;
    }
    view('produk', [
        'title' => 'Semua Produk',
        'products' => product_list($where, $params, $orders[$sort] ?? $orders['terlaris']),
        'categories' => q('SELECT * FROM categories ORDER BY sort, name')->fetchAll(),
        'search' => $search, 'cat' => $cat, 'sort' => isset($orders[$sort]) ? $sort : 'terlaris',
    ]);
}

function page_product(string $slug): void
{
    $p = q('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.slug = ? AND p.is_active = 1', [$slug])->fetch();
    if (!$p) {
        not_found();
    }
    $variants = q('SELECT * FROM variants WHERE product_id = ? AND is_active = 1 ORDER BY sort, price', [$p['id']])->fetchAll();
    foreach ($variants as &$v) {
        $v['stock'] = variant_stock($v);
    }
    view('produk_detail', ['title' => $p['name'], 'description' => mb_substr(trim(preg_replace('/\s+/', ' ', $p['description'])), 0, 155),
        'p' => $p, 'variants' => $variants, 'reviews' => approved_reviews((int) $p['id'], 10),
        'pixel' => ['ViewContent', ['content_ids' => [(string) $p['id']], 'content_type' => 'product', 'content_name' => $p['name']]]]);
}

function page_checkout(string $variantId): void
{
    $v = find_variant((int) $variantId);
    if (!$v || !$v['is_active'] || !$v['product_active']) {
        not_found();
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        try {
            if (!throttle_hit('beli:' . client_ip(), 10, 600)) {
                throw new DomainException('Terlalu banyak pesanan dari perangkat ini. Coba lagi beberapa menit lagi.');
            }
            $o = create_order((int) $v['id'], (int) ($_POST['qty'] ?? 1), (string) ($_POST['whatsapp'] ?? ''),
                (string) ($_POST['email'] ?? ''), (string) ($_POST['note'] ?? ''));
            $_SESSION['inv'][$o['number']] = true;
            $_SESSION['pin'][$o['number']] = $o['pin'];
            redirect('/invoice/' . $o['number']);
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    }
    view('beli', ['title' => 'Beli ' . $v['product_name'], 'v' => $v, 'stock' => variant_stock($v), 'error' => $error, 'noindex' => true,
        'pixel' => ['InitiateCheckout', ['content_ids' => [(string) $v['product_id']], 'content_type' => 'product', 'value' => (int) $v['price'], 'currency' => 'IDR']]]);
}

function invoice_unlocked(string $number): bool
{
    start_session();
    return !empty($_SESSION['inv'][$number]);
}

function page_invoice(string $number): void
{
    header('Cache-Control: no-store');
    $o = find_order($number);
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        // Pesan yang sama untuk nomor salah dan PIN salah, supaya nomor invoice tidak bisa ditebak-tebak.
        $error = 'Nomor invoice atau PIN salah.';
        if (!throttle_hit('pin:' . client_ip(), 20, 900)) {
            $error = 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.';
        } elseif ($o && pin_locked($o)) {
            $error = 'Invoice ini dikunci sementara karena PIN salah berulang kali. Coba lagi 15 menit lagi atau hubungi admin.';
        } elseif ($o && verify_pin($o, (string) ($_POST['pin'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['inv'][$o['number']] = true;
            redirect('/invoice/' . $o['number']);
        }
    }
    if (!$o || !invoice_unlocked($o['number'])) {
        view('invoice_pin', ['title' => 'Buka Invoice', 'number' => strtoupper($number), 'error' => $error, 'noindex' => true]);
        return;
    }
    // Kejadian Pembelian dikirim sekali, hanya dari peramban pemesan, setelah pesanan lunas.
    $pixel = null;
    if (isset($_SESSION['pin'][$o['number']]) && in_array($o['status'], ['paid', 'delivered'], true) && empty($_SESSION['px'][$o['number']])) {
        $_SESSION['px'][$o['number']] = true;
        $pixel = ['Purchase', ['content_ids' => [(string) $o['product_id']], 'content_type' => 'product', 'num_items' => (int) $o['qty'],
            'value' => (int) $o['total'], 'currency' => 'IDR'], $o['number']];
    }
    view('invoice', [
        'title' => 'Invoice ' . $o['number'], 'noindex' => true, 'o' => $o, 'pixel' => $pixel,
        'items' => $o['status'] === 'delivered' ? order_items((int) $o['id']) : [],
        'pin' => $_SESSION['pin'][$o['number']] ?? null,
        'refund' => $o['status'] === 'delivered' ? order_refund_estimate($o) : null,
        'review' => q('SELECT * FROM reviews WHERE order_id = ?', [$o['id']])->fetch(),
    ]);
}

function page_invoice_status(string $number): void
{
    $o = find_order($number);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['status' => $o && invoice_unlocked($o['number']) ? $o['status'] : null]);
}

function page_invoice_simulate(string $number): void
{
    csrf_check();
    $o = find_order($number);
    if (!$o || !invoice_unlocked($o['number']) || setting('payment_driver') !== 'simulasi') {
        not_found();
    }
    mark_paid($o['number'], (int) $o['total'], 'SIMULASI');
    redirect('/invoice/' . $o['number']);
}

function page_invoice_review(string $number): void
{
    csrf_check();
    $o = find_order($number);
    if (!$o || !invoice_unlocked($o['number']) || $o['status'] !== 'delivered') {
        not_found();
    }
    $rating = (int) ($_POST['rating'] ?? 0);
    if ($rating >= 1 && $rating <= 5) {
        q('INSERT IGNORE INTO reviews (order_id, product_id, product_name, name_masked, rating, comment, created_at) VALUES (?,?,?,?,?,?,?)',
            [$o['id'], $o['product_id'], $o['product_name'], mask_name($o['whatsapp']), $rating, mb_substr(trim((string) ($_POST['comment'] ?? '')), 0, 500), now()]);
        flash('Terima kasih! Ulasan kamu tampil setelah diperiksa admin.');
    }
    redirect('/invoice/' . $o['number']);
}

function page_webhook(): void
{
    $raw = (string) file_get_contents('php://input', false, null, 0, 10000);
    $d = payment_verify_webhook($raw, (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
    header('Content-Type: application/json');
    if (!$d) {
        http_response_code(401);
        echo '{"ok":false}';
        return;
    }
    $r = mark_paid($d['number'], $d['amount'], $d['ref']);
    if ($r === 'mismatch' || $r === 'notfound') {
        http_response_code(422);
    }
    echo json_encode(['ok' => !in_array($r, ['mismatch', 'notfound'], true), 'result' => $r]);
}

function page_check_invoice(): void
{
    $n = strtoupper(trim((string) ($_GET['no'] ?? '')));
    if (preg_match('/^[A-Z0-9-]{5,40}$/', $n)) {
        redirect('/invoice/' . $n);
    }
    view('cek_invoice', ['title' => 'Cek Invoice', 'error' => $n !== '' ? 'Format nomor invoice tidak dikenali.' : null]);
}

function page_check_refund(): void
{
    $in = ['harga' => (int) ($_GET['harga'] ?? 0), 'garansi' => (int) ($_GET['garansi'] ?? 30), 'pakai' => (int) ($_GET['pakai'] ?? 0)];
    $under = (int) setting('refund_fee_under');
    $over = (int) setting('refund_fee_over');
    view('cek_refund', ['title' => 'Cek Estimasi Refund', 'in' => $in, 'under' => $under, 'over' => $over,
        'amount' => $in['harga'] > 0 ? refund_estimate(min($in['harga'], 100000000), 1, min($in['garansi'], 3650), $in['pakai'], $under, $over) : null]);
}

function page_static(string $slug): void
{
    if ($slug === 'faq') {
        view('faq', ['title' => 'Pertanyaan Umum', 'faqs' => q('SELECT * FROM faqs ORDER BY sort, id')->fetchAll()]);
    } elseif ($slug === 'leaderboard') {
        view('leaderboard', ['title' => 'Produk Terlaris', 'products' => product_list(' AND p.sold_count > 0', [], 'p.sold_count DESC, p.id', 10)]);
    } elseif ($slug === 'syarat' || $slug === 'privasi') {
        $text = (string) setting($slug === 'syarat' ? 'page_terms' : 'page_privacy');
        $heading = $slug === 'syarat' ? 'Syarat & Ketentuan' : 'Kebijakan Privasi';
        view('halaman', ['title' => $heading, 'heading' => $heading,
            'html' => $text !== '' ? prose($text) : '<p>Halaman ini belum diisi oleh pemilik toko.</p>']);
    } else {
        view($slug === 'kontak' ? 'kontak' : 'cara_order', ['title' => $slug === 'kontak' ? 'Kontak' : 'Cara Order']);
    }
}

function page_articles(): void
{
    view('artikel', ['title' => 'Artikel', 'articles' => q('SELECT * FROM articles WHERE is_published = 1 ORDER BY id DESC LIMIT 100')->fetchAll()]);
}

function page_article(string $slug): void
{
    $a = q('SELECT * FROM articles WHERE slug = ? AND is_published = 1', [$slug])->fetch();
    if (!$a) {
        not_found();
    }
    view('halaman', ['title' => $a['title'], 'description' => $a['excerpt'], 'heading' => $a['title'],
        'html' => '<p class="muted">' . e(tanggal($a['created_at'])) . '</p>' . prose($a['body'])]);
}

function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = ['/', '/produk', '/cara-order', '/faq', '/kontak', '/cek-invoice', '/cek-refund', '/artikel', '/leaderboard', '/syarat', '/privasi'];
    foreach (q('SELECT slug FROM products WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN) as $s) {
        $urls[] = '/produk/' . $s;
    }
    foreach (q('SELECT slug FROM articles WHERE is_published = 1')->fetchAll(PDO::FETCH_COLUMN) as $s) {
        $urls[] = '/artikel/' . $s;
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) {
        echo '<url><loc>' . e(url($u)) . '</loc></url>';
    }
    echo '</urlset>';
}
