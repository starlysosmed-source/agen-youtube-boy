<section class="wrap section narrow">
  <h1>Kontak</h1>
  <p class="muted">Untuk kendala pesanan, sertakan nomor invoice supaya cepat kami bantu.</p>
  <ul class="contact card">
    <?php if (setting('wa_admin')): ?><li><b>WhatsApp</b><a href="<?= e(wa_link('Halo admin ' . setting('store_name'))) ?>" rel="noopener">Chat admin</a></li><?php endif; ?>
    <?php if (setting('email_admin')): ?><li><b>Email</b><a href="mailto:<?= e(setting('email_admin')) ?>"><?= e(setting('email_admin')) ?></a></li><?php endif; ?>
    <?php if (setting('instagram')): ?><li><b>Instagram</b><a href="https://instagram.com/<?= e(rawurlencode(ltrim(setting('instagram'), '@'))) ?>" rel="noopener">@<?= e(ltrim(setting('instagram'), '@')) ?></a></li><?php endif; ?>
    <?php if (setting('tiktok')): ?><li><b>TikTok</b><a href="https://www.tiktok.com/@<?= e(rawurlencode(ltrim(setting('tiktok'), '@'))) ?>" rel="noopener">@<?= e(ltrim(setting('tiktok'), '@')) ?></a></li><?php endif; ?>
    <?php if (!setting('wa_admin') && !setting('email_admin') && !setting('instagram') && !setting('tiktok')): ?><li>Kontak belum diisi oleh pemilik toko.</li><?php endif; ?>
  </ul>
</section>
