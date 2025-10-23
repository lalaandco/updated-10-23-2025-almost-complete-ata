<?php
session_start();
require_once 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

if (isset($_POST['forgot_password'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $_SESSION['forgot_error'] = "Please enter your email address.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_error'] = "Invalid email format.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Generate unique token
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store token in database
        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
        $update->bind_param("sss", $token_hash, $expiry, $email);
        
        if ($update->execute()) {
            $mail = new PHPMailer(true);
            
            try {
                // ⚠️ CHANGE THESE VALUES ⚠️
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'YOUR-EMAIL@gmail.com';        // ← Change this
                $mail->Password = 'your app password here';       // ← Change this
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                
                // Recipients
                $mail->setFrom('YOUR-EMAIL@gmail.com', 'Lalal & Co.');  // ← Change this
                $mail->addAddress($email, $user['name']);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request - Lalal & Co.';
                
                // Get current domain
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                $domain = $_SERVER['HTTP_HOST'];
                $reset_link = $protocol . "://" . $domain . "/index.php?page=reset_password&token=" . $token;
                
                $mail->Body = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset='UTF-8'>
                        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                        <style>
                            * { margin: 0; padding: 0; box-sizing: border-box; }
                            body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background-color: #f5f5f5; padding: 20px; }
                            .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
                            .header { background: linear-gradient(135deg, #d4c4b0 0%, #e8ddd0 50%, #c9b8a8 100%); padding: 40px 30px; text-align: center; }
                            .header h1 { color: #6b4f3a; font-size: 28px; margin: 0; font-weight: 600; letter-spacing: 1px; }
                            .logo { width: 80px; height: 80px; margin: 0 auto 15px; font-size: 50px; }
                            .content { padding: 40px 30px; color: #333; line-height: 1.7; }
                            .content p { margin-bottom: 16px; font-size: 15px; }
                            .greeting { font-size: 18px; font-weight: 600; color: #6b4f3a; margin-bottom: 20px; }
                            .button-container { text-align: center; margin: 35px 0; }
                            .reset-button { display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #c19a6b, #a07855); color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 15px rgba(193, 154, 107, 0.3); }
                            .link-box { background: #f8f9fa; border-left: 4px solid #c19a6b; padding: 15px; border-radius: 4px; margin: 25px 0; }
                            .link-text { font-size: 13px; color: #666; word-break: break-all; font-family: 'Courier New', monospace; }
                            .warning-box { background: #fff4e5; border-left: 4px solid #f0c987; padding: 20px; border-radius: 4px; margin: 25px 0; }
                            .warning-box strong { color: #8b4513; display: block; margin-bottom: 12px; font-size: 15px; }
                            .warning-box ul { margin: 0; padding-left: 20px; }
                            .warning-box li { margin: 8px 0; color: #6b4f3a; font-size: 14px; }
                            .footer { background: #f8f9fa; padding: 25px 30px; text-align: center; border-top: 1px solid #e0e0e0; }
                            .footer p { font-size: 13px; color: #666; margin: 5px 0; }
                            .divider { height: 1px; background: linear-gradient(to right, transparent, #e0e0e0, transparent); margin: 25px 0; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <div class='logo'>🌸</div>
                                <h1>Password Reset Request</h1>
                            </div>
                            
                            <div class='content'>
                                <p class='greeting'>Hello " . htmlspecialchars($user['name']) . ",</p>
                                
                                <p>We received a request to reset the password for your <strong>Lalal & Co.</strong> account.</p>
                                
                                <p>To create a new password, please click the button below:</p>
                                
                                <div class='button-container'>
                                    <a href='" . $reset_link . "' class='reset-button'>Reset My Password</a>
                                </div>
                                
                                <div class='divider'></div>
                                
                                <p style='font-size: 14px; color: #666;'>If the button doesn't work, copy and paste this link into your browser:</p>
                                
                                <div class='link-box'>
                                    <div class='link-text'>" . $reset_link . "</div>
                                </div>
                                
                                <div class='warning-box'>
                                    <strong>⚠️ Important Security Information:</strong>
                                    <ul>
                                        <li><strong>This link expires in 1 hour</strong> for your security</li>
                                        <li>If you didn't request this password reset, please ignore this email</li>
                                        <li>Never share this link with anyone</li>
                                        <li>Your password will remain unchanged until you complete the reset process</li>
                                    </ul>
                                </div>
                                
                                <div class='divider'></div>
                                
                                <p style='font-size: 13px; color: #888;'>If you have any questions or concerns, please contact our support team.</p>
                            </div>
                            
                            <div class='footer'>
                                <p style='color: #6b4f3a; font-weight: 600; font-size: 14px; margin-bottom: 10px;'>Lalal & Co.</p>
                                <p>This is an automated message. Please do not reply to this email.</p>
                                <p>&copy; " . date('Y') . " Lalal & Co. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                ";
                
                $mail->AltBody = "Hello {$user['name']},\n\n"
                    . "We received a request to reset your password for your Lalal & Co. account.\n\n"
                    . "To reset your password, please visit this link:\n{$reset_link}\n\n"
                    . "IMPORTANT:\n"
                    . "- This link will expire in 1 hour\n"
                    . "- If you didn't request this, please ignore this email\n"
                    . "- Never share this link with anyone\n\n"
                    . "Thank you,\nLalal & Co. Team";
                
                $mail->send();
                
                $_SESSION['forgot_success'] = "Password reset link has been sent to your email. Please check your inbox (and spam folder).";
                header("Location: index.php?page=forgot_password");
                exit();
                
            } catch (Exception $e) {
                error_log("PHPMailer Error: " . $mail->ErrorInfo);
                $_SESSION['forgot_error'] = "Failed to send email. Please try again later or contact support.";
                header("Location: index.php?page=forgot_password");
                exit();
            }
        } else {
            $_SESSION['forgot_error'] = "Something went wrong. Please try again.";
            header("Location: index.php?page=forgot_password");
            exit();
        }
        
        $update->close();
    } else {
        // Security: Don't reveal if email exists
        $_SESSION['forgot_success'] = "If that email is registered, you will receive a password reset link shortly.";
        header("Location: index.php?page=forgot_password");
        exit();
    }
    
    $stmt->close();
}

$conn->close();
?>