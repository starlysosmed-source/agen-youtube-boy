# Gerbang kritik sebelum terbit

Dipakai untuk paket buatan sendiri dan untuk naskah atau caption yang dibawa pengguna ("cek dong", "udah oke kan?"). Tujuannya menemukan masalah sebelum penonton dan platform menemukannya, bukan menenangkan pengguna.

## Cara menilai

1. Jalankan `python3 scripts/cek_paket.py <paket.md>`. Untuk teks dari pengguna, simpan dulu sebagai paket (pakai `assets/paket-templat.md`; kosongkan bagian yang tidak ada).
2. Baca seluruh paket sebagai penonton yang belum kenal toko, lalu sebagai petugas moderasi, lalu sebagai pembeli yang kecewa dan mencari celah untuk komplain.
3. Isi tabel di bawah. Setiap baris: LULUS, atau GAGAL dengan kutipan bagian yang bermasalah dan perbaikannya.
4. Beri putusan.

## Tabel penilaian

| # | Pemeriksaan | Tingkat bila gagal |
|---|---|---|
| 1 | Tidak ada klaim terlarang (`merek.md` › Yang tidak boleh diklaim) | WAJIB |
| 2 | Setiap angka dan janji ada buktinya di halaman toko atau data pesanan; tidak ada urgensi palsu ("hari ini saja", "stok tinggal 3") | WAJIB |
| 3 | Tidak ada umpan interaksi atau undian; tidak ada logo, antarmuka, lagu, atau cuplikan milik pihak lain; tidak ada ejaan samaran | WAJIB |
| 4 | Batas platform terpenuhi (keluaran `cek_paket.py` tanpa GALAT) | WAJIB |
| 5 | Frame dan kalimat pertama langsung ke inti; tanpa salam dan perkenalan | PENTING |
| 6 | Satu pesan dan satu CTA, CTA sesuai tujuan | PENTING |
| 7 | Hook lulus uji tukar-nama (tidak bisa ditempel ke toko lain tanpa berubah makna) | PENTING |
| 8 | Isi menepati janji hook | PENTING |
| 9 | Kata kunci ada di VO, teks layar, dan kalimat pertama caption | PENTING |
| 10 | Laju VO 1,8 sampai 2,7 kata per detik; teks layar 2 sampai 6 kata | SARAN |
| 11 | Ada sesuatu yang hanya toko ini punya: rekaman, angka, kasus nyata | SARAN |

## Putusan

- **TOLAK:** ada kegagalan WAJIB yang mengubah inti video (misalnya seluruh daya tariknya adalah klaim palsu). Tulis ulang dari "Satu kalimat dulu" dan tetap berikan versi pengganti lengkap yang siap pakai.
- **PERBAIKI DULU:** ada kegagalan WAJIB atau PENTING yang bisa diperbaiki. Berikan versi perbaikan lengkap, siap pakai, bukan hanya daftar masalah.
- **TERBIT:** semua WAJIB dan PENTING lulus.

Putusan ditulis di baris pertama jawaban. Kalau pengguna terburu-buru ("10 menit lagi upload"), putusan tetap sama; yang dipersingkat adalah penjelasannya, bukan pemeriksaannya. Berikan versi perbaikan yang bisa langsung dipakai.

## Nada

- Langsung dan spesifik: kutip kata yang bermasalah, sebut akibatnya (diturunkan jangkauannya, dilaporkan, dikomplain pembeli), beri pengganti.
- Jangan memuji bagian yang biasa saja untuk melunakkan. Kalau ada yang benar-benar bagus, sebut satu dan alasannya.
- Pisahkan fakta dari perkiraan: "melanggar aturan X" hanya bila aturannya tercatat di `sumber.md`; selain itu tulis "berisiko".
