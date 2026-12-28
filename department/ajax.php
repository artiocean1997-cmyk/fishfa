<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/department.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode([
        'data' => [],
        'status' => false,
        'message' => 'Please login again.',
    ]);
    exit;
}

department_ensure_table();
require_permission_json('department', 'view', true);

$canEdit = permission_can('department', 'edit');
$canDelete = permission_can('department', 'delete');
$canStatus = permission_can('department', 'status');

$search = trim($_GET['search']['value'] ?? $_POST['search']['value'] ?? $_GET['q'] ?? '');
$where = '1=1';

if ($search !== '') {
    $searchEsc = db_escape($search);
    $where .= " AND name LIKE '%$searchEsc%'";
}

$rows = db_rows("SELECT id, name, status FROM departments WHERE $where ORDER BY id DESC");
$data = [];
$sr = 1;

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $name = (string) $row['name'];
    $isActive = (int) $row['status'] === 1;
    $nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    if ($canStatus) {
        $statusHtml = '<div class="form-check form-switch mb-0">'
            . '<input class="form-check-input department-status" type="checkbox" role="switch" data-id="' . $id . '"'
            . ($isActive ? ' checked' : '') . '>'
            . '</div>';
    } else {
        $statusHtml = $isActive
            ? '<span class="status-badge status-badge-success"><i data-lucide="circle-check"></i>Active</span>'
            : '<span class="status-badge status-badge-secondary"><i data-lucide="circle-minus"></i>Inactive</span>';
    }

    $actionHtml = '<div class="text-end">';
    if ($canEdit) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon me-1 btn-edit-department" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Edit">'
            . '<i data-lucide="pencil"></i></button>';
    }
    if ($canDelete) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-danger btn-delete-department" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Delete">'
            . '<i data-lucide="trash-2"></i></button>';
    }
    if (!$canEdit && !$canDelete) {
        $actionHtml .= '-';
    }
    $actionHtml .= '</div>';

    $data[] = [
        'sr' => $sr,
        'id' => $id,
        'name' => $nameEsc,
        'status' => $statusHtml,
        'action' => $actionHtml,
    ];
    $sr++;
}

echo json_encode([
    'data' => $data,
]);
