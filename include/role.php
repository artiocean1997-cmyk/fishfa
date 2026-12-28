<?php

require_once __DIR__ . '/permission.php';

function role_ensure_schema()
{
    permission_ensure_schema();
}

function role_current_user_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function role_find($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }

    return db_row("SELECT id, name, is_super, status FROM roles WHERE id = $id LIMIT 1");
}

function role_name_taken($name, $excludeId = 0)
{
    $nameEsc = db_escape(strtolower(trim((string) $name)));
    $sql = "SELECT id FROM roles WHERE LOWER(name) = '$nameEsc'";
    if ((int) $excludeId > 0) {
        $sql .= ' AND id != ' . (int) $excludeId;
    }
    $sql .= ' LIMIT 1';

    return (bool) db_row($sql);
}

function role_active_list()
{
    $sql = 'SELECT id, name, is_super FROM roles WHERE status = 1';
    if (!permission_is_super()) {
        $sql .= ' AND is_super = 0';
    }
    $sql .= ' ORDER BY is_super DESC, name ASC';

    return db_rows($sql);
}

function role_assigned_count($roleId)
{
    $roleId = (int) $roleId;
    $row = db_row('SELECT COUNT(*) AS total FROM users WHERE role_id = ' . $roleId);

    return (int) ($row['total'] ?? 0);
}
