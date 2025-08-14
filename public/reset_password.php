<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

$selector = $_GET['selector'] ?? ($_POST['selector'] ?? '');
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$email = $_GET['email'] ?? ($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Invalid CSRF token.');
        redirect('/reset_password.php?selector=' . urlencode($selector) . '&token=' . urlencode($token) . '&email=' . urlencode($email));
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if ($password !== $confirm) {
        flash('error', 'Passwords do not match.');
        redirect('/reset_password.php?selector=' . urlencode($selector) . '&token=' . urlencode($token) . '&email=' . urlencode($email));
    }
    if (Auth::resetPassword($email, $selector, $token, $password)) {
        flash('success', 'Password updated. You can now sign in.');
        redirect('/index.php');
    } else {
        flash('error', 'Reset link invalid or expired.');
        redirect('/forgot_password.php');
    }
}

include __DIR__ . '/../templates/header.php';
?>
<div class="card">
  <h1>Set a new password</h1>
  <form method="post" action="/reset_password.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="selector" value="<?= e($selector) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <input type="hidden" name="email" value="<?= e($email) ?>">
    <div class="form-row">
      <label for="password">New password</label>
      <input id="password" name="password" type="password" minlength="8" required>
    </div>
    <div class="form-row">
      <label for="confirm">Confirm password</label>
      <input id="confirm" name="confirm" type="password" minlength="8" required>
    </div>
    <div class="form-row">
      <button class="btn" type="submit">Update password</button>
      <a class="btn secondary" href="/index.php">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
