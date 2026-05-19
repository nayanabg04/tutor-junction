<?php
/**
 * register.php — Form handler (MySQL + Google Sheets + Email)
 */

require_once __DIR__ . '/db.php';

define('REDIRECT_URL',     'index.html');
define('NOTIFY_EMAIL',     'connect@tutorjunction.org');
define('SITE_NAME',        'Tutor Junction');
define('GOOGLE_SHEET_URL', '');  // ← paste Apps Script URL here

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . REDIRECT_URL);
    exit;
}

header('Content-Type: application/json');

// ─── Sanitise ─────────────────────────────────────────────────────────────────
function clean(string $v): string {
    return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8');
}

$fields = [
    'full_name'  => clean($_POST['full_name']  ?? ''),
    'email'      => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
    'phone'      => clean($_POST['phone']      ?? ''),
    'year_group' => clean($_POST['year_group'] ?? ''),
    'subjects'   => clean($_POST['subjects']   ?? ''),
    'message'    => clean($_POST['message']    ?? ''),
];

// ─── Validate ─────────────────────────────────────────────────────────────────
$required = ['full_name', 'email', 'phone', 'year_group', 'subjects'];
foreach ($required as $key) {
    if (empty($fields[$key])) {
        jsonOut(false, 'Please fill in all required fields.');
    }
}
if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
    jsonOut(false, 'Please enter a valid email address.');
}

// ─── Save to MySQL ─────────────────────────────────────────────────────────────
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO registrations (full_name, email, phone, year_group, subjects, message)
        VALUES (:full_name, :email, :phone, :year_group, :subjects, :message)
    ");
    $stmt->execute($fields);
    $id = $pdo->lastInsertId();
} catch (Exception $e) {
    error_log('Registration DB error: ' . $e->getMessage());
    jsonOut(false, 'Could not save registration. Please try again.');
}

// ─── Side effects (silent failures) ───────────────────────────────────────────
sendToGoogleSheets($fields);
notifyAdmin($fields, (int) $id);
jsonOut(true, 'Registration successful!');

// ─── Helpers ──────────────────────────────────────────────────────────────────
function jsonOut(bool $ok, string $msg): void {
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
}

function sendToGoogleSheets(array $f): void {
    if (empty(GOOGLE_SHEET_URL)) return;
    $payload = json_encode([
        'timestamp'  => date('Y-m-d H:i:s'),
        'full_name'  => $f['full_name'],
        'email'      => $f['email'],
        'phone'      => $f['phone'],
        'year_group' => $f['year_group'],
        'subjects'   => $f['subjects'],
        'message'    => $f['message'],
    ]);
    $ch = curl_init(GOOGLE_SHEET_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 8,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function notifyAdmin(array $f, int $id): void {
    if (empty(NOTIFY_EMAIL)) return;
    $subject = '[' . SITE_NAME . '] New Registration #' . $id . ' — ' . $f['full_name'];
    $body    = "New registration received!\n\n"
             . "ID:         #{$id}\n"
             . "Name:       {$f['full_name']}\n"
             . "Email:      {$f['email']}\n"
             . "Phone:      {$f['phone']}\n"
             . "Grade:      {$f['year_group']}\n"
             . "Subject:    {$f['subjects']}\n"
             . "Message:    {$f['message']}\n\n"
             . "Submitted:  " . date('Y-m-d H:i:s') . "\n\n"
             . "View all registrations: https://" . ($_SERVER['HTTP_HOST'] ?? '') . "/admin.php";
    $headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'tutorjunction.org') . "\r\n"
             . "Reply-To: {$f['email']}\r\n";
    @mail(NOTIFY_EMAIL, $subject, $body, $headers);
}
