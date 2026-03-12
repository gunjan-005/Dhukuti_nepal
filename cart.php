<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Dhukuti Nepal - Cart View</title>
  <link rel="stylesheet" href="cart.css">
</head>
<body>

  <!-- Navbar -->
  <div class="navbar">
    <div class="logo">
      <img src="images/logo.jpeg" width="100px">
    </div>
    <nav>
      <ul>
        <li><a href="about.html">ABOUT US</a></li>
        <li><a href="index.php#contact">CONTACT US</a></li>
      </ul>
    </nav>
    <div class="search-bar">
      <form action="search.php" method="get">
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
  </div>

  <!-- Cart Container -->
  <div class="cart-container">
    <h2>Your Cart</h2>

    <div class="cart-header">
      <div>PRODUCT</div>
      <div>PRICE</div>
      <div>QUANTITY</div>
      <div>TOTAL</div>
      <div>ACTIONS</div>
    </div>

    <div id="cart-items"></div>

    <div class="cart-summary">
      <div class="summary-line">
        <span>Sub Total</span>
        <span id="subtotal">Rs. 0</span>
      </div>
      <div class="summary-line">
        <span>Delivery Charge</span>
        <span>Rs. 100</span>
      </div>
      <div class="summary-line total-line">
        <span>Total</span>
        <span id="grandtotal">Rs. 0</span>
      </div>
    </div>
  </div>
  <!-- ✅ Buy Now Button -->
<div style="text-align:center; margin-top: 15px;">
  <button id="buyNowBtn">Buy Now</button>
</div>

  <script>
    function fetchCart() {
      fetch('view_cart.php')
        .then(res => res.json())
        .then(cartItems => {
          const cartContainer = document.getElementById('cart-items');
          let subtotal = 0;

          cartContainer.innerHTML = '';

          if (!cartItems || cartItems.length === 0) {
            cartContainer.innerHTML = "<p>Your cart is empty.</p>";
            document.getElementById('subtotal').innerText = "Rs. 0";
            document.getElementById('grandtotal').innerText = "Rs. 0";
            return;
          }

          cartItems.forEach(item => {
            const total = item.price * item.quantity;
            subtotal += total;

            cartContainer.innerHTML += `
              <div class="cart-item" data-id="${item.cart_id}">
                <div class="product-info">${item.name}</div>
                <div class="price">Rs. ${item.price}</div>
                <div class="quantity">
                  <button onclick="updateQuantity(${item.cart_id}, -1)">-</button>
                  <span>${item.quantity}</span>
                  <button onclick="updateQuantity(${item.cart_id}, 1)">+</button>
                </div>
                <div class="total">Rs. ${total}</div>
                <div class="actions">
                  <button class="delete-btn" onclick="deleteItem(${item.cart_id})">X</button>
                </div>
              </div>`;
          });

          document.getElementById('subtotal').innerText = `Rs. ${subtotal}`;
          document.getElementById('grandtotal').innerText = `Rs. ${subtotal + 100}`;
        })
        .catch(err => {
          console.error("Error loading cart:", err);
          document.getElementById('cart-items').innerHTML = "<p>Error loading cart.</p>";
        });
    }
 document.getElementById("buyNowBtn").addEventListener("click", function() {
    window.location.href = "buyer/checkout.php";
  });

  function fetchCart() {
    fetch('view_cart.php')
      .then(res => res.json())
      .then(cartItems => {
        const cartContainer = document.getElementById('cart-items');
        let subtotal = 0;

        cartContainer.innerHTML = '';

        if (!cartItems || cartItems.length === 0) {
          cartContainer.innerHTML = "<p>Your cart is empty.</p>";
          document.getElementById('subtotal').innerText = "Rs. 0";
          document.getElementById('grandtotal').innerText = "Rs. 0";
          return;
        }

        cartItems.forEach(item => {
          const total = item.price * item.quantity;
          subtotal += total;

          cartContainer.innerHTML += `
            <div class="cart-item" data-id="${item.cart_id}">
              <div class="product-info">${item.name}</div>
              <div class="price">Rs. ${item.price}</div>
              <div class="quantity">
                <button onclick="updateQuantity(${item.cart_id}, -1)">-</button>
                <span>${item.quantity}</span>
                <button onclick="updateQuantity(${item.cart_id}, 1)">+</button>
              </div>
              <div class="total">Rs. ${total}</div>
              <div class="actions">
                <button class="delete-btn" onclick="deleteItem(${item.cart_id})">X</button>
              </div>
            </div>`;
        });

        document.getElementById('subtotal').innerText = `Rs. ${subtotal}`;
        document.getElementById('grandtotal').innerText = `Rs. ${subtotal + 100}`;
      })
      .catch(err => {
        console.error("Error loading cart:", err);
        document.getElementById('cart-items').innerHTML = "<p>Error loading cart.</p>";
      });
  }
    function deleteItem(cartId) {
  fetch(`buyer/delete_from_cart.php?cart_id=${cartId}&t=${Date.now()}`) //  add timestamp to avoid caching
    .then(res => res.json()) //  wait for JSON
    .then(data => {
      console.log(data);
      fetchCart(); //  refresh cart after delete
    })
    .catch(err => console.error("Error deleting item:", err));
}

    function updateQuantity(cartId, change) {
  fetch('buyer/update_quantity.php', { //  match actual file name & path
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `cart_id=${cartId}&change=${change}`
  })
  .then(res => res.json()) // read response
  .then(data => {
    console.log(data);
    fetchCart(); // refresh cart UI
  })
  .catch(error => console.error("Error updating quantity:", error));
}

    // Initial load
    fetchCart();
  </script>

</body>
</html>
