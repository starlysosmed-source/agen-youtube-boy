---
name: hyperframes-standards
description: Gunakan saat menulis naskah, menyusun adegan, atau memeriksa komposisi video yang akan dibuat dengan HyperFrames (HTML yang dirender menjadi video, buatan HeyGen), termasuk saat pengguna menyebut Hyperframes, hyperframes.studio, npx hyperframes, data-start, window.__timelines, atau meminta video dari HTML.
---

# Standar naskah dan komposisi HyperFrames

## Untuk apa skill ini

Skill ini mengantar orang ke potongan pertama yang ingin terus ia sunting: kira-kira 80% film, sisanya diselesaikan di editor. Dua tugasnya:

1. Membantu orang mengatakan apa yang ia mau.
2. Menjaga hasil tetap beragam: jangan semua video memakai pola yang sama.

## Sumber kebenaran

Kontrak render lengkap ada di skill resmi `/hyperframes` buatan HeyGen (beserta `/hyperframes-cli`, `/hyperframes-registry`, `/media-use`). Kalau skill itu terpasang, baca dulu; skill ini hanya standar ringkas dan format naskah. Kalau belum terpasang: `npx skills add heygen-com/hyperframes` (pilih "Core Skills") atau `npx hyperframes skills update`. HyperFrames butuh Node.js 22.19+ dan FFmpeg.

Bila isi skill ini bertentangan dengan skill resmi, dokumentasi di hyperframes.heygen.com, atau keluaran `npx hyperframes check`, yang resmi yang benar: katakan itu ke pengguna dan ikuti yang resmi.

## Urutan kerja

1. **Tanyakan yang belum jelas**, satu pesan saja: untuk platform apa (menentukan rasio), berapa detik, apa satu pesan utamanya, dan bahan apa yang sudah ada (VO, rekaman, logo, warna merek).
2. **Tulis naskah sebagai tabel beat** (format di bawah). Kalau video akan diterbitkan ke media sosial dan skill `dapur-konten` tersedia, hook, CTA, dan kemasannya mengikuti skill itu.
3. **Petakan beat ke adegan.** Satu beat menjadi satu adegan dengan `data-start` dan `data-duration` dari tabel.
4. **Mulai dari kerangka resmi.** `npx hyperframes init <nama> --example blank --non-interactive`, lalu isi `index.html`.
5. **Periksa, pratinjau, baru render.** `npm run check` harus berakhir "Check passed" dan setiap peringatan dibaca, lalu `npx hyperframes preview` bila ada layar (di lingkungan tanpa layar, ambil frame dari hasil render dengan `ffmpeg -ss <detik> -i <mp4> -frames:v 1 frame.png`). Render final (`npm run render`, hasil di `renders/`) setelah pratinjau disetujui.
6. **Serahkan proyek yang bisa disunting**, bukan hanya MP4: sebutkan folder proyek dan bagian mana yang paling mungkin ingin diubah.

## Format naskah: waktu terstruktur

| # | Mulai (dtk) | Durasi (dtk) | Ucapan/VO | Teks di layar | Visual dan gerak | Suara |
|---|---|---|---|---|---|---|
| 1 | 0 | 2 | Akun kamu keluar sendiri? | KELUAR SENDIRI? | Layar login berguncang, lalu berhenti | Bunyi notifikasi |
| 2 | 2 | 3 | ... | ... | ... | ... |

Aturan tabel:

- Mulai beat berikutnya = mulai + durasi beat sebelumnya. Tidak ada celah dan tidak ada tumpang tindih.
- Jumlah seluruh durasi = durasi total video.
- Satu gagasan per beat. Kalau satu baris butuh dua kalimat panjang, pecah menjadi dua beat.
- Kalau ada VO sungguhan, durasi beat diambil dari audio (ukur dengan `ffprobe` atau transkrip berwaktu), bukan ditebak dari jumlah kata.
- Teks di layar adalah ringkasan 2 sampai 6 kata, bukan salinan VO.

## Kontrak komposisi

Diringkas dari dokumentasi resmi (README dan halaman Compositions, Data attributes, serta panduan impor Claude Design), dibaca Desember 2026.

```html
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=1080, height=1920" />
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.15.0/dist/gsap.min.js"></script>
    <style>
      :root { --ground: #f6fafd; --ink: #0b2239; --accent: #8ecdf7; --font-display: sans-serif; }
      * { margin: 0; padding: 0; box-sizing: border-box; }
      html, body { width: 1080px; height: 1920px; overflow: hidden; background: var(--ground); }
      .clip { position: absolute; inset: 0; display: grid; place-items: center; color: var(--ink); font-family: var(--font-display); }
    </style>
  </head>
  <body>
    <div id="root" data-composition-id="main" data-start="0" data-duration="5"
         data-width="1080" data-height="1920">
      <section id="adegan-1" class="clip" data-start="0" data-duration="2" data-track-index="0"><h1>Keluar sendiri?</h1></section>
      <section id="adegan-2" class="clip" data-start="2" data-duration="3" data-track-index="0"><h1>Cek masa garansinya</h1></section>
    </div>
    <script>
      const tl = gsap.timeline({ paused: true });
      tl.from("#adegan-1 h1", { scale: 1.08, duration: 0.5 }, 0); // frame 0 sudah berisi judul
      tl.from("#adegan-2 h1", { opacity: 0, scale: 0.9, duration: 0.5 }, 2);
      window.__timelines = window.__timelines || {};
      window.__timelines["main"] = tl;
    </script>
  </body>
</html>
```

Contoh ini lolos `npx hyperframes check` dan dirender menjadi MP4 1080×1920, 30 fps, 5 detik dengan HyperFrames 0.10.52 (19 Desember 2026).

- **Akar komposisi** memuat `data-composition-id`, `data-width`, `data-height`, dan `data-duration` berupa angka.
- **Tiap elemen berwaktu** memuat `data-start` dan `data-duration`. `data-track-index` hanya menentukan jalur di editor; render mengabaikannya. Kelas `.clip` memberi adegan kotak satu frame penuh.
- **Adegan bersambung** dari awal sampai akhir tanpa celah. Kalau satu `data-duration` diubah, geser `data-start` adegan sesudahnya dan perbarui `data-duration` di akar.
- **Animasi harus bisa di-seek**: timeline GSAP dibuat `paused`, dibangun sinkron saat halaman dimuat, dan didaftarkan dengan kunci yang sama dengan id komposisi (`window.__timelines["main"] = tl`). Render tidak memutar apa pun secara waktu nyata; ia melompat ke tiap frame.
- **Frame pertama tidak boleh kosong.** Frame 0 menjadi thumbnail di pemutar media sosial; judul atau gambar kunci harus sudah tampil di detik 0, jangan masuk dari layar kosong (pemeriksa resmi memberi peringatan `first_frame_empty`).
- **Default 30 frame per detik.** Transisi paling pendek 0,3 detik; yang nyaman 0,5 detik.
- **Zona aman:** isi di dalam kotak 90% frame, teks penting dan caption di dalam kotak 80%.

Yang membuat render salah atau kosong, dan penggantinya:

| Jangan | Pakai |
|---|---|
| `setInterval`, `setTimeout` | tween di timeline dan `onUpdate` |
| `repeat: -1` tanpa `data-duration` di akar | `data-duration` akar yang terbatas, atau jumlah ulang yang dihitung dari durasi |
| `stagger: { from: "random" }` | `from: "start"`, `"center"`, atau `"end"` |
| timeline yang dibangun secara async | bangun sinkron saat halaman dimuat |

Patokan ukuran dari panduan resmi:

| Jenis | Ukuran | Durasi | Jumlah adegan |
|---|---|---|---|
| Reel sosial | 1080×1920 (9:16) | 10 sampai 15 dtk | 5 sampai 7 |
| Teaser peluncuran, reel angka | 1920×1080 (16:9) | 8 sampai 25 dtk | 5 sampai 10 |
| Penjelasan produk | 1920×1080 (16:9) | 30 sampai 60 dtk | 10 sampai 18 |
| Judul sinematik | 1920×1080 (16:9) | 45 sampai 90 dtk | 7 sampai 12 |

## Bangun untuk disunting

- **Tata letak bersih:** satu adegan satu blok HTML dengan `id` yang bermakna (`adegan-harga`, bukan `div7`). Warna dan font lewat variabel CSS di satu tempat. Aset di folder `assets/`.
- **Teks tetap teks**, bukan gambar, supaya orang bisa mengganti satu kata tanpa membangun ulang.
- **Caption dinamis:** dibuat dari data waktu per kata (transkrip berwaktu), bukan diketik manual per adegan. Ganti VO, caption ikut.
- **Waktu naskah terstruktur:** angka `data-start` dan `data-duration` sama persis dengan tabel beat, sehingga mengubah naskah berarti mengubah satu baris.

## Menjaga keberagaman

- Sebelum membangun, tulis dua atau tiga arah visual yang benar-benar berbeda (bukan satu arah dengan tiga warna), pilih satu, dan sebutkan alasannya dalam satu kalimat.
- Jangan mengulang pembuka, transisi, dan susunan adegan yang sama dengan video terakhir di proyek ini. Lihat dulu apa yang sudah dibuat.
- Bentuk mengikuti isi: angka menjadi grafik atau hitungan, proses menjadi langkah, perbandingan menjadi dua sisi. Latar yang sama dengan teks yang berganti bukan adegan baru.

## Kesalahan umum

| Gejala | Penyebab | Perbaikan |
|---|---|---|
| Video kosong atau diam | timeline tidak didaftarkan atau kuncinya beda dengan id komposisi | `window.__timelines["<id>"] = tl` |
| Animasi beda tiap render | ada acak atau waktu nyata | lihat tabel larangan di atas |
| Layar hitam sesaat di antara adegan | ada celah antara `data-start + data-duration` dan adegan berikutnya | rapatkan angka |
| Peringatan `first_frame_empty` | animasi pembuka berangkat dari `opacity: 0` | mulai dari keadaan yang sudah terlihat (skala, geser kecil) |
| Teks terpotong di ponsel | keluar dari zona aman 80% | geser ke dalam |
| Orang tidak bisa menyunting hasilnya | teks jadi gambar, id tidak bermakna | ikuti "Bangun untuk disunting" |
