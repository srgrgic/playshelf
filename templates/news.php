<h2>News</h2>

<form id="news-filters" class="filters">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by title or content">
  <select name="category">
    <option value="0">All categories</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>>
        <?= e($c['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="button">Filter</button>
</form>

<p id="news-status" class="meta">Loading...</p>
<div id="news-list" class="grid"></div>
<nav id="news-pagination" class="pagination"></nav>

<script src="/js/news.js"></script>