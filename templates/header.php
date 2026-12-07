<?php
/** @var string $title  @var string $active */
$user = Auth::user();
$flash = flash();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Distant Learning') ?> · Distant Learning</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
  <div class="topbar__inner">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand__mark" aria-hidden="true">DL</span> Distant Learning</a>
    <button class="menu-btn" id="menu-btn" aria-expanded="false" aria-controls="site-nav">Menu</button>
    <nav class="nav" id="site-nav" aria-label="Main">
      <?php foreach (config('nav') as $key => [$label, $emoji, $file, $who]):
          if ($who === 'admin' && !Auth::isAdmin()) continue; ?>
        <a href="<?= e(url($file)) ?>" class="nav__link<?= ($active ?? '') === $key ? ' is-active' : '' ?>"
           <?= ($active ?? '') === $key ? 'aria-current="page"' : '' ?>><span aria-hidden="true"><?= $emoji ?></span> <?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="nav__account">
        <?php if ($user): ?>
          <span class="chip"><?= e($user['avatar']) ?> <?= e($user['display_name']) ?></span>
          <a class="btn btn--ghost" href="<?= e(url('logout.php')) ?>">Sign out</a>
        <?php else: ?>
          <a class="btn btn--ghost" href="<?= e(url('login.php')) ?>">Sign in</a>
          <a class="btn btn--primary" href="<?= e(url('register.php')) ?>">Start learning</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
<?php if ($flash): ?><div class="flash flash--<?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
<main id="main">
