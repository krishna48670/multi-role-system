<?php
session_start();
include 'db_connect.php';

$error = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    
    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        
        // Redirect based on role
        if ($row['role'] == "admin") {
            header("Location: dashboard/lead-dashboard.php");
            exit();
        } elseif ($row['role'] == "client") {
            header("Location: dashboard/lead-dashboard.php");
            exit();
        } elseif ($row['role'] == "team") {
            header("Location: dashboard/lead-dashboard.php");
            exit();
        }
        
    } else {
        // Login failed
        $error = "Invalid username or password!";
    }
}

// Remove this block - it's in the wrong place:
// if ($row['role'] == "admin") {
//     header("Location: dashboard/sheet-dashboard.php");
// } elseif ($row['role'] == "client") {
//     header("Location: dashboard/sheet-dashboard.php");
// } elseif ($row['role'] == "team") {
//     header("Location: dashboard/sheet-dashboard.php");
// }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Multi-Role System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-container">
            <div style="text-align: center; margin-bottom: 30px;">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; font-size: 36px;">
                    🔐
                </div>
                <h2 style="margin: 0; font-size: 28px; color: #333;">Welcome Back</h2>
                <p style="color: #64748b; font-size: 14px; margin-top: 8px;">Sign in to access your dashboard</p>
            </div>
            
            <!-- Error Message -->
            <?php if($error != ""): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="">
                
                <!-- Username Input -->
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        placeholder="Enter your username"
                        autocomplete="username"
                    >
                </div>
                
                <!-- Password Input -->
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        placeholder="Enter your password"
                        autocomplete="current-password"
                    >
                </div>
                
                <!-- Remember Me (Optional) -->
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; font-size: 14px; color: #64748b; cursor: pointer;">
                        <input type="checkbox" style="margin-right: 8px; width: auto;">
                        Remember me
                    </label>
                    <a href="#" style="font-size: 14px; color: #667eea; text-decoration: none;">Forgot password?</a>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
                
            </form>
            
            <!-- Demo Credentials Info --
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                <p style="text-align: center; color: #64748b; font-size: 13px; margin-bottom: 15px;">
                    <strong><i class="fas fa-info-circle"></i> Demo Credentials:</strong>
                </p>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-size: 12px;">
                    <div style="text-align: center; padding: 10px; background: #f8fafc; border-radius: 8px;">
                        <strong style="color: #ef4444;">Admin</strong><br>
                        <span style="color: #64748b;">admin / admin123</span>
                    </div>
                    <div style="text-align: center; padding: 10px; background: #f8fafc; border-radius: 8px;">
                        <strong style="color: #8b5cf6;">Client</strong><br>
                        <span style="color: #64748b;">client1 / client123</span>
                    </div>
                    <div style="text-align: center; padding: 10px; background: #f8fafc; border-radius: 8px;">
                        <strong style="color: #10b981;">Team</strong><br>
                        <span style="color: #64748b;">team1 / team123</span>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div style="margin-top: 20px; text-align: center;">
                <p style="font-size: 12px; color: #94a3b8;">
                    © 2025 Multi-Role System. All rights reserved.
                </p>
            </div>
            
        </div>
    </div>
</body>
</html>