<?php $st = $o['status']; ?>
<section class="wrap section narrow">
  <h1>Invoice <span class="mono"><?= e($o['number']) ?></span></h1>
  <p><span class="badge s-<?= e($st) ?>"><?= e(STATUS_LABEL[$st]) ?></span></p>

  <?php if ($pin): ?>
  <div class="card pinbox" role="status">
    <p>PIN invoice kamu</p><p class="big mono"><?= e($pin) ?></p>
    <p class="muted small">Catat sekarang. PIN dan nomor invoice dibutuhkan untuk membuka pesanan ini dari perangkat lain.</p>
  </div>
  <?php endif; ?>

  <?php if ($st === 'pending'): ?>
  <div class="card pay">
    <p>Bayar tepat sejumlah</p>
    <p class="big"><?= e(rupiah((int) $o['total'])) ?></p>
    <p class="muted">Sebelum <b><?= e(tanggal($o['expires_at'], true)) ?></b> <span id="sisa" data-until="<?= strtotime($o['expires_at']) ?>"></span></p>
    <?php if ($o['payment_qr']): ?>
      <img class="qr" src="<?= e($o['payment_qr']) ?>" alt="Kode QRIS untuk pembayaran" width="260" height="260">
      <p class="muted small">Scan dengan e-wallet atau mobile banking. Nominal harus sama persis sampai digit terakhir supaya terverifikasi.</p>
    <?php elseif (setting('payment_driver') === 'simulasi'): ?>
      <form method="post" action="<?= e(url('/invoice/' . $o['number'] . '/simulasi')) ?>"><?= csrf_field() ?>
        <button class="btn block">Simulasikan pembayaran</button></form>
      <p class="muted small">Toko masih dalam mode uji: belum ada pembayaran sungguhan.</p>
    <?php else: ?>
      <p class="alert err">Kode QRIS belum diatur. Hubungi admin untuk menyelesaikan pembayaran.</p>
    <?php endif; ?>
  </div>
  <script>
  (function () {
    var el = document.getElementById('sisa'), until = el.dataset.until * 1000;
    function tick() {
      var s = Math.max(0, Math.round((until - Date.now()) / 1000));
      el.textContent = '(' + Math.floor(s / 60) + ' menit ' + (s % 60) + ' detik lagi)';
    }
    tick(); setInterval(tick, 1000);
    setInterval(function () {
      fetch(<?= json_encode(url('/invoice/' . $o['number'] . '/status')) ?>, {credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d.status && d.status !== 'pending') location.reload(); })
        .catch(function () {});
    }, 7000);
  })();
  </script>
  <?php elseif ($st === 'paid'): ?>
  <p class="alert ok">Pembayaran diterima. Paket ini diproses admin; data pesanan akan muncul di halaman ini.</p>
  <?php elseif ($st === 'review'): ?>
  <p class="alert warn">Pembayaran masuk setelah batas waktu, jadi pesanan sedang ditinjau admin. Dana kamu aman; <a href="<?= e(wa_link('Halo admin, mohon cek invoice ' . $o['number'])) ?>">hubungi admin</a> bila perlu cepat.</p>
  <?php elseif ($st === 'expired'): ?>
  <p class="alert err">Pesanan ini kedaluwarsa karena belum dibayar sampai batas waktu. <a href="<?= e(url('/produk')) ?>">Pesan ulang</a>.</p>
  <?php elseif ($st === 'refunded'): ?>
  <p class="alert warn">Pesanan ini sudah di-refund sebesar <b><?= e(rupiah((int) $o['refund_amount'])) ?></b>.</p>
  <?php elseif ($st === 'delivered'): ?>
  <h2>Data pesanan</h2>
  <?php foreach ($items as $i => $it): ?>
  <div class="card item"><p class="muted small">Unit <?= $i + 1 ?></p><pre id="unit<?= $i ?>"><?= e($it['content']) ?></pre>
    <button type="button" class="btn small ghost" data-copy="unit<?= $i ?>">Salin</button></div>
  <?php endforeach; ?>
  <script>
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard.writeText(document.getElementById(b.dataset.copy).textContent).then(function () { b.textContent = 'Tersalin'; });
    });
  });
  </script>
  <?php if ($o['warranty_days'] > 0): ?>
  <p class="muted">Garansi sampai <b><?= e(tanggal(date('Y-m-d', strtotime($o['delivered_at']) + 86400 * $o['warranty_days']))) ?></b>
    (sisa <?= (int) $refund['remaining'] ?> hari). Bermasalah? <a href="<?= e(wa_link('Halo admin, saya mau klaim garansi invoice ' . $o['number'])) ?>">Klaim ke admin</a>.</p>
  <?php endif; ?>
  <?php endif; ?>

  <h2>Rincian</h2>
  <dl class="card rows">
    <div><dt>Produk</dt><dd><?= e($o['product_name']) ?> &ndash; <?= e($o['variant_name']) ?></dd></div>
    <div><dt>Jumlah</dt><dd><?= (int) $o['qty'] ?> &times; <?= e(rupiah((int) $o['unit_price'])) ?></dd></div>
    <?php if ($o['fee'] > 0): ?><div><dt>Biaya layanan</dt><dd><?= e(rupiah((int) $o['fee'])) ?></dd></div><?php endif; ?>
    <?php if ($o['unique_code'] > 0): ?><div><dt>Kode unik</dt><dd><?= e(rupiah((int) $o['unique_code'])) ?></dd></div><?php endif; ?>
    <div><dt>Total</dt><dd><b><?= e(rupiah((int) $o['total'])) ?></b></dd></div>
    <div><dt>WhatsApp</dt><dd><?= e(mask_name($o['whatsapp'])) ?></dd></div>
    <?php if ($o['buyer_note']): ?><div><dt>Catatan</dt><dd><?= e($o['buyer_note']) ?></dd></div><?php endif; ?>
    <div><dt>Dibuat</dt><dd><?= e(tanggal($o['created_at'], true)) ?></dd></div>
    <?php if ($o['paid_at']): ?><div><dt>Dibayar</dt><dd><?= e(tanggal($o['paid_at'], true)) ?></dd></div><?php endif; ?>
  </dl>

  <?php if ($st === 'delivered' && !$review): ?>
  <h2>Beri ulasan</h2>
  <form method="post" action="<?= e(url('/invoice/' . $o['number'] . '/ulasan')) ?>" class="form card"><?= csrf_field() ?>
    <label>Nilai<select name="rating" required><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> bintang</option><?php endfor; ?></select></label>
    <label>Komentar (opsional)<textarea name="comment" maxlength="500" rows="3"></textarea></label>
    <button class="btn">Kirim ulasan</button>
  </form>
  <?php endif; ?>
</section>
