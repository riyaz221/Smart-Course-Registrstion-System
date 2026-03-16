<?php

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('SCRS_DB_HOST') ?: '127.0.0.1';
        $port = getenv('SCRS_DB_PORT') ?: '3306';
        $database = getenv('SCRS_DB_NAME') ?: 'smart_course_registration_system';
        $username = getenv('SCRS_DB_USER') ?: 'root';
        $password = getenv('SCRS_DB_PASSWORD') ?: '';

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException(
                sprintf('Database connection failed for "%s". %s', $database, $exception->getMessage()),
                0,
                $exception
            );
        }

        return self::$connection;
    }
}
