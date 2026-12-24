<?php
/**
 * CMS login page (no auth required)
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\Config;

$errors = [];
$prefill = '';

if (($_GET['do'] ?? '') === 'register') {
    // Show registration disabled notice (registration through CMS owner only)
    $msg = 'Account creation is managed by the site owner. Please contact the owner at the email configured in CMS Settings to request a CMS account.';
    include __DIR__ . '/views/login_register.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $prefill = $email;
    $result = Auth::attempt($email, $password);
    if ($result['ok']) {
        // Redirect to intended page or dashboard
        $next = $_GET['next'] ?? '/admin/index.php';
        if (strpos($next, '/admin/') !== 0) $next = '/admin/index.php';
        header('Location: ' . $next);
        exit;
    } else {
        if ($result['reason'] === 'locked') {
            $errors[] = 'Too many failed attempts. Please try again after ' . date('H:i', strtotime($result['until'])) . '.';
        } elseif ($result['reason'] === 'no_user') {
            $errors[] = 'No account found for that email. Please contact the site owner if you need access.';
        } elseif ($result['reason'] === 'bad_password') {
            $attempts = $result['attempts_remaining'] ?? 0;
            $errors[] = 'Incorrect password. ' . $attempts . ' attempt' . ($attempts === 1 ? '' : 's') . ' remaining before lock.';
        } else {
            $errors[] = 'Please enter your email and password.';
        }
    }
}
include __DIR__ . '/views/login.php';
