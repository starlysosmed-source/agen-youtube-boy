<?php
$act = url('/admin/produk/' . ($p ? $p['id'] : 'baru'));
$variantForm = function (?array $v) use ($act) { ?>
  <form method="post" action="<?= e($act) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="variant"><input type="hidden" name="variant_id" value="<?= (int) ($v['id'] ?? 0) ?>">
    <div class="cols cols3">
      <label>Nama paket<input type="text" name="name" value="<?= e($v['name'] ?? '') ?>" maxlength="120" required placeholder="1 Bulan"></label>
      <label>Jenis<input type="text" name="type_label" value="<?= e($v['type_label'] ?? '') ?>" maxlength="40" placeholder="Private / Sharing / Invite"></label>
      <label>Harga (Rp)<input type="number" name="price" min="1" value="<?= e((string) ($v['price'] ?? '')) ?>" required></label>
      <label>Harga coret (Rp)<input type="number" name="compare_price" min="0" value="<?= e((string) ($v['compare_price'] ?? '')) ?>"></label>
      <label>Durasi (hari)<input type="number" name="duration_days" min="1" value="<?= (int) ($v['duration_days'] ?? 30) ?>" required></label>
      <label>Garansi (hari)<input type="number" name="warranty_days" min="0" value="<?= (int) ($v['warranty_days'] ?? 30) ?>" required></label>
      <label>Cara kirim<select name="delivery_mode"><option value="auto">Otomatis dari stok</option><option value="manual"<?= ($v['delivery_mode'] ?? '') === 'manual' ? ' selected' : '' ?>>Manual oleh admin</option></select></label>
      <label>Pertanyaan untuk pembeli<input type="text" name="note_label" value="<?= e($v['note_label'] ?? '') ?>" maxlength="120" placeholder="mis. Email akun kamu (boleh kosong)"></label>
      <label>Urutan<input type="number" name="sort" value="<?= (int) ($v['sort'] ?? 0) ?>"></label>
    </div>
    <label class="check"><input type="checkbox" name="is_active"<?= ($v['is_active'] ?? 1) ? ' checked' : '' ?>> Dijual</label>
    <p><button class="btn small"><?= $v ? 'Simpan paket' : 'Tambah paket' ?></button></p>
  </form>
<?php }; ?>
<p><a href="<?= e(url('/admin/produk')) ?>">&larr; Semua produk</a><?php if ($p): ?> &nbsp; <a href="<?= e(url('/produk/' . $p['slug'])) ?>" target="_blank" rel="noopener">Lihat di toko</a><?php endif; ?></p>
<form method="post" action="<?= e($act) ?>" enctype="multipart/form-data" class="card form panel"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <div class="cols">
    <label>Nama produk<input type="text" name="name" value="<?= e($p['name'] ?? '') ?>" maxlength="120" required></label>
    <label>Kategori<select name="category_id"><option value="0">Tanpa kategori</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= ($p['category_id'] ?? 0) == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  </div>
  <label>Deskripsi<textarea name="description" rows="7" placeholder="Baris kosong memisah paragraf. Awali baris dengan '- ' untuk daftar, '## ' untuk judul."><?= e($p['description'] ?? '') ?></textarea></label>
  <div class="cols">
    <label>Gambar (JPG/PNG/WebP, maks 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>Pakai gambar buatan sendiri atau yang kamu punya izinnya.</small></label>
    <label>Urutan<input type="number" name="sort" value="<?= (int) ($p['sort'] ?? 0) ?>"></label>
  </div>
  <label class="check"><input type="checkbox" name="is_active"<?= ($p['is_active'] ?? 1) ? ' checked' : '' ?>> Tampil di toko</label>
  <p><button class="btn">Simpan produk</button></p>
</form>

<?php if ($p): ?>
<h2>Paket</h2>
<?php foreach ($variants as $v): ?>
<details class="card panel"<?= count($variants) === 1 ? ' open' : '' ?>>
  <summary><b><?= e($v['name']) ?></b> &middot; <?= e(rupiah((int) $v['price'])) ?> &middot; <?= $v['delivery_mode'] === 'manual' ? 'manual' : 'stok ' . count($v['items']) ?><?= $v['is_active'] ? '' : ' &middot; tidak dijual' ?></summary>
  <div style="margin-top:16px"><?php $variantForm($v); ?></div>
  <?php if ($v['delivery_mode'] === 'auto'): ?>
  <h3>Stok tersedia (<?= count($v['items']) ?>)</h3>
  <form method="post" action="<?= e($act) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="stock_add"><input type="hidden" name="variant_id" value="<?= (int) $v['id'] ?>">
    <label>Tambah stok, satu unit per baris<textarea name="lines" rows="4" placeholder="email@contoh.com | katasandi&#10;KODE-VOUCHER-123"></textarea></label>
    <p><button class="btn small">Tambah stok</button></p>
  </form>
  <?php if ($v['items']): ?>
  <div class="table-wrap"><table><tbody>
  <?php foreach ($v['items'] as $it): ?>
    <tr><td class="mono"><?= e($it['content']) ?></td><td style="width:1%"><form method="post" action="<?= e($act) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="stock_delete"><input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>"><button class="btn small ghost">Hapus</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php endif; ?>
</details>
<?php endforeach; ?>
<details class="card panel"<?= $variants ? '' : ' open' ?>><summary><b>+ Tambah paket</b></summary><div style="margin-top:16px"><?php $variantForm(null); ?></div></details>

<form method="post" action="<?= e($act) ?>" onsubmit="return confirm('Hapus produk ini beserta paket dan stoknya?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn small danger">Hapus produk</button></form>
<?php else: ?>
<p class="muted">Simpan produk dulu, lalu tambahkan paket dan stoknya.</p>
<?php endif; ?>
