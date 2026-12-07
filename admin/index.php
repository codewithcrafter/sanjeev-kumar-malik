<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();
if (!empty($_SESSION['admin_id'])) {
    redirect('/admin/dashboard.php');
}
redirect('/admin/login.php');
