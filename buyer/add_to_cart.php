<?php
session_start();
$conn = mysqli_connect('localhost', 'root', '', 'dhukuti_nepal');

if (!$conn) {
    die(json_encode(["success" => false, "error" => mysqli_connect_error()]));
}

$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

if ($product_id <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid product ID"]);
    exit();
}

// Get product details
$query = "SELECT name, price FROM dhukuti_product WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    echo json_encode(["success" => false, "error" => "Product not found"]);
    exit();
}

// LOGGED-IN USER → store in DB
if (isset($_SESSION['b_id'])) {
    $buyer_id = $_SESSION['b_id'];

    // Check if already in cart
    $check = $conn->prepare("SELECT quantity FROM dhukuti_cart WHERE buyer_id = ? AND product_id = ?");
    $check->bind_param("ii", $buyer_id, $product_id);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $new_qty = $row['quantity'] + $quantity;
        $update = $conn->prepare("UPDATE dhukuti_cart SET quantity = ? WHERE buyer_id = ? AND product_id = ?");
        $update->bind_param("iii", $new_qty, $buyer_id, $product_id);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare("INSERT INTO dhukuti_cart (buyer_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $buyer_id, $product_id, $quantity);
        $insert->execute();
        $insert->close();
    }
    $check->close();

    echo json_encode(["success" => true, "message" => "Product added to cart"]);
}
// GUEST USER → store in session
else {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = [
            "name" => $product['name'],
            "price" => $product['price'],
            "quantity" => $quantity
        ];
    }

    echo json_encode(["success" => true, "message" => "Product added to cart"]);
}

$conn->close();
exit;
?>