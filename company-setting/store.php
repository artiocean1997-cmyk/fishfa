<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/company_setting.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode([
        'status' => false,
        'message' => 'Please login again.',
    ]);
    exit;
}

if (!access_is_admin() && !permission_can('role', 'view')) {
    echo json_encode([
        'status' => false,
        'message' => 'Access denied.',
    ]);
    exit;
}

company_setting_ensure_schema();

$projectName = ucwords(trim((string) ($_POST['project_name'] ?? '')));
$phoneNumber = trim((string) ($_POST['phone_number'] ?? ''));
$expireDaysRaw = trim((string) ($_POST['expire_reminder_days'] ?? ''));
$smtpHost = trim((string) ($_POST['smtp_host'] ?? ''));
$smtpPortRaw = trim((string) ($_POST['smtp_port'] ?? '587'));
$smtpPort = ($smtpPortRaw !== '' && ctype_digit($smtpPortRaw)) ? (int) $smtpPortRaw : 587;
$smtpEncryption = trim((string) ($_POST['smtp_encryption'] ?? 'tls'));
if (!in_array($smtpEncryption, ['tls', 'ssl', 'none'], true)) {
    $smtpEncryption = 'tls';
}
$smtpUsername = trim((string) ($_POST['smtp_username'] ?? ''));
$smtpPassword = (string) ($_POST['smtp_password'] ?? '');
$mailFromAddress = trim((string) ($_POST['mail_from_address'] ?? ''));
$mailFromName = trim((string) ($_POST['mail_from_name'] ?? ''));

if ($projectName === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Project name is required.',
    ]);
    exit;
}

if ($expireDaysRaw === '' || !ctype_digit($expireDaysRaw)) {
    echo json_encode([
        'status' => false,
        'message' => 'Expire reminder days must be a valid integer.',
    ]);
    exit;
}

$expireDays = (int) $expireDaysRaw;
$current = company_setting_get();
$logoFile = (string) ($current['logo'] ?? '');

if (!empty($_FILES['logo']['name'])) {
    $file = $_FILES['logo'];
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        echo json_encode([
            'status' => false,
            'message' => 'Failed to upload logo.',
        ]);
        exit;
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        echo json_encode([
            'status' => false,
            'message' => 'Logo must be an image (png, jpg, jpeg, webp, gif).',
        ]);
        exit;
    }

    $newFilename = 'logo_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $destPath = company_setting_upload_dir() . '/' . $newFilename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode([
            'status' => false,
            'message' => 'Unable to save uploaded logo.',
        ]);
        exit;
    }

    if ($logoFile !== '' && is_file(company_setting_upload_dir() . '/' . $logoFile)) {
        @unlink(company_setting_upload_dir() . '/' . $logoFile);
    }
    $logoFile = $newFilename;
}

$projectEsc = db_escape($projectName);
$phoneEsc = db_escape($phoneNumber);
$logoEsc = db_escape($logoFile);
$smtpHostEsc = db_escape($smtpHost);
$smtpUsernameEsc = db_escape($smtpUsername);
$smtpPasswordEsc = db_escape($smtpPassword);
$smtpEncryptionEsc = db_escape($smtpEncryption);
$mailFromAddressEsc = db_escape($mailFromAddress);
$mailFromNameEsc = db_escape($mailFromName);
$userId = (int) ($_SESSION['user_id'] ?? 0);

$existing = db_row('SELECT id FROM company_settings WHERE id = 1 LIMIT 1');
if ($existing) {
    db_query(
        "UPDATE company_settings SET
            project_name = '$projectEsc',
            phone_number = '$phoneEsc',
            logo = '$logoEsc',
            expire_reminder_days = $expireDays,
            smtp_host = '$smtpHostEsc',
            smtp_port = $smtpPort,
            smtp_username = '$smtpUsernameEsc',
            smtp_password = '$smtpPasswordEsc',
            smtp_encryption = '$smtpEncryptionEsc',
            mail_from_address = '$mailFromAddressEsc',
            mail_from_name = '$mailFromNameEsc',
            updated_by = $userId
         WHERE id = 1"
    );
} else {
    db_query(
        "INSERT INTO company_settings (id, project_name, phone_number, logo, expire_reminder_days, smtp_host, smtp_port, smtp_username, smtp_password, smtp_encryption, mail_from_address, mail_from_name, updated_by)
         VALUES (1, '$projectEsc', '$phoneEsc', '$logoEsc', $expireDays, '$smtpHostEsc', $smtpPort, '$smtpUsernameEsc', '$smtpPasswordEsc', '$smtpEncryptionEsc', '$mailFromAddressEsc', '$mailFromNameEsc', $userId)"
    );
}

echo json_encode([
    'status' => true,
    'message' => 'Company settings saved successfully.',
]);
