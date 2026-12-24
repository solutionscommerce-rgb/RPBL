<?php /** CMS logout */
require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
Auth::logout();
header('Location: /admin/login.php');
exit;
