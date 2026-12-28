<?php

require_once dirname(__DIR__) . '/config/dbqry.php';

function company_setting_upload_dir()
{
    return dirname(__DIR__) . '/upload/company';
}

function company_setting_logo_url($logo)
{
    global $base_url;

    $logo = trim((string) $logo);
    if ($logo === '') {
        return '';
    }

    $fullPath = company_setting_upload_dir() . '/' . $logo;
    if (!is_file($fullPath)) {
        return '';
    }

    return $base_url . 'upload/company/' . rawurlencode($logo);
}

function company_setting_ensure_schema()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    db_query(
        "CREATE TABLE IF NOT EXISTS company_settings (
            id INT(11) NOT NULL AUTO_INCREMENT,
            project_name VARCHAR(150) DEFAULT '',
            phone_number VARCHAR(30) DEFAULT '',
            logo VARCHAR(255) DEFAULT '',
            expire_reminder_days INT(11) DEFAULT 0,
            smtp_host VARCHAR(150) DEFAULT '',
            smtp_port INT(11) DEFAULT 587,
            smtp_username VARCHAR(150) DEFAULT '',
            smtp_password VARCHAR(255) DEFAULT '',
            smtp_encryption VARCHAR(20) DEFAULT 'tls',
            mail_from_address VARCHAR(150) DEFAULT '',
            mail_from_name VARCHAR(150) DEFAULT '',
            updated_by INT(11) DEFAULT 0,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $extraCols = [
        'smtp_host' => "VARCHAR(150) DEFAULT ''",
        'smtp_port' => 'INT(11) DEFAULT 587',
        'smtp_username' => "VARCHAR(150) DEFAULT ''",
        'smtp_password' => "VARCHAR(255) DEFAULT ''",
        'smtp_encryption' => "VARCHAR(20) DEFAULT 'tls'",
        'mail_from_address' => "VARCHAR(150) DEFAULT ''",
        'mail_from_name' => "VARCHAR(150) DEFAULT ''",
    ];
    foreach ($extraCols as $col => $def) {
        $colCheck = db_row("SHOW COLUMNS FROM company_settings LIKE '$col'");
        if (!$colCheck) {
            db_query("ALTER TABLE company_settings ADD COLUMN $col $def");
        }
    }

    $uploadDir = company_setting_upload_dir();
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ready = true;
}

function company_setting_get()
{
    company_setting_ensure_schema();
    $row = db_row('SELECT * FROM company_settings WHERE id = 1 LIMIT 1');

    if (!$row) {
        return [
            'id' => 1,
            'project_name' => '',
            'phone_number' => '',
            'logo' => '',
            'expire_reminder_days' => 0,
            'smtp_host' => '',
            'smtp_port' => 587,
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_encryption' => 'tls',
            'mail_from_address' => '',
            'mail_from_name' => '',
        ];
    }

    return $row;
}

function company_setting_active_logo_url()
{
    global $base_url;

    $setting = company_setting_get();
    $logoUrl = company_setting_logo_url($setting['logo'] ?? '');
    if ($logoUrl !== '') {
        return $logoUrl;
    }

    return $base_url . 'assets/images/fishfa_rubber.png';
}

function company_setting_active_project_name()
{
    $setting = company_setting_get();
    $name = trim((string) ($setting['project_name'] ?? ''));

    return $name !== '' ? $name : 'Fishfa Certificate';
}
