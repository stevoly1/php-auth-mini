<?php
require_once __DIR__ . '/../src/helpers.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Auth Mini</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/index.php">Auth<span>Mini</span></a>
    <nav class="nav">
      <?php if (current_user()): ?>
        <a href="/dashboard.php">Dashboard</a>
        <a href="/logout.php">Logout</a>
      <?php else: ?>
        <a href="/index.php">Login</a>
        <a href="/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
  <?php if ($m = flash('success')): ?>
    <div class="alert success"><?= e($m) ?></div>
  <?php endif; ?>
  <?php if ($m = flash('error')): ?>
    <div class="alert error"><?= e($m) ?></div>
  <?php endif; ?>
