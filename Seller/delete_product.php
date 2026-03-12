<?php
session_start();
include '../db.php';

if (!isset($_SESSION['s_id'])) {
    header("Location: ../register/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $seller_id = $_SESSION['s_id'];
    $product_id = intval($_POST['delete_id']);

    // Delete only if the product belongs to the logged-in seller
    $sql = "DELETE FROM dhukuti_product WHERE product_id = ? AND seller_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $product_id, $seller_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION['delete_success'] = "Product deleted successfully.";
    } else {
        $_SESSION['delete_error'] = "Product not found or you don't have permission to delete.";
    }
    $stmt->close();
}

header("Location: productlisting.php");
exit();
?>
