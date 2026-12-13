<?php
function test_schema_loads(): void
{
    eq(11, count(db()->query('SHOW TABLES')->fetchAll()), 'jumlah tabel');
    eq('PremiumKuy', setting('store_name'));
    set_setting('store_name', 'Toko Lain');
    eq('Toko Lain', setting('store_name'));
}

function test_normalize_wa(): void
{
    eq('6281234567890', normalize_wa('0812-3456-7890'));
    eq('6281234567890', normalize_wa('+62 812 3456 7890'));
    eq('6281234567890', normalize_wa('81234567890'));
    eq(null, normalize_wa('abc'));
    eq(null, normalize_wa('0812'));
    eq(null, normalize_wa("0812345678\n90<script>"));
}

function test_refund_estimate(): void
{
    eq(36000, refund_estimate(50000, 1, 30, 6, 10, 20));
    eq(26600, refund_estimate(50000, 1, 30, 10, 10, 20));
    eq(0, refund_estimate(50000, 1, 30, 30, 10, 20));
    eq(0, refund_estimate(50000, 1, 30, 45, 10, 20));
    eq(0, refund_estimate(50000, 1, 0, 0, 10, 20));
    eq(72000, refund_estimate(50000, 2, 30, 6, 10, 20));
    eq(45000, refund_estimate(50000, 1, 30, -3, 10, 20), 'hari negatif dianggap 0');
}

function test_order_auto_flow(): void
{
    $vid = make_variant(3);
    $o = create_order($vid, 2, '081234567890', 'a@b.co', null);
    eq(1, preg_match('/^PK-\d{8}-[A-Z2-9]{6}$/', $o['number']), 'format nomor');
    eq(1, preg_match('/^\d{6}$/', $o['pin']), 'format PIN');
    $row = find_order($o['number']);
    eq(100000, (int) $row['total']);
    eq('pending', $row['status']);
    eq(2, stock_count($vid, 'reserved'));
    eq(0, count(order_items((int) $row['id'])), 'belum bayar, belum ada unit');

    eq('mismatch', mark_paid($o['number'], 99999, 'x'));
    eq('notfound', mark_paid('TIDAK-ADA', 100000, 'x'));
    eq('delivered', mark_paid($o['number'], 100000, 'REF1'));
    eq('already', mark_paid($o['number'], 100000, 'REF1'), 'notifikasi ganda');
    eq(2, stock_count($vid, 'sold'));
    eq(1, stock_count($vid, 'available'));
    eq(2, count(order_items((int) $row['id'])));
    eq(2, (int) q('SELECT sold_count FROM products')->fetchColumn(), 'terjual dihitung sekali');
}

function test_order_rejections(): void
{
    $vid = make_variant(1);
    throws(fn() => create_order($vid, 2, '081234567890', null, null), 'Stok tersisa 1');
    throws(fn() => create_order($vid, 0, '081234567890', null, null), 'Jumlah');
    throws(fn() => create_order($vid, 1, 'bukan nomor', null, null), 'WhatsApp');
    throws(fn() => create_order($vid, 1, '081234567890', 'bukan-email', null), 'email');
    throws(fn() => create_order(999, 1, '081234567890', null, null), 'tidak dijual');
    eq(1, stock_count($vid, 'available'), 'pesanan gagal tidak mengunci stok');
    create_order($vid, 1, '081234567890', null, null);
    throws(fn() => create_order($vid, 1, '081234567890', null, null), 'habis');
    q('UPDATE variants SET is_active = 0');
    throws(fn() => create_order($vid, 1, '081234567890', null, null), 'tidak dijual');
}

function test_expiry_and_late_payment(): void
{
    $vid = make_variant(1);
    $o = create_order($vid, 1, '081234567890', null, null);
    eq(0, expire_orders(), 'belum lewat batas');
    q("UPDATE orders SET expires_at = '2000-01-01 00:00:00'");
    eq(1, expire_orders());
    eq(1, stock_count($vid, 'available'), 'unit kembali ke stok');
    eq('review', mark_paid($o['number'], 50000, 'TELAT'));
    eq('review', find_order($o['number'])['status']);
    eq(1, stock_count($vid, 'available'), 'bayar telat tidak mengambil stok otomatis');
    deliver_order((int) find_order($o['number'])['id'], null);
    eq('delivered', find_order($o['number'])['status']);
    eq(1, stock_count($vid, 'sold'));
}

function test_manual_delivery(): void
{
    $vid = make_variant(0, 'manual', 30000, 'Email akun kamu');
    throws(fn() => create_order($vid, 1, '081234567890', null, ''), 'wajib diisi');
    $o = create_order($vid, 1, '081234567890', null, 'saya@contoh.id');
    eq('paid', mark_paid($o['number'], 30000, 'R'));
    $id = (int) find_order($o['number'])['id'];
    deliver_order($id, 'Undangan sudah dikirim ke email kamu');
    eq('delivered', find_order($o['number'])['status']);
    eq('Undangan sudah dikirim ke email kamu', order_items($id)[0]['content']);
    throws(fn() => deliver_order($id, 'lagi'), 'tidak sedang menunggu');
}

function test_pin_lockout_and_reset(): void
{
    $o = create_order(make_variant(1), 1, '081234567890', null, null);
    $wrong = $o['pin'] === '000000' ? '111111' : '000000';
    for ($i = 0; $i < 5; $i++) {
        eq(false, verify_pin(find_order($o['number']), $wrong));
    }
    eq(true, pin_locked(find_order($o['number'])), 'terkunci setelah 5 kali salah');
    eq(false, verify_pin(find_order($o['number']), $o['pin']), 'PIN benar pun ditolak saat terkunci');
    $new = reset_pin((int) find_order($o['number'])['id']);
    eq(true, verify_pin(find_order($o['number']), $new));
}

function test_replace_and_refund(): void
{
    $vid = make_variant(2);
    $o = create_order($vid, 1, '081234567890', null, null);
    mark_paid($o['number'], 50000, 'R');
    $id = (int) find_order($o['number'])['id'];
    $old = order_items($id)[0];
    replace_unit($id, (int) $old['id'], null);
    $items = order_items($id);
    eq(1, count($items));
    eq(true, $items[0]['id'] !== $old['id'], 'unit berganti');
    eq(2, count(order_items($id, true)), 'unit lama tetap jadi riwayat');
    throws(fn() => replace_unit($id, (int) $items[0]['id'], null), 'stok pengganti');
    replace_unit($id, (int) $items[0]['id'], 'pengganti manual');
    eq('pengganti manual', order_items($id)[0]['content']);

    throws(fn() => refund_order($id, 60000, ''), 'Nominal');
    refund_order($id, 36000, 'akun bermasalah');
    eq('refunded', find_order($o['number'])['status']);
    eq(0, stock_count($vid, 'available'), 'unit refund tidak kembali ke stok');
    eq(0, count(order_items($id)));
    throws(fn() => refund_order($id, 1000, ''), 'sudah dibayar');
}

function test_webhook_signature(): void
{
    $body = '{"number":"AK-1","amount":50000,"ref":"X"}';
    eq(null, payment_verify_webhook($body, hash_hmac('sha256', $body, '')), 'rahasia kosong selalu ditolak');
    set_setting('payment_secret', 's3cret');
    eq(['number' => 'AK-1', 'amount' => 50000, 'ref' => 'X'], payment_verify_webhook($body, hash_hmac('sha256', $body, 's3cret')));
    eq(null, payment_verify_webhook($body, hash_hmac('sha256', $body, 'salah')));
    eq(null, payment_verify_webhook($body, ''));
    $bad = '{"number":"AK-1","amount":"50000"}';
    eq(null, payment_verify_webhook($bad, hash_hmac('sha256', $bad, 's3cret')), 'nominal harus angka');
}

function test_unique_code_in_total(): void
{
    set_setting('payment_driver', 'webhook');
    set_setting('payment_fee', '700');
    $o = find_order(create_order(make_variant(1), 1, '081234567890', null, null)['number']);
    eq(true, $o['unique_code'] >= 1 && $o['unique_code'] <= 499);
    eq(50000 + 700 + (int) $o['unique_code'], (int) $o['total']);
}

function test_race_last_unit(): void
{
    $vid = make_variant(1);
    $procs = [];
    for ($i = 0; $i < 6; $i++) {
        $procs[] = popen('php ' . escapeshellarg(__DIR__ . '/race.php') . ' ' . $vid, 'r');
    }
    $out = array_map(fn($p) => [stream_get_contents($p), pclose($p)][0], $procs);
    eq(1, count(array_keys($out, 'ok')), 'tepat satu pembeli yang dapat');
    eq(5, count(array_keys($out, 'tolak')));
    eq(1, stock_count($vid, 'reserved'));
}
