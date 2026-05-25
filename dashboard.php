<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'admin') {
    header("Location: login.php");
    exit();
}

include("includes/db.php");

$userId = (int) $_SESSION['user_id'];
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullname = trim($_POST['update_name'] ?? '');
        $phone = trim($_POST['update_phone'] ?? '');
        $address = trim($_POST['update_address'] ?? '');

        if ($fullname === '' || $phone === '') {
            $errorMsg = 'Full name and phone number are required.';
        } else {
            $updateStmt = $conn->prepare("UPDATE users SET fullname = ?, phone = ?, address = ? WHERE id = ?");
            $updateStmt->bind_param("sssi", $fullname, $phone, $address, $userId);

            if ($updateStmt->execute()) {
                $_SESSION['fullname'] = $fullname;
                $successMsg = 'Profile updated successfully.';
            } else {
                $errorMsg = 'Unable to update your profile right now.';
            }

            $updateStmt->close();
        }
    }

    if (isset($_POST['create_inquiry'])) {
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($subject === '' || $message === '') {
            $errorMsg = 'Please enter both an inquiry subject and message.';
        } else {
            $inqInsert = $conn->prepare("INSERT INTO inquiries (user_id, subject, message) VALUES (?, ?, ?)");
            $inqInsert->bind_param("iss", $userId, $subject, $message);

            if ($inqInsert->execute()) {
                $successMsg = 'Inquiry submitted successfully.';
            } else {
                $errorMsg = 'Unable to submit your inquiry right now.';
            }

            $inqInsert->close();
        }
    }
}

$userStmt = $conn->prepare("SELECT fullname, email, phone, address FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userStmt->bind_result($fullname, $email, $phone, $address);
$userStmt->fetch();
$userStmt->close();

$orders = [];
$orderStmt = $conn->prepare("SELECT id, order_status, total_price, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orderStmt->bind_param("i", $userId);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();
while ($row = $orderResult->fetch_assoc()) {
    $orders[] = $row;
}
$orderStmt->close();

$inquiries = [];
$inqStmt = $conn->prepare("SELECT id, subject, message, status, created_at FROM inquiries WHERE user_id = ? ORDER BY created_at DESC");
$inqStmt->bind_param("i", $userId);
$inqStmt->execute();
$inqResult = $inqStmt->get_result();
while ($row = $inqResult->fetch_assoc()) {
    $inquiries[] = $row;
}
$inqStmt->close();

include("includes/header.php");
?>

<style>
.dashboard-wrapper {
    min-height: 85vh;
    background: #f8f9fa;
    padding: 40px 0;
}
.sidebar {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    height: 100%;
}
.user-profile-header {
    text-align: center;
    padding-bottom: 20px;
    border-bottom: 1px solid #f1f2f6;
    margin-bottom: 20px;
}
.user-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    font-size: 2rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    margin: 0 auto 15px;
}
.nav-pills .nav-link {
    color: #555;
    font-weight: 600;
    padding: 12px 20px;
    border-radius: 10px;
    margin-bottom: 10px;
    transition: all 0.3s ease;
}
.nav-pills .nav-link.active {
    background: rgba(39, 174, 96, 0.1);
    color: var(--primary-dark);
}
.nav-pills .nav-link:hover:not(.active) {
    background: #f1f2f6;
}
.dashboard-content {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    min-height: 500px;
}
.dashboard-title {
    color: var(--secondary);
    font-weight: 800;
    margin-bottom: 25px;
    font-size: 1.8rem;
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
.status-answered { background: #81ecec; color: #00cec9; }
.status-closed { background: #dfe6e9; color: #2d3436; }
.table-custom th {
    color: var(--secondary);
    font-weight: 700;
    border-bottom: 2px solid #f1f2f6;
}
.table-custom td {
    vertical-align: middle;
    color: #555;
}
.card-lite {
    border: 1px solid rgba(0,0,0,0.05);
    border-radius: 15px;
    padding: 20px;
    background: #fafcfa;
}
</style>

<div class="dashboard-wrapper">
    <div class="container">
        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" style="border-radius: 14px;"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="alert alert-success" style="border-radius: 14px;"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="sidebar">
                    <div class="user-profile-header">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($fullname, 0, 1)); ?>
                        </div>
                        <h5 style="font-weight: 800; color: var(--secondary); margin: 0;"><?php echo htmlspecialchars($fullname); ?></h5>
                        <p style="color: #888; font-size: 0.9rem; margin-top: 5px;">Customer</p>
                    </div>

                    <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <button class="nav-link active" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profile" type="button" role="tab" style="text-align: left;">
                            My Profile
                        </button>
                        <button class="nav-link" id="v-pills-orders-tab" data-bs-toggle="pill" data-bs-target="#v-pills-orders" type="button" role="tab" style="text-align: left;">
                            Order History
                        </button>
                        <button class="nav-link" id="v-pills-inquiries-tab" data-bs-toggle="pill" data-bs-target="#v-pills-inquiries" type="button" role="tab" style="text-align: left;">
                            My Inquiries
                        </button>
                        <a href="logout.php" class="nav-link text-danger mt-3" style="text-align: left; font-weight: 700;">
                            Logout
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-content">
                    <div class="tab-content" id="v-pills-tabContent">
                        <div class="tab-pane fade show active" id="v-pills-profile" role="tabpanel">
                            <h3 class="dashboard-title">Profile Details</h3>
                            <form action="" method="POST">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-weight:600;">Full Name</label>
                                        <input type="text" class="form-control" name="update_name" value="<?php echo htmlspecialchars($fullname); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-weight:600;">Email Address</label>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" readonly style="background:#f1f2f6;">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-weight:600;">Phone Number</label>
                                        <input type="text" class="form-control" name="update_phone" value="<?php echo htmlspecialchars($phone); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label" style="font-weight:600;">Default Delivery Address</label>
                                    <textarea class="form-control" name="update_address" rows="3" placeholder="Enter your full address e.g. House 12, ABC Estate, Nairobi"><?php echo htmlspecialchars($address ?? ''); ?></textarea>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary-custom">Update Profile</button>
                            </form>
                        </div>

                        <div class="tab-pane fade" id="v-pills-orders" role="tabpanel">
                            <h3 class="dashboard-title">Order History</h3>
                            <?php if (empty($orders)): ?>
                                <div class="text-center py-5">
                                    <div style="font-size: 3rem; color: #ddd; margin-bottom: 20px;">Cart</div>
                                    <h4 style="color: #777;">You have not placed any orders yet.</h4>
                                    <a href="products.php" class="btn btn-primary-custom mt-3">Start Shopping</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Date</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orders as $order): ?>
                                                <tr>
                                                    <td style="font-weight:800;">#<?php echo $order['id']; ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                                    <td style="font-weight:700;">KES <?php echo number_format((float) $order['total_price'], 2); ?></td>
                                                    <td><span class="status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="v-pills-inquiries" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                                <h3 class="dashboard-title mb-0">My Inquiries</h3>
                            </div>

                            <div class="card-lite mb-4">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Subject</label>
                                        <input type="text" name="subject" class="form-control" placeholder="Brief subject" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Message</label>
                                        <textarea name="message" class="form-control" rows="4" placeholder="Write your message here" required></textarea>
                                    </div>
                                    <button type="submit" name="create_inquiry" class="btn btn-primary-custom">Send Inquiry</button>
                                </form>
                            </div>

                            <?php if (empty($inquiries)): ?>
                                <div class="text-center py-5">
                                    <h4 style="color: #777;">You have no inquiries yet.</h4>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-custom">
                                        <thead>
                                            <tr>
                                                <th>Subject</th>
                                                <th>Message</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($inquiries as $inquiry): ?>
                                                <tr>
                                                    <td style="font-weight:600; color:var(--secondary);"><?php echo htmlspecialchars($inquiry['subject']); ?></td>
                                                    <td><?php echo htmlspecialchars($inquiry['message']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($inquiry['created_at'])); ?></td>
                                                    <td><span class="status-badge status-<?php echo htmlspecialchars($inquiry['status']); ?>"><?php echo ucfirst($inquiry['status']); ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include("includes/footer.php"); ?>
