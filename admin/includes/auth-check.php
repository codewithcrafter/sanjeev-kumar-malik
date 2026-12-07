<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

start_secure_session();

if (empty($_SESSION['admin_id'])) {
    redirect('/admin/login.php');
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, status, last_login FROM admins WHERE id = :id AND status = "active" LIMIT 1');
    $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
    $currentAdmin = $stmt->fetch();
} catch (Throwable $ex) {
    $currentAdmin = false;
}

if (!$currentAdmin) {
    $_SESSION = [];
    session_destroy();
    redirect('/admin/login.php');
}
