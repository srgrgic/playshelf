<h2><?= $news['id'] ? 'Edit article' : 'New article' ?></h2>

<?php if ($errors): ?>
  <ul class="error">
    <?php foreach ($errors as $message): ?>
      <li><?= e($message) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php $action = $news['id'] ? '/admin/news/' . (int) $news['id'] . '/edit' : '/admin/news/new'; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form wide" id="news-form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

  <label>Title
    <input type="text" name="title" maxlength="200" value="<?= e($news['title']) ?>" required>
  </label>

  <label>Summary
    <textarea name="summary" maxlength="300" rows="2"><?= e($news['summary'] ?? '') ?></textarea>
  </label>

  <label>Category
    <select name="category_id" required>
      <option value="">Choose...</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= (int) $news['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
          <?= e($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <div>
    <span>Content</span>
    <div id="editor"></div>
    <input type="hidden" name="content" id="content">
  </div>

  <label>Image (JPG, PNG or WEBP, max 2 MB)
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
  </label>

  <?php if ($image): ?>
    <p>
      Current image: <img src="<?= e($image) ?>" alt="" class="thumb">
      <?php if ($news['id']): ?>
        <button type="submit" class="danger" formaction="/admin/news/<?= (int) $news['id'] ?>/remove-image" formnovalidate>
          Remove image
        </button>
      <?php endif; ?>
    </p>
  <?php endif; ?>

  <label>Status
    <select name="status">
      <option value="draft" <?= $news['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
      <option value="published" <?= $news['status'] === 'published' ? 'selected' : '' ?>>Published</option>
    </select>
  </label>

  <button type="submit" class="button">Save</button>
</form>

<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script>
  const quill = new Quill('#editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        ['bold', 'italic', 'underline'],
        [{ header: [2, 3, false] }],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['link']
      ]
    }
  });
  quill.root.innerHTML = <?= json_encode($news['content'] ?? '') ?>;

  document.getElementById('news-form').addEventListener('submit', () => {
    document.getElementById('content').value = quill.root.innerHTML;
  });
</script>