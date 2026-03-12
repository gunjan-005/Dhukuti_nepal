<?php
// Show errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connect to your database
$conn = mysqli_connect('localhost', 'root', '', 'dhukuti_nepal');

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (isset($_GET['query'])) {
    $search = trim($_GET['query']); // Remove extra spaces
    $searchEscaped = mysqli_real_escape_string($conn, $search);

    // Split the search term into individual keywords
    $keywords = explode(" ", $searchEscaped);

    // Build the WHERE conditions for each keyword (case-insensitive)
    $conditions = [];
    foreach ($keywords as $word) {
        $word = mysqli_real_escape_string($conn, $word);
        $conditions[] = "(LOWER(name) LIKE LOWER('%$word%') OR LOWER(description) LIKE LOWER('%$word%'))";
    }

    // Join conditions with OR so any keyword matches
    $whereClause = implode(" OR ", $conditions);

    // Look for the first matching product
    $sql = "SELECT category_id
            FROM dhukuti_product 
            WHERE $whereClause
            LIMIT 1";

    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        $categoryId = $row['category_id'];

        // Get category name from database
        $catSql = "SELECT category_name 
                   FROM dhukuti_category 
                   WHERE category_id = $categoryId 
                   LIMIT 1";
        $catResult = mysqli_query($conn, $catSql);

        if ($catRow = mysqli_fetch_assoc($catResult)) {
            $categoryName = $catRow['category_name'];

            // Redirect to dynamic category page with search parameter
            $redirectUrl = "/dhukuti-nepal/categories/category.php?category=" . urlencode($categoryName) . "&search=" . urlencode($search);
            header("Location: $redirectUrl");
            exit;
        } else {
            echo "Category not found for this product.";
        }
    } else {
        echo "<p>No results found for '<strong>" . htmlspecialchars($search) . "</strong>'</p>";
    }
} else {
    echo "No search term entered.";
}

mysqli_close($conn);
?>
