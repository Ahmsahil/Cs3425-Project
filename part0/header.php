<?php /* Set $title before including this file */ ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= h($title ?? 'Husky Store') ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <a class="brand" href="cust_main.php">Husky Store</a>
  <nav>
  <?php if (isLoggedIn('customer')): ?>
    <a href="cust_main.php">Shop</a>
    <a href="cart.php">Cart (<?= (int)getCartCount($_SESSION['customer_id']) ?>)</a>
    <a href="orders.php">My orders</a>
    <a href="change_password.php">Change password</a>
    <a href="logout.php">Logout</a>
  <?php elseif (isLoggedIn('employee')): ?>
    <a href="emp_main.php">Products</a>
    <a href="logout.php">Logout</a>
  <?php else: ?>
    <a href="cust_main.php">Shop</a>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
  <?php endif; ?>
  </nav>
</header>
<main>
<?php if (isLoggedIn('customer') || isLoggedIn('employee')): ?>
  <p class="welcome">Welcome, <?= h($_SESSION['name'] ?? '') ?>!</p>
<?php endif; ?>
<?php if (!empty($_SESSION['flash'])): ?>
  <p class="msg <?= h($_SESSION['flash']['type']) ?>"><?= h($_SESSION['flash']['msg']) ?></p>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
