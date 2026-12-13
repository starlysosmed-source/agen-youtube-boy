# Toko Produk Digital (tahap 1) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Toko produk digital siap unggah ke shared hosting: beli tanpa daftar, bayar, stok terkirim otomatis, invoice ber-PIN, panel admin.

**Architecture:** PHP polos dengan satu front controller (`toko/public/index.php`) yang memetakan URL ke fungsi handler; logika pesanan di satu modul yang diuji langsung terhadap MariaDB; tampilan berupa templat PHP dan satu berkas CSS. Pembayaran dan notifikasi lewat fungsi "penghubung" yang dipilih dari pengaturan.

**Tech Stack:** PHP 8.1+, PDO MySQL, MySQL 5.7+/MariaDB 10.4+. Tanpa Composer, Node, atau framework.

**Spec:** `docs/superpowers/specs/2026-12-13-toko-produk-digital-design.md`

## Global Constraints

- Semua kode di `toko/`. `index.html` dan `privacy.html` di akar repo tidak disentuh.
- Nominal Rupiah selalu bilangan bulat. Harga dikunci ke pesanan saat checkout.
- Semua keluaran HTML lewat `e()`; semua query memakai parameter; semua formulir POST memakai token CSRF.
- Nama toko, tagline, logo, warna = pengaturan. Tidak ada nama/teks/gambar warungrebahan.com. Tidak ada klaim "resmi/legal/official".
- Tidak ada Jaspay, member, saldo, API reseller, top up game.
- Pesanan kedaluwarsa bawaan 30 menit; PIN 6 angka, 5 kali salah → terkunci 15 menit.
- Nomor invoice: awalan + `YYYYMMDD` + 6 karakter acak (huruf besar/angka).

## Review Focus

1. Dua pembeli checkout unit stok terakhir bersamaan → hanya satu yang dapat; yang lain mendapat pesan stok habis. (Task 2)
2. Notifikasi lunas datang dua kali, atau datang setelah pesanan kedaluwarsa → tidak kirim dobel; yang terlambat masuk status `review`. (Task 2)
3. Notifikasi lunas dengan nominal berbeda atau tanda tangan salah → ditolak, pesanan tetap `pending`. (Task 3)
4. Nomor WhatsApp ditulis `0812…`, `+62 812…`, atau `62812…` → disimpan seragam `62812…`; masukan bukan nomor ditolak. (Task 2)
5. Jumlah beli 0, negatif, atau melebihi stok; varian nonaktif → ditolak dengan pesan jelas. (Task 2)

---

### Task 1: Kerangka, skema, dan alat uji

**Files:** Create `toko/schema.sql`, `toko/config.sample.php`, `toko/src/db.php`, `toko/src/helpers.php`, `toko/public/index.php`, `toko/public/.htaccess`, `toko/install.php`, `toko/tests/run.php`, `toko/.gitignore`.

**Produces:**
- `db(): PDO`, `q(string $sql, array $p = []): PDOStatement`, `tx(callable $fn): mixed`
- `e(?string): string`, `rupiah(int): string`, `setting(string $k, ?string $default = null): ?string`, `set_setting(string $k, string $v): void`, `csrf_token(): string`, `csrf_check(): void`, `view(string $name, array $data = []): void`, `redirect(string $path): never`, `throttle_hit(string $key, int $max, int $seconds): bool`
- Tabel: `settings, admins, categories, products, variants, stock_items, orders, reviews, articles, faqs, throttle`
- `php toko/tests/run.php` menjalankan semua `test_*` terhadap database uji dan keluar non-nol bila ada yang gagal.

- [ ] Tulis `tests/run.php` dengan satu uji `test_schema_loads` (skema terpasang, `setting('store_name')` mengembalikan nilai bawaan). Jalankan → gagal.
- [ ] Tulis skema, db, helpers, config contoh. Jalankan → lulus.
- [ ] Tulis front controller dengan tabel rute dan halaman 404. `curl` ke server bawaan PHP mengembalikan 200 untuk `/` dan 404 untuk `/tidak-ada`.
- [ ] Commit.

### Task 2: Inti pesanan

**Files:** Create `toko/src/orders.php`. Test: `toko/tests/run.php`.

**Produces:**
- `normalize_wa(string): ?string`
- `create_order(int $variantId, int $qty, string $wa, ?string $email, ?string $note): array` → `['number'=>…, 'pin'=>…]`; melempar `DomainException` berpesan Indonesia bila ditolak.
- `expire_orders(): int`
- `mark_paid(string $number, int $amount, string $ref): string` → `'delivered' | 'paid' | 'already' | 'review' | 'mismatch'`
- `order_items(int $orderId): array`, `verify_pin(array $order, string $pin): bool`, `reset_pin(int $orderId): string`
- `refund_estimate(int $price, int $qty, int $warrantyDays, int $usedDays, int $feeUnder, int $feeOver): int`
- `deliver_manual(int $orderId, string $content): void`, `replace_unit(int $orderId, int $itemId, ?string $manual): void`, `refund_order(int $orderId, int $amount, string $note): void`

- [ ] Uji (tulis dulu, lihat gagal): `normalize_wa('0812-3456-7890') === '6281234567890'`, `'+62 812 3456 7890'` sama, `'abc'` → `null`; checkout mengunci unit dan stok tersedia berkurang; qty 0 / melebihi stok / varian nonaktif → `DomainException`; stok 1 dengan dua checkout → yang kedua ditolak; `expire_orders()` mengembalikan unit; `mark_paid` nominal benar → `'delivered'` dan unit `sold`; panggilan kedua → `'already'` dan jumlah unit tetap; nominal salah → `'mismatch'`; setelah kedaluwarsa → `'review'`; PIN salah 5 kali mengunci walau PIN benar sesudahnya; `refund_estimate(50000,1,30,6,10,20) === 36000`; `refund_estimate(50000,1,30,10,10,20) === 26600`; terpakai ≥ garansi → `0`.
- [ ] Implementasi. Penguncian stok: `SELECT … WHERE variant_id=? AND status='available' ORDER BY id LIMIT ? FOR UPDATE` di dalam `tx()`.
- [ ] Jalankan → lulus. Commit.

### Task 3: Penghubung pembayaran dan notifikasi

**Files:** Create `toko/src/payment.php`, `toko/src/notify.php`. Modify `toko/public/index.php` (rute `POST /webhook/bayar`, `POST /invoice/{no}/simulasi`).

**Produces:**
- `payment_begin(array $order): array` → `['fee'=>int,'unique_code'=>int,'qr'=>string,'ref'=>string]`
- `payment_verify_webhook(string $rawBody, array $headers): ?array` → `['number'=>…, 'amount'=>…, 'ref'=>…]` atau `null`
- `notify_order(array $order, string $event, ?string $pin = null): void` (`event`: `created|paid|delivered`)

- [ ] Uji: webhook dengan HMAC-SHA256 benar (rahasia dari pengaturan `payment_secret`) → array; tanda tangan salah → `null`; penghubung simulasi menolak bila pengaturan `payment_driver` bukan `simulasi`; `notify_order` dengan penghubung `log` menulis satu baris dan tidak memuat isi unit stok.
- [ ] Implementasi penghubung `simulasi` dan `webhook` generik; notifikasi `log` dan `mail`. Kerangka WhatsApp gateway: satu fungsi yang mengirim POST ke URL dari pengaturan.
- [ ] Jalankan → lulus. Commit.

### Task 4: Halaman pembeli

**Files:** Create `toko/src/shop.php`, `toko/views/*.php` (layout, beranda, katalog, produk, checkout, invoice, cek-invoice, cek-refund, halaman, artikel, leaderboard), `toko/public/assets/app.js`.

**Consumes:** semua dari Task 1–3.

- [ ] Uji HTTP (dalam `tests/run.php`, lewat server bawaan PHP): `/`, `/produk`, `/produk/{slug}`, `/beli/{id}`, `/cek-invoice`, `/cek-refund`, `/cara-order`, `/faq`, `/kontak`, `/syarat`, `/privasi`, `/artikel`, `/leaderboard` → 200; POST checkout tanpa token CSRF → 400; alur penuh: checkout → halaman invoice `pending` → simulasi bayar → PIN salah tidak menampilkan isi unit → PIN benar menampilkannya → kirim ulasan → ulasan belum tampil sebelum disetujui.
- [ ] Implementasi. Katalog: pencarian `q`, `kategori`, `urut` (`rekomendasi|termurah|termahal|diskon|terlaris|az`).
- [ ] Jalankan → lulus. Commit.

### Task 5: Panel admin

**Files:** Create `toko/src/admin.php`, `toko/views/admin/*.php`.

- [ ] Uji HTTP: `/admin` tanpa sesi → alihkan ke `/admin/masuk`; password salah 6 kali → ditolak walau password benar; setelah masuk: buat kategori, produk, varian, tempel 3 baris stok → stok tersedia 3; tandai lunas manual → terkirim; ganti unit → unit lama `replaced`; refund → status `refunded` dan unit tidak kembali tersedia; setujui ulasan → tampil di beranda; simpan pengaturan nama toko → judul beranda berubah.
- [ ] Implementasi, termasuk unggah gambar (hanya jpg/png/webp, maks 2 MB, nama berkas dibuat ulang).
- [ ] Jalankan → lulus. Commit.

### Task 6: Merek, tampilan, isi awal

**Files:** Create `toko/public/assets/style.css`, `toko/public/assets/logo.svg`, `toko/public/assets/favicon.svg`, `toko/BRANDING.md`. Modify `toko/install.php` (data awal: kategori, produk contoh generik, FAQ, teks halaman).

- [ ] Tulis identitas: nama, tagline, palet warna, tipografi, logo SVG buatan sendiri, aturan pakai (di `BRANDING.md`).
- [ ] Tulis CSS responsif; periksa beranda, katalog, produk, invoice, admin di lebar 390 px dan 1280 px lewat tangkapan layar.
- [ ] Commit.

### Task 7: Panduan pasang dan pemeriksaan akhir

**Files:** Create `toko/README.md`.

- [ ] Tulis langkah pasang di cPanel (unggah, impor `schema.sql`, salin `config.sample.php`, jalankan `install.php`, arahkan domain ke `public/`), daftar yang harus diisi pemilik, dan cara menyambung gateway.
- [ ] Jalankan seluruh uji dari database kosong; jalankan alur beli sekali lewat peramban. Commit dan push.
