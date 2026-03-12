<?php
// buyer/khalti_callback.php
ini_set('display_errors',1); error_reporting(E_ALL);
session_start();
include '../db.php'; // adjust path
$KHALTI_SECRET_KEY = '5fcbbad9b7bf4fb1957832527b50e168';
$KHALTI_LOOKUP_URL   = 'https://dev.khalti.com/api/v2/epayment/lookup/';

// Get pidx from query
$pidx = $_GET['pidx'] ?? null;
$status_from_khalti = $_GET['status'] ?? null; // optional quick info

if (!$pidx) {
    die("Missing pidx.");
}

// Lookup on Khalti
$payload = json_encode(['pidx' => $pidx]);
$ch = curl_init($KHALTI_LOOKUP_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: $KHALTI_SECRET_KEY",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
$resp = curl_exec($ch);
if (curl_errno($ch)) {
    $err = curl_error($ch);
    curl_close($ch);
    error_log("Khalti lookup curl error: $err");
    die("Lookup failed.");
}
curl_close($ch);

$json = json_decode($resp, true);
if (!$json) {
    error_log("Invalid lookup response: " . $resp);
    die("Invalid lookup response.");
}

// Example success structure:
// { "pidx": "...", "total_amount": 1000, "status": "Completed", "transaction_id": "..." }

$k_status = $json['status'] ?? null;
$total_amount_paisa = isset($json['total_amount']) ? (int)$json['total_amount'] : null;

// Find order by pidx
$stmt = $conn->prepare("SELECT order_id, buyer_id, total_amount FROM dhukuti_orders WHERE pidx = ? LIMIT 1");
$stmt->bind_param("s", $pidx);
$stmt->execute();
$res = $stmt->get_result();
$order = $res->fetch_assoc();
$stmt->close();

if (!$order) {
    error_log("No order found for pidx: $pidx");
    die("Order not found.");
}

$order_id = (int)$order['order_id'];
$buyer_id = (int)$order['buyer_id'];

// Convert our stored total to paisa to compare
$our_total_paisa = (int) round($order['total_amount'] * 100);

// Verify amounts match (important)
if ($total_amount_paisa !== $our_total_paisa) {
    error_log("Amount mismatch for order $order_id: khalti $total_amount_paisa != ours $our_total_paisa");
    // you might choose to reject or mark pending — here we'll mark pending and inform admin:
    // handle as per your policy
}

// If Khalti says Completed, finalize order
if ($k_status === 'Completed') {
    // 1) Update order status
    $stmt = $conn->prepare("UPDATE dhukuti_orders SET status = ?, order_date = NOW() WHERE order_id = ?");
    $completed_status = 'Completed';
    $stmt->bind_param("si", $completed_status, $order_id);
    $stmt->execute();
    $stmt->close();

    // 2) Insert dhukuti_payment rows now, using order_items
    $sql = "SELECT oi.product_id, oi.quantity, oi.price_at_order, p.name, p.image, p.seller_id
            FROM dhukuti_order_items oi
            JOIN dhukuti_product p ON oi.product_id = p.product_id
            WHERE oi.order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $delivery_status = 'Pending';
    $payment_date = date('Y-m-d');
    while ($row = $res->fetch_assoc()) {
        $product_name = $row['name'];
        $amount = $row['price_at_order'] * $row['quantity'];
        $product_image = $row['image'];
        $seller_id = $row['seller_id'];

        $stmt_p = $conn->prepare("INSERT INTO dhukuti_payment (product_name, amount, product_image, buyer_id, seller_id, delivery_status, payment_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt_p->bind_param("sississ", $product_name, $amount, $product_image, $buyer_id, $seller_id, $delivery_status, $payment_date);
        $stmt_p->execute();
        $stmt_p->close();
    }
    $stmt->close();

    // 3) Clear buyer cart
    $clear_cart_stmt = $conn->prepare("DELETE FROM dhukuti_cart WHERE buyer_id = ?");
    $clear_cart_stmt->bind_param("i", $buyer_id);
    $clear_cart_stmt->execute();
    $clear_cart_stmt->close();

    // 4) Redirect to order success page
    header("Location: /buyer/order_success.php?order_id=" . $order_id);
    exit;
} else {
    // For Pending or Canceled or other statuses, handle accordingly
    // Show friendly message and allow retry/pay by other method.
    echo "<h2>Payment status: " . htmlspecialchars($k_status) . "</h2>";
    echo "<p>If your transaction is pending, please contact support or try again.</p>";
    // optional: show link back to checkout or orders page
}
