<div class="grid stats">
  <div class="card"><p class="muted">Omzet hari ini</p><p class="big"><?= e(rupiah((int) $today['s'])) ?></p><p class="muted small"><?= (int) $today['n'] ?> pesanan lunas</p></div>
  <div class="card"><p class="muted">Omzet bulan ini</p><p class="big"><?= e(rupiah((int) $month['s'])) ?></p><p class="muted small"><?= (int) $month['n'] ?> pesanan lunas</p></div>
  <div class="card"><p class="muted">Perlu tindakan</p><p class="big"><?= count($todo) ?></p><p class="muted small">menunggu dikirim atau ditinjau</p></div>
  <div class="card"><p class="muted">Menunggu bayar</p><p class="big"><?= $pending ?></p><p class="muted small"><a href="<?= e(url('/admin/pesanan?status=pending')) ?>">lihat</a></p></div>
</div>
<?php if (setting('payment_driver') === 'simulasi'): ?><p class="alert warn">Toko masih dalam mode simulasi: pembeli bisa "membayar" tanpa uang sungguhan. Ganti di <a href="<?= e(url('/admin/pengaturan')) ?>">Pengaturan</a> sebelum toko dibuka.</p><?php endif; ?>
<h2>Perlu tindakan</h2>
<?php if (!$todo): ?><p class="empty">Tidak ada pesanan yang menunggu.</p><?php else: ?>
<div class="table-wrap panel"><table><thead><tr><th>Invoice</th><th>Produk</th><th>Status</th><th>Dibayar</th></tr></thead><tbody>
<?php foreach ($todo as $o): ?><tr><td><a class="mono" href="<?= e(url('/admin/pesanan/' . $o['id'])) ?>"><?= e($o['number']) ?></a></td><td><?= e($o['product_name'] . ' - ' . $o['variant_name']) ?> &times; <?= (int) $o['qty'] ?></td><td><span class="badge s-<?= e($o['status']) ?>"><?= e(STATUS_LABEL[$o['status']]) ?></span></td><td><?= e(tanggal($o['paid_at'], true)) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<h2>Stok menipis</h2>
<?php if (!$low): ?><p class="empty">Semua paket otomatis punya stok cukup.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>Paket</th><th>Sisa</th></tr></thead><tbody>
<?php foreach ($low as $v): ?><tr><td><a href="<?= e(url('/admin/produk/' . $v['product_id'])) ?>"><?= e($v['product_name']) ?></a></td><td><?= e($v['name']) ?></td><td><b><?= (int) $v['stock'] ?></b></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
