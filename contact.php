<?php
session_start();
include("includes/db.php");

$successMsg = '';
$errorMsg = '';
$nameValue = '';
$emailValue = '';
$subjectValue = '';
$messageValue = '';

if (isset($_SESSION['user_id'])) {
    $profileStmt = $conn->prepare("SELECT fullname, email FROM users WHERE id = ?");
    $profileStmt->bind_param("i", $_SESSION['user_id']);
    $profileStmt->execute();
    $profileStmt->bind_result($nameValue, $emailValue);
    $profileStmt->fetch();
    $profileStmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameValue = trim($_POST['name'] ?? $nameValue);
    $emailValue = trim($_POST['email'] ?? $emailValue);
    $subjectValue = trim($_POST['subject'] ?? '');
    $messageValue = trim($_POST['message'] ?? '');

    if (!isset($_SESSION['user_id'])) {
        $errorMsg = 'Please login to submit an inquiry so it can appear in your dashboard.';
    } elseif ($subjectValue === '' || $messageValue === '' || $nameValue === '' || $emailValue === '') {
        $errorMsg = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("INSERT INTO inquiries (user_id, subject, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $_SESSION['user_id'], $subjectValue, $messageValue);

        if ($stmt->execute()) {
            $successMsg = 'Your inquiry has been sent successfully.';
            $subjectValue = '';
            $messageValue = '';
        } else {
            $errorMsg = 'Something went wrong while sending your inquiry.';
        }

        $stmt->close();
    }
}

include("includes/header.php");
?>
<style>
.contact-wrapper {
    min-height: 85vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: url('https://images.unsplash.com/photo-1542838132-92c53300491e') no-repeat center/cover;
    position: relative;
    padding: 60px 20px;
}
.contact-wrapper::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg, rgba(44, 62, 80, 0.85), rgba(39, 174, 96, 0.75));
}
.contact-card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    padding: 50px 40px;
    border-radius: 20px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
    width: 100%;
    max-width: 600px;
    position: relative;
    z-index: 2;
    animation: fadeInDown 0.8s ease-out forwards;
    border: 1px solid var(--glass-border);
}
.contact-card h2 {
    color: var(--secondary);
    font-weight: 800;
    margin-bottom: 30px;
    font-size: 2.2rem;
    text-align: center;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--secondary);
}
.form-control-custom {
    width: 100%;
    padding: 14px 15px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 12px;
    font-family: 'Poppins', sans-serif;
    font-size: 1rem;
    transition: var(--transition);
    background: rgba(255, 255, 255, 0.8);
    box-sizing: border-box;
}
.form-control-custom:focus {
    outline: none;
    border-color: var(--primary);
    background: #fff;
    box-shadow: 0 0 12px rgba(39, 174, 96, 0.25);
}
textarea.form-control-custom {
    resize: vertical;
    min-height: 120px;
}
.submit-btn {
    width: 100%;
    margin-top: 15px;
    padding: 14px;
    font-size: 1.15rem;
}
</style>

<div class="contact-wrapper">
    <div class="contact-card">
        <h2>Get In Touch</h2>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" style="border-radius: 12px;"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
            <div class="alert alert-success" style="border-radius: 12px;"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" class="form-control-custom" placeholder="Enter your name" value="<?php echo htmlspecialchars($nameValue); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control-custom" placeholder="Enter your email" value="<?php echo htmlspecialchars($emailValue); ?>" required>
            </div>

            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control-custom" placeholder="What do you need help with?" value="<?php echo htmlspecialchars($subjectValue); ?>" required>
            </div>

            <div class="form-group">
                <label for="message">Your Message</label>
                <textarea id="message" name="message" class="form-control-custom" placeholder="How can we help you?" required><?php echo htmlspecialchars($messageValue); ?></textarea>
            </div>

            <button type="submit" class="btn-primary-custom submit-btn">Send Message</button>
        </form>
    </div>
</div>

<?php include("includes/footer.php"); ?>
