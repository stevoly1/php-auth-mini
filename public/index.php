<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Invalid CSRF token.');
        redirect('/index.php');
    }
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    if (Auth::login($email, $password, $remember)) {
        flash('success', 'Welcome back!');
        redirect('/dashboard.php');
    } else {
        flash('error', 'Invalid credentials.');
        redirect('/index.php');
    }
}

include __DIR__ . '/../templates/header.php';
?>
<div class="card">
  <h1>Login</h1>
  <form method="post" action="/index.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-row">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required>
    </div>
    <div class="form-row">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required>
    </div>
    <div class="form-row" style="display:flex;align-items:center;gap:.5rem;">
      <input id="remember" name="remember" type="checkbox">
      <label for="remember" style="margin:0;">Remember me (30 days)</label>
    </div>
    <div class="form-row">
      <button class="btn" type="submit">Sign in</button>
      <a class="btn secondary" href="/register.php">Create account</a>
    </div>
    <p class="helper"><a href="/forgot_password.php">Forgot your password?</a></p>
  </form>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
