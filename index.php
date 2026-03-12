<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>DHUKUTI-NEPAL</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
  <link rel="stylesheet" href="style.css">
  <style>
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
    input[type=number] {
      -moz-appearance: textfield;
      appearance: textfield;
    }
  </style>
</head>
<body>
<?php session_start(); ?>
<div class="navbar">
  <div class="logo">
    <img src="images/main_logo.png" width="100px">
  </div>
  <nav>
    <ul>
      <li><a href="about.php">ABOUT US</a></li>
      <li><a href="#contact">CONTACT US</a></li>
    </ul>
  </nav>
  <div class="search-bar">
    <form action="search.php" method="get">
      <input type="text" name="query" placeholder="Search products" required>
      <button type="submit">Search</button>
    </form>
  </div>
  <?php
  if (isset($_SESSION['b_id'])) {
    $fnameInitial = substr($_SESSION['fname'], 0, 1);
    $lnameInitial = substr($_SESSION['lname'], 0, 1);
    $initials = strtoupper($fnameInitial . $lnameInitial);
    echo '<div class="side-logo">
            <a href="#logoutModal"><img src="images/people.png" style="cursor:pointer;"></a>
            <span class="username">' . $initials . '</span>
            <a href="cart.php"><img src="images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  } else {
    echo '<div class="side-logo">
            <a href="#loginModal"><img src="images/people.png" style="cursor:pointer;"></a>
            <a href="cart.php"><img src="images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  }
  ?>
</div>

<section class="hero">
<div class="container" style="width:100%; padding:0%">
  <div id="myCarousel" class="carousel slide" data-ride="carousel">
    <ol class="carousel-indicators">
      <li data-target="#myCarousel" data-slide-to="0" class="active"></li>
      <li data-target="#myCarousel" data-slide-to="1"></li>
      <li data-target="#myCarousel" data-slide-to="2"></li>
    </ol>

  
    <div class="carousel-inner">
    
      <div class="item active">
     
      
      <a href="#latest" ><img src="images/frontpage1.png" style="width:100%;"></a>
        
      </div>

      <div class="item">
      <a href="#latest" ><img src="images/frontpage2.png"  style="width:100%;"></a>
      

      </div>
    
      <div class="item">
      <a href="#latest" ><img src="images/frontpage3.png" style="width:100%;"></a>

      </div>
    </div>

   
    <a class="left carousel-control" href="#myCarousel" data-slide="prev">
      <span class="glyphicon glyphicon-chevron-left"></span>
      <span class="sr-only">Previous</span>
    </a>
    <a class="right carousel-control" href="#myCarousel" data-slide="next">
      <span class="glyphicon glyphicon-chevron-right"></span>
      <span class="sr-only">Next</span>
    </a>
  </div>
</div>
</div>
</section>


<div class="category-bar">
  <ul>
    <?php
    include 'db.php';

    $projectFolder = "/dhukuti-nepal"; // your project folder under htdocs
    $categoriesFolderPath = __DIR__ . '/categories/'; // adjust if index.php is elsewhere

    $result = mysqli_query($conn, "SELECT * FROM dhukuti_category");

    while ($row = mysqli_fetch_assoc($result)) {
      $categoryName = htmlspecialchars($row['category_name']);

      // Convert to lowercase and replace spaces with underscores
      $safeName = str_replace(' ', '_', $categoryName);
      // Remove special chars for filename safety if needed
      $safeName = preg_replace('/[^a-z0-9_]/', '', $safeName);

      // Check if category PHP file exists
      $specificFile = $categoriesFolderPath . $safeName . ".php";

      if (file_exists($specificFile)) {
        // Use specific existing category PHP page
        $categoryLink = $projectFolder . "/categories/" . $safeName . ".php";
      } else {
        // Use fallback dynamic category.php with query param
       $categoryLink = "categories/category.php?category=" . urlencode($categoryName);
      }

      echo "<li><a href='$categoryLink'>$categoryName</a></li>";
    }
    ?>
  </ul>
</div>

<div class="offer">
  <div class="offer-img">
    <img src="images/pashmina2.jpg" alt="Smart Band 4">
  </div>
  <div class="offer-text">
    <p>UP TO 20% OFF</p>
    <h1>Wrap Yourself in Elegance</h1>
    <small>Discover the timeless beauty of handcrafted Nepali Pashmina – soft as a whisper, warm as a hug.</small>
    <br><br>
    <a href="pashmina.html" class="btn">Buy Now →</a>
  </div>
</div>

<section class="products-section" id="featured">
  <div class="section-header">
    <h2>Popular Products</h2>
    <div class="underline"></div>
  </div>
  <div class="product-grid" id="featured-products"></div>
</section>

<script>
fetch('get_featured_products.php')
  .then(res => res.json())
  .then(products => {
    const container = document.getElementById('featured-products');
    container.innerHTML = ''; // Clear before adding

    products.forEach(product => {
      const productCard = document.createElement("div");
      productCard.className = "product-card";
      productCard.innerHTML = `
        <a href="./Product/product.php?id=${product.product_id}" style="text-decoration:none; color:inherit;">
          <div class="product-img-container">
            <img src="./upload/${product.image}" alt="${product.name}">
          </div>
          <h3>${product.name}</h3>
          <p><strong>Rs. ${product.price}</strong></p>
        </a>
        <small style="display:block; margin-top:5px; margin-bottom:5px;">
          ⭐ ${product.avg_rating} (${product.total_reviews} reviews)
        </small>
        <button class="add-to-cart-btn" data-id="${product.product_id}">Add to Cart</button>
      `;

      container.appendChild(productCard);
    });
  });
</script>






<section class="products-section2" id="latest">
  <div class="section-header2">
    <h2>Latest Products</h2>
    <div class="underline2"></div>
  </div>
  <div class="product-grid" id="latest-products">
    <!-- Dynamic content will load here -->
  </div>
</section>

<script>
fetch("main.php")
  .then(response => response.json())
  .then(data => {
    const latestGrid = document.querySelector("#latest-products");
    data.products.forEach(product => {
      const productCard = document.createElement("div");
      productCard.className = "product-card";
      productCard.innerHTML = `
        <a href="./Product/product.php?id=${product.product_id}" style="text-decoration:none; color:inherit;">
          <div class="product-img-container">
            <img src="./upload/${product.image}" alt="${product.name}">
          </div>
          <h3>${product.name}</h3>
          <p><strong>Rs. ${product.price}</strong></p>
        </a>
        <button class="add-to-cart-btn" data-id="${product.product_id}">Add to Cart</button>
      `;
      latestGrid.appendChild(productCard);
    });
    });
  // Handle add-to-cart clicks
document.addEventListener("click", function(event) {
  if (event.target.classList.contains("add-to-cart-btn")) {
    const productId = event.target.dataset.id;
    console.log("Clicked Product ID:", productId);
    fetch("./buyer/add_to_cart.php", { // ✅ FIXED PATH
      method: "POST",
      credentials: "include", // ✅ Keep session cookies
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `product_id=${productId}`
    })
    .then(res => res.json())
    .then(data => {
      console.log(data);
      if (data.success) {
        alert("Product added to cart!");
      } else if (data.error === "User not logged in") {
        window.location.hash = "loginModal";
      } else {
        alert("Error: " + data.error);
      }
    })
    .catch(error => {
      console.error("Error adding to cart:", error);
    });
  }
});

</script>
</section>
<!-- Trigger Buttons -->


<!-- Login Modal -->
<div id="loginModal" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>Login</h2>
    <form action="./register/login.php" method="POST">
      <input type="text" placeholder="Username" name="email" required>
      <input type="password" placeholder="Password" name="password" required>
        <button type="submit" name="login">Login</button>
    </form>
	<p class="forgot">
  <a href="#forgotPasswordModal" class="forgot-link">Forgot password?</a>

  </p>


    <p class="signup-text">
      Don't have an account?
      <a href="#signupChooser" class="underline-link">Sign up</a>
    </p>
  </div>
</div>
<!-- Forgot Password Modal -->
<div id="forgotPasswordModal" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>Forgot Password</h2>
    
    <form action="buyer/forgot_password.php" method="POST" onsubmit="return validatePassword()">
      <input type="email" name="email" placeholder="Your Email" required>
      <input type="password" name="new_password" placeholder="Enter New Password"
       pattern="^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$"
       title="Password must be at least 8 characters long, include at least one letter, one number, and one special character"
       required>
      <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
      <button type="submit">Submit</button>
    </form>
  </div>
</div>
<script>
function validatePassword() {
  const pass = document.querySelector('input[name="new_password"]').value;
  const confirm = document.querySelector('input[name="confirm_password"]').value;

  if (pass !== confirm) {
    alert("Passwords do not match!");
    return false;
  }
  return true;
}
</script>


<!-- Sign Up As Modal -->
<div id="signupChooser" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>Sign Up As</h2>
    <div class="button-container">
      <a href="#buyerSignup"><button>Buyer</button></a>
      <a href="#sellerSignup"><button>Seller</button></a>
    </div>
  </div>
</div>

<!-- logout As Modal -->
<div id="logoutModal" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>User</h2>
    <div class="button-container">
      <a href="./register/logout.php"><button>Logout</button></a>
      <a href="/dhukuti-nepal/profile.php"><button>Profile</button></a>
    </div>
  </div>
</div>



<!-- Buyer Signup Modal -->
<div id="buyerSignup" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>Sign Up</h2>
    <form action="./register/buyer_register.php" method="POST">
  <input type="text" name="fullname" placeholder="Full Name" required>
  <input type="email" name="email" placeholder="Email" required>
  <input type="text" name="contact_number" placeholder="Contact Number" required>
  <input type="text" name="esewa_account" placeholder="eSewa ID" required>
  <input type="password" name="password" placeholder="New Password" required>
  <input type="password" name="cpassword" placeholder="Re-enter Password" required>

  <button type="submit" name="buyer-register">Sign up</button>
</form>
  </div>
</div>


<!-- Seller Signup Modal -->
<div id="sellerSignup" class="modal">
  <div class="modal-content">
    <a href="#" class="close">&times;</a>
    <h2>Sign Up</h2>
    <form action="./register/seller_register.php" method="POST">
      <input type="text" name="b_name" placeholder="Business Name" required>
      <input type="text" name="b_address" placeholder="Business Address" required>
      <input type="email" name="email" placeholder="Email" required>
      <input type="number"name="phone"  placeholder="Phone Number" required>
      <input type="text" name="esewa_account" placeholder="eSewa ID" required>
      <input type="text" name="pan" placeholder="PAN Number" required>
      <input type="password" name="pass" placeholder="New Password" required>
      <input type="password" name="cpass" placeholder="Re-enter Password" required>
      <button type="submit" name="seller-register">Register</button>
    
    </form>
  </div>
</div>

<footer id="contact" class="contact-page">
  <div class="background-overlay"></div>
  <div class="info-content">
    <div class="contact-info">
      <div class="info-left">
        <h3>Explore Local Treasures</h3>
        <p>Showcasing handmade, natural, and authentic goods from Nepali artisans and farmers. Support local, shop sustainable.</p>
        <h3>Follow Us</h3>
        <p>
          Facebook: <a href="#">dhukutinepal</a><br>
          Instagram: <a href="#">dhukuti_nepal</a>
        </p>
      </div>
      <div class="info-right">
        <div>
          <h3>Phone</h3>
          <p>+977-9841234567<br>+977-9841567890</p>
        </div>
        <div>
          <h3>Email</h3>
          <p>dhukutinepal@gmail.com</p>
        </div>
      </div>
    </div>
  </div>
</footer>
<script src="script.js" defer></script>
</body>
</html>