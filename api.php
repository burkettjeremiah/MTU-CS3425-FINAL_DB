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
    $stmt->execute([$data["username"], $data["password"]]);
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
        $stmt->execute([$data["username"], $data["password"]]);
        echo json_encode(["success" => true]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(["error" => "Username already taken"]);
    }
}

elseif ($action === "update_stock") {
    $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->execute([$data["stock"], $data["id"]]);
    echo json_encode(["success" => true]);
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
