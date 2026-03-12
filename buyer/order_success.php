<?php
session_start();

// Connect to DB
$conn = mysqli_connect('localhost', 'root', '', 'dhukuti_nepal');
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Check if order_id is present
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    echo "<h2>Invalid Order</h2>";
    exit();
}

$order_id = intval($_GET['order_id']);

// Fetch order details
$order_sql = "
    SELECT 
        o.order_id, 
        o.order_date, 
        o.total_amount, 
        o.status, 
        b.fname, 
        b.email, 
        b.contact_number,
        d.full_name,
        d.city,
        d.address,
        d.order_note,
        d.payment_method,
        d.phone
    FROM dhukuti_orders o
    JOIN dhukuti_buyer b 
        ON o.buyer_id = b.buyer_id
    JOIN dhukuti_order_details d
        ON o.order_id = d.order_id
    WHERE o.order_id = ?
";
$stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);
mysqli_stmt_close($stmt);

if (!$order) {
    echo "<h2>Order Not Found</h2>";
    exit();
}

// Fetch order items
$item_sql = "
    SELECT oi.quantity, oi.price_at_order, 
           p.name AS pname, 
           p.image AS pimage
    FROM dhukuti_order_items oi
    JOIN dhukuti_product p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
";

$stmt = mysqli_prepare($conn, $item_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$item_result = mysqli_stmt_get_result($stmt);

$order_items = [];
while ($row = mysqli_fetch_assoc($item_result)) {
    $order_items[] = $row;
}
mysqli_stmt_close($stmt);

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Success - Dhukuti Nepal</title>
    <link rel="stylesheet" href="checkout.css">
    <style>
        .success-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 20px;
            border: 2px solid green;
            border-radius: 10px;
            background-color: #f0fff0;
            text-align: center;
        }
        .order-items {
            text-align: left;
            margin-top: 20px;
        }
        .order-items img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            margin-right: 10px;
        }
        .order-summary {
            margin-top: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="success-container">
    <h2>Thank You for Your Order!</h2>
    <p>Your order has been placed successfully.</p>

    <h3>Order Details</h3>
    <p><strong>Order ID:</strong> <?php echo $order['order_id']; ?></p>
    <p><strong>Date:</strong> <?php echo $order['order_date']; ?></p>
   
    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
    <p><strong>City:</strong> <?php echo htmlspecialchars($order['city']); ?></p>
<p><strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
<p><strong>Order Note:</strong> <?php echo htmlspecialchars($order['order_note']); ?></p>
<p><strong>Status:</strong> <?php echo $order['status']; ?></p>

    <div class="order-items">
        <h3>Items Purchased</h3>
        <?php foreach ($order_items as $item): ?>
            <div style="display:flex; align-items:center; margin-bottom:10px;">
            <img src="/dhukuti-nepal/images/<?php echo htmlspecialchars($item['pimage']); ?>" alt="">

                <div>
                    <p><strong><?php echo htmlspecialchars($item['pname']); ?></strong></p>
                    <p>Rs <?php echo $item['price_at_order']; ?> x <?php echo $item['quantity']; ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="order-summary">
        <p>Total Amount: Rs <?php echo $order['total_amount']; ?></p>
    </div>

    <a href="../index.php" style="display:inline-block; margin-top:15px; padding:10px 20px; background:green; color:white; text-decoration:none; border-radius:5px;">
        Continue Shopping
    </a>
</div>

</body>
</html>