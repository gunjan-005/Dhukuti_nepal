<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include './db.php';

// Check if buyer is logged in
if (!isset($_SESSION['b_id'])) {
    header("Location: login.php");
    exit;
}
// Stores the logged-in buyer’s ID from the session for later use.
$buyer_id = $_SESSION['b_id'];

// Fetch buyer info
$sql = "SELECT buyer_id, fname, lname, email, contact_number, esewa_account FROM dhukuti_buyer WHERE buyer_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $buyer = $result->fetch_assoc();
} else {
    echo "Profile not found.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>My Profile - DHUKUTI NEPAL</title>
  <link rel="stylesheet" href="profile.css" />
</head>
<body>
    <div>
        <div class="navbar">
          <div class="logo">
              <img src="./images/logo.jpeg" width="100px">
          </div>
          <nav>
              <ul>
                  <li><a href="about.html">ABOUT US</a></li>
                  <li><a href="#contact">CONTACT US</a></li>
              </ul>
          </nav>
          <div class="search-bar">
            <form action="search.php" method="get">
              <input type="text" name="query" placeholder="Search products" required>
              <button type="submit">Search</button>
            </form>
          </div>
        </div>

        <div class="profile-container">
            <h2>My Profile</h2>
            <form method="post" action="update_profile.php">
                <input type="text" name="fname" value="<?php echo htmlspecialchars($buyer['fname']); ?>" required />
                <input type="text" name="lname" value="<?php echo htmlspecialchars($buyer['lname']); ?>" required />
                <input type="email" name="email" value="<?php echo htmlspecialchars($buyer['email']); ?>" required />
                <input type="text" name="contact_number" value="<?php echo htmlspecialchars($buyer['contact_number']); ?>" required />
                <input type="text" name="esewa_account" value="<?php echo htmlspecialchars($buyer['esewa_account']); ?>" required />
                <a href="./register/logout.php" class="logout-btn">Logout</a>
            </form>
        </div>
    </div>
</body>
</html>
