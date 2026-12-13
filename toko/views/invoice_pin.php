<section class="wrap section narrow">
  <h1>Buka Invoice</h1>
  <p class="muted">Masukkan PIN 6 angka yang kamu terima saat memesan.</p>
  <?php if ($error): ?><p class="alert err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="form card">
    <?= csrf_field() ?>
    <label>Nomor invoice<input type="text" value="<?= e($number) ?>" readonly></label>
    <label>PIN<input type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="off" autofocus></label>
    <button class="btn block">Buka invoice</button>
    <p class="muted small">Lupa PIN? <a href="<?= e(wa_link('Halo admin, saya lupa PIN invoice ' . $number)) ?>">Hubungi admin</a> dengan nomor WhatsApp yang dipakai saat memesan.</p>
  </form>
</section>
