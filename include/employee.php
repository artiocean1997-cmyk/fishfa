<?php

require_once __DIR__ . '/department.php';

function employee_ensure_schema()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    department_ensure_table();

    $updatedBy = db_row("SHOW COLUMNS FROM users LIKE 'updated_by'");
    if (!$updatedBy) {
        db_query("ALTER TABLE users ADD COLUMN `updated_by` INT(11) DEFAULT 0 AFTER `created_by`");
    }

    $parentId = db_row("SHOW COLUMNS FROM users LIKE 'parent_id'");
    if (!$parentId) {
        db_query("ALTER TABLE users ADD COLUMN `parent_id` INT(11) DEFAULT 0 AFTER `department_id`");
    }

    employee_ensure_unique_index('uniq_users_username', 'username');
    employee_ensure_unique_index('uniq_users_email', 'email');

    $uploadDir = employee_upload_dir();
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ready = true;
}

function employee_current_user_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function employee_password_format_message()
{
    return 'Password must contain at least 1 uppercase, 1 lowercase, and 1 number.';
}

function employee_password_is_valid($password)
{
    $password = (string) $password;

    return preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

function employee_ensure_unique_index($indexName, $column)
{
    $indexName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $indexName);
    $column = preg_replace('/[^A-Za-z0-9_]/', '', (string) $column);

    if ($indexName === '' || $column === '') {
        return;
    }

    $existing = db_row(
        "SELECT INDEX_NAME
         FROM information_schema.statistics
         WHERE table_schema = DATABASE()
           AND table_name = 'users'
           AND index_name = '" . db_escape($indexName) . "'
         LIMIT 1"
    );
    if ($existing) {
        return;
    }

    $duplicate = db_row(
        "SELECT LOWER(`$column`) AS value
         FROM users
         WHERE `$column` IS NOT NULL AND TRIM(`$column`) != ''
         GROUP BY LOWER(`$column`)
         HAVING COUNT(*) > 1
         LIMIT 1"
    );
    if ($duplicate) {
        return;
    }

    global $conn;

    try {
        mysqli_query($conn, "ALTER TABLE users ADD UNIQUE KEY `$indexName` (`$column`)");
    } catch (mysqli_sql_exception $e) {
        $errorCode = (int) $e->getCode();
        if ($errorCode !== 1061 && $errorCode !== 1062) {
            die('Database Query Error: ' . $e->getMessage());
        }
    }
}

function employee_save_query($sql)
{
    global $conn;

    try {
        mysqli_query($conn, $sql);
        return [
            'ok' => true,
            'duplicate' => '',
        ];
    } catch (mysqli_sql_exception $e) {
        if ((int) $e->getCode() !== 1062) {
            die('Database Query Error: ' . $e->getMessage());
        }

        $message = $e->getMessage();
        $duplicate = (stripos($message, 'uniq_users_email') !== false || stripos($message, 'email') !== false)
            ? 'email'
            : 'username';

        return [
            'ok' => false,
            'duplicate' => $duplicate,
        ];
    }
}

function employee_username_taken($username, $excludeId = 0)
{
    $usernameEsc = db_escape(strtolower(trim((string) $username)));
    $sql = "SELECT id FROM users WHERE LOWER(username) = '$usernameEsc'";
    if ((int) $excludeId > 0) {
        $sql .= ' AND id != ' . (int) $excludeId;
    }
    $sql .= ' LIMIT 1';

    return (bool) db_row($sql);
}

function employee_email_taken($email, $excludeId = 0)
{
    $emailEsc = db_escape(strtolower(trim((string) $email)));
    $sql = "SELECT id FROM users WHERE LOWER(email) = '$emailEsc'";
    if ((int) $excludeId > 0) {
        $sql .= ' AND id != ' . (int) $excludeId;
    }
    $sql .= ' LIMIT 1';

    return (bool) db_row($sql);
}

function employee_upload_dir()
{
    return BASE_PATH . '/upload/employee';
}

function employee_upload_url($filename)
{
    global $base_url;

    $filename = basename((string) $filename);
    if ($filename === '') {
        return '';
    }

    return $base_url . 'upload/employee/' . rawurlencode($filename);
}

function employee_active_departments()
{
    require_once __DIR__ . '/access.php';

    return access_scoped_departments();
}

function employee_admin_user()
{
    $admin = db_row("SELECT id, name FROM users WHERE user_type = 'admin' AND status = 1 ORDER BY id ASC LIMIT 1");
    if ($admin) {
        return $admin;
    }

    return [
        'id' => 0,
        'name' => 'Admin',
    ];
}

function employee_admin_name()
{
    $admin = employee_admin_user();
    $name = trim((string) ($admin['name'] ?? ''));

    return $name !== '' ? $name : 'Admin';
}

function employee_department_head($departmentId, $excludeId = 0)
{
    $departmentId = (int) $departmentId;
    $excludeId = (int) $excludeId;
    if ($departmentId <= 0) {
        return null;
    }

    $sql = "SELECT id, name
            FROM users
            WHERE user_type = 'employee'
              AND department_id = $departmentId
              AND parent_id = 0
              AND status = 1";
    if ($excludeId > 0) {
        $sql .= ' AND id != ' . $excludeId;
    }
    $sql .= ' ORDER BY id ASC LIMIT 1';

    return db_row($sql);
}

function employee_default_reporting($departmentId, $excludeId = 0)
{
    $head = employee_department_head($departmentId, $excludeId);
    if ($head) {
        return [
            'id' => (int) $head['id'],
            'name' => (string) $head['name'],
        ];
    }

    return [
        'id' => 0,
        'name' => employee_admin_name(),
    ];
}

function employee_named_role(array $names)
{
    foreach ($names as $name) {
        $name = strtolower(trim((string) $name));
        if ($name === '') {
            continue;
        }

        $nameEsc = db_escape($name);
        $role = db_row("SELECT id, name FROM roles WHERE LOWER(name) = '$nameEsc' AND status = 1 LIMIT 1");
        if ($role) {
            return [
                'id' => (int) $role['id'],
                'name' => (string) $role['name'],
            ];
        }
    }

    return [
        'id' => 0,
        'name' => '',
    ];
}

function employee_default_role($departmentId, $excludeId = 0)
{
    $head = employee_department_head($departmentId, $excludeId);
    if ($head) {
        return employee_named_role(['Employee']);
    }

    return employee_named_role(['Deaprtment Head', 'Department Head']);
}

function employee_reporting_name($parentId)
{
    $parentId = (int) $parentId;
    if ($parentId <= 0) {
        return employee_admin_name();
    }

    $manager = employee_find($parentId);
    $name = trim((string) ($manager['name'] ?? ''));

    return $name !== '' ? $name : employee_admin_name();
}

function employee_reporting_options($excludeId = 0)
{
    $excludeId = (int) $excludeId;
    $options = [
        [
            'id' => 0,
            'name' => employee_admin_name(),
        ],
    ];

    $sql = "SELECT id, name FROM users WHERE user_type = 'employee' AND status = 1";
    if ($excludeId > 0) {
        $sql .= ' AND id != ' . $excludeId;
        $blockedIds = employee_descendant_ids($excludeId);
        if (!empty($blockedIds)) {
            $sql .= ' AND id NOT IN (' . implode(',', $blockedIds) . ')';
        }
    }
    $sql .= ' ORDER BY name ASC';

    foreach (db_rows($sql) as $row) {
        $options[] = $row;
    }

    return $options;
}

function employee_descendant_ids($employeeId)
{
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        return [];
    }

    $rows = db_rows("SELECT id, parent_id FROM users WHERE user_type = 'employee'");
    $children = [];
    foreach ($rows as $row) {
        $parentId = (int) ($row['parent_id'] ?? 0);
        if ($parentId > 0) {
            $children[$parentId][] = (int) $row['id'];
        }
    }

    $descendants = [];
    $stack = $children[$employeeId] ?? [];
    while (!empty($stack)) {
        $id = (int) array_pop($stack);
        if ($id <= 0 || isset($descendants[$id])) {
            continue;
        }
        $descendants[$id] = $id;
        if (!empty($children[$id])) {
            foreach ($children[$id] as $childId) {
                $stack[] = (int) $childId;
            }
        }
    }

    return array_values($descendants);
}

function employee_creates_cycle($employeeId, $parentId)
{
    $employeeId = (int) $employeeId;
    $parentId = (int) $parentId;
    if ($employeeId <= 0 || $parentId <= 0) {
        return false;
    }

    $seen = [];
    $walkId = $parentId;
    while ($walkId > 0) {
        if ($walkId === $employeeId) {
            return true;
        }
        if (isset($seen[$walkId])) {
            return true;
        }
        $seen[$walkId] = true;
        $row = db_row("SELECT parent_id FROM users WHERE id = $walkId AND user_type = 'employee' LIMIT 1");
        $walkId = (int) ($row['parent_id'] ?? 0);
    }

    return false;
}

function employee_delete_image($filename)
{
    $filename = basename((string) $filename);
    if ($filename === '') {
        return;
    }

    $path = employee_upload_dir() . '/' . $filename;
    if (is_file($path)) {
        unlink($path);
    }
}

function employee_image_from_upload($tmpPath, $mime)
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

function employee_save_profile_image(array $file)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [
            'ok' => true,
            'filename' => '',
        ];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [
            'ok' => false,
            'message' => 'Unable to upload profile image.',
        ];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [
            'ok' => false,
            'message' => 'Profile image must be 5 MB or smaller.',
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [
            'ok' => false,
            'message' => 'Invalid profile image upload.',
        ];
    }

    $info = @getimagesize($tmpPath);
    $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    if (!in_array($mime, $allowed, true)) {
        return [
            'ok' => false,
            'message' => 'Please upload a JPG, PNG, GIF, or WEBP image.',
        ];
    }

    if (!function_exists('imagewebp')) {
        return [
            'ok' => false,
            'message' => 'WEBP conversion is not available on this server.',
        ];
    }

    $source = employee_image_from_upload($tmpPath, $mime);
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

    $uploadDir = employee_upload_dir();
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        imagedestroy($source);
        return [
            'ok' => false,
            'message' => 'Unable to create employee upload folder.',
        ];
    }

    $filename = 'emp_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.webp';
    $destPath = $uploadDir . '/' . $filename;
    $saved = imagewebp($source, $destPath, 82);
    imagedestroy($source);

    if (!$saved || !is_file($destPath)) {
        return [
            'ok' => false,
            'message' => 'Unable to convert profile image to WEBP.',
        ];
    }

    return [
        'ok' => true,
        'filename' => $filename,
    ];
}

function employee_find($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }

    return db_row("SELECT id, role_id, department_id, parent_id, name, username, email, mobile_no, address, profile_img, status, user_type FROM users WHERE id = $id AND user_type = 'employee' LIMIT 1");
}
