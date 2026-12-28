<?php

require_once dirname(__DIR__) . '/config/dbqry.php';
require_once __DIR__ . '/permission.php';
require_once __DIR__ . '/access.php';

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function require_login()
{
    global $base_url;

    if (!is_logged_in()) {
        header('Location: ' . $base_url . 'login.php');
        exit;
    }

    permission_ensure_schema();

    if (!permission_account_allowed()) {
        remember_revoke_current();
        if (!empty($_SESSION['user_id'])) {
            remember_revoke_user_tokens((int) $_SESSION['user_id']);
        }
        $_SESSION = [];
        header('Location: ' . $base_url . 'login.php');
        exit;
    }
}

function redirect_if_logged_in()
{
    global $base_url;

    if (is_logged_in()) {
        header('Location: ' . $base_url . 'index.php');
        exit;
    }
}

function remember_cookie_name()
{
    return 'fishpa_remember';
}

function remember_cookie_secure()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
}

function remember_set_cookie($value, $expires)
{
    setcookie(remember_cookie_name(), $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => remember_cookie_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function remember_clear_cookie()
{
    remember_set_cookie('', time() - 42000);
    unset($_COOKIE[remember_cookie_name()]);
}

function remember_ensure_table()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    db_query(
        'CREATE TABLE IF NOT EXISTS user_remember_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            selector VARCHAR(64) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY selector (selector),
            KEY user_id (user_id),
            KEY expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $ready = true;
}

function remember_revoke_user_tokens($userId)
{
    remember_ensure_table();
    $userId = (int) $userId;
    db_query('DELETE FROM user_remember_tokens WHERE user_id = ' . $userId);
}

function remember_revoke_current()
{
    remember_ensure_table();
    $cookie = $_COOKIE[remember_cookie_name()] ?? '';

    if ($cookie !== '' && strpos($cookie, ':') !== false) {
        [$selector] = explode(':', $cookie, 2);
        if ($selector !== '') {
            $selector = db_escape($selector);
            db_query("DELETE FROM user_remember_tokens WHERE selector = '$selector'");
        }
    }

    remember_clear_cookie();
}

function remember_issue_token($userId)
{
    remember_ensure_table();
    $userId = (int) $userId;
    remember_revoke_user_tokens($userId);

    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $validator);
    $expiresAt = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30));

    $selectorEsc = db_escape($selector);
    $tokenHashEsc = db_escape($tokenHash);
    $expiresAtEsc = db_escape($expiresAt);

    db_query("INSERT INTO user_remember_tokens (user_id, selector, token_hash, expires_at) VALUES ($userId, '$selectorEsc', '$tokenHashEsc', '$expiresAtEsc')");

    remember_set_cookie($selector . ':' . $validator, time() + (60 * 60 * 24 * 30));
}

function login_user_session(array $user)
{
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role_id'] = (int) $user['role_id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['profile_img'] = $user['profile_img'];
}

function remember_restore_session()
{
    global $conn;

    if (is_logged_in() || !$conn) {
        return;
    }

    $cookie = $_COOKIE[remember_cookie_name()] ?? '';
    if ($cookie === '' || strpos($cookie, ':') === false) {
        return;
    }

    [$selector, $validator] = explode(':', $cookie, 2);
    if ($selector === '' || $validator === '') {
        remember_clear_cookie();
        return;
    }

    remember_ensure_table();
    db_query('DELETE FROM user_remember_tokens WHERE expires_at < NOW()');

    $selectorEsc = db_escape($selector);
    $row = db_row(
        "SELECT t.id AS token_id, t.token_hash, t.expires_at, u.id, u.role_id, u.name, u.username, u.email, u.user_type, u.profile_img, u.status
         FROM user_remember_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.selector = '$selectorEsc'
         LIMIT 1"
    );

    if (!$row) {
        remember_clear_cookie();
        return;
    }

    $tokenId = (int) $row['token_id'];
    $tokenOk = hash_equals((string) $row['token_hash'], hash('sha256', $validator));
    $expired = strtotime((string) $row['expires_at']) < time();
    $active = (int) $row['status'] === 1;

    if (!$tokenOk || $expired || !$active) {
        db_query('DELETE FROM user_remember_tokens WHERE id = ' . $tokenId);
        remember_clear_cookie();
        return;
    }

    login_user_session($row);
    remember_issue_token((int) $row['id']);
}

permission_ensure_schema();
remember_restore_session();
