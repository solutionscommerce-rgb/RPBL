<?php
/**
 * /api/support — Public support request form
 * POST: { name, email, subject, message }
 * Public endpoint — rate-limited via session cookie.
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

session_start();
$now = time();
$last = $_SESSION['support_last'] ?? 0;
if ($now - $last < 30) {
    json(['error' => 'rate_limited', 'message' => 'Please wait a moment before sending another message.'], 429);
}

try {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $errors = [];
    if ($name === '' || mb_strlen($name) > 190) $errors['name'] = 'Name is required (max 190 chars).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'A valid email is required.';
    if ($subject === '') $errors['subject'] = 'Subject is required.';
    if ($message === '' || mb_strlen($message) < 10) $errors['message'] = 'Message must be at least 10 characters.';
    if (mb_strlen($message) > 5000) $errors['message'] = 'Message is too long (max 5000 chars).';
    if ($errors) json(['error' => 'validation', 'fields' => $errors], 422);

    DB::pdo()->prepare(
        "INSERT INTO support_requests (name, email, subject, message) VALUES (?, ?, ?, ?)"
    )->execute([$name, $email, $subject, $message]);

    $_SESSION['support_last'] = $now;

    json(['ok' => true]);

} catch (\Throwable $e) {
    if (getenv('RPBL_DEBUG')) json(['error' => 'server_error', 'message' => $e->getMessage()], 500);
    else json(['error' => 'server_error'], 500);
}
