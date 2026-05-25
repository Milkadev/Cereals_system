<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

include("includes/db.php");

$successMsg = '';
$errorMsg = '';
$allowedStatuses = ['pending', 'processing', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = $_POST['order_status'] ?? '';

    if ($orderId < 1 || !in_array($newStatus, $allowedStatuses, true)) {
        $errorMsg = 'Invalid order update request.';
    } else {
        $updateStmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $updateStmt->bind_param("si", $newStatus, $orderId);

        if ($updateStmt->execute()) {
            $successMsg = 'Order status updated successfully.';
        } else {
            $errorMsg = 'Unable to update order status right now.';
        }

        $updateStmt->close();
    }
}

$stats = [
    'total_sales' => 0,
    'total_orders' => 0,
    'total_users' => 0,
    'pending_orders' => 0,
];

$revStmt = $conn->query("SELECT COALESCE(SUM(total_price), 0) AS rev FROM orders WHERE order_status = 'completed'");
if ($row = $revStmt->fetch_assoc()) {
    $stats['total_sales'] = (float) $row['rev'];
}

$orderCountStmt = $conn->query("SELECT COUNT(id) AS count FROM orders");
if ($row = $orderCountStmt->fetch_assoc()) {
    $stats['total_orders'] = (int) $row['count'];
}

$userCountStmt = $conn->query("SELECT COUNT(id) AS count FROM users WHERE role = 'customer'");
if ($row = $userCountStmt->fetch_assoc()) {
    $stats['total_users'] = (int) $row['count'];
}

$pendingStmt = $conn->query("SELECT COUNT(id) AS count FROM orders WHERE order_status = 'pending'");
if ($row = $pendingStmt->fetch_assoc()) {
    $stats['pending_orders'] = (int) $row['count'];
}

$recentOrders = [];
$recentStmt = $conn->query("SELECT o.id, o.order_status, o.total_price, o.created_at, u.fullname FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10");
if ($recentStmt) {
    while ($row = $recentStmt->fetch_assoc()) {
        $recentOrders[] = $row;
    }
}

$allOrders = [];
$allOrdersStmt = $conn->query("SELECT o.id, o.order_status, o.total_price, o.payment_method, o.shipping_address, o.created_at, u.fullname, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
if ($allOrdersStmt) {
    while ($row = $allOrdersStmt->fetch_assoc()) {
        $allOrders[] = $row;
    }
}

$customers = [];
$customerStmt = $conn->query("SELECT fullname, email, phone, address, created_at FROM users WHERE role = 'customer' ORDER BY created_at DESC");
if ($customerStmt) {
    while ($row = $customerStmt->fetch_assoc()) {
        $customers[] = $row;
    }
}

$products = [];
$productStmt = $conn->query("SELECT id, name, price, stock_quantity, image_path FROM products ORDER BY name ASC");
if ($productStmt) {
    while ($row = $productStmt->fetch_assoc()) {
        $products[] = $row;
    }
}

include("includes/header.php");
?>

<style>
.admin-wrapper {
    min-height: 85vh;
    background: #f4f6f9;
    padding: 40px 0;
}
.stat-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    border-left: 5px solid var(--primary);
    transition: transform 0.3s ease;
}
.stat-card:hover {
    transform: translateY(-5px);
}
.stat-title {
    color: #888;
    font-size: 0.95rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
}
.stat-value {
    color: var(--secondary);
    font-size: 2rem;
    font-weight: 800;
    margin: 0;
}
.admin-panel-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    margin-top: 30px;
}
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 700;
}
.status-pending { background: #ffeaa7; color: #d63031; }
.status-processing { background: #74b9ff; color: #0984e3; }
.status-completed { background: #55efc4; color: #00b894; }
.status-cancelled { background: #ff7675; color: #d63031; }
.table-custom th {
    color: var(--secondary);
    font-weight: 700;
    border-bottom: 2px solid #f1f2f6;
}
.table-custom td {
    vertical-align: middle;
    color: #555;
}
.nav-pills .nav-link {
    color: #555;
    padding: 12px 20px;
    border-radius: 10px;
    transition: all 0.3s ease;
}
.nav-pills .nav-link.active {
    background: rgba(44, 62, 80, 0.1);
    color: var(--secondary);
}
.nav-pills .nav-link:hover:not(.active) {
    background: #f1f2f6;
}
.product-thumb {
    width: 56px;
    height: 56px;
    object-fit: cover;
    border-radius: 10px;
}
</style>

<div class="admin-wrapper">
    <div class="container-fluid" style="max-width: 1400px;">
        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" style="border-radius: 14px;"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="alert alert-success" style="border-radius: 14px;"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="stat-card" style="border-left: none; padding: 30px 20px; height: 100%;">
                    <div style="text-align: center; margin-bottom: 30px; border-bottom: 1px solid #f1f2f6; padding-bottom: 20px;">
                        <h4 style="color: var(--secondary); font-weight: 800; margin:0;">Admin Panel</h4>
                        <p style="color: #888; font-size: 0.9rem; margin-top:5px;">Store Management</p>
                    </div>

                    <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#v-pills-overview" style="text-align: left; font-weight: 700; margin-bottom: 10px;">Dashboard Overview</button>
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#v-pills-orders" style="text-align: left; font-weight: 700; margin-bottom: 10px;">All Orders</button>
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#v-pills-customers" style="text-align: left; font-weight: 700; margin-bottom: 10px;">Manage Customers</button>
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#v-pills-products" style="text-align: left; font-weight: 700; margin-bottom: 10px;">Manage Products</button>
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#v-pills-settings" style="text-align: left; font-weight: 700; margin-bottom: 10px;">Store Settings</button>
                        <a href="logout.php" class="nav-link text-danger mt-4" style="text-align: left; font-weight: 800;">Logout</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="tab-content" id="v-pills-tabContent">
                    <div class="tab-pane fade show active" id="v-pills-overview" role="tabpanel">
                        <div class="row">
                            <div class="col-md-3 mb-4">
                                <div class="stat-card" style="border-left-color: #2ecc71;">
                                    <div class="stat-title">Total Revenue</div>
                                    <div class="stat-value">KES <?php echo number_format($stats['total_sales'], 2); ?></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="stat-card" style="border-left-color: #0984e3;">
                                    <div class="stat-title">Total Orders</div>
                                    <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="stat-card" style="border-left-color: #e84393;">
                                    <div class="stat-title">Customers</div>
                                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="stat-card" style="border-left-color: #f39c12;">
                                    <div class="stat-title">Pending Orders</div>
                                    <div class="stat-value"><?php echo $stats['pending_orders']; ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="admin-panel-card mt-0">
                            <h4 style="color: var(--secondary); font-weight: 800; margin-bottom: 20px;">Recent Orders</h4>

                            <?php if (empty($recentOrders)): ?>
                                <div class="text-center py-4">
                                    <p style="color: #888;">No orders have been placed yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Customer</th>
                                                <th>Date</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td style="font-weight:800;">#<?php echo $order['id']; ?></td>
                                                    <td style="font-weight:600;"><?php echo htmlspecialchars($order['fullname']); ?></td>
                                                    <td><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></td>
                                                    <td style="font-weight:700;">KES <?php echo number_format((float) $order['total_price'], 2); ?></td>
                                                    <td><span class="status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span></td>
                                                    <td>
                                                        <form method="POST" class="d-flex gap-2 flex-wrap">
                                                            <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                                            <select name="order_status" class="form-select form-select-sm d-inline-block w-auto" style="border-radius: 8px;">
                                                                <?php foreach ($allowedStatuses as $status): ?>
                                                                    <option value="<?php echo $status; ?>" <?php echo $order['order_status'] === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" name="update_order_status" class="btn btn-sm btn-primary-custom" style="border-radius:8px;">Save</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="v-pills-orders" role="tabpanel">
                        <div class="admin-panel-card mt-0">
                            <h3 style="font-weight:800; color:var(--secondary);">Manage All Orders</h3>
                            <?php if (empty($allOrders)): ?>
                                <p class="mb-0">No orders available yet.</p>
                            <?php else: ?>
                                <div class="table-responsive mt-3">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Order</th>
                                                <th>Customer</th>
                                                <th>Payment</th>
                                                <th>Address</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($allOrders as $order): ?>
                                                <tr>
                                                    <td>#<?php echo $order['id']; ?><br><small><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></small></td>
                                                    <td><?php echo htmlspecialchars($order['fullname']); ?><br><small><?php echo htmlspecialchars($order['email']); ?></small></td>
                                                    <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
                                                    <td><?php echo htmlspecialchars($order['shipping_address']); ?></td>
                                                    <td>KES <?php echo number_format((float) $order['total_price'], 2); ?></td>
                                                    <td><span class="status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="v-pills-customers" role="tabpanel">
                        <div class="admin-panel-card mt-0">
                            <h3 style="font-weight:800; color:var(--secondary);">Customer Database</h3>
                            <?php if (empty($customers)): ?>
                                <p class="mb-0">No customers registered yet.</p>
                            <?php else: ?>
                                <div class="table-responsive mt-3">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>Address</th>
                                                <th>Joined</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($customers as $customer): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($customer['fullname']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['address'] ?: 'Not provided'); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="v-pills-products" role="tabpanel">
                        <div class="admin-panel-card mt-0">
                            <h3 style="font-weight:800; color:var(--secondary);">Inventory and Products</h3>
                            <?php if (empty($products)): ?>
                                <p class="mb-0">No products available yet.</p>
                            <?php else: ?>
                                <div class="table-responsive mt-3">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Image</th>
                                                <th>Name</th>
                                                <th>Price</th>
                                                <th>Stock</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($products as $product): ?>
                                                <tr>
                                                    <td><img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-thumb" onerror="this.src='images/premium.png';"></td>
                                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                    <td>KES <?php echo number_format((float) $product['price'], 2); ?></td>
                                                    <td><?php echo (int) $product['stock_quantity']; ?> kg</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="v-pills-settings" role="tabpanel">
                        <div class="admin-panel-card mt-0">
                            <h3 style="font-weight:800; color:var(--secondary);">Store Settings</h3>
                            <p class="mb-0">Delivery fee is currently fixed at KES 100 in the cart checkout flow. Payment methods available are Cash on Delivery, M-Pesa, and Card.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include("includes/footer.php"); ?>
