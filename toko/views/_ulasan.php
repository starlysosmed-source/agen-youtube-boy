<?php /* Daftar ulasan. Butuh $reviews. */ ?>
<div class="grid reviews">
<?php foreach ($reviews as $r): ?>
  <figure class="card review">
    <p class="stars" aria-label="<?= (int) $r['rating'] ?> dari 5 bintang"><?= str_repeat('★', (int) $r['rating']) ?><span><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></p>
    <?php if ($r['comment'] !== ''): ?><blockquote><?= e($r['comment']) ?></blockquote><?php endif; ?>
    <figcaption><?= e($r['name_masked']) ?> &middot; <?= e($r['product_name']) ?></figcaption>
  </figure>
<?php endforeach; ?>
</div>
