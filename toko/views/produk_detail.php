<section class="wrap section">
  <p class="crumbs"><a href="<?= e(url('/produk')) ?>">Produk</a><?php if ($p['category_name']): ?> / <a href="<?= e(url('/produk?kategori=' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a><?php endif; ?></p>
  <div class="detail">
    <div>
      <div class="detail-head">
        <span class="thumb big"><?php if ($p['image']): ?><img src="<?= e(url('/uploads/' . $p['image'])) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></b><?php endif; ?></span>
        <div><h1><?= e($p['name']) ?></h1><?php if ($p['sold_count'] > 0): ?><p class="muted"><?= (int) $p['sold_count'] ?> terjual</p><?php endif; ?></div>
      </div>
      <div class="prose"><?= prose($p['description']) ?></div>
    </div>
    <div>
      <h2>Pilih paket</h2>
      <?php if (!$variants): ?><p class="empty">Belum ada paket untuk produk ini.</p><?php endif; ?>
      <ul class="variants">
      <?php foreach ($variants as $v): $ready = $v['stock'] > 0; ?>
        <li class="card variant<?= $ready ? '' : ' off' ?>">
          <div>
            <strong><?= e($v['name']) ?></strong>
            <p class="meta">
              <?php if ($v['type_label'] !== ''): ?><span class="tag"><?= e($v['type_label']) ?></span><?php endif; ?>
              <span><?= (int) $v['duration_days'] ?> hari</span>
              <span><?= $v['warranty_days'] > 0 ? 'Garansi ' . (int) $v['warranty_days'] . ' hari' : 'Tanpa garansi' ?></span>
              <span class="<?= $ready ? 'dot-ok' : 'dot-off' ?>"><?= !$ready ? 'Stok habis' : ($v['delivery_mode'] === 'manual' ? 'Diproses admin' : 'Stok ' . (int) $v['stock']) ?></span>
            </p>
          </div>
          <div class="variant-buy">
            <?php if ($v['compare_price'] > $v['price']): ?><s><?= e(rupiah((int) $v['compare_price'])) ?></s><?php endif; ?>
            <b class="price"><?= e(rupiah((int) $v['price'])) ?></b>
            <?php if ($ready): ?><a class="btn small" href="<?= e(url('/beli/' . $v['id'])) ?>">Beli</a><?php else: ?><span class="btn small disabled" aria-disabled="true">Habis</span><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php if ($reviews): ?>
<section class="wrap section"><h2>Ulasan pembeli</h2><?php require __DIR__ . '/_ulasan.php'; ?></section>
<?php endif; ?>
