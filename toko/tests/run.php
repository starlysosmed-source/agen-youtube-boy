<?php
// Jalankan: php tests/run.php   (butuh database toko_test, lihat tests/config.php)
putenv('TOKO_CONFIG=' . __DIR__ . '/config.php');
require __DIR__ . '/../src/app.php';

function reset_db(): void
{
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        db()->exec("DROP TABLE `$t`");
    }
    db()->exec('SET FOREIGN_KEY_CHECKS = 1');
    foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/../schema.sql')))) as $sql) {
        db()->exec($sql);
    }
    setting("\0reset");
}

function eq($expected, $actual, string $what = ''): void
{
    if ($expected !== $actual) {
        throw new Exception($what . ' diharapkan ' . var_export($expected, true) . ', dapat ' . var_export($actual, true));
    }
}

function throws(callable $fn, string $contains = ''): void
{
    try {
        $fn();
    } catch (DomainException $e) {
        if ($contains !== '' && !str_contains($e->getMessage(), $contains)) {
            throw new Exception("pesan galat '{$e->getMessage()}' tidak memuat '$contains'");
        }
        return;
    }
    throw new Exception('seharusnya ditolak');
}

/** Buat produk + varian + $stock unit; kembalikan id varian. */
function make_variant(int $stock = 3, string $mode = 'auto', int $price = 50000, ?string $noteLabel = null): int
{
    q("INSERT IGNORE INTO categories (id, name, slug, sort) VALUES (1, 'Uji', 'uji', 0)");
    q("INSERT INTO products (category_id, name, slug, description, is_active, created_at) VALUES (1, 'Produk Uji', ?, '', 1, ?)", [uniqid('p'), now()]);
    $pid = (int) db()->lastInsertId();
    q("INSERT INTO variants (product_id, name, type_label, duration_days, warranty_days, price, delivery_mode, note_label, is_active)
       VALUES (?, '1 Bulan', 'Private', 30, 30, ?, ?, ?, 1)", [$pid, $price, $mode, $noteLabel]);
    $vid = (int) db()->lastInsertId();
    for ($i = 1; $i <= $stock; $i++) {
        q("INSERT INTO stock_items (variant_id, content, status, created_at) VALUES (?, ?, 'available', ?)", [$vid, "akun$i@uji|rahasia$i", now()]);
    }
    return $vid;
}

function stock_count(int $vid, string $status): int
{
    return (int) q('SELECT COUNT(*) FROM stock_items WHERE variant_id = ? AND status = ?', [$vid, $status])->fetchColumn();
}

foreach (glob(__DIR__ . '/test_*.php') as $f) {
    require $f;
}
$fail = 0;
$only = $argv[1] ?? '';
foreach (get_defined_functions()['user'] as $fn) {
    if (!str_starts_with($fn, 'test_') || ($only !== '' && !str_contains($fn, $only))) {
        continue;
    }
    try {
        reset_db();
        $fn();
        echo "ok    $fn\n";
    } catch (Throwable $e) {
        $fail++;
        echo "GAGAL $fn: {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
    }
}
echo $fail ? "\n$fail uji gagal\n" : "\nSemua uji lulus\n";
exit($fail ? 1 : 0);
