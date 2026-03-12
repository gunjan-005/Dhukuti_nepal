<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>categories1</title>
  <link rel="stylesheet" href="Gifts & Souvenirs.css">
  
</head>
<script>
  // Fetch product and category data from backend
  fetch("../main.php") 
    .then(response => response.json())
    .then(data => {
      const latestGrid = document.querySelector(".product-grid");

      // Get search term from URL
const urlParams = new URLSearchParams(window.location.search);
const searchTerm = urlParams.get('search')?.toLowerCase() || '';

data.products.forEach(product => {
  if (product.category_id == 2) {
    // If search is provided, filter by name or description
    if (
      searchTerm &&
      !product.name.toLowerCase().includes(searchTerm) &&
      !product.description.toLowerCase().includes(searchTerm)
    ) {
      return; // Skip non-matching products
    }

    const productCard = document.createElement("div");
    productCard.className = "product-card";
    productCard.innerHTML = `
      <div class="product-img-container">
        <img src="../upload/${product.image}" alt="${product.name}">
      </div>
      <h3>${product.name}</h3>
      <p>${product.description}</p>
      <p><strong>Rs. ${product.price}</strong></p>
      <button class="add-to-cart-btn" data-id="${product.product_id}">Add to Cart</button>
    `;
    latestGrid.appendChild(productCard);
  }
});

    })
    .catch(error => {
      console.error("Failed to load products:", error);
    });
</script>
<body>
        <div>

          <div class="navbar">
            <div class="logo">
                <img src="../images/logo.jpeg" width="100px">
            </div>
            <nav>
                <ul>
                    <li><a href="">ABOUT US</a></li>
                    <li><a href="">CONTACT US</a></li>
                </ul>
            </nav>
            <div class="search-bar">
              <form action="#" method="get">
                <input type="text" placeholder="Search products">
                <button type="submit">Search</button>
              </form>
            </div>
            
            <div class="side-logo">
                <a href="#loginModal"><img src="../images/people.png" style="cursor:pointer;"></a>


                <img src="../images/trolley.png" >
            </div>
        </div>

    <h2 class="category-title">Gifts & Souvenirs</h2>
  </header>


  <main class="product-grid">
    
  </main>

</body>
</html>
