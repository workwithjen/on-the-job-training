<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'rojendcruz10@gmail.com';  // your Gmail
    $mail->Password = 'kuupwdpranoq zdru';       // your App Password (not normal password!)
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('rojendcruz10@gmail.com', 'Test System');
    $mail->addAddress('christianbalobo14@gmail.com', 'You');  // recipient email

    $mail->isHTML(true);
    $mail->Subject = '🚨 PHPMailer Test Message';

    // --- HTML Email Body with CSS ---
    $mail->Body = '
    <html>
    <head>
        <style>
            body {
                font-family: Arial, Helvetica, sans-serif;
                background-color: #f4f6f8;
                margin: 0;
                padding: 0;
            }
            .email-container {
                max-width: 600px;
                margin: 40px auto;
                background-color: #ffffff;
                border-radius: 10px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                overflow: hidden;
            }
            .header {
                background-color: #007bff;
                color: white;
                text-align: center;
                padding: 20px;
            }
            .content {
                padding: 30px;
                color: #333;
                line-height: 1.6;
            }
            .content p {
                font-size: 16px;
            }
            .footer {
                background-color: #f1f1f1;
                text-align: center;
                padding: 15px;
                font-size: 14px;
                color: #777;
            }
            .button {
                display: inline-block;
                margin-top: 20px;
                background-color: #007bff;
                color: white;
                padding: 12px 20px;
                text-decoration: none;
                border-radius: 6px;
                font-weight: bold;
            }
            .button:hover {
                background-color: #0056b3;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <h2>PHPMailer Test Message</h2>
            </div>
            <div class="content">
                <p>Hello <strong>Christian Dave Balobo</strong></p>
                <p>If you received this, <strong>ROJEN A. DELA CRUZ is safe ✅</strong></p>
                <p>This is a test email sent via <em>PHPMailer with CSS styling</em>.</p>
                <a href="https://gmail.com" class="button">Open Gmail</a>
            </div>
            <div class="footer">
                &copy; ' . date("Y") . ' Test System | Sent securely using PHPMailer
            </div>
        </div>
    </body>
    </html>
    ';

    $mail->send();
    echo "✅ Email sent successfully!";
} catch (Exception $e) {
    echo "❌ Error sending email: {$mail->ErrorInfo}";
}
?>
