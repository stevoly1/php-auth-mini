<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Invalid CSRF token.');
        redirect('/forgot_password.php');
    }
    $email = $_POST['email'] ?? '';
    Auth::initiatePasswordReset($email);
    flash('success', 'If an account exists for that email, reset instructions were sent.');
    redirect('/index.php');
}

include __DIR__ . '/../templates/header.php';
?>
<div class="card">
  <h1>Forgot password</h1>
  <form method="post" action="/forgot_password.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-row">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required>
    </div>
    <div class="form-row">
      <button class="btn" type="submit">Send reset link</button>
      <a class="btn secondary" href="/index.php">Back</a>
    </div>
    <p class="helper">In development, reset emails are written to <code>storage/mails/mail.log</code>.</p>
  </form>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
