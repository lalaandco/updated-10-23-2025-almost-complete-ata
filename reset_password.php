<?php
if (basename($_SERVER['PHP_SELF']) == 'reset_password.php') {
    header("Location: index.php?page=reset_password&token=" . ($_GET['token'] ?? ''));
    exit;
}

$token = $_GET['token'] ?? '';
$error = $_SESSION['reset_error'] ?? '';
$success = $_SESSION['reset_success'] ?? '';
unset($_SESSION['reset_error'], $_SESSION['reset_success']);

if (empty($token)) {
    $_SESSION['reset_error'] = "Invalid or missing reset token.";
    header("Location: index.php?page=forgot_password");
    exit;
}

// Verify token is valid and not expired
require_once 'config.php';
$token_hash = hash('sha256', $token);
$stmt = $conn->prepare("SELECT email, name, reset_token_expiry FROM users WHERE reset_token = ?");
$stmt->bind_param("s", $token_hash);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['forgot_error'] = "Invalid or expired reset link.";
    header("Location: index.php?page=forgot_password");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if token is expired
if (strtotime($user['reset_token_expiry']) < time()) {
    $_SESSION['forgot_error'] = "Reset link has expired. Please request a new one.";
    header("Location: index.php?page=forgot_password");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" href="images/4.png" type="image/png">
    <link rel="stylesheet" href="logins.css">
    <title>Reset Password</title>
</head>
<body>
    <div class="overlay"></div>
    <div class="login-container">
        <div class="form-box active">
            <form action="reset_password_handler.php" method="post">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                
                <div class="logo">
                    <img src="images/loginLogo.png" alt="logo">
                </div>
                <h2>RESET PASSWORD</h2>
                
                <?php if (!empty($error)): ?>
                    <p class='error-message'><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <p class='success-message'><?= htmlspecialchars($success) ?></p>
                <?php endif; ?>
                
                <p style="font-size: 14px; color: #666; margin-bottom: 20px;">
                    Hello <strong><?= htmlspecialchars($user['name']) ?></strong>, enter your new password below.
                </p>
                
                <div class="password-wrapper">
                    <input type="password" name="new_password" placeholder="New Password (min. 8 characters)" id="newPassword" required>
                    <i class='bx bx-show toggle-icon' id="toggleNewPassword"></i>
                </div>
                
                <div class="password-wrapper">
                    <input type="password" name="confirm_password" placeholder="Confirm New Password" id="confirmPassword" required>
                    <i class='bx bx-show toggle-icon' id="toggleConfirmPassword"></i>
                </div>
                
                <div style="background: #f0f8ff; border-left: 4px solid #4a90e2; padding: 12px; margin: 15px 0; font-size: 13px;">
                    <strong>Password Requirements:</strong>
                    <ul style="margin: 8px 0; padding-left: 20px;">
                        <li>At least 8 characters long</li>
                        <li>Must contain at least one number or symbol</li>
                    </ul>
                </div>
                
                <input type="submit" value="Reset Password" name="reset_password" style="margin-top: 20px; width: auto; padding: 15px 30px;"><br>
                
                <p style="margin-top: 20px;">
                    <a href="index.php?page=login" style="color: #c19a6b;">Back to Login</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        function setupPasswordToggle(toggleId, inputId) {
            const toggle = document.getElementById(toggleId);
            const input = document.getElementById(inputId);
            
            if (toggle && input) {
                toggle.addEventListener('click', function() {
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.classList.remove('bx-show');
                        this.classList.add('bx-hide');
                    } else {
                        input.type = 'password';
                        this.classList.remove('bx-hide');
                        this.classList.add('bx-show');
                    }
                });
            }
        }

        setupPasswordToggle('toggleNewPassword', 'newPassword');
        setupPasswordToggle('toggleConfirmPassword', 'confirmPassword');
    </script>
</body>
</html>