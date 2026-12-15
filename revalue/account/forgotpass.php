<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/password_reset.php';
startPasswordResetPage();

$mailSettings = passwordResetMailSettings();
$message = $_SESSION['password_reset_request_notice'] ?? '';
unset($_SESSION['password_reset_request_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mailSettings !== null) {
    requirePostToken();
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } else {
        $_SESSION['password_reset_request_notice'] =
            'If a customer account matches that email, you will receive a reset link shortly. It expires in '
            . PASSWORD_RESET_MINUTES . ' minutes.';
        header('Location: forgotpass.php', true, 303);
        finishPasswordResetResponse();
        try {
            require __DIR__ . '/../config/db.php';
            requestCustomerPasswordReset($conn, $email, $mailSettings);
        } catch (Throwable $error) {
            error_log('Revalue password reset request failed (' . $error->getCode() . ').');
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password | RE-VALUE.PH</title>
  <link rel="stylesheet" href="../assets/css/forgotpass.css">
  <link rel="stylesheet" href="../assets/css/links.css">
</head>
<body>
<main class="fp-page">
  <div class="fp-card">
    <div class="fp-body">
      <h1 class="fp-title">Forgot Password</h1>
      <?php if ($mailSettings === null): ?>
        <p class="fp-subtitle">Password reset is unavailable in this demo.</p>
      <?php else: ?>
        <p class="fp-subtitle">Enter the email address on your customer account.</p>
        <?php if ($message !== ''): ?>
          <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form class="auth-form" method="post" action="forgotpass.php">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="input-group">
            <label class="input-label" for="email">Email</label>
            <input type="email" name="email" id="email" autocomplete="email" maxlength="254" required>
          </div>
          <button class="btn-form" type="submit">Send reset link</button>
        </form>
      <?php endif; ?>
      <div class="fp-actions">
        <a href="../store.php">Back to login</a>
      </div>
    </div>
  </div>
</main>
</body>
</html>
