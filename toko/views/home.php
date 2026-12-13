<section class="hero">
  <div class="wrap hero-in">
    <div>
      <p class="eyebrow">Buka 24 jam / proses otomatis</p>
      <h1><?= e(setting('tagline')) ?></h1>
      <p class="lead">Pilih paket, bayar pakai QRIS, dan pesanan kamu dikirim otomatis. Tanpa daftar akun, tanpa tunggu balasan admin.</p>
      <p class="actions"><a class="btn" href="<?= e(url('/produk')) ?>">Lihat semua produk</a><a class="btn ghost" href="<?= e(url('/cara-order')) ?>">Cara order</a></p>
    </div>
    <div class="stub" aria-hidden="true">
      <div class="stub-top"><p><b><?= e(setting('invoice_prefix')) ?>-CONTOH</b></p><p>LUNAS</p></div>
      <div class="stub-rows">
        <p><span>Pilih paket</span><b>&#10003;</b></p>
        <p><span>Bayar QRIS</span><b>&#10003;</b></p>
        <p><span>Pesanan terkirim</span><b>&#10003;</b></p>
      </div>
      <p class="stub-foot">Buka invoice pakai PIN &rarr;</p>
    </div>
  </div>
</section>
<section class="strip">
  <ul class="wrap">
    <li><b>Otomatis</b><span>Pesanan dikirim begitu pembayaran masuk.</span></li>
    <li><b>Bergaransi</b><span>Masa garansi tertulis di tiap paket.</span></li>
    <li><b>Tanpa akun</b><span>Cukup nomor WhatsApp dan PIN invoice.</span></li>
  </ul>
</section>

<?php if ($categories): ?>
<section class="wrap section">
  <h2>Kategori</h2>
  <p class="chips"><?php foreach ($categories as $c): ?><a class="chip" href="<?= e(url('/produk?kategori=' . $c['slug'])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></p>
</section>
<?php endif; ?>

<section class="wrap section">
  <div class="section-head"><h2>Produk terlaris</h2><a href="<?= e(url('/produk')) ?>">Lihat semua</a></div>
  <?php if ($products): ?>
  <div class="grid products"><?php foreach ($products as $p) { require __DIR__ . '/_kartu.php'; } ?></div>
  <?php else: ?><p class="empty">Belum ada produk. Tambahkan lewat panel admin.</p><?php endif; ?>
</section>

<section class="wrap section">
  <h2>Cara order</h2>
  <ol class="steps">
    <li><b>Pilih paket</b><span>Buka produk, pilih durasi dan jenis paket yang cocok.</span></li>
    <li><b>Isi nomor WhatsApp</b><span>Kamu mendapat nomor invoice dan PIN 6 angka.</span></li>
    <li><b>Bayar pakai QRIS</b><span>Scan dari e-wallet atau mobile banking apa pun.</span></li>
    <li><b>Terima pesanan</b><span>Data pesanan muncul di halaman invoice kamu.</span></li>
  </ol>
</section>

<?php if ($reviews): ?>
<section class="wrap section">
  <h2>Kata pembeli</h2>
  <?php require __DIR__ . '/_ulasan.php'; ?>
</section>
<?php endif; ?>

<?php if ($faqs): ?>
<section class="wrap section narrow">
  <div class="section-head"><h2>Pertanyaan umum</h2><a href="<?= e(url('/faq')) ?>">Semua pertanyaan</a></div>
  <?php foreach ($faqs as $f): ?><details class="faq"><summary><?= e($f['question']) ?></summary><?= prose($f['answer']) ?></details><?php endforeach; ?>
</section>
<?php endif; ?>
