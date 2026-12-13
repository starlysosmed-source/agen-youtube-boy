<?php
/**
 * Kabari pembeli. $event: created | paid | delivered.
 * Pesan hanya berisi nomor invoice, PIN (saat dibuat), dan tautan; isi akun tidak pernah dikirim.
 * Tidak pernah melempar: kegagalan kirim tidak boleh membatalkan pesanan.
 */
function notify_order(array $order, string $event, ?string $pin = null): void
{
    $store = setting('store_name');
    $link = url('/invoice/' . $order['number']);
    $text = match ($event) {
        'created' => "$store: pesanan {$order['number']} dibuat. Total " . rupiah((int) $order['total'])
            . ". PIN invoice: $pin (simpan, jangan dibagikan). Bayar dan pantau di $link",
        'delivered' => "$store: pesanan {$order['number']} sudah terkirim. Buka $link lalu masukkan PIN invoice untuk melihat datanya.",
        default => "$store: pembayaran pesanan {$order['number']} sudah kami terima dan sedang diproses. Pantau di $link",
    };
    try {
        if (setting('notify_driver') !== 'live') {
            file_put_contents(__DIR__ . '/../storage/notify.log',
                '[' . now() . "] {$order['whatsapp']} " . ($order['email'] ?? '-') . " | $text\n", FILE_APPEND | LOCK_EX);
            return;
        }
        if ($order['email']) {
            @mail($order['email'], "$store: pesanan {$order['number']}", $text, 'Content-Type: text/plain; charset=UTF-8');
        }
        $gw = (string) setting('wa_gateway_url');
        if ($gw !== '') {
            // Kerangka umum: sesuaikan nama kolom dengan gateway WhatsApp yang dipakai.
            $ctx = stream_context_create(['http' => [
                'method' => 'POST',
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . setting('wa_gateway_token') . "\r\n",
                'content' => json_encode(['to' => $order['whatsapp'], 'message' => $text]),
            ]]);
            @file_get_contents($gw, false, $ctx);
        }
    } catch (Throwable $e) {
        error_log('notify_order: ' . $e->getMessage());
    }
}
