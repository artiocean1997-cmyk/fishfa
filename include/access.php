<?php

require_once __DIR__ . '/permission.php';

function access_is_admin()
{
    return permission_is_super();
}

function access_current_profile()
{
    static $profile = false;

    if ($profile !== false) {
        return $profile;
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        $profile = null;
        return $profile;
    }

    $row = db_row(
        "SELECT u.id, u.role_id, u.department_id, u.parent_id, u.user_type, u.status, r.name AS role_name
         FROM users u
         LEFT JOIN roles r ON r.id = u.role_id
         WHERE u.id = $userId
         LIMIT 1"
    );

    $profile = $row ?: null;

    return $profile;
}

function access_current_user_id()
{
    $profile = access_current_profile();
    $userId = (int) ($profile['id'] ?? 0);

    if ($userId > 0) {
        return $userId;
    }

    return (int) ($_SESSION['user_id'] ?? 0);
}

function access_role_is_department_head($roleName)
{
    $name = strtolower(trim((string) $roleName));

    return $name === 'department head' || $name === 'deaprtment head';
}

function access_role_is_employee($roleName)
{
    return strtolower(trim((string) $roleName)) === 'employee';
}

function access_is_regular_employee()
{
    if (access_is_admin() || access_is_department_head()) {
        return false;
    }

    $profile = access_current_profile();
    if (!$profile || (string) ($profile['user_type'] ?? '') !== 'employee') {
        return false;
    }

    return access_role_is_employee($profile['role_name'] ?? '');
}

function access_sees_own_data_only()
{
    return access_is_regular_employee();
}

function access_is_department_head()
{
    if (access_is_admin()) {
        return false;
    }

    $profile = access_current_profile();
    if (!$profile || (string) ($profile['user_type'] ?? '') !== 'employee') {
        return false;
    }

    return access_role_is_department_head($profile['role_name'] ?? '');
}

function access_scope_department_id()
{
    if (access_is_admin()) {
        return 0;
    }

    $profile = access_current_profile();

    return (int) ($profile['department_id'] ?? 0);
}

function access_can_see_department($departmentId)
{
    if (access_is_admin()) {
        return true;
    }

    $scopeId = access_scope_department_id();

    return $scopeId > 0 && (int) $departmentId === $scopeId;
}

function access_sanitize_column($column)
{
    return preg_replace('/[^A-Za-z0-9_.]/', '', (string) $column);
}

function access_department_filter_sql($column)
{
    $column = access_sanitize_column($column);
    if ($column === '') {
        return ' AND 1=0';
    }

    if (access_is_admin()) {
        return '';
    }

    $scopeId = access_scope_department_id();
    if ($scopeId <= 0) {
        return ' AND 1=0';
    }

    return ' AND ' . $column . ' = ' . $scopeId;
}

function access_own_id_filter_sql($column)
{
    $column = access_sanitize_column($column);
    if ($column === '') {
        return ' AND 1=0';
    }

    $userId = access_current_user_id();
    if ($userId <= 0) {
        return ' AND 1=0';
    }

    return ' AND ' . $column . ' = ' . $userId;
}

function access_employee_scope_sql($idColumn, $departmentColumn)
{
    if (access_is_admin()) {
        return '';
    }

    if (access_sees_own_data_only()) {
        return access_own_id_filter_sql($idColumn);
    }

    return access_department_filter_sql($departmentColumn);
}

function access_certificate_scope_sql($createByColumn, $departmentColumn)
{
    if (access_is_admin()) {
        return '';
    }

    if (access_sees_own_data_only()) {
        return access_own_id_filter_sql($createByColumn);
    }

    return access_department_filter_sql($departmentColumn);
}

function access_can_see_employee_record(array $employee)
{
    if (access_is_admin()) {
        return true;
    }

    if (access_sees_own_data_only()) {
        return (int) ($employee['id'] ?? 0) === access_current_user_id();
    }

    return access_can_see_department((int) ($employee['department_id'] ?? 0));
}

function access_can_see_certificate_record(array $certificate)
{
    if (access_is_admin()) {
        return true;
    }

    if (access_sees_own_data_only()) {
        return (int) ($certificate['create_by'] ?? 0) === access_current_user_id();
    }

    return access_can_see_department((int) ($certificate['department_id'] ?? 0));
}

function access_filter_departments(array $departments)
{
    if (access_is_admin()) {
        return $departments;
    }

    $scopeId = access_scope_department_id();
    $filtered = [];

    foreach ($departments as $department) {
        if ((int) ($department['id'] ?? 0) === $scopeId) {
            $filtered[] = $department;
        }
    }

    return $filtered;
}

function access_scoped_departments($includeId = 0)
{
    $includeId = (int) $includeId;
    $departments = db_rows('SELECT id, name FROM departments WHERE status = 1 ORDER BY name ASC');
    $departments = access_filter_departments($departments);
    $ids = [];

    foreach ($departments as $department) {
        $ids[] = (int) $department['id'];
    }

    if ($includeId > 0 && !in_array($includeId, $ids, true) && access_can_see_department($includeId)) {
        $current = db_row('SELECT id, name FROM departments WHERE id = ' . $includeId . ' LIMIT 1');
        if ($current) {
            $departments[] = $current;
        }
    }

    return $departments;
}

function access_deny_scope_json($forList = false)
{
    $message = access_sees_own_data_only()
        ? 'You can access only your own records.'
        : 'You can access only your department records.';

    $payload = [
        'status' => false,
        'message' => $message,
    ];

    if ($forList) {
        $payload['data'] = [];
    }

    echo json_encode($payload);
    exit;
}

function access_deny_department_json($forList = false)
{
    access_deny_scope_json($forList);
}

function access_require_department_json($departmentId, $forList = false)
{
    if (!access_can_see_department($departmentId)) {
        access_deny_scope_json($forList);
    }
}

function access_require_employee_json($employee, $forList = false)
{
    if (!is_array($employee) || !access_can_see_employee_record($employee)) {
        access_deny_scope_json($forList);
    }
}

function access_require_certificate_json($certificate, $forList = false)
{
    if (!is_array($certificate) || !access_can_see_certificate_record($certificate)) {
        access_deny_scope_json($forList);
    }
}
