<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function password_reset_base_url(): string {
    $baseUrl = trim(required_env('APP_BASE_URL'));
    $parts = parse_url($baseUrl);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        throw new RuntimeException('APP_BASE_URL must be an absolute HTTP or HTTPS base URL without credentials, query, or fragment.');
    }

    $host = $parts['host'];
    $validHostname = preg_match('/^(?=.{1,253}$)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?))*$/', $host);
    if (!filter_var($host, FILTER_VALIDATE_IP) && !$validHostname) {
        throw new RuntimeException('APP_BASE_URL contains an invalid host.');
    }

    $path = $parts['path'] ?? '';
    if (preg_match('/[\x00-\x20\\\\?#]/', $path) || preg_match('#(?:^|/)\.\.?(/|$)#', $path)) {
        throw new RuntimeException('APP_BASE_URL contains an invalid path.');
    }
    if (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)) {
        throw new RuntimeException('APP_BASE_URL contains an invalid port.');
    }

    return rtrim($baseUrl, '/');
}

function assert_password_reset_mail_configured(): void {
    required_env('GMAIL_SMTP_USER');
    required_env('GMAIL_APP_PASSWORD');
    required_env('GMAIL_SMTP_HOST');
    $port = (int)required_env('GMAIL_SMTP_PORT');
    if ($port < 1 || $port > 65535) {
        throw new RuntimeException('GMAIL_SMTP_PORT is invalid.');
    }
    password_reset_base_url();
}

function create_smtp_mailer(): PHPMailer {
    $smtpUser = required_env('GMAIL_SMTP_USER');
    $appPassword = str_replace(' ', '', required_env('GMAIL_APP_PASSWORD'));
    $smtpHost = required_env('GMAIL_SMTP_HOST');
    $smtpPort = (int)required_env('GMAIL_SMTP_PORT');

    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $smtpHost;
    $mailer->SMTPAuth = true;
    $mailer->Username = $smtpUser;
    $mailer->Password = $appPassword;
    $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = $smtpPort;
    $mailer->CharSet = 'UTF-8';
    $mailer->setFrom($smtpUser, 'LightningRoot');

    return $mailer;
}

function send_password_reset_email(string $email, string $token): void {
    $resetUrl = password_reset_base_url() . '/reset-password.php?token=' . rawurlencode($token);
    $mailer = create_smtp_mailer();
    $mailer->addAddress($email);
    $mailer->Subject = 'Reset your LightningRoot password';
    $mailer->Body = "We received a request to reset the password for your LightningRoot account.\n\n"
        . "Use this link within 60 minutes to choose a new password:\n$resetUrl\n\n"
        . "If you did not request this, you can ignore this email.";
    $mailer->AltBody = $mailer->Body;
    $mailer->send();
}

function send_contact_emails(string $name, string $email, string $message): array {
    $recipient = required_env('CONTACT_EMAIL');
    $mailer = create_smtp_mailer();
    $smtpUser = $mailer->Username;

    $safeName = preg_replace('/[\r\n]+/', ' ', $name);
    $mailer->addAddress($recipient);
    $mailer->addReplyTo($email, $safeName);
    $mailer->Subject = 'LightningRoot contact message from ' . $safeName;
    $mailer->Body = "Name: $name\nEmail: $email\n\n$message";
    $mailer->send();

    $autoReplySent = false;
    try {
        $mailer->clearAddresses();
        $mailer->clearReplyTos();
        $mailer->addAddress($email, $safeName);
        $mailer->Subject = 'We received your message - LightningRoot';
        $mailer->Body = "Hi $safeName,\n\nThanks for contacting LightningRoot. We received your message and will get back to you soon.\n\nYour message:\n$message\n\nRegards,\nThe LightningRoot team";
        $mailer->send();
        $autoReplySent = true;
    } catch (Exception $e) {
        app_log('error', 'Contact auto-reply could not be sent', ['email' => $email, 'error' => $e->getMessage()]);
    }

    return ['recipient' => $recipient, 'auto_reply' => $autoReplySent];
}
