<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Quản lý phiên bản bộ dữ liệu món sáng (bảng dataset_meta singleton id = 1).
 */
final class DatasetMeta extends Model
{
    /**
     * @return array{dataset_version: int, updated_at: ?string}
     */
    public function getCurrent(): array
    {
        $stmt = $this->db->query('SELECT dataset_version, updated_at FROM dataset_meta WHERE id = 1 LIMIT 1');
        $row = $stmt ? $stmt->fetch() : false;

        if (!is_array($row)) {
            return [
                'dataset_version' => 1,
                'updated_at'      => null,
            ];
        }

        return [
            'dataset_version' => (int)($row['dataset_version'] ?? 1),
            'updated_at'      => isset($row['updated_at']) ? (string)$row['updated_at'] : null,
        ];
    }
}
