<section class="wrap section narrow">
  <h1>Cek Invoice</h1>
  <p class="muted">Lihat status pesanan dan data pesanan kamu dengan nomor invoice dan PIN.</p>
  <?php if ($error): ?><p class="alert err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="get" class="form card">
    <label>Nomor invoice<input type="text" name="no" placeholder="<?= e(setting('invoice_prefix')) ?>-20260101-ABC123" required autocapitalize="characters"></label>
    <button class="btn block">Lanjut</button>
  </form>
</section>
