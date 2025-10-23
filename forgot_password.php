<?php
if (basename($_SERVER['PHP_SELF']) == 'forgot_password.php') {
    header("Location: index.php?page=forgot_password");
    exit;
}

$error = $_SESSION['forgot_error'] ?? '';
$success = $_SESSION['forgot_success'] ?? '';
unset($_SESSION['forgot_error'], $_SESSION['forgot_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" href="images/4.png" type="image/png">
    <link rel="stylesheet" href="logins.css">
    <style>
        .info-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196F3;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 13px;
            color: #1565c0;
            line-height: 1.6;
        }
        
        .info-box i {
            font-size: 18px;
            margin-right: 8px;
            vertical-align: middle;
        }
        
        .info-box strong {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .info-box ul {
            margin: 10px 0 0 25px;
            padding: 0;
        }
        
        .info-box li {
            margin: 5px 0;
        }
        
        .email-input-wrapper {
            position: relative;
            margin: 20px 0;
        }
        
        .email-input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 18px;
        }
        
        .email-input-wrapper input {
            padding-left: 45px !important;
        }
        
        .submit-button-wrapper {
            text-align: center;
            margin: 25px 0;
        }
        
        .back-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .back-links a {
            color: #c19a6b;
            text-decoration: none;
            font-size: 14px;
            padding: 8px 15px;
            border-radius: 6px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-links a:hover {
            background: rgba(193, 154, 107, 0.1);
            text-decoration: none;
        }
        
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading-overlay.active {
            display: flex;
        }
        
        .loading-content {
            background: white;
            padding: 30px 40px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #c19a6b;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .success-message {
            animation: slideIn 0.5s ease;
        }
        
        .error-message {
            animation: shake 0.5s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
    </style>
    <title>Forgot Password - Lalal & Co.</title>
</head>
<body>
    <div class="overlay"></div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <p style="color: #333; font-weight: 500;">Sending reset link...</p>
            <p style="color: #666; font-size: 13px; margin-top: 10px;">Please wait</p>
        </div>
    </div>
    
    <div class="login-container">
        <div class="form-box active">
            <form action="forgot_password_handler.php" method="post" id="forgotPasswordForm">
                <div class="back-button">
                    <a href="index.php?page=login" title="Back to Login"><i class='bx bx-undo'></i></a>
                </div>    
                
                <div class="logo">
                    <img src="images/loginLogo.png" alt="Lalal & Co. Logo">
                </div>
                
                <h2>FORGOT PASSWORD</h2>
                
                <?php if (!empty($error)): ?>
                    <p class='error-message'>
                        <i class='bx bx-error-circle'></i> <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <p class='success-message'>
                        <i class='bx bx-check-circle'></i> <?= htmlspecialchars($success) ?>
                    </p>
                <?php endif; ?>
                
                <div class="info-box">
                    <strong><i class='bx bx-info-circle'></i> How it works:</strong>
                    <ul>
                        <li>Enter your registered email address</li>
                        <li>We'll send you a secure reset link</li>
                        <li>Link expires in 1 hour</li>
                        <li>Check your spam folder if you don't see it</li>
                    </ul>
                </div>
                
                <div class="email-input-wrapper">
                    <i class='bx bx-envelope'></i>
                    <input type="email" 
                           name="email" 
                           placeholder="Enter your email address" 
                           id="emailInput"
                           required 
                           autocomplete="email">
                </div>
                
                <div class="submit-button-wrapper">
                    <input type="submit" 
                           value="Send Reset Link" 
                           name="forgot_password" 
                           id="submitButton">
                </div>
                
                <div class="back-links">
                    <a href="index.php?page=login">
                        <i class='bx bx-log-in'></i> Back to Login
                    </a>
                    <a href="index.php">
                        <i class='bx bx-home'></i> Home
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const form = document.getElementById('forgotPasswordForm');
        const loadingOverlay = document.getElementById('loadingOverlay');
        const emailInput = document.getElementById('emailInput');
        
        // Show loading overlay on form submit
        form.addEventListener('submit', function(e) {
            const email = emailInput.value.trim();
            
            if (!email) {
                e.preventDefault();
                alert('Please enter your email address');
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return;
            }
            
            // Show loading overlay
            loadingOverlay.classList.add('active');
        });
        
        // Email validation
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Auto-focus email input
        window.addEventListener('load', function() {
            emailInput.focus();
        });
        
        // Remove loading overlay if there's an error message
        <?php if (!empty($error)): ?>
            loadingOverlay.classList.remove('active');
        <?php endif; ?>
    </script>
</body>
</html>