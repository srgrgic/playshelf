<h2>My library</h2>

<?php
$sections = [
    'want_to_play' => 'Wishlist',
    'playing'      => 'Playing',
    'completed'    => 'Completed',
];
?>

<?php foreach ($sections as $status => $label): ?>
  <h3><?= e($label) ?></h3>

  <?php if (empty($library[$status])): ?>
    <p>No games here yet.</p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($library[$status] as $game): ?>
        <article class="card">
          <a href="/games/<?= (int) $game['rawg_id'] ?>">
            <img src="<?= e($game['image'] ?? '') ?>" alt="<?= e($game['title']) ?>" loading="lazy">
          </a>
          <div class="card-body">
            <h3><a href="/games/<?= (int) $game['rawg_id'] ?>"><?= e($game['title']) ?></a></h3>
            <p class="meta">
              Hours played: <?= e(number_format((float) $game['hours_played'], 1)) ?>
              <?php if ($game['my_rating']): ?>
                · My rating: <?= (int) $game['my_rating'] ?>/10
              <?php endif; ?>
            </p>
            <?php if (!empty($game['fetched_at'])): ?>
              <p class="meta">Saved from RAWG on <?= e(date('d.m.Y.', strtotime($game['fetched_at']))) ?></p>
            <?php endif; ?>
            <form method="post" action="/library/remove"
                  onsubmit="return confirm('Remove this game from your library?');">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="game_id" value="<?= (int) $game['game_id'] ?>">
              <button type="submit" class="danger">Remove</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endforeach; ?>