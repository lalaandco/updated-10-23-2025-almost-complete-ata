<?php
session_start();
require_once 'config.php';
require_once 'email_config.php';

$error = '';
$success = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verify token
    $stmt = $conn->prepare("SELECT id, name, email, email_verified FROM users WHERE verification_token = ? AND verification_token_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['email_verified'] == 1) {
            $success = "Your email is already verified! You can now log in.";
        } else {
            // Update user as verified
            $update = $conn->prepare("UPDATE users SET email_verified = 1, verification_token = NULL, verification_token_expires = NULL WHERE id = ?");
            $update->bind_param("i", $user['id']);
            
            if ($update->execute()) {
                // Send welcome email
                $email_body = getWelcomeEmailTemplate($user['name']);
                sendEmail($user['email'], "Welcome to Okada Scents!", $email_body);
                
                $success = "Email verified successfully! You can now log in to your account.";
            } else {
                $error = "Failed to verify email. Please try again.";
            }
            $update->close();
        }
    } else {
        $error = "Invalid or expired verification link. Please request a new verification email.";
    }
    $stmt->close();
} else {
    $error = "No verification token provided.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" href="images/4.png" type="image/png">
    <title>Email Verification - Okada Scents</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #d4c4b0 0%, #e8ddd0 50%, #c9b8a8 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .verification-container {
            max-width: 500px;
            width: 100%;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .logo {
            margin-bottom: 30px;
        }
        
        .logo img {
            max-width: 150px;
            height: auto;
        }
        
        .icon-box {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }
        
        .icon-box.success {
            background-color: #e6f4ea;
            color: #1b5e20;
        }
        
        .icon-box.error {
            background-color: #fff4e5;
            color: #8b4513;
        }
        
        h2 {
            color: #7b5e57;
            margin-bottom: 15px;
            font-size: 24px;
        }
        
        p {
            color: #666;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        
        .btn {
            display: inline-block;
            background-color: #c19a6b;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            margin: 5px;
        }
        
        .btn:hover {
            background-color: #a07855;
        }
        
        .btn-secondary {
            background-color: #66bfa6;
        }
        
        .btn-secondary:hover {
            background-color: #4ca88d;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success-message {
            background-color: #e6f4ea;
            color: #1b5e20;
            border: 1px solid #a5d6a7;
        }
        
        .error-message {
            background-color: #fff4e5;
            color: #8b4513;
            border: 1px solid #f0c987;
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <?php if (!empty($success)): ?>
            <div class="icon-box success">
                <i class='bx bx-check-circle'></i>
            </div>
            <h2>Email Verified!</h2>
            <div class="message success-message">
                <?= htmlspecialchars($success); ?>
            </div>
            <p>Your account is now active. You can start shopping and exploring our premium fragrances!</p>
            <a href="index.php?page=login" class="btn">Go to Login</a>
            <a href="index.php" class="btn btn-secondary">Browse Products</a>
            
        <?php elseif (!empty($error)): ?>
            <div class="icon-box error">
                <i class='bx bx-error-circle'></i>
            </div>
            <h2>Verification Failed</h2>
            <div class="message error-message">
                <?= htmlspecialchars($error); ?>
            </div>
            <p>Don't worry! You can request a new verification email or contact support for assistance.</p>
            
            <form action="login_register.php" method="post" style="margin-top: 20px;">
                <input type="email" name="email" placeholder="Enter your email" 
                       style="width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 8px;" required>
                <button type="submit" name="resend_verification" class="btn">Resend Verification Email</button>
            </form>
            
            <a href="index.php?page=login" class="btn btn-secondary" style="margin-top: 10px;">Back to Login</a>
        <?php endif; ?>
    </div>
</body>
</html>