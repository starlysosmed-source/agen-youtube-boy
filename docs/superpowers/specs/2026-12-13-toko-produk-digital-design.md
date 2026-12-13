# Rancangan: Toko Produk Digital (tahap 1)

Tanggal: 13 Desember 2026 · Status: menunggu persetujuan pemilik

## Maksud

Pemilik ingin punya toko online sendiri untuk menjual produk digital (aplikasi/akun
premium) dengan alur yang setara dengan warungrebahan.com: pembeli memilih produk,
membayar QRIS, dan produk terkirim otomatis tanpa admin. Tujuannya berjualan dengan
merek dan stok sendiri, tidak lagi hanya lewat marketplace.

## Sasaran

- Pembeli bisa membeli tanpa mendaftar: cukup nomor WhatsApp, email opsional.
- Pembayaran diverifikasi sistem, lalu stok terkirim otomatis.
- Pembeli bisa membuka lagi pesanannya dengan nomor invoice + PIN.
- Pemilik mengelola semuanya dari panel admin, tanpa menyentuh kode.
- Bisa diunggah ke shared hosting cPanel biasa (PHP + MySQL), tanpa langkah build.

## Bukan sasaran tahap 1

- Area member, saldo/deposit, dan API reseller (tahap 2).
- Top up game (tahap 3).
- Binance Pay, multi-bahasa, aplikasi mobile.
- Keranjang berisi banyak produk: satu pesanan = satu varian, jumlah boleh lebih dari 1.

## Yang sengaja tidak dibuat

- **Jaspay** (pembuatan akun otomatis dengan "bahan payment"): tidak dibuat di tahap mana pun.
- **Salinan merek/isi warungrebahan.com**: nama, logo, teks, gambar, artikel, dan kode
  mereka tidak dipakai. Semua tulisan dan tampilan dibuat baru.
- **Klaim "resmi/legal/official"** di tulisan bawaan toko.
- **Akun otomatis dengan password = nomor WhatsApp** (pola di situs contoh): tidak ditiru,
  karena siapa pun yang tahu nomor korban bisa masuk.

## Batasan

- Kode hidup di folder `toko/` pada repo ini. `index.html` dan `privacy.html` di akar repo
  (halaman Agen YouTube Boy) tidak boleh disentuh.
- PHP 8.1+ dengan ekstensi PDO MySQL; MySQL 5.7+/MariaDB 10.4+. Tanpa Composer, tanpa
  Node, tanpa framework: unggah folder, impor satu berkas SQL, isi satu berkas konfigurasi.
- Bagian checkout, member, dan admin situs contoh tidak diperiksa (dilarang `robots.txt`
  atau butuh login); bagian itu dirancang dari penjelasan publik mereka dan praktik umum.

## Pendekatan yang dipertimbangkan

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| **PHP + MySQL di shared hosting (dipilih)** | Termurah (± Rp20–50 rb/bulan), tinggal unggah, halaman dirender server sehingga ramah Google, data stok tidak pernah lewat API publik | Pemilik perlu menyewa hosting dan mengunggah sendiri |
| Node.js di VPS | Leluasa | Server harus diurus sendiri, lebih mahal |
| Supabase + halaman statis | Tanpa server, gratis di awal | Halaman produk lemah di Google; satu aturan akses yang salah bisa membocorkan stok |

Dipilih oleh perancang, karena pemilik menyerahkan urusan teknis; pemilik belum
menyetujui pilihan ini secara tegas. Alasan utama: biaya, kemudahan pasang, dan keamanan
data stok.

## Yang dilihat dan dilakukan pembeli

1. **Beranda**: sapaan singkat, keunggulan, produk terlaris, empat langkah order, ulasan,
   FAQ ringkas, tombol WhatsApp admin.
2. **Katalog** (`/produk`): pencarian, filter kategori, urutan (rekomendasi, termurah,
   termahal, diskon terbesar, terlaris, A–Z). Kartu produk: gambar, kategori, nama, rating,
   jumlah terjual, "mulai Rp…", tanda "stok habis".
3. **Detail produk** (`/produk/{slug}`): deskripsi dan daftar varian. Tiap varian punya
   nama, durasi (hari), label tipe (mis. sharing/private/invite), garansi (hari), harga,
   harga coret opsional, dan sisa stok. Tombol beli nonaktif kalau stok habis.
4. **Checkout** (`/beli/{varian}`): jumlah, nomor WhatsApp (wajib), email (opsional),
   ringkasan harga. Kirim → pesanan dibuat berstatus "menunggu pembayaran".
5. **Halaman bayar** (`/invoice/{nomor}`): kode QRIS, total, batas waktu, status yang
   memeriksa ulang sendiri tiap beberapa detik. Setelah lunas halaman yang sama menjadi invoice.
6. **Invoice**: status, rincian, dan data produk yang baru tampil setelah PIN dimasukkan.
   PIN 6 angka dibuat saat checkout, ditampilkan sekali di layar dan dikirim lewat notifikasi.
7. **Cek Invoice** (`/cek-invoice`): masukkan nomor invoice → menuju invoice.
8. **Cek Estimasi Refund** (`/cek-refund`): dari nomor invoice + PIN, atau simulasi bebas.
9. **Ulasan**: dari invoice yang sudah lunas, pembeli memberi bintang 1–5 dan komentar,
   satu ulasan per pesanan. Tampil setelah disetujui admin, nama disamarkan.
10. **Halaman lain**: Cara Order, FAQ, Kontak, Syarat & Ketentuan, Kebijakan Privasi,
    Artikel (daftar + detail), Leaderboard produk terlaris.

## Yang dilihat dan dilakukan admin (`/admin`)

- Masuk dengan email + password. Akun admin pertama dibuat lewat skrip pasang.
- **Dasbor**: pesanan hari ini, omzet, stok menipis.
- **Kategori, produk, varian**: tambah/ubah/nonaktifkan; unggah gambar produk.
- **Stok**: tempel banyak baris sekaligus (satu baris = satu unit yang dikirim ke pembeli).
- **Pesanan**: daftar, detail, tandai lunas manual, kirim ulang notifikasi, batalkan/refund
  (mengubah status dan mencatat nominal; uangnya dikembalikan pemilik di luar sistem).
- **Ulasan**: setujui/sembunyikan. **Artikel** dan **FAQ**: tulis/ubah/terbitkan.
- **Pengaturan**: nama toko, tagline, logo, warna aksen, kontak, kunci gateway, biaya
  layanan refund, lama kedaluwarsa pesanan, isi halaman Syarat dan Privasi.

## Aturan yang harus dipegang

- **Uang**: semua nominal Rupiah disimpan sebagai bilangan bulat. Harga dikunci ke
  pesanan saat checkout; perubahan harga setelahnya tidak mengubah pesanan lama.
- **Stok tidak boleh terjual dua kali**: unit stok dipesan (dikunci) untuk pesanan saat
  checkout dalam satu transaksi database dengan penguncian baris. Pesanan yang tidak
  dibayar sampai batas waktu (bawaan 30 menit) dibatalkan dan unitnya kembali tersedia.
  Kedaluwarsa dijalankan saat ada permintaan masuk, jadi tidak butuh cron.
- **Lunas hanya sekali**: notifikasi pembayaran yang datang berulang tidak mengirim stok
  dua kali. Notifikasi untuk pesanan yang sudah kedaluwarsa ditandai "perlu ditinjau"
  untuk admin, tidak dikirim otomatis.
- **Notifikasi gateway harus terbukti asli** (tanda tangan/rahasia diverifikasi) dan
  nominalnya harus sama dengan total pesanan.
- **PIN**: disimpan sebagai hash; 5 kali salah → invoice terkunci 15 menit.
- **Nomor invoice** tidak boleh bisa ditebak berurutan: awalan toko + tanggal + 6 karakter acak.
- **Estimasi refund** = harga × (sisa garansi ÷ total garansi) × (1 − biaya layanan).
  Biaya layanan bawaan 10% bila terpakai kurang dari 7 hari, 20% bila 7 hari atau lebih;
  keduanya bisa diubah di Pengaturan. Hasil hanya perkiraan; keputusan tetap di admin.
- **Admin**: sesi aman, perlindungan CSRF di semua formulir, pembatasan percobaan masuk.
- **Semua keluaran di-escape**; semua query memakai parameter.

## Keputusan perancang (bisa dikoreksi pemilik)

- **Label tipe varian hanya keterangan.** Yang mengubah perilaku adalah **cara kirim** per
  varian: *otomatis* (ambil dari stok) atau *manual* (admin mengisi data kiriman setelah
  lunas, mis. produk undangan). Varian manual bisa meminta satu isian tambahan dari pembeli
  saat checkout (mis. "email akun kamu"). Slot sharing diisi pemilik sebagai satu baris
  stok per slot.
- **Notifikasi tidak memuat data produk**, hanya nomor invoice, PIN, dan tautan invoice.
  PIN yang hilang bisa dibuat ulang admin dari halaman pesanan.
- **Klaim garansi**: admin bisa mengganti unit pada pesanan (ambil dari stok atau ketik
  manual). Unit lama tetap tercatat sebagai riwayat pesanan itu.
- **Total bayar** = harga × jumlah + biaya admin + kode unik. Biaya dan kode unik
  ditentukan penghubung pembayaran dan disimpan di pesanan; penghubung boleh memberi
  tahu lunas lewat notifikasi masuk maupun lewat pengecekan berkala.
- **Refund**: hari terpakai dihitung sejak produk terkirim; hasil dikali jumlah dan
  dibulatkan ke bawah ke Rp100. Unit dari pesanan yang di-refund tidak kembali ke stok.

## Pembayaran dan notifikasi

Keduanya lewat "penghubung" yang bisa diganti dari Pengaturan:

- **Pembayaran**: tahap 1 menyertakan penghubung **simulasi** (tombol "anggap sudah
  dibayar" yang hanya aktif pada mode uji) dan kerangka untuk satu gateway QRIS sungguhan.
  Gateway sungguhan disambungkan setelah pemilik punya akun merchant dan menyebut namanya.
- **Notifikasi**: penghubung **catat ke log** (bawaan), email lewat fungsi mail PHP, dan
  kerangka WhatsApp gateway yang diisi setelah pemilik memilih penyedianya.

Toko tidak boleh dipakai berjualan sungguhan selama penghubung simulasi masih aktif;
panel admin menampilkan peringatan jelas untuk itu.

## Merek dan tampilan

- Nama toko sementara **AktifKuy** (usulan perancang; pemilik belum menegaskan pilihan
  antara ini dan PremiumKuy). Nama, tagline, logo, dan warna adalah pengaturan, bukan kode.
- Tampilan dibuat baru: bersih, modern, ramah ponsel, satu berkas CSS tulisan tangan.
- Nama layanan pihak lain hanya muncul sebagai teks nama produk yang diisi pemilik. Data
  awal berisi produk contoh generik, bukan katalog toko lain.

## Diserahkan ke pembangun

- Struktur berkas di dalam `toko/`, nama tabel dan kolom, serta gaya kode.
- Rupa visual persisnya (warna, tata letak), selama memenuhi butir di atas.
- Bentuk uji otomatis. Minimal: alur beli sampai terkirim, stok tidak terjual dobel,
  notifikasi ganda, kedaluwarsa, PIN salah berulang, dan rumus refund.
- Basis data untuk uji lokal (MariaDB dipasang di lingkungan kerja).

## Yang dibutuhkan dari pemilik sebelum toko dipakai sungguhan

Hosting + domain, akun merchant gateway QRIS, akun WhatsApp gateway, isi produk dan stok,
serta teks Syarat & Ketentuan yang sesuai usahanya.
