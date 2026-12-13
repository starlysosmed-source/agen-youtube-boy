<?php
// Lewat terminal: php install.php email@kamu.com "kata sandi" [--contoh]
// Tanpa terminal: isi setup_key di config.php lalu buka /admin/masuk.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/app.php';
require __DIR__ . '/src/seed.php';
if ($argc < 3) {
    exit("Pemakaian: php install.php email kata_sandi [--contoh]\n");
}
try {
    create_admin($argv[1], $argv[2]);
    echo "Admin {$argv[1]} dibuat.\n";
} catch (Exception $e) {
    echo 'Admin tidak dibuat: ' . $e->getMessage() . "\n";
}
if (in_array('--contoh', $argv, true)) {
    seed_demo();
    echo "Data contoh diisi.\n";
}
