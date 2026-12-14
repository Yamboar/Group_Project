<?php
/**
 * Simple mail wrapper using PHP's mail() function.
 * For production, replace with PHPMailer + SMTP for reliability.
 */
function mailHeaderValue(string $value): string {
    // Strip CR/LF and control characters to prevent header injection.
    return trim(preg_replace('/[\r\n\0]+/', ' ', $value));
}

function mailFromAddress(): string {
    $configured = trim(setting('mail_from_email', ''));
    if (filter_var($configured, FILTER_VALIDATE_EMAIL)) {
        return $configured;
    }
    $host = (string)(parse_url(baseAbsoluteUrl(), PHP_URL_HOST) ?: '');
    $host = preg_replace('/^www\./i', '', $host);
    if ($host !== '' && str_contains($host, '.')) {
        return 'noreply@' . $host;
    }
    return 'noreply@localhost.localdomain';
}

function sendEmail(string $to, string $subject, string $bodyHtml, string $replyTo = ''): bool {
    $from     = mailHeaderValue(mailFromAddress());
    $fromName = trim(preg_replace('/[<>"\r\n\0]+/', '', mailHeaderValue(setting('mail_from_name', 'Lawsubel Enterprise Website'))));

    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = 'noreply@localhost.localdomain';
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$from}>\r\n";
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers .= 'Reply-To: ' . mailHeaderValue($replyTo) . "\r\n";
    }
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    $subject = '=?UTF-8?B?' . base64_encode(mailHeaderValue($subject)) . '?=';

    return @mail($to, $subject, $bodyHtml, $headers);
}
