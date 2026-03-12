<?php
session_start();
include(__DIR__ . '/../db.php');

$product_id = $_GET['id'] ?? 0;
$product = null;

if ($product_id) {
  // Fetch product with seller business name
  $stmt = $conn->prepare("
      SELECT p.product_id, p.name, p.price, p.description, p.stock_status, 
             p.image, p.upload_date, p.category_id, p.seller_id,
             s.business_name AS seller_name
      FROM dhukuti_product p
      JOIN dhukuti_seller s ON p.seller_id = s.seller_id
      WHERE p.product_id = ?
  ");
  $stmt->bind_param("i", $product_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $product = $result->fetch_assoc();
  $stmt->close();
}

if (!$product) {
    http_response_code(404);
    echo "Product not found.";
    exit;
}
// Generate seller initials from business_name
$sellerInitials = '';
if (!empty($product['seller_name'])) {
    $parts = explode(' ', $product['seller_name']);
    foreach ($parts as $p) {
        if (!empty($p)) {
            $sellerInitials .= strtoupper($p[0]);
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($product['name']) ?></title>
  <link rel="stylesheet" href="../style.css">
  <link rel="stylesheet" href="productwithreview.css">
  <style>
    /* Seller initials circle */
    .seller-circle {
        width: 30px;
        height: 30px;
        background-color: #7f5d3b;
        color: white;
        font-weight: bold;
        font-size: 13px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 5px;
    }
    .product-by {
        margin-top: 15px;
        margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <div class="navbar">
  <div class="logo">
  <a href="../index.php">
    <img src="../images/logo.jpg" width="100px" alt="Dhukuti Nepal Logo">
  </a>
</div>
    <nav>
      <ul>
        <li><a href="../about.php">ABOUT US</a></li>
        <li><a href="#">CONTACT US</a></li>
      </ul>
    </nav>
    <div class="search-bar">
      <form action="../search.php" method="get">
      <input type="text" name="query" placeholder="Search products" required>
        <button type="submit">Search</button>
      </form>
    </div>
    <div class="side-logo">
    <?php
  if (isset($_SESSION['b_id'])) {
    $fnameInitial = substr($_SESSION['fname'], 0, 1);
    $lnameInitial = substr($_SESSION['lname'], 0, 1);
    $initials = strtoupper($fnameInitial . $lnameInitial);
    echo '<div class="side-logo">
            <a href="#logoutModal"><img src="../images/people.png" style="cursor:pointer;"></a>
            <span class="username">' . $initials . '</span>
            <a href="../cart.php"><img src="../images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  } else {
    echo '<div class="side-logo">
            <a href="#loginModal"><img src="../images/people.png" style="cursor:pointer;"></a>
            <a href="../cart.php"><img src="../images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  }
  ?>
    </div>
  </div>

  <!-- Product Container -->
  <div class="product-container">
    <div class="product-image">
      <img src="../upload/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    </div>
    <div class="product-info">
      <h2><?= htmlspecialchars($product['name']) ?></h2>
      <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
      <p><strong>Rs. <?= htmlspecialchars($product['price']) ?></strong></p>

      <button id="addToCartBtn">Add to Cart</button>
      <button id="buyNowBtn">Buy Now</button>

      <!-- Product by seller -->
      <div class="product-by">
        <strong>Product by:</strong>
        <span class="seller-circle"><?= htmlspecialchars($sellerInitials) ?></span>
        <?= htmlspecialchars($product['seller_name']) ?>
      </div>

      <!-- Review Form -->
      <div class="review-section">
        <h3>Leave a Review</h3>
        <form id="reviewForm" method="POST" action="submit_review.php">
          <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">
          <input type="hidden" name="buyer_id" value="1"> <!-- Replace with session user ID -->

          <label>Rating:</label>
          <select name="rating" required>
            <option value="5">⭐⭐⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="2">⭐⭐</option>
            <option value="1">⭐</option>
          </select>

          <label>Comment:</label>
          <textarea name="comment" placeholder="Write your review here..." required></textarea>

          <button type="submit">Submit Review</button>
        </form>
      </div>

      <!-- Show Reviews -->
      <h3>Customer Reviews</h3>
      <div id="reviews">
        <?php
        $stmt = $conn->prepare("SELECT rating, comment, review_date FROM dhukuti_review WHERE product_id = ? ORDER BY review_date DESC");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $reviews_result = $stmt->get_result();
        if ($reviews_result->num_rows > 0) {
            while ($review = $reviews_result->fetch_assoc()) {
                echo '<div class="review">';
                echo '<p><strong>Rating:</strong> ' . str_repeat('⭐', intval($review['rating'])) . '</p>';
                echo '<p>' . htmlspecialchars($review['comment']) . '</p>';
                echo '<p><small>' . htmlspecialchars($review['review_date']) . '</small></p>';
                echo '</div>';
            }
        } else {
            echo "<p>No reviews yet for this product.</p>";
        }
        $stmt->close();
        $conn->close();
        ?>
      </div>
    </div>
  </div>

  <script>
document.addEventListener("DOMContentLoaded", () => {
    const productId = <?= $product['product_id'] ?>;

    // Function to send add-to-cart request
    function addToCart(productId, quantity = 1) {
        return fetch("../buyer/add_to_cart.php", {
            method: "POST",
            credentials: "include",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `product_id=${productId}&quantity=${quantity}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                return true; // success
            } else {
                if (data.error === "Please log in first") {
                    window.location.hash = "loginModal";
                } else {
                    alert("Error: " + data.error);
                }
                return false;
            }
        })
        .catch(error => {
            console.error("Error adding to cart:", error);
            return false;
        });
    }

    // Add to Cart button click
    const addBtn = document.getElementById("addToCartBtn");
    if (addBtn) {
        addBtn.addEventListener("click", () => {
            addToCart(productId).then(success => {
                if (success) {
                    alert("Product added to cart!");
                }
            });
        });
    }

    // Buy Now button click
    const buyBtn = document.getElementById("buyNowBtn");
    if (buyBtn) {
        buyBtn.addEventListener("click", () => {
            addToCart(productId).then(success => {
                if (success) {
                    window.location.href = "/dhukuti-nepal/buyer/checkout.php";
                }
            });
        });
    }
});
</script>
