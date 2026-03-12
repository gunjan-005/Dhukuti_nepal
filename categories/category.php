<?php
session_start();
include '../db.php';  // adjust path as needed

// Check if 'category' param exists
if (!isset($_GET['category']) || empty(trim($_GET['category']))) {
    die("No category specified.");
}

// Replace underscores (_) with spaces to match DB names
$categoryName = str_replace('_', ' ', trim($_GET['category']));

// Prepare case-insensitive lookup for category_id
$stmt = $conn->prepare("SELECT category_id FROM dhukuti_category WHERE LOWER(category_name) = LOWER(?)");
$stmt->bind_param("s", $categoryName);
$stmt->execute();
$stmt->bind_result($categoryId);

if (!$stmt->fetch()) {
    die("Category not found.");
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo htmlspecialchars($categoryName); ?></title>
<link rel="stylesheet" href="Gifts & Souvenirs.css" />
<style>
  /* Basic styles for product cards */
  .product-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 65px;
  }
  .product-card {
    border: 1px solid #ddd;
    padding: 12px;
    width: 290px;
    box-sizing: border-box;
  }
  .product-img-container img {
    width: 100%;
    height: auto;
  }
  .product-img-container {
  width: 100%;
  height: 300px; /* Fixed height */
  overflow: hidden;
  border-radius: 8px;
}

.product-img-container img {
  width: 100%;
  height: 100%;
  object-fit: cover; /* Crops without distortion */
  display: block;
}
.side-logo {
  display: flex; /*Allows easy alignment of logo elements horizontally.*/
  align-items: center; /* makes icons and initials vertically centered */
}

.username {
  font-weight: bold;
  font-size: 14px;
  margin: 0 8px;
  display: flex;
  align-items: center; /* ensures text inside is vertically centered */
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
            <li><a href="">CONTACT US</a></li>
        </ul>
    </nav>
    <div class="search-bar">
        <form action="" method="get">
            <input type="hidden" name="category" value="<?php echo urlencode($_GET['category']); ?>">
            <input type="text" placeholder="Search products" name="search">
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

  <h2 class="category-title"><?php echo htmlspecialchars($categoryName); ?></h2>

  <main class="product-grid"></main>

  <script>
    const categoryId = <?php echo json_encode($categoryId); ?>;
    const urlParams = new URLSearchParams(window.location.search);
    const searchTerm = urlParams.get('search')?.toLowerCase() || '';

    fetch("../main.php")
      .then(response => response.json())
      .then(data => {
        const grid = document.querySelector(".product-grid");
        grid.innerHTML = ''; // clear previous products

        data.products.forEach(product => { 
          if (product.category_id == categoryId) {
            if (
              searchTerm &&
              !product.name.toLowerCase().includes(searchTerm) &&
              !product.description.toLowerCase().includes(searchTerm)
            ) {
              return; // skip non-matching products
            }

            const card = document.createElement("div");
            card.className = "product-card";
            card.innerHTML = `
            <a href="../Product/product.php?id=${product.product_id}" style="text-decoration:none; color:inherit;">
              <div class="product-img-container">
                <img src="../upload/${product.image}" alt="${product.name}" />
              </div>
              <h3>${product.name}</h3>
              <p><strong>Rs. ${product.price}</strong></p>
              <button class="add-to-cart-btn" data-id="${product.product_id}">Show more</button>
            `;
            grid.appendChild(card);
          }
        });

        if (!grid.hasChildNodes()) {
          grid.innerHTML = '<p>No products found in this category.</p>';
        }
      })
      .catch(error => {
        console.error("Failed to load products:", error);
        document.querySelector(".product-grid").innerHTML = "<p>Failed to load products.</p>";
      });
  </script>

</body>
</html>