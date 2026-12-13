<form method="get" class="toolbar">
  <label>Cari<input type="search" name="q" value="<?= e($search) ?>" placeholder="Nomor invoice, WhatsApp, atau email"></label>
  <label>Status<select name="status"><option value="">Semua</option><?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <button class="btn">Terapkan</button>
</form>
<?php if (!$orders): ?><p class="empty">Tidak ada pesanan.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Produk</th><th>Total</th><th>WhatsApp</th><th>Status</th><th>Dibuat</th></tr></thead><tbody>
<?php foreach ($orders as $o): ?>
<tr><td><a class="mono" href="<?= e(url('/admin/pesanan/' . $o['id'])) ?>"><?= e($o['number']) ?></a></td><td><?= e($o['product_name'] . ' - ' . $o['variant_name']) ?> &times; <?= (int) $o['qty'] ?></td><td><?= e(rupiah((int) $o['total'])) ?></td><td><?= e($o['whatsapp']) ?></td><td><span class="badge s-<?= e($o['status']) ?>"><?= e(STATUS_LABEL[$o['status']]) ?></span></td><td><?= e(tanggal($o['created_at'], true)) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="toolbar" style="margin-top:16px">
  <?php $qs = fn($p) => e(url('/admin/pesanan?' . http_build_query(['q' => $search, 'status' => $status, 'hal' => $p]))); ?>
  <?php if ($page > 1): ?><a class="btn small ghost" href="<?= $qs($page - 1) ?>">&larr; Lebih baru</a><?php endif; ?>
  <?php if ($more): ?><a class="btn small ghost" href="<?= $qs($page + 1) ?>">Lebih lama &rarr;</a><?php endif; ?>
</p>
<?php endif; ?>
