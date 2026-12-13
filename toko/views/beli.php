<?php $max = min(MAX_QTY, $stock); $old = fn($k, $d = '') => e((string) ($_POST[$k] ?? $d)); ?>
<section class="wrap section narrow">
  <p class="crumbs"><a href="<?= e(url('/produk/' . $v['product_slug'])) ?>">&larr; <?= e($v['product_name']) ?></a></p>
  <h1>Checkout</h1>
  <div class="card summary">
    <strong><?= e($v['product_name']) ?> &ndash; <?= e($v['name']) ?></strong>
    <p class="meta"><?php if ($v['type_label'] !== ''): ?><span class="tag"><?= e($v['type_label']) ?></span><?php endif; ?><span><?= (int) $v['duration_days'] ?> hari</span><span><?= $v['warranty_days'] > 0 ? 'Garansi ' . (int) $v['warranty_days'] . ' hari' : 'Tanpa garansi' ?></span></p>
    <p class="price"><?= e(rupiah((int) $v['price'])) ?> <small>/ unit</small></p>
  </div>
  <?php if ($error): ?><p class="alert err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if ($max < 1): ?>
    <p class="alert err">Stok paket ini sedang habis.</p>
  <?php else: ?>
  <form method="post" class="form card" data-price="<?= (int) $v['price'] ?>">
    <?= csrf_field() ?>
    <label>Jumlah<input type="number" name="qty" min="1" max="<?= $max ?>" value="<?= $old('qty', '1') ?>" required inputmode="numeric"></label>
    <label>Nomor WhatsApp<input type="tel" name="whatsapp" value="<?= $old('whatsapp') ?>" placeholder="081234567890" required autocomplete="tel" inputmode="tel">
      <small>Nomor invoice dan PIN dikirim ke nomor ini.</small></label>
    <label>Email (opsional)<input type="email" name="email" value="<?= $old('email') ?>" autocomplete="email" placeholder="nama@email.com"></label>
    <?php if ($v['note_label']): ?>
    <label><?= e($v['note_label']) ?><input type="text" name="note" value="<?= $old('note') ?>" maxlength="255" required></label>
    <?php endif; ?>
    <p class="total">Total <b id="total"><?= e(rupiah((int) $v['price'])) ?></b></p>
    <button class="btn block">Lanjut ke pembayaran</button>
    <p class="muted small">Dengan melanjutkan, kamu menyetujui <a href="<?= e(url('/syarat')) ?>">Syarat &amp; Ketentuan</a>. Pesanan yang tidak dibayar dalam <?= (int) setting('order_expiry_minutes') ?> menit dibatalkan otomatis.</p>
  </form>
  <script>
  (function () {
    var f = document.querySelector('form[data-price]'), q = f.elements.qty, t = document.getElementById('total');
    q.addEventListener('input', function () {
      var n = Math.max(1, parseInt(q.value, 10) || 1);
      t.textContent = 'Rp ' + (n * f.dataset.price).toLocaleString('id-ID');
    });
  })();
  </script>
  <?php endif; ?>
</section>
