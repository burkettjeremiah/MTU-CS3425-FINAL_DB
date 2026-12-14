<?php
require "db.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $pdo->prepare("SELECT id, password_hash FROM customer WHERE username = ?");
    $stmt->execute([$_POST["username"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $pass = $_POST["password"];
    if ($user && ($user["password_hash"] === hash("sha256", $pass) || $user["password_hash"] === $pass)) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["role"] = "customer";
        header("Location: index.php");
        exit;
    }
    $error = "Invalid username or password.";
}

require "header.php";
?>

<h1>Customer Login</h1>
<?php if ($error): ?><p class="msg error"><?= $error ?></p><?php endif; ?>

<form method="POST" class="box">
  <label>Username
    <input type="text" name="username" required>
  </label>
  <label>Password
    <input type="password" name="password" required>
  </label>
  <button type="submit">Log In</button>
</form>

<p>New here? <a href="register.php">Create an account</a></p>
<p><a href="employeeLogin.php">Log in as an employee here</a></p>

</main></body></html>