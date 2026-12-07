<?php
require dirname(__DIR__) . '/src/bootstrap.php';
if (Auth::check()) redirect('index.php');
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $error = Auth::attempt($_POST['email'] ?? '', $_POST['password'] ?? '');
    if (!$error) redirect('index.php');
}
$title = 'Sign in'; $active = '';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="auth">
  <h1>Welcome back</h1>
  <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn--primary" type="submit">Sign in</button>
  </form>
  <p>New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
