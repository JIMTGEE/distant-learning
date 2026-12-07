<?php
require dirname(__DIR__) . '/src/bootstrap.php';
if (Auth::check()) redirect('index.php');
$error = null; $pending = false;
$interest = preg_replace('/[^a-z0-9-]/', '', $_REQUEST['interest'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = Auth::register($_POST + ['interest' => $interest]);
    if ($r === null) redirect('index.php');
    if ($r === 'PENDING') $pending = true; else $error = $r;
}
$title = 'Create account'; $active = '';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="auth">
<?php if ($pending): ?>
  <h1>Almost there</h1>
  <p class="lede">We need a parent or guardian to approve this account before it can be used. Ask them to check their email.</p>
<?php else: ?>
  <h1>Start learning</h1>
  <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="interest" value="<?= e($interest) ?>">
    <label>Your name <input name="name" required maxlength="80" value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Email <input type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password <small>8 characters or more</small> <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label>Date of birth <input type="date" name="dob" required value="<?= e($_POST['dob'] ?? '') ?>"></label>
    <label>Parent or guardian email <small>Required if you are under 13</small> <input type="email" name="guardian_email" value="<?= e($_POST['guardian_email'] ?? '') ?>"></label>
    <button class="btn btn--primary" type="submit">Create account</button>
  </form>
  <p>Already have an account? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
<?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
