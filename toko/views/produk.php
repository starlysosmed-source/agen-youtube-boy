<section class="wrap section">
  <h1>Semua Produk</h1>
  <form class="filters" method="get" action="<?= e(url('/produk')) ?>">
    <label><span class="sr">Cari produk</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari produk..."></label>
    <label><span class="sr">Kategori</span><select name="kategori"><option value="">Semua kategori</option>
      <?php foreach ($categories as $c): ?><option value="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label><span class="sr">Urutkan</span><select name="urut">
      <?php foreach (['terlaris' => 'Terlaris', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal', 'terbaru' => 'Terbaru'] as $k => $l): ?><option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <button class="btn">Terapkan</button>
  </form>
  <?php if ($products): ?>
  <p class="muted"><?= count($products) ?> produk</p>
  <div class="grid products"><?php foreach ($products as $p) { require __DIR__ . '/_kartu.php'; } ?></div>
  <?php else: ?><p class="empty">Tidak ada produk yang cocok. <a href="<?= e(url('/produk')) ?>">Tampilkan semua</a>.</p><?php endif; ?>
</section>
