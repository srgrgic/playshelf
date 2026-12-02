<h2>Log in</h2>

<?php if ($error): ?>
  <p class="error"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="/login" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Email
    <input type="email" name="email" value="<?= e($email) ?>" required>
  </label>
  <label>Password
    <input type="password" name="password" required>
  </label>
  <button type="submit" class="button">Log in</button>
</form>

<p>No account? <a href="/register">Register</a></p>