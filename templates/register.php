<h2>Register</h2>

<?php if ($errors): ?>
  <ul class="error">
    <?php foreach ($errors as $message): ?>
      <li><?= e($message) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form method="post" action="/register" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Name
    <input type="text" name="name" value="<?= e($name) ?>" required>
  </label>
  <label>Email
    <input type="email" name="email" value="<?= e($email) ?>" required>
  </label>
  <label>Password (at least 8 characters)
    <input type="password" name="password" minlength="8" required>
  </label>
  <button type="submit" class="button">Register</button>
</form>

<p>Already have an account? <a href="/login">Log in</a></p>