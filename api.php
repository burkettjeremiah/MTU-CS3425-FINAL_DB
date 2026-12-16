<?php
header("Content-Type: application/json");
require "db.php";

$action = $_GET["action"] ?? "";
$data = json_decode(file_get_contents("php://input"), true);

if ($action === "products") {
    $q = "%" . ($_GET["q"] ?? "") . "%";
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ?");
    $stmt->execute([$q]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

elseif ($action === "login") {
    $stmt = $pdo->prepare("SELECT id, username, role, needs_password_reset FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$data["username"], hash("sha256", $data["password"])]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(401);
        echo json_encode(["error" => "Invalid credentials"]);
    } else {
        echo json_encode($user);
    }
}

elseif ($action === "register") {
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
        $stmt->execute([$data["username"], hash("sha256", $data["password"])]);
        echo json_encode(["success" => true]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(["error" => "Username already taken"]);
    }
}

elseif ($action === "update_stock") {
    if (($_SESSION["role"] ?? null) !== "employee"
        || !isset($_SESSION["user_id"])) {
        http_response_code(403);
        echo json_encode(["error" => "Employee login required"]);
        exit;
    }

    $productId = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
    $newStock = filter_var($data["stock"] ?? null, FILTER_VALIDATE_INT);

    if ($productId === false || $productId < 1
        || $newStock === false || $newStock < 0) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid product ID or stock value"]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT on_hand FROM stock WHERE id = ? FOR UPDATE"
        );
        $stmt->execute([$productId]);
        $oldStock = $stmt->fetchColumn();

        if ($oldStock === false) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(["error" => "Stock row not found"]);
            exit;
        }

        $oldStock = (int) $oldStock;

        if ($oldStock !== $newStock) {
            $pdo->prepare("UPDATE stock SET on_hand = ? WHERE id = ?")
                ->execute([$newStock, $productId]);

            $pdo->prepare("
                INSERT INTO product_history
                    (product_id, action, employee_id, old_stock, new_stock)
                VALUES (?, 'UPDATE', ?, ?, ?)
            ")->execute([$productId, $_SESSION["user_id"], $oldStock, $newStock]);
        }

        $pdo->commit();
        echo json_encode(["success" => true]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        http_response_code(500);
        echo json_encode(["error" => "Stock update failed"]);
    }
}

elseif ($action === "checkout") {
    $orderNum = "ORD-" . rand(100000, 999999);
    $stmt = $pdo->prepare("INSERT INTO orders (order_number, user_id) VALUES (?, ?)");
    $stmt->execute([$orderNum, $data["userId"]]);
    $orderId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price) VALUES (?, ?, ?)");
    foreach ($data["items"] as $item) {
        $itemStmt->execute([$orderId, $item["id"], $item["price"]]);
    }
    echo json_encode(["orderNumber" => $orderNum]);
}
