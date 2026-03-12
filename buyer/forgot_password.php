<?php
include(__DIR__ . '/../db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(strtolower($_POST['email']));
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        die("Passwords do not match.");
    }

    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $new_password)) {
        die("Password must be at least 8 characters long and include at least one letter, one number, and one special character.");
    }

    // Check buyer
    $stmt = $conn->prepare("SELECT buyer_id FROM dhukuti_buyer WHERE LOWER(email) = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Update buyer password
        $hashed_password = md5($new_password);
        $stmt->close();

        $update = $conn->prepare("UPDATE dhukuti_buyer SET password = ? WHERE LOWER(email) = ?");
        $update->bind_param("ss", $hashed_password, $email);
        if ($update->execute() && $update->affected_rows > 0) {
            echo "✅ Buyer password updated successfully.";
        } else {
            echo "❌ Failed to update buyer password.";
        }
        $update->close();
        $conn->close();
        exit;
    }
    $stmt->close();

    // Check seller
    $stmt2 = $conn->prepare("SELECT seller_id FROM dhukuti_seller WHERE LOWER(email) = ?");
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $stmt2->store_result();

    if ($stmt2->num_rows > 0) {
        // Update seller password
        $hashed_password = md5($new_password);
        $stmt2->close();

        $update2 = $conn->prepare("UPDATE dhukuti_seller SET password = ? WHERE LOWER(email) = ?");
        $update2->bind_param("ss", $hashed_password, $email);
        if ($update2->execute() && $update2->affected_rows > 0) {
            echo "✅ Seller password updated successfully.";
        } else {
            echo "❌ Failed to update seller password.";
        }
        $update2->close();
        $conn->close();
        exit;
    }
    $stmt2->close();

    
    // If email not found in either
    die("❌ This email is not registered as buyer or seller.");
}
?>
