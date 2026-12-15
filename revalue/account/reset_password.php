<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/password_reset.php';
startPasswordResetPage();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['account']) || isset($_GET['token']))) {
    unset($_SESSION['password_reset'], $_SESSION['password_reset_complete']);
    $accountId = filter_var($_GET['account'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $token = $_GET['token'] ?? null;
    if ($accountId !== false && is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $_SESSION['password_reset'] = ['id' => $accountId, 'digest' => hash('sha256', $token)];
    }
    header('Location: reset_password.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePostToken();
}

$reset = $_SESSION['password_reset'] ?? null;
$completed = !empty($_SESSION['password_reset_complete']);
$email = null;
$message = '';
if ($reset !== null) {
    try {
        require __DIR__ . '/../config/db.php';
        $email = customerPasswordResetEmail($conn, $reset['id'], $reset['digest']);
        if ($email !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['new_password'] ?? null;
            $confirm = $_POST['confirm_password'] ?? null;
            if (!is_string($password) || strlen($password) > 72 || str_contains($password, "\0")
                || !preg_match('/\A.{12,}\z/su', $password)) {
                $message = 'Use at least 12 characters and at most 72 bytes.';
            } elseif ($password !== $confirm) {
                $message = 'Passwords do not match.';
            } elseif (completeCustomerPasswordReset($conn, $reset['id'], $reset['digest'], $password)) {
                if (sessionUserId() === $reset['id']) {
                    $_SESSION = [];
                    session_regenerate_id(true);
                }
                unset($_SESSION['password_reset']);
                $_SESSION['password_reset_complete'] = true;
                header('Location: reset_password.php', true, 303);
                finishPasswordResetResponse();
                $mailSettings = passwordResetMailSettings();
                if ($mailSettings !== null) {
                    sendPasswordResetMail(
                        $email,
                        $mailSettings['from'],
                        'Your Revalue password was changed',
                        "Your Revalue password has been changed.\r\n\r\nIf you did not make this change, contact Revalue support.\r\n"
                    );
                }
                exit;
            } else {
                $email = null;
            }
        }
    } catch (Throwable $error) {
        http_response_code(503);
        error_log('Revalue password reset could not be verified or saved (' . $error->getCode() . ').');
        $message = 'Password reset is temporarily unavailable. Please try again later.';
    }
    if ($email === null && $message === '') {
        unset($_SESSION['password_reset']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password | RE-VALUE.PH</title>
  <link rel="stylesheet" href="../assets/css/forgotpass.css">
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body>
<main class="fp-page">
  <div class="fp-card">
    <div class="fp-body">
      <h1 class="fp-title">Reset Password</h1>
      <?php if ($message !== ''): ?>
        <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>
      <?php if ($completed): ?>
        <p class="fp-subtitle">Your password has been changed. Sign in with your new password.</p>
      <?php elseif ($email !== null): ?>
        <p class="fp-subtitle">Choose a new password with at least 12 characters.</p>
        <form class="auth-form" method="post" action="reset_password.php">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="input-group">
            <label class="input-label" for="new_password">New password</label>
            <input type="password" name="new_password" id="new_password" autocomplete="new-password" minlength="12" required>
          </div>
          <div class="input-group">
            <label class="input-label" for="confirm_password">Confirm password</label>
            <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" minlength="12" required>
          </div>
          <button class="btn-form" type="submit">Reset password</button>
        </form>
      <?php else: ?>
        <?php if ($message === ''): ?>
          <p class="fp-subtitle">This reset link is invalid or has expired.</p>
        <?php endif; ?>
        <p><a href="forgotpass.php">Request a new reset link</a></p>
      <?php endif; ?>
      <div class="fp-actions">
        <a href="../store.php">Back to login</a>
      </div>
    </div>
  </div>
</main>
</body>
</html>
