# Alur kerja konten PremiumKuy

Panduan harian untuk membuat konten bersama Claude. Skill yang dipakai: `dapur-konten` (ide, naskah, kemasan, kritik, evaluasi), lalu skill video untuk produksinya.

## Satu video, tujuh langkah

| # | Langkah | Kamu tulis ke Claude | Hasil |
|---|---|---|---|
| 1 | Ide | "Ide konten minggu ini" (sertakan pertanyaan pembeli atau kejadian toko minggu ini kalau ada) | Tabel ide terpilih: pilar, hook, bukti yang perlu direkam, CTA |
| 2 | Naskah | "Bikin naskah 30 detik untuk ide nomor 2" | Paket Konten: satu pesan, 3 hook, naskah per detik, VO bersih |
| 3 | Kemasan | (otomatis di paket) | Caption, hashtag, judul, teks sampul, alt text per platform |
| 4 | Kritik | (otomatis) atau "cek naskah ini" untuk naskahmu sendiri | Putusan TERBIT / PERBAIKI DULU / TOLAK, dengan versi perbaikan |
| 5 | Produksi | Rekam VO atau rekam layar, lalu "jadiin video" | MP4 dari skill video yang cocok (tabel di bawah) |
| 6 | Terbit | Unggah sendiri dari aplikasi | Catat di `konten/LOG.md` |
| 7 | Evaluasi | Tiap Minggu: kirim angka dari analitik | Keputusan: ulangi, hentikan, atau uji satu perubahan |

## Skill video mana

| Bahan yang kamu punya | Skill |
|---|---|
| Rekaman sendiri: wajah, rekam layar order, unboxing | `voynann-video-editor` |
| VO + naskah, mau animasi penjelas 2D | `voynann-mograph` |
| Cerita atau cara kerja benda dalam 3D | `voynann-motion` |
| Teks bergerak, kartu harga, langkah order | `hyperframes` |
| Gambar feed, carousel, story | `node konten/buat.js` |

Lampirkan `konten/merek/voynann-brand.json` dan `konten/merek/logo.png` supaya warna, nama, dan logo selalu sama di setiap video.

## Ritme mingguan yang realistis untuk satu orang

- **3 video pendek** (diunggah ke TikTok, Reels, dan Shorts sekaligus), dari 3 pilar berbeda.
- **2 gambar atau carousel** di Instagram.
- **Story harian** dari templat `hasil/story-02-templat-kosong.png`.
- **Minggu malam:** evaluasi 15 menit.

Ritme yang bisa dijaga selama tiga bulan lebih berharga daripada sepuluh video di minggu pertama lalu berhenti.

## Aturan yang dijaga skill (dan alasannya)

| Aturan | Alasannya |
|---|---|
| Tanpa "resmi", "termurah", "100%", "anti-banned", "seumur hidup" | Tidak bisa dibuktikan; memicu laporan dan komplain |
| Tanpa giveaway "tag 3 teman", tanpa undian | Melanggar aturan platform; undian butuh izin Kemensos |
| Tanpa ejaan samaran (N3tflix) | Platform menilai barangnya, bukan ejaannya; malah terlihat menghindar |
| Maksimal 5 hashtag, tanpa #fyp | Instagram dan TikTok membatasi 5; #fyp tidak membantu pencarian |
| Tautan diarahkan ke bio | Tautan di caption tidak bisa diklik; tautan bio TikTok butuh 1.000 follower atau akun bisnis terverifikasi |
| Satu CTA per video | Ajakan yang bertumpuk membuat penonton tidak melakukan apa pun |
| Nyalakan penanda "Your brand" di TikTok untuk video jualan | Konten komersial tanpa penanda bisa dikeluarkan dari For You |

## Batas yang perlu kamu tahu

- Skill memeriksa klaim dan kemasan; skill tidak bisa membuat produk yang dilarang suatu platform menjadi boleh di platform itu.
- Angka follower tidak bisa dijanjikan. Yang diukur tiap minggu: jumlah unggahan, rata-rata durasi tonton, kunjungan profil, klik, dan pesanan.
- Aturan platform berubah. Catatan di skill diperiksa 19 Desember 2026; kalau aplikasi menunjukkan hal lain, ikuti aplikasi dan minta Claude memperbarui catatannya.
