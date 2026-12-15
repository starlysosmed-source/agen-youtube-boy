<?php
// Uji lewat HTTP sungguhan: server PHP bawaan + curl.

/** [kode status, badan, header Location]. $jar = berkas cookie, jadi tiap $jar adalah satu "peramban". */
function http(string $method, string $path, array $post = [], string $jar = 'a', array $headers = [], ?string $raw = null): array
{
    $ch = curl_init('http://127.0.0.1:8765' . $path);
    $file = sys_get_temp_dir() . "/toko-test-$jar.cookie";
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $file, CURLOPT_COOKIEFILE => $file,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw ?? http_build_query($post));
    }
    $res = curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    preg_match('/^Location: (\S+)/mi', substr($res, 0, $size), $m);
    return [$code, substr($res, $size), isset($m[1]) ? str_replace('http://127.0.0.1:8765', '', $m[1]) : null];
}

function csrf_of(string $html): string
{
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m);
    return $m[1] ?? '';
}

function test_http_buyer_and_admin_flow(): void
{
    array_map('unlink', glob(sys_get_temp_dir() . '/toko-test-*.cookie'));
    $vid = make_variant(2);
    set_setting('meta_pixel_id', '123456789');
    $server = proc_open(['php', '-S', '127.0.0.1:8765', '-t', __DIR__ . '/../public', __DIR__ . '/../public/index.php'],
        [1 => ['file', '/dev/null', 'w'], 2 => ['file', __DIR__ . '/../storage/test-server.log', 'w']], $pipes);
    try {
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8765); $i++) {
            usleep(100000);
        }
        eq(200, http('GET', '/')[0], 'beranda');
        eq(404, http('GET', '/tidak-ada')[0]);
        eq(405, http('POST', '/produk')[0]);

        // Checkout
        [$code, $html] = http('GET', "/beli/$vid");
        eq(200, $code);
        eq(true, str_contains($html, "fbq('init', \"123456789\")") && str_contains($html, '"InitiateCheckout"'), 'pixel di checkout');
        $form = ['qty' => 1, 'whatsapp' => '081234567890', 'email' => ''];
        eq(400, http('POST', "/beli/$vid", $form + ['_csrf' => 'salah'])[0], 'tanpa token CSRF ditolak');
        [$code, , $loc] = http('POST', "/beli/$vid", $form + ['_csrf' => csrf_of($html)]);
        eq(302, $code);
        eq(1, preg_match('#^/invoice/(PK-\d{8}-[A-Z2-9]{6})$#', (string) $loc, $m), 'dialihkan ke invoice');
        $number = $m[1];
        [, $inv] = http('GET', $loc);
        eq(true, str_contains($inv, 'Menunggu pembayaran'));
        preg_match('/class="big mono">(\d{6})</', $inv, $pm);
        $pin = $pm[1] ?? '';
        eq(6, strlen($pin), 'PIN tampil ke pemesan');
        eq(false, str_contains($inv, 'rahasia1'), 'isi akun belum tampil sebelum bayar');

        // Peramban lain: tanpa PIN tidak bisa melihat apa pun
        [, $other] = http('GET', $loc, [], 'b');
        eq(true, str_contains($other, 'Buka Invoice'));
        eq(false, str_contains($other, '081234567890') || str_contains($other, 'Menunggu pembayaran'));
        eq('{"status":null}', http('GET', "$loc/status", [], 'b')[1]);
        eq(404, http('POST', "$loc/simulasi", ['_csrf' => csrf_of($other)], 'b')[0], 'orang lain tidak bisa menyimulasikan bayar');

        // Bayar (mode simulasi) lalu data muncul
        eq(302, http('POST', "$loc/simulasi", ['_csrf' => csrf_of($inv)])[0]);
        [, $done] = http('GET', $loc);
        eq(1, preg_match('/"Purchase", \{.*"value":50000,"currency":"IDR"\}, \{"eventID":"' . $number . '"\}/', $done), 'Pembelian terkirim dengan nilai pesanan');
        eq(false, str_contains(http('GET', $loc)[1], '"Purchase"'), 'Pembelian tidak dikirim dua kali');
        eq(false, str_contains($inv, '"Purchase"'), 'belum bayar, belum ada Pembelian');
        eq(true, str_contains($done, 'akun1@uji|rahasia1'), 'isi akun tampil setelah bayar');

        // Peramban lain membuka dengan PIN
        $wrong = $pin === '000000' ? '111111' : '000000';
        eq(true, str_contains(http('POST', $loc, ['pin' => $wrong, '_csrf' => csrf_of($other)], 'b')[1], 'Nomor invoice atau PIN salah'));
        [, $again] = http('GET', $loc, [], 'b');
        eq(302, http('POST', $loc, ['pin' => $pin, '_csrf' => csrf_of($again)], 'b')[0]);
        $viaPin = http('GET', $loc, [], 'b')[1];
        eq(true, str_contains($viaPin, 'akun1@uji|rahasia1'));
        eq(false, str_contains($viaPin, '"Purchase"'), 'membuka lewat PIN di perangkat lain tidak dihitung pembelian baru');

        // Webhook
        set_setting('payment_secret', 'kunci');
        $o2 = create_order($vid, 1, '081234567890', null, null);
        $body = json_encode(['number' => $o2['number'], 'amount' => 50000, 'ref' => 'GW-1']);
        eq(401, http('POST', '/webhook/bayar', [], 'c', ['X-Signature: salah'], $body)[0]);
        eq('pending', find_order($o2['number'])['status']);
        $less = json_encode(['number' => $o2['number'], 'amount' => 1, 'ref' => 'GW-1']);
        eq(422, http('POST', '/webhook/bayar', [], 'c', ['X-Signature: ' . hash_hmac('sha256', $less, 'kunci')], $less)[0], 'nominal kurang ditolak');
        eq(200, http('POST', '/webhook/bayar', [], 'c', ['X-Signature: ' . hash_hmac('sha256', $body, 'kunci')], $body)[0]);
        eq('delivered', find_order($o2['number'])['status']);

        // Admin
        require_once __DIR__ . '/../src/seed.php';
        eq('/admin/masuk', http('GET', '/admin/pesanan', [], 'd')[2], 'admin wajib masuk');
        [, $setup] = http('GET', '/admin/masuk', [], 'd');
        eq(true, str_contains($setup, 'Belum ada admin'), 'tanpa setup_key tidak bisa membuat admin dari web');
        create_admin('admin@toko.test', 'sandi-uji-12345');
        [, $login] = http('GET', '/admin/masuk', [], 'd');
        eq(true, str_contains(http('POST', '/admin/masuk', ['email' => 'admin@toko.test', 'password' => 'salah', '_csrf' => csrf_of($login)], 'd')[1], 'salah'));
        eq('/admin', http('POST', '/admin/masuk', ['email' => 'admin@toko.test', 'password' => 'sandi-uji-12345', '_csrf' => csrf_of($login)], 'd')[2]);
        foreach (['', '/pesanan', '/produk', '/produk/baru', '/produk/1', '/kategori', '/faq', '/artikel', '/ulasan', '/pengaturan', '/pesanan/1'] as $p) {
            eq(200, http('GET', '/admin' . $p, [], 'd')[0], "admin$p");
        }
        [, $detail] = http('GET', '/admin/pesanan/1', [], 'd');
        eq(302, http('POST', '/admin/pesanan/1', ['action' => 'refund', 'amount' => 36000, 'note' => 'uji', '_csrf' => csrf_of($detail)], 'd')[0]);
        eq('refunded', find_order($number)['status']);
        eq('', trim((string) file_get_contents(__DIR__ . '/../storage/test-server.log') === '' ? '' :
            implode("\n", preg_grep('/Warning|Notice|Fatal|Deprecated|Uncaught/', file(__DIR__ . '/../storage/test-server.log')))), 'tidak ada galat PHP');
    } finally {
        proc_terminate($server);
        proc_close($server);
    }
}
