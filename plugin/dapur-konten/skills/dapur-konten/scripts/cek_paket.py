#!/usr/bin/env python3
"""Pemeriksaan mekanis untuk Paket Konten (paket.md).

Hanya memeriksa hal yang bisa dihitung mesin: panjang, jumlah, dan kata berisiko.
Mutu ide, kekuatan hook, dan kejujuran klaim tetap dinilai lewat references/kritik.md.

  python3 cek_paket.py paket.md    keluar 1 bila ada GALAT
  python3 cek_paket.py --uji       uji diri
"""
import re
import sys

# Batas platform. Sumber dan tanggal verifikasi tiap angka ada di references/sumber.md;
# ubah di sini bila platform mengubah aturannya.
BATAS = {
    "tiktok": {"hashtag": 5, "caption": 4000},
    "instagram": {"hashtag": 5, "caption": 2200},
    "youtube": {"hashtag": 60, "judul": 100, "deskripsi": 5000},  # di atas 60, semua hashtag diabaikan
}
YT_HASHTAG_TAMPIL = 3  # YouTube hanya menampilkan 3 hashtag di dekat judul
JUDUL_TERLIHAT = 60  # di atas ini judul YouTube biasanya terpotong di layar ponsel
KATA_PER_DETIK = (1.8, 2.7)  # laju VO bahasa Indonesia yang masih nyaman didengar

MEREK = {
    "netflix", "spotify", "youtube", "canva", "capcut", "chatgpt", "disney", "vidio",
    "iqiyi", "wetv", "viu", "hbo", "prime", "duolingo", "grammarly", "microsoft",
    "office", "zoom", "gemini", "meitu", "picsart", "scribd", "apple", "telegram",
}
LEET = str.maketrans("013457@$", "oieastas")

# (pola, tingkat, pesan). Dicocokkan tanpa membedakan huruf besar-kecil.
POLA = [
    (r"\b(resmi|official|legal|berlisensi)\b", "GALAT",
     "klaim resmi/legal: hapus, kecuali ada bukti tertulis yang bisa ditunjukkan"),
    (r"\b(termurah|paling murah|terbaik|paling terpercaya|nomor ?1|no\.? ?1)\b|se-?indonesia", "GALAT",
     "superlatif tanpa bukti: ganti dengan fakta yang bisa dicek (harga, waktu, angka)"),
    (r"100 ?%|\bdijamin\b|anti[- ]?banned|tanpa risiko|seumur hidup|selamanya|\bpermanen\b", "GALAT",
     "janji mutlak: tulis syarat garansi yang sebenarnya"),
    (r"\b(undian|diundi)\b", "GALAT",
     "undian berhadiah butuh izin Kemensos: ganti dengan hadiah berdasarkan penilaian, atau hapus"),
    (r"tag \d* ?(teman|temen|orang)|follow\b.{0,40}\b(menang|hadiah|gratis)"
     r"|(like|komen|share)\b.{0,40}\b(menang|hadiah|gratis)", "GALAT",
     "umpan interaksi (tukar hadiah dengan tag/like/follow): melanggar aturan platform"),
    (r"selama (persediaan|stok) masih ada", "GALAT",
     "frasa dilarang Etika Pariwara Indonesia 1.24"),
    (r"(promo|diskon|harga)\b.{0,40}\bhari ini\b|stok tinggal \d+|tinggal \d+ (slot|akun)", "PERINGATAN",
     "urgensi: hanya boleh bila benar dan tanggal/jumlahnya bisa dibuktikan"),
    (r"\d{1,3}(\.\d{3})+\+? ?(pelanggan|pembeli|pengguna)|ribuan (pelanggan|pembeli)", "PERINGATAN",
     "angka pelanggan: harus sama dengan data pesanan yang sebenarnya"),
    (r"\b(giveaway|gratis)\b", "PERINGATAN",
     "'gratis'/'giveaway': pastikan tanpa biaya tersembunyi dan bukan undian"),
]
SAPAAN = r"^\W*(halo|hai|hi|hey|assalamu|kenalin|perkenalkan|selamat datang|welcome|jadi gini|oke guys)\b"
AJAKAN = {
    "ikuti": r"\b(follow|ikuti)\b",
    "suka": r"\b(like)\b",
    "komentar": r"\b(komen|komentar|comment)\b",
    "bagikan": r"\b(share|bagikan|kirim ke)\b",
    "simpan": r"\b(save|simpan)\b",
    "tautan": r"link di bio|klik link|kunjungi",
    "chat": r"\b(chat|whatsapp|wa admin|dm)\b",
}
TAGAR_HAMPA = {"#fyp", "#fypシ", "#viral", "#foryou", "#foryoupage", "#xyzbca", "#trending",
               "#masukberanda", "#berandatiktok", "#fypage", "#explore"}


def bagian(teks):
    """Pecah paket menjadi {judul bagian huruf kecil: isi}; '' adalah kepala dokumen."""
    hasil, nama = {"": []}, ""
    for baris in teks.splitlines():
        m = re.match(r"^##\s+(.*)", baris)
        if m:
            nama = m.group(1).strip().lower()
            hasil[nama] = []
        else:
            hasil[nama].append(baris)
    return {k: "\n".join(v).strip() for k, v in hasil.items()}


LABEL = ("Tanggal|Pilar|Format|Durasi target|Tujuan|Satu pesan|CTA|Judul|Caption|Deskripsi|Hashtag|"
         "Teks sampul|Alt text|Komentar tersemat")


def isian(isi, label):
    """Ambil nilai 'Label: ...' (boleh diawali '- ' atau '**') sampai label berikutnya atau akhir bagian."""
    awal = r"^[-*\s]*"
    m = re.search(rf"{awal}{label}\**\s*:\**[ \t]*(.*?)(?={awal}(?:{LABEL})\**\s*:|\Z)", isi, re.S | re.M | re.I)
    return m.group(1).strip() if m else ""


def platform(nama):
    if "tiktok" in nama:
        return "tiktok"
    if "youtube" in nama or "shorts" in nama:
        return "youtube"
    if "instagram" in nama or "reels" in nama or nama.startswith("ig"):
        return "instagram"
    return None


def periksa(teks):
    temuan = []

    def catat(tingkat, pesan):
        temuan.append((tingkat, pesan))

    b = bagian(teks)

    # 1. Kata berisiko di seluruh paket, kecuali tabel "Catatan klaim" (di sana klaim memang dikutip).
    terbit = "\n".join(isi for nama, isi in b.items() if "klaim" not in nama)
    for pola, tingkat, pesan in POLA:
        kena = sorted({m.group(0).lower() for m in re.finditer(pola, terbit, re.I)})
        if kena:
            catat(tingkat, ", ".join(f'"{k}"' for k in kena) + f" — {pesan}")
    for token in set(re.findall(r"[A-Za-z0-9@$]{3,}", terbit)):
        asli = token.lower()
        if asli.translate(LEET) in MEREK and asli not in MEREK:
            catat("GALAT", f"\"{token}\" — ejaan samaran untuk mengakali deteksi: tulis nama aslinya atau jangan sebut")

    cek = re.findall(r"\[cek:[^\]\n]*\]", terbit, re.I)
    if cek:
        catat("GALAT", f"{len(cek)} fakta belum dipastikan, misalnya {cek[0]}: pastikan ke pemilik lalu ganti, jangan terbitkan dengan tanda ini")
    kosong = [k for k in re.findall(r"\[[^\]\n]{2,}\]", terbit) if not k.lower().startswith("[cek:")]
    if kosong:
        catat("GALAT", f"{len(kosong)} isian templat belum diisi, misalnya {kosong[0]}")

    # 2. Kepala: satu pesan, satu ajakan, durasi.
    kepala = b.get("", "")
    for label in ("Satu pesan", "CTA"):
        if not isian(kepala, label):
            catat("PERINGATAN", f"isian '{label}' di kepala paket kosong")
    m = re.search(r"durasi[^:\n]*:\s*\**\s*(\d+)", kepala, re.I)
    durasi = int(m.group(1)) if m else None

    # 3. VO: pembuka dan laju.
    vo = next((isi for nama, isi in b.items() if nama.startswith("vo")), "")
    if vo:
        if re.search(SAPAAN, vo, re.I):
            catat("PERINGATAN", "VO dibuka dengan sapaan/perkenalan: detik pertama harus langsung ke inti")
        kata = len(re.findall(r"\w+", vo))
        if durasi:
            laju = kata / durasi
            if laju > KATA_PER_DETIK[1]:
                catat("GALAT", f"VO {kata} kata untuk {durasi} dtk ({laju:.1f} kata/dtk): terlalu padat, "
                               f"pangkas ke sekitar {int(durasi * 2.3)} kata")
            elif laju < KATA_PER_DETIK[0]:
                catat("PERINGATAN", f"VO {kata} kata untuk {durasi} dtk ({laju:.1f} kata/dtk): banyak jeda, "
                                    f"pastikan layar tetap bergerak")
        ajakan = [n for n, pola in AJAKAN.items() if re.search(pola, vo, re.I)]
        if len(ajakan) > 1:
            catat("PERINGATAN", f"VO memuat {len(ajakan)} ajakan ({', '.join(ajakan)}): pilih satu")
    elif durasi:
        catat("PERINGATAN", "bagian 'VO' tidak ada: laju bicara tidak bisa dihitung")

    # 4. Kemasan per platform.
    for nama, isi in b.items():
        p = platform(nama)
        if not p:
            continue
        batas = BATAS[p]
        tagar = re.findall(r"#[^\s#]+", isi)
        if len(tagar) > batas["hashtag"]:
            catat("GALAT", f"{nama}: {len(tagar)} hashtag, batas {batas['hashtag']}")
        if p == "youtube" and YT_HASHTAG_TAMPIL < len(tagar) <= batas["hashtag"]:
            catat("PERINGATAN", f"{nama}: {len(tagar)} hashtag, hanya {YT_HASHTAG_TAMPIL} yang tampil")
        hampa = [t for t in tagar if t.lower() in TAGAR_HAMPA]
        if hampa:
            catat("PERINGATAN", f"{nama}: hashtag hampa {' '.join(hampa)} tidak membantu pencarian")
        caption = isian(isi, "Caption")
        if "caption" in batas and len(caption) > batas["caption"]:
            catat("GALAT", f"{nama}: caption {len(caption)} karakter, batas {batas['caption']}")
        if p != "youtube" and re.search(r"https?://|wa\.me/|\bwww\.", caption):
            catat("PERINGATAN", f"{nama}: tautan di caption tidak bisa diklik; arahkan ke tautan di bio")
        if p == "youtube":
            judul = isian(isi, "Judul")
            if not judul:
                catat("PERINGATAN", f"{nama}: 'Judul' kosong")
            elif len(judul) > batas["judul"]:
                catat("GALAT", f"{nama}: judul {len(judul)} karakter, batas {batas['judul']}")
            elif len(judul) > JUDUL_TERLIHAT:
                catat("PERINGATAN", f"{nama}: judul {len(judul)} karakter, kata kunci harus ada di "
                                    f"{JUDUL_TERLIHAT} karakter pertama")
            if len(isian(isi, "Deskripsi")) > batas["deskripsi"]:
                catat("GALAT", f"{nama}: deskripsi melebihi {batas['deskripsi']} karakter")
    return temuan


def uji():
    buruk = """# Paket Konten: promo
- Durasi target: 30 dtk
## VO
Halo guys! Kenalin, kita toko paling terpercaya dan termurah se-Indonesia. Ada N3tflix dan Sp0tify,
semua 100% legal dan resmi, dijamin anti-banned, garansi seumur hidup. Sudah dipercaya 10.000 pelanggan.
Promo cuma hari ini, stok tinggal 3! Yuk like, komen, share, follow, tag 3 teman kamu, klik link di bio.
Yang beruntung diundi dapat akun gratis selama persediaan masih ada. Kata tambahan supaya naskah ini jelas terlalu panjang untuk tiga
puluh detik dan pemeriksa laju bicara ikut menyala saat diuji bersama pola lain di atas tadi ya.
## TikTok
Caption: Promo! Order: wa.me/6281234567890
Hashtag: #fyp #viral #a #b #c #d #e
## YouTube Shorts
Judul: """ + "x" * 101 + "\n"
    pesan = "\n".join(f"{t}: {p}" for t, p in periksa(buruk))
    for harus in ("resmi", "termurah", "100%", "diundi", "tag 3 teman", "N3tflix", "Sp0tify", "stok tinggal 3",
                  "10.000 pelanggan", "persediaan", "sapaan", "terlalu padat", "ajakan", "7 hashtag", "hampa", "tautan",
                  "judul 101", "Satu pesan"):
        assert harus in pesan, f"tidak tertangkap: {harus}\n{pesan}"

    baik = """# Paket Konten: garansi
- Durasi target: 30 dtk
- Satu pesan: akun bermasalah diganti selama masa garansi
- CTA: simpan video ini
## VO
Akun premium kamu tiba-tiba keluar sendiri? Di sini itu bukan akhir cerita. Selama masa garansi, kirim nomor
invoice ke admin, kami cek, lalu akunnya diganti. Kalau tidak bisa diganti, sisa masa pakainya dihitung dan
dananya dikembalikan sesuai aturan refund di halaman toko. Jadi sebelum beli di mana pun, tanya dulu
garansinya tertulis atau tidak. Simpan video ini supaya gampang dicari.
## TikTok
Caption: Akun premium bermasalah? Begini cara kerja garansi kami.
Hashtag: #akunpremium #garansi #tipsbelanjaonline
## Instagram Reels
Caption: Garansi itu harus tertulis.
Hashtag: #akunpremium #garansi
## YouTube Shorts
Hashtag: #akunpremium #garansi
Judul: Akun premium bermasalah? Begini garansinya
Deskripsi: Cara kerja garansi dan refund.
## Catatan klaim
| Klaim | Bukti |
| diganti selama garansi | halaman syarat; bukan janji "100%" |
"""
    assert periksa(baik) == [], periksa(baik)
    assert "belum diisi" in str(periksa(baik.replace("simpan video ini\n", "[satu ajakan]\n")))
    assert "belum dipastikan" in str(periksa(baik.replace("Selama masa garansi", "Selama [cek: masa garansi]")))
    assert "belum diisi" not in str(periksa(baik.replace("Selama masa garansi", "Selama [cek: masa garansi]")))
    print("uji diri lulus")


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    if sys.argv[1] == "--uji":
        return uji()
    with open(sys.argv[1], encoding="utf-8") as f:
        temuan = periksa(f.read())
    for tingkat, pesan in temuan:
        print(f"{tingkat}: {pesan}")
    galat = sum(t == "GALAT" for t, _ in temuan)
    print(f"\n{galat} galat, {len(temuan) - galat} peringatan. "
          "Lolos di sini belum berarti layak terbit: lanjutkan ke references/kritik.md.")
    sys.exit(1 if galat else 0)


if __name__ == "__main__":
    main()
