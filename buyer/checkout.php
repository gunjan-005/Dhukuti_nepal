<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include '../db.php'; // adjust path

// Check buyer login
if (!isset($_SESSION['b_id'])) {
    die("You must be logged in to checkout.");
}
$buyer_id = $_SESSION['b_id'];

// Fetch cart products including seller_id
$sql = "
SELECT c.quantity, p.product_id, p.name, p.price, p.image, p.seller_id
FROM dhukuti_cart c
JOIN dhukuti_product p ON c.product_id = p.product_id
WHERE c.buyer_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$subtotal = 0;

while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
    $subtotal += $row['price'] * $row['quantity'];
}

$delivery_charge = 100;
$total = $subtotal + $delivery_charge;

// --- START: Paste inside your checkout.php POST handler area ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // config (put real secret key in a secure config file)
    $KHALTI_SECRET_KEY = 'Key test_secret_key_REPLACE_ME'; // include "Key " prefix
    $KHALTI_INITIATE_URL = 'https://dev.khalti.com/api/v2/epayment/initiate/';
    $KHALTI_LOOKUP_URL   = 'https://dev.khalti.com/api/v2/epayment/lookup/';
    $BASE_URL = 'http://localhost/dhukuti-nepal'; // change to your domain (https in prod)
    $return_url = $BASE_URL . '/buyer/khalti_callback.php';
    $website_url = $BASE_URL;

    $payment_method = $_POST['payment_method'] ?? 'COD';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = $_POST['city'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $order_note = trim($_POST['order_note'] ?? '');
    $proof_file_name = null;

    // If QR payment selected (offline), handle file upload same as before
    if ($payment_method === 'QR') {
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== 0) {
            die("<script>alert('Please upload payment proof for QR Payment.'); history.back();</script>");
        }
        $upload_dir = "../upload/payment_proofs/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $proof_file_name = time() . "_" . basename($_FILES['payment_proof']['name']);
        move_uploaded_file($_FILES['payment_proof']['tmp_name'], $upload_dir . $proof_file_name);
    }

    // 1) Insert order (minimal info) and order_details and order_items (same for all methods)
    // Insert into dhukuti_orders (buyer_id, total_amount, status)
    $stmt = $conn->prepare("INSERT INTO dhukuti_orders (buyer_id, total_amount, status) VALUES (?, ?, ?)");
    $status_initial = ($payment_method === 'KHALTI') ? 'Initiated' : 'Pending';
    $stmt->bind_param("ids", $buyer_id, $total, $status_initial);
    if (!$stmt->execute()) {
        die("Error inserting order: " . $stmt->error);
    }
    $order_id = $conn->insert_id;
    $stmt->close();

    // Insert into dhukuti_order_details
    $stmt_details = $conn->prepare("INSERT INTO dhukuti_order_details (order_id, full_name, phone, city, address, order_note, payment_method, payment_proof) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt_details->bind_param("isssssss", $order_id, $full_name, $phone, $city, $address, $order_note, $payment_method, $proof_file_name);
    if (!$stmt_details->execute()) {
        die("Error inserting order details: " . $stmt_details->error);
    }
    $stmt_details->close();

    // Insert order items (cart -> order_items)
    foreach ($cart_items as $item) {
        $stmt_items = $conn->prepare("INSERT INTO dhukuti_order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
        $stmt_items->bind_param("iiii", $order_id, $item['product_id'], $item['quantity'], $item['price']);
        if (!$stmt_items->execute()) {
            die("Error inserting order item: " . $stmt_items->error);
        }
        $stmt_items->close();
    }

    // If user chose Khalti -> initiate Khalti and redirect to payment_url
    if ($payment_method === 'KHALTI') {
        // 2) Prepare initiate payload
        // convert total to paisa (integers)
        // if total is decimal like 1250.50 => multiply by 100, but to be safe:
        $amount_paisa = (int) round($total * 100);

        $payload = [
            "return_url" => $return_url,
            "website_url" => $website_url,
            "amount" => (string) $amount_paisa,
            "purchase_order_id" => "ORDER_" . $order_id . "_" . time(),
            "purchase_order_name" => "Dhukuti Order #$order_id",
            "customer_info" => [
                "name" => $full_name ?: '',
                "email" => $_SESSION['email'] ?? '',
                "phone" => $phone ?: ''
            ],
            // optional: product_details or amount_breakdown
        ];

        // 3) Call Khalti initiate endpoint
        $ch = curl_init($KHALTI_INITIATE_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: $KHALTI_SECRET_KEY",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $resp = curl_exec($ch);
        if (curl_errno($ch)) {
            $err = curl_error($ch);
            curl_close($ch);
            die("Khalti initiate cURL error: $err");
        }
        curl_close($ch);

        $json = json_decode($resp, true);
        if (!$json || empty($json['payment_url']) || empty($json['pidx'])) {
            // log failure and show friendly message
            error_log("Khalti initiate failed: " . $resp);
            die("Failed to initiate Khalti payment. Please try again.");
        }

        // 4) Save pidx into orders (so we can find order by pidx) - requires pidx column in dhukuti_orders
        $pidx = $json['pidx'];
        $stmt = $conn->prepare("UPDATE dhukuti_orders SET pidx = ? WHERE order_id = ?");
        $stmt->bind_param("si", $pidx, $order_id);
        $stmt->execute();
        $stmt->close();

        // 5) Redirect user to Khalti payment_url
        header("Location: " . $json['payment_url']);
        exit;
    }

    // If not Khalti (COD or QR): insert payments (if you want immediate creation) and clear cart
    // (Your existing flow inserted dhukuti_payment rows immediately — if you want to keep that, use the block below)
    if ($payment_method !== 'KHALTI') {
        $delivery_status = 'Pending';
        $payment_date = date('Y-m-d');
        foreach ($cart_items as $item) {
            $stmt_payment = $conn->prepare("INSERT INTO dhukuti_payment (product_name, amount, product_image, buyer_id, seller_id, delivery_status, payment_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $amount_row = $item['price'] * $item['quantity'];
            $stmt_payment->bind_param("sississ", $item['name'], $amount_row, $item['image'], $buyer_id, $item['seller_id'], $delivery_status, $payment_date);
            if (!$stmt_payment->execute()) {
                error_log("payment insert failed: " . $stmt_payment->error);
            }
            $stmt_payment->close();
        }

        // Clear cart
        $clear_cart_stmt = $conn->prepare("DELETE FROM dhukuti_cart WHERE buyer_id = ?");
        $clear_cart_stmt->bind_param("i", $buyer_id);
        $clear_cart_stmt->execute();
        $clear_cart_stmt->close();

        // update order status to Completed or COD_Pending
        $new_status = ($payment_method === 'COD') ? 'COD Pending' : 'Pending';
        $stmt = $conn->prepare("UPDATE dhukuti_orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        $stmt->execute();
        $stmt->close();

        header("Location: order_success.php?order_id=" . $order_id);
        exit;
    }
} // end POST handler
// --- END: POST handler block ---


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dhukuti Nepal - Checkout</title>
    <link rel="stylesheet" href="checkout.css">
    <style>
      /* Optional: quick fix so qr-extra hides on load */
      .qr-extra { display: none; margin-top: 10px; }
      .method.selected .qr-extra { display: block !important; }
    </style>
</head>
<body>

<div class="navbar">
<div class="logo">
  <a href="../index.php">
    <img src="../images/logo.jpg" width="100px" alt="Dhukuti Nepal Logo">
  </a>
</div>
    <nav>
        <ul>
            <li><a href="../about.php">ABOUT US</a></li>
            <li><a href="">CONTACT US</a></li>
        </ul>
    </nav>
    <div class="search-bar">
      <form action="../search.php" method="get">
      <input type="text" name="query" placeholder="Search products" required>
        <button type="submit">Search</button>
      </form>
    </div>
    <div class="side-logo">
    <?php
  if (isset($_SESSION['b_id'])) {
    $fnameInitial = substr($_SESSION['fname'], 0, 1);
    $lnameInitial = substr($_SESSION['lname'], 0, 1);
    $initials = strtoupper($fnameInitial . $lnameInitial);
    echo '<div class="side-logo">
            <a href="#logoutModal"><img src="../images/people.png" style="cursor:pointer;"></a>
            <span class="username">' . $initials . '</span>
            <a href="../cart.php"><img src="../images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  } else {
    echo '<div class="side-logo">
            <a href="#loginModal"><img src="../images/people.png" style="cursor:pointer;"></a>
            <a href="../cart.php"><img src="../images/trolley.png" style="cursor:pointer;"></a>
          </div>';
  }
  ?>
    </div>
</div>

<main class="container">
<section class="checkout-form">
    <form method="POST" enctype="multipart/form-data">
    <!-- Left Section: Checkout Form -->
    
        <h2>Checkout</h2>
        <div class="section">
            <h3>1. General Information</h3>
            <div class="form-group">
                <label>Full Name <span>*</span></label>
                <input type="text" name="full_name" required>
            </div>
           
            <div class="form-group">
                <label>Phone Number <span>*</span></label>
                <input type="tel" name="phone" required>
            </div>
            <div class="form-group">
                <label>Order Note</label>
                <input type="text" name="order_note">
            </div>
        </div>

        <div class="section">
            <h3>2. Delivery Address</h3>
            <div class="form-group">
                <label>City <span>*</span></label>
                <select name="city" required>
                    <option>Kathmandu</option>
                    <option>Lalitpur</option>
                    <option>Bhaktapur</option>
                </select>
            </div>
            <div class="form-group">
                <label>Address <span>*</span></label>
                <input type="text" name="address" required>
            </div>
            <div class="form-group">
                <label>Landmark</label>
                <input type="text" name="landmark">
            </div>
        </div>
    </section>

    <!-- Right Section: Order Summary -->
    <section class="right-section">
        <div class="order-summary">
            <h3>Order Summary</h3>

            <?php if (count($cart_items) > 0): ?>
                <?php foreach ($cart_items as $item): ?>
                    <div class="product-summary">
                        <img src="../upload/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div>
                            <p><strong><?php echo htmlspecialchars($item['name']); ?></strong></p>
                            <p>Rs <?php echo number_format($item['price']); ?> x <?php echo $item['quantity']; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="price-details">
                    <p>Sub-total: <span>Rs <?php echo number_format($subtotal); ?></span></p>
                    <p>Delivery Charge: <span>Rs <?php echo number_format($delivery_charge); ?></span></p>
                    <p><strong>Total: <span>Rs <?php echo number_format($total); ?></span></strong></p>
                </div>
            <?php else: ?>
                <p>Your cart is empty.</p>
            <?php endif; ?>
        </div>

        <!-- Payment -->
        <div class="payment-section">
            <h3>Payment Methods</h3>
            <input type="hidden" name="payment_method" id="paymentMethodInput" value="COD">

            <div class="payment-methods">
                <div class="method selected" data-method="COD" style="cursor:pointer; border:1px solid #ccc; padding:10px; margin-bottom:10px;">
                    <p>Cash on delivery</p>
                </div>
                <button id="payment-button" type="button" style="padding: 10px 20px; background-color: #5C2D91; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Pay with Khalti
</button>
<input type="hidden" name="payment_method" id="paymentMethodInput" value="COD">
            </div>

            <button type="submit" class="place-order-btn">Place Order</button>
        </div>
    </section>
    </form>
</main>
<script src="https://khalti.com/static/khalti-checkout.js"></script>
<script>
    

    // Pass PHP total to JS (make sure to convert to float or int)
    const totalAmount = <?php echo (int)round($total * 100); ?>; // amount in paisa
    
    // Khalti config
    let config = {
        publicKey: "test_public_key_b34d04ed70b5413db0ebcde920f3a3a0", 
        productIdentity: "1234567890",
        productName: "Handcrafted Nepali Product", 
        productUrl: "http://localhost/dhukuti-nepal/product.php?id=123",
        eventHandler: {
            onSuccess(payload) {
                console.log(payload); 
                fetch("verify_payment.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => console.log(data))
                .catch(err => console.error(err));
            },
            onError(error) {
                console.error(error);
            },
            onClose() {
                console.log('Widget closed');
            }
        }
    };

    let checkout = new KhaltiCheckout(config);

    document.getElementById("payment-button").onclick = function () {
        checkout.show({amount: totalAmount}); // use totalAmount here
    }

const paymentMethodInput = document.getElementById('paymentMethodInput');
document.querySelectorAll('.method').forEach(method => {
  method.addEventListener('click', () => {
    document.querySelectorAll('.method').forEach(m => m.classList.remove('selected'));
    method.classList.add('selected');
    paymentMethodInput.value = method.getAttribute('data-method');
  });
});
</script>



</body>
</html>
