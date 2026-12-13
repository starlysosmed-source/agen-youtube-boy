<section class="wrap section narrow">
  <h1>Artikel</h1>
  <?php if (!$articles): ?><p class="empty">Belum ada artikel.</p><?php endif; ?>
  <?php foreach ($articles as $a): ?>
  <a class="card article" href="<?= e(url('/artikel/' . $a['slug'])) ?>"><strong><?= e($a['title']) ?></strong><span class="muted"><?= e(tanggal($a['created_at'])) ?></span><?php if ($a['excerpt'] !== ''): ?><span><?= e($a['excerpt']) ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</section>
