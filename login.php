<?php
// Start session if needed
session_start();
include("includes/db.php");

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, fullname, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $fullname, $hashed_password, $role);
        $stmt->fetch();
        
        if (password_verify($password, $hashed_password)) {
            // Setup Session
            $_SESSION['user_id'] = $id;
            $_SESSION['fullname'] = $fullname;
            $_SESSION['role'] = $role;
            
            // Redirect to dashboard based on role
            if ($role === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error_msg = "Invalid password.";
        }
    } else {
        $error_msg = "No account found with that email.";
    }
    $stmt->close();
}

include("includes/header.php"); 
?>

<style>
/* Page-Specific Styles for Login */
.auth-wrapper {
    min-height: 85vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: url('https://images.unsplash.com/photo-1596525414605-6458564177eb') no-repeat center/cover;
    position: relative;
    padding: 40px 20px;
}

.auth-wrapper::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg, rgba(44, 62, 80, 0.7), rgba(39, 174, 96, 0.6));
}

.login-card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    padding: 45px 35px;
    border-radius: 20px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
    width: 100%;
    max-width: 420px;
    position: relative;
    z-index: 2;
    animation: fadeInDown 0.8s ease-out forwards;
    border: 1px solid var(--glass-border);
    text-align: center;
}

.login-card h2 {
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

.login-btn {
    width: 100%;
    margin-top: 15px;
    padding: 14px;
    font-size: 1.15rem;
}

.auth-links {
    margin-top: 25px;
    font-size: 0.95rem;
    color: #555;
}

.auth-links a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
}

.auth-links a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}
</style>

<div class="auth-wrapper">
    <div class="login-card">
        <h2>Welcome Back</h2>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger" style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: left;">
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control-custom" placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control-custom" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn-primary-custom login-btn">Login</button>
        </form>
        
        <div class="auth-links">
            <p>Don't have an account? <a href="register.php">Sign up</a></p>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
