<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<?php foreach (ADMIN_SETTINGS as $group => $fields): ?>
  <fieldset class="card form panel"><legend><b><?= e($group) ?></b></legend>
  <?php foreach ($fields as $k => [$label, $type]): $val = (string) setting($k); ?>
    <label><?= e($label) ?>
    <?php if (is_array($type)): ?><select name="<?= $k ?>"><?php foreach ($type as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= $val === $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
    <?php elseif ($type === 'textarea'): ?><textarea name="<?= $k ?>" rows="10"><?= e($val) ?></textarea>
    <?php else: ?><input type="<?= $type ?>" name="<?= $k ?>" value="<?= e($val) ?>"<?= $type === 'number' ? ' min="0"' : '' ?>><?php endif; ?>
    </label>
  <?php endforeach; ?>
  <?php if ($group === 'Toko'): ?>
    <label>Logo (JPG/PNG/WebP, maks 2 MB)<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
    <?php if (setting('logo')): ?><label class="check"><input type="checkbox" name="logo_reset"> Kembali ke logo bawaan</label><?php endif; ?>
  <?php elseif ($group === 'Pembayaran'): ?>
    <p class="muted small">Alamat webhook: <span class="mono"><?= e(url('/webhook/bayar')) ?></span>. Kirim JSON <span class="mono">{"number","amount","ref"}</span> dengan header <span class="mono">X-Signature</span> = HMAC-SHA256 badan permintaan memakai kunci rahasia di atas.</p>
  <?php endif; ?>
  </fieldset>
<?php endforeach; ?>
  <p><button class="btn">Simpan pengaturan</button></p>
</form>
<form method="post" class="card form panel" style="max-width:420px"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2>Ganti kata sandi admin</h2>
  <label>Kata sandi baru (minimal 10 karakter)<input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
  <p><button class="btn ghost">Ganti kata sandi</button></p>
</form>
