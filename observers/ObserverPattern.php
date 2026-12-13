<?php
interface Observer {
    public function update($data);
}

interface Subject {
    public function attach(Observer $observer);
    public function detach(Observer $observer);
    public function notify($data);
}

// Subject Implementation
class RegistrationEvent implements Subject {
    private $observers = [];

    public function attach(Observer $observer) {
        $this->observers[] = $observer;
    }

    public function detach(Observer $observer) {
        $this->observers = array_filter($this->observers, fn($o) => $o !== $observer);
    }

    public function notify($data) {
        foreach ($this->observers as $observer) {
            $observer->update($data);
        }
    }
}

// Observer Implementations

// 1. Send Emergency Alert Email
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class SendEmergencyAlertEmail implements Observer {
    public function update($data) {
        $name  = $data['name'] ?? 'Student';
        $email = $data['email'] ?? '';

        if (empty($email)) return;

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'youremail@gmail.com'; // replace with your email
            $mail->Password   = 'your_app_password';   // Gmail App password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->CharSet = 'UTF-8';
            $mail->setFrom($mail->Username, 'Cebu Eastern College Emergency Alert');
            $mail->addAddress($email, $name);

            $mail->isHTML(true);
            $mail->Subject = 'Emergency Alert Notification';
            $mail->Body    = "<h3>Hello {$name},</h3><p>This is an important emergency alert from Cebu Eastern College. Please check the college announcements immediately.</p>";

            $mail->send();
            echo "<p style='color:green;'>✅ Emergency alert sent to {$email}</p>";
        } catch (Exception $e) {
            echo "<p style='color:red;'>❌ Email sending failed: {$mail->ErrorInfo}</p>";
        }
    }
}

// 2. Log Emergency Alert (simple file log)
class LogEmergencyAlert implements Observer {
    public function update($data) {
        $log = "[" . date("Y-m-d H:i:s") . "] Emergency alert sent to: " . 
               ($data['name'] ?? 'Unknown') . " <" . ($data['email'] ?? '-') . ">\n";
        file_put_contents(__DIR__ . "/emergency_alert.log", $log, FILE_APPEND);
    }
}
?>
