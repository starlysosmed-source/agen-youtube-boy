<section class="wrap section narrow">
  <h1>Produk Terlaris</h1>
  <?php if (!$products): ?><p class="empty">Belum ada penjualan.</p><?php endif; ?>
  <ol class="rank">
  <?php foreach ($products as $i => $p): ?>
    <li class="card"><span class="rank-no"><?= $i + 1 ?></span><a href="<?= e(url('/produk/' . $p['slug'])) ?>"><?= e($p['name']) ?></a><span class="muted"><?= (int) $p['sold_count'] ?> terjual</span></li>
  <?php endforeach; ?>
  </ol>
</section>
