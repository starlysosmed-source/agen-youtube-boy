<?php
const MAX_QTY = 20;
const PIN_MAX_FAILS = 5;
const PIN_LOCK_MINUTES = 15;

/** Seragamkan nomor WhatsApp Indonesia menjadi 62xxxxxxxxxx; null bila bukan nomor. */
function normalize_wa(string $raw): ?string
{
    $d = preg_replace('/[\s\-().]/', '', trim($raw));
    if (!preg_match('/^\+?\d{9,16}$/', $d)) {
        return null;
    }
    $d = ltrim($d, '+');
    if (str_starts_with($d, '0')) {
        $d = '62' . substr($d, 1);
    } elseif (str_starts_with($d, '8')) {
        $d = '62' . $d;
    }
    return preg_match('/^62\d{8,13}$/', $d) ? $d : null;
}

function find_variant(int $id): ?array
{
    $v = q('SELECT v.*, p.name AS product_name, p.slug AS product_slug, p.is_active AS product_active, p.image AS product_image
            FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?', [$id])->fetch();
    return $v ?: null;
}

function variant_stock(array $variant): int
{
    if ($variant['delivery_mode'] === 'manual') {
        return MAX_QTY; // kiriman manual tidak memakai stok
    }
    return (int) q("SELECT COUNT(*) FROM stock_items WHERE variant_id = ? AND status = 'available'", [$variant['id']])->fetchColumn();
}

function new_order_number(): string
{
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $r = '';
        for ($i = 0; $i < 6; $i++) {
            $r .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $n = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) setting('invoice_prefix')) ?: 'INV') . '-' . date('Ymd') . '-' . $r;
    } while (q('SELECT 1 FROM orders WHERE number = ?', [$n])->fetch());
    return $n;
}

function new_pin(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Buat pesanan dan kunci stoknya. Mengembalikan ['number' => ..., 'pin' => ...].
 * Melempar DomainException (pesan untuk pembeli) bila ditolak.
 */
function create_order(int $variantId, int $qty, string $wa, ?string $email, ?string $note): array
{
    $v = find_variant($variantId);
    if (!$v || !$v['is_active'] || !$v['product_active']) {
        throw new DomainException('Produk ini sedang tidak dijual.');
    }
    if ($qty < 1 || $qty > MAX_QTY) {
        throw new DomainException('Jumlah harus antara 1 dan ' . MAX_QTY . '.');
    }
    $wa = normalize_wa($wa);
    if ($wa === null) {
        throw new DomainException('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
    }
    $email = trim((string) $email);
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
        throw new DomainException('Alamat email tidak valid.');
    }
    $note = mb_substr(trim((string) $note), 0, 255);
    if ($v['note_label'] && $note === '') {
        throw new DomainException('Isian "' . $v['note_label'] . '" wajib diisi.');
    }

    $pin = new_pin();
    $number = tx(function () use ($v, $qty, $wa, $email, $note, $pin) {
        $ids = [];
        if ($v['delivery_mode'] === 'auto') {
            // Kunci baris supaya dua pembeli tidak mendapat unit yang sama.
            $ids = q("SELECT id FROM stock_items WHERE variant_id = ? AND status = 'available' ORDER BY id LIMIT " . $qty . ' FOR UPDATE',
                [$v['id']])->fetchAll(PDO::FETCH_COLUMN);
            if (count($ids) < $qty) {
                throw new DomainException(count($ids) === 0 ? 'Stok produk ini sedang habis.' : 'Stok tersisa ' . count($ids) . '. Kurangi jumlah pesanan.');
            }
        }
        $number = new_order_number();
        $subtotal = (int) $v['price'] * $qty;
        $pay = payment_begin(['number' => $number, 'subtotal' => $subtotal]);
        q('INSERT INTO orders (number, pin_hash, variant_id, product_id, product_name, variant_name, duration_days, warranty_days,
              delivery_mode, unit_price, qty, fee, unique_code, total, whatsapp, email, buyer_note, status, payment_ref, payment_qr, expires_at, created_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $number, password_hash($pin, PASSWORD_DEFAULT), $v['id'], $v['product_id'], $v['product_name'], $v['name'],
            $v['duration_days'], $v['warranty_days'], $v['delivery_mode'], $v['price'], $qty, $pay['fee'], $pay['unique_code'],
            $subtotal + $pay['fee'] + $pay['unique_code'], $wa, $email ?: null, $note ?: null, 'pending', $pay['ref'], $pay['qr'],
            date('Y-m-d H:i:s', time() + 60 * max(1, (int) setting('order_expiry_minutes'))), now(),
        ]);
        $orderId = (int) db()->lastInsertId();
        if ($ids) {
            q("UPDATE stock_items SET status = 'reserved', order_id = ? WHERE id IN (" . implode(',', array_map('intval', $ids)) . ')', [$orderId]);
        }
        return $number;
    });
    notify_order(find_order($number), 'created', $pin);
    return ['number' => $number, 'pin' => $pin];
}

function find_order(string $number): ?array
{
    $o = q('SELECT * FROM orders WHERE number = ?', [strtoupper(trim($number))])->fetch();
    return $o ?: null;
}

/** Batalkan pesanan yang lewat batas bayar dan kembalikan unitnya. Dipanggil di tiap permintaan. */
function expire_orders(): int
{
    if (!q("SELECT 1 FROM orders WHERE status = 'pending' AND expires_at < ? LIMIT 1", [now()])->fetch()) {
        return 0;
    }
    return tx(function () {
        $ids = q("SELECT id FROM orders WHERE status = 'pending' AND expires_at < ? FOR UPDATE", [now()])->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) {
            return 0;
        }
        $in = implode(',', array_map('intval', $ids));
        q("UPDATE stock_items SET status = 'available', order_id = NULL WHERE status = 'reserved' AND order_id IN ($in)");
        q("UPDATE orders SET status = 'expired' WHERE id IN ($in)");
        return count($ids);
    });
}

/**
 * Catat pembayaran. Aman dipanggil berulang.
 * Hasil: delivered | paid (menunggu kiriman manual) | already | review | mismatch | notfound
 */
function mark_paid(string $number, int $amount, string $ref): string
{
    $result = tx(function () use ($number, $amount, $ref) {
        $o = q('SELECT * FROM orders WHERE number = ? FOR UPDATE', [$number])->fetch();
        if (!$o) {
            return 'notfound';
        }
        if ($o['status'] !== 'pending' && $o['status'] !== 'expired') {
            return 'already';
        }
        if ($amount !== (int) $o['total']) {
            return 'mismatch';
        }
        if ($o['status'] === 'expired') {
            // Unitnya sudah dilepas; jangan kirim otomatis, biar admin yang memutuskan.
            q("UPDATE orders SET status = 'review', paid_at = ?, payment_ref = ? WHERE id = ?", [now(), $ref, $o['id']]);
            return 'review';
        }
        q('UPDATE products SET sold_count = sold_count + ? WHERE id = ?', [$o['qty'], $o['product_id']]);
        if ($o['delivery_mode'] === 'manual') {
            q("UPDATE orders SET status = 'paid', paid_at = ?, payment_ref = ? WHERE id = ?", [now(), $ref, $o['id']]);
            return 'paid';
        }
        q("UPDATE stock_items SET status = 'sold' WHERE order_id = ? AND status = 'reserved'", [$o['id']]);
        q("UPDATE orders SET status = 'delivered', paid_at = ?, delivered_at = ?, payment_ref = ? WHERE id = ?", [now(), now(), $ref, $o['id']]);
        return 'delivered';
    });
    if (in_array($result, ['delivered', 'paid', 'review'], true)) {
        notify_order(find_order($number), $result === 'delivered' ? 'delivered' : 'paid');
    }
    return $result;
}

/** Unit milik pesanan. $all = true menyertakan unit yang sudah diganti (untuk admin). */
function order_items(int $orderId, bool $all = false): array
{
    return q('SELECT * FROM stock_items WHERE order_id = ? AND status IN (' . ($all ? "'sold','replaced','retired'" : "'sold'") . ') ORDER BY id',
        [$orderId])->fetchAll();
}

function pin_locked(array $order): bool
{
    return $order['pin_locked_until'] !== null && $order['pin_locked_until'] > now();
}

function verify_pin(array $order, string $pin): bool
{
    if (pin_locked($order)) {
        return false;
    }
    if (password_verify($pin, $order['pin_hash'])) {
        q('UPDATE orders SET pin_fails = 0 WHERE id = ?', [$order['id']]);
        return true;
    }
    if ($order['pin_fails'] + 1 >= PIN_MAX_FAILS) {
        q('UPDATE orders SET pin_fails = 0, pin_locked_until = ? WHERE id = ?', [date('Y-m-d H:i:s', time() + 60 * PIN_LOCK_MINUTES), $order['id']]);
    } else {
        q('UPDATE orders SET pin_fails = pin_fails + 1 WHERE id = ?', [$order['id']]);
    }
    return false;
}

function reset_pin(int $orderId): string
{
    $pin = new_pin();
    q('UPDATE orders SET pin_hash = ?, pin_fails = 0, pin_locked_until = NULL WHERE id = ?', [password_hash($pin, PASSWORD_DEFAULT), $orderId]);
    return $pin;
}

/** Perkiraan refund dalam Rupiah, dibulatkan ke bawah ke Rp100. Biaya dalam persen. */
function refund_estimate(int $price, int $qty, int $warrantyDays, int $usedDays, int $feeUnder, int $feeOver): int
{
    $usedDays = max(0, $usedDays);
    if ($warrantyDays <= 0 || $usedDays >= $warrantyDays || $price <= 0 || $qty <= 0) {
        return 0;
    }
    $fee = min(100, max(0, $usedDays < 7 ? $feeUnder : $feeOver));
    $value = intdiv($price * $qty * ($warrantyDays - $usedDays) * (100 - $fee), $warrantyDays * 100);
    return intdiv($value, 100) * 100;
}

function order_refund_estimate(array $order, ?string $errorDate = null): array
{
    $start = strtotime(date('Y-m-d', strtotime($order['delivered_at'] ?? $order['paid_at'] ?? $order['created_at'])));
    $end = strtotime($errorDate ?: date('Y-m-d'));
    $used = max(0, (int) floor(($end - $start) / 86400));
    return [
        'used' => $used,
        'remaining' => max(0, $order['warranty_days'] - $used),
        'fee' => $used < 7 ? (int) setting('refund_fee_under') : (int) setting('refund_fee_over'),
        'amount' => refund_estimate((int) $order['unit_price'], (int) $order['qty'], (int) $order['warranty_days'], $used,
            (int) setting('refund_fee_under'), (int) setting('refund_fee_over')),
    ];
}

/**
 * Kirim pesanan yang sudah dibayar tetapi belum terkirim (kiriman manual, atau status review).
 * $manual berisi teks kiriman; kosong berarti ambil dari stok.
 */
function deliver_order(int $orderId, ?string $manual): void
{
    tx(function () use ($orderId, $manual) {
        $o = q('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
        if (!$o || !in_array($o['status'], ['paid', 'review'], true)) {
            throw new DomainException('Pesanan ini tidak sedang menunggu kiriman.');
        }
        $manual = trim((string) $manual);
        if ($manual !== '') {
            q("INSERT INTO stock_items (variant_id, content, status, order_id, created_at) VALUES (?, ?, 'sold', ?, ?)",
                [$o['variant_id'], $manual, $o['id'], now()]);
        } else {
            $ids = q("SELECT id FROM stock_items WHERE variant_id = ? AND status = 'available' ORDER BY id LIMIT " . (int) $o['qty'] . ' FOR UPDATE',
                [$o['variant_id']])->fetchAll(PDO::FETCH_COLUMN);
            if (count($ids) < $o['qty']) {
                throw new DomainException('Stok tidak cukup. Tambah stok atau isi data kiriman secara manual.');
            }
            q("UPDATE stock_items SET status = 'sold', order_id = ? WHERE id IN (" . implode(',', array_map('intval', $ids)) . ')', [$o['id']]);
        }
        if ($o['status'] === 'review') {
            q('UPDATE products SET sold_count = sold_count + ? WHERE id = ?', [$o['qty'], $o['product_id']]);
        }
        q("UPDATE orders SET status = 'delivered', delivered_at = ? WHERE id = ?", [now(), $o['id']]);
    });
    notify_order(q('SELECT * FROM orders WHERE id = ?', [$orderId])->fetch(), 'delivered');
}

/** Ganti satu unit (klaim garansi). Unit lama tetap tercatat sebagai riwayat. */
function replace_unit(int $orderId, int $itemId, ?string $manual): void
{
    tx(function () use ($orderId, $itemId, $manual) {
        $item = q("SELECT * FROM stock_items WHERE id = ? AND order_id = ? AND status = 'sold' FOR UPDATE", [$itemId, $orderId])->fetch();
        if (!$item) {
            throw new DomainException('Unit tidak ditemukan pada pesanan ini.');
        }
        $manual = trim((string) $manual);
        if ($manual !== '') {
            q("INSERT INTO stock_items (variant_id, content, status, order_id, created_at) VALUES (?, ?, 'sold', ?, ?)",
                [$item['variant_id'], $manual, $orderId, now()]);
        } else {
            $new = q("SELECT id FROM stock_items WHERE variant_id = ? AND status = 'available' ORDER BY id LIMIT 1 FOR UPDATE", [$item['variant_id']])->fetchColumn();
            if (!$new) {
                throw new DomainException('Tidak ada stok pengganti. Isi data pengganti secara manual.');
            }
            q("UPDATE stock_items SET status = 'sold', order_id = ? WHERE id = ?", [$orderId, $new]);
        }
        q("UPDATE stock_items SET status = 'replaced' WHERE id = ?", [$itemId]);
    });
}

/** Tandai refund. Uangnya dikembalikan pemilik di luar sistem; unit tidak kembali ke stok. */
function refund_order(int $orderId, int $amount, string $note): void
{
    tx(function () use ($orderId, $amount, $note) {
        $o = q('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
        if (!$o || !in_array($o['status'], ['paid', 'delivered', 'review'], true)) {
            throw new DomainException('Hanya pesanan yang sudah dibayar yang bisa di-refund.');
        }
        if ($amount < 0 || $amount > $o['total']) {
            throw new DomainException('Nominal refund harus antara 0 dan total pesanan.');
        }
        q("UPDATE stock_items SET status = 'retired' WHERE order_id = ? AND status IN ('sold','reserved')", [$orderId]);
        q("UPDATE orders SET status = 'refunded', refund_amount = ?, admin_note = ? WHERE id = ?", [$amount, mb_substr($note, 0, 255), $orderId]);
    });
}

/** Batalkan pesanan yang belum dibayar dan lepaskan unitnya. */
function cancel_order(int $orderId): void
{
    tx(function () use ($orderId) {
        $o = q('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
        if (!$o || $o['status'] !== 'pending') {
            throw new DomainException('Hanya pesanan yang belum dibayar yang bisa dibatalkan.');
        }
        q("UPDATE stock_items SET status = 'available', order_id = NULL WHERE order_id = ? AND status = 'reserved'", [$orderId]);
        q("UPDATE orders SET status = 'expired' WHERE id = ?", [$orderId]);
    });
}

function mask_name(string $wa): string
{
    return substr($wa, 0, 4) . '****' . substr($wa, -3);
}

const STATUS_LABEL = [
    'pending' => 'Menunggu pembayaran',
    'paid' => 'Lunas, sedang diproses',
    'delivered' => 'Selesai',
    'expired' => 'Kedaluwarsa',
    'refunded' => 'Di-refund',
    'review' => 'Sedang ditinjau admin',
];
