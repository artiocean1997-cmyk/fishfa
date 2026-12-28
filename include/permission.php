<?php

function permission_modules()
{
    return [
        'dashboard' => [
            'label' => 'Dashboard',
            'group' => 'Menu',
            'path' => 'index.php',
            'actions' => ['view'],
        ],
        'certificate' => [
            'label' => 'Certificate',
            'group' => 'Certificates',
            'path' => 'certificate/',
            'actions' => ['view', 'add', 'edit', 'delete', 'status'],
        ],
        'department' => [
            'label' => 'Department',
            'group' => 'Masters',
            'path' => 'department/',
            'actions' => ['view', 'add', 'edit', 'delete', 'status'],
        ],
        'employee' => [
            'label' => 'Employee',
            'group' => 'Masters',
            'path' => 'employee/',
            'actions' => ['view', 'add', 'edit', 'delete', 'status'],
        ],
        'role' => [
            'label' => 'Role',
            'group' => 'Masters',
            'path' => 'role/',
            'actions' => ['view', 'add', 'edit', 'delete', 'status'],
        ],
    ];
}

function permission_actions()
{
    return [
        'view' => 'View',
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'status' => 'Status',
    ];
}

function permission_ensure_schema()
{
    static $ready = false;

    if ($ready) {
        permission_assign_missing_roles();
        return;
    }

    db_query(
        "CREATE TABLE IF NOT EXISTS roles (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) DEFAULT NULL,
            is_super TINYINT(4) DEFAULT 0,
            status TINYINT(4) DEFAULT 1,
            create_by INT(11) DEFAULT 0,
            update_by INT(11) DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status),
            KEY is_super (is_super)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    db_query(
        "CREATE TABLE IF NOT EXISTS role_permissions (
            id INT(11) NOT NULL AUTO_INCREMENT,
            role_id INT(11) NOT NULL,
            module VARCHAR(50) NOT NULL,
            can_view TINYINT(4) DEFAULT 0,
            can_add TINYINT(4) DEFAULT 0,
            can_edit TINYINT(4) DEFAULT 0,
            can_delete TINYINT(4) DEFAULT 0,
            can_status TINYINT(4) DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY role_module (role_id, module),
            KEY role_id (role_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    permission_seed_defaults();
    permission_sync_module_rows();
    permission_assign_missing_roles();

    $ready = true;
}

function permission_assign_missing_roles()
{
    $super = db_row("SELECT id FROM roles WHERE is_super = 1 ORDER BY id ASC LIMIT 1");
    if ($super) {
        $superId = (int) $super['id'];
        db_query("UPDATE users SET role_id = $superId WHERE user_type = 'admin' AND (role_id = 0 OR role_id IS NULL)");
    }

    $employeeRole = db_row("SELECT id FROM roles WHERE LOWER(name) = 'employee' AND is_super = 0 ORDER BY id ASC LIMIT 1");
    if ($employeeRole) {
        $employeeRoleId = (int) $employeeRole['id'];
        db_query("UPDATE users SET role_id = $employeeRoleId WHERE user_type = 'employee' AND (role_id = 0 OR role_id IS NULL)");
    }
}

function permission_seed_defaults()
{
    $super = db_row("SELECT id FROM roles WHERE is_super = 1 ORDER BY id ASC LIMIT 1");

    if (!$super) {
        db_query("INSERT INTO roles (name, is_super, status, create_by, update_by) VALUES ('Super Admin', 1, 1, 0, 0)");
        $superId = (int) db_insert_id();
    } else {
        $superId = (int) $super['id'];
        db_query("UPDATE roles SET name = 'Super Admin', status = 1 WHERE id = $superId AND is_super = 1");
    }

    if ($superId > 0) {
        db_query("UPDATE users SET role_id = $superId WHERE user_type = 'admin' AND (role_id = 0 OR role_id IS NULL)");
    }

    $employeeRole = db_row("SELECT id FROM roles WHERE LOWER(name) = 'employee' AND is_super = 0 ORDER BY id ASC LIMIT 1");
    if (!$employeeRole) {
        db_query("INSERT INTO roles (name, is_super, status, create_by, update_by) VALUES ('Employee', 0, 1, 0, 0)");
        $employeeRoleId = (int) db_insert_id();
        permission_set_role_defaults($employeeRoleId, [
            'dashboard' => ['view' => 1],
            'certificate' => ['view' => 1],
        ]);
    } else {
        $employeeRoleId = (int) $employeeRole['id'];
    }

    if ($employeeRoleId > 0) {
        db_query("UPDATE users SET role_id = $employeeRoleId WHERE user_type = 'employee' AND (role_id = 0 OR role_id IS NULL)");
    }
}

function permission_sync_module_rows()
{
    $roles = db_rows('SELECT id, is_super FROM roles');
    $modules = permission_modules();

    foreach ($roles as $role) {
        $roleId = (int) $role['id'];
        $isSuper = (int) $role['is_super'] === 1;

        foreach ($modules as $moduleKey => $module) {
            $moduleEsc = db_escape($moduleKey);
            $existing = db_row("SELECT id FROM role_permissions WHERE role_id = $roleId AND module = '$moduleEsc' LIMIT 1");

            if ($existing) {
                if ($isSuper) {
                    $id = (int) $existing['id'];
                    db_query("UPDATE role_permissions SET can_view = 1, can_add = 1, can_edit = 1, can_delete = 1, can_status = 1 WHERE id = $id");
                }
                continue;
            }

            $view = $isSuper ? 1 : 0;
            $add = $isSuper ? 1 : 0;
            $edit = $isSuper ? 1 : 0;
            $delete = $isSuper ? 1 : 0;
            $status = $isSuper ? 1 : 0;

            db_query(
                "INSERT INTO role_permissions (role_id, module, can_view, can_add, can_edit, can_delete, can_status)
                 VALUES ($roleId, '$moduleEsc', $view, $add, $edit, $delete, $status)"
            );
        }
    }
}

function permission_set_role_defaults($roleId, array $defaults)
{
    $roleId = (int) $roleId;
    if ($roleId <= 0) {
        return;
    }

    foreach (permission_modules() as $moduleKey => $module) {
        $moduleEsc = db_escape($moduleKey);
        $flags = $defaults[$moduleKey] ?? [];
        $view = !empty($flags['view']) ? 1 : 0;
        $add = !empty($flags['add']) ? 1 : 0;
        $edit = !empty($flags['edit']) ? 1 : 0;
        $delete = !empty($flags['delete']) ? 1 : 0;
        $status = !empty($flags['status']) ? 1 : 0;

        $existing = db_row("SELECT id FROM role_permissions WHERE role_id = $roleId AND module = '$moduleEsc' LIMIT 1");
        if ($existing) {
            $id = (int) $existing['id'];
            db_query("UPDATE role_permissions SET can_view = $view, can_add = $add, can_edit = $edit, can_delete = $delete, can_status = $status WHERE id = $id");
            continue;
        }

        db_query(
            "INSERT INTO role_permissions (role_id, module, can_view, can_add, can_edit, can_delete, can_status)
             VALUES ($roleId, '$moduleEsc', $view, $add, $edit, $delete, $status)"
        );
    }
}

function permission_column($action)
{
    $action = strtolower(trim((string) $action));
    $map = [
        'view' => 'can_view',
        'add' => 'can_add',
        'edit' => 'can_edit',
        'delete' => 'can_delete',
        'status' => 'can_status',
    ];

    return $map[$action] ?? '';
}

function permission_current_user()
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        $user = null;
        return $user;
    }

    $row = db_row("SELECT id, role_id, department_id, user_type, status FROM users WHERE id = $userId LIMIT 1");
    $user = $row ?: null;

    if ($user) {
        $_SESSION['role_id'] = (int) $user['role_id'];
        $_SESSION['user_type'] = $user['user_type'];
    }

    return $user;
}

function permission_current_role()
{
    static $role = false;

    if ($role !== false) {
        return $role;
    }

    $user = permission_current_user();
    if (!$user) {
        $role = null;
        return $role;
    }

    $roleId = (int) $user['role_id'];
    if ($roleId <= 0) {
        $role = null;
        return $role;
    }

    $row = db_row("SELECT id, name, is_super, status FROM roles WHERE id = $roleId LIMIT 1");
    $role = $row ?: null;

    return $role;
}

function permission_is_super()
{
    $user = permission_current_user();
    if (!$user) {
        return false;
    }

    if ((string) $user['user_type'] === 'admin') {
        return true;
    }

    $role = permission_current_role();

    return $role && (int) $role['is_super'] === 1;
}

function permission_account_allowed()
{
    $user = permission_current_user();
    if (!$user || (int) $user['status'] !== 1) {
        return false;
    }

    if (permission_is_super()) {
        return true;
    }

    $role = permission_current_role();

    return $role && (int) $role['status'] === 1;
}

function permission_map()
{
    static $map = null;

    if ($map !== null) {
        return $map;
    }

    $map = [];
    foreach (permission_modules() as $moduleKey => $module) {
        $map[$moduleKey] = [
            'view' => false,
            'add' => false,
            'edit' => false,
            'delete' => false,
            'status' => false,
        ];
    }

    if (!permission_account_allowed()) {
        return $map;
    }

    if (permission_is_super()) {
        foreach ($map as $moduleKey => $actions) {
            foreach ($actions as $action => $allowed) {
                $map[$moduleKey][$action] = true;
            }
        }
        return $map;
    }

    $role = permission_current_role();
    if (!$role) {
        return $map;
    }

    $roleId = (int) $role['id'];
    $rows = db_rows("SELECT module, can_view, can_add, can_edit, can_delete, can_status FROM role_permissions WHERE role_id = $roleId");

    foreach ($rows as $row) {
        $moduleKey = (string) $row['module'];
        if (!isset($map[$moduleKey])) {
            continue;
        }

        $map[$moduleKey]['view'] = (int) $row['can_view'] === 1;
        $map[$moduleKey]['add'] = (int) $row['can_add'] === 1;
        $map[$moduleKey]['edit'] = (int) $row['can_edit'] === 1;
        $map[$moduleKey]['delete'] = (int) $row['can_delete'] === 1;
        $map[$moduleKey]['status'] = (int) $row['can_status'] === 1;
    }

    return $map;
}

function permission_can($module, $action = 'view')
{
    $module = strtolower(trim((string) $module));
    $action = strtolower(trim((string) $action));
    $map = permission_map();

    if (!isset($map[$module][$action])) {
        return false;
    }

    return (bool) $map[$module][$action];
}

function permission_can_any($module, array $actions)
{
    foreach ($actions as $action) {
        if (permission_can($module, $action)) {
            return true;
        }
    }

    return false;
}

function permission_home_url()
{
    global $base_url;

    foreach (permission_modules() as $moduleKey => $module) {
        if (permission_can($moduleKey, 'view')) {
            return $base_url . $module['path'];
        }
    }

    return $base_url . 'access-denied.php';
}

function permission_deny_page()
{
    global $base_url;

    header('Location: ' . $base_url . 'access-denied.php');
    exit;
}

function require_permission($module, $action = 'view')
{
    permission_ensure_schema();

    if (!permission_can($module, $action)) {
        permission_deny_page();
    }
}

function permission_json_denied($forList = false)
{
    $payload = [
        'status' => false,
        'message' => 'You do not have permission to perform this action.',
    ];

    if ($forList) {
        $payload['data'] = [];
    }

    echo json_encode($payload);
    exit;
}

function require_permission_json($module, $action = 'view', $forList = false)
{
    permission_ensure_schema();

    if (!permission_can($module, $action)) {
        permission_json_denied($forList);
    }
}

function permission_role_matrix($roleId)
{
    $roleId = (int) $roleId;
    $matrix = [];

    foreach (permission_modules() as $moduleKey => $module) {
        $matrix[$moduleKey] = [
            'view' => 0,
            'add' => 0,
            'edit' => 0,
            'delete' => 0,
            'status' => 0,
        ];
    }

    if ($roleId <= 0) {
        return $matrix;
    }

    $rows = db_rows("SELECT module, can_view, can_add, can_edit, can_delete, can_status FROM role_permissions WHERE role_id = $roleId");
    foreach ($rows as $row) {
        $moduleKey = (string) $row['module'];
        if (!isset($matrix[$moduleKey])) {
            continue;
        }

        $matrix[$moduleKey] = [
            'view' => (int) $row['can_view'] === 1 ? 1 : 0,
            'add' => (int) $row['can_add'] === 1 ? 1 : 0,
            'edit' => (int) $row['can_edit'] === 1 ? 1 : 0,
            'delete' => (int) $row['can_delete'] === 1 ? 1 : 0,
            'status' => (int) $row['can_status'] === 1 ? 1 : 0,
        ];
    }

    return $matrix;
}
