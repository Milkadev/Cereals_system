<?php
// You can start session later when you add login
// session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cereal Shop</title>

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body>

    <!-- 🔹 NAVBAR -->
    <header>
        <nav class="navbar custom-navbar">
            <h1 class="logo">CerealShop</h1>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="login.php" class="btn-primary-custom">Login</a></li>
                <li><a href="register.php" class="btn-primary-custom">Register</a></li>
            </ul>
        </nav>
    </header>

    <!-- 🔹 HERO SECTION -->
    <section class="hero">
        <div class="overlay">
            <div class="hero-text">
                <h2>Fresh & Quality Cereals Delivered</h2>
                <p>Order maize, beans, rice and more at affordable prices.</p>
                <a href="#" class="btn-primary-custom">Shop Now</a>
            </div>
        </div>
    </section>

    <!-- 🔹 PRODUCTS PREVIEW -->
    <section class="products">
        <h2>Popular Products</h2>

        <div class="product-container">

            <div class="product-card">
                <img src="images/maize.png" alt="Premium Maize" class="product-img">
                <h3>Maize</h3>
                <p>KES 150 per kg</p>
                <button>Add to Cart</button>
            </div>

            <div class="product-card">
                <img src="images/beans.png" alt="Premium Beans" class="product-img">
                <h3>Beans</h3>
                <p>KES 200 per kg</p>
                <button>Add to Cart</button>
            </div>

            <div class="product-card">
                <img src="images/rice.png" alt="Premium Rice" class="product-img">
                <h3>Rice</h3>
                <p>KES 180 per kg</p>
                <button>Add to Cart</button>
            </div>

        </div>
    </section>

    <!-- 🔹 FOOTER -->
    <footer>
        <p>&copy; <?php echo date("Y"); ?> CerealShop. All rights reserved.</p>
    </footer>

</body>
</html>