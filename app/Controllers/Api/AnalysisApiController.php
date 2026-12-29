<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Session;
use App\Models\DatasetMeta;
use App\Models\Dish;
use App\Services\NutritionRules;
use App\Services\NutritionService;
use App\Services\SmartSwapService;
use Database;

/**
 * API Phân tích Khay Bữa Sáng phía Server (POST /api/analyze).
 * Tuyệt đối không nhận dữ liệu hồ sơ sức khỏe / dị ứng từ Client (cam kết Guest 100% cục bộ).
 */
final class AnalysisApiController extends Controller
{
    /** @var array<int, string> */
    private const array FORBIDDEN_HEALTH_KEYS = [
        'profile',
        'health_profile',
        'conditions',
        'allergies',
        'allergen_declared',
        'birth_date',
        'weight_kg',
        'height_cm',
    ];

    public function analyze(): void
    {
        $sessionUserId = isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])
            ? (int)$_SESSION['user_id']
            : null;
        Session::closeEarly();

        $payload = $this->getJsonBody();

        // 1. Hàng rào bảo vệ quyền riêng tư: chặn thẳng 422 nếu Client gửi kèm dữ liệu sức khỏe
        $forbiddenFound = $this->detectForbiddenHealthKeys($payload);
        if ($forbiddenFound !== []) {
            $this->jsonError(
                'PROFILE_PAYLOAD_FORBIDDEN',
                'API /api/analyze không tiếp nhận dữ liệu sức khỏe hoặc dị ứng từ trình duyệt. Dữ liệu sức khỏe của khách luôn được tính cục bộ trên trình duyệt.',
                422,
                ['forbidden_fields' => $forbiddenFound]
            );
            return;
        }

        // 2. Validate cấu trúc danh sách items
        $items = $payload['items'] ?? null;
        if (!is_array($items) || $items === [] || !array_is_list($items)) {
            $this->jsonError(
                'VALIDATION_ERROR',
                'Danh sách món (items) không hợp lệ hoặc đang trống.',
                422,
                ['field' => 'items']
            );
            return;
        }

        if (count($items) > NutritionRules::TRAY_MAX_TOTAL_QTY) {
            $this->jsonError(
                'VALIDATION_ERROR',
                'Số dòng món trong Khay vượt quá giới hạn cho phép (' . NutritionRules::TRAY_MAX_TOTAL_QTY . ').',
                422,
                ['field' => 'items']
            );
            return;
        }

        $normalizedLines = [];
        $requestedDishIds = [];
        $totalUnits = 0;

        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                $this->jsonError('VALIDATION_ERROR', "Phần tử items[{$idx}] không hợp lệ.", 422, ['index' => $idx]);
                return;
            }

            $dishId = $item['dish_id'] ?? null;
            if (!is_int($dishId) && !(is_string($dishId) && ctype_digit($dishId))) {
                $this->jsonError('VALIDATION_ERROR', "dish_id tại items[{$idx}] phải là số nguyên dương.", 422, ['index' => $idx, 'field' => 'dish_id']);
                return;
            }
            $dishId = (int)$dishId;
            if ($dishId <= 0) {
                $this->jsonError('VALIDATION_ERROR', "dish_id tại items[{$idx}] phải lớn hơn 0.", 422, ['index' => $idx, 'field' => 'dish_id']);
                return;
            }

            $qty = $item['qty'] ?? 1;
            if (!is_int($qty) && !(is_string($qty) && ctype_digit($qty))) {
                $this->jsonError('VALIDATION_ERROR', "qty tại items[{$idx}] phải là số nguyên từ 1 đến " . NutritionRules::TRAY_MAX_ITEM_QTY . '.', 422, ['index' => $idx, 'field' => 'qty']);
                return;
            }
            $qty = (int)$qty;
            if ($qty < 1 || $qty > NutritionRules::TRAY_MAX_ITEM_QTY) {
                $this->jsonError('VALIDATION_ERROR', "qty tại items[{$idx}] phải nằm trong khoảng 1.." . NutritionRules::TRAY_MAX_ITEM_QTY . '.', 422, ['index' => $idx, 'field' => 'qty']);
                return;
            }

            $totalUnits += $qty;
            if ($totalUnits > NutritionRules::TRAY_MAX_TOTAL_QTY) {
                $this->jsonError(
                    'VALIDATION_ERROR',
                    'Tổng số đơn vị trong Khay vượt quá giới hạn tối đa ' . NutritionRules::TRAY_MAX_TOTAL_QTY . '.',
                    422,
                    ['field' => 'items', 'max_total_qty' => NutritionRules::TRAY_MAX_TOTAL_QTY]
                );
                return;
            }

            $rawModIds = $item['modifier_ids'] ?? [];
            if (!is_array($rawModIds)) {
                $this->jsonError('VALIDATION_ERROR', "modifier_ids tại items[{$idx}] phải là mảng.", 422, ['index' => $idx, 'field' => 'modifier_ids']);
                return;
            }

            $modIds = [];
            foreach ($rawModIds as $mid) {
                if ((!is_int($mid) && !(is_string($mid) && ctype_digit($mid))) || (int)$mid <= 0) {
                    $this->jsonError('VALIDATION_ERROR', "modifier_ids tại items[{$idx}] chứa mã không hợp lệ.", 422, ['index' => $idx, 'field' => 'modifier_ids']);
                    return;
                }
                $modIds[] = (int)$mid;
            }
            $modIds = array_values(array_unique($modIds));
            sort($modIds);

            $requestedDishIds[] = $dishId;
            $normalizedLines[] = [
                'dish_id'      => $dishId,
                'qty'          => $qty,
                'modifier_ids' => $modIds,
            ];
        }

        // 3. Nạp dữ liệu gốc từ MySQL (không tin số liệu tính sẵn từ Client)
        $dishModel = new Dish();
        $loaded = $dishModel->findByIdsWithModifiers($requestedDishIds);
        $dishesById = $loaded['dishes_by_id'];
        $modifiersById = $loaded['modifiers_by_id'];
        $swaps = $loaded['swaps'];

        $missingIds = [];
        foreach (array_unique($requestedDishIds) as $reqId) {
            if (!isset($dishesById[$reqId])) {
                $missingIds[] = $reqId;
            }
        }
        if ($missingIds !== []) {
            $this->jsonError(
                'UNKNOWN_DISH_ID',
                'Một hoặc nhiều món ăn không tồn tại trong hệ thống.',
                422,
                ['missing_dish_ids' => array_values($missingIds)]
            );
            return;
        }

        // 4. Hồ sơ tính toán phía Server: Guest dùng hồ sơ trung tính; User đã đăng nhập (1B+) lấy từ DB theo session
        $serverProfile = $this->resolveServerProfile($sessionUserId);

        $hydratedTray = [];
        foreach ($normalizedLines as $line) {
            $dish = $dishesById[$line['dish_id']];
            $selectedMods = [];
            foreach ($line['modifier_ids'] as $mid) {
                if (isset($modifiersById[$mid])) {
                    $selectedMods[] = $modifiersById[$mid];
                }
            }
            $hydratedTray[] = [
                'dish'          => $dish,
                'modifiers'     => $selectedMods,
                'all_modifiers' => $dish['modifiers'] ?? [],
                'qty'           => $line['qty'],
            ];
        }

        $meta = (new DatasetMeta())->getCurrent();
        $analysis = NutritionService::analyzeTray($hydratedTray, $serverProfile);
        $suggestedSwaps = SmartSwapService::suggest($normalizedLines, $serverProfile, $swaps, $dishesById, $modifiersById);

        $this->json(true, [
            'dataset_version' => $meta['dataset_version'],
            'rules_version'   => NutritionRules::RULES_VERSION,
            'analysis'        => $analysis,
            'swaps'           => $suggestedSwaps,
        ], 'Phân tích bữa sáng thành công.');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, string>
     */
    private function detectForbiddenHealthKeys(array $payload): array
    {
        $found = [];
        foreach (self::FORBIDDEN_HEALTH_KEYS as $key) {
            if (array_key_exists($key, $payload)) {
                $found[] = $key;
            }
        }
        if (isset($payload['items']) && is_array($payload['items'])) {
            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                foreach (self::FORBIDDEN_HEALTH_KEYS as $key) {
                    if (array_key_exists($key, $item)) {
                        $found[] = 'items.' . $key;
                    }
                }
            }
        }
        return array_values(array_unique($found));
    }

    /**
     * Lấy hồ sơ sức khỏe từ DB theo session user_id (chỉ áp dụng từ Mốc 1B khi User đã đồng ý).
     *
     * @return array<string, mixed>
     */
    private function resolveServerProfile(?int $userId): array
    {
        $neutral = [
            'conditions'        => [],
            'allergies'         => [],
            'allergen_declared' => false,
        ];

        if ($userId === null || !isStageEnabled('1B')) {
            return $neutral;
        }

        $pdo = Database::connection();
        $consentStmt = $pdo->prepare(
            "SELECT action FROM user_consents
             WHERE user_id = :uid AND scope = 'health_data'
             ORDER BY created_at DESC, id DESC
             LIMIT 1"
        );
        $consentStmt->execute([':uid' => $userId]);
        $latestAction = $consentStmt->fetchColumn();
        if ($latestAction !== 'granted') {
            return $neutral;
        }

        $profileStmt = $pdo->prepare('SELECT * FROM health_profiles WHERE user_id = :uid LIMIT 1');
        $profileStmt->execute([':uid' => $userId]);
        $hp = $profileStmt->fetch();
        if (!is_array($hp)) {
            return $neutral;
        }

        $conditions = json_decode((string)($hp['conditions_json'] ?? '[]'), true);
        $allergies = json_decode((string)($hp['allergies_json'] ?? '[]'), true);

        return [
            'conditions'        => is_array($conditions) ? $conditions : [],
            'allergies'         => is_array($allergies) ? $allergies : [],
            'allergen_declared' => (bool)(int)($hp['allergen_declared'] ?? 0),
            'targets'           => [
                'rules_version'    => (string)($hp['rules_version'] ?? NutritionRules::RULES_VERSION),
                'target_kcal'      => (int)$hp['target_kcal'],
                'target_protein_g' => (int)$hp['target_protein_g'],
                'target_carb_g'    => (int)$hp['target_carb_g'],
                'target_fat_g'     => (int)$hp['target_fat_g'],
                'max_free_sugar_g' => (float)$hp['max_free_sugar_g'],
                'max_sodium_mg'    => (int)$hp['max_sodium_mg'],
            ],
        ];
    }
}
