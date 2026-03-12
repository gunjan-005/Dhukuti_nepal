<?php
// Database credentials
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "dhukuti_nepal";

// Create DB connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// SQL: Get top 3 products by average rating
$sql = "
SELECT p.product_id, p.name, p.description, p.image, p.price,
       AVG(r.rating) AS avg_rating, COUNT(r.review_id) AS total_reviews
FROM dhukuti_product p
LEFT JOIN dhukuti_review r ON p.product_id = r.product_id
GROUP BY p.product_id
ORDER BY avg_rating DESC, total_reviews DESC
LIMIT 3
";

$result = $conn->query($sql);

$featuredProducts = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['avg_rating'] = $row['avg_rating'] ? round($row['avg_rating'], 1) : 0;
        $featuredProducts[] = $row;
    }
}

// Return JSON
header('Content-Type: application/json');
echo json_encode($featuredProducts);

$conn->close();
?>
