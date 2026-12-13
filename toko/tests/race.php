<?php
// Dipanggil oleh test_race: mencoba membeli 1 unit dari varian $argv[1].
putenv('TOKO_CONFIG=' . __DIR__ . '/config.php');
require __DIR__ . '/../src/app.php';
try {
    create_order((int) $argv[1], 1, '081234567890', null, null);
    echo 'ok';
} catch (DomainException $e) {
    echo 'tolak';
}
