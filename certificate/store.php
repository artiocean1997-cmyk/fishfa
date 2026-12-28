<?php
require_once dirname(__DIR__) . '/include/auth.php';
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

certificate_ensure_schema();

$action = trim($_POST['action'] ?? 'save');
$userId = certificate_current_user_id();

if ($action === 'renew') {
    if (!permission_can_any('certificate', ['edit', 'status'])) {
        permission_json_denied();
    }

    $id = (int) ($_POST['id'] ?? 0);
    $existing = certificate_find($id);
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($existing);

    $newName = ucwords(trim((string) ($_POST['name'] ?? '')));
    $newExpiry = certificate_parse_date($_POST['expiry_date'] ?? '');
    $newEmployeesRaw = trim((string) ($_POST['number_of_employees'] ?? ''));

    if ($newName === '') {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate name is required.',
        ]);
        exit;
    }

    if ($newExpiry === '') {
        echo json_encode([
            'status' => false,
            'message' => 'Valid expiry date is required.',
        ]);
        exit;
    }

    if ($newEmployeesRaw === '' || !ctype_digit($newEmployeesRaw) || strlen($newEmployeesRaw) > 9) {
        echo json_encode([
            'status' => false,
            'message' => 'Please enter number of employees (numbers only).',
        ]);
        exit;
    }
    $newEmployees = (int) $newEmployeesRaw;

    if (empty($_FILES['document']['name'])) {
        echo json_encode([
            'status' => false,
            'message' => 'Please upload a document.',
        ]);
        exit;
    }

    $upload = certificate_save_document($_FILES['document']);
    if (empty($upload['ok']) || empty($upload['filename'])) {
        echo json_encode([
            'status' => false,
            'message' => $upload['message'] ?? 'Please upload a document.',
        ]);
        exit;
    }
    $newDoc = (string) $upload['filename'];
    $newDocName = (string) ($upload['original_name'] ?? '');
    $newDocType = (string) ($upload['type'] ?? '');

    // Save old certificate data into certificate_renew_history
    $oldDeptId = (int) ($existing['department_id'] ?? 0);
    $oldNameEsc = db_escape((string) ($existing['name'] ?? ''));
    $oldDocEsc = db_escape((string) ($existing['document'] ?? ''));
    $oldExpiry = (string) ($existing['expiry_date'] ?? '');
    $oldExpirySql = ($oldExpiry !== '' && $oldExpiry !== '0000-00-00') ? "'" . db_escape($oldExpiry) . "'" : 'NULL';
    $oldEmployees = (int) ($existing['number_of_employees'] ?? 0);

    db_query(
        "INSERT INTO certificate_renew_history (
            department_id, certificate_id, name, document, expiry_date, number_of_employees, created_by, updated_by
        ) VALUES (
            $oldDeptId, $id, '$oldNameEsc', '$oldDocEsc', $oldExpirySql, $oldEmployees, $userId, $userId
        )"
    );

    // Update certificate with renewed details and set status to Approved (1)
    $newNameEsc = db_escape($newName);
    $newDocEsc = db_escape($newDoc);
    $newDocNameEsc = db_escape($newDocName);
    $newDocTypeEsc = db_escape($newDocType);
    $newExpiryEsc = db_escape($newExpiry);
    $activeStatus = certificate_status_active();

    db_query(
        "UPDATE certificates SET
            name = '$newNameEsc',
            document = '$newDocEsc',
            document_name = '$newDocNameEsc',
            document_type = '$newDocTypeEsc',
            expiry_date = '$newExpiryEsc',
            number_of_employees = $newEmployees,
            status = $activeStatus,
            applied_at = NULL,
            apply_token = NULL,
            update_by = $userId
         WHERE id = $id"
    );

    echo json_encode([
        'status' => true,
        'message' => 'Certificate renewed successfully.',
    ]);
    exit;
}

if ($action === 'delete') {
    require_permission_json('certificate', 'delete');
    $id = (int) ($_POST['id'] ?? 0);
    $certificate = certificate_find($id);

    if ($id <= 0 || !$certificate) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($certificate);

    db_query('DELETE FROM certificates WHERE id = ' . $id);
    certificate_delete_document($certificate['document'] ?? '');

    echo json_encode([
        'status' => true,
        'message' => 'Certificate deleted successfully.',
    ]);
    exit;
}

if ($action === 'approve') {
    require_permission_json('certificate', 'status');

    $id = (int) ($_POST['id'] ?? 0);
    $certificate = certificate_find($id);

    if ($id <= 0 || !$certificate) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($certificate);

    $currentStatus = certificate_normalize_status($certificate['status'] ?? 0);
    if ($currentStatus !== certificate_status_pending()) {
        echo json_encode([
            'status' => false,
            'message' => 'Only pending certificates can be approved.',
        ]);
        exit;
    }

    $activeStatus = certificate_status_active();
    db_query("UPDATE certificates SET status = $activeStatus, update_by = $userId, updated_at = CURRENT_TIMESTAMP WHERE id = $id");

    echo json_encode([
        'status' => true,
        'message' => 'Certificate approved successfully.',
    ]);
    exit;
}

if ($action === 'status') {
    require_permission_json('certificate', 'status');

    $id = (int) ($_POST['id'] ?? 0);
    $status = certificate_normalize_status($_POST['status'] ?? certificate_status_pending());
    $certificate = certificate_find($id);

    if ($id <= 0 || !$certificate) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($certificate);

    $currentStatus = certificate_normalize_status($certificate['status'] ?? 0);
    if ($currentStatus === certificate_status_pending()) {
        echo json_encode([
            'status' => false,
            'message' => 'Pending certificates must be approved first.',
        ]);
        exit;
    }

    if ($status === certificate_status_pending()) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate cannot be moved back to pending.',
        ]);
        exit;
    }

    db_query("UPDATE certificates SET status = $status, update_by = $userId, updated_at = CURRENT_TIMESTAMP WHERE id = $id");

    if ($status === certificate_status_active()) {
        $message = 'Certificate activated successfully.';
    } elseif ($status === certificate_status_inactive()) {
        $message = 'Certificate deactivated successfully.';
    } else {
        $message = 'Certificate marked as pending.';
    }

    echo json_encode([
        'status' => true,
        'message' => $message,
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
$departmentId = access_is_admin()
    ? (int) ($_POST['department_id'] ?? 0)
    : (int) (access_current_profile()['department_id'] ?? 0);
$name = ucwords(trim($_POST['name'] ?? ''));
$certificateDate = certificate_parse_date($_POST['certificate_date'] ?? '');
$expiryDate = certificate_parse_date($_POST['expiry_date'] ?? '');
$employeesRaw = trim((string) ($_POST['number_of_employees'] ?? ''));
$isUpdate = $id > 0;

if ($isUpdate) {
    require_permission_json('certificate', 'edit');
} else {
    require_permission_json('certificate', 'add');
}

if ($departmentId <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select department.',
    ]);
    exit;
}

access_require_department_json($departmentId);

$department = db_row('SELECT id, status FROM departments WHERE id = ' . $departmentId . ' LIMIT 1');
if (!$department) {
    echo json_encode([
        'status' => false,
        'message' => 'Selected department was not found.',
    ]);
    exit;
}

if ($name === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter certificate name.',
    ]);
    exit;
}

if (strlen($name) > 150) {
    echo json_encode([
        'status' => false,
        'message' => 'Certificate name is too long.',
    ]);
    exit;
}

if ($certificateDate === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please select date.',
    ]);
    exit;
}

if ($certificateDate === false) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select a valid date.',
    ]);
    exit;
}

if ($expiryDate === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please select expiry date.',
    ]);
    exit;
}

if ($expiryDate === false) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select a valid expiry date.',
    ]);
    exit;
}

if ($expiryDate < $certificateDate) {
    echo json_encode([
        'status' => false,
        'message' => 'Expiry date cannot be earlier than date.',
    ]);
    exit;
}

if ($employeesRaw === '' || !ctype_digit($employeesRaw) || strlen($employeesRaw) > 9) {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter number of employees (numbers only).',
    ]);
    exit;
}
$numberOfEmployees = (int) $employeesRaw;

$existing = null;
if ($isUpdate) {
    $existing = certificate_find($id);
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Certificate not found.',
        ]);
        exit;
    }

    access_require_certificate_json($existing);

    if ((int) $department['status'] !== 1 && (int) $existing['department_id'] !== $departmentId) {
        echo json_encode([
            'status' => false,
            'message' => 'Please select an active department.',
        ]);
        exit;
    }
} elseif ((int) $department['status'] !== 1) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select an active department.',
    ]);
    exit;
}

$uploadResult = certificate_save_document($_FILES['document'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
if (!$uploadResult['ok']) {
    echo json_encode([
        'status' => false,
        'message' => $uploadResult['message'],
    ]);
    exit;
}

$newDocument = (string) ($uploadResult['filename'] ?? '');
$isRenewal = $isUpdate && certificate_normalize_status($existing['status'] ?? 0) === certificate_status_applying();
if ((!$isUpdate || $isRenewal) && $newDocument === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please upload a document.',
    ]);
    exit;
}

$document = $newDocument !== '' ? $newDocument : (string) ($existing['document'] ?? '');
$documentName = $newDocument !== '' ? (string) ($uploadResult['original_name'] ?? '') : (string) ($existing['document_name'] ?? '');
$documentType = $newDocument !== '' ? (string) ($uploadResult['type'] ?? '') : (string) ($existing['document_type'] ?? '');

if ($document === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please upload a document.',
    ]);
    exit;
}

$nameEsc = db_escape($name);
$dateEsc = db_escape($certificateDate);
$expiryEsc = db_escape($expiryDate);
$documentEsc = db_escape($document);
$documentNameEsc = db_escape($documentName);
$documentTypeEsc = db_escape($documentType);

if ($isUpdate) {
    db_query(
        "UPDATE certificates SET
            department_id = $departmentId,
            name = '$nameEsc',
            certificate_date = '$dateEsc',
            expiry_date = '$expiryEsc',
            number_of_employees = $numberOfEmployees,
            document = '$documentEsc',
            document_name = '$documentNameEsc',
            document_type = '$documentTypeEsc',
            update_by = $userId,
            updated_at = CURRENT_TIMESTAMP
         WHERE id = $id"
    );

    if ($newDocument !== '' && !empty($existing['document']) && $existing['document'] !== $newDocument) {
        certificate_delete_document($existing['document']);
    }

    echo json_encode([
        'status' => true,
        'message' => 'Certificate updated successfully.',
    ]);
    exit;
}

db_query(
    "INSERT INTO certificates (
        department_id, name, certificate_date, expiry_date, number_of_employees, document, document_name, document_type, status, create_by, update_by
    ) VALUES (
        $departmentId, '$nameEsc', '$dateEsc', '$expiryEsc', $numberOfEmployees, '$documentEsc', '$documentNameEsc', '$documentTypeEsc', 0, $userId, $userId
    )"
);

if (db_insert_id() <= 0) {
    if ($newDocument !== '') {
        certificate_delete_document($newDocument);
    }

    echo json_encode([
        'status' => false,
        'message' => 'Unable to save certificate.',
    ]);
    exit;
}

echo json_encode([
    'status' => true,
    'message' => 'Certificate created successfully.',
]);
