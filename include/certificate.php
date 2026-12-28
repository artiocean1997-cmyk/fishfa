<?php

require_once __DIR__ . '/department.php';

function certificate_ensure_schema()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    department_ensure_table();

    db_query(
        "CREATE TABLE IF NOT EXISTS certificates (
            id INT(11) NOT NULL AUTO_INCREMENT,
            department_id INT(11) DEFAULT 0,
            name VARCHAR(150) DEFAULT NULL,
            certificate_date DATE DEFAULT NULL,
            expiry_date DATE DEFAULT NULL,
            document VARCHAR(255) DEFAULT NULL,
            document_name VARCHAR(255) DEFAULT NULL,
            document_type VARCHAR(20) DEFAULT NULL,
            status TINYINT(4) DEFAULT 0,
            create_by INT(11) DEFAULT 0,
            update_by INT(11) DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY department_id (department_id),
            KEY expiry_date (expiry_date),
            KEY status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    db_query(
        "CREATE TABLE IF NOT EXISTS certificate_renew_history (
            id INT(11) NOT NULL AUTO_INCREMENT,
            department_id INT(11) DEFAULT 0,
            certificate_id INT(11) NOT NULL DEFAULT 0,
            name VARCHAR(150) DEFAULT NULL,
            document VARCHAR(255) DEFAULT NULL,
            expiry_date DATE DEFAULT NULL,
            number_of_employees INT(11) UNSIGNED NOT NULL DEFAULT 0,
            created_by INT(11) DEFAULT 0,
            updated_by INT(11) DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY department_id (department_id),
            KEY certificate_id (certificate_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $statusColumn = db_row("SHOW COLUMNS FROM certificates LIKE 'status'");
    $statusDefault = (string) ($statusColumn['Default'] ?? '');
    if ($statusDefault === '1') {
        db_query('UPDATE certificates SET status = 2 WHERE status = 0');
        db_query('ALTER TABLE certificates MODIFY status TINYINT(4) DEFAULT 0');
    } elseif ($statusDefault !== '0') {
        db_query('ALTER TABLE certificates MODIFY status TINYINT(4) DEFAULT 0');
    }

    if (!db_row("SHOW COLUMNS FROM certificates LIKE 'applied_at'")) {
        db_query('ALTER TABLE certificates ADD applied_at DATETIME NULL DEFAULT NULL AFTER status');
    }

    if (!db_row("SHOW COLUMNS FROM certificates LIKE 'apply_token'")) {
        db_query('ALTER TABLE certificates ADD apply_token VARCHAR(64) NULL DEFAULT NULL AFTER applied_at');
    }

    if (!db_row("SHOW COLUMNS FROM certificates LIKE 'number_of_employees'")) {
        db_query('ALTER TABLE certificates ADD number_of_employees INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER expiry_date');
    }

    if (!db_row("SHOW COLUMNS FROM certificate_renew_history LIKE 'number_of_employees'")) {
        db_query('ALTER TABLE certificate_renew_history ADD number_of_employees INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER expiry_date');
    }

    $uploadDir = certificate_upload_dir();
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ready = true;
}

function certificate_current_user_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function certificate_status_pending()
{
    return 0;
}

function certificate_status_active()
{
    return 1;
}

function certificate_status_applying()
{
    return 2;
}

function certificate_status_reject()
{
    return 3;
}

function certificate_status_inactive()
{
    return 3;
}

function certificate_normalize_status($status)
{
    $code = (int) $status;
    $list = certificate_status_list();

    return array_key_exists($code, $list) ? $code : 0;
}

function certificate_status_label($status)
{
    return certificate_status_text(certificate_normalize_status($status));
}

function certificate_status_badge($status)
{
    $status = certificate_normalize_status($status);
    $label = htmlspecialchars(certificate_status_label($status), ENT_QUOTES, 'UTF-8');

    if ($status === certificate_status_active()) {
        $variant = 'success';
        $icon = 'circle-check';
    } elseif ($status === certificate_status_applying()) {
        $variant = 'info';
        $icon = 'refresh-cw';
    } elseif ($status === certificate_status_reject()) {
        $variant = 'danger';
        $icon = 'circle-x';
    } else {
        $variant = 'warning';
        $icon = 'clock';
    }

    return '<span class="status-badge status-badge-' . $variant . '">'
        . '<i data-lucide="' . $icon . '"></i>' . $label . '</span>';
}

function certificate_upload_dir()
{
    return BASE_PATH . '/upload/certificate';
}

function certificate_upload_url($filename)
{
    global $base_url;

    $filename = basename((string) $filename);
    if ($filename === '') {
        return '';
    }

    return $base_url . 'upload/certificate/' . rawurlencode($filename);
}

function certificate_active_departments()
{
    require_once __DIR__ . '/access.php';

    return access_scoped_departments();
}

function certificate_find($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }

    return db_row(
        "SELECT id, department_id, name, certificate_date, expiry_date, number_of_employees, document, document_name, document_type, status, create_by
         FROM certificates
         WHERE id = $id
         LIMIT 1"
    );
}

function certificate_parse_date($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $value);
    if (!$dt || $dt->format('Y-m-d') !== $value) {
        return false;
    }

    return $value;
}

function certificate_format_date($value)
{
    $value = trim((string) $value);
    if ($value === '' || $value === '0000-00-00') {
        return '-';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $value);
    if (!$dt) {
        return '-';
    }

    return $dt->format('d-m-Y');
}

function certificate_safe_original_name($name)
{
    $name = basename(str_replace('\\', '/', (string) $name));
    $name = preg_replace('/[^\w.\- ()\[\]]+/u', '', $name);
    $name = trim((string) $name);

    if ($name === '') {
        return '';
    }

    return substr($name, 0, 180);
}

function certificate_delete_document($filename)
{
    $filename = basename((string) $filename);
    if ($filename === '') {
        return;
    }

    $path = certificate_upload_dir() . '/' . $filename;
    if (is_file($path)) {
        unlink($path);
    }
}

function certificate_detect_mime($tmpPath)
{
    $mime = '';

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string) finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
        }
    }

    if ($mime === '') {
        $info = @getimagesize($tmpPath);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    }

    return strtolower($mime);
}

function certificate_image_from_upload($tmpPath, $mime)
{
    switch ($mime) {
        case 'image/jpeg':
            return @imagecreatefromjpeg($tmpPath);
        case 'image/png':
            return @imagecreatefrompng($tmpPath);
        case 'image/gif':
            return @imagecreatefromgif($tmpPath);
        case 'image/webp':
            return @imagecreatefromwebp($tmpPath);
        default:
            return false;
    }
}

function certificate_is_pdf($tmpPath, $mime, $originalName)
{
    $ext = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));
    $header = (string) @file_get_contents($tmpPath, false, null, 0, 5);
    $pdfMimes = ['application/pdf', 'application/x-pdf', 'application/acrobat', 'applications/vnd.pdf'];

    return $header === '%PDF-'
        && ($ext === 'pdf' || in_array($mime, $pdfMimes, true) || $mime === 'application/octet-stream');
}

function certificate_ensure_upload_dir()
{
    $uploadDir = certificate_upload_dir();
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return false;
    }

    return true;
}

function certificate_save_document(array $file)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [
            'ok' => true,
            'filename' => '',
            'original_name' => '',
            'type' => '',
        ];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $message = (($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE)
            ? 'Document must be 5 MB or smaller.'
            : 'Unable to upload document.';

        return [
            'ok' => false,
            'message' => $message,
        ];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [
            'ok' => false,
            'message' => 'Document must be 5 MB or smaller.',
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [
            'ok' => false,
            'message' => 'Invalid document upload.',
        ];
    }

    $originalName = certificate_safe_original_name($file['name'] ?? '');
    $mime = certificate_detect_mime($tmpPath);
    $imageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    if (!certificate_ensure_upload_dir()) {
        return [
            'ok' => false,
            'message' => 'Unable to create certificate upload folder.',
        ];
    }

    if (certificate_is_pdf($tmpPath, $mime, $file['name'] ?? '')) {
        $filename = 'cert_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destPath = certificate_upload_dir() . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return [
                'ok' => false,
                'message' => 'Unable to store PDF document.',
            ];
        }

        return [
            'ok' => true,
            'filename' => $filename,
            'original_name' => $originalName !== '' ? $originalName : $filename,
            'type' => 'pdf',
        ];
    }

    if (!in_array($mime, $imageMimes, true)) {
        return [
            'ok' => false,
            'message' => 'Please upload a PDF, JPG, PNG, GIF, or WEBP file.',
        ];
    }

    if (!function_exists('imagewebp')) {
        return [
            'ok' => false,
            'message' => 'WEBP conversion is not available on this server.',
        ];
    }

    $source = certificate_image_from_upload($tmpPath, $mime);
    if (!$source) {
        return [
            'ok' => false,
            'message' => 'Unable to read the uploaded image.',
        ];
    }

    if (function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($source);
    }
    imagealphablending($source, true);
    imagesavealpha($source, true);

    $filename = 'cert_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.webp';
    $destPath = certificate_upload_dir() . '/' . $filename;
    $saved = imagewebp($source, $destPath, 82);
    imagedestroy($source);

    if (!$saved || !is_file($destPath)) {
        return [
            'ok' => false,
            'message' => 'Unable to convert image to WEBP.',
        ];
    }

    return [
        'ok' => true,
        'filename' => $filename,
        'original_name' => $originalName !== '' ? $originalName : $filename,
        'type' => 'image',
    ];
}
