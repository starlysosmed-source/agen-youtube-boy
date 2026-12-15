# Toko Produk Digital

Toko daring untuk produk digital: katalog, checkout tanpa akun, pembayaran QRIS, kiriman otomatis dari stok, cek invoice dengan PIN, garansi dan refund, serta panel admin. PHP polos + MySQL, tanpa Composer atau Node, jadi bisa dipasang di hosting cPanel biasa.

Rancangan lengkap: `../docs/superpowers/specs/2026-12-13-toko-produk-digital-design.md`. Panduan merek: `BRANDING.md`.

## Kebutuhan

- PHP 8.1 ke atas dengan ekstensi `pdo_mysql`
- MySQL 5.7+ atau MariaDB 10.4+
- Apache dengan `mod_rewrite` (bawaan hampir semua hosting cPanel)
- HTTPS aktif

## Memasang di cPanel

1. **Unggah** seluruh isi folder `toko/` ke hosting, sebaiknya di luar `public_html`, misalnya `/home/namaakun/toko`.
2. **Arahkan domain** ke folder `toko/public` (cPanel > Domains > Document Root). Folder lain tidak boleh bisa dibuka dari internet. Bila terpaksa menaruh `toko/` di dalam `public_html`, berkas `.htaccess` di folder `toko/` sudah menutup semuanya kecuali `public/`.
3. **Buat database** dan penggunanya (cPanel > MySQL Databases), lalu impor `schema.sql` lewat phpMyAdmin.
4. **Salin** `config.sample.php` menjadi `config.php`, isi data database, `base_url`, dan `setup_key` (teks acak yang panjang).
5. **Buka** `https://domainkamu.com/admin/masuk`, masukkan `setup_key`, buat admin pertama. Setelah itu kosongkan lagi `setup_key` di `config.php`.
6. Pastikan folder `storage/` dan `public/uploads/` bisa ditulis oleh PHP.

Punya akses terminal? Langkah 5 bisa diganti `php install.php email@kamu.com "kata sandi" --contoh`.

## Sebelum toko dibuka

Semua ada di **Admin > Pengaturan**:

| Yang diatur | Keterangan |
|---|---|
| Nama, slogan, warna, logo, kontak | Bawaan masih nama sementara. |
| Mode pembayaran | Bawaan **Simulasi**: siapa pun bisa "membayar" tanpa uang. Ganti ke **QRIS + kode unik** sebelum dibuka. |
| Gambar QRIS dan kunci webhook | Lihat bagian Pembayaran di bawah. |
| Mode notifikasi | Bawaan hanya mencatat ke `storage/notify.log`. Ganti ke "Kirim email dan WhatsApp" setelah gateway siap. |
| Syarat & Ketentuan, Kebijakan Privasi | Kosong. Tulis sendiri; ini tanggung jawab pemilik toko. |

Lalu hapus produk contoh dan isi produk, paket, dan stok kamu sendiri di **Admin > Produk**.

## Cara kerja singkat

- Satu pesanan = satu paket dengan jumlah tertentu. Stok dikunci saat checkout dan dilepas lagi bila tidak dibayar sampai batas waktu (bawaan 30 menit).
- Paket **otomatis** mengirim unit dari stok begitu lunas. Paket **manual** menunggu admin mengisi data kiriman.
- Pembeli membuka pesanan dengan nomor invoice + PIN 6 angka. Lima kali salah, invoice terkunci 15 menit. Admin bisa membuat PIN baru.
- Notifikasi hanya berisi nomor invoice, PIN, dan tautan. Data akun tidak pernah dikirim lewat WhatsApp atau email.
- Pembayaran yang masuk setelah pesanan kedaluwarsa tidak dikirim otomatis; pesanan masuk status "ditinjau" untuk diputuskan admin.

## Pembayaran

Mode **QRIS + kode unik**: pembeli melihat gambar QRIS toko dan nominal yang ditambah kode unik 1-499, sehingga tiap pesanan punya nominal berbeda. Pelunasan dicatat dengan salah satu cara:

- **Manual**: admin melihat mutasi, lalu menekan "Tandai lunas" di halaman pesanan.
- **Otomatis**: layanan pemantau mutasi atau payment gateway mengirim `POST /webhook/bayar` berisi JSON `{"number": "PK-...", "amount": 25123, "ref": "..."}` dengan header `X-Signature` = HMAC-SHA256 (heksadesimal) dari badan permintaan memakai kunci rahasia di Pengaturan. Nominal harus sama persis dengan total pesanan.

Tiap gateway punya format sendiri, jadi biasanya perlu penyesuaian kecil di `src/payments.php` (`payment_begin` dan `payment_verify_webhook`). Gateway WhatsApp juga begitu: sesuaikan nama kolom di `src/notify.php`.

## Iklan Meta

Isi **Pengaturan > Iklan > ID Meta Pixel** dengan ID dari Meta Events Manager. Toko lalu mengirim empat kejadian: `PageView` (semua halaman), `ViewContent` (halaman produk), `InitiateCheckout` (halaman checkout), dan `Purchase` (sekali per pesanan, setelah lunas, dengan nilai pesanan dalam IDR). Kosongkan untuk mematikan.

Pelacakan ini berjalan di peramban pembeli, jadi pemblokir iklan bisa menghilangkannya. Conversions API (pengiriman dari server) belum ada. Karena pixel mengirim data kunjungan ke Meta, sebutkan itu di Kebijakan Privasi toko.

## Yang harus disediakan pemilik

- Hosting + domain
- QRIS toko (merchant) dan, bila ingin verifikasi otomatis, akun gateway/pemantau mutasi
- Akun gateway WhatsApp (opsional)
- Produk, stok, teks Syarat & Ketentuan dan Kebijakan Privasi

## Pengembangan

```
cp config.sample.php config.php          # isi database lokal
php -S 127.0.0.1:8000 -t public public/index.php
php tests/run.php                        # butuh database toko_test, lihat tests/config.php
```

## Batasan yang disengaja

- Belum ada: akun member dan saldo, API reseller, keranjang berisi banyak produk, top up game, kupon.
- Refund hanya dicatat; uangnya dikembalikan pemilik di luar sistem.
- Pesanan kedaluwarsa dibersihkan saat ada pengunjung membuka halaman, tanpa cron.
- Produk yang sudah punya pesanan tidak bisa dihapus, hanya dinonaktifkan.
