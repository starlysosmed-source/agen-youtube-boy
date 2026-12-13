<?php
/** Buat admin. Melempar DomainException bila data tidak layak. */
function create_admin(string $email, string $password): void
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Email tidak valid.');
    }
    if (strlen($password) < 10) {
        throw new DomainException('Kata sandi minimal 10 karakter.');
    }
    q('INSERT INTO admins (email, password_hash, created_at) VALUES (?, ?, ?)', [$email, password_hash($password, PASSWORD_DEFAULT), now()]);
}

/** Isi toko kosong dengan contoh supaya tampilannya bisa langsung dilihat. Semua bisa dihapus dari panel admin. */
function seed_demo(): void
{
    if (q('SELECT 1 FROM products LIMIT 1')->fetch()) {
        return;
    }
    foreach (['Streaming', 'Musik', 'Produktivitas', 'Belajar', 'Utilitas'] as $i => $c) {
        q('INSERT INTO categories (name, slug, sort) VALUES (?, ?, ?)', [$c, slugify($c), $i]);
    }
    $demo = [
        ['Contoh Paket Streaming', 1, "Ini produk contoh. Ganti nama, deskripsi, dan gambarnya dari panel admin.\n\n## Yang kamu dapat\n- Akses sesuai durasi paket\n- Garansi sesuai keterangan paket\n- Data pesanan muncul otomatis setelah bayar",
            [['1 Bulan', 'Sharing', 30, 30, 25000, 35000, 'auto', null, 3], ['1 Bulan', 'Private', 30, 30, 60000, null, 'auto', null, 2]]],
        ['Contoh Paket Musik', 2, "Ini produk contoh dengan paket yang diproses admin.\n\nPembeli mengisi email, lalu admin mengirim undangan secara manual.",
            [['1 Bulan', 'Invite', 30, 30, 15000, null, 'manual', 'Email akun kamu', 0]]],
        ['Contoh Aplikasi Desain', 3, "Ini produk contoh. Isi dengan penjelasan paket yang kamu jual.",
            [['1 Bulan', 'Private', 30, 30, 20000, 30000, 'auto', null, 4], ['1 Tahun', 'Private', 365, 180, 150000, null, 'auto', null, 1]]],
    ];
    foreach ($demo as [$name, $cat, $desc, $variants]) {
        q('INSERT INTO products (category_id, name, slug, description, is_active, created_at) VALUES (?,?,?,?,1,?)', [$cat, $name, slugify($name), $desc, now()]);
        $pid = (int) db()->lastInsertId();
        foreach ($variants as $s => [$vn, $type, $dur, $war, $price, $cmp, $mode, $note, $stock]) {
            q('INSERT INTO variants (product_id, name, type_label, duration_days, warranty_days, price, compare_price, delivery_mode, note_label, sort) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$pid, $vn, $type, $dur, $war, $price, $cmp, $mode, $note, $s]);
            $vid = (int) db()->lastInsertId();
            for ($i = 1; $i <= $stock; $i++) {
                q("INSERT INTO stock_items (variant_id, content, status, created_at) VALUES (?, ?, 'available', ?)", [$vid, "contoh$i@email.test | katasandi-contoh-$i", now()]);
            }
        }
    }
    $faqs = [
        ['Bagaimana cara memesan?', 'Pilih produk dan paket, isi nomor WhatsApp, lalu bayar pakai QRIS. Setelah pembayaran masuk, data pesanan muncul di halaman invoice.'],
        ['Berapa lama pesanan dikirim?', "Paket otomatis dikirim dalam hitungan detik setelah pembayaran terverifikasi.\n\nPaket yang bertanda \"Diproses admin\" dikirim menyusul pada jam kerja admin."],
        ['Saya lupa PIN invoice, bagaimana?', 'Hubungi admin dari nomor WhatsApp yang dipakai saat memesan. Admin akan membuatkan PIN baru.'],
        ['Bagaimana kalau pesanan bermasalah?', 'Selama masa garansi, hubungi admin dengan nomor invoice. Pesanan akan diganti, atau dananya dikembalikan sesuai perhitungan di halaman Cek Estimasi Refund.'],
        ['Metode pembayaran apa yang diterima?', 'QRIS, yang bisa dibayar dari hampir semua e-wallet dan aplikasi mobile banking.'],
    ];
    foreach ($faqs as $i => [$qn, $an]) {
        q('INSERT INTO faqs (question, answer, sort) VALUES (?, ?, ?)', [$qn, $an, $i]);
    }
}
