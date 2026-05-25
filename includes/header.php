<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);

function navIsActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cereal Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg custom-navbar">
    <div class="container">
        <a class="navbar-brand" href="index.php">Cereal Store</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link<?php echo navIsActive('index.php', $currentPage); ?>" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navIsActive('about.php', $currentPage); ?>" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navIsActive('products.php', $currentPage); ?>" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navIsActive('cart.php', $currentPage); ?>" href="cart.php">Cart</a></li>
                <li class="nav-item"><a class="nav-link<?php echo navIsActive('contact.php', $currentPage); ?>" href="contact.php">Contact</a></li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link<?php echo navIsActive('admin_dashboard.php', $currentPage); ?>" href="admin_dashboard.php">Admin Panel</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link<?php echo navIsActive('dashboard.php', $currentPage); ?>" href="dashboard.php">My Account</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link text-danger fw-bold" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link<?php echo navIsActive('login.php', $currentPage); ?>" href="login.php">Login</a></li>
                    <li class="nav-item mt-2 mt-lg-0"><a class="btn-primary-custom" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
