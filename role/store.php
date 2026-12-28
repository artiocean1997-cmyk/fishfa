<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/role.php';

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

role_ensure_schema();

$action = trim($_POST['action'] ?? 'save');
$userId = role_current_user_id();
global $base_url;

if ($action === 'permissions') {
    require_permission_json('role', 'edit');

    $id = (int) ($_POST['id'] ?? 0);
    $role = role_find($id);

    if ($id <= 0 || !$role) {
        echo json_encode([
            'status' => false,
            'message' => 'Role not found.',
        ]);
        exit;
    }

    if ((int) $role['is_super'] === 1) {
        echo json_encode([
            'status' => false,
            'message' => 'Super Admin already has all permissions.',
        ]);
        exit;
    }

    $posted = $_POST['permissions'] ?? [];
    if (!is_array($posted)) {
        $posted = [];
    }

    foreach (permission_modules() as $moduleKey => $module) {
        $moduleEsc = db_escape($moduleKey);
        $modulePosted = isset($posted[$moduleKey]) && is_array($posted[$moduleKey]) ? $posted[$moduleKey] : [];
        $allowedActions = $module['actions'];

        $view = in_array('view', $allowedActions, true) && !empty($modulePosted['view']) ? 1 : 0;
        $add = in_array('add', $allowedActions, true) && !empty($modulePosted['add']) ? 1 : 0;
        $edit = in_array('edit', $allowedActions, true) && !empty($modulePosted['edit']) ? 1 : 0;
        $delete = in_array('delete', $allowedActions, true) && !empty($modulePosted['delete']) ? 1 : 0;
        $status = in_array('status', $allowedActions, true) && !empty($modulePosted['status']) ? 1 : 0;

        if ($add || $edit || $delete || $status) {
            $view = 1;
        }

        $existing = db_row("SELECT id FROM role_permissions WHERE role_id = $id AND module = '$moduleEsc' LIMIT 1");
        if ($existing) {
            $permissionId = (int) $existing['id'];
            db_query("UPDATE role_permissions SET can_view = $view, can_add = $add, can_edit = $edit, can_delete = $delete, can_status = $status WHERE id = $permissionId");
            continue;
        }

        db_query(
            "INSERT INTO role_permissions (role_id, module, can_view, can_add, can_edit, can_delete, can_status)
             VALUES ($id, '$moduleEsc', $view, $add, $edit, $delete, $status)"
        );
    }

    db_query("UPDATE roles SET update_by = $userId WHERE id = $id");

    echo json_encode([
        'status' => true,
        'message' => 'Permissions saved successfully.',
        'redirect' => $base_url . 'role/',
    ]);
    exit;
}

if ($action === 'delete') {
    require_permission_json('role', 'delete');

    $id = (int) ($_POST['id'] ?? 0);
    $role = role_find($id);

    if ($id <= 0 || !$role) {
        echo json_encode([
            'status' => false,
            'message' => 'Role not found.',
        ]);
        exit;
    }

    if ((int) $role['is_super'] === 1) {
        echo json_encode([
            'status' => false,
            'message' => 'Super Admin role cannot be deleted.',
        ]);
        exit;
    }

    if (role_assigned_count($id) > 0) {
        echo json_encode([
            'status' => false,
            'message' => 'This role is assigned to a user and cannot be deleted.',
        ]);
        exit;
    }

    db_query('DELETE FROM role_permissions WHERE role_id = ' . $id);
    db_query('DELETE FROM roles WHERE id = ' . $id . ' AND is_super = 0');

    echo json_encode([
        'status' => true,
        'message' => 'Role deleted successfully.',
    ]);
    exit;
}

if ($action === 'status') {
    require_permission_json('role', 'status');

    $id = (int) ($_POST['id'] ?? 0);
    $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;
    $role = role_find($id);

    if ($id <= 0 || !$role) {
        echo json_encode([
            'status' => false,
            'message' => 'Role not found.',
        ]);
        exit;
    }

    if ((int) $role['is_super'] === 1) {
        echo json_encode([
            'status' => false,
            'message' => 'Super Admin role cannot be deactivated.',
        ]);
        exit;
    }

    $currentRoleId = (int) ($_SESSION['role_id'] ?? 0);
    if ($id === $currentRoleId && $status === 0 && !permission_is_super()) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot deactivate your own role.',
        ]);
        exit;
    }

    db_query("UPDATE roles SET status = $status, update_by = $userId WHERE id = $id AND is_super = 0");

    echo json_encode([
        'status' => true,
        'message' => $status === 1 ? 'Role activated successfully.' : 'Role deactivated successfully.',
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
$isUpdate = $id > 0;

if ($isUpdate) {
    require_permission_json('role', 'edit');
} else {
    require_permission_json('role', 'add');
}

if ($name === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter role name.',
    ]);
    exit;
}

if (strlen($name) > 150) {
    echo json_encode([
        'status' => false,
        'message' => 'Role name is too long.',
    ]);
    exit;
}

if (role_name_taken($name, $isUpdate ? $id : 0)) {
    echo json_encode([
        'status' => false,
        'message' => 'Role name already exists.',
    ]);
    exit;
}

$nameEsc = db_escape($name);

if ($isUpdate) {
    $existing = role_find($id);
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Role not found.',
        ]);
        exit;
    }

    if ((int) $existing['is_super'] === 1) {
        echo json_encode([
            'status' => false,
            'message' => 'Super Admin role cannot be renamed.',
        ]);
        exit;
    }

    db_query("UPDATE roles SET name = '$nameEsc', update_by = $userId WHERE id = $id AND is_super = 0");

    echo json_encode([
        'status' => true,
        'message' => 'Role updated successfully.',
    ]);
    exit;
}

db_query("INSERT INTO roles (name, is_super, status, create_by, update_by) VALUES ('$nameEsc', 0, 1, $userId, $userId)");
$newId = (int) db_insert_id();

if ($newId <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'Unable to save role.',
    ]);
    exit;
}

permission_sync_module_rows();

echo json_encode([
    'status' => true,
    'message' => 'Role created successfully. Set module permissions next.',
    'redirect' => $base_url . 'role/permission.php?id=' . $newId,
]);
