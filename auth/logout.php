<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user) {
    $pdo = Database::connect();
    log_activity($pdo, (int) $user['id'], 'logout', 'user', (int) $user['id'], 'تسجيل خروج من النظام');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
}
session_destroy();

session_start();
set_flash('success', 'تم تسجيل الخروج بنجاح.');
redirect('auth/login.php');
