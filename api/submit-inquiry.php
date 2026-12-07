<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Only POST requests are allowed.'], 405);
}

$contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
$data = str_contains($contentType, 'application/json')
    ? (json_decode((string) file_get_contents('php://input'), true) ?: [])
    : $_POST;

// Honeypot spam guard
if (!empty($data['_hp']) || !empty($data['website'])) {
    json_response(['ok' => true, 'message' => 'Thank you! Your inquiry has been received.']);
}

$name = trim((string) ($data['name'] ?? ''));
$email = strtolower(trim((string) ($data['email'] ?? '')));
$phone = trim((string) ($data['phone'] ?? ''));
$message = trim((string) ($data['message'] ?? $data['service'] ?? ''));
$clientUrl = trim((string) ($data['source_url'] ?? ''));
$rawFormType = trim((string) ($data['form_type'] ?? 'general_inquiry'));

if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
    json_response(['ok' => false, 'error' => 'Please enter your full name (at least 2 characters).'], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    json_response(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
}

$phoneDigits = preg_replace('/\D/', '', $phone) ?? '';
if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 18) {
    json_response(['ok' => false, 'error' => 'Please enter a valid phone or WhatsApp number.'], 422);
}

$formType = preg_replace('/[^a-z0-9_-]/', '', strtolower($rawFormType)) ?: 'general_inquiry';
$formType = substr($formType, 0, 80);

$sourceUrl = normalize_source_url($clientUrl, (string) ($_SERVER['HTTP_REFERER'] ?? ''));
$sourcePage = derive_source_page($sourceUrl);
$ip = get_client_ip();

try {
    $pdo = get_db();

    // Per-IP rate limiting
    $rateStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM leads WHERE ip_address = :ip AND created_at >= (NOW() - INTERVAL :win SECOND)'
    );
    $rateStmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $rateStmt->bindValue(':win', LEAD_RATE_LIMIT_WINDOW_SECONDS, PDO::PARAM_INT);
    $rateStmt->execute();
    if ((int) $rateStmt->fetchColumn() >= LEAD_RATE_LIMIT_MAX) {
        json_response(['ok' => false, 'error' => 'Too many submissions. Please wait a few minutes or contact via WhatsApp.'], 429);
    }

    $ins = $pdo->prepare(
        'INSERT INTO leads (name, email, phone, message, source_url, source_page, form_type, status, ip_address)
         VALUES (:name, :email, :phone, :message, :source_url, :source_page, :form_type, "new", :ip)'
    );
    $ins->execute([
        ':name'        => $name,
        ':email'       => $email,
        ':phone'       => mb_substr($phone, 0, 40),
        ':message'     => mb_substr($message, 0, 2000),
        ':source_url'  => mb_substr($sourceUrl, 0, 500),
        ':source_page' => mb_substr($sourcePage, 0, 180),
        ':form_type'   => $formType,
        ':ip'          => $ip,
    ]);

    json_response([
        'ok'      => true,
        'lead_id' => (int) $pdo->lastInsertId(),
        'message' => 'Thank you! Your inquiry has been saved and Sanjeev will respond within 4 hours.',
    ], 201);
} catch (Throwable $ex) {
    json_response(['ok' => false, 'error' => 'Unable to save inquiry right now. Please reach us directly on WhatsApp or phone.'], 500);
}
