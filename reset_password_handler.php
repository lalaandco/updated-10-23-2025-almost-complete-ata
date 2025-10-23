<?php
session_start();
require_once 'config.php';

if (isset($_POST['reset_password'])) {
    $token = $_POST['token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($token)) {
        $_SESSION['reset_error'] = "Invalid reset token.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    if (empty($new_password) || empty($confirm_password)) {
        $_SESSION['reset_error'] = "Please fill in all fields.";
        header("Location: index.php?page=reset_password&token=" . urlencode($token));
        exit();
    }
    
    if (strlen($new_password) < 8) {
        $_SESSION['reset_error'] = "Password must be at least 8 characters long.";
        header("Location: index.php?page=reset_password&token=" . urlencode($token));
        exit();
    }
    
    if (!preg_match('/[^A-Za-z]/', $new_password)) {
        $_SESSION['reset_error'] = "Password must contain at least one number or symbol.";
        header("Location: index.php?page=reset_password&token=" . urlencode($token));
        exit();
    }
    
    if ($new_password !== $confirm_password) {
        $_SESSION['reset_error'] = "Passwords do not match.";
        header("Location: index.php?page=reset_password&token=" . urlencode($token));
        exit();
    }
    
    // Verify token
    $token_hash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT id, email, reset_token_expiry FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['forgot_error'] = "Invalid or expired reset link.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Check if token is expired
    if (strtotime($user['reset_token_expiry']) < time()) {
        $_SESSION['forgot_error'] = "Reset link has expired. Please request a new one.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    // Hash new password
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password and clear reset token
    $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
    $update->bind_param("si", $password_hash, $user['id']);
    
    if ($update->execute()) {
        $_SESSION['login_error'] = ''; // Clear any login errors
        $_SESSION['register_success'] = "Password reset successful! You can now log in with your new password.";
        $_SESSION['active_form'] = "login";
        header("Location: index.php?page=login");
        exit();
    } else {
        $_SESSION['reset_error'] = "Failed to reset password. Please try again.";
        header("Location: index.php?page=reset_password&token=" . urlencode($token));
        exit();
    }
    
    $update->close();
}

$conn->close();
?>