<?php
declare(strict_types=1);

/**
 * Bộ kiểm thử đơn vị PHP 8.4 cho Engine Dinh dưỡng & Smart Swap (Task 1A.2).
 *
 * Chạy trực tiếp:
 *   php tests/nutrition-rules.test/NutritionRulesTest.php
 * Xuất JSON đối chiếu chéo cho Node.js:
 *   php tests/nutrition-rules.test/NutritionRulesTest.php --dump-json
 */

$rootDir = dirname(__DIR__, 2);
require_once $rootDir . '/vendor/autoload.php';
if (is_file($rootDir . '/.env') && class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable($rootDir)->safeLoad();
}
require_once $rootDir . '/config/database.php';

use App\Services\NutritionRules;
use App\Services\NutritionService;
use App\Services\SmartSwapService;

$args = array_slice($argv ?? [], 1);
$dumpJson = in_array('--dump-json', $args, true);
$dbOverride = null;
foreach ($args as $arg) {
    if (str_starts_with($arg, '--db=')) {
        $dbOverride = substr($arg, 5);
    }
}

$fixturesPath = __DIR__ . '/fixtures.json';
$fixtures = json_decode((string)file_get_contents($fixturesPath), true, 512, JSON_THROW_ON_ERROR);

$dishesById = [];
foreach ($fixtures['catalog']['dishes'] as $id => $dish) {
    $dishesById[(int)$id] = $dish;
}
$modifiersById = [];
foreach ($fixtures['catalog']['modifiers'] as $id => $mod) {
    $modifiersById[(int)$id] = $mod;
}

$passed = 0;
$failed = 0;
$actualDump = [
    'client_config'       => NutritionRules::toClientConfig(),
    'targets_cases'       => [],
    'dish_modifier_cases' => [],
    'tray_analysis_cases' => [],
    'smart_swap_cases'    => [],
    'apply_swap_cases'    => [],
];

function assertEq(string $caseId, string $label, mixed $actual, mixed $expected, bool $quiet): void
{
    global $passed, $failed;
    $ok = ($actual === $expected) || (is_numeric($actual) && is_numeric($expected) && abs((float)$actual - (float)$expected) < 1e-9 && gettype($actual) === gettype($expected));
    if ($ok) {
        $passed++;
        if (!$quiet) {
            echo "[PASS] {$caseId} - {$label}\n";
        }
    } else {
        $failed++;
        if (!$quiet) {
            echo "[FAIL] {$caseId} - {$label}\n"
                . '       Expected: ' . json_encode($expected, JSON_UNESCAPED_UNICODE) . "\n"
                . '       Actual:   ' . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n";
        }
    }
}

// 1. Targets Cases
foreach ($fixtures['targets_cases'] as $tc) {
    $id = (string)$tc['id'];
    if (isset($tc['default_targets_conditions'])) {
        $res = NutritionService::getDefaultTargets($tc['default_targets_conditions']);
        $actualDump['targets_cases'][$id] = $res;
        foreach ($tc['expected'] as $k => $v) {
            assertEq($id, "default.{$k}", $res[$k] ?? null, $v, $dumpJson);
        }
        continue;
    }

    $res = NutritionService::calculateTargets($tc['input']);
    $actualDump['targets_cases'][$id] = $res;
    foreach ($tc['expected'] as $k => $v) {
        if ($k === 'targets' && is_array($v)) {
            foreach ($v as $tk => $tv) {
                assertEq($id, "targets.{$tk}", $res['targets'][$tk] ?? null, $tv, $dumpJson);
            }
        } else {
            assertEq($id, $k, $res[$k] ?? null, $v, $dumpJson);
        }
    }
}

// 2. Dish + Modifier Cases
foreach ($fixtures['dish_modifier_cases'] as $tc) {
    $id = (string)$tc['id'];
    $dish = $dishesById[(int)$tc['dish_id']];
    $selectedMods = array_map(static fn(int $mid): array => $modifiersById[$mid], $tc['modifier_ids']);
    $allMods = isset($tc['all_modifier_ids'])
        ? array_map(static fn(int $mid): array => $modifiersById[$mid], $tc['all_modifier_ids'])
        : [];
    $res = NutritionService::calculateDishWithModifiers($dish, $selectedMods, (int)($tc['qty'] ?? 1), $allMods);
    $actualDump['dish_modifier_cases'][$id] = $res;

    foreach ($tc['expected'] as $k => $v) {
        $actual = array_key_exists($k, $res['totals']) ? $res['totals'][$k] : ($res[$k] ?? null);
        assertEq($id, $k, $actual, $v, $dumpJson);
    }
}

// 3. Tray Analysis Cases
foreach ($fixtures['tray_analysis_cases'] as $tc) {
    $id = (string)$tc['id'];
    $hydrated = [];
    foreach ($tc['tray'] as $line) {
        $hydrated[] = [
            'dish'      => $dishesById[(int)$line['dish_id']],
            'modifiers' => array_map(static fn(int $mid): array => $modifiersById[$mid], $line['modifier_ids']),
            'qty'       => (int)($line['qty'] ?? 1),
        ];
    }
    $res = NutritionService::analyzeTray($hydrated, $tc['profile']);
    $actualDump['tray_analysis_cases'][$id] = $res;

    foreach ($tc['expected'] as $k => $v) {
        if (str_starts_with($k, 'P_') || str_starts_with($k, 'U_')) {
            assertEq($id, "penalties.{$k}", $res['penalties'][$k] ?? null, $v, $dumpJson);
        } elseif ($k === 'active_condition_codes') {
            $codes = array_map(static fn(array $c): string => $c['code'], $res['active_conditions']);
            assertEq($id, $k, $codes, $v, $dumpJson);
        } elseif ($k === 'archived_count') {
            assertEq($id, $k, count($res['archived_items']), $v, $dumpJson);
        } elseif (array_key_exists($k, $res['totals'])) {
            assertEq($id, "totals.{$k}", $res['totals'][$k], $v, $dumpJson);
        } else {
            assertEq($id, $k, $res[$k] ?? null, $v, $dumpJson);
        }
    }
}

// 4. Smart Swap Cases
foreach ($fixtures['smart_swap_cases'] as $tc) {
    $id = (string)$tc['id'];
    $suggestions = SmartSwapService::suggest($tc['tray'], $tc['profile'], $tc['swaps'], $dishesById, $modifiersById);
    $actualDump['smart_swap_cases'][$id] = $suggestions;

    $gotIds = array_map(static fn(array $s): int => $s['swap_id'], $suggestions);
    assertEq($id, 'swap_ids', $gotIds, $tc['expected_swap_ids'], $dumpJson);

    if (array_key_exists('expected_unverified_for_other', $tc) && $suggestions !== []) {
        assertEq($id, 'unverified_for_other', $suggestions[0]['unverified_for_other'], $tc['expected_unverified_for_other'], $dumpJson);
    }
}

// 5. Apply Swap to Tray Cases
foreach ($fixtures['apply_swap_cases'] as $tc) {
    $id = (string)$tc['id'];
    $nextTray = SmartSwapService::applySwapToTray($tc['tray'], (int)$tc['line_index'], $tc['swap'], $dishesById, $modifiersById);
    $actualDump['apply_swap_cases'][$id] = $nextTray;
    assertEq($id, 'next_tray', $nextTray, $tc['expected_tray'], $dumpJson);
}

// 6. Exhaustive 100% Allergen Matrix Scan trên toàn bộ dữ liệu thật từ DB (Task 1A.7)
// Quét 100% tổ hợp: (mọi món published × [món gốc + từng tùy biến active] × 11 mã dị ứng)
$matrixTotal = 0;
$matrixFailures = [];
$matrixDishes = [];
$matrixResults = [];
$all11Allergens = array_keys((array)config('allergens', []));

try {
    $pdo = \Database::connection($dbOverride);
    $dbDishes = $pdo->query("SELECT * FROM dishes WHERE status = 'published' ORDER BY id ASC")->fetchAll(\PDO::FETCH_ASSOC);
    $dbMods = $pdo->query("SELECT * FROM dish_modifiers WHERE status = 'active' ORDER BY id ASC")->fetchAll(\PDO::FETCH_ASSOC);

    $modsByDishId = [];
    foreach ($dbMods as $m) {
        $mid = (int)$m['id'];
        $did = (int)$m['dish_id'];
        $modsByDishId[$did][] = [
            'id'                     => $mid,
            'dish_id'                => $did,
            'code'                   => (string)$m['code'],
            'group_code'             => $m['group_code'] !== null ? (string)$m['group_code'] : null,
            'is_exclusive'           => (bool)$m['is_exclusive'],
            'label_vi'               => (string)$m['label_vi'],
            'pref_key'               => $m['pref_key'] !== null ? (string)$m['pref_key'] : null,
            'delta_kcal'             => (float)$m['delta_kcal'],
            'delta_carb_g'           => (float)$m['delta_carb_g'],
            'delta_protein_g'        => (float)$m['delta_protein_g'],
            'delta_fat_g'            => (float)$m['delta_fat_g'],
            'delta_free_sugar_g'     => (float)$m['delta_free_sugar_g'],
            'delta_sodium_mg'        => (int)$m['delta_sodium_mg'],
            'add_allergens_json'     => json_decode((string)$m['add_allergens_json'], true) ?: [],
            'remove_conditions_json' => json_decode((string)$m['remove_conditions_json'], true) ?: [],
            'status'                 => (string)$m['status'],
        ];
    }

    foreach ($dbDishes as $row) {
        $did = (int)$row['id'];
        $dishObj = [
            'id'                      => $did,
            'slug'                    => (string)$row['slug'],
            'name_vi'                 => (string)$row['name_vi'],
            'category'                => (string)$row['category'],
            'dish_type'               => (string)$row['dish_type'],
            'kcal'                    => (float)$row['kcal'],
            'carb_g'                  => (float)$row['carb_g'],
            'protein_g'               => (float)$row['protein_g'],
            'fat_g'                   => (float)$row['fat_g'],
            'free_sugar_g'            => (float)$row['free_sugar_g'],
            'sodium_mg'               => (int)$row['sodium_mg'],
            'gi_level'                => (string)$row['gi_level'],
            'allergens_json'          => json_decode((string)$row['allergens_json'], true) ?: [],
            'allergen_verified'       => (bool)$row['allergen_verified'],
            'caution_conditions_json' => json_decode((string)$row['caution_conditions_json'], true) ?: [],
            'tags_json'               => json_decode((string)$row['tags_json'], true) ?: [],
            'status'                  => (string)$row['status'],
        ];
        $dishMods = $modsByDishId[$did] ?? [];
        $matrixDishes[] = ['dish' => $dishObj, 'modifiers' => $dishMods];

        // Tạo danh sách biến thể: [không modifier] + [từng modifier active của món]
        $variants = [['key' => 'base', 'mods' => []]];
        foreach ($dishMods as $m) {
            $variants[] = ['key' => 'mod_' . $m['id'], 'mods' => [$m]];
        }

        foreach ($variants as $v) {
            $expectedUnion = $dishObj['allergens_json'];
            foreach ($v['mods'] as $m) {
                $expectedUnion = array_merge($expectedUnion, $m['add_allergens_json']);
            }
            $expectedUnion = array_values(array_unique($expectedUnion));
            sort($expectedUnion);

            foreach ($all11Allergens as $code) {
                $matrixTotal++;
                $res = NutritionService::analyzeTray(
                    [['dish' => $dishObj, 'modifiers' => $v['mods'], 'qty' => 1]],
                    ['conditions' => [], 'allergies' => [$code], 'allergen_declared' => true]
                );

                $comboKey = "{$did}:{$v['key']}:{$code}";
                $matrixResults[$comboKey] = [
                    'safety_status'         => $res['safety_status'],
                    'suppress_score_praise' => $res['suppress_score_praise'],
                    'conflicting_allergens' => $res['conflicting_allergens'],
                    'allergens'             => $res['allergens'],
                ];

                if ($res['allergens'] !== $expectedUnion) {
                    $matrixFailures[] = "{$comboKey}: allergens mismatch";
                }
                if ($code === 'other') {
                    if ($res['safety_status'] === 'green' || $res['conflicting_allergens'] !== []) {
                        $matrixFailures[] = "{$comboKey}: 'other' must never be green";
                    }
                } elseif (in_array($code, $expectedUnion, true)) {
                    if ($res['safety_status'] !== 'red' || !$res['suppress_score_praise'] || !in_array($code, $res['conflicting_allergens'], true)) {
                        $matrixFailures[] = "{$comboKey}: leaked allergen warning!";
                    }
                } else {
                    if (in_array($code, $res['conflicting_allergens'], true)) {
                        $matrixFailures[] = "{$comboKey}: false positive allergen conflict";
                    }
                }
            }
        }
    }
} catch (\Throwable $e) {
    $matrixFailures[] = 'DB error: ' . $e->getMessage();
}

$actualDump['allergen_matrix'] = [
    'allergens'   => $all11Allergens,
    'total'       => $matrixTotal,
    'dish_count'  => count($matrixDishes),
    'catalog'     => $matrixDishes,
    'results'     => $matrixResults,
];

assertEq('TC-1A7-MATRIX', "Quét 100% tổ hợp dị ứng ({$matrixTotal} tổ hợp, " . count($matrixDishes) . ' món × tùy biến × 11 mã)', count($matrixFailures), 0, $dumpJson);
if (!$dumpJson && $matrixFailures !== []) {
    foreach (array_slice($matrixFailures, 0, 10) as $errLine) {
        echo "       -> {$errLine}\n";
    }
}

if ($dumpJson) {
    echo json_encode($actualDump, JSON_UNESCAPED_UNICODE);
    exit($failed === 0 ? 0 : 1);
}

echo "\nPHP TEST SUMMARY: PASSED={$passed}, FAILED={$failed} (Allergen matrix combinations verified: {$matrixTotal})\n";
exit($failed === 0 ? 0 : 1);
