<?php
session_start();
?>
<?php
// Success toast  shown when a product is uploaded successfully.
if (isset($_SESSION['product_success'])) {
    echo '
    <div id="toast" style="
        position: fixed;
        top: 20px;
        right: 20px;
        background-color: #d4edda;
        color: #155724;
        padding: 15px 20px;
        border-left: 5px solid #28a745;
        border-radius: 5px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        font-family: sans-serif;
        z-index: 9999;
    ">
         Your product has been uploaded successfully!
    </div>
    <script>
        setTimeout(function() {
            document.getElementById("toast").style.display = "none";
        }, 3000);
    </script>
    ';
    unset($_SESSION['product_success']);
}

// Delete toast
if (isset($_SESSION['delete_message'])) {
    echo '
    <div id="toast-delete" style="
        position: fixed;
        top: 20px;
        right: 20px;
        background-color: #f8d7da;
        color: #721c24;
        padding: 15px 20px;
        border-left: 5px solid #dc3545;
        border-radius: 5px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        font-family: sans-serif;
        z-index: 9999;
    ">
        Your product has been deleted
    </div>
    <script>
        setTimeout(function() {
            document.getElementById("toast-delete").style.display = "none";
        }, 3000);
    </script>';
    unset($_SESSION['delete_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Seller Dashboard</title>
  <link rel="stylesheet" href="sellerdashboard.css">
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
    <?php
      if (isset($_SESSION['bname'])) {
        echo '<div class="side-logo">
                <a href="#logoutModal"><img src="../images/people.png" style="cursor:pointer;"></a>
                <span class="username">'.htmlspecialchars($_SESSION['bname']).'</span>
              </div>';
      }
    ?>
  </div>

  <!-- Main Layout -->
  <div class="dashboard">
    
    <!-- Sidebar -->
    <div class="sidebar">
      <h2>Seller Dashboard</h2>
      <a href="#">Post Product</a>
      <a href="../Seller/ordertracking.php">Order Tracking</a>
      <a href="../Seller/productlisting.php">Product Listing</a>
      <a href="../register/logout.php" class="logout">Log-out</a>
    </div>

    <!-- Main Content Area -->
    <div class="main-content">
      <div class="form-section">

        <!-- Upload Product -->
        <div class="upload-container">
          <h1>Upload Product</h1>
          <form action="upload_product.php" method="post" enctype="multipart/form-data">
            <label for="image">Product Image:</label>
            <input type="file" id="image" name="image" required>

            <label for="name">Product Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="desc">Description:</label>
            <textarea id="desc" name="desc" required></textarea>

            <label for="price">Price (Rs):</label>
            <input type="number" id="price" name="price" required>

            <label for="category">Category:</label>
            <select id="category" name="category" required>
              <option value="">-- Select Category --</option>
              <option value="1">Handicrafts</option>
              <option value="2">Gifts & Souvenirs</option>
              <option value="3">Accessories</option>
              <option value="4">Health and Wellness</option>
              <option value="5">Food & Beverages</option>
            </select>

            <button type="submit">Upload</button>
          </form>
        </div>


      </div>
    </div>
  </div>

</body>
</html>
