<?php
declare(strict_types=1);

/**
 * Khởi tạo kết nối PDO Singleton chuẩn MySQL 8.4 LTS+ (DATABASE_DESIGN.md §1.1)
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function connection(?string $dbNameOverride = null): PDO
    {
        if ($dbNameOverride === null && self::$instance !== null) {
            return self::$instance;
        }

        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $name = $dbNameOverride ?? ($_ENV['DB_NAME'] ?? 'breakfast_nutrition');
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci");
        $pdo->exec("SET time_zone = '+07:00'");
        $pdo->exec("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        if ($dbNameOverride === null) {
            self::$instance = $pdo;
        }
        return $pdo;
    }
}
