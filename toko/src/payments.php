<?php
/**
 * Mulai pembayaran untuk pesanan baru.
 * Masukan: ['number' => ..., 'subtotal' => ...]. Hasil: ['fee', 'unique_code', 'ref', 'qr'].
 * - simulasi: tanpa kode unik, dibayar lewat tombol uji di halaman invoice.
 * - webhook: QRIS statis toko + kode unik supaya nominal tiap pesanan berbeda;
 *   pelunasan masuk lewat POST /webhook/bayar atau ditandai admin.
 */
function payment_begin(array $order): array
{
    $fee = max(0, (int) setting('payment_fee'));
    if (setting('payment_driver') === 'webhook') {
        return ['fee' => $fee, 'unique_code' => random_int(1, 499), 'ref' => null, 'qr' => setting('payment_qr_static') ?: null];
    }
    return ['fee' => $fee, 'unique_code' => 0, 'ref' => null, 'qr' => null];
}

/**
 * Periksa notifikasi pembayaran dari gateway.
 * Badan: JSON {"number": "...", "amount": 12345, "ref": "..."}.
 * Tanda tangan: HMAC-SHA256 heksadesimal atas badan mentah dengan payment_secret.
 * Mengembalikan data yang sudah dibersihkan, atau null bila tidak sah.
 */
function payment_verify_webhook(string $rawBody, string $signature): ?array
{
    $secret = (string) setting('payment_secret');
    if ($secret === '' || $signature === '' || !hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower(trim($signature)))) {
        return null;
    }
    $d = json_decode($rawBody, true);
    if (!is_array($d) || !is_string($d['number'] ?? null) || !is_int($d['amount'] ?? null)) {
        return null;
    }
    return ['number' => $d['number'], 'amount' => $d['amount'], 'ref' => mb_substr((string) ($d['ref'] ?? ''), 0, 120)];
}
