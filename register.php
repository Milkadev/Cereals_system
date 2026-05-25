<?php
// Start session if needed
session_start();
include("includes/db.php");

$error_msg = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error_msg = "Passwords do not match!";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error_msg = "Email address is already registered!";
        } else {
            // Hash password and save
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO users (fullname, email, phone, password) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("ssss", $fullname, $email, $phone, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $success_msg = "Registration successful! You can now <a href='login.php'>login here</a>.";
            } else {
                $error_msg = "Something went wrong. Please try again.";
            }
            $insert_stmt->close();
        }
        $stmt->close();
    }
}

include("includes/header.php"); 
?>

<style>
/* Page-Specific Styles for Register (Inheriting the beautiful login background) */
.auth-wrapper {
    min-height: 85vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: url('https://images.unsplash.com/photo-1596525414605-6458564177eb') no-repeat center/cover;
    position: relative;
    padding: 60px 20px;
}

.auth-wrapper::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg, rgba(44, 62, 80, 0.7), rgba(39, 174, 96, 0.6));
}

.register-card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    padding: 45px 35px;
    border-radius: 20px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
    width: 100%;
    max-width: 500px;
    position: relative;
    z-index: 2;
    animation: fadeInDown 0.8s ease-out forwards;
    border: 1px solid var(--glass-border);
    text-align: center;
}

.register-card h2 {
    color: var(--secondary);
    font-weight: 800;
    margin-bottom: 25px;
    font-size: 2.2rem;
}

.form-group {
    margin-bottom: 20px;
    text-align: left;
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
    box-sizing: border-box; /* To prevent overflow */
}

.form-control-custom:focus {
    outline: none;
    border-color: var(--primary);
    background: #fff;
    box-shadow: 0 0 12px rgba(39, 174, 96, 0.25);
}

.register-btn {
    width: 100%;
    margin-top: 15px;
    padding: 14px;
    font-size: 1.15rem;
}

.auth-links {
    margin-top: 25px;
    font-size: 0.95rem;
    color: #555;
    background: rgba(255, 255, 255, 0.6);
    padding: 15px;
    border-radius: 10px;
}

.auth-links a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 800;
    transition: var(--transition);
}

.auth-links a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.row-group {
    display: flex;
    gap: 15px;
}

.row-group .form-group {
    flex: 1;
}

@media (max-width: 576px) {
    .row-group {
        flex-direction: column;
        gap: 0;
    }
}
</style>

<div class="auth-wrapper">
    <div class="register-card">
        <h2>Create an Account</h2>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger" style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: left;">
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success" style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: left;">
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" class="form-control-custom" placeholder="e.g. John Doe" required>
            </div>

            <div class="row-group">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control-custom" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control-custom" placeholder="e.g. 0712345678" required>
                </div>
            </div>
            
            <div class="row-group">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control-custom" placeholder="Password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control-custom" placeholder="Confirm" required>
                </div>
            </div>
            
            <button type="submit" class="btn-primary-custom register-btn">Sign Up</button>
        </form>
        
        <div class="auth-links">
            <p style="margin: 0;">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
