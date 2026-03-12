<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include '../db.php';

// Ensure seller is logged in
if (!isset($_SESSION['s_id'])) {
    header("Location: ../register/login.php");
    exit();
}

$seller_id = $_SESSION['s_id'];

// Show delete success/error messages if any
if (isset($_SESSION['delete_success'])) {
    echo '<p style="color:green; text-align:center; margin-top: 10px;">' . $_SESSION['delete_success'] . '</p>';
    unset($_SESSION['delete_success']);
}
if (isset($_SESSION['delete_error'])) {
    echo '<p style="color:red; text-align:center; margin-top: 10px;">' . $_SESSION['delete_error'] . '</p>';
    unset($_SESSION['delete_error']);
}

// Fetch products for this seller
$sql = "
    SELECT product_id, name, price, description, image
    FROM dhukuti_product
    WHERE seller_id = ?
    ORDER BY product_id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Seller Product Listing</title>
  <link rel="stylesheet" href="productlisting.css" />
  <style>
    /* Delete Button Style */
    .delete-btn {
      padding: 6px 12px;
      background-color: #4a3c31;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    .delete-btn:hover {
      background-color: #362c22;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <div class="navbar">
    <div class="logo">
      <img src="../images/logo.jpeg" width="100px" alt="Logo">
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
      <a href="#logoutModal"><img src="../images/people.png" style="cursor:pointer;" alt="Profile"></a>
      <span class="username"><?php echo htmlspecialchars($_SESSION['bname'] ?? 'Seller'); ?></span>
    </div>
  </div>

  <div class="dashboard">
    <div class="sidebar">
      <h2>Seller Dashboard</h2>
      <a href="../Seller/sellerdashboard.php">Post Product</a>
      <a href="../Seller/ordertracking.php">Order Tracking</a>
      <a href="../Seller/productlisting.php" class="active">Product Listing</a>
      <a href="../register/logout.php" class="logout">Log-out</a>
    </div>

    <div class="main-content">
      <div class="products-container">
        <?php if ($result->num_rows > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Product ID</th>
              <th>Name</th>
              <th>Price</th>
              <th>Description</th>
              <th>Image</th>
              <th>Delete</th> <!-- new column -->
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?php echo $row['product_id']; ?></td>
              <td><?php echo htmlspecialchars($row['name']); ?></td>
              <td>Rs. <?php echo htmlspecialchars($row['price']); ?></td>
              <td><?php echo htmlspecialchars($row['description']); ?></td>
              <td>
                <?php if (!empty($row['image'])): ?>
                  <img src="../upload/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" width="80">
                <?php else: ?>
                  No Image
                <?php endif; ?>
              </td>
              <td>
                <form action="delete_product.php" method="post" onsubmit="return confirm('Are you sure you want to delete this product?');">
                  <input type="hidden" name="delete_id" value="<?php echo $row['product_id']; ?>">
                  <button type="submit" class="delete-btn">Delete</button>
                </form>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
        <?php else: ?>
          <p style="text-align:center;">No products found. <a href="sellerdashboard.php">Post one now</a>.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
