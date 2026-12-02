<article class="news-article">
  <span class="tag"><?= e($news['category']) ?></span>
  <h2><?= e($news['title']) ?></h2>
  <p class="meta">
    By <?= e($news['author']) ?> · <?= e(date('d M Y, H:i', strtotime($news['published_at']))) ?>
  </p>

  <?php if ($image): ?>
    <img class="news-image" src="<?= e($image) ?>" alt="<?= e($news['title']) ?>">
  <?php endif; ?>

  <?php if (!empty($news['summary'])): ?>
    <p class="summary"><?= e($news['summary']) ?></p>
  <?php endif; ?>

  <!-- Content is cleaned with HTMLPurifier when it is saved -->
  <div class="content"><?= $news['content'] ?></div>
</article>

<p><a href="/news">← Back to news</a></p>