<?php $user = currentUser(); ?>
<h2>My profile</h2>

<dl class="profile">
  <dt>Name</dt>
  <dd><?= e($user['name']) ?></dd>
  <dt>Email</dt>
  <dd><?= e($user['email']) ?></dd>
  <dt>Role</dt>
  <dd><?= e($user['role']) ?></dd>
</dl>

<h3>Edit profile</h3>

<?php if ($profileError): ?>
  <p class="error"><?= e($profileError) ?></p>
<?php endif; ?>

<form method="post" action="/profile/update" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Name
    <input type="text" name="name" maxlength="60" value="<?= e($form['name']) ?>" required>
  </label>
  <label>Email
    <input type="email" name="email" maxlength="120" value="<?= e($form['email']) ?>" required>
  </label>
  <button type="submit" class="button">Save profile</button>
</form>

<h3>Change password</h3>
<form method="post" action="/profile/password" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Current password
    <input type="password" name="current_password" required>
  </label>
  <label>New password (at least 8 characters)
    <input type="password" name="new_password" minlength="8" required>
  </label>
  <button type="submit" class="button">Change password</button>
</form>

<h3>Delete account</h3>
<p class="meta">This permanently deletes your account and your library. It cannot be undone.</p>
<form method="post" action="/profile/delete" class="form"
      onsubmit="return confirm('Delete your account permanently?');">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Confirm with your password
    <input type="password" name="password" required>
  </label>
  <button type="submit" class="danger">Delete my account</button>
</form>