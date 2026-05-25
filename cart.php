<?php
session_start();
include("includes/db.php");

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$deliveryFee = 100;
$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = $quantity;
            $successMsg = 'Cart updated successfully.';
        }
    }

    if (isset($_POST['remove_item'])) {
        $productId = (int) ($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
        $successMsg = 'Item removed from your cart.';
    }

    if (isset($_POST['checkout'])) {
        if (!isset($_SESSION['user_id'])) {
            $errorMsg = 'Please login before checking out.';
        } elseif (empty($_SESSION['cart'])) {
            $errorMsg = 'Your cart is empty.';
        } else {
            $paymentMethod = trim($_POST['payment_method'] ?? '');
            $shippingAddress = trim($_POST['shipping_address'] ?? '');

            if ($paymentMethod === '' || $shippingAddress === '') {
                $errorMsg = 'Please provide both payment method and shipping address.';
            } else {
                $productIds = array_keys($_SESSION['cart']);
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                $types = str_repeat('i', count($productIds));
                $stmt = $conn->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id IN ($placeholders)");
                $stmt->bind_param($types, ...$productIds);
                $stmt->execute();
                $result = $stmt->get_result();

                $cartProducts = [];
                while ($row = $result->fetch_assoc()) {
                    $cartProducts[(int) $row['id']] = $row;
                }
                $stmt->close();

                $subtotal = 0;
                foreach ($_SESSION['cart'] as $productId => $quantity) {
                    if (!isset($cartProducts[$productId])) {
                        $errorMsg = 'One of the cart items no longer exists.';
                        break;
                    }

                    if ((int) $cartProducts[$productId]['stock_quantity'] < $quantity) {
                        $errorMsg = 'Some items do not have enough stock for checkout.';
                        break;
                    }

                    $subtotal += ((float) $cartProducts[$productId]['price']) * $quantity;
                }

                if ($errorMsg === '') {
                    $orderTotal = $subtotal + $deliveryFee;
                    $conn->begin_transaction();

                    try {
                        $orderStmt = $conn->prepare("INSERT INTO orders (user_id, order_status, total_price, payment_method, shipping_address) VALUES (?, 'pending', ?, ?, ?)");
                        $orderStmt->bind_param("idss", $_SESSION['user_id'], $orderTotal, $paymentMethod, $shippingAddress);
                        $orderStmt->execute();
                        $orderId = $orderStmt->insert_id;
                        $orderStmt->close();

                        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                        $stockStmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

                        foreach ($_SESSION['cart'] as $productId => $quantity) {
                            $price = (float) $cartProducts[$productId]['price'];
                            $itemStmt->bind_param("iiid", $orderId, $productId, $quantity, $price);
                            $itemStmt->execute();

                            $stockStmt->bind_param("ii", $quantity, $productId);
                            $stockStmt->execute();
                        }

                        $itemStmt->close();
                        $stockStmt->close();
                        $conn->commit();

                        $_SESSION['cart'] = [];
                        $successMsg = 'Order placed successfully. Your order is now pending review.';
                    } catch (Throwable $e) {
                        $conn->rollback();
                        $errorMsg = 'Checkout failed. Please try again.';
                    }
                }
            }
        }
    }
}

$cartItems = [];
$subtotal = 0;
$addressValue = '';

if (isset($_SESSION['user_id'])) {
    $addressStmt = $conn->prepare("SELECT address FROM users WHERE id = ?");
    $addressStmt->bind_param("i", $_SESSION['user_id']);
    $addressStmt->execute();
    $addressStmt->bind_result($addressValue);
    $addressStmt->fetch();
    $addressStmt->close();
}

if (!empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $types = str_repeat('i', count($productIds));
    $stmt = $conn->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$productIds);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $productId = (int) $row['id'];
        $quantity = $_SESSION['cart'][$productId] ?? 0;
        if ($quantity < 1) {
            continue;
        }

        if ((int) $row['stock_quantity'] < $quantity) {
            $_SESSION['cart'][$productId] = (int) $row['stock_quantity'];
            $quantity = $_SESSION['cart'][$productId];
        }

        if ($quantity < 1) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        $lineTotal = ((float) $row['price']) * $quantity;
        $subtotal += $lineTotal;
        $cartItems[] = [
            'id' => $productId,
            'name' => $row['name'],
            'price' => (float) $row['price'],
            'stock_quantity' => (int) $row['stock_quantity'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }
    $stmt->close();
}

$total = $subtotal + (empty($cartItems) ? 0 : $deliveryFee);

include("includes/header.php");
?>
<style>
.cart-wrapper {
    min-height: 80vh;
    padding: 60px 20px;
    background: var(--bg-color);
}
.cart-card {
    background: white;
    padding: 40px;
    border-radius: 20px;
    box-shadow: var(--shadow-soft);
    animation: fadeInDown 0.8s ease-out forwards;
}
.cart-table {
    width: 100%;
    margin-bottom: 30px;
    border-collapse: collapse;
}
.cart-table th, .cart-table td {
    padding: 15px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    text-align: left;
    vertical-align: middle;
}
.cart-table th {
    font-weight: 700;
    color: var(--secondary);
    border-bottom: 2px solid var(--primary);
}
.cart-table td {
    color: #555;
    font-weight: 500;
}
.cart-summary {
    background: #fff;
    padding: 35px 30px;
    border-radius: 20px;
    box-shadow: var(--shadow-soft);
}
.qty-input,
.summary-input,
.summary-select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 10px;
    font-family: inherit;
}
.qty-input {
    max-width: 90px;
    text-align: center;
}
.qty-input:focus,
.summary-input:focus,
.summary-select:focus {
    outline: none;
    border-color: var(--primary);
}
.action-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
@media (max-width: 768px) {
    .table-responsive {
        border-radius: 15px;
        overflow: hidden;
    }
}
</style>

<div class="cart-wrapper">
    <div class="container">
        <h2 class="section-title">Your Cart</h2>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" style="border-radius: 14px;"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="alert alert-success" style="border-radius: 14px;"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="cart-card">
                    <?php if (empty($cartItems)): ?>
                        <div class="text-center py-4">
                            <h4 style="color: #777;">Your cart is empty.</h4>
                            <a href="products.php" class="btn-primary-custom mt-3">Browse Products</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Total</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td><h5 style="margin:0; font-weight: 700; color: var(--secondary);"><?php echo htmlspecialchars($item['name']); ?></h5></td>
                                            <td>KES <?php echo number_format($item['price'], 2); ?></td>
                                            <td>
                                                <form method="POST" class="action-group align-items-center">
                                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['id']; ?>">
                                                    <input type="number" class="qty-input" name="quantity" value="<?php echo (int) $item['quantity']; ?>" min="1" max="<?php echo (int) $item['stock_quantity']; ?>">
                                                    <button type="submit" name="update_cart" class="btn btn-outline-secondary btn-sm">Update</button>
                                                </form>
                                            </td>
                                            <td style="font-weight: 700;">KES <?php echo number_format($item['line_total'], 2); ?></td>
                                            <td>
                                                <form method="POST">
                                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['id']; ?>">
                                                    <button type="submit" name="remove_item" style="background:transparent; border:none; color: #e74c3c; font-weight: 600; cursor: pointer;">Remove</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <a href="products.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">&larr; Continue Shopping</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="cart-summary">
                    <h3 style="color: var(--secondary); font-weight: 800; margin-bottom: 25px; font-size: 1.6rem;">Order Summary</h3>
                    <div class="d-flex justify-content-between mb-3" style="font-size: 1.1rem; color: #555;">
                        <span>Subtotal</span>
                        <span style="font-weight: 600; color: var(--secondary);">KES <?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3" style="font-size: 1.1rem; color: #555;">
                        <span>Delivery</span>
                        <span style="font-weight: 600; color: var(--secondary);">KES <?php echo empty($cartItems) ? '0.00' : number_format($deliveryFee, 2); ?></span>
                    </div>
                    <hr style="border-top: 1px solid rgba(0,0,0,0.1); margin: 20px 0;">
                    <div class="d-flex justify-content-between mb-4">
                        <span style="font-size: 1.3rem; font-weight: 800; color: var(--secondary);">Total</span>
                        <span style="font-size: 1.4rem; font-weight: 800; color: var(--primary);">KES <?php echo number_format($total, 2); ?></span>
                    </div>

                    <?php if (!empty($cartItems)): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Payment Method</label>
                                <select class="summary-select" name="payment_method" required>
                                    <option value="">Select payment method</option>
                                    <option value="Cash on Delivery">Cash on Delivery</option>
                                    <option value="M-Pesa">M-Pesa</option>
                                    <option value="Card">Card</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Shipping Address</label>
                                <textarea class="summary-input" name="shipping_address" rows="4" required><?php echo htmlspecialchars($addressValue ?? ''); ?></textarea>
                            </div>
                            <button type="submit" name="checkout" class="btn-primary-custom" style="width: 100%; padding: 15px; font-size: 1.15rem; border-radius: 12px;">Proceed to Checkout</button>
                        </form>
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <p class="mt-3 mb-0" style="color:#777;">Login is required before checkout.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mb-0" style="color:#777;">Add products to your cart to continue.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
