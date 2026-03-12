<?php
session_start();
header('Content-Type: application/json');

// Database connection
$conn = new mysqli("localhost", "root", '', "dhukuti_nepal");
$products = [];

if ($conn->connect_error) {
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

if (isset($_SESSION['b_id'])) {
    // Logged-in user: fetch from database
    $buyer_id = $_SESSION['b_id'];
    $sql = "SELECT c.cart_id, c.product_id, p.name, p.price, c.quantity
            FROM dhukuti_cart c
            JOIN dhukuti_product p ON c.product_id = p.product_id
            WHERE c.buyer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'cart_id' => (int)$row['cart_id'],  // ✅ Actual cart table ID
            'product_id' => (int)$row['product_id'],
            'name' => $row['name'],
            'price' => (float)$row['price'],
            'quantity' => (int)$row['quantity']
        ];
    }
    $stmt->close();
} else {
    // Guest user: use session
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $product_id => $item) {
            $products[] = [
                'cart_id' => (int)$product_id, // product_id acts as cart_id for guest cart
                'product_id' => (int)$product_id,
                'name' => $item['name'],
                'price' => (float)$item['price'],
                'quantity' => (int)$item['quantity']
            ];
        }
    }
}

echo json_encode($products);
$conn->close();