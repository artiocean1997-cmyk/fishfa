<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/department.php';
require_once dirname(__DIR__) . '/include/certificate.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode([
        'status' => false,
        'message' => 'Please login again.',
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid request.',
    ]);
    exit;
}

department_ensure_table();
certificate_ensure_schema();

$action = trim($_POST['action'] ?? 'save');
$userId = department_current_user_id();

if ($action === 'delete') {
    require_permission_json('department', 'delete');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode([
            'status' => false,
            'message' => 'Invalid department.',
        ]);
        exit;
    }

    $existing = db_row('SELECT id FROM departments WHERE id = ' . $id . ' LIMIT 1');
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Department not found.',
        ]);
        exit;
    }

    $inUse = db_row('SELECT id FROM users WHERE department_id = ' . $id . ' LIMIT 1');
    if ($inUse) {
        echo json_encode([
            'status' => false,
            'message' => 'This department is assigned to a user and cannot be deleted.',
        ]);
        exit;
    }

    $inUseCertificate = db_row('SELECT id FROM certificates WHERE department_id = ' . $id . ' LIMIT 1');
    if ($inUseCertificate) {
        echo json_encode([
            'status' => false,
            'message' => 'This department is assigned to a certificate and cannot be deleted.',
        ]);
        exit;
    }

    db_query('DELETE FROM departments WHERE id = ' . $id);

    echo json_encode([
        'status' => true,
        'message' => 'Department deleted successfully.',
    ]);
    exit;
}

if ($action === 'status') {
    require_permission_json('department', 'status');

    $id = (int) ($_POST['id'] ?? 0);
    $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 0) {
        echo json_encode([
            'status' => false,
            'message' => 'Invalid department.',
        ]);
        exit;
    }

    $existing = db_row('SELECT id FROM departments WHERE id = ' . $id . ' LIMIT 1');
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Department not found.',
        ]);
        exit;
    }

    db_query("UPDATE departments SET status = $status, update_by = $userId WHERE id = $id");

    echo json_encode([
        'status' => true,
        'message' => $status === 1 ? 'Department activated successfully.' : 'Department deactivated successfully.',
    ]);
    exit;
}

if ($action !== 'add' && $action !== 'update' && $action !== 'save') {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid action.',
    ]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$name = ucwords(trim($_POST['name'] ?? ''));

if ($id > 0) {
    require_permission_json('department', 'edit');
} else {
    require_permission_json('department', 'add');
}

if ($name === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter department name.',
    ]);
    exit;
}

if (strlen($name) > 150) {
    echo json_encode([
        'status' => false,
        'message' => 'Department name is too long.',
    ]);
    exit;
}

$nameEsc = db_escape($name);
$duplicateSql = "SELECT id FROM departments WHERE LOWER(name) = LOWER('$nameEsc')";
if ($id > 0) {
    $duplicateSql .= ' AND id != ' . $id;
}
$duplicateSql .= ' LIMIT 1';

if (db_row($duplicateSql)) {
    echo json_encode([
        'status' => false,
        'message' => 'Department name already exists.',
    ]);
    exit;
}

if ($id > 0) {
    $existing = db_row('SELECT id FROM departments WHERE id = ' . $id . ' LIMIT 1');
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Department not found.',
        ]);
        exit;
    }

    db_query("UPDATE departments SET name = '$nameEsc', update_by = $userId WHERE id = $id");

    echo json_encode([
        'status' => true,
        'message' => 'Department updated successfully.',
    ]);
    exit;
}

db_query("INSERT INTO departments (name, status, create_by, update_by) VALUES ('$nameEsc', 1, $userId, $userId)");

echo json_encode([
    'status' => true,
    'message' => 'Department created successfully.',
]);
