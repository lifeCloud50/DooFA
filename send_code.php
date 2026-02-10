<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Composer

$mail = new PHPMailer(true);

try {

    // Generate random verification code
    $code = rand(100000, 999999);

    // SMTP settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'your_email@gmail.com';
    $mail->Password   = 'your_app_password'; // NOT Gmail password
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    // Email info
    $mail->setFrom('your_email@gmail.com', 'Your App Name');
    $mail->addAddress('user@email.com');

    // Email content
    $mail->isHTML(true);
    $mail->Subject = 'Verification Code';
    $mail->Body    = "Your verification code is: <b>$code</b>";

    $mail->send();

    echo "Code sent successfully";

} catch (Exception $e) {
    echo "Error: {$mail->ErrorInfo}";
}
?>
