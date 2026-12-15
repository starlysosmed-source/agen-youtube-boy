<?php
// Panel admin: /admin/...

const ADMIN_CRUDS = [
    'kategori' => ['table' => 'categories', 'title' => 'Kategori', 'label' => 'name', 'slug' => 'name', 'order' => 'sort, name',
        'fields' => ['name' => ['Nama', 'text'], 'sort' => ['Urutan', 'number']]],
    'faq' => ['table' => 'faqs', 'title' => 'FAQ', 'label' => 'question', 'order' => 'sort, id',
        'fields' => ['question' => ['Pertanyaan', 'text'], 'answer' => ['Jawaban', 'textarea'], 'sort' => ['Urutan', 'number']]],
    'artikel' => ['table' => 'articles', 'title' => 'Artikel', 'label' => 'title', 'slug' => 'title', 'order' => 'id DESC', 'created' => true,
        'fields' => ['title' => ['Judul', 'text'], 'excerpt' => ['Ringkasan singkat', 'text'], 'body' => ['Isi', 'textarea'], 'is_published' => ['Terbitkan', 'checkbox']]],
];

const ADMIN_SETTINGS = [
    'Toko' => [
        'store_name' => ['Nama toko', 'text'], 'tagline' => ['Slogan', 'text'], 'meta_description' => ['Deskripsi untuk mesin pencari', 'text'],
        'accent' => ['Warna utama (pilih warna muda; teks di atasnya gelap)', 'color'], 'invoice_prefix' => ['Awalan nomor invoice', 'text'],
    ],
    'Kontak' => [
        'wa_admin' => ['WhatsApp admin (62...)', 'text'], 'email_admin' => ['Email admin', 'text'],
        'instagram' => ['Username Instagram', 'text'], 'tiktok' => ['Username TikTok', 'text'],
    ],
    'Pesanan & refund' => [
        'order_expiry_minutes' => ['Batas waktu bayar (menit)', 'number'],
        'refund_fee_under' => ['Potongan refund bila dipakai < 7 hari (%)', 'number'], 'refund_fee_over' => ['Potongan refund bila dipakai 7 hari atau lebih (%)', 'number'],
    ],
    'Pembayaran' => [
        'payment_driver' => ['Mode pembayaran', ['simulasi' => 'Simulasi (uji coba, tanpa uang sungguhan)', 'webhook' => 'QRIS + kode unik (verifikasi lewat webhook atau admin)']],
        'payment_qr_static' => ['Alamat gambar QRIS toko (https://...)', 'text'], 'payment_fee' => ['Biaya layanan per pesanan (Rp)', 'number'],
        'payment_secret' => ['Kunci rahasia webhook', 'text'],
    ],
    'Notifikasi' => [
        'notify_driver' => ['Mode notifikasi', ['log' => 'Catat ke berkas saja (uji coba)', 'live' => 'Kirim email dan WhatsApp']],
        'wa_gateway_url' => ['Alamat API gateway WhatsApp', 'text'], 'wa_gateway_token' => ['Token gateway WhatsApp', 'text'],
    ],
    'Iklan' => ['meta_pixel_id' => ['ID Meta Pixel (angka saja, kosongkan bila tidak beriklan)', 'text']],
    'Halaman' => ['page_terms' => ['Syarat & Ketentuan', 'textarea'], 'page_privacy' => ['Kebijakan Privasi', 'textarea']],
];

/** Simpan gambar unggahan ke public/uploads; null bila tidak ada berkas. */
function save_upload(string $field): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2 * 1024 * 1024 ? @getimagesize($f['tmp_name']) : false;
    if (!$info || !isset($ext[$info[2]])) {
        throw new DomainException('Gambar harus JPG, PNG, atau WebP dan paling besar 2 MB.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../public/uploads/' . $name)) {
        throw new DomainException('Gambar gagal disimpan. Periksa izin folder public/uploads.');
    }
    return $name;
}

function admin_dispatch(string $rest = ''): void
{
    header('Cache-Control: no-store');
    start_session();
    $seg = explode('/', trim($rest, '/'));
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post) {
        csrf_check();
    }
    if ($seg[0] === 'masuk') {
        admin_login($post);
        return;
    }
    if (empty($_SESSION['admin_id'])) {
        redirect('/admin/masuk');
    }
    try {
        match (true) {
            $seg[0] === '' => admin_dashboard(),
            $seg[0] === 'keluar' && $post => admin_logout(),
            $seg[0] === 'pesanan' && !isset($seg[1]) => admin_orders(),
            $seg[0] === 'pesanan' && ctype_digit($seg[1]) => admin_order((int) $seg[1], $post),
            $seg[0] === 'produk' && !isset($seg[1]) => admin_products(),
            $seg[0] === 'produk' && ($seg[1] === 'baru' || ctype_digit($seg[1])) => admin_product((int) $seg[1], $post),
            $seg[0] === 'ulasan' => admin_reviews($post),
            $seg[0] === 'pengaturan' => admin_settings($post),
            isset(ADMIN_CRUDS[$seg[0]]) && !isset($seg[1]) => admin_crud($seg[0], $post),
            default => not_found(),
        };
    } catch (DomainException $e) {
        flash($e->getMessage(), 'err');
        redirect('/admin/' . trim($rest, '/'));
    }
}

function admin_login(bool $post): void
{
    $error = null;
    if (!q('SELECT 1 FROM admins LIMIT 1')->fetch()) {
        admin_setup($post);
        return;
    }
    if ($post) {
        $key = 'masuk:' . client_ip();
        $a = q('SELECT * FROM admins WHERE email = ?', [trim((string) ($_POST['email'] ?? ''))])->fetch();
        if (throttle_blocked($key, 5, 900)) {
            $error = 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.';
        } elseif ($a && password_verify((string) ($_POST['password'] ?? ''), $a['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $a['id'];
            redirect('/admin');
        } else {
            throttle_add($key);
            $error = 'Email atau kata sandi salah.';
        }
    }
    view('admin/masuk', ['title' => 'Masuk', 'error' => $error, 'bare' => true]);
}

/** Toko baru: buat admin pertama dengan setup_key dari config.php. */
function admin_setup(bool $post): void
{
    require_once __DIR__ . '/seed.php';
    $key = (string) config('setup_key');
    $error = null;
    if ($post && $key !== '') {
        try {
            if (!throttle_hit('setup:' . client_ip(), 5, 900) || !hash_equals($key, (string) ($_POST['setup_key'] ?? ''))) {
                throw new DomainException('Kunci pemasangan salah.');
            }
            create_admin(trim((string) ($_POST['email'] ?? '')), (string) ($_POST['password'] ?? ''));
            if (isset($_POST['contoh'])) {
                seed_demo();
            }
            flash('Admin dibuat. Silakan masuk, lalu kosongkan lagi setup_key di config.php.');
            redirect('/admin/masuk');
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    }
    view('admin/pasang', ['title' => 'Pemasangan', 'error' => $error, 'ready' => $key !== '', 'bare' => true]);
}

function admin_logout(): void
{
    $_SESSION = [];
    session_destroy();
    redirect('/admin/masuk');
}

function admin_dashboard(): void
{
    $paid = "status IN ('paid','delivered')";
    view('admin/dasbor', ['title' => 'Dasbor',
        'today' => q("SELECT COUNT(*) n, COALESCE(SUM(total),0) s FROM orders WHERE $paid AND paid_at >= ?", [date('Y-m-d 00:00:00')])->fetch(),
        'month' => q("SELECT COUNT(*) n, COALESCE(SUM(total),0) s FROM orders WHERE $paid AND paid_at >= ?", [date('Y-m-01 00:00:00')])->fetch(),
        'todo' => q("SELECT * FROM orders WHERE status IN ('paid','review') ORDER BY id LIMIT 50")->fetchAll(),
        'pending' => (int) q("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
        'low' => q("SELECT v.id, v.name, p.id AS product_id, p.name AS product_name,
                      (SELECT COUNT(*) FROM stock_items s WHERE s.variant_id = v.id AND s.status = 'available') AS stock
                    FROM variants v JOIN products p ON p.id = v.product_id
                    WHERE v.is_active = 1 AND p.is_active = 1 AND v.delivery_mode = 'auto' HAVING stock < 3 ORDER BY stock, p.name LIMIT 30")->fetchAll(),
    ]);
}

function admin_orders(): void
{
    $status = (string) ($_GET['status'] ?? '');
    $search = trim((string) ($_GET['q'] ?? ''));
    $where = '1=1';
    $params = [];
    if (isset(STATUS_LABEL[$status])) {
        $where .= ' AND status = ?';
        $params[] = $status;
    }
    if ($search !== '') {
        $where .= ' AND (number LIKE ? OR whatsapp LIKE ? OR email LIKE ?)';
        $like = '%' . addcslashes($search, '%_\\') . '%';
        array_push($params, $like, $like, $like);
    }
    $page = max(1, (int) ($_GET['hal'] ?? 1));
    $rows = q("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 51 OFFSET " . (($page - 1) * 50), $params)->fetchAll();
    view('admin/pesanan', ['title' => 'Pesanan', 'orders' => array_slice($rows, 0, 50), 'more' => count($rows) > 50,
        'page' => $page, 'status' => $status, 'search' => $search]);
}

function admin_order(int $id, bool $post): void
{
    $o = q('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
    if (!$o) {
        not_found();
    }
    if ($post) {
        switch ($_POST['action'] ?? '') {
            case 'paid':
                $r = mark_paid($o['number'], (int) $o['total'], 'ADMIN');
                flash($r === 'already' ? 'Pesanan ini sudah pernah ditandai lunas.' : 'Pesanan ditandai lunas.');
                break;
            case 'deliver':
                deliver_order($id, (string) ($_POST['content'] ?? ''));
                flash('Pesanan terkirim.');
                break;
            case 'replace':
                replace_unit($id, (int) ($_POST['item_id'] ?? 0), (string) ($_POST['content'] ?? ''));
                flash('Unit diganti. Unit lama tetap tercatat sebagai riwayat.');
                break;
            case 'refund':
                refund_order($id, (int) ($_POST['amount'] ?? -1), (string) ($_POST['note'] ?? ''));
                flash('Pesanan ditandai refund. Kembalikan dananya ke pembeli secara manual.');
                break;
            case 'pin':
                flash('PIN baru: ' . reset_pin($id) . '. Sampaikan ke pembeli; PIN ini tidak ditampilkan lagi.');
                break;
            case 'cancel':
                cancel_order($id);
                flash('Pesanan dibatalkan dan stoknya dilepas.');
                break;
        }
        redirect('/admin/pesanan/' . $id);
    }
    view('admin/pesanan_detail', ['title' => 'Pesanan ' . $o['number'], 'o' => $o, 'items' => order_items($id, true),
        'refund' => in_array($o['status'], ['delivered', 'paid', 'review'], true) ? order_refund_estimate($o) : null,
        'available' => (int) q("SELECT COUNT(*) FROM stock_items WHERE variant_id = ? AND status = 'available'", [$o['variant_id']])->fetchColumn()]);
}

function admin_products(): void
{
    view('admin/produk', ['title' => 'Produk', 'products' => q("SELECT p.*, c.name AS category_name,
          (SELECT COUNT(*) FROM variants v WHERE v.product_id = p.id) AS variants,
          (SELECT COUNT(*) FROM stock_items s JOIN variants v ON v.id = s.variant_id WHERE v.product_id = p.id AND s.status = 'available') AS stock
        FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.sort, p.name")->fetchAll()]);
}

function admin_product(int $id, bool $post): void
{
    $p = $id ? q('SELECT * FROM products WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$p) {
        not_found();
    }
    if ($post) {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '') {
                throw new DomainException('Nama produk wajib diisi.');
            }
            $data = [(int) ($_POST['category_id'] ?? 0) ?: null, mb_substr($name, 0, 120), (string) ($_POST['description'] ?? ''),
                isset($_POST['is_active']) ? 1 : 0, (int) ($_POST['sort'] ?? 0)];
            $image = save_upload('image');
            if ($p) {
                q('UPDATE products SET category_id = ?, name = ?, description = ?, is_active = ?, sort = ? WHERE id = ?', [...$data, $id]);
            } else {
                q('INSERT INTO products (category_id, name, description, is_active, sort, slug, created_at) VALUES (?,?,?,?,?,?,?)',
                    [...$data, unique_slug('products', $name), now()]);
                $id = (int) db()->lastInsertId();
            }
            if ($image) {
                q('UPDATE products SET image = ? WHERE id = ?', [$image, $id]);
            }
            flash('Produk disimpan.');
        } elseif ($p && $action === 'delete') {
            if (q('SELECT 1 FROM orders WHERE product_id = ? LIMIT 1', [$id])->fetch()) {
                throw new DomainException('Produk yang sudah punya pesanan tidak bisa dihapus. Nonaktifkan saja.');
            }
            q('DELETE s FROM stock_items s JOIN variants v ON v.id = s.variant_id WHERE v.product_id = ?', [$id]);
            q('DELETE FROM variants WHERE product_id = ?', [$id]);
            q('DELETE FROM products WHERE id = ?', [$id]);
            flash('Produk dihapus.');
            redirect('/admin/produk');
        } elseif ($p && $action === 'variant') {
            $vid = (int) ($_POST['variant_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $price = (int) ($_POST['price'] ?? 0);
            if ($name === '' || $price < 1) {
                throw new DomainException('Nama paket dan harga wajib diisi.');
            }
            $data = [mb_substr($name, 0, 120), mb_substr(trim((string) ($_POST['type_label'] ?? '')), 0, 40), max(1, (int) ($_POST['duration_days'] ?? 30)),
                max(0, (int) ($_POST['warranty_days'] ?? 0)), $price, (int) ($_POST['compare_price'] ?? 0) ?: null,
                ($_POST['delivery_mode'] ?? '') === 'manual' ? 'manual' : 'auto', mb_substr(trim((string) ($_POST['note_label'] ?? '')), 0, 120) ?: null,
                isset($_POST['is_active']) ? 1 : 0, (int) ($_POST['sort'] ?? 0)];
            if ($vid) {
                q('UPDATE variants SET name=?, type_label=?, duration_days=?, warranty_days=?, price=?, compare_price=?, delivery_mode=?, note_label=?, is_active=?, sort=?
                   WHERE id = ? AND product_id = ?', [...$data, $vid, $id]);
            } else {
                q('INSERT INTO variants (name, type_label, duration_days, warranty_days, price, compare_price, delivery_mode, note_label, is_active, sort, product_id)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...$data, $id]);
            }
            flash('Paket disimpan.');
        } elseif ($p && $action === 'stock_add') {
            $vid = (int) q('SELECT id FROM variants WHERE id = ? AND product_id = ?', [(int) ($_POST['variant_id'] ?? 0), $id])->fetchColumn();
            $lines = array_filter(array_map('trim', preg_split('/\R/', (string) ($_POST['lines'] ?? ''))), 'strlen');
            if (!$vid || !$lines) {
                throw new DomainException('Isi minimal satu baris stok.');
            }
            foreach ($lines as $line) {
                q("INSERT INTO stock_items (variant_id, content, status, created_at) VALUES (?, ?, 'available', ?)", [$vid, $line, now()]);
            }
            flash(count($lines) . ' unit stok ditambahkan.');
        } elseif ($p && $action === 'stock_delete') {
            q("DELETE s FROM stock_items s JOIN variants v ON v.id = s.variant_id WHERE s.id = ? AND v.product_id = ? AND s.status = 'available'",
                [(int) ($_POST['item_id'] ?? 0), $id]);
            flash('Unit stok dihapus.');
        }
        redirect('/admin/produk/' . $id);
    }
    $variants = $p ? q('SELECT * FROM variants WHERE product_id = ? ORDER BY sort, price', [$id])->fetchAll() : [];
    foreach ($variants as &$v) {
        $v['items'] = q("SELECT id, content FROM stock_items WHERE variant_id = ? AND status = 'available' ORDER BY id LIMIT 200", [$v['id']])->fetchAll();
    }
    view('admin/produk_form', ['title' => $p ? $p['name'] : 'Produk baru', 'p' => $p, 'variants' => $variants,
        'categories' => q('SELECT * FROM categories ORDER BY sort, name')->fetchAll()]);
}

function admin_reviews(bool $post): void
{
    if ($post) {
        $rid = (int) ($_POST['id'] ?? 0);
        if (($_POST['action'] ?? '') === 'delete') {
            q('DELETE FROM reviews WHERE id = ?', [$rid]);
        } else {
            q('UPDATE reviews SET is_approved = 1 - is_approved WHERE id = ?', [$rid]);
        }
        redirect('/admin/ulasan');
    }
    view('admin/ulasan', ['title' => 'Ulasan', 'reviews' => q('SELECT * FROM reviews ORDER BY is_approved, id DESC LIMIT 200')->fetchAll()]);
}

function admin_settings(bool $post): void
{
    if ($post) {
        if (($_POST['action'] ?? '') === 'password') {
            if (strlen((string) ($_POST['password'] ?? '')) < 10) {
                throw new DomainException('Kata sandi baru minimal 10 karakter.');
            }
            q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            flash('Kata sandi diganti.');
            redirect('/admin/pengaturan');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_POST['accent'] ?? ''))) {
            throw new DomainException('Warna aksen harus berupa kode seperti #8ecdf7.');
        }
        if (!preg_match('/^\d{0,20}$/', trim((string) ($_POST['meta_pixel_id'] ?? '')))) {
            throw new DomainException('ID Meta Pixel hanya berisi angka.');
        }
        $qr = trim((string) ($_POST['payment_qr_static'] ?? ''));
        if ($qr !== '' && !preg_match('#^https://#', $qr)) {
            throw new DomainException('Alamat gambar QRIS harus diawali https://');
        }
        foreach (ADMIN_SETTINGS as $fields) {
            foreach ($fields as $k => [$label, $type]) {
                $v = trim((string) ($_POST[$k] ?? ''));
                if (is_array($type) && !isset($type[$v])) {
                    continue;
                }
                set_setting($k, $type === 'number' ? (string) max(0, (int) $v) : $v);
            }
        }
        if ($logo = save_upload('logo')) {
            set_setting('logo', $logo);
        } elseif (isset($_POST['logo_reset'])) {
            set_setting('logo', '');
        }
        flash('Pengaturan disimpan.');
        redirect('/admin/pengaturan');
    }
    view('admin/pengaturan', ['title' => 'Pengaturan']);
}

function admin_crud(string $key, bool $post): void
{
    $c = ADMIN_CRUDS[$key];
    $t = $c['table'];
    if ($post) {
        $rid = (int) ($_POST['id'] ?? 0);
        if (($_POST['action'] ?? '') === 'delete') {
            q("DELETE FROM `$t` WHERE id = ?", [$rid]);
            if ($t === 'categories') {
                q('UPDATE products SET category_id = NULL WHERE category_id = ?', [$rid]);
            }
            flash('Dihapus.');
            redirect('/admin/' . $key);
        }
        $data = [];
        foreach ($c['fields'] as $f => [$label, $type]) {
            $data[$f] = match ($type) {
                'checkbox' => isset($_POST[$f]) ? 1 : 0,
                'number' => (int) ($_POST[$f] ?? 0),
                default => trim((string) ($_POST[$f] ?? '')),
            };
        }
        if ($data[$c['label']] === '') {
            throw new DomainException($c['fields'][$c['label']][0] . ' wajib diisi.');
        }
        if (isset($c['slug']) && !$rid) { // alamat halaman tidak berubah saat disunting
            $data['slug'] = unique_slug($t, $data[$c['slug']], $rid);
        }
        if ($rid) {
            q("UPDATE `$t` SET " . implode(', ', array_map(fn($f) => "`$f` = ?", array_keys($data))) . ' WHERE id = ?', [...array_values($data), $rid]);
        } else {
            if (!empty($c['created'])) {
                $data['created_at'] = now();
            }
            q("INSERT INTO `$t` (`" . implode('`, `', array_keys($data)) . '`) VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')', array_values($data));
        }
        flash('Disimpan.');
        redirect('/admin/' . $key);
    }
    $edit = isset($_GET['id']) ? q("SELECT * FROM `$t` WHERE id = ?", [(int) $_GET['id']])->fetch() : null;
    view('admin/crud', ['title' => $c['title'], 'key' => $key, 'c' => $c, 'edit' => $edit ?: null,
        'rows' => q("SELECT * FROM `$t` ORDER BY {$c['order']} LIMIT 500")->fetchAll()]);
}
