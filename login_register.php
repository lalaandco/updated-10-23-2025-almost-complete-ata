<?php
session_start();
require_once 'config.php';
require_once 'email_config.php';

// REGISTRATION HANDLER
if (isset($_POST['register'])){ 
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $contact_number = trim($_POST["contact-number"]);
    
    // Address fields
    $house_number = trim($_POST["house_number"]);
    $street = trim($_POST["street"]);
    $barangay = trim($_POST["barangay"]);
    $city_data = $_POST["city"];
    $postal_code = trim($_POST["postal_code"]);
    
    $password_raw = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Parse city data
    $city_parts = explode('|', $city_data);
    $city = $city_parts[0] ?? '';
    $province = $city_parts[1] ?? '';
    
    $full_address = trim("$house_number $street, $barangay, $city, $province $postal_code");

    // Store inputs for repopulation
    $_SESSION['old_inputs'] = [
        'name' => $name,
        'email' => $email,
        'contact-number' => $contact_number,
        'house_number' => $house_number,
        'street' => $street,
        'barangay' => $barangay,
        'postal_code' => $postal_code
    ];

    // Validations
    if (empty($name) || empty($email) || empty($contact_number) || empty($house_number) || 
        empty($street) || empty($barangay) || empty($city) || empty($postal_code) || 
        empty($password_raw) || empty($confirm_password)) {
        $_SESSION['register_error'] = "Please complete all fields";
        $_SESSION['active_form'] = "register"; 
        header("Location: index.php?page=login");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_error'] = "Invalid email format";
        $_SESSION['active_form'] = "register";
        header("Location: index.php?page=login");
        exit();
    }

    if (!preg_match('/^[0-9]{11}$/', $contact_number)) {
        $_SESSION['register_error'] = "Contact number must be exactly 11 digits";
        $_SESSION['active_form'] = "register"; 
        header("Location: index.php?page=login");
        exit();
    }

    if (!preg_match('/^[0-9]{4}$/', $postal_code)) {
        $_SESSION['register_error'] = "Postal code must be exactly 4 digits";
        $_SESSION['active_form'] = "register";
        header("Location: index.php?page=login");
        exit();
    }

    if (strlen($password_raw) < 8) {
        $_SESSION['register_error'] = "Password must be at least 8 characters long";
        $_SESSION['active_form'] = "register"; 
        header("Location: index.php?page=login");
        exit();
    }

    if (!preg_match('/[^A-Za-z]/', $password_raw)) {
        $_SESSION['register_error'] = "Password must contain at least one number or symbol";
        $_SESSION['active_form'] = "register"; 
        header("Location: index.php?page=login");
        exit();
    }

    if ($password_raw !== $confirm_password) {
        $_SESSION['register_error'] = "Passwords do not match";
        $_SESSION['active_form'] = "register";
        header("Location: index.php?page=login");
        exit();
    }

    // Check if email exists
    $checkEmail = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $result = $checkEmail->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['register_error'] = "Email is already registered!";
        $_SESSION['active_form'] = "register"; 
        header("Location: index.php?page=login");
        exit();
    }
    $checkEmail->close();
    
    // Hash password
    $password = password_hash($password_raw, PASSWORD_DEFAULT);
    
    // Generate verification token
    $verification_token = bin2hex(random_bytes(32));
    $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Insert user with verification token
    $insert = $conn->prepare("
        INSERT INTO users (
            name, email, password, address,
            house_number, street, barangay, city, province, postal_code,
            contact_number, email_verified, verification_token, verification_token_expires
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
    ");
    
    if (!$insert) {
        $_SESSION['register_error'] = "Database error: " . $conn->error;
        $_SESSION['active_form'] = "register";
        header("Location: index.php?page=login");
        exit();
    }
    
    $insert->bind_param(
        "sssssssssssss", 
        $name, $email, $password, $full_address,
        $house_number, $street, $barangay, $city, $province, $postal_code,
        $contact_number, $verification_token, $token_expires
    );
    
    if ($insert->execute()) {
        // Send verification email
        $verification_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $verification_token;
        $email_body = getVerificationEmailTemplate($name, $verification_link);
        
        if (sendEmail($email, "Verify Your Email - Okada Scents", $email_body)) {
            $_SESSION['register_success'] = "Registration successful! Please check your email to verify your account.";
            $_SESSION['active_form'] = "login"; 
            unset($_SESSION['old_inputs']);
        } else {
            $_SESSION['register_error'] = "Registration successful but we couldn't send the verification email. Please contact support.";
            $_SESSION['active_form'] = "register";
        }
        header("Location: index.php?page=login");
        exit();
    } else {
        $_SESSION['register_error'] = "Registration failed: " . $conn->error;
        $_SESSION['active_form'] = "register";
        header("Location: index.php?page=login");
        exit();
    }
    $insert->close();
}

// LOGIN HANDLER
if (isset($_POST["login"])){
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Please enter both email and password.";
        $_SESSION['active_form'] = "login"; 
        header("Location: index.php?page=login");
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Check if email is verified
            if ($user['email_verified'] == 0) {
                $_SESSION['login_error'] = "Please verify your email before logging in. Check your inbox for the verification link.";
                $_SESSION['active_form'] = "login";
                header("Location: index.php?page=login");
                exit();
            }
            
            // Login successful
            $_SESSION['name'] = $user["name"];
            $_SESSION['email'] = $user["email"];
            $_SESSION['contact-number'] = $user["contact_number"];
            
            $full_address = trim(
                $user["house_number"] . " " . 
                $user["street"] . ", " . 
                $user["barangay"] . ", " . 
                $user["city"] . ", " . 
                $user["province"] . " " . 
                $user["postal_code"]
            );
            $_SESSION["address"] = $full_address;
            
            $_SESSION["house_number"] = $user["house_number"];
            $_SESSION["street"] = $user["street"];
            $_SESSION["barangay"] = $user["barangay"];
            $_SESSION["city"] = $user["city"];
            $_SESSION["province"] = $user["province"];
            $_SESSION["postal_code"] = $user["postal_code"];

            header("Location: index.php");
            exit();
        } else {
            $_SESSION['active_form'] = "login"; 
            $_SESSION['login_error'] = "Incorrect password.";
            header("Location: index.php?page=login");
            exit();
        }    
    }
    
    $_SESSION['active_form'] = "login"; 
    $_SESSION['login_error'] = "Email not found.";
    header("Location: index.php?page=login");
    exit();
    $stmt->close();
}

// FORGOT PASSWORD REQUEST
if (isset($_POST["forgot_password"])){
    $email = trim($_POST["email"]);

    if (empty($email)) {
        $_SESSION['forgot_error'] = "Please enter your email address.";
        header("Location: index.php?page=forgot-password");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_error'] = "Invalid email format";
        header("Location: index.php?page=forgot-password");
        exit();
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Update user with reset token
        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?");
        $update->bind_param("sss", $reset_token, $token_expires, $email);
        
        if ($update->execute()) {
            // Send reset email
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $reset_token;
            $email_body = getPasswordResetEmailTemplate($user['name'], $reset_link);
            
            if (sendEmail($email, "Password Reset Request - Okada Scents", $email_body)) {
                $_SESSION['forgot_success'] = "Password reset link has been sent to your email. Please check your inbox.";
            } else {
                $_SESSION['forgot_error'] = "Failed to send reset email. Please try again later.";
            }
        } else {
            $_SESSION['forgot_error'] = "An error occurred. Please try again.";
        }
        $update->close();
    } else {
        // Don't reveal if email exists or not (security best practice)
        $_SESSION['forgot_success'] = "If an account exists with this email, a password reset link has been sent.";
    }
    $stmt->close();
    header("Location: index.php?page=forgot-password");
    exit();
}

// RESET PASSWORD
if (isset($_POST["reset_password"])){
    $token = $_POST["token"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($new_password) || empty($confirm_password)) {
        $_SESSION['reset_error'] = "Please fill in all fields.";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit();
    }

    if (strlen($new_password) < 8) {
        $_SESSION['reset_error'] = "Password must be at least 8 characters long";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit();
    }

    if (!preg_match('/[^A-Za-z]/', $new_password)) {
        $_SESSION['reset_error'] = "Password must contain at least one number or symbol";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit();
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['reset_error'] = "Passwords do not match";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit();
    }

    // Verify token
    $stmt = $conn->prepare("SELECT id, email, name FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Hash new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password and clear reset token
        $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
        $update->bind_param("si", $hashed_password, $user['id']);
        
        if ($update->execute()) {
            $_SESSION['login_success'] = "Password reset successful! You can now log in with your new password.";
            $_SESSION['active_form'] = "login";
            header("Location: index.php?page=login");
            exit();
        } else {
            $_SESSION['reset_error'] = "Failed to reset password. Please try again.";
            header("Location: reset_password.php?token=" . urlencode($token));
            exit();
        }
        $update->close();
    } else {
        $_SESSION['reset_error'] = "Invalid or expired reset token. Please request a new password reset.";
        header("Location: index.php?page=forgot-password");
        exit();
    }
    $stmt->close();
}

// RESEND VERIFICATION EMAIL
if (isset($_POST["resend_verification"])){
    $email = trim($_POST["email"]);

    if (empty($email)) {
        $_SESSION['login_error'] = "Please enter your email address.";
        $_SESSION['active_form'] = "login";
        header("Location: index.php?page=login");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, name, email, email_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['email_verified'] == 1) {
            $_SESSION['login_error'] = "This email is already verified. You can log in now.";
            $_SESSION['active_form'] = "login";
            header("Location: index.php?page=login");
            exit();
        }
        
        // Generate new verification token
        $verification_token = bin2hex(random_bytes(32));
        $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $update = $conn->prepare("UPDATE users SET verification_token = ?, verification_token_expires = ? WHERE email = ?");
        $update->bind_param("sss", $verification_token, $token_expires, $email);
        
        if ($update->execute()) {
            // Send verification email
            $verification_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $verification_token;
            $email_body = getVerificationEmailTemplate($user['name'], $verification_link);
            
            if (sendEmail($email, "Verify Your Email - Okada Scents", $email_body)) {
                $_SESSION['login_success'] = "Verification email has been resent. Please check your inbox.";
            } else {
                $_SESSION['login_error'] = "Failed to send verification email. Please try again later.";
            }
        }
        $update->close();
    } else {
        $_SESSION['login_error'] = "Email not found.";
    }
    $stmt->close();
    
    $_SESSION['active_form'] = "login";
    header("Location: index.php?page=login");
    exit();
}

$conn->close();
?>