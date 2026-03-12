<?php
// Database connection (adjust accordingly)
$conn = new mysqli('localhost', 'db_user', 'db_pass', 'dhukuti_nepal');
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Read JSON payload from Khalti checkout
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['token'], $data['amount'])) {
    http_response_code(400);
    echo "Invalid request data";
    exit;
}

$token  = $data['token'];
$amount = $data['amount'];

// Khalti verification endpoint
$verify_url = "https://khalti.com/api/v2/payment/verify/";

// Your secret key from Khalti
$secret_key = "test_secret_key_5fcbbad9b7bf4fb1957832527b50e168"; // Replace with your actual secret key

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $verify_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    "Authorization: Key $secret_key"
));
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
    "token" => $token,
    "amount" => $amount
)));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

$response = curl_exec($ch);
$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$responseData = json_decode($response, true);

if ($status_code == 200 && isset($responseData['product_identity'], $responseData['amount'])) {
    $order_id = $responseData['product_identity']; // from your initial request
    $amount_paid = $responseData['amount'] / 100; // convert paisa to rupees

    $update_sql = "UPDATE dhukuti_payments 
                   SET payment_status = 'Paid', 
                       paid_amount = ?, 
                       payment_date = NOW() 
                   WHERE order_id = ?";

    $stmt = $conn->prepare($update_sql);
    if (!$stmt) {
        http_response_code(500);
        echo "Prepare failed: " . $conn->error;
        exit;
    }

    $stmt->bind_param("ds", $amount_paid, $order_id);

    if ($stmt->execute()) {
        // Redirect to order success page with order_id in GET param
        header("Location: order_success.php?order_id=" . urlencode($order_id));
        exit();
    } else {
        echo "Database update failed: " . $stmt->error;
    }
} else {
    http_response_code($status_code);
    echo "Payment verification failed or invalid response.";
}
?>
