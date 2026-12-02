<div class="form-page">
  <h2>Edit category</h2>

  <?php if ($error): ?>
    <p class="error"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post" action="/admin/categories/<?= (int) $category['id'] ?>/edit" class="form">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <label>Name
      <input type="text" name="name" maxlength="80" value="<?= e($category['name']) ?>" required>
    </label>
    <label>Description
      <input type="text" name="description" maxlength="255" value="<?= e($category['description'] ?? '') ?>">
    </label>
    <button type="submit" class="button">Save</button>
  </form>

  <p><a href="/admin/categories">← Back to categories</a></p>
</div>