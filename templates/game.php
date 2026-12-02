<?php
$genres = array_column($game['genres'] ?? [], 'name');
$statuses = ['want_to_play' => 'Wishlist', 'playing' => 'Playing', 'completed' => 'Completed'];
?>
<article class="game">
  <h2><?= e($game['name']) ?></h2>

  <?php if (!empty($game['background_image'])): ?>
    <img class="game-cover" src="<?= e($game['background_image']) ?>" alt="">
  <?php endif; ?>

  <p class="meta">
    Released: <?= e($game['released'] ?? 'unknown') ?> · RAWG rating: <?= e((string) ($game['rating'] ?? '-')) ?>
  </p>
  <?php if (!empty($game['playtime'])): ?>
    <p class="meta">Average playtime on RAWG: <?= (int) $game['playtime'] ?> h</p>
  <?php endif; ?>
  <p>Genres: <?= e(implode(', ', $genres)) ?></p>
  <p><?= nl2br(e($game['description_raw'] ?? '')) ?></p>

  <p class="meta">
    Data from RAWG, last fetched <?= e(date('d.m.Y. H:i', $fetchedAt)) ?>.
    <?php if ($stale): ?>RAWG is not responding right now, so this is the last saved copy.<?php endif; ?>
  </p>
</article>

<?php if (!currentUser()): ?>
  <p><a href="/login">Log in</a> to add this game to your library.</p>

<?php elseif (!$entry): ?>
  <h3>Add to my library</h3>
  <form method="post" action="/library/add" class="form">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="rawg_id" value="<?= (int) $game['id'] ?>">
    <label>Status
      <select name="status">
        <?php foreach ($statuses as $value => $label): ?>
          <option value="<?= $value ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="button">Add to library</button>
  </form>

<?php else: ?>
  <h3>In my library</h3>
  <form method="post" action="/library/update" class="form">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="game_id" value="<?= (int) $entry['game_id'] ?>">
    <label>Status
      <select name="status">
        <?php foreach ($statuses as $value => $label): ?>
          <option value="<?= $value ?>" <?= $entry['status'] === $value ? 'selected' : '' ?>>
            <?= e($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Hours played
      <input type="number" name="hours_played" min="0" max="99999.9" step="0.1"
             value="<?= e((string) $entry['hours_played']) ?>">
    </label>
    <label>My rating (1–10, optional)
      <input type="number" name="rating" min="1" max="10"
             value="<?= e((string) ($entry['my_rating'] ?? '')) ?>">
    </label>
    <button type="submit" class="button">Save changes</button>
  </form>

  <form method="post" action="/library/remove" class="form"
        onsubmit="return confirm('Remove this game from your library?');">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="game_id" value="<?= (int) $entry['game_id'] ?>">
    <button type="submit" class="danger">Remove from library</button>
  </form>
<?php endif; ?>