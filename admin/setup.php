<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

$error = '';
$name = '';
$email = '';

try {
    $pdo = get_db();
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount > 0) {
        http_response_code(403);
        set_flash('error', 'Initial setup is already completed. Please sign in.');
        redirect('/admin/login.php');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if (!verify_csrf()) {
            $error = 'Invalid security token. Please refresh and try again.';
        } elseif (mb_strlen($name) < 2) {
            $error = 'Please enter your full name (at least 2 characters).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 10) {
            $error = 'Password must be at least 10 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash, status) VALUES (:name, :email, :hash, "active")');
            $stmt->execute([
                ':name'  => $name,
                ':email' => $email,
                ':hash'  => $hash,
            ]);
            set_flash('success', 'Admin account created successfully. Please sign in.');
            redirect('/admin/login.php');
        }
    }
} catch (Throwable $ex) {
    $error = 'Database error during setup. Ensure database/install.sql has been imported and config/database.php is configured.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>First Admin Setup | <?= e(SITE_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%25' stop-color='%23BE185D'/><stop offset='65%25' stop-color='%239333EA'/><stop offset='100%25' stop-color='%23A21CAF'/></linearGradient></defs><rect width='100' height='100' rx='22' fill='url(%23g)'/><text x='50' y='66' font-size='48' font-family='sans-serif' font-weight='bold' fill='white' text-anchor='middle'>S</text></svg>">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap">
  <link rel="stylesheet" href="/admin/css/admin.css">
</head>
<body class="admin-body">
  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="auth-header">
        <div class="auth-logo">S</div>
        <div>
          <h1 class="auth-title">Initial Admin Setup</h1>
          <p class="auth-sub">One-time administrator registration</p>
        </div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="/admin/setup.php" novalidate>
        <?= csrf_field() ?>
        <div class="admin-form-group">
          <label for="setupName">Full Name</label>
          <input type="text" id="setupName" name="name" class="admin-input" value="<?= e($name) ?>" required placeholder="Sanjeev Kumar Malik">
        </div>
        <div class="admin-form-group">
          <label for="setupEmail">Admin Email</label>
          <input type="email" id="setupEmail" name="email" class="admin-input" value="<?= e($email) ?>" required placeholder="admin@sanjeevkumarmalik.in">
        </div>
        <div class="admin-form-group">
          <label for="setupPassword">Password (min 10 characters)</label>
          <input type="password" id="setupPassword" name="password" class="admin-input" required minlength="10">
        </div>
        <div class="admin-form-group">
          <label for="setupPasswordConfirm">Confirm Password</label>
          <input type="password" id="setupPasswordConfirm" name="password_confirm" class="admin-input" required minlength="10">
        </div>
        <button type="submit" class="admin-btn-primary" style="width:100%;">Create Admin Account →</button>
      </form>
    </div>
  </div>
</body>
</html>
