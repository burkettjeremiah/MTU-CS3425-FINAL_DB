<?php
require "db.php";
$orders = [];

if (isset($_SESSION["user_id"])) {
    $stmt = $pdo->prepare("
        SELECT o.id AS order_id, o.ordered_at, o.status, o.cost,
               p.name, oi.purchase_price, oi.quantity, oi.product_id
        FROM orders o
        JOIN order_item oi ON o.id = oi.order_id
        JOIN product p ON oi.product_id = p.id
        WHERE o.customer_id = ?
        ORDER BY o.ordered_at DESC, o.id DESC
    ");
    $stmt->execute([$_SESSION["user_id"]]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id = $row["order_id"];
        $orders[$id]["date"] = $row["ordered_at"];
        $orders[$id]["status"] = $row["status"];
        $orders[$id]["cost"] = $row["cost"];
        $orders[$id]["items"][] = $row;
        $orders[$id]["id"] = $row["product_id"];
    }
}

require "header.php";
?>

<h1>My Orders</h1>
<?php if (empty($orders)): ?>
  <p class="hint">No orders found.</p>
<?php else: ?>
  <?php foreach ($orders as $id => $order): ?>
    <details class="order" open>
      <summary>
        Order #<?= $id ?> — <?= $order["status"] ?> — $<?= number_format($order["cost"], 2) ?> (<?= $order["date"] ?>)
      </summary>
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Product ID</th>
            <th class="num">Price</th>
            <th class="num">Qty</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($order["items"] as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item["name"]) ?></td>
              <td class="num">$<?= number_format($item["id"], 2) ?></td>
              <td class="num">$<?= number_format($item["purchase_price"], 2) ?></td>
              <td class="num"><?= $item["quantity"] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
  <?php endforeach; ?>
<?php endif; ?>

</main></body></html>