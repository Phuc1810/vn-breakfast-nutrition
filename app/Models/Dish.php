<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Truy vấn kho món sáng, tùy biến (+/-) và quy tắc Smart Swap.
 * Ép kiểu tường minh DECIMAL -> float, INT -> int, TINYINT(1) -> bool và giải mã JSON.
 */
final class Dish extends Model
{
    private const array DISH_FLOAT_COLS = [
        'kcal',
        'carb_g',
        'protein_g',
        'fat_g',
        'free_sugar_g',
    ];

    private const array DISH_INT_COLS = [
        'id',
        'serving_weight_g',
        'sodium_mg',
        'prep_minutes',
        'version',
        'allergen_verified_by',
    ];

    private const array MODIFIER_FLOAT_COLS = [
        'delta_kcal',
        'delta_carb_g',
        'delta_protein_g',
        'delta_fat_g',
        'delta_free_sugar_g',
    ];

    private const array MODIFIER_INT_COLS = [
        'id',
        'dish_id',
        'delta_sodium_mg',
    ];

    private const array SWAP_INT_COLS = [
        'id',
        'source_dish_id',
        'target_dish_id',
        'target_modifier_id',
        'priority',
    ];

    /**
     * Nạp toàn bộ danh mục công khai cho GET /api/dishes.
     *
     * @return array{dishes: array<int, array<string, mixed>>, smart_swaps: array<int, array<string, mixed>>}
     */
    public function getPublishedCatalog(): array
    {
        $dishStmt = $this->db->query("SELECT * FROM dishes WHERE status = 'published' ORDER BY id ASC");
        $rawDishes = $dishStmt ? $dishStmt->fetchAll() : [];

        if ($rawDishes === []) {
            return [
                'dishes'      => [],
                'smart_swaps' => [],
            ];
        }

        $dishes = [];
        $publishedIds = [];
        foreach ($rawDishes as $row) {
            $normalized = $this->normalizeDishRow($row);
            $dishes[] = $normalized;
            $publishedIds[] = (int)$normalized['id'];
        }
        $publishedSet = array_flip($publishedIds);

        // Nạp dish_modifiers (status = 'active') thuộc các món published
        [$modPlaceholders, $modParams] = $this->buildInParams($publishedIds, 'md');
        $modSql = "SELECT * FROM dish_modifiers WHERE status = 'active' AND dish_id IN ({$modPlaceholders}) ORDER BY dish_id ASC, id ASC";
        $modStmt = $this->db->prepare($modSql);
        $modStmt->execute($modParams);

        $modifiersByDish = [];
        $activeModSet = [];
        foreach ($modStmt->fetchAll() as $modRow) {
            $mod = $this->normalizeModifierRow($modRow);
            $modifiersByDish[$mod['dish_id']][] = $mod;
            $activeModSet[$mod['id']] = true;
        }

        foreach ($dishes as &$dish) {
            $dish['modifiers'] = $modifiersByDish[$dish['id']] ?? [];
        }
        unset($dish);

        // Nạp smart_swaps (status = 'active') thuộc các món published và có đích hợp lệ
        [$swapPlaceholders, $swapParams] = $this->buildInParams($publishedIds, 'sd');
        $swapSql = "SELECT * FROM smart_swaps WHERE status = 'active' AND source_dish_id IN ({$swapPlaceholders}) ORDER BY priority ASC, id ASC";
        $swapStmt = $this->db->prepare($swapSql);
        $swapStmt->execute($swapParams);

        $smartSwaps = [];
        foreach ($swapStmt->fetchAll() as $swapRow) {
            $swap = $this->normalizeSwapRow($swapRow);
            if ($swap['target_dish_id'] !== null && !isset($publishedSet[$swap['target_dish_id']])) {
                continue;
            }
            if ($swap['target_modifier_id'] !== null && !isset($activeModSet[$swap['target_modifier_id']])) {
                continue;
            }
            $smartSwaps[] = $swap;
        }

        return [
            'dishes'      => $dishes,
            'smart_swaps' => $smartSwaps,
        ];
    }

    /**
     * Lấy danh sách món tiêu biểu SSR cho Trang chủ (đã ép kiểu chuẩn & gắn image_src).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeatured(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = $this->db->prepare("SELECT * FROM dishes WHERE status = 'published' ORDER BY id ASC LIMIT :lim");
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        $dishes = [];
        foreach ($stmt->fetchAll() as $row) {
            $dishes[] = $this->normalizeDishRow($row);
        }
        return $dishes;
    }

    /**
     * Tìm món công khai theo slug kèm danh sách dish_modifiers đang active (trang SEO /menus/{slug}).
     *
     * @return array<string, mixed>|null
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }

        $stmt = $this->db->prepare("SELECT * FROM dishes WHERE slug = :slug AND status = 'published' LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $dish = $this->normalizeDishRow($row);

        $modStmt = $this->db->prepare(
            "SELECT * FROM dish_modifiers WHERE dish_id = :did AND status = 'active' ORDER BY id ASC"
        );
        $modStmt->execute([':did' => $dish['id']]);

        $modifiers = [];
        foreach ($modStmt->fetchAll() as $modRow) {
            $modifiers[] = $this->normalizeModifierRow($modRow);
        }
        $dish['modifiers'] = $modifiers;

        return $dish;
    }

    /**
     * Lấy tối đa 3 món công khai cùng danh mục để liên kết nội bộ SEO trên /menus/{slug}.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRelatedByCategory(string $category, int $excludeId, int $limit = 3): array
    {
        $limit = max(1, min(6, $limit));
        $stmt = $this->db->prepare(
            "SELECT * FROM dishes
             WHERE status = 'published' AND category = :cat AND id <> :ex_id
             ORDER BY id ASC
             LIMIT :lim"
        );
        $stmt->bindValue(':cat', $category, \PDO::PARAM_STR);
        $stmt->bindValue(':ex_id', $excludeId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = $this->normalizeDishRow($row);
        }
        return $out;
    }

    /**
     * Nạp món theo danh sách ID (kèm modifier & món đích của Smart Swap) phục vụ POST /api/analyze.
     *
     * @param array<int, int> $dishIds
     * @return array{
     *     dishes_by_id: array<int, array<string, mixed>>,
     *     modifiers_by_id: array<int, array<string, mixed>>,
     *     swaps: array<int, array<string, mixed>>
     * }
     */
    public function findByIdsWithModifiers(array $dishIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $dishIds),
            static fn(int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [
                'dishes_by_id'    => [],
                'modifiers_by_id' => [],
                'swaps'           => [],
            ];
        }

        [$dishPlaceholders, $dishParams] = $this->buildInParams($ids, 'd');
        $dishStmt = $this->db->prepare("SELECT * FROM dishes WHERE id IN ({$dishPlaceholders}) ORDER BY id ASC");
        $dishStmt->execute($dishParams);

        $dishesById = [];
        foreach ($dishStmt->fetchAll() as $row) {
            $norm = $this->normalizeDishRow($row);
            $dishesById[$norm['id']] = $norm;
        }

        if ($dishesById === []) {
            return [
                'dishes_by_id'    => [],
                'modifiers_by_id' => [],
                'swaps'           => [],
            ];
        }

        $foundIds = array_keys($dishesById);

        // Nạp smart_swaps active cho các món nguồn trước để biết có cần nạp thêm target_dish_id không
        [$swapPlaceholders, $swapParams] = $this->buildInParams($foundIds, 'sw');
        $swapStmt = $this->db->prepare("SELECT * FROM smart_swaps WHERE status = 'active' AND source_dish_id IN ({$swapPlaceholders}) ORDER BY priority ASC, id ASC");
        $swapStmt->execute($swapParams);

        $swaps = [];
        $extraTargetDishIds = [];
        foreach ($swapStmt->fetchAll() as $swapRow) {
            $swap = $this->normalizeSwapRow($swapRow);
            $swaps[] = $swap;
            if ($swap['target_dish_id'] !== null && !isset($dishesById[$swap['target_dish_id']])) {
                $extraTargetDishIds[] = $swap['target_dish_id'];
            }
        }

        // Nạp thêm các món đích của Smart Swap (để SmartSwapService mô phỏng & kiểm tra đủ 4 điều kiện)
        $extraTargetDishIds = array_values(array_unique($extraTargetDishIds));
        if ($extraTargetDishIds !== []) {
            [$extraPlaceholders, $extraParams] = $this->buildInParams($extraTargetDishIds, 'td');
            $extraStmt = $this->db->prepare("SELECT * FROM dishes WHERE id IN ({$extraPlaceholders}) AND status = 'published'");
            $extraStmt->execute($extraParams);
            foreach ($extraStmt->fetchAll() as $row) {
                $norm = $this->normalizeDishRow($row);
                $dishesById[$norm['id']] = $norm;
            }
        }

        // Nạp toàn bộ modifiers của tất cả món liên quan (giữ cả archived để NutritionService nhận diện)
        $allDishIds = array_keys($dishesById);
        [$modPlaceholders, $modParams] = $this->buildInParams($allDishIds, 'm');
        $modStmt = $this->db->prepare("SELECT * FROM dish_modifiers WHERE dish_id IN ({$modPlaceholders}) ORDER BY dish_id ASC, id ASC");
        $modStmt->execute($modParams);

        $modifiersById = [];
        foreach ($modStmt->fetchAll() as $modRow) {
            $mod = $this->normalizeModifierRow($modRow);
            $modifiersById[$mod['id']] = $mod;
            $dishesById[$mod['dish_id']]['modifiers'][] = $mod;
        }

        foreach ($dishesById as &$dish) {
            if (!isset($dish['modifiers'])) {
                $dish['modifiers'] = [];
            }
        }
        unset($dish);

        return [
            'dishes_by_id'    => $dishesById,
            'modifiers_by_id' => $modifiersById,
            'swaps'           => $swaps,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeDishRow(array $row): array
    {
        $row = $this->castNumericFields($row, self::DISH_FLOAT_COLS, self::DISH_INT_COLS);
        $row['allergen_verified'] = (bool)(int)($row['allergen_verified'] ?? 0);
        $row['tags_json'] = $this->decodeJsonArray($row['tags_json'] ?? null);
        $row['allergens_json'] = $this->decodeJsonArray($row['allergens_json'] ?? null);
        $row['caution_conditions_json'] = $this->decodeJsonArray($row['caution_conditions_json'] ?? null);
        $row['image_src'] = dishImageUrl(isset($row['image_url']) ? (string)$row['image_url'] : null);
        return $row;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeModifierRow(array $row): array
    {
        $row = $this->castNumericFields($row, self::MODIFIER_FLOAT_COLS, self::MODIFIER_INT_COLS);
        $row['is_exclusive'] = (bool)(int)($row['is_exclusive'] ?? 0);
        $row['is_healthy_tip'] = (bool)(int)($row['is_healthy_tip'] ?? 0);
        $row['add_allergens_json'] = $this->decodeJsonArray($row['add_allergens_json'] ?? null);
        $row['remove_conditions_json'] = $this->decodeJsonArray($row['remove_conditions_json'] ?? null);
        return $row;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeSwapRow(array $row): array
    {
        return $this->castNumericFields($row, [], self::SWAP_INT_COLS);
    }

    /**
     * @return array<int, string>
     */
    private function decodeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }
        return [];
    }

    /**
     * Tạo danh sách named placeholders duy nhất (tương thích PDO EMULATE_PREPARES = false).
     *
     * @param array<int, int> $ids
     * @return array{0: string, 1: array<string, int>}
     */
    private function buildInParams(array $ids, string $prefix): array
    {
        $placeholders = [];
        $params = [];
        foreach (array_values($ids) as $idx => $id) {
            $key = ':' . $prefix . '_' . $idx;
            $placeholders[] = $key;
            $params[$key] = $id;
        }
        return [implode(', ', $placeholders), $params];
    }
}
