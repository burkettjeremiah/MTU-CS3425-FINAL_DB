<?php
require "db.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($_POST["password"] !== $_POST["confirm"]) {
        $error = "Passwords do not match.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO customer (username, password_hash, first_name, last_name, email, ship_address)
                VALUES (?, ?, ?, ?, ?, ?)
            "); 
            $stmt->execute([
                $_POST["username"],
                hash("sha256", $_POST["password"]),
                $_POST["first_name"],
                $_POST["last_name"],
                $_POST["email"],
                $_POST["ship_address"]
            ]);
            header("Location: login.php");
            exit;
        } catch (PDOException $e) {
            $error = "Username or email is already taken.";
        }
    }
}

require "header.php";
?>

<h1>Create an Account</h1>
<?php if ($error): ?><p class="msg error"><?= $error ?></p><?php endif; ?>

<form method="POST" class="box">
  <label>Username
    <input type="text" name="username" required>
  </label>
  <label>First Name
    <input type="text" name="first_name" required>
  </label>
  <label>Last Name
    <input type="text" name="last_name" required>
  </label>
  <label>Email
    <input type="email" name="email" required>
  </label>
  <label>Shipping Address
    <input type="text" name="ship_address" required>
  </label>
  <label>Password
    <input type="password" name="password" required>
  </label>
  <label>Confirm Password
    <input type="password" name="confirm" required>
  </label>
  <button type="submit">Register</button>
</form>

</main></body></html>