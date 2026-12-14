<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
        $port = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');
        $name = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'equipment_inspection');
        $user = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
        $pass = getenv('DB_PASS');
        if ($pass === false) {
            $pass = getenv('MYSQLPASSWORD') ?: '';
        }

        try {
            $pdo = new PDO(
                'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4',
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Database connection failed. Please contact the administrator.');
        }
    }
    return $pdo;
}
