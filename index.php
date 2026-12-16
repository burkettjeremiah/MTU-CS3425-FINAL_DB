<?php
require "db.php";
$role = $_SESSION["role"] ?? "guest";

// Customer: Add to cart_item table
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"]) && $role === "customer") {
    $stmt = $pdo->prepare("
        INSERT INTO cart_item (customer_id, product_id, quantity)
        VALUES (?, ?, 1)
        ON DUPLICATE KEY UPDATE quantity = quantity + 1
    ");
    $stmt->execute([$_SESSION["user_id"], (int) $_POST["product_id"]]);
    header("Location: " . $_SERVER["REQUEST_URI"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_from_cart"]) && $role === "customer") {
    $productId = (int) $_POST["product_id"];
    $stmt = $pdo->prepare("
        UPDATE cart_item
        SET quantity = quantity - 1
        WHERE customer_id = ? AND product_id = ? AND quantity > 1
    ");
    $stmt->execute([$_SESSION["user_id"], $productId]);
    if ($stmt->rowCount() === 0) {
        $pdo->prepare("DELETE FROM cart_item WHERE customer_id = ? AND product_id = ?")
            ->execute([$_SESSION["user_id"], $productId]);
    }
    header("Location: " . $_SERVER["REQUEST_URI"]);
    exit;
}

// Employee: Update stock and log to product_history
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_stock"]) && $role === "employee") {
    $pid = (int)$_POST["product_id"];
    $newStock = (int)$_POST["on_hand"];

    try {
        $pdo->beginTransaction();

        $oldStmt = $pdo->prepare(
            "SELECT on_hand FROM stock WHERE id = ? FOR UPDATE"
        );
        $oldStmt->execute([$pid]);
        $oldStock = $oldStmt->fetchColumn();

        if ($oldStock === false) {
            $pdo->rollBack();
            throw new RuntimeException("Stock row not found for product ID $pid.");
        }

        $oldStock = (int) $oldStock;

        if ($oldStock !== $newStock) {
            $pdo->prepare("UPDATE stock SET on_hand = ? WHERE id = ?")
                ->execute([$newStock, $pid]);

            $pdo->prepare("
                INSERT INTO product_history
                    (product_id, action, employee_id, old_stock, new_stock)
                VALUES (?, 'UPDATE', ?, ?, ?)
            ")->execute([$pid, $_SESSION["user_id"], $oldStock, $newStock]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    header("Location: index.php");
    exit;
}

// Employee: Update price via stored procedure
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_price"]) && $role === "employee") {
    $stmt = $pdo->prepare("CALL update_product_price(?, ?, ?)");
    $stmt->execute([(int)$_POST["product_id"], $_POST["price"], $_SESSION["user_id"]]);
    header("Location: index.php");
    exit;
}

$q = $_GET["q"] ?? "";
$selectedCategory = $_GET["category"] ?? "";

if ($role === "employee") {
    $products = $pdo->query("
        SELECT p.*, s.on_hand, s.restock_threshold
        FROM product p
        JOIN stock s ON p.id = s.id
        ORDER BY p.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    $stockHistory = $pdo->query("
        SELECT ph.*, p.name AS product_name, e.username AS emp_user, c.username AS cust_user
        FROM product_history ph
        JOIN product p ON ph.product_id = p.id
        LEFT JOIN employee e ON ph.employee_id = e.id
        LEFT JOIN customer c ON ph.customer_id = c.id
        WHERE ph.new_stock IS NOT NULL
        ORDER BY ph.changed_at DESC, ph.id DESC
        LIMIT 25
    ")->fetchAll(PDO::FETCH_ASSOC);

    $priceHistory = $pdo->query("
        SELECT ph.*, p.name AS product_name, e.username AS emp_user
        FROM product_history ph
        JOIN product p ON ph.product_id = p.id
        LEFT JOIN employee e ON ph.employee_id = e.id
        WHERE ph.new_price IS NOT NULL
        ORDER BY ph.changed_at DESC, ph.id DESC
        LIMIT 25
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $categories = $pdo->query("SELECT name FROM category ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    $sql = "
        SELECT p.*, s.on_hand, COALESCE(ci.quantity, 0) AS cart_quantity
        FROM product p
        JOIN stock s ON p.id = s.id
        LEFT JOIN cart_item ci ON ci.product_id = p.id AND ci.customer_id = ?
        WHERE p.discontinued = FALSE AND p.name LIKE ?
    ";
    $params = [(int) ($_SESSION["user_id"] ?? 0), "%$q%"];

    if ($selectedCategory !== "") {
        $sql .= " AND p.category_name = ?";
        $params[] = $selectedCategory;
    }

    $sql .= " ORDER BY p.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require "header.php";
?>

<?php if ($role === "employee"): ?>
  <h1 id="products">Employee Dashboard</h1>
  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th>Category</th>
        <th>Stock</th>
        <th>Price</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($p["name"]) ?></strong>
            <?php if ($p["discontinued"]): ?><span class="warn">Discontinued</span><?php endif; ?>
            <?php if (!$p["discontinued"] && $p["on_hand"] < $p["restock_threshold"]): ?>
              <span class="warn">Low Stock</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($p["category_name"]) ?></td>
          <td>
            <form method="POST" class="inline">
              <input type="hidden" name="product_id" value="<?= $p["id"] ?>">
              <input type="number" name="on_hand" value="<?= $p["on_hand"] ?>" min="0">
              <button type="submit" name="update_stock" class="small">Save</button>
            </form>
          </td>
          <td>
            <form method="POST" class="inline">
              <input type="hidden" name="product_id" value="<?= $p["id"] ?>">
              <input type="number" step="0.01" name="price" value="<?= $p["price"] ?>" min="0.01">
              <button type="submit" name="update_price" class="small">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Stock History</h2>
  <table>
    <thead>
      <tr><th>Date</th><th>Product</th><th>Change</th><th>By</th></tr>
    </thead>
    <tbody>
      <?php foreach ($stockHistory as $h): ?>
        <tr>
          <td><?= $h["changed_at"] ?></td>
          <td><?= htmlspecialchars($h["product_name"]) ?></td>
          <td><?= $h["old_stock"] ?? "N/A" ?> &rarr; <?= $h["new_stock"] ?></td>
          <td><?= htmlspecialchars($h["emp_user"] ?? ("Customer: " . $h["cust_user"])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Price History</h2>
  <table>
    <thead>
      <tr><th>Date</th><th>Product</th><th>Change</th><th>By</th></tr>
    </thead>
    <tbody>
      <?php foreach ($priceHistory as $h): ?>
        <tr>
          <td><?= $h["changed_at"] ?></td>
          <td><?= htmlspecialchars($h["product_name"]) ?></td>
          <td>$<?= $h["old_price"] ?? "N/A" ?> &rarr; $<?= $h["new_price"] ?></td>
          <td><?= htmlspecialchars($h["emp_user"] ?? "System") ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

<?php else: ?>
  <h1>Products</h1>
  <form method="GET" class="inline">
    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search products...">
    <select name="category" onchange="this.form.submit()">
      <option value="">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat["name"]) ?>" <?= $selectedCategory === $cat["name"] ? "selected" : "" ?>>
          <?= htmlspecialchars($cat["name"]) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
    <?php if ($q !== "" || $selectedCategory !== ""): ?>
      <a href="index.php" class="button secondary">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (empty($products)): ?>
    <p class="hint">No products found.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>Category</th>
          <th class="num">Price</th>
          <th class="num">In Stock</th>
          <?php if ($role === "customer"): ?><th class="num quantity-column">In Cart</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($p["name"]) ?></strong><br>
              <span class="hint"><?= htmlspecialchars($p["description"]) ?></span>
            </td>
            <td><?= htmlspecialchars($p["category_name"]) ?></td>
            <td class="num">$<?= number_format($p["price"], 2) ?></td>
            <td class="num"><?= $p["on_hand"] ?></td>
            <?php if ($role === "customer"): ?>
              <td class="num quantity-column">
                <?php if ($p["cart_quantity"] > 0): ?>
                  <form method="POST" class="inline">
                    <input type="hidden" name="product_id" value="<?= $p["id"] ?>">
                    <button type="submit" name="remove_from_cart" class="small secondary" aria-label="Decrease quantity of <?= htmlspecialchars($p["name"]) ?>">-</button>
                  </form>
                <?php else: ?>
                  <button type="button" class="small secondary" disabled aria-label="No <?= htmlspecialchars($p["name"]) ?> in cart">-</button>
                <?php endif; ?>
                <span class="quantity-value"><?= (int) $p["cart_quantity"] ?></span>
                <?php if ($p["on_hand"] > 0): ?>
                  <form method="POST" class="inline">
                    <input type="hidden" name="product_id" value="<?= $p["id"] ?>">
                    <button type="submit" name="add_to_cart" class="small" aria-label="Increase quantity of <?= htmlspecialchars($p["name"]) ?>">+</button>
                  </form>
                <?php else: ?>
                  <button type="button" class="small" disabled aria-label="<?= htmlspecialchars($p["name"]) ?> is out of stock">+</button>
                  <span class="warn">Out of Stock</span>
                <?php endif; ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
<?php endif; ?>

</main></body></html>