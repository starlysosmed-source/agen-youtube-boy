<section class="wrap section narrow">
  <h1>Cara Order</h1>
  <ol class="steps vertical">
    <li><b>Pilih produk dan paket</b><span>Buka halaman <a href="<?= e(url('/produk')) ?>">Produk</a>, lalu pilih paket. Durasi, jenis paket, dan masa garansi tertulis di tiap pilihan.</span></li>
    <li><b>Isi data pemesan</b><span>Cukup nomor WhatsApp aktif. Email boleh diisi supaya pemberitahuan juga masuk ke email.</span></li>
    <li><b>Simpan nomor invoice dan PIN</b><span>Keduanya tampil setelah checkout dan dipakai untuk membuka pesanan. Jangan bagikan PIN ke siapa pun.</span></li>
    <li><b>Bayar pakai QRIS</b><span>Scan kode dari e-wallet atau mobile banking, bayar tepat sesuai nominal. Batas waktu bayar <?= (int) setting('order_expiry_minutes') ?> menit.</span></li>
    <li><b>Terima pesanan</b><span>Setelah pembayaran masuk, data pesanan muncul di halaman invoice. Paket yang diproses admin dikirim menyusul.</span></li>
  </ol>
  <div class="prose">
    <h2>Kalau ada kendala</h2>
    <p>Buka <a href="<?= e(url('/cek-invoice')) ?>">Cek Invoice</a> untuk melihat status pesanan. Selama masa garansi, pesanan yang bermasalah bisa diganti atau dikembalikan dananya sesuai <a href="<?= e(url('/cek-refund')) ?>">perhitungan refund</a>. <a href="<?= e(url('/kontak')) ?>">Hubungi admin</a> dengan menyertakan nomor invoice.</p>
  </div>
</section>
