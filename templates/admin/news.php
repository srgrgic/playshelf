<h2>News management</h2>
<p><a href="/admin/news/new" class="button">New article</a></p>

<?php if (!$items): ?>
  <p>No articles yet.</p>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Title</th>
          <th>Category</th>
          <th>Author</th>
          <th>Status</th>
          <th>Updated</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $n): ?>
          <tr>
            <td><?= e($n['title']) ?></td>
            <td><?= e($n['category']) ?></td>
            <td><?= e($n['author']) ?></td>
            <td>
              <span class="status <?= e($n['status']) ?>"><?= e($n['status']) ?></span>
            </td>
            <td><?= e(date('d.m.Y H:i', strtotime($n['updated_at']))) ?></td>
            <td class="actions">
              <a href="/admin/news/<?= (int) $n['id'] ?>/edit" class="row-action">Edit</a>

              <form method="post" action="/admin/news/<?= (int) $n['id'] ?>/status">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="status"
                       value="<?= $n['status'] === 'published' ? 'draft' : 'published' ?>">
                <button type="submit" class="row-action">
                  <?= $n['status'] === 'published' ? 'Withdraw' : 'Publish' ?>
                </button>
              </form>

              <form method="post" action="/admin/news/<?= (int) $n['id'] ?>/delete"
                    onsubmit="return confirm('Delete this article permanently?');">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <button type="submit" class="row-action danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>