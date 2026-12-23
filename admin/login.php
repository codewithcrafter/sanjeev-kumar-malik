<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

if (!empty($_SESSION['admin_id'])) {
    redirect('/admin/dashboard.php');
}

$error = '';
$emailInput = '';
$needsSetup = false;
$dbError = false;

try {
    $pdo = get_db();
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount === 0) {
        $needsSetup = true;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$needsSetup) {
        $emailInput = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $ip = get_client_ip();

        if (!verify_csrf()) {
            $error = 'Invalid security token. Please refresh and try again.';
        } elseif ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } elseif (is_login_rate_limited($pdo, $ip, $emailInput)) {
            $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, status FROM admins WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $emailInput]);
            $admin = $stmt->fetch();

            if ($admin && $admin['status'] === 'active' && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

                clear_login_attempts($pdo, $ip, $emailInput);
                $pdo->prepare('UPDATE admins SET last_login = NOW() WHERE id = :id')->execute([':id' => (int) $admin['id']]);
                redirect('/admin/dashboard.php');
            } else {
                record_login_attempt($pdo, $ip, $emailInput);
                $error = 'Invalid credentials or inactive account.';
            }
        }
    }
} catch (Throwable $ex) {
    $dbError = true;
    $error = 'Database connection unavailable. Please import database/install.sql and configure config/database.php.';
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Login | <?= e(SITE_NAME) ?></title>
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
          <h1 class="auth-title">Admin Sign In</h1>
          <p class="auth-sub"><?= e(SITE_NAME) ?> — Blog &amp; Leads Console</p>
        </div>
      </div>

      <?php if ($flash): ?>
        <div class="admin-alert admin-alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($needsSetup && !$dbError): ?>
        <div class="admin-alert admin-alert-success">
          No administrator account exists yet. Complete initial setup to create your first admin account.
        </div>
        <a href="/admin/setup.php" class="admin-btn-primary" style="width:100%;">Create First Admin Account →</a>
      <?php else: ?>
        <form method="post" action="/admin/login.php" novalidate>
          <?= csrf_field() ?>
          <div class="admin-form-group">
            <label for="loginEmail">Admin Email</label>
            <input type="email" id="loginEmail" name="email" class="admin-input" value="<?= e($emailInput) ?>" required autocomplete="email">
          </div>
          <div class="admin-form-group">
            <label for="loginPassword">Password</label>
            <input type="password" id="loginPassword" name="password" class="admin-input" required autocomplete="current-password">
          </div>
          <button type="submit" class="admin-btn-primary" style="width:100%; margin-top:0.5rem;">Sign In to Console →</button>
        </form>
      <?php endif; ?>

      <div style="margin-top:1.25rem; text-align:center; font-size:0.82rem;">
        <a href="/">← Back to Public Website</a>
      </div>
    </div>
  </div>
</body>
</html>
