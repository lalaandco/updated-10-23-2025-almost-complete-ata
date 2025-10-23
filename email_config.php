<?php
// Email Configuration for PHPMailer
// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/phpmailer\phpmailer/src/Exception.php';
require 'vendor/phpmailer\phpmailer/src/PHPMailer.php';
require 'vendor/phpmailer\phpmailer/src/SMTP.php';

/**
 * Send email using PHPMailer
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return bool Success status
 */
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';  // Gmail SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'lalalandc@gmail.com';  // CHANGE THIS to your Gmail
        $mail->Password   = 'fexu sbwx bonf pxej';     // CHANGE THIS to your Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('lalalandc@gmail.com', 'Lalal');  // CHANGE THIS
        $mail->addAddress($to);
        $mail->addReplyTo('no-reply@okadascents.com', 'No Reply');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);  // Plain text alternative
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Generate verification email HTML
 */
function getVerificationEmailTemplate($name, $verificationLink) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; padding: 20px 0; border-bottom: 3px solid #c19a6b; }
            .logo { font-size: 28px; color: #7b5e57; font-weight: bold; }
            .content { padding: 30px 0; color: #333; line-height: 1.6; }
            .button { display: inline-block; background-color: #c19a6b; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; font-weight: bold; }
            .button:hover { background-color: #a07855; }
            .footer { text-align: center; padding: 20px 0; color: #888; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
            .warning { background-color: #fff4e5; padding: 15px; border-left: 4px solid #f0c987; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="logo">🌸 Okada Scents</div>
            </div>
            <div class="content">
                <h2 style="color: #7b5e57;">Welcome, ' . htmlspecialchars($name) . '! 👋</h2>
                <p>Thank you for registering with Okada Scents! We\'re excited to have you join our community.</p>
                <p>To complete your registration and activate your account, please verify your email address by clicking the button below:</p>
                
                <div style="text-align: center;">
                    <a href="' . $verificationLink . '" class="button">Verify Email Address</a>
                </div>
                
                <p>Or copy and paste this link into your browser:</p>
                <p style="background-color: #f9f9f9; padding: 10px; word-break: break-all; font-size: 12px;">' . $verificationLink . '</p>
                
                <div class="warning">
                    <strong>⚠️ Important:</strong> This verification link will expire in 24 hours. If you didn\'t create this account, please ignore this email.
                </div>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Okada Scents. All rights reserved.</p>
                <p>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ';
}

/**
 * Generate password reset email HTML
 */
function getPasswordResetEmailTemplate($name, $resetLink) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; padding: 20px 0; border-bottom: 3px solid #c19a6b; }
            .logo { font-size: 28px; color: #7b5e57; font-weight: bold; }
            .content { padding: 30px 0; color: #333; line-height: 1.6; }
            .button { display: inline-block; background-color: #c19a6b; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; font-weight: bold; }
            .button:hover { background-color: #a07855; }
            .footer { text-align: center; padding: 20px 0; color: #888; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
            .warning { background-color: #fff4e5; padding: 15px; border-left: 4px solid #f0c987; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="logo">🌸 Okada Scents</div>
            </div>
            <div class="content">
                <h2 style="color: #7b5e57;">Password Reset Request 🔐</h2>
                <p>Hello ' . htmlspecialchars($name) . ',</p>
                <p>We received a request to reset your password. Click the button below to create a new password:</p>
                
                <div style="text-align: center;">
                    <a href="' . $resetLink . '" class="button">Reset Password</a>
                </div>
                
                <p>Or copy and paste this link into your browser:</p>
                <p style="background-color: #f9f9f9; padding: 10px; word-break: break-all; font-size: 12px;">' . $resetLink . '</p>
                
                <div class="warning">
                    <strong>⚠️ Important:</strong> This link will expire in 1 hour. If you didn\'t request a password reset, please ignore this email or contact support if you\'re concerned about your account security.
                </div>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Okada Scents. All rights reserved.</p>
                <p>This is an automated message, please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ';
}

/**
 * Generate welcome email HTML (sent after verification)
 */
function getWelcomeEmailTemplate($name) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; padding: 20px 0; border-bottom: 3px solid #c19a6b; }
            .logo { font-size: 28px; color: #7b5e57; font-weight: bold; }
            .content { padding: 30px 0; color: #333; line-height: 1.6; }
            .footer { text-align: center; padding: 20px 0; color: #888; font-size: 12px; border-top: 1px solid #eee; margin-top: 30px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="logo">🌸 Okada Scents</div>
            </div>
            <div class="content">
                <h2 style="color: #7b5e57;">Welcome to Okada Scents! 🎉</h2>
                <p>Hello ' . htmlspecialchars($name) . ',</p>
                <p>Your email has been successfully verified! You can now enjoy all the features of Okada Scents.</p>
                <p>Start exploring our premium collection of fragrances and find your perfect scent.</p>
                <p>Happy shopping! 🛍️</p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Okada Scents. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ';
}
?>