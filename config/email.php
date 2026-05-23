<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Global function to send email via Gmail SMTP (PHPMailer)
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $htmlContent HTML body of the email
 * @param string $altText Optional plain-text alternative body
 * @return bool True if sent successfully, false otherwise
 */
function sendEmail($to, $subject, $htmlContent, $altText = '') {
    $mail = new PHPMailer(true);
    try {
        // SMTP Server configuration
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'raeszogaj@gmail.com';
        $mail->Password   = 'ctlv sjaw ukpo dmpi'; // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Port 587 uses STARTTLS
        $mail->Port       = 587;

        // Sender and Recipient settings
        $mail->setFrom('raeszogaj@gmail.com', 'e-Kosova Proaktive');
        $mail->addAddress($to);

        // Content settings
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlContent;
        if (!empty($altText)) {
            $mail->AltBody = $altText;
        }

        // Set encoding
        $mail->CharSet = 'UTF-8';

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
