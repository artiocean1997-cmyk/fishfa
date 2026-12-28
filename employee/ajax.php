<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/employee.php';
require_once dirname(__DIR__) . '/include/role.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode([
        'data' => [],
        'status' => false,
        'message' => 'Please login again.',
    ]);
    exit;
}

employee_ensure_schema();
role_ensure_schema();

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

if ($action === 'get') {
    require_permission_json('employee', 'edit');
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    $employee = employee_find($id);

    if (!$employee) {
        echo json_encode([
            'status' => false,
            'message' => 'Employee not found.',
        ]);
        exit;
    }

    access_require_employee_json($employee);

    echo json_encode([
        'status' => true,
        'data' => [
            'id' => (int) $employee['id'],
            'role_id' => (int) $employee['role_id'],
            'role_name' => (string) (role_find((int) $employee['role_id'])['name'] ?? ''),
            'department_id' => (int) $employee['department_id'],
            'parent_id' => (int) ($employee['parent_id'] ?? 0),
            'parent_name' => employee_reporting_name($employee['parent_id'] ?? 0),
            'name' => (string) $employee['name'],
            'username' => (string) $employee['username'],
            'email' => (string) $employee['email'],
            'mobile_no' => (string) ($employee['mobile_no'] ?? ''),
            'address' => (string) ($employee['address'] ?? ''),
            'profile_img' => (string) ($employee['profile_img'] ?? ''),
            'profile_url' => employee_upload_url($employee['profile_img'] ?? ''),
            'status' => (int) $employee['status'],
        ],
    ]);
    exit;
}

if ($action === 'departments') {
    if (!permission_can_any('employee', ['add', 'edit'])) {
        permission_json_denied();
    }

    $currentId = (int) ($_GET['current_id'] ?? 0);
    $departments = access_scoped_departments($currentId);

    echo json_encode([
        'status' => true,
        'data' => $departments,
    ]);
    exit;
}

if ($action === 'managers') {
    if (!permission_can_any('employee', ['add', 'edit'])) {
        permission_json_denied();
    }

    $excludeId = (int) ($_GET['exclude_id'] ?? 0);
    $currentId = (int) ($_GET['current_id'] ?? 0);
    $managers = employee_reporting_options($excludeId);
    if (!access_is_admin()) {
        $scopeId = access_scope_department_id();
        $scoped = [];
        foreach ($managers as $manager) {
            $managerId = (int) ($manager['id'] ?? 0);
            if ($managerId === 0) {
                $scoped[] = $manager;
                continue;
            }
            $managerRow = db_row("SELECT department_id FROM users WHERE id = $managerId AND user_type = 'employee' LIMIT 1");
            if ($managerRow && (int) $managerRow['department_id'] === $scopeId) {
                $scoped[] = $manager;
            }
        }
        $managers = $scoped;
    }
    $ids = [];

    foreach ($managers as $manager) {
        $ids[] = (int) $manager['id'];
    }

    if ($currentId > 0 && $currentId !== $excludeId && !in_array($currentId, $ids, true)) {
        $current = db_row("SELECT id, name, department_id FROM users WHERE id = $currentId AND user_type = 'employee' LIMIT 1");
        if ($current && access_can_see_department((int) ($current['department_id'] ?? 0))) {
            $managers[] = $current;
        }
    }

    echo json_encode([
        'status' => true,
        'data' => $managers,
    ]);
    exit;
}

if ($action === 'reporting_default') {
    if (!permission_can_any('employee', ['add', 'edit'])) {
        permission_json_denied();
    }

    $departmentId = (int) ($_GET['department_id'] ?? 0);
    $excludeId = (int) ($_GET['exclude_id'] ?? 0);
    access_require_department_json($departmentId);

    echo json_encode([
        'status' => true,
        'data' => employee_default_reporting($departmentId, $excludeId),
        'role' => employee_default_role($departmentId, $excludeId),
    ]);
    exit;
}

if ($action === 'roles') {
    if (!permission_can_any('employee', ['add', 'edit'])) {
        permission_json_denied();
    }

    $currentId = (int) ($_GET['current_id'] ?? 0);
    $roles = role_active_list();
    $ids = [];

    foreach ($roles as $role) {
        $ids[] = (int) $role['id'];
    }

    if ($currentId > 0 && !in_array($currentId, $ids, true)) {
        $current = db_row('SELECT id, name, is_super FROM roles WHERE id = ' . $currentId . ' LIMIT 1');
        if ($current && ((int) $current['is_super'] !== 1 || permission_is_super())) {
            $roles[] = $current;
        }
    }

    echo json_encode([
        'status' => true,
        'data' => $roles,
    ]);
    exit;
}

require_permission_json('employee', 'view', true);

$canEdit = permission_can('employee', 'edit');
$canDelete = permission_can('employee', 'delete');
$canStatus = permission_can('employee', 'status');

$search = trim($_GET['search']['value'] ?? $_POST['search']['value'] ?? $_GET['q'] ?? '');
$where = "u.user_type = 'employee'" . access_employee_scope_sql('u.id', 'u.department_id');
$adminName = employee_admin_name();
$adminNameEsc = db_escape($adminName);

if ($search !== '') {
    $searchEsc = db_escape($search);
    $where .= " AND (u.name LIKE '%$searchEsc%' OR u.username LIKE '%$searchEsc%' OR u.email LIKE '%$searchEsc%' OR u.mobile_no LIKE '%$searchEsc%' OR d.name LIKE '%$searchEsc%' OR r.name LIKE '%$searchEsc%' OR p.name LIKE '%$searchEsc%' OR (u.parent_id = 0 AND '$adminNameEsc' LIKE '%$searchEsc%'))";
}

$rows = db_rows(
    "SELECT u.id, u.name, u.username, u.email, u.mobile_no, u.profile_img, u.status, u.department_id, u.role_id, u.parent_id, d.name AS department_name, r.name AS role_name, p.name AS parent_name
     FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN roles r ON r.id = u.role_id
     LEFT JOIN users p ON p.id = u.parent_id AND p.user_type = 'employee'
     WHERE $where
     ORDER BY u.id DESC"
);

$data = [];
$sr = 1;

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $name = (string) $row['name'];
    $username = (string) $row['username'];
    $email = (string) $row['email'];
    $mobile = (string) ($row['mobile_no'] ?? '');
    $departmentName = (string) ($row['department_name'] ?? '');
    $roleName = (string) ($row['role_name'] ?? '');
    $parentName = (string) ($row['parent_name'] ?? '');
    if ($parentName === '' && (int) ($row['parent_id'] ?? 0) === 0) {
        $parentName = $adminName;
    }
    $isActive = (int) $row['status'] === 1;
    $nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $profileUrl = employee_upload_url($row['profile_img'] ?? '');

    if ($profileUrl !== '') {
        $photoHtml = '<img src="' . htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . $nameEsc . '" class="employee-thumb">';
    } else {
        $initial = strtoupper(substr($name !== '' ? $name : 'E', 0, 1));
        $photoHtml = '<span class="employee-thumb employee-thumb-fallback">' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    if ($canStatus) {
        $statusHtml = '<div class="form-check form-switch mb-0">'
            . '<input class="form-check-input employee-status" type="checkbox" role="switch" data-id="' . $id . '"'
            . ($isActive ? ' checked' : '') . '>'
            . '</div>';
    } else {
        $statusHtml = $isActive
            ? '<span class="status-badge status-badge-success"><i data-lucide="circle-check"></i>Active</span>'
            : '<span class="status-badge status-badge-secondary"><i data-lucide="circle-minus"></i>Inactive</span>';
    }

    $actionHtml = '<div class="text-end">';
    if ($canEdit) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon me-1 btn-edit-employee" data-id="' . $id . '" title="Edit">'
            . '<i data-lucide="pencil"></i></button>';
    }
    if ($canDelete) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-danger btn-delete-employee" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Delete">'
            . '<i data-lucide="trash-2"></i></button>';
    }
    if (!$canEdit && !$canDelete) {
        $actionHtml .= '-';
    }
    $actionHtml .= '</div>';

    $data[] = [
        'sr' => $sr,
        'id' => $id,
        'photo' => $photoHtml,
        'name' => $nameEsc,
        'department' => htmlspecialchars($departmentName !== '' ? $departmentName : '-', ENT_QUOTES, 'UTF-8'),
        'role' => htmlspecialchars($roleName !== '' ? $roleName : '-', ENT_QUOTES, 'UTF-8'),
        'reporting_to' => htmlspecialchars($parentName !== '' ? $parentName : '-', ENT_QUOTES, 'UTF-8'),
        'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
        'mobile_no' => htmlspecialchars($mobile !== '' ? $mobile : '-', ENT_QUOTES, 'UTF-8'),
        'username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
        'status' => $statusHtml,
        'action' => $actionHtml,
    ];
    $sr++;
}

echo json_encode([
    'data' => $data,
]);
