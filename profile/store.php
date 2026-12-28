<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/employee.php';

header('Content-Type: application/json');

function profile_json($status, $message, array $extra = [])
{
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message,
    ], $extra));
    exit;
}

if (!is_logged_in()) {
    profile_json(false, 'Please login again.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    profile_json(false, 'Invalid request.');
}

if (!permission_account_allowed()) {
    profile_json(false, 'Your account is inactive. Please contact admin.');
}

employee_ensure_schema();

$userId = (int) ($_SESSION['user_id'] ?? 0);
$user = db_row("SELECT id, role_id, name, username, email, password, mobile_no, address, profile_img, user_type, status FROM users WHERE id = $userId LIMIT 1");
if (!$user) {
    profile_json(false, 'User not found.');
}

$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'password') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '') {
        profile_json(false, 'Please enter current password.');
    }

    $storedPassword = (string) $user['password'];
    $currentOk = password_verify($currentPassword, $storedPassword)
        || ($storedPassword !== '' && hash_equals($storedPassword, $currentPassword));
    if (!$currentOk) {
        profile_json(false, 'Current password is incorrect.');
    }

    if ($newPassword === '') {
        profile_json(false, 'Please enter new password.');
    }

    if (strlen($newPassword) < 6) {
        profile_json(false, 'Password must be at least 6 characters.');
    }

    if (!employee_password_is_valid($newPassword)) {
        profile_json(false, employee_password_format_message());
    }

    if ($newPassword !== $confirmPassword) {
        profile_json(false, 'New password and confirm password do not match.');
    }

    if ($newPassword === $currentPassword) {
        profile_json(false, 'New password must be different from current password.');
    }

    $passwordHash = db_escape(password_hash($newPassword, PASSWORD_DEFAULT));
    db_query("UPDATE users SET password = '$passwordHash', updated_by = $userId, updated_at = CURRENT_TIMESTAMP WHERE id = $userId");

    $hadRememberCookie = !empty($_COOKIE[remember_cookie_name()]);
    remember_revoke_user_tokens($userId);
    if ($hadRememberCookie) {
        remember_issue_token($userId);
    }
    session_regenerate_id(true);

    profile_json(true, 'Password changed successfully.');
}

if ($action !== 'profile') {
    profile_json(false, 'Invalid action.');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$mobileNo = trim((string) ($_POST['mobile_no'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));

if ($name === '') {
    profile_json(false, 'Please enter your name.');
}

if (strlen($name) > 100) {
    profile_json(false, 'Name is too long.');
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    profile_json(false, 'Please enter a valid email.');
}

if (strlen($email) > 100) {
    profile_json(false, 'Email is too long.');
}

if ($username === '') {
    profile_json(false, 'Please enter username.');
}

if (!preg_match('/^[A-Za-z0-9._]{3,100}$/', $username)) {
    profile_json(false, 'Username must be 3-100 characters and use letters, numbers, dot, or underscore.');
}

if (strlen($mobileNo) > 50) {
    profile_json(false, 'Mobile number is too long.');
}

if (employee_username_taken($username, $userId)) {
    profile_json(false, 'Username already exists.');
}

if (employee_email_taken($email, $userId)) {
    profile_json(false, 'Email already exists.');
}

$uploadResult = employee_save_profile_image($_FILES['profile_img'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
if (!$uploadResult['ok']) {
    profile_json(false, $uploadResult['message']);
}

$newImage = (string) ($uploadResult['filename'] ?? '');
$profileImg = $newImage !== '' ? $newImage : (string) ($user['profile_img'] ?? '');

$nameEsc = db_escape($name);
$usernameEsc = db_escape($username);
$emailEsc = db_escape($email);
$mobileEsc = db_escape($mobileNo);
$addressEsc = db_escape($address);
$profileSql = $profileImg !== '' ? "'" . db_escape($profileImg) . "'" : 'NULL';

$updateResult = employee_save_query(
    "UPDATE users SET
        name = '$nameEsc',
        username = '$usernameEsc',
        email = '$emailEsc',
        mobile_no = '$mobileEsc',
        address = '$addressEsc',
        profile_img = $profileSql,
        updated_by = $userId,
        updated_at = CURRENT_TIMESTAMP
     WHERE id = $userId"
);

if (!$updateResult['ok']) {
    if ($newImage !== '') {
        employee_delete_image($newImage);
    }
    profile_json(false, $updateResult['duplicate'] === 'email' ? 'Email already exists.' : 'Username already exists.');
}

if ($newImage !== '' && !empty($user['profile_img']) && $user['profile_img'] !== $newImage) {
    employee_delete_image($user['profile_img']);
}

$_SESSION['name'] = $name;
$_SESSION['username'] = $username;
$_SESSION['email'] = $email;
$_SESSION['profile_img'] = $profileImg !== '' ? $profileImg : null;

profile_json(true, 'Profile updated successfully.', [
    'data' => [
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'profile_url' => $profileImg !== '' ? employee_upload_url($profileImg) : '',
    ],
]);
