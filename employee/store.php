<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/employee.php';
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

employee_ensure_schema();
role_ensure_schema();

$action = trim($_POST['action'] ?? 'save');
$userId = employee_current_user_id();

if ($action === 'delete') {
    require_permission_json('employee', 'delete');
    $id = (int) ($_POST['id'] ?? 0);
    $employee = employee_find($id);

    if ($id <= 0 || !$employee) {
        echo json_encode([
            'status' => false,
            'message' => 'Employee not found.',
        ]);
        exit;
    }

    access_require_employee_json($employee);

    if ($id === $userId) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot delete your own account.',
        ]);
        exit;
    }

    $assignedRole = role_find((int) ($employee['role_id'] ?? 0));
    if ($assignedRole && (int) $assignedRole['is_super'] === 1 && !permission_is_super()) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot delete a Super Admin user.',
        ]);
        exit;
    }

    db_query("UPDATE users SET parent_id = 0 WHERE parent_id = $id AND user_type = 'employee'");
    db_query("DELETE FROM users WHERE id = $id AND user_type = 'employee'");
    employee_delete_image($employee['profile_img'] ?? '');

    echo json_encode([
        'status' => true,
        'message' => 'Employee deleted successfully.',
    ]);
    exit;
}

if ($action === 'status') {
    require_permission_json('employee', 'status');

    $id = (int) ($_POST['id'] ?? 0);
    $status = (int) ($_POST['status'] ?? 0) === 1 ? 1 : 0;
    $employee = employee_find($id);

    if ($id <= 0 || !$employee) {
        echo json_encode([
            'status' => false,
            'message' => 'Employee not found.',
        ]);
        exit;
    }

    access_require_employee_json($employee);

    if ($id === $userId && $status === 0) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot deactivate your own account.',
        ]);
        exit;
    }

    $assignedRole = role_find((int) ($employee['role_id'] ?? 0));
    if ($assignedRole && (int) $assignedRole['is_super'] === 1 && !permission_is_super()) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot change status of a Super Admin user.',
        ]);
        exit;
    }

    db_query("UPDATE users SET status = $status, updated_by = $userId, updated_at = CURRENT_TIMESTAMP WHERE id = $id AND user_type = 'employee'");

    echo json_encode([
        'status' => true,
        'message' => $status === 1 ? 'Employee activated successfully.' : 'Employee deactivated successfully.',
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
$roleId = (int) ($_POST['role_id'] ?? 0);
$parentId = access_is_admin()
    ? (int) ($_POST['parent_id'] ?? 0)
    : access_current_user_id();
$name = ucwords(trim($_POST['name'] ?? ''));
$email = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$mobileNo = trim($_POST['mobile_no'] ?? '');
$address = trim($_POST['address'] ?? '');
$isUpdate = $id > 0;

if (access_is_department_head()) {
    if ($isUpdate && $id === access_current_user_id()) {
        $roleId = (int) (access_current_profile()['role_id'] ?? 0);
    } else {
        $roleId = (int) (employee_named_role(['Employee'])['id'] ?? 0);
        if ($roleId <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'Employee role is not available. Please contact admin.',
            ]);
            exit;
        }
    }
}

if ($isUpdate) {
    require_permission_json('employee', 'edit');
} else {
    require_permission_json('employee', 'add');
    if (access_sees_own_data_only()) {
        echo json_encode([
            'status' => false,
            'message' => 'You can access only your own records.',
        ]);
        exit;
    }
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

if ($roleId <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select role.',
    ]);
    exit;
}

$role = role_find($roleId);
if (!$role) {
    echo json_encode([
        'status' => false,
        'message' => 'Selected role was not found.',
    ]);
    exit;
}

if ((int) $role['is_super'] === 1 && !permission_is_super()) {
    echo json_encode([
        'status' => false,
        'message' => 'You cannot assign the Super Admin role.',
    ]);
    exit;
}

if ($name === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter employee name.',
    ]);
    exit;
}

if (strlen($name) > 100) {
    echo json_encode([
        'status' => false,
        'message' => 'Employee name is too long.',
    ]);
    exit;
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter a valid email.',
    ]);
    exit;
}

if (strlen($email) > 100) {
    echo json_encode([
        'status' => false,
        'message' => 'Email is too long.',
    ]);
    exit;
}

if ($username === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter username.',
    ]);
    exit;
}

if (!preg_match('/^[A-Za-z0-9._]{3,100}$/', $username)) {
    echo json_encode([
        'status' => false,
        'message' => 'Username must be 3-100 characters and use letters, numbers, dot, or underscore.',
    ]);
    exit;
}

if (!$isUpdate && $password === '') {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter password.',
    ]);
    exit;
}

if ($password !== '' && strlen($password) < 6) {
    echo json_encode([
        'status' => false,
        'message' => 'Password must be at least 6 characters.',
    ]);
    exit;
}

if ($password !== '' && !employee_password_is_valid($password)) {
    echo json_encode([
        'status' => false,
        'message' => employee_password_format_message(),
    ]);
    exit;
}

if (strlen($mobileNo) > 50) {
    echo json_encode([
        'status' => false,
        'message' => 'Mobile number is too long.',
    ]);
    exit;
}

$existing = null;
if ($isUpdate) {
    $existing = employee_find($id);
    if (!$existing) {
        echo json_encode([
            'status' => false,
            'message' => 'Employee not found.',
        ]);
        exit;
    }

    access_require_employee_json($existing);

    $assignedRole = role_find((int) ($existing['role_id'] ?? 0));
    if ($assignedRole && (int) $assignedRole['is_super'] === 1 && !permission_is_super()) {
        echo json_encode([
            'status' => false,
            'message' => 'You cannot edit a Super Admin user.',
        ]);
        exit;
    }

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

if ($isUpdate) {
    if ((int) $role['status'] !== 1 && (int) $existing['role_id'] !== $roleId) {
        echo json_encode([
            'status' => false,
            'message' => 'Please select an active role.',
        ]);
        exit;
    }
} elseif ((int) $role['status'] !== 1) {
    echo json_encode([
        'status' => false,
        'message' => 'Please select an active role.',
    ]);
    exit;
}

if ($isUpdate) {
    if ((int) ($existing['department_id'] ?? 0) === $departmentId) {
        $parentId = (int) ($existing['parent_id'] ?? 0);
    } else {
        $defaultReporting = employee_default_reporting($departmentId, $id);
        $parentId = (int) ($defaultReporting['id'] ?? 0);
    }
} else {
    $defaultReporting = employee_default_reporting($departmentId);
    $parentId = (int) ($defaultReporting['id'] ?? 0);
}

if ($parentId > 0) {
    if ($isUpdate && $parentId === $id) {
        echo json_encode([
            'status' => false,
            'message' => 'Employee cannot report to themselves.',
        ]);
        exit;
    }

    $manager = employee_find($parentId);
    if (!$manager) {
        echo json_encode([
            'status' => false,
            'message' => 'Selected reporting to employee was not found.',
        ]);
        exit;
    }

    $existingParentId = $isUpdate ? (int) ($existing['parent_id'] ?? 0) : 0;
    if ((int) $manager['status'] !== 1 && $existingParentId !== $parentId) {
        echo json_encode([
            'status' => false,
            'message' => 'Please select an active employee for reporting to.',
        ]);
        exit;
    }

    if ($isUpdate && employee_creates_cycle($id, $parentId)) {
        echo json_encode([
            'status' => false,
            'message' => 'Selected reporting to employee is not valid.',
        ]);
        exit;
    }
}

$usernameEsc = db_escape($username);
$emailEsc = db_escape($email);
$excludeId = $isUpdate ? $id : 0;

if (employee_username_taken($username, $excludeId)) {
    echo json_encode([
        'status' => false,
        'message' => 'Username already exists.',
    ]);
    exit;
}

if (employee_email_taken($email, $excludeId)) {
    echo json_encode([
        'status' => false,
        'message' => 'Email already exists.',
    ]);
    exit;
}

$uploadResult = employee_save_profile_image($_FILES['profile_img'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
if (!$uploadResult['ok']) {
    echo json_encode([
        'status' => false,
        'message' => $uploadResult['message'],
    ]);
    exit;
}

$newImage = (string) ($uploadResult['filename'] ?? '');
$profileImg = $newImage !== '' ? $newImage : (string) ($existing['profile_img'] ?? '');

$nameEsc = db_escape($name);
$mobileEsc = db_escape($mobileNo);
$addressEsc = db_escape($address);
$profileEsc = db_escape($profileImg);
$profileSql = $profileImg !== '' ? "'$profileEsc'" : 'NULL';

if ($isUpdate) {
    $passwordSql = '';
    if ($password !== '') {
        $passwordHash = db_escape(password_hash($password, PASSWORD_DEFAULT));
        $passwordSql = ", password = '$passwordHash'";
    }

    $updateResult = employee_save_query(
        "UPDATE users SET
            role_id = $roleId,
            department_id = $departmentId,
            parent_id = $parentId,
            name = '$nameEsc',
            username = '$usernameEsc',
            email = '$emailEsc',
            mobile_no = '$mobileEsc',
            address = '$addressEsc',
            profile_img = $profileSql,
            user_type = 'employee',
            updated_by = $userId,
            updated_at = CURRENT_TIMESTAMP
            $passwordSql
         WHERE id = $id AND user_type = 'employee'"
    );

    if (!$updateResult['ok']) {
        echo json_encode([
            'status' => false,
            'message' => $updateResult['duplicate'] === 'email' ? 'Email already exists.' : 'Username already exists.',
        ]);
        exit;
    }

    if ($newImage !== '' && !empty($existing['profile_img']) && $existing['profile_img'] !== $newImage) {
        employee_delete_image($existing['profile_img']);
    }

    echo json_encode([
        'status' => true,
        'message' => 'Employee updated successfully.',
    ]);
    exit;
}

$passwordHash = db_escape(password_hash($password, PASSWORD_DEFAULT));

$insertResult = employee_save_query(
    "INSERT INTO users (
        role_id, department_id, parent_id, name, username, email, password, mobile_no, address, user_type, profile_img, status, created_by, updated_by
    ) VALUES (
        $roleId, $departmentId, $parentId, '$nameEsc', '$usernameEsc', '$emailEsc', '$passwordHash', '$mobileEsc', '$addressEsc', 'employee', $profileSql, 1, $userId, $userId
    )"
);

if (!$insertResult['ok']) {
    if ($newImage !== '') {
        employee_delete_image($newImage);
    }

    echo json_encode([
        'status' => false,
        'message' => $insertResult['duplicate'] === 'email' ? 'Email already exists.' : 'Username already exists.',
    ]);
    exit;
}

if (db_insert_id() <= 0) {
    if ($newImage !== '') {
        employee_delete_image($newImage);
    }

    echo json_encode([
        'status' => false,
        'message' => 'Unable to save employee.',
    ]);
    exit;
}

echo json_encode([
    'status' => true,
    'message' => 'Employee created successfully.',
]);
