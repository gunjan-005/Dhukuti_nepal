<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['category_name'] ?? '');
    $id = intval($_POST['category_id'] ?? 0);

    // Add Category
    if ($action === 'add' && $name) {
        $stmt = $conn->prepare("INSERT INTO dhukuti_category (category_name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->close();
    }

    // Edit Category
    if ($action === 'edit' && $id && $name) {
        $stmt = $conn->prepare("UPDATE dhukuti_category SET category_name = ? WHERE category_id = ?");
        $stmt->bind_param("si", $name, $id);
        $stmt->execute();
        $stmt->close();
    }

    // Delete Category
    if ($action === 'delete' && $id) {
        $stmt = $conn->prepare("DELETE FROM dhukuti_category WHERE category_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    // Update Delivery Status
    if ($action === 'update_delivery_status') {
        $payment_id = intval($_POST['payment_id'] ?? 0);
        $status = trim($_POST['delivery_status'] ?? '');

        if ($payment_id && in_array($status, ['Pending', 'Delivered'])) {
            $stmt = $conn->prepare("UPDATE dhukuti_payment SET delivery_status = ? WHERE payment_id = ?");
            $stmt->bind_param("si", $status, $payment_id);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: admindashboard.php#payments");
        exit();
    }

    header("Location: admindashboard.php");
    exit();
}

// Load categories
$categories = [];
$result = $conn->query("SELECT * FROM dhukuti_category ORDER BY category_name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$payments = [];

$sql = "
SELECT 
    p.payment_id,
    p.product_name,
    p.amount,
    p.product_image,
    p.buyer_id,
    CONCAT(b.fname, ' ', b.lname) AS buyer_name,
    p.seller_id,
    s.business_name AS seller_name,
    p.delivery_status,
    p.payment_date
FROM dhukuti_payment p
LEFT JOIN dhukuti_buyer b ON p.buyer_id = b.buyer_id
LEFT JOIN dhukuti_seller s ON p.seller_id = s.seller_id
ORDER BY p.payment_date DESC
";

$result = $conn->query($sql);

if ($result) {
    $payments = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $payments = [];
    error_log("Payment query failed: " . $conn->error);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="../Admin/admindashboard.css">
</head>
<body>
  <div class="navbar">
    <div class="logo">
      <img src="../images/logo.jpeg" width="100px">
    </div>
    <nav>
      <ul>
        <li><a href="">ABOUT US</a></li>
        <li><a href="">CONTACT US</a></li>
      </ul>
    </nav>
    <div class="search-bar">
      <form action="#" method="get">
        <input type="text" placeholder="Search products">
        <button type="submit">Search</button>
      </form>
    </div>
    <div class="side-logo">
      <a href="#"><img src="../images/people.png" style="cursor:pointer;"></a>
      <img src="../images/trolley.png">
    </div>
  </div>

  <div class="container">
    <aside class="sidebar">
      <h2>Admin Dashboard</h2>
      <a href="#categories" class="active" onclick="showSection('categories')">Manage Categories</a>
      <a href="#" onclick="showSection('payments')">Manage Payments</a>
      <a href="../register/logout.php" class="logout">Log out</a>
    </aside>

    <main class="main-content">
      <!-- CATEGORY MANAGEMENT -->
      <section id="categories">
        <h1>Manage Categories</h1>
        <form method="POST" class="add-category">
          <input type="hidden" name="action" value="add">
          <input type="text" name="category_name" placeholder="New Category Name" required>
          <button type="submit">Add Category</button>
        </form>

        <div class="categories-box" id="categoriesBox">
          <?php foreach ($categories as $cat): ?>
            <div class="category-card">
              <span><?= htmlspecialchars($cat['category_name']) ?></span>
              <div class="category-actions">
                <button class="edit-btn"
                    data-id="<?= $cat['category_id'] ?>"
                    data-name="<?= htmlspecialchars($cat['category_name'], ENT_QUOTES) ?>"
                    onclick="handleEditClick(this)">Edit</button>
                <form method="POST" class="inline-form" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="category_id" value="<?= $cat['category_id'] ?>">
                  <button type="submit" class="delete-btn" onclick="return confirm('Delete this category?')">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- PAYMENT MANAGEMENT -->
      <section id="payments" style="display: none;">
        <h1>Manage Payments</h1>
        <table>
          <thead>
            <tr>
              <th>payment_id</th>
              <th>product_name</th>
              <th>amount</th>
              <th>product_image</th>
              <th>buyer_id</th>
              <th>seller_id</th>
              <th>delivery_status</th>
              <th>payment_date</th>
            </tr>
          </thead>
          <tbody>
<?php if (!empty($payments)): ?>
    <?php foreach ($payments as $payment): ?>
        <tr>
        <td><?= htmlspecialchars($payment['payment_id']) ?></td>
        <td><?= htmlspecialchars($payment['product_name']) ?></td>
        <td><?= htmlspecialchars($payment['amount']) ?></td>
        <td>
            <img src="../upload/<?= htmlspecialchars($payment['product_image']) ?>" 
                alt="Product Image" 
                style="width:80px; height:80px; object-fit:cover; border-radius:6px;">
        </td>
        <td><?= htmlspecialchars($payment['buyer_id']) ?></td>
        <td><?= htmlspecialchars($payment['seller_id']) ?></td>
        <td>
            <form method="POST" style="margin:0;">
                <input type="hidden" name="action" value="update_delivery_status">
                <input type="hidden" name="payment_id" value="<?= $payment['payment_id'] ?>">
                <select name="delivery_status" onchange="this.form.submit()">
                    <option value="Pending" <?= $payment['delivery_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Delivered" <?= $payment['delivery_status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                </select>
            </form>
        </td>
        <td><?= htmlspecialchars($payment['payment_date']) ?></td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="8" style="text-align:center;">No payments found</td>
    </tr>
<?php endif; ?>
</tbody>
        </table>
      </section>
    </main>
  </div>

  <script>
 function handleEditClick(button) {
  const id = button.getAttribute('data-id');
  const name = button.getAttribute('data-name');

  const newName = prompt("Edit category name:", name);
  if (newName !== null && newName.trim() !== "") {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    form.innerHTML = `
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="category_id" value="${id}">
      <input type="hidden" name="category_name" value="${newName.trim()}">
    `;
    document.body.appendChild(form);
    form.submit();
  }
}
function showSection(sectionId) {
  document.querySelectorAll('main section').forEach(section => {
    section.style.display = 'none';
  });
  document.getElementById(sectionId).style.display = 'block';
  document.querySelectorAll('.sidebar a').forEach(link => {
    link.classList.remove('active');
  });
  const activeLink = Array.from(document.querySelectorAll('.sidebar a'))
    .find(link => link.getAttribute('href') === `#${sectionId}`);
  if (activeLink) activeLink.classList.add('active');
}
</script>

</body>
</html>
