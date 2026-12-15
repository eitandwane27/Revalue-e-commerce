<?php

const PASSWORD_RESET_MINUTES = 30;
const PASSWORD_RESET_COOLDOWN_MINUTES = 5;

// Match the current email and password so old links cannot reset changed credentials.
const PASSWORD_RESET_DIGEST = 'UNHEX(SHA2(CONCAT(?, 0x00, E_mail, 0x00, Pass), 256))';

function passwordResetMailSettings(): ?array
{
    $url = rtrim((string) getenv('REVALUE_APP_URL'), '/');
    $from = (string) getenv('REVALUE_MAIL_FROM');
    if (!filter_var($url, FILTER_VALIDATE_URL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $parts = parse_url($url);
    $isLocal = in_array($parts['host'], ['localhost', '127.0.0.1', '[::1]'], true);
    if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        || ($parts['scheme'] !== 'https' && !($isLocal && $parts['scheme'] === 'http'))) {
        return null;
    }
    return ['url' => $url, 'from' => $from];
}

function sendPasswordResetMail(string $to, string $from, string $subject, string $message): bool
{
    if (filter_var($to, FILTER_VALIDATE_EMAIL) && function_exists('mail')
        && @mail($to, $subject, $message, ['From' => $from])) {
        return true;
    }
    error_log('Revalue password reset mail could not be submitted.');
    return false;
}

function requestCustomerPasswordReset(mysqli $conn, string $email, array $mailSettings): void
{
    $find = $conn->prepare("SELECT id, E_mail FROM users WHERE E_mail = ? AND role = 'customer'");
    $find->bind_param('s', $email);
    $find->execute();
    $account = $find->get_result()->fetch_assoc();
    $find->close();
    if (!$account || !filter_var($account['E_mail'], FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $cooldown = PASSWORD_RESET_COOLDOWN_MINUTES;
    $match = "WHERE id = ? AND BINARY E_mail = ? AND role = 'customer'";
    $issue = $conn->prepare(
        'UPDATE users SET password_reset_hash = ' . PASSWORD_RESET_DIGEST . ", password_reset_requested_at = UTC_TIMESTAMP()
         $match AND (password_reset_requested_at IS NULL
                    OR password_reset_requested_at <= UTC_TIMESTAMP() - INTERVAL $cooldown MINUTE)"
    );
    $issue->bind_param('sis', $digest, $account['id'], $account['E_mail']);
    $issue->execute();
    $issued = $issue->affected_rows === 1;
    $issue->close();
    if (!$issued) {
        return;
    }

    $link = $mailSettings['url'] . '/account/reset_password.php?account=' . $account['id'] . '&token=' . $token;
    $message = "Use this link to reset your Revalue password:\r\n\r\n$link\r\n\r\n"
        . 'The link expires in ' . PASSWORD_RESET_MINUTES . " minutes and can be used once.\r\n"
        . "If you did not request a reset, you can ignore this email.\r\n";
    if (sendPasswordResetMail($account['E_mail'], $mailSettings['from'], 'Reset your Revalue password', $message)) {
        return;
    }

    $clear = $conn->prepare("UPDATE users SET password_reset_hash = NULL $match AND password_reset_hash = " . PASSWORD_RESET_DIGEST);
    $clear->bind_param('iss', $account['id'], $account['E_mail'], $digest);
    $clear->execute();
    $clear->close();
}

function passwordResetAccountCondition(): string
{
    $lifetime = PASSWORD_RESET_MINUTES;
    return "WHERE id = ? AND role = 'customer'
            AND password_reset_requested_at > UTC_TIMESTAMP() - INTERVAL $lifetime MINUTE
            AND password_reset_hash = " . PASSWORD_RESET_DIGEST;
}

function customerPasswordResetEmail(mysqli $conn, int $accountId, string $digest): ?string
{
    $stmt = $conn->prepare('SELECT E_mail FROM users ' . passwordResetAccountCondition());
    $stmt->bind_param('is', $accountId, $digest);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $account['E_mail'] ?? null;
}

function completeCustomerPasswordReset(mysqli $conn, int $accountId, string $digest, string $password): bool
{
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    // Check expiry and consume the link in the same write that replaces the password.
    $stmt = $conn->prepare(
        'UPDATE users SET Pass = ?, password_reset_hash = NULL, password_reset_version = password_reset_version + 1 '
        . passwordResetAccountCondition()
    );
    $stmt->bind_param('sis', $passwordHash, $accountId, $digest);
    $stmt->execute();
    $changed = $stmt->affected_rows === 1;
    $stmt->close();
    return $changed;
}

function startPasswordResetPage(): void
{
    session_start();
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }
}

function finishPasswordResetResponse(): void
{
    session_write_close();
    // With PHP-FPM, return the same redirect before looking up an account or sending mail.
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
}
