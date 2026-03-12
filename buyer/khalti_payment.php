<?php
session_start();
include '../db.php'; // adjust path as needed

if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die("Invalid order ID.");
}

$order_id = intval($_GET['order_id']);

// Fetch order total and status from DB
$stmt = $conn->prepare("SELECT total_amount, status FROM dhukuti_orders WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

// Make sure order is in 'Initiated' status
if ($order['status'] !== 'Initiated') {
    die("Order already paid or invalid status.");
}

// Amount in paisa
$amount_paisa = (int) round($order['total_amount'] * 100);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Pay with Khalti - Dhukuti Nepal</title>
    <script src="https://khalti.com/static/khalti-checkout.js"></script>
</head>
<body>
    <h2>Complete your payment</h2>
    <p>Order ID: <?php echo $order_id; ?></p>
    <p>Total amount: Rs <?php echo number_format($order['total_amount'], 2); ?></p>

    <button id="khalti-button" style="padding:10px 20px; background:#5C2D91; color:#fff; border:none; border-radius:5px; cursor:pointer;">
        Pay with Khalti
    </button>

    <script>
        var config = {
            publicKey: "test_public_key_b34d04ed70b5413db0ebcde920f3a3a0", // Replace with your public key
            productIdentity: "<?php echo $order_id; ?>",
            productName: "Dhukuti Order #<?php echo $order_id; ?>",
            productUrl: window.location.href,
            eventHandler: {
                onSuccess(payload) {
                    console.log("Payment success payload:", payload);

                    // Call your PHP verify script to verify payment token
                    fetch('verify_payment.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            token: payload.token,
                            amount: payload.amount,
                            order_id: "<?php echo $order_id; ?>"
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            alert("Payment successful!");
                            // Redirect to order success page
                            window.location.href = "order_success.php?order_id=<?php echo $order_id; ?>";
                        } else {
                            alert("Payment verification failed: " + data.message);
                        }
                    })
                    .catch(err => {
                        alert("Error verifying payment.");
                        console.error(err);
                    });
                },
                onError(error) {
                    alert("Payment failed or cancelled.");
                    console.error(error);
                },
                onClose() {
                    console.log("Payment widget closed.");
                }
            }
        };

        var checkout = new KhaltiCheckout(config);
        document.getElementById("khalti-button").onclick = function() {
            checkout.show({amount: <?php echo $amount_paisa; ?>});
        };
    </script>
</body>
</html>
