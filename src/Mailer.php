<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Minimal Mailer abstraction.
 * - If SMTP env vars are missing, write the email to storage/mails/mail.log
 * - In production, integrate proper SMTP or a provider (Mailgun/Sendgrid/etc).
 */
final class Mailer {
    public static function send(string $to, string $subject, string $body): void {
        $from = env('MAIL_FROM', 'no-reply@example.com');

        $host = env('MAIL_HOST');
        $port = env('MAIL_PORT');
        $user = env('MAIL_USER');
        $pass = env('MAIL_PASS');

        if ($host && $port && $user && $pass) {
            // For brevity, using mail() fallback. In real projects, use PHPMailer or Symfony Mailer.
            $headers = "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8";
            @mail($to, $subject, $body, $headers);
        } else {
            // Write to log as a dev fallback
            $dir = BASE_PATH . '/storage/mails';
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $log = $dir . '/mail.log';
            $line = sprintf("[%s] TO:%s | SUBJ:%s\n%s\n\n", date('c'), $to, $subject, $body);
            file_put_contents($log, $line, FILE_APPEND);
        }
    }
}
