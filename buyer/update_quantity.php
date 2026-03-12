<?php
session_start();
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", '', "dhukuti_nepal");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
$change  = isset($_POST['change']) ? intval($_POST['change']) : 0;

if ($cart_id <= 0 || $change === 0) {
    echo json_encode(["success" => false, "error" => "Invalid cart_id or change"]);
    exit;
}

// LOGGED-IN USER
if (isset($_SESSION['b_id'])) {
    $buyer_id = $_SESSION['b_id'];

    // Get product & quantity
    $stmt = $conn->prepare("SELECT quantity FROM dhukuti_cart WHERE cart_id = ? AND buyer_id = ?");
    $stmt->bind_param("ii", $cart_id, $buyer_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        echo json_encode(["success" => false, "error" => "Item not found in your cart."]);
        exit;
    }
    $current_quantity = (int)$res->fetch_assoc()['quantity'];
    $stmt->close();

    $new_quantity = $current_quantity + $change;

    if ($new_quantity <= 0) {
        $del = $conn->prepare("DELETE FROM dhukuti_cart WHERE cart_id = ? AND buyer_id = ?");
        $del->bind_param("ii", $cart_id, $buyer_id);
        $del->execute();
        $del->close();
        echo json_encode(["success" => true, "message" => "Item removed from cart."]);
    } else {
        $upd = $conn->prepare("UPDATE dhukuti_cart SET quantity = ? WHERE cart_id = ? AND buyer_id = ?");
        $upd->bind_param("iii", $new_quantity, $cart_id, $buyer_id);
        $upd->execute();
        $upd->close();
        echo json_encode(["success" => true, "message" => "Quantity updated."]);
    }
}
// GUEST USER
else {
    $product_id = $cart_id; // in session cart, cart_id == product_id
    if (!isset($_SESSION['cart'][$product_id])) {
        echo json_encode(["success" => false, "error" => "Item not found in session cart."]);
        exit;
    }

    $_SESSION['cart'][$product_id]['quantity'] += $change;

    if ($_SESSION['cart'][$product_id]['quantity'] <= 0) {
        unset($_SESSION['cart'][$product_id]);
        echo json_encode(["success" => true, "message" => "Item removed from cart."]);
    } else {
        echo json_encode(["success" => true, "message" => "Quantity updated."]);
    }
}

$conn->close();