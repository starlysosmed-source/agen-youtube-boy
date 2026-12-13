<h1>Pemasangan toko</h1>
<?php if (!$ready): ?>
<p class="alert warn">Belum ada admin. Isi <span class="mono">setup_key</span> di <span class="mono">config.php</span> dengan teks acak, lalu muat ulang halaman ini.</p>
<?php else: ?>
<?php if ($error): ?><p class="alert err" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form card"><?= csrf_field() ?>
  <label>Kunci pemasangan (setup_key)<input type="password" name="setup_key" required autocomplete="off"></label>
  <label>Email admin<input type="email" name="email" required autocomplete="username"></label>
  <label>Kata sandi (minimal 10 karakter)<input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
  <label class="check"><input type="checkbox" name="contoh" checked> Isi produk dan FAQ contoh</label>
  <button class="btn block">Buat admin</button>
</form>
<?php endif; ?>
