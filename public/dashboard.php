<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

Auth::requireLogin();
$user = Auth::user();

include __DIR__ . '/../templates/header.php';
?>
<div class="card">
  <h1>Welcome, <?= e($user['name']) ?>!</h1>
  <p>You are signed in as <strong><?= e($user['email']) ?></strong>.</p>
  <p>This page is protected and only visible when logged in.</p>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
