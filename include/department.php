<?php

function department_ensure_table()
{
    static $ready = false;

    if ($ready) {
        return;
    }

    db_query(
        "CREATE TABLE IF NOT EXISTS departments (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) DEFAULT NULL,
            status TINYINT(4) DEFAULT 1,
            create_by INT(11) DEFAULT 0,
            update_by INT(11) DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $ready = true;
}

function department_current_user_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}
