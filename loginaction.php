<?php
require_once __DIR__ . '/include/auth.php';
require_once __DIR__ . '/include/permission.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']) && (string) $_POST['remember'] === '1';

if ($login === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter your username or email.'
    ]);
    exit;
}

if ($password === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter your password.'
    ]);
    exit;
}

$loginEsc = db_escape($login);
$user = db_row("SELECT id, role_id, name, username, email, password, user_type, status, profile_img FROM users WHERE username = '$loginEsc' OR email = '$loginEsc' LIMIT 1");

if (!$user) {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid username or password.'
    ]);
    exit;
}

if ((int) $user['status'] !== 1) {
    echo json_encode([
        'status' => false,
        'message' => 'Your account is inactive. Please contact admin.'
    ]);
    exit;
}

$storedPassword = (string) $user['password'];
$passwordOk = password_verify($password, $storedPassword);

if (!$passwordOk && $storedPassword !== '' && hash_equals($storedPassword, $password)) {
    $passwordOk = true;
    $newHash = db_escape(password_hash($password, PASSWORD_DEFAULT));
    $userId = (int) $user['id'];
    db_query("UPDATE users SET password = '$newHash' WHERE id = $userId");
}

if (!$passwordOk) {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid username or password.'
    ]);
    exit;
}

permission_ensure_schema();
login_user_session($user);

if (!permission_account_allowed()) {
    remember_revoke_current();
    remember_revoke_user_tokens((int) $user['id']);
    $_SESSION = [];
    echo json_encode([
        'status' => false,
        'message' => 'Your role is inactive. Please contact admin.',
    ]);
    exit;
}

if ($remember) {
    remember_issue_token((int) $user['id']);
} else {
    remember_revoke_current();
    remember_revoke_user_tokens((int) $user['id']);
}

echo json_encode([
    'status' => true,
    'message' => 'Login successful.',
    'redirect' => permission_home_url()
]);
