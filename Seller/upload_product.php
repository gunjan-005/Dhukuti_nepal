<?php
session_start();
include '../db.php'; // adjust path as needed

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $desc = $_POST['desc'];
    $price = $_POST['price'];
    $category = $_POST['category'];
    $stock_status = 1;
    $upload_date = date('Y-m-d H:i:s');
    $seller_id = $_SESSION['s_id']; // make sure s_id is set in session

    // Check if image is uploaded properly
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo "Image upload error. Error code: " . ($_FILES['image']['error'] ?? 'No file uploaded') . "<br>";
        echo "Possible causes:<br>";
        echo "- Form missing enctype='multipart/form-data'<br>";
        echo "- File size exceeds PHP limits (upload_max_filesize or post_max_size)<br>";
        echo "- No file selected<br>";
        echo "- Server permission issue in upload folder<br>";
        exit();
    }

    $image = $_FILES['image']['name'];
    $target = "../upload/" . basename($image);

    // Extra check: does folder exist & is writable?
    if (!is_dir("../upload") || !is_writable("../upload")) {
        echo "Upload folder missing or not writable: " . realpath("../upload") . "<br>";
        exit();
    }

    if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        $sql = "INSERT INTO `dhukuti_product`
                (`name`, `price`, `description`, `category_id`, `stock_status`, `image`, `upload_date`, `seller_id`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sisiissi", $name, $price, $desc, $category, $stock_status, $image, $upload_date, $seller_id);

        if ($stmt->execute()) {
            $_SESSION['product_success'] = true;
            header("Location: sellerdashboard.php");
            exit();
        } else {
            echo "Database Error: " . $stmt->error;
        }
    } else {
        echo "move_uploaded_file() failed! Check PHP error log for details.<br>";
        echo "Target path: " . realpath("../upload") . "/" . basename($image) . "<br>";
        echo "Temp file: " . $_FILES['image']['tmp_name'] . "<br>";
    }
}
?>
