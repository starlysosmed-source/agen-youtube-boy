<?php if (!$reviews): ?><p class="empty">Belum ada ulasan.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>Nilai</th><th>Komentar</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($reviews as $r): ?>
<tr><td><?= e($r['product_name']) ?><br><span class="muted small"><?= e($r['name_masked']) ?></span></td><td><?= (int) $r['rating'] ?>/5</td><td><?= e($r['comment']) ?></td><td><?= $r['is_approved'] ? 'Tampil' : 'Menunggu' ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn small ghost" name="action" value="toggle"><?= $r['is_approved'] ? 'Sembunyikan' : 'Tampilkan' ?></button> <button class="btn small danger" name="action" value="delete">Hapus</button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
