<?php
require "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    session_destroy();
    header("Location: index.php");
    exit;
}

require "header.php";
?>

<h1>Log Out</h1>
<p>Are you sure you want to log out?</p>
<form method="POST" class="inline">
  <button type="submit">Yes, Log Out</button>
  <a href="index.php" class="button secondary">Cancel</a>
</form>

</main></body></html>