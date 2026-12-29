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

use App\Services\NutritionRules;
use App\Services\NutritionService;
use App\Services\SmartSwapService;

$dumpJson = in_array('--dump-json', array_slice($argv ?? [], 1), true);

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

if ($dumpJson) {
    echo json_encode($actualDump, JSON_UNESCAPED_UNICODE);
    exit($failed === 0 ? 0 : 1);
}

echo "\nPHP TEST SUMMARY: PASSED={$passed}, FAILED={$failed}\n";
exit($failed === 0 ? 0 : 1);
