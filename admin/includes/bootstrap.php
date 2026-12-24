<?php
/**
 * RP Beyond Limits — Bootstrap
 *
 * Autoload RPBL classes, load config, init error handling.
 * Every CMS page starts with: require __DIR__ . '/includes/bootstrap.php';
 */

namespace RPBL {

// Autoload: PSR-4-ish, simple
spl_autoload_register(function ($class) {
    $prefix = 'RPBL\\';
    if (strpos($class, $prefix) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $relative = str_replace('\\', '/', $relative);
    $file = __DIR__ . '/' . $relative . '.php';
    if (is_file($file)) require $file;
});

// Load config — fall back to example if config.php not present
$configFile = __DIR__ . '/../../config/config.php';
if (!is_file($configFile)) {
    // Try example file (for dev / first install)
    $configFile = __DIR__ . '/../../config/config.example.php';
}
require $configFile;

// Error handling — never expose errors to user in prod
if (filter_var(getenv('RPBL_DEBUG') ?: '0', FILTER_VALIDATE_BOOLEAN)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Helpers
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function json(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function view(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    include __DIR__ . '/../views/' . $name . '.php';
}

} // end namespace RPBL

namespace {
    // Global aliases for helpers so files without 'use function' don't crash
    function e(string $s): string { return \RPBL\e($s); }
    function redirect(string $url): void { \RPBL\redirect($url); }
    function json(array $data, int $code = 200): void { \RPBL\json($data, $code); }
    function view(string $name, array $vars = []): void { \RPBL\view($name, $vars); }
}
