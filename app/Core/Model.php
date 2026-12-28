<?php
declare(strict_types=1);

namespace App\Core;

use Database;
use PDO;

/**
 * Base Model cung cấp PDO singleton, helper chống IDOR và ép kiểu số DECIMAL (DATABASE_DESIGN §1.1).
 */
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::connection();
    }

    /**
     * Helper chống IDOR bắt buộc cho các bảng sở hữu bởi User.
     */
    protected function findOwnedById(string $table, int $id, int $userId): ?array
    {
        $allowedTables = [
            'user_consents',
            'daily_logs',
            'meal_presets',
            'custom_meals',
            'weekly_plans',
            'contributions',
        ];

        if (!in_array($table, $allowedTables, true)) {
            throw new \InvalidArgumentException("Table not allowed in findOwnedById: {$table}");
        }

        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Ép kiểu rõ ràng các cột DECIMAL -> float và INT -> int từ PDO trước khi xuất JSON sang JS.
     */
    protected function castNumericFields(array $row, array $floatCols = [], array $intCols = []): array
    {
        foreach ($floatCols as $col) {
            if (array_key_exists($col, $row) && $row[$col] !== null) {
                $row[$col] = (float)$row[$col];
            }
        }
        foreach ($intCols as $col) {
            if (array_key_exists($col, $row) && $row[$col] !== null) {
                $row[$col] = (int)$row[$col];
            }
        }
        return $row;
    }
}
