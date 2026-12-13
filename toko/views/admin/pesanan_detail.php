<?php $st = $o['status']; $act = url('/admin/pesanan/' . $o['id']); ?>
<p><a href="<?= e(url('/admin/pesanan')) ?>">&larr; Semua pesanan</a> &nbsp; <span class="badge s-<?= e($st) ?>"><?= e(STATUS_LABEL[$st]) ?></span></p>
<div class="cols">
  <dl class="card rows">
    <div><dt>Produk</dt><dd><?= e($o['product_name'] . ' - ' . $o['variant_name']) ?></dd></div>
    <div><dt>Jumlah</dt><dd><?= (int) $o['qty'] ?> &times; <?= e(rupiah((int) $o['unit_price'])) ?></dd></div>
    <div><dt>Biaya + kode unik</dt><dd><?= e(rupiah((int) $o['fee'])) ?> + <?= (int) $o['unique_code'] ?></dd></div>
    <div><dt>Total</dt><dd><b><?= e(rupiah((int) $o['total'])) ?></b></dd></div>
    <div><dt>Kiriman</dt><dd><?= $o['delivery_mode'] === 'manual' ? 'Manual oleh admin' : 'Otomatis dari stok' ?></dd></div>
    <div><dt>Garansi</dt><dd><?= (int) $o['warranty_days'] ?> hari</dd></div>
  </dl>
  <dl class="card rows">
    <div><dt>WhatsApp</dt><dd><a href="https://wa.me/<?= e($o['whatsapp']) ?>" target="_blank" rel="noopener"><?= e($o['whatsapp']) ?></a></dd></div>
    <div><dt>Email</dt><dd><?= e($o['email'] ?: '-') ?></dd></div>
    <div><dt>Catatan pembeli</dt><dd><?= e($o['buyer_note'] ?: '-') ?></dd></div>
    <div><dt>Dibuat</dt><dd><?= e(tanggal($o['created_at'], true)) ?></dd></div>
    <div><dt>Dibayar</dt><dd><?= e(tanggal($o['paid_at'], true)) ?> <?= $o['payment_ref'] ? '(' . e($o['payment_ref']) . ')' : '' ?></dd></div>
    <div><dt>Terkirim</dt><dd><?= e(tanggal($o['delivered_at'], true)) ?></dd></div>
    <?php if ($st === 'refunded'): ?><div><dt>Refund</dt><dd><?= e(rupiah((int) $o['refund_amount'])) ?> <?= e($o['admin_note'] ? '- ' . $o['admin_note'] : '') ?></dd></div><?php endif; ?>
  </dl>
</div>

<?php if ($items): ?>
<h2 style="margin-top:24px">Unit</h2>
<div class="table-wrap panel"><table><thead><tr><th>Isi</th><th>Status</th><th>Ganti unit</th></tr></thead><tbody>
<?php foreach ($items as $it): ?>
<tr><td><pre style="margin:0;white-space:pre-wrap"><?= e($it['content']) ?></pre></td><td><?= ['sold' => 'Aktif', 'replaced' => 'Sudah diganti', 'retired' => 'Ditarik (refund)'][$it['status']] ?></td>
<td><?php if ($it['status'] === 'sold' && $st === 'delivered'): ?>
  <form method="post" action="<?= e($act) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="replace"><input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
    <label><span class="sr">Data pengganti</span><textarea name="content" rows="2" placeholder="Kosongkan untuk mengambil dari stok (tersedia: <?= $available ?>)"></textarea></label>
    <button class="btn small ghost">Ganti unit ini</button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<h2 style="margin-top:24px">Tindakan</h2>
<div class="cols">
<?php if ($st === 'pending' || $st === 'expired'): ?>
  <form method="post" action="<?= e($act) ?>" class="card form"><?= csrf_field() ?><input type="hidden" name="action" value="paid">
    <p><b>Tandai lunas</b><br><span class="muted small">Pakai setelah kamu memastikan uang <?= e(rupiah((int) $o['total'])) ?> benar-benar masuk.<?= $st === 'expired' ? ' Pesanan ini sudah kedaluwarsa, jadi akan masuk ke status tinjau dan dikirim manual.' : '' ?></span></p>
    <button class="btn">Tandai lunas</button></form>
<?php endif; ?>
<?php if ($st === 'pending'): ?>
  <form method="post" action="<?= e($act) ?>" class="card form"><?= csrf_field() ?><input type="hidden" name="action" value="cancel">
    <p><b>Batalkan pesanan</b><br><span class="muted small">Stok yang dikunci dikembalikan.</span></p><button class="btn danger">Batalkan</button></form>
<?php endif; ?>
<?php if ($st === 'paid' || $st === 'review'): ?>
  <form method="post" action="<?= e($act) ?>" class="card form"><?= csrf_field() ?><input type="hidden" name="action" value="deliver">
    <p><b>Kirim pesanan</b></p>
    <label>Data untuk pembeli<textarea name="content" rows="3" placeholder="Kosongkan untuk mengambil <?= (int) $o['qty'] ?> unit dari stok (tersedia: <?= $available ?>)"></textarea></label>
    <button class="btn">Kirim</button></form>
<?php endif; ?>
<?php if ($refund): ?>
  <form method="post" action="<?= e($act) ?>" class="card form"><?= csrf_field() ?><input type="hidden" name="action" value="refund">
    <p><b>Refund</b><br><span class="muted small">Perkiraan menurut aturan: <?= e(rupiah($refund['amount'])) ?> (dipakai <?= $refund['used'] ?> hari, potongan <?= $refund['fee'] ?>%). Sistem hanya mencatat; dana kamu kirim sendiri.</span></p>
    <label>Nominal refund (Rp)<input type="number" name="amount" min="0" max="<?= (int) $o['total'] ?>" value="<?= $st === 'delivered' ? $refund['amount'] : (int) $o['total'] ?>" required></label>
    <label>Catatan<input type="text" name="note" maxlength="255"></label>
    <button class="btn danger">Tandai refund</button></form>
<?php endif; ?>
  <form method="post" action="<?= e($act) ?>" class="card form"><?= csrf_field() ?><input type="hidden" name="action" value="pin">
    <p><b>Reset PIN</b><br><span class="muted small">Pastikan dulu peminta memang pemilik nomor WhatsApp pesanan ini.</span></p><button class="btn ghost">Buat PIN baru</button></form>
</div>
