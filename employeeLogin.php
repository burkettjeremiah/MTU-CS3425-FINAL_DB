<?php
require "db.php";
$error = "";
$showReset = isset($_SESSION["pending_emp_id"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["reset_password"]) && $showReset) {
        $hash = hash("sha256", $_POST["new_password"]);
        $pdo->prepare("UPDATE employee SET password_hash = ? WHERE id = ?")
            ->execute([$hash, $_SESSION["pending_emp_id"]]);
        $_SESSION["user_id"] = $_SESSION["pending_emp_id"];
        $_SESSION["role"] = "employee";
        unset($_SESSION["pending_emp_id"]);
        header("Location: index.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, password_hash FROM employee WHERE username = ?");
    $stmt->execute([$_POST["username"]]);
    $emp = $stmt->fetch(PDO::FETCH_ASSOC);

    $pass = $_POST["password"];
    if ($emp) {
        if ($emp["password_hash"] === "") {
            $_SESSION["pending_emp_id"] = $emp["id"];
            $showReset = true;
        } elseif ($emp["password_hash"] === hash("sha256", $pass) || $emp["password_hash"] === $pass) {
            $_SESSION["user_id"] = $emp["id"];
            $_SESSION["role"] = "employee";
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid employee credentials.";
        }
    } else {
        $error = "Invalid employee credentials.";
    }
}

require "header.php";
?>

<h1>Associate Login</h1>
<?php if ($error): ?><p class="msg error"><?= $error ?></p><?php endif; ?>

<?php if ($showReset): ?>
  <form method="POST" class="box">
    <h3>First-Time Login: Set Your Password</h3>
    <label>New Password
      <input type="password" name="new_password" required>
    </label>
    <button type="submit" name="reset_password">Set Password &amp; Continue</button>
  </form>
<?php else: ?>
  <form method="POST" class="box">
    <label>Employee Username
      <input type="text" name="username" required>
    </label>
    <label>Password
      <input type="password" name="password">
    </label>
    <button type="submit">Log In</button>
  </form>
<?php endif; ?>

</main></body></html>