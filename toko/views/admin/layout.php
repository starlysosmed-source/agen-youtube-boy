<?php
$store = setting('store_name');
$flash = flash();
$here = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$menu = ['admin' => 'Dasbor', 'admin/pesanan' => 'Pesanan', 'admin/produk' => 'Produk', 'admin/kategori' => 'Kategori', 'admin/ulasan' => 'Ulasan',
    'admin/artikel' => 'Artikel', 'admin/faq' => 'FAQ', 'admin/pengaturan' => 'Pengaturan'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e(($title ?? 'Admin') . ' | Admin ' . $store) ?></title>
<link rel="icon" href="<?= e(url('/assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>?v=2">
</head>
<body>
<?php if (!empty($bare)): ?>
<main class="login"><?php if ($flash): ?><p class="alert <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash['msg']) ?></p><?php endif; ?><?= $content ?></main>
<?php else: ?>
<div class="admin">
  <aside class="side">
    <p class="brand"><img src="<?= e(url('/assets/logo.svg')) ?>" alt="" width="30" height="30"><span><?= e($store) ?></span></p>
    <nav aria-label="Admin">
      <?php foreach ($menu as $href => $label): $on = $href === 'admin' ? str_ends_with($here, 'admin') : str_contains($here, $href); ?>
      <a href="<?= e(url('/' . $href)) ?>"<?= $on ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Lihat toko</a>
      <form method="post" action="<?= e(url('/admin/keluar')) ?>" class="inline"><?= csrf_field() ?><button class="btn small ghost">Keluar</button></form>
    </nav>
  </aside>
  <main class="main">
    <h1><?= e($title ?? '') ?></h1>
    <?php if ($flash): ?><p class="alert <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash['msg']) ?></p><?php endif; ?>
    <?= $content ?>
  </main>
</div>
<?php endif; ?>
</body>
</html>
