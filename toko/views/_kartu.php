<?php /* Kartu produk. Butuh $p dari product_list(). */
$ready = $p['stock'] > 0 || $p['manual_variants'] > 0; ?>
<a class="card product" href="<?= e(url('/produk/' . $p['slug'])) ?>">
  <span class="thumb"><?php if ($p['image']): ?><img src="<?= e(url('/uploads/' . $p['image'])) ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></b><?php endif; ?></span>
  <span class="product-body">
    <?php if ($p['category_name']): ?><small class="tag"><?= e($p['category_name']) ?></small><?php endif; ?>
    <strong><?= e($p['name']) ?></strong>
    <span class="price">mulai <?= e(rupiah((int) $p['min_price'])) ?></span>
    <span class="meta"><span class="<?= $ready ? 'dot-ok' : 'dot-off' ?>"><?= $ready ? 'Tersedia' : 'Stok habis' ?></span><?php if ($p['sold_count'] > 0): ?><span><?= (int) $p['sold_count'] ?> terjual</span><?php endif; ?></span>
  </span>
</a>
