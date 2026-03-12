<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Dhukuti Nepal - About Us</title>
  <link rel="stylesheet" href="about.css">
</head>
<body>

  <!-- Navbar -->
  <div class="navbar">
  <div class="logo">
  <a href="index.php">
    <img src="images/logo.jpeg" width="100px" alt="Dhukuti Nepal Logo">
  </a>
</div>
    <nav>
      <ul>
        <li><a href="about.html">ABOUT US</a></li>
        <li><a href="index.php">CONTACT US</a></li>
      </ul>
    </nav>
    <div class="search-bar">
      <form action="search.php" method="get">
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
          <a href="#logoutModal"><img src="images/people.png" style="cursor:pointer;"></a>
          <span class="username">' . $initials . '</span>
          <a href="cart.php"><img src="images/trolley.png" style="cursor:pointer;"></a>
        </div>';
} else {
  echo '<div class="side-logo">
          <a href="#loginModal"><img src="images/people.png" style="cursor:pointer;"></a>
          <a href="cart.php"><img src="images/trolley.png" style="cursor:pointer;"></a>
        </div>';
}
?>
    </div>
  </div>
      <div class="about-image">
        <img src="images/aboutus.png" alt="Artisan at work" style="width:100%">
      </div>
    </div>
  </section>
  
    
    
    

</body>
</html>
