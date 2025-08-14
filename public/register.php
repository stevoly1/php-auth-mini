<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Invalid CSRF token.');
        redirect('/register.php');
    }
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if ($password !== $confirm) {
        flash('error', 'Passwords do not match.');
        redirect('/register.php');
    }
    try {
        Auth::register($name, $email, $password);
        flash('success', 'Account created. You can now log in.');
        redirect('/index.php');
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('error', 'Registration failed: ' . $e->getMessage());
        redirect('/register.php');
    }
}

include __DIR__ . '/../templates/header.php';
?>
<div class="card">
  <h1>Create account</h1>
  <form method="post" action="/register.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-row">
      <label for="name">Full name</label>
      <input id="name" name="name" type="text" required>
    </div>
    <div class="form-row">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required>
    </div>
    <div class="form-row">
      <label for="password">Password (min 8 chars)</label>
      <input id="password" name="password" type="password" minlength="8" required>
    </div>
    <div class="form-row">
      <label for="confirm">Confirm password</label>
      <input id="confirm" name="confirm" type="password" minlength="8" required>
    </div>
    <div class="form-row">
      <button class="btn" type="submit">Sign up</button>
      <a class="btn secondary" href="/index.php">Back to login</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
