<?php
/** @var string $title @var string $active @var string $blurb @var bool $needsLogin */
require dirname(__DIR__) . '/src/bootstrap.php';
if (!empty($needsLogin)) Auth::requireLogin();
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="page-head">
  <h1><?= e($title) ?></h1>
  <p class="lede"><?= e($blurb) ?></p>
  <p>This section is being built next. <a href="<?= e(url('index.php')) ?>">Back to home</a></p>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
