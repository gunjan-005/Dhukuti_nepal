<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include '../db.php';

// Ensure the seller is logged in
if (!isset($_SESSION['s_id'])) {
    header("Location: ../register/login.php");
    exit;
}

$seller_id = $_SESSION['s_id'];

// Fetch only this seller's orders
$sql = "
    SELECT 
        pay.payment_id,
        pay.product_name,
        oi.quantity,
        pay.amount,
        pay.buyer_id,
        pay.delivery_status,
        pay.payment_date
    FROM dhukuti_payment pay
    JOIN dhukuti_product p ON pay.product_name = p.name
    JOIN dhukuti_order_items oi ON oi.product_id = p.product_id
    WHERE p.seller_id = ?
    ORDER BY pay.payment_date DESC
";


$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL error: " . $conn->error);
}

$stmt->bind_param("i", $seller_id);
$stmt->execute();
$orders_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order Tracking</title>
  <link rel="stylesheet" href="ordertracking.css" />
</head>
<body>
  <!-- Navbar -->
  <div class="navbar">
    <div class="logo">
      <img src="../images/logo.jpeg" width="100px">
    </div>
    <nav>
      <ul>
        <li><a href="../about.html">ABOUT US</a></li>
      </ul>
    </nav>
    <div class="search-bar">
      <form action="#" method="get">
        <input type="text" placeholder="Search products">
        <button type="submit">Search</button>
      </form>
    </div>
    <div class="side-logo">
      <a href="#logoutModal"><img src="../images/people.png" style="cursor:pointer;"></a>
      <span class="username"><?php echo $_SESSION['bname']; ?></span>
    </div>
  </div>

  <div class="dashboard">
    <div class="sidebar">
      <h2>Seller Dashboard</h2>
      <a href="../Seller/sellerdashboard.php">Post Product</a>
      <a href="#">Order Tracking</a>
      <a href="../Seller/productlisting.php">Product Listing</a>
      <a href="../register/logout.php" class="logout">Log-out</a>
    </div>

    <div class="main-content">
      <div class="orders-container">
        <?php if ($orders_result->num_rows > 0): ?>
          <table>
            <thead>
              <tr>
                <th>Payment ID</th>
                <th>Product Name</th>
                <th>Quantity</th>
                <th>Buyer ID</th>
                <th>Order Date</th>
                <th>Total Amount</th>
                <th>Delivery Status</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($payment = $orders_result->fetch_assoc()): ?>
                <tr>
                  <td><?php echo $payment['payment_id']; ?></td>
                  <td><?php echo $payment['product_name']; ?></td>
                  <td><?php echo $payment['quantity']; ?></td>
                  <td><?php echo $payment['buyer_id']; ?></td>
                  <td><?php echo $payment['payment_date']; ?></td>
                  <td><?php echo $payment['amount']; ?></td>
                  <td><?php echo $payment['delivery_status']; ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p>No orders found for your products.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
