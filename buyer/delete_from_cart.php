<?php
session_start();
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", '', "dhukuti_nepal");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$cart_id = isset($_GET['cart_id']) ? intval($_GET['cart_id']) : 0;
if ($cart_id <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid cart_id"]);
    exit;
}

// LOGGED-IN USER
if (isset($_SESSION['b_id'])) {
    $buyer_id = $_SESSION['b_id'];

    $stmt = $conn->prepare("DELETE FROM dhukuti_cart WHERE cart_id = ? AND buyer_id = ?");
    $stmt->bind_param("ii", $cart_id, $buyer_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode(["success" => true, "message" => "Item removed from cart."]);
    } else {
        echo json_encode(["success" => false, "error" => "Item not found in your cart."]);
    }
    $stmt->close();
}
// GUEST USER
else {
    $product_id = $cart_id;
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        echo json_encode(["success" => true, "message" => "Item removed from session cart."]);
    } else {
        echo json_encode(["success" => false, "error" => "Item not found in session cart."]);
    }
}

$conn->close();
