<?php
require_once dirname(__DIR__) . '/include/auth.php';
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

role_ensure_schema();
require_permission_json('role', 'view', true);

$canEdit = permission_can('role', 'edit');
$canDelete = permission_can('role', 'delete');
$canStatus = permission_can('role', 'status');

$search = trim($_GET['search']['value'] ?? $_POST['search']['value'] ?? $_GET['q'] ?? '');
$where = '1=1';

if ($search !== '') {
    $searchEsc = db_escape($search);
    $where .= " AND r.name LIKE '%$searchEsc%'";
}

$rows = db_rows(
    "SELECT r.id, r.name, r.is_super, r.status, COUNT(u.id) AS user_count
     FROM roles r
     LEFT JOIN users u ON u.role_id = r.id
     WHERE $where
     GROUP BY r.id, r.name, r.is_super, r.status
     ORDER BY r.id DESC"
);
$data = [];
$sr = 1;
global $base_url;

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $name = (string) $row['name'];
    $isSuper = (int) $row['is_super'] === 1;
    $isActive = (int) $row['status'] === 1;
    $userCount = (int) $row['user_count'];
    $nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $nameHtml = $nameEsc;
    if ($isSuper) {
        $nameHtml .= ' <span class="status-badge status-badge-primary ms-1"><i data-lucide="shield-check"></i>All Access</span>';
    }

    if ($canStatus && !$isSuper) {
        $statusHtml = '<div class="form-check form-switch mb-0">'
            . '<input class="form-check-input role-status" type="checkbox" role="switch" data-id="' . $id . '"'
            . ($isActive ? ' checked' : '') . '>'
            . '</div>';
    } else {
        $statusHtml = $isActive
            ? '<span class="status-badge status-badge-success"><i data-lucide="circle-check"></i>Active</span>'
            : '<span class="status-badge status-badge-secondary"><i data-lucide="circle-minus"></i>Inactive</span>';
    }

    $actionHtml = '<div class="text-end">';
    if ($canEdit) {
        $actionHtml .= '<a class="btn btn-sm btn-light btn-icon me-1" href="' . htmlspecialchars($base_url . 'role/permission.php?id=' . $id, ENT_QUOTES, 'UTF-8') . '" title="Permissions">'
            . '<i data-lucide="shield"></i></a>';
        if (!$isSuper) {
            $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon me-1 btn-edit-role" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Edit">'
                . '<i data-lucide="pencil"></i></button>';
        }
    } elseif (permission_can('role', 'view')) {
        $actionHtml .= '<a class="btn btn-sm btn-light btn-icon me-1" href="' . htmlspecialchars($base_url . 'role/permission.php?id=' . $id, ENT_QUOTES, 'UTF-8') . '" title="Permissions">'
            . '<i data-lucide="shield"></i></a>';
    }
    if ($canDelete && !$isSuper) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-danger btn-delete-role" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Delete">'
            . '<i data-lucide="trash-2"></i></button>';
    }
    if ($actionHtml === '<div class="text-end">') {
        $actionHtml .= '-';
    }
    $actionHtml .= '</div>';

    $data[] = [
        'sr' => $sr,
        'id' => $id,
        'name' => $nameHtml,
        'users' => $userCount,
        'status' => $statusHtml,
        'action' => $actionHtml,
    ];
    $sr++;
}

echo json_encode([
    'data' => $data,
]);
