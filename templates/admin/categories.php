<h2>Categories</h2>

<form method="post" action="/admin/categories" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Name
    <input type="text" name="name" maxlength="80" required>
  </label>
  <label>Description
    <input type="text" name="description" maxlength="255">
  </label>
  <button type="submit" class="button">Add category</button>
</form>

<div class="table-wrap">
  <table class="table">
    <thead>
      <tr><th>Name</th><th>Description</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['description'] ?? '') ?></td>
          <td class="actions">
            <a href="/admin/categories/<?= (int) $c['id'] ?>/edit" class="row-action">Edit</a>
            <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/delete"
                  onsubmit="return confirm('Delete this category?');">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <button type="submit" class="row-action danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>