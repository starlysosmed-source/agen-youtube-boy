// Membuat gambar konten dari templat HTML. Jalankan: node buat.js [alamat-web] [username]
// Butuh Playwright (npm i playwright). Ubah teks di daftar `slides`, lalu jalankan ulang.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const WEB = process.argv[2] || 'premiumkuy.com';
const HANDLE = process.argv[3] || '@premiumkuy.id';
const logo = fs.readFileSync(path.join(__dirname, '../toko/public/assets/logo.svg'), 'utf8');
const out = path.join(__dirname, 'hasil');

const css = `
*{box-sizing:border-box;margin:0}
body{width:var(--w);height:var(--h);font-family:"Instrument Sans",sans-serif;color:#0b2239;background:var(--bg);display:flex;flex-direction:column;padding:84px 80px 70px}
.sky{--bg:#8ecdf7}.white{--bg:#f6fafd}.navy{--bg:#0b2239;color:#fff}
.kicker{font:700 30px/1 "JetBrains Mono",monospace;letter-spacing:.14em;text-transform:uppercase}
.navy .kicker{color:#8ecdf7}
h1{font:800 var(--hs,118px)/1.28 "Bricolage Grotesque",sans-serif;letter-spacing:-.02em;margin-top:44px}
h1 em{font-style:normal;background:#8ecdf7;padding:0 16px 4px;line-height:1;display:inline-block;border:5px solid #0b2239;border-radius:14px;box-decoration-break:clone;-webkit-box-decoration-break:clone}
.sky h1 em{background:#fff}.navy h1 em{color:#0b2239;border-color:#8ecdf7}
p.body{font-size:44px;line-height:1.35;margin-top:40px;max-width:22ch;font-weight:500}
.navy p.body{color:#c5d5e4}
.mid{flex:1;display:flex;flex-direction:column;justify-content:center}
ol,ul{list-style:none;margin-top:48px;display:grid;gap:22px}
li{display:flex;gap:26px;align-items:center;background:#fff;color:#0b2239;border:5px solid #0b2239;border-radius:18px;padding:26px 30px;font-size:40px;font-weight:600;box-shadow:9px 9px 0 #0b2239}
.navy li{box-shadow:9px 9px 0 #8ecdf7}
li b{font:800 46px/1 "Bricolage Grotesque";background:#8ecdf7;border:4px solid #0b2239;border-radius:12px;min-width:84px;height:84px;display:grid;place-items:center}
.stub{background:#fff;color:#0b2239;border:5px solid #0b2239;border-radius:20px;box-shadow:14px 14px 0 #0b2239;font:500 36px/1.3 "JetBrains Mono",monospace;margin-top:56px;transform:rotate(-2deg);width:86%}
.navy .stub{box-shadow:14px 14px 0 #8ecdf7}
.stub div{display:flex;justify-content:space-between;padding:22px 32px}
.stub div+div{border-top:4px dashed #0b2239}
.stub .last{background:#d9eefc;border-radius:0 0 15px 15px;font-weight:700}
.foot{display:flex;justify-content:space-between;align-items:center;font:700 32px/1 "JetBrains Mono",monospace}
.foot .brand{display:flex;align-items:center;gap:18px;font:800 46px/1 "Bricolage Grotesque",sans-serif}
.foot svg{width:76px;height:76px}
.navy .foot{color:#fff}
.blank{flex:1;border:5px dashed currentColor;border-radius:24px;margin:50px 0;display:grid;place-items:center;font:700 34px "JetBrains Mono",monospace;opacity:.55}
`;

const list = (tag, items) => `<${tag}>${items.map((t, i) => `<li>${tag === 'ol' ? `<b>${i + 1}</b>` : '<b>&#10003;</b>'}<span>${t}</span></li>`).join('')}</${tag}>`;
const stub = rows => `<div class="stub">${rows.map((r, i) => `<div class="${i === rows.length - 1 ? 'last' : ''}"><span>${r[0]}</span><span>${r[1]}</span></div>`).join('')}</div>`;

// Tiap slide: [nama berkas, tema, label kecil, judul, isi HTML, ukuran judul]
const slides = [
  ['01-kenalan', 'sky', 'Halo, kami baru buka', 'Bayar, <em>langsung aktif.</em>', `<p class="body">Toko produk digital yang prosesnya otomatis. Kenalan dulu, yuk.</p>`],
  ['02-cara-order', 'white', 'Cara order', 'Empat langkah, <em>selesai.</em>', list('ol', ['Pilih paket', 'Isi nomor WhatsApp', 'Bayar pakai QRIS', 'Terima pesanan']), 96],
  ['03-otomatis', 'navy', 'Kenapa di sini', 'Tanpa tunggu <em>balasan admin.</em>', `<p class="body">Begitu pembayaran masuk, pesanan paket otomatis langsung muncul di invoice kamu.</p>`, 108],
  ['04-qris', 'sky', 'Pembayaran', 'Scan QRIS dari <em>aplikasi apa pun.</em>', `<p class="body">E-wallet atau mobile banking, bebas. Bayar sesuai nominal sampai digit terakhir.</p>`, 100],
  ['05-tanpa-akun', 'white', 'Tanpa ribet', 'Nggak perlu <em>daftar akun.</em>', stub([['Nomor WhatsApp', '&#10003;'], ['Nomor invoice', '&#10003;'], ['PIN 6 angka', '&#10003;'], ['Itu saja.', '']]), 104],
  ['06-garansi', 'navy', 'Garansi', 'Masa garansi <em>tertulis jelas.</em>', `<p class="body">Tiap paket mencantumkan berapa hari garansinya. Bermasalah di masa garansi? Kami ganti.</p>`, 104],
  ['07-refund', 'sky', 'Refund', 'Hitung sendiri <em>estimasinya.</em>', `<p class="body">Ada kalkulator refund di website. Rumusnya terbuka, jadi tidak ada angka kejutan.</p>`, 104],
  ['08-pin', 'white', 'Tips', 'Simpan <em>PIN invoice</em> kamu.', list('ul', ['PIN dipakai untuk membuka pesanan', 'Jangan dibagikan ke siapa pun', 'Lupa? Hubungi admin dari nomor pemesan']), 96],
  ['09-buka-24-jam', 'navy', 'Jam buka', 'Buka <em>24 jam.</em>', `<p class="body">Mau order jam 2 pagi? Silakan. Sistemnya tidak tidur.</p>`, 150],
];

const page = (theme, w, h, inner) => `<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap"><style>:root{--w:${w}px;--h:${h}px}${css}</style></head><body class="${theme}">${inner}</body></html>`;
const foot = `<div class="foot"><span class="brand">${logo}PremiumKuy</span><span>${WEB}</span></div>`;

(async () => {
  const b = await chromium.launch();
  const shot = async (name, w, h, html) => {
    const p = await b.newPage({ viewport: { width: w, height: h } });
    await p.setContent(html, { waitUntil: 'networkidle' });
    await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: path.join(out, name + '.png') });
    await p.close();
  };
  for (const [name, theme, kicker, title, body, hs] of slides) {
    await shot('feed-' + name, 1080, 1350, page(theme, 1080, 1350,
      `<p class="kicker">${kicker}</p><div class="mid" style="--hs:${hs || 118}px"><h1>${title}</h1>${body}</div>${foot}`));
  }
  // Foto profil: logo saja, di tengah
  await shot('profil', 1080, 1080, `<!doctype html><html><body style="margin:0;width:1080px;height:1080px;background:#8ecdf7;display:grid;place-items:center"><div style="width:620px;height:620px">${logo}</div></body></html>`);
  // Story: pengumuman + templat kosong untuk ditimpa stiker/foto di aplikasi
  await shot('story-01-pengumuman', 1080, 1920, page('sky', 1080, 1920,
    `<p class="kicker" style="margin-top:120px">Toko baru</p><div class="mid" style="--hs:150px"><h1>Bayar, <em>langsung aktif.</em></h1><p class="body">Produk digital, proses otomatis, buka 24 jam.</p>${stub([['Pilih paket', '&#10003;'], ['Bayar QRIS', '&#10003;'], ['Pesanan terkirim', '&#10003;']])}</div><div style="margin-bottom:150px">${foot}</div>`));
  await shot('story-02-templat-kosong', 1080, 1920, page('white', 1080, 1920,
    `<p class="kicker" style="margin-top:120px">${HANDLE}</p><div class="blank">TEMPEL STIKER / FOTO DI SINI</div><div style="margin-bottom:150px">${foot}</div>`));
  await shot('story-03-testimoni', 1080, 1920, page('navy', 1080, 1920,
    `<p class="kicker" style="margin-top:120px">Kata pembeli</p><div class="blank">TEMPEL TANGKAPAN LAYAR ULASAN ASLI</div><div style="margin-bottom:150px">${foot}</div>`));
  await b.close();
  console.log('selesai:', fs.readdirSync(out).length, 'berkas');
})();
