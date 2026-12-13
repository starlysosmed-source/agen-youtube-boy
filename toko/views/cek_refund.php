<section class="wrap section narrow">
  <h1>Cek Estimasi Refund</h1>
  <p class="muted">Hitung perkiraan pengembalian dana bila pesanan bermasalah dan tidak bisa diganti. Angka akhir ditentukan admin.</p>
  <form method="get" class="form card">
    <label>Harga paket (Rp)<input type="number" name="harga" min="1" value="<?= $in['harga'] ?: '' ?>" required inputmode="numeric"></label>
    <label>Masa garansi (hari)<input type="number" name="garansi" min="1" value="<?= (int) $in['garansi'] ?>" required inputmode="numeric"></label>
    <label>Sudah dipakai (hari)<input type="number" name="pakai" min="0" value="<?= (int) $in['pakai'] ?>" required inputmode="numeric"></label>
    <button class="btn block">Hitung</button>
  </form>
  <?php if ($amount !== null): ?>
  <div class="card result" role="status"><p>Perkiraan refund</p><p class="big"><?= e(rupiah($amount)) ?></p>
    <?php if ($amount === 0): ?><p class="muted">Masa garansi sudah habis, jadi tidak ada sisa nilai yang bisa dikembalikan.</p><?php endif; ?></div>
  <?php endif; ?>
  <div class="prose">
    <h2>Cara menghitung</h2>
    <p>Harga &times; sisa hari garansi &divide; total hari garansi, lalu dipotong biaya layanan <?= $under ?>% bila dipakai kurang dari 7 hari atau <?= $over ?>% bila 7 hari atau lebih. Hasil dibulatkan ke bawah ke Rp100.</p>
  </div>
</section>
