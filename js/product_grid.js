// Fetch categories and products
fetch('/dhukuti-nepal/main.php')
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        const { categories, products } = data;

        // Get category name from current page (like wool.html)
        const currentCategory = getCurrentCategoryFromURL();

        // Match category name to its ID
        const matchedCategory = categories.find(cat => 
            cat.c_name.toLowerCase().trim() === currentCategory.toLowerCase().trim()
        );

        // Filter products based on category
        const filteredProducts = matchedCategory
            ? products.filter(product => product.category_id === matchedCategory.cid)
            : products;

        displayProducts(filteredProducts);
    })
    .catch(error => console.error('Error fetching data:', error));

// Extract current category from filename (e.g., wool.html → wool)
function getCurrentCategoryFromURL() {
    const path = window.location.pathname;
    const fileName = path.substring(path.lastIndexOf('/') + 1);
    return decodeURIComponent(fileName.replace('.html', '').replace(/%20/g, ' '));
}

// Render product cards dynamically
function displayProducts(products){
    document.getElementById('product-grid').innerHTML = products.map(product => {
        const { product_id, name, price, category_id, image } = product;
        return `<div class="product-card">
                    <div class="product-img-container">
                        <img src="../images/${image}" alt="${name}" />
                    </div>
                    <h3>${name}</h3>
                    <p>Rs.${price}</p>
                    <button class="btn" onclick="addToCart(${product_id})">Add to Cart</button>
                </div>`;
    }).join('');
}

// Add product to cart via AJAX
function addToCart(productId) {
    fetch('../api/add_to_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message || "Added to cart!");
    })
    .catch(error => {
        alert("Failed to add to cart.");
        console.error('Error:', error);
    });
}
