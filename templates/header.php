<?php
$user = currentUser();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Playshelf</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&family=Syne:wght@500;600;700&display=swap" rel="stylesheet">
  <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <header class="site-header">
    <a href="/" class="logo">Playshelf</a>
    <nav>
      <a href="/news">News</a>
      <a href="/about">About</a>
      <?php if ($user): ?>
        <a href="/library">My library</a>
        <a href="/profile">Profile</a>
        <?php if (in_array($user['role'], ['editor', 'admin'], true)): ?>
          <a href="/admin/news">Manage news</a>
        <?php endif; ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="/admin/categories">Categories</a>
          <a href="/admin/users">Users</a>
        <?php endif; ?>
        <form method="post" action="/logout" class="inline">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <button type="submit">Log out</button>
        </form>
      <?php else: ?>
        <a href="/login">Log in</a>
        <a href="/register" class="button">Register</a>
      <?php endif; ?>
    </nav>
  </header>
  <main>
    <?php if ($flash): ?>
      <p class="flash"><?= e($flash) ?></p>
    <?php endif; ?>