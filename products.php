<?php
session_start();
include("includes/db.php");

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$feedback = '';
$feedbackType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    $stmt = $conn->prepare("SELECT id, name, stock_quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        $feedback = 'That product could not be found.';
        $feedbackType = 'danger';
    } elseif ($product['stock_quantity'] < $quantity) {
        $feedback = 'Requested quantity is higher than the available stock.';
        $feedbackType = 'danger';
    } else {
        $existingQty = $_SESSION['cart'][$productId] ?? 0;
        $newQty = min($existingQty + $quantity, (int) $product['stock_quantity']);
        $_SESSION['cart'][$productId] = $newQty;
        $feedback = $product['name'] . ' was added to your cart.';
    }
}

$search = trim($_GET['search'] ?? '');
$sql = "SELECT id, name, description, price, stock_quantity, image_path FROM products";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " WHERE name LIKE ? OR description LIKE ?";
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $types = 'ss';
}

$sql .= " ORDER BY name ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include("includes/header.php");
?>

<div class="container products style-adjust" style="background: transparent; padding-top: 50px;">
    <h2 class="section-title">Our Cereals Collection</h2>

    <?php if ($feedback !== ''): ?>
        <div class="alert alert-<?php echo $feedbackType; ?> mx-auto" style="max-width: 900px; border-radius: 14px;">
            <?php echo htmlspecialchars($feedback); ?>
        </div>
    <?php endif; ?>

    <form class="row justify-content-center mb-4 mt-4" method="GET" action="products.php">
        <div class="col-md-8 text-center d-flex justify-content-center align-items-center flex-wrap" style="gap: 15px;">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control-custom" style="max-width: 450px; margin: 0; padding: 14px 20px; font-size: 1.1rem; border-radius: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);" placeholder="Search for products...">
            <button class="btn-primary-custom" style="padding: 12px 30px; border-radius: 30px; margin: 0;" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a href="products.php" class="btn btn-outline-secondary" style="border-radius: 30px;">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="product-container">
        <?php if (empty($products)): ?>
            <div class="product-card" style="grid-column: 1 / -1;">
                <h3>No products found</h3>
                <p>Try a different search term or add products to the products table.</p>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img" onerror="this.src='images/premium.png';">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p class="product-description"><?php echo htmlspecialchars($product['description'] ?: 'Fresh, clean and ready for your next order.'); ?></p>
                    <p>KES <?php echo number_format((float) $product['price'], 2); ?> per kg</p>
                    <p class="stock-label <?php echo ((int) $product['stock_quantity'] > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo ((int) $product['stock_quantity'] > 0) ? 'In stock: ' . (int) $product['stock_quantity'] . ' kg' : 'Out of stock'; ?>
                    </p>

                    <form method="POST" action="products.php<?php echo $search !== '' ? '?search=' . urlencode($search) : ''; ?>">
                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                        <div class="d-flex justify-content-center align-items-center gap-2 mb-3 flex-wrap">
                            <label for="quantity-<?php echo (int) $product['id']; ?>" class="mb-0 fw-semibold">Qty</label>
                            <input id="quantity-<?php echo (int) $product['id']; ?>" type="number" name="quantity" class="qty-selector" min="1" max="<?php echo max(1, (int) $product['stock_quantity']); ?>" value="1" <?php echo ((int) $product['stock_quantity'] < 1) ? 'disabled' : ''; ?>>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn-primary-custom w-100" <?php echo ((int) $product['stock_quantity'] < 1) ? 'disabled' : ''; ?>>
                            Add to Cart
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.style-adjust {
    min-height: 70vh;
}

.form-control-custom {
    width: 100%;
    padding: 14px 15px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 12px;
    font-family: 'Poppins', sans-serif;
    font-size: 1rem;
    transition: var(--transition);
    background: rgba(255, 255, 255, 0.9);
    box-sizing: border-box;
}

.form-control-custom:focus,
.qty-selector:focus {
    outline: none;
    border-color: var(--primary);
    background: #fff;
    box-shadow: 0 0 12px rgba(39, 174, 96, 0.25);
}

.product-description {
    min-height: 48px;
    margin-bottom: 14px;
}

.qty-selector {
    width: 90px;
    padding: 10px 12px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 12px;
}

.stock-label {
    font-weight: 700;
    margin-bottom: 18px;
}

.in-stock {
    color: var(--primary-dark);
}

.out-of-stock {
    color: #c0392b;
}
</style>

<?php include("includes/footer.php"); ?>
