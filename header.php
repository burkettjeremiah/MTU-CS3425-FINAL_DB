<?php
$role = $_SESSION["role"] ?? "guest";
$cartCount = 0;

if ($role === "customer" && isset($_SESSION["user_id"])) {
    $cStmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart_item WHERE customer_id = ?");
    $cStmt->execute([$_SESSION["user_id"]]);
    $cartCount = (int)$cStmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Husky Store</title>
  <link rel="stylesheet" href="styles/style.css">
</head>
<body>
<header>
  <a href="index.php" class="brand">Husky Store</a>
  <nav>
    <?php if ($role === "customer"): ?>
      <a href="index.php">Shop</a>
      <a href="cart.php">Cart (<?= $cartCount ?>)</a>
      <a href="orders.php">My Orders</a>
      <a href="changePassword.php">Change Password</a>
      <a href="logout.php">Logout</a>
    <?php elseif ($role === "employee"): ?>
      <a href="index.php">Home</a>
      <a href="index.php#products">Products</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="index.php">Shop</a>
      <a href="login.php">Login</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>