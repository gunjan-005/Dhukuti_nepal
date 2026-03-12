<?php
header('Content-Type: application/json');

// Connect to DB
$conn = mysqli_connect('localhost', 'root', '', 'dhukuti_nepal');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch categories
$categoryQuery = "SELECT * FROM dhukuti_category";
$categoryResult = mysqli_query($conn, $categoryQuery);
$categories = [];

if ($categoryResult && mysqli_num_rows($categoryResult) > 0) {
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categories[] = $row;
    }
}

// Fetch products
$productQuery = "SELECT * FROM dhukuti_product ORDER BY upload_date DESC";
$productResult = mysqli_query($conn, $productQuery);
$products = [];

if ($productResult && mysqli_num_rows($productResult) > 0) {
    while ($row = mysqli_fetch_assoc($productResult)) {
        $products[] = $row;
    }
}

// Output JSON response
echo json_encode([
    'categories' => $categories,
    'products' => $products
]);

mysqli_close($conn);
?>
