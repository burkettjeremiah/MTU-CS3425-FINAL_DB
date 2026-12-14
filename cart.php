<?php
require "db.php";
$userId = $_SESSION["user_id"] ?? null;
$orderId = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $userId) {
    if (isset($_POST["add_id"])) {
        $pdo->prepare("
            INSERT INTO cart_item (customer_id, product_id, quantity)
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE quantity = quantity + 1
        ")->execute([$userId, (int) $_POST["add_id"]]);
        header("Location: cart.php");
        exit;
    }

    if (isset($_POST["remove_id"])) {
        $stmt = $pdo->prepare("
            UPDATE cart_item
            SET quantity = quantity - 1
            WHERE customer_id = ? AND product_id = ? AND quantity > 1
        ");
        $stmt->execute([$userId, (int) $_POST["remove_id"]]);
        if ($stmt->rowCount() === 0) {
            $pdo->prepare("DELETE FROM cart_item WHERE customer_id = ? AND product_id = ?")
                ->execute([$userId, (int) $_POST["remove_id"]]);
        }
        header("Location: cart.php");
        exit;
    }

    if (isset($_POST["checkout"])) {
        try {
            $stmt = $pdo->prepare("CALL checkout(?, @order_id, @oos_id)");
            $stmt->execute([$userId]);
            $stmt->closeCursor();

            $res = $pdo->query("SELECT @order_id AS order_id, @oos_id AS oos_id")->fetch(PDO::FETCH_ASSOC);
            if ($res["oos_id"]) {
                $error = "Checkout failed: Product #" . $res["oos_id"] . " is out of stock or discontinued.";
            } else {
                $orderId = $res["order_id"];
            }
        } catch (PDOException $e) {
            $error = $e->getMessage();
        }
    }
}

$items = [];
$total = 0;
if ($userId) {
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, p.name, p.price
        FROM cart_item c
        JOIN product p ON c.product_id = p.id
        WHERE c.customer_id = ?
    ");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($items as $item) {
        $total += $item["price"] * $item["quantity"];
    }
}

require "header.php";
?>

<h1>Your Cart</h1>
<?php if ($orderId): ?>
  <p class="msg ok">Order placed! Your order number is #<?= $orderId ?>.</p>
<?php endif; ?>
<?php if ($error): ?>
  <p class="msg error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<?php if (empty($items)): ?>
  <p class="hint">Your cart is empty.</p>
  <a href="index.php" class="button secondary">Continue Shopping</a>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th class="num">Price</th>
        <th class="num quantity-column">Qty</th>
        <th class="num">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item["name"]) ?></td>
          <td class="num">$<?= number_format($item["price"], 2) ?></td>
          <td class="num quantity-column">
            <form method="POST" class="inline">
              <input type="hidden" name="remove_id" value="<?= $item["product_id"] ?>">
              <button type="submit" class="small secondary" aria-label="Decrease quantity">-</button>
            </form>
            <span class="quantity-value"><?= $item["quantity"] ?></span>
            <form method="POST" class="inline">
              <input type="hidden" name="add_id" value="<?= $item["product_id"] ?>">
              <button type="submit" class="small" aria-label="Increase quantity">+</button>
            </form>
          </td>
          <td class="num">$<?= number_format($item["price"] * $item["quantity"], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="total">
        <td colspan="3">Total</td>
        <td class="num">$<?= number_format($total, 2) ?></td>
      </tr>
    </tbody>
  </table>

  <form method="POST" class="inline">
    <button type="submit" name="checkout">Check Out</button>
    <a href="index.php" class="button secondary">Continue Shopping</a>
  </form>
<?php endif; ?>

</main></body></html>