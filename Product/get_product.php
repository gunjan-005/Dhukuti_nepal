<?php


include(__DIR__ . '/../db.php');


$product_id = $_GET['product_id'];
$sql = "SELECT rating, comment, review_date FROM dhukuti_review WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

echo json_encode(["reviews" => $reviews]);
?>