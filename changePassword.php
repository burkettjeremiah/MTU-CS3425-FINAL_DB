<?php
require "db.php";
$error = "";
$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_SESSION["user_id"])) {
    if ($_POST["new_password"] !== $_POST["confirm"]) {
        $error = "Passwords do not match.";
    } else {
        $table = ($_SESSION["role"] === "employee") ? "employee" : "customer";
        $stmt = $pdo->prepare("UPDATE $table SET password_hash = ? WHERE id = ?");
        $stmt->execute([hash("sha256", $_POST["new_password"]), $_SESSION["user_id"]]);
        $msg = "Password updated successfully.";
    }
}

require "header.php";
?>

<h1>Change Password</h1>
<?php if ($error): ?><p class="msg error"><?= $error ?></p><?php endif; ?>
<?php if ($msg): ?><p class="msg ok"><?= $msg ?></p><?php endif; ?>

<form method="POST" class="box">
  <label>New Password
    <input type="password" name="new_password" required>
  </label>
  <label>Confirm New Password
    <input type="password" name="confirm" required>
  </label>
  <button type="submit">Update Password</button>
</form>

</main></body></html>