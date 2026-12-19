---
name: dapur-konten
description: "Gunakan saat membuat, mengecek, atau mengevaluasi konten media sosial untuk toko atau merek (TikTok, Instagram Reels/feed/story, YouTube Shorts): mencari ide konten, menulis naskah video pendek, hook, CTA, caption, hashtag, judul, SEO, kalender unggah, mengecek naskah sebelum upload, atau membaca angka performa video. Juga sebelum memakai skill video (voynann, hyperframes) untuk konten jualan."
---

# Dapur konten

Alur kerja konten dari ide sampai evaluasi. Skill ini menyiapkan isi (ide, naskah, kemasan, pemeriksaan) dan membaca hasilnya; pembuatan video diserahkan ke skill video yang sudah terpasang, tanpa mengubah skill itu.

## Sebelum mulai

1. **Profil merek:** kalau ada `MEREK.md` di folder kerja, pakai itu. Kalau tidak, baca `references/merek.md` (PremiumKuy).
2. **Riwayat:** kalau ada `konten/LOG.md`, baca keputusan minggu terakhir sebelum membuat ide atau naskah baru.
3. **Tentukan langkah** dari permintaan pengguna, lalu baca hanya referensi langkah itu.

| Permintaan | Langkah | Baca |
|---|---|---|
| "ide konten", "minggu ini posting apa" | 1 Ide | `references/ide.md` |
| "bikinin naskah", "caption", "hashtag", "judul" | 2 Naskah, 3 Kemasan, 4 Kritik | `references/naskah.md`, `references/kemasan.md`, `references/kritik.md` |
| "cek dong", "udah oke kan?", naskah atau caption dari pengguna | 4 Kritik | `references/kritik.md` (+ `kemasan.md` untuk batas platform) |
| "jadiin video" | 5 Produksi | tabel serah terima di bawah |
| "kapan upload", "jadwal" | 6 Terbit | bagian Terbit di bawah |
| angka, analitik, "mana yang bagus" | 7 Evaluasi | `references/evaluasi.md` |

## Alur lengkap

1. **Ide.** Dari bahan nyata, sebar minimal 12, saring dengan nilai, pilih.
2. **Naskah.** Satu pesan, tiga hook dari jenis berbeda, isi dengan bukti, satu CTA dari tujuan.
3. **Kemasan.** Caption, hashtag, judul, teks sampul, alt text per platform, dengan kata kunci di depan.
4. **Kritik.** `python3 scripts/cek_paket.py <paket.md>` lalu tabel penilaian. Tidak ada paket yang diserahkan tanpa putusan.
5. **Produksi.** Serahkan VO dan naskah ke skill video yang cocok.
6. **Terbit.** Unggah, catat di log.
7. **Evaluasi.** Baca angka per minggu, putuskan ulangi, hentikan, atau uji.

Hasil langkah 2 sampai 4 adalah satu **Paket Konten** dengan susunan `assets/paket-templat.md`, disimpan sebagai `konten/paket/<YYYY-MM-DD>-<judul-pendek>.md` bila bekerja di folder proyek. Di chat, paket ditulis di jawaban dengan susunan yang sama.

## Aturan yang tidak ditawar

- **Klaim hanya dari fakta toko.** Angka, garansi, harga, jumlah pembeli: dari halaman toko atau data pesanan. Yang belum diketahui ditulis `[cek: ...]` dan ditanyakan; paket yang masih memuat tanda itu paling tinggi PERBAIKI DULU (cek_paket.py menandainya GALAT). Fakta yang hanya ada di kode toko belum dihitung bukti sampai pembeli bisa melihatnya di halaman toko yang aktif.
- **Satu pesan, satu CTA** per konten.
- **Tidak ada umpan interaksi, undian, ejaan samaran, atau materi milik pihak lain** (logo, antarmuka, lagu populer di video jualan, cuplikan film).
- **Setiap paket melewati gerbang kritik** dan membawa putusannya: TERBIT, PERBAIKI DULU, atau TOLAK. Pengguna yang terburu-buru mendapat penjelasan yang lebih pendek, bukan pemeriksaan yang lebih longgar.
- **Batas platform** diambil dari `references/kemasan.md`, yang mencatat tanggal pemeriksaannya. Aturan platform berubah: kalau pengguna melihat hal yang berbeda di aplikasinya, aplikasi yang benar; perbarui catatan.
- **Target angka jujur.** Jangan menjanjikan jumlah follower atau tayangan. Bila pengguna memasang target, sebut apa yang bisa dikendalikan (jumlah dan mutu unggahan, kecepatan membalas) dan ukur itu.

## Serah terima ke produksi

Pilih skill video dari bahan yang ada. Kirim bagian **VO** paket sebagai naskah bersih, dan berkas merek bila ada (`konten/merek/voynann-brand.json` beserta `logo.png`).

| Bahan | Skill | Kirim |
|---|---|---|
| Rekaman sendiri: wajah, rekam layar order, unboxing | `voynann-video-editor` | video + naskah sebagai teks teleprompter + brand kit |
| VO (rekaman suara atau TTS berlisensi) + naskah, ingin animasi penjelas 2D | `voynann-mograph` | MP3/WAV + naskah + brand kit |
| Cerita, sejarah, atau cara kerja benda dalam 3D | `voynann-motion` | ide atau VO + naskah |
| Tipografi kinetik, kartu harga, langkah order, video dari HTML | `hyperframes` (standar: `hyperframes-standards`) | tabel beat dari naskah |
| Gambar feed, carousel, story | `konten/buat.js` di proyek toko | teks tiap slide |

Sebelum mengirim, pastikan hook sudah tampil di frame pertama dan CTA di layar pada detik yang sama dengan ucapannya. Setelah video jadi, periksa tiga hal di hasilnya: detik 0 bukan layar kosong atau logo, teks berada di zona aman, dan tidak ada logo atau antarmuka layanan lain yang ikut terekam.

## Terbit

- Isi caption, hashtag, judul, sampul, dan alt text dari paket, sesuai platform.
- Konten jualan yang menawarkan produk sendiri: aktifkan penanda konten komersial bila platform menyediakannya (lihat `kemasan.md`).
- Jangan mengunggah ulang video yang sama berkali-kali untuk memancing jangkauan, dan jangan menghapus video hanya karena tayangannya kecil.
- Catat unggahan di `konten/LOG.md` (format di `references/evaluasi.md`).

## Kesalahan umum

| Kesalahan | Perbaikan |
|---|---|
| Satu hook saja, ditulis paling akhir | Tiga hook dari jenis berbeda ditulis sebelum isi |
| CTA bertumpuk: like, komen, share, follow, klik bio | Satu CTA dari tujuan; caption mengulang CTA yang sama |
| Tautan atau nomor WhatsApp di caption TikTok/Instagram | Arahkan ke tautan di bio |
| Hashtag hampa (#fyp, #viral) | Kata kunci yang dicari, dalam batas platform |
| "Kami ganti" tanpa syarat | Sebut syaratnya: dalam masa garansi, dengan nomor invoice |
| Menyalin angka dari ingatan | Ambil dari halaman toko; bila tidak bisa, `[cek: ...]` |
| Menilai video dari tayangan | Nilai dari kunjungan profil, klik, dan pesanan per 100 tayangan |
