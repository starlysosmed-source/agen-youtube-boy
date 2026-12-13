<p class="toolbar"><a class="btn" href="<?= e(url('/admin/produk/baru')) ?>">+ Produk baru</a></p>
<?php if (!$products): ?><p class="empty">Belum ada produk.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Paket</th><th>Stok</th><th>Terjual</th><th>Status</th></tr></thead><tbody>
<?php foreach ($products as $p): ?>
<tr><td><a href="<?= e(url('/admin/produk/' . $p['id'])) ?>"><b><?= e($p['name']) ?></b></a></td><td><?= e($p['category_name'] ?: '-') ?></td><td><?= (int) $p['variants'] ?></td><td><?= (int) $p['stock'] ?></td><td><?= (int) $p['sold_count'] ?></td><td><?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
