<section class="hero">
  <h1>Welcome to Playshelf</h1>
  <p>Track the video games you own, want to play, and have completed. Search the catalog, build your library and read news from our editors.</p>
  <p>
    <?php if (currentUser()): ?>
      <a href="/library" class="button">Go to my library</a>
    <?php else: ?>
      <a href="/register" class="button">Create an account</a>
    <?php endif; ?>
    <a href="/news" class="button secondary">Read the news</a>
  </p>
</section>

<section>
  <h2>Featured news</h2>
  <?php if (!$featured): ?>
    <p>No news has been published yet.</p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($featured as $item): ?>
        <article class="card">
          <div class="card-body">
            <span class="tag"><?= e($item['category']) ?></span>
            <h3><a href="/news/<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a></h3>
            <p><?= e($item['summary'] ?? '') ?></p>
            <small class="meta"><?= e(date('d M Y', strtotime($item['published_at']))) ?></small>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section>
  <h2>Search games</h2>
  <input id="search" type="search" placeholder="Search games...">
  <div id="results" class="grid"></div>
</section>

<script src="/js/app.js"></script>