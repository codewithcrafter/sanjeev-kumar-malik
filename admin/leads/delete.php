<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

$returnUrl = '/admin/leads/index.php';
$rawReturn = trim((string) ($_POST['return_to'] ?? ''));
if ($rawReturn !== '' && str_starts_with($rawReturn, '/admin/leads/index.php')) {
    $returnUrl = $rawReturn;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method.');
    redirect($returnUrl);
}

if (!verify_csrf()) {
    set_flash('error', 'Invalid security token. Please refresh and try again.');
    redirect($returnUrl);
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid lead ID.');
    redirect($returnUrl);
}

try {
    $pdo->beginTransaction();

    $check = $pdo->prepare('SELECT id FROM leads WHERE id = :id LIMIT 1');
    $check->execute([':id' => $id]);
    if (!$check->fetch()) {
        $pdo->rollBack();
        set_flash('error', 'Lead not found.');
        redirect($returnUrl);
    }

    // Verify no foreign key references exist before deleting
    $fkCheck = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'leads'"
    );
    $fkCheck->execute();
    if ((int) $fkCheck->fetchColumn() > 0) {
        $pdo->rollBack();
        set_flash('error', 'Cannot delete lead due to related database records.');
        redirect($returnUrl);
    }

    $del = $pdo->prepare('DELETE FROM leads WHERE id = :id LIMIT 1');
    $del->execute([':id' => $id]);
    $deleted = $del->rowCount();

    $pdo->commit();

    if ($deleted > 0) {
        set_flash('success', 'Lead deleted successfully.');
    } else {
        set_flash('error', 'Lead could not be deleted.');
    }
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Failed to delete lead.');
}

redirect($returnUrl);
