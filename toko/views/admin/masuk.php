<h1>Masuk admin</h1>
<?php if ($error): ?><p class="alert err" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form card"><?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autocomplete="username" autofocus></label>
  <label>Kata sandi<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn block">Masuk</button>
</form>
