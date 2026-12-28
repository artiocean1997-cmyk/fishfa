<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/certificate.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode([
        'data' => [],
        'status' => false,
        'message' => 'Please login again.',
    ]);
    exit;
}

certificate_ensure_schema();

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

if ($action === 'get') {
    require_permission_json('certificate', 'edit');
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    $certificate = certificate_find($id);

    if (!$certificate) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($certificate);

    echo json_encode([
        'status' => true,
        'data' => [
            'id' => (int) $certificate['id'],
            'department_id' => (int) $certificate['department_id'],
            'name' => (string) $certificate['name'],
            'certificate_date' => (string) ($certificate['certificate_date'] ?? ''),
            'expiry_date' => (string) ($certificate['expiry_date'] ?? ''),
            'number_of_employees' => (int) ($certificate['number_of_employees'] ?? 0),
            'document' => (string) ($certificate['document'] ?? ''),
            'document_name' => (string) ($certificate['document_name'] ?? ''),
            'document_type' => (string) ($certificate['document_type'] ?? ''),
            'document_url' => certificate_upload_url($certificate['document'] ?? ''),
            'status' => certificate_normalize_status($certificate['status'] ?? 0),
        ],
    ]);
    exit;
}

if ($action === 'history') {
    require_permission_json('certificate', 'view');
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    $certificate = certificate_find($id);

    if (!$certificate) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($certificate);

    $historyRows = db_rows(
        "SELECT id, name, document, expiry_date, number_of_employees, created_at
         FROM certificate_renew_history
         WHERE certificate_id = $id
         ORDER BY id DESC"
    );

    $historyData = [];
    foreach ($historyRows as $idx => $hRow) {
        $doc = (string) ($hRow['document'] ?? '');
        $historyData[] = [
            'sr' => $idx + 1,
            'name' => (string) ($hRow['name'] ?? '-'),
            'expiry_date' => certificate_format_date((string) ($hRow['expiry_date'] ?? '')),
            'number_of_employees' => (int) ($hRow['number_of_employees'] ?? 0),
            'document_url' => certificate_upload_url($doc),
            'document_name' => $doc,
            'renewed_on' => !empty($hRow['created_at']) ? date('d-m-Y H:i', strtotime((string) $hRow['created_at'])) : '-',
        ];
    }

    echo json_encode([
        'status' => true,
        'data' => $historyData,
    ]);
    exit;
}

if ($action === 'departments') {
    if (!permission_can_any('certificate', ['add', 'edit'])) {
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

require_permission_json('certificate', 'view', true);

$canEdit = permission_can('certificate', 'edit');
$canDelete = permission_can('certificate', 'delete');
$canStatus = permission_can('certificate', 'status');

$search = trim($_GET['search']['value'] ?? $_POST['search']['value'] ?? $_GET['q'] ?? '');
$statusFilter = trim((string) ($_GET['status'] ?? $_POST['status'] ?? ''));
$where = '1=1' . access_certificate_scope_sql('c.create_by', 'c.department_id');

if ($statusFilter !== '' && in_array($statusFilter, ['0', '1', '2', '3'], true)) {
    $where .= ' AND c.status = ' . (int) $statusFilter;
}

if ($search !== '') {
    $searchEsc = db_escape($search);
    $where .= " AND (c.name LIKE '%$searchEsc%' OR d.name LIKE '%$searchEsc%' OR c.document_name LIKE '%$searchEsc%' OR u.name LIKE '%$searchEsc%')";
}

$rows = db_rows(
    "SELECT c.id, c.department_id, c.name, c.certificate_date, c.expiry_date, c.number_of_employees, c.document, c.document_name, c.document_type, c.status, d.name AS department_name,
            u.name AS created_by_name,
            (SELECT COUNT(*) FROM certificate_renew_history h WHERE h.certificate_id = c.id) AS history_count
     FROM certificates c
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN users u ON u.id = c.create_by
     WHERE $where
     ORDER BY c.id DESC"
);

$data = [];
$sr = 1;
$today = date('Y-m-d');

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $name = (string) $row['name'];
    $departmentName = (string) ($row['department_name'] ?? '');
    $createdByName = (string) ($row['created_by_name'] ?? '');
    $certificateDate = (string) ($row['certificate_date'] ?? '');
    $expiryDate = (string) ($row['expiry_date'] ?? '');
    $documentName = (string) ($row['document_name'] ?? '');
    $documentType = (string) ($row['document_type'] ?? '');
    $documentUrl = certificate_upload_url($row['document'] ?? '');
    $certStatus = certificate_normalize_status($row['status'] ?? 0);
    $isExpired = $expiryDate !== '' && $expiryDate !== '0000-00-00' && $expiryDate < $today;
    $nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $statusBadge = certificate_status_badge($certStatus);

    $documentHtml = '-';
    if ($documentUrl !== '') {
        $label = $documentName !== '' ? $documentName : ($documentType === 'pdf' ? 'PDF' : 'Image');
        $icon = $documentType === 'pdf' ? 'file-text' : 'image';
        $documentHtml = '<a class="certificate-doc-link" href="' . htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">'
            . '<i data-lucide="' . $icon . '"></i>'
            . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
            . '</a>';
    }

    $expiryHtml = htmlspecialchars(certificate_format_date($expiryDate), ENT_QUOTES, 'UTF-8');
    if ($isExpired) {
        $expiryHtml .= ' <span class="badge text-bg-danger certificate-expired-badge">Expired</span>';
    }

    if ($certStatus === certificate_status_pending()) {
        $statusHtml = '<div class="certificate-pending-cell">' . $statusBadge;
        if ($canStatus) {
            $statusHtml .= '<button type="button" class="btn btn-sm btn-success btn-approve-certificate" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Approve">Approve</button>';
        }
        $statusHtml .= '</div>';
    } else {
        $statusHtml = $statusBadge;
    }

    $hasAction = false;
    $actionHtml = '<div class="certificate-action-cell text-end">';
    if ($certStatus === certificate_status_applying() && ($canEdit || $canStatus)) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-primary btn-renew-certificate" data-id="' . $id . '" data-name="' . $nameEsc . '" data-employees="' . (int) ($row['number_of_employees'] ?? 0) . '" title="Renew">'
            . '<i data-lucide="refresh-cw"></i></button>';
        $hasAction = true;
    }
    if ((int) ($row['history_count'] ?? 0) > 0) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-info btn-history-certificate" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Renew History">'
            . '<i data-lucide="history"></i></button>';
        $hasAction = true;
    }
    if ($canEdit) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon btn-edit-certificate" data-id="' . $id . '" title="Edit">'
            . '<i data-lucide="pencil"></i></button>';
        $hasAction = true;
    }
    if ($canDelete) {
        $actionHtml .= '<button type="button" class="btn btn-sm btn-light btn-icon text-danger btn-delete-certificate" data-id="' . $id . '" data-name="' . $nameEsc . '" title="Delete">'
            . '<i data-lucide="trash-2"></i></button>';
        $hasAction = true;
    }
    if (!$hasAction) {
        $actionHtml .= '-';
    }
    $actionHtml .= '</div>';

    $data[] = [
        'sr' => $sr,
        'id' => $id,
        'name' => $nameEsc,
        'department' => htmlspecialchars($departmentName !== '' ? $departmentName : '-', ENT_QUOTES, 'UTF-8'),
        'certificate_date' => htmlspecialchars(certificate_format_date($certificateDate), ENT_QUOTES, 'UTF-8'),
        'expiry_date' => $expiryHtml,
        'number_of_employees' => (int) ($row['number_of_employees'] ?? 0),
        'document' => $documentHtml,
        'created_by' => $createdByName !== ''
            ? '<span class="status-badge status-badge-primary"><i data-lucide="user"></i>' . htmlspecialchars($createdByName, ENT_QUOTES, 'UTF-8') . '</span>'
            : '-',
        'status' => $statusHtml,
        'action' => $actionHtml,
    ];
    $sr++;
}

echo json_encode([
    'data' => $data,
]);
