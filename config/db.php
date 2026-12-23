<?php
// WAMP defaults: user "root" with an empty password. Change here if yours differ.
date_default_timezone_set('Africa/Addis_Ababa');

// PDO is PHP's way of talking to MySQL. Call db() anywhere to get the one connection.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . (getenv('DB_HOST') ?: 'localhost') . ';dbname=expert_barber_db;charset=utf8mb4',
                getenv('DB_USER') ?: 'root',
                getenv('DB_PASS') ?: '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec("SET time_zone = '+03:00'");
        } catch (PDOException $e) {
            error_log($e->getMessage());
            exit('The system is unavailable. Please try again later.');
        }
    }
    return $pdo;
}
