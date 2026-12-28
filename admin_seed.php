<?php
require_once __DIR__ . '/config/dbqry.php';

header('Content-Type: text/plain; charset=utf-8');

$adminUsername = 'admin';
$adminPassword = 'Admin@123';
$adminEmail = 'admin@gmail.com';
$adminName = 'Admin';

// The app treats the is_super role as the admin role and always names it 'Super Admin'
$role = db_row(
    "SELECT id FROM roles
     WHERE is_super = 1 OR LOWER(name) IN ('admin', 'super admin')
     ORDER BY is_super DESC, id ASC
     LIMIT 1"
);

if ($role) {
    $roleId = (int) $role['id'];
    echo "Admin role already exists (id: $roleId)." . PHP_EOL;
} else {
    db_query("INSERT INTO roles (name, is_super, status, create_by, update_by) VALUES ('Super Admin', 1, 1, 0, 0)");
    $roleId = (int) db_insert_id();
    echo "Admin role created (id: $roleId)." . PHP_EOL;
}

$usernameEsc = db_escape($adminUsername);
$emailEsc = db_escape($adminEmail);

$user = db_row("SELECT id FROM users WHERE username = '$usernameEsc' OR email = '$emailEsc' LIMIT 1");

if ($user) {
    echo "Admin user already exists (id: {$user['id']}). Nothing added." . PHP_EOL;
    exit;
}

$nameEsc = db_escape($adminName);
$passwordEsc = db_escape(password_hash($adminPassword, PASSWORD_DEFAULT));

db_query(
    "INSERT INTO users (role_id, name, username, email, password, user_type, status, created_by)
     VALUES ($roleId, '$nameEsc', '$usernameEsc', '$emailEsc', '$passwordEsc', 'admin', 1, 0)"
);
$userId = (int) db_insert_id();

echo "Admin user created (id: $userId, role_id: $roleId)." . PHP_EOL;
