<?php
require_once __DIR__ . '/include/auth.php';

remember_revoke_current();
if (!empty($_SESSION['user_id'])) {
    remember_revoke_user_tokens((int) $_SESSION['user_id']);
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();

header('Location: ' . $base_url . 'login.php');
exit;
