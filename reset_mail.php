<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/autoload.php';

function reset_mailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $file = dirname(php_ini_loaded_file() ?: PHP_BINARY, 2) . '/sendmail/sendmail.ini';
    if (PHP_OS_FAMILY !== 'Windows' || !is_file($file)) {
        return $mail;
    }
    $config = parse_ini_file($file, false, INI_SCANNER_RAW);
    if (($config['smtp_server'] ?? '') !== 'smtp.gmail.com') {
        return $mail;
    }
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->Port = 587;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->SMTPAuth = true;
    $mail->Username = trim($config['auth_username'] ?? '');
    $mail->Password = str_replace(' ', '', $config['auth_password'] ?? '');
    $mail->Timeout = 12;
    $mail->setFrom($mail->Username, 'ElectroDeals');
    return $mail;
}

function send_reset_code(string $recipient, string $code): bool
{
    try {
        $mail = reset_mailer();
        if ($mail->Mailer === 'mail') {
            $mail->setFrom(ini_get('sendmail_from'), 'ElectroDeals');
        }
        $mail->addAddress($recipient);
        $mail->Subject = 'ElectroDeals password reset';
        $mail->Body = "Enter this code on the ElectroDeals password reset page within 15 minutes:\r\n$code\r\nIf you did not request this, ignore this message.";
        return $mail->send();
    } catch (Throwable $error) {
        error_log('Reset delivery failed: ' . get_class($error));
        return false;
    }
}