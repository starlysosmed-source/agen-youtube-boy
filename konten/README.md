# Paket Konten Awal PremiumKuy

Semua gambar ada di `hasil/`. Gayanya sama dengan toko: biru muda, biru tua, garis tegas.

| Berkas | Ukuran | Dipakai untuk |
|---|---|---|
| `profil.png` | 1080 × 1080 | Foto profil Instagram, TikTok, Halaman Facebook |
| `feed-01` s.d. `feed-09` | 1080 × 1350 | Sembilan postingan pertama |
| `story-01-pengumuman.png` | 1080 × 1920 | Story pembukaan, juga untuk story di Starlysosmed |
| `story-02-templat-kosong.png` | 1080 × 1920 | Latar story harian; tempel stiker, polling, atau foto di aplikasi |
| `story-03-testimoni.png` | 1080 × 1920 | Latar untuk tangkapan layar ulasan asli |

Gambar memuat alamat `premiumkuy.com`. Kalau domainnya berbeda, buat ulang: `node buat.js alamatmu.com @usernamemu`. Teks tiap gambar ada di daftar `slides` dalam `buat.js`.

## Urutan unggah

Instagram menampilkan postingan terbaru di kiri atas. Supaya grid terbaca berurutan dari 01, unggah dari **09 mundur ke 01**. Unggah tiga sekaligus di hari pertama supaya profil tidak kosong, lalu satu per hari.

| Hari | Unggah |
|---|---|
| 1 | feed-09, 08, 07 + ganti foto profil + isi bio |
| 2 | feed-06 |
| 3 | feed-05 |
| 4 | feed-04 |
| 5 | feed-03 |
| 6 | feed-02 |
| 7 | feed-01 + story-01 di akun baru dan di Starlysosmed |

## Bio

> Produk digital, proses otomatis.
> Bayar QRIS, pesanan langsung terkirim. Buka 24 jam.
> Order di bawah

Lalu pasang tautan website di kolom tautan.

## Caption

Ganti `[tautan]` dengan alamat tokomu. Tagar secukupnya; tiga sampai lima yang relevan lebih baik daripada tiga puluh.

**feed-01 Kenalan**
Halo! Kami PremiumKuy, toko produk digital yang prosesnya otomatis. Pilih paket, bayar pakai QRIS, pesanan langsung muncul. Tanpa daftar akun, tanpa tunggu balasan. Lihat produknya di [tautan].

**feed-02 Cara order**
Order di PremiumKuy cuma empat langkah: pilih paket, isi nomor WhatsApp, bayar QRIS, terima pesanan. Simpan postingan ini kalau nanti butuh.

**feed-03 Otomatis**
Paling malas kalau sudah bayar tapi harus menunggu dibalas, kan? Di sini paket otomatis terkirim begitu pembayaran masuk. Paket yang diproses admin ditandai jelas di halaman produknya.

**feed-04 QRIS**
Bayar pakai QRIS dari e-wallet atau mobile banking apa pun. Satu catatan: nominalnya harus sama persis sampai digit terakhir, supaya pembayaranmu langsung dikenali.

**feed-05 Tanpa akun**
Tidak ada formulir pendaftaran, tidak ada kata sandi baru untuk diingat. Cukup nomor WhatsApp. Kamu dapat nomor invoice dan PIN 6 angka untuk membuka pesananmu kapan saja.

**feed-06 Garansi**
Setiap paket mencantumkan masa garansinya sebelum kamu bayar. Kalau bermasalah di masa garansi, hubungi admin dengan nomor invoice dan kami ganti.

**feed-07 Refund**
Kalau pesanan bermasalah dan tidak bisa diganti, dana dikembalikan menurut sisa masa garansi. Rumusnya terbuka dan ada kalkulatornya di website, jadi kamu bisa hitung sendiri.

**feed-08 PIN**
PIN invoice itu kunci pesananmu. Catat, jangan dibagikan ke siapa pun, termasuk yang mengaku admin. Lupa PIN? Hubungi kami dari nomor WhatsApp yang dipakai saat memesan.

**feed-09 Buka 24 jam**
Website kami tidak tutup. Mau order tengah malam atau subuh, sistemnya tetap jalan.

## Aturan konten

- Jangan pakai logo, ikon, atau tangkapan layar aplikasi merek lain di gambar.
- Jangan menulis "resmi", "official", "legal", atau "termurah".
- Testimoni hanya dari pembeli sungguhan, dengan nomor disamarkan.
- Yang dijanjikan di konten harus sama dengan yang tertulis di halaman produk.
