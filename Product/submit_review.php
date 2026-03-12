<?php
include(__DIR__ . '/../db.php');

$product_id = $_POST['product_id'] ?? 0;
$rating     = $_POST['rating'] ?? 0;
$comment    = htmlspecialchars($_POST['comment'] ?? '');

// Optional: check if product exists
$checkProduct = $conn->prepare("SELECT product_id FROM dhukuti_product WHERE product_id = ?");
$checkProduct->bind_param("i", $product_id);
$checkProduct->execute();
$checkProduct->store_result();

if ($checkProduct->num_rows === 0) {
    echo "<script>
            alert('Error: Product does not exist.');
            window.location.href = '../index.php';
          </script>";
    exit();
}
$checkProduct->close();

// Insert review without buyer_id
$sql = "INSERT INTO dhukuti_review (product_id, rating, comment, review_date)
        VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $product_id, $rating, $comment);

if ($stmt->execute()) {
    echo "<script>
            alert('Review submitted successfully!');
            window.location.href = '../Product/product.php?id=" . $product_id . "';
          </script>";
} else {
    echo "<script>
            alert('Failed to submit review. Error: " . addslashes($stmt->error) . "');
            window.location.href = '../Product/product.php?id=" . $product_id . "';
          </script>";
}

$stmt->close();
$conn->close();
?>