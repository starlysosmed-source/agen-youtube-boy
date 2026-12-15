<?php
$store = setting('store_name');
$accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) setting('accent')) ? setting('accent') : '#8ecdf7';
$logo = setting('logo') ? url('/uploads/' . setting('logo')) : url('/assets/logo.svg');
$pageTitle = isset($title) && $title ? $title . ' | ' . $store : $store . ' - ' . setting('tagline');
$flash = flash();
$nav = ['/produk' => 'Produk', '/cara-order' => 'Cara Order', '/cek-invoice' => 'Cek Invoice', '/cek-refund' => 'Cek Refund', '/artikel' => 'Artikel', '/faq' => 'FAQ'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e(($description ?? '') ?: setting('meta_description')) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif; ?>
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:site_name" content="<?= e($store) ?>">
<meta name="theme-color" content="<?= e($accent) ?>">
<link rel="icon" href="<?= e(url('/assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>?v=2">
<style>:root{--accent:<?= e($accent) ?>}</style>
<?php $pixelId = (string) setting('meta_pixel_id'); if ($pixelId !== '' && ctype_digit($pixelId)): ?>
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', <?= json_encode($pixelId) ?>);
fbq('track', 'PageView');
<?php if (!empty($pixel)): ?>fbq('track', <?= json_encode($pixel[0]) ?>, <?= json_encode($pixel[1], JSON_HEX_TAG | JSON_HEX_AMP) ?><?= isset($pixel[2]) ? ', ' . json_encode(['eventID' => $pixel[2]]) : '' ?>);
<?php endif; ?>
</script>
<?php endif; ?>
</head>
<body>
<a class="skip" href="#isi">Langsung ke isi</a>
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e($logo) ?>" alt="" width="36" height="36"><span><?= e($store) ?></span></a>
    <input type="checkbox" id="menu" class="menu-toggle" aria-label="Buka menu">
    <label for="menu" class="menu-btn" aria-hidden="true"><span></span><span></span><span></span></label>
    <nav class="nav" aria-label="Utama">
      <?php foreach ($nav as $href => $label): ?><a href="<?= e(url($href)) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
  </div>
</header>
<main id="isi">
<?php if ($flash): ?><div class="wrap"><p class="alert <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash['msg']) ?></p></div><?php endif; ?>
<?= $content ?>
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <p class="brand"><img src="<?= e($logo) ?>" alt="" width="32" height="32"><span><?= e($store) ?></span></p>
      <p class="muted"><?= e(setting('tagline')) ?></p>
    </div>
    <nav aria-label="Belanja"><h2>Belanja</h2>
      <a href="<?= e(url('/produk')) ?>">Semua Produk</a><a href="<?= e(url('/leaderboard')) ?>">Produk Terlaris</a><a href="<?= e(url('/cara-order')) ?>">Cara Order</a><a href="<?= e(url('/artikel')) ?>">Artikel</a>
    </nav>
    <nav aria-label="Bantuan"><h2>Bantuan</h2>
      <a href="<?= e(url('/cek-invoice')) ?>">Cek Invoice</a><a href="<?= e(url('/cek-refund')) ?>">Cek Estimasi Refund</a><a href="<?= e(url('/faq')) ?>">FAQ</a><a href="<?= e(url('/kontak')) ?>">Kontak</a>
    </nav>
    <nav aria-label="Ketentuan"><h2>Ketentuan</h2>
      <a href="<?= e(url('/syarat')) ?>">Syarat &amp; Ketentuan</a><a href="<?= e(url('/privasi')) ?>">Kebijakan Privasi</a>
    </nav>
  </div>
  <div class="wrap foot-note">
    <p>&copy; <?= date('Y') ?> <?= e($store) ?>. Nama dan merek produk adalah milik pemiliknya masing-masing; <?= e($store) ?> adalah penjual independen.</p>
  </div>
</footer>
</body>
</html>
