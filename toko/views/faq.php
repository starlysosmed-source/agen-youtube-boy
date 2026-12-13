<section class="wrap section narrow">
  <h1>Pertanyaan Umum</h1>
  <?php if (!$faqs): ?><p class="empty">Belum ada pertanyaan.</p><?php endif; ?>
  <?php foreach ($faqs as $f): ?><details class="faq"><summary><?= e($f['question']) ?></summary><?= prose($f['answer']) ?></details><?php endforeach; ?>
  <p class="muted">Tidak menemukan jawabannya? <a href="<?= e(url('/kontak')) ?>">Hubungi kami</a>.</p>
</section>
