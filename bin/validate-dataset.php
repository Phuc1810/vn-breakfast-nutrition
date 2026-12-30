#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * CLI Kiểm định 7 Cổng Chất Lượng Bộ Dữ Liệu Món Sáng (Task 1A.7).
 *
 * Cách chạy:
 *   php bin/validate-dataset.php
 *   php bin/validate-dataset.php --db=bsv_test_1a7
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Script này chỉ được chạy qua CLI.\n");
    exit(1);
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';
if (is_file($rootDir . '/.env') && class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable($rootDir)->safeLoad();
}
require_once $rootDir . '/config/database.php';

use App\Services\NutritionRules;
use App\Services\SmartSwapService;

$dbOverride = null;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--db=')) {
        $dbOverride = substr($arg, 5);
    }
}

$pdo = Database::connection($dbOverride);
$errors = [];
$passed = 0;

function check(bool $cond, string $label): void
{
    global $errors, $passed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $errors[] = $label;
        echo "[FAIL] {$label}\n";
    }
}

// Nạp dữ liệu thật từ DB
$dishes = $pdo->query("SELECT * FROM dishes WHERE status = 'published' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$modifiers = $pdo->query("SELECT * FROM dish_modifiers WHERE status = 'active' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$swaps = $pdo->query("SELECT * FROM smart_swaps WHERE status = 'active' ORDER BY priority ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

$dishesById = [];
$modsByDish = [];
$modifiersById = [];

foreach ($modifiers as $m) {
    $m['id'] = (int)$m['id'];
    $m['dish_id'] = (int)$m['dish_id'];
    $m['is_exclusive'] = (bool)$m['is_exclusive'];
    $m['delta_kcal'] = (float)$m['delta_kcal'];
    $m['delta_carb_g'] = (float)$m['delta_carb_g'];
    $m['delta_protein_g'] = (float)$m['delta_protein_g'];
    $m['delta_fat_g'] = (float)$m['delta_fat_g'];
    $m['delta_free_sugar_g'] = (float)$m['delta_free_sugar_g'];
    $m['delta_sodium_mg'] = (int)$m['delta_sodium_mg'];
    $m['add_allergens_json'] = json_decode((string)$m['add_allergens_json'], true) ?: [];
    $m['remove_conditions_json'] = json_decode((string)$m['remove_conditions_json'], true) ?: [];
    $modifiersById[$m['id']] = $m;
    $modsByDish[$m['dish_id']][] = $m;
}

foreach ($dishes as &$d) {
    $d['id'] = (int)$d['id'];
    $d['serving_weight_g'] = (int)$d['serving_weight_g'];
    $d['kcal'] = (float)$d['kcal'];
    $d['carb_g'] = (float)$d['carb_g'];
    $d['protein_g'] = (float)$d['protein_g'];
    $d['fat_g'] = (float)$d['fat_g'];
    $d['free_sugar_g'] = (float)$d['free_sugar_g'];
    $d['sodium_mg'] = (int)$d['sodium_mg'];
    $d['allergen_verified'] = (bool)$d['allergen_verified'];
    $d['allergens_json'] = json_decode((string)$d['allergens_json'], true) ?: [];
    $d['caution_conditions_json'] = json_decode((string)$d['caution_conditions_json'], true) ?: [];
    $d['tags_json'] = json_decode((string)$d['tags_json'], true) ?: [];
    $d['modifiers'] = $modsByDish[$d['id']] ?? [];
    $dishesById[$d['id']] = $d;
}
unset($d);

// =============================================================================
// Cổng 1: Số lượng món published >= 25 & ràng buộc số học cơ bản
// =============================================================================
$countDishes = count($dishes);
check($countDishes >= 25, "Gate 1a: Số lượng món published đạt {$countDishes} (>= 25 món chuẩn Mốc 1A)");

$regions = array_unique(array_column($dishes, 'region'));
$categories = array_unique(array_column($dishes, 'category'));
$types = array_unique(array_column($dishes, 'dish_type'));
check(count(array_intersect(['north', 'central', 'south', 'nationwide'], $regions)) === 4,
    'Gate 1b: Phủ đủ 4 vùng miền (north, central, south, nationwide)');
check(count(array_intersect(['noodles', 'bread-rice', 'drinks'], $categories)) === 3
    && count(array_intersect(['soup', 'dry', 'drink'], $types)) === 3,
    'Gate 1c: Phủ đủ 3 nhóm món & 3 dạng món (soup, dry, drink)');

// =============================================================================
// Cổng 2: Minh bạch nguồn (source_verified_at, source_ref) & search_text chuẩn
// =============================================================================
$badSource = [];
$badSearch = [];
foreach ($dishes as $d) {
    if (empty($d['source_verified_at']) || trim((string)$d['source_ref']) === '') {
        $badSource[] = $d['slug'];
    }
    $expectedSearch = normalizeSearchText((string)$d['name_vi']);
    if ($d['search_text'] !== $expectedSearch) {
        $badSearch[] = "{$d['slug']} (db='{$d['search_text']}' vs expected='{$expectedSearch}')";
    }
}
check($badSource === [], 'Gate 2a: 100% món published có source_verified_at IS NOT NULL & source_ref đầy đủ'
    . ($badSource ? ' -> lỗi: ' . implode(', ', $badSource) : ''));
check($badSearch === [], 'Gate 2b: 100% search_text khớp chuẩn normalizeSearchText(name_vi)'
    . ($badSearch ? ' -> lỗi: ' . implode('; ', $badSearch) : ''));

// =============================================================================
// Cổng 3: 100% image_url tồn tại trong public/ và tối ưu dung lượng <= 400 KB
// =============================================================================
$missingImgs = [];
$heavyImgs = [];
$maxBytes = 400 * 1024;
foreach ($dishes as $d) {
    $rel = ltrim(str_replace('\\', '/', (string)($d['image_url'] ?? '')), '/');
    $abs = $rootDir . '/public/' . $rel;
    if ($rel === '' || !is_file($abs)) {
        $missingImgs[] = "{$d['slug']} => {$rel}";
        continue;
    }
    $sz = filesize($abs);
    if ($sz > $maxBytes) {
        $heavyImgs[] = sprintf('%s (%.1f KB)', $rel, $sz / 1024);
    }
}
check($missingImgs === [], "Gate 3a: {$countDishes}/{$countDishes} ảnh món ăn tồn tại thật dưới public/"
    . ($missingImgs ? ' -> thiếu: ' . implode(', ', $missingImgs) : ''));
check($heavyImgs === [], 'Gate 3b: 100% ảnh món ăn đã tối ưu dung lượng <= 400 KB'
    . ($heavyImgs ? ' -> còn nặng: ' . implode(', ', $heavyImgs) : ''));

// =============================================================================
// Cổng 4: Kiểm định toán học Atwater 4*carb + 4*protein + 9*fat (<= 15%)
// =============================================================================
$atwaterFails = [];
foreach ($dishes as $d) {
    $atwater = 4.0 * $d['carb_g'] + 4.0 * $d['protein_g'] + 9.0 * $d['fat_g'];
    if ($d['kcal'] >= 50.0) {
        $err = abs($d['kcal'] - $atwater) / $d['kcal'];
        if ($err > 0.15) {
            $atwaterFails[] = sprintf('%s (kcal=%.1f vs 4/4/9=%.1f, lệch %.1f%%)', $d['slug'], $d['kcal'], $atwater, $err * 100);
        }
    } elseif (abs($d['kcal'] - $atwater) > 15.0) {
        $atwaterFails[] = sprintf('%s (kcal=%.1f vs 4/4/9=%.1f)', $d['slug'], $d['kcal'], $atwater);
    }
}
check($atwaterFails === [], 'Gate 4: 100% món vượt kiểm định toán học Atwater 4×carb + 4×protein + 9×fat (<= 15%)'
    . ($atwaterFails ? ' -> lỗi: ' . implode('; ', $atwaterFails) : ''));

// =============================================================================
// Cổng 5: Đối chiếu chéo 1:1 giữa database/dish_recipes_ref.csv và bảng dishes
// =============================================================================
$csvPath = $rootDir . '/database/dish_recipes_ref.csv';
check(is_file($csvPath), 'Gate 5a: Tồn tại file database/dish_recipes_ref.csv');

if (is_file($csvPath)) {
    $fp = fopen($csvPath, 'rb');
    $header = fgetcsv($fp, 0, ',', '"', '\\');
    if (is_array($header) && isset($header[0])) {
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
    }
    $csvSums = [];
    while (($row = fgetcsv($fp, 0, ',', '"', '\\')) !== false) {
        if (count($row) < 15) continue;
        $id = (int)$row[0];
        if (!isset($csvSums[$id])) {
            $csvSums[$id] = ['w' => 0, 'kcal' => 0.0, 'carb' => 0.0, 'pro' => 0.0, 'fat' => 0.0, 'sug' => 0.0, 'sod' => 0, 'allergens' => []];
        }
        $csvSums[$id]['w']    += (int)$row[7];
        $csvSums[$id]['kcal'] += (float)$row[8];
        $csvSums[$id]['carb'] += (float)$row[9];
        $csvSums[$id]['pro']  += (float)$row[10];
        $csvSums[$id]['fat']  += (float)$row[11];
        $csvSums[$id]['sug']  += (float)$row[12];
        $csvSums[$id]['sod']  += (int)$row[13];
        if (trim((string)$row[14]) !== '') {
            foreach (explode('|', (string)$row[14]) as $code) {
                $code = trim($code);
                if ($code !== '') $csvSums[$id]['allergens'][$code] = true;
            }
        }
    }
    fclose($fp);

    $csvMismatches = [];
    foreach ($dishes as $d) {
        $id = $d['id'];
        if (!isset($csvSums[$id])) {
            $csvMismatches[] = "#{$id} {$d['slug']} thiếu trong CSV";
            continue;
        }
        $s = $csvSums[$id];
        $aCsv = array_keys($s['allergens']);
        sort($aCsv);
        $aDb = $d['allergens_json'];
        sort($aDb);

        $diff = abs($d['serving_weight_g'] - $s['w']) > 0
            || abs($d['kcal'] - round($s['kcal'], 1)) > 0.11
            || abs($d['carb_g'] - round($s['carb'], 1)) > 0.11
            || abs($d['protein_g'] - round($s['pro'], 1)) > 0.11
            || abs($d['fat_g'] - round($s['fat'], 1)) > 0.11
            || abs($d['free_sugar_g'] - round($s['sug'], 1)) > 0.11
            || abs($d['sodium_mg'] - $s['sod']) > 0
            || $aCsv !== $aDb;
        if ($diff) {
            $csvMismatches[] = "#{$id} {$d['slug']} lệch số liệu/dị ứng so với CSV";
        }
    }
    check($csvMismatches === [], 'Gate 5b: Đối chiếu chéo CSV vs DB dishes khớp 100% (0 sai lệch)'
        . ($csvMismatches ? ' -> ' . implode('; ', $csvMismatches) : ''));
}

// =============================================================================
// Cổng 6: Đủ 6/6 trigger_metric trên smart_swaps & sinh gợi ý thật qua SmartSwapService
// =============================================================================
$triggersPresent = [];
$swapInvalid = [];
foreach ($swaps as &$s) {
    $s['id'] = (int)$s['id'];
    $s['source_dish_id'] = (int)$s['source_dish_id'];
    $s['target_dish_id'] = $s['target_dish_id'] !== null ? (int)$s['target_dish_id'] : null;
    $s['target_modifier_id'] = $s['target_modifier_id'] !== null ? (int)$s['target_modifier_id'] : null;
    $s['priority'] = (int)$s['priority'];
    $triggersPresent[$s['trigger_metric']] = ($triggersPresent[$s['trigger_metric']] ?? 0) + 1;

    if (!isset($dishesById[$s['source_dish_id']])) {
        $swapInvalid[] = "swap#{$s['id']} source_dish không published";
    }
    if ($s['target_dish_id'] !== null && !isset($dishesById[$s['target_dish_id']])) {
        $swapInvalid[] = "swap#{$s['id']} target_dish không published";
    }
    if ($s['target_modifier_id'] !== null) {
        $m = $modifiersById[$s['target_modifier_id']] ?? null;
        if (!$m || $m['dish_id'] !== $s['source_dish_id']) {
            $swapInvalid[] = "swap#{$s['id']} target_modifier không thuộc source_dish";
        }
    }
}
unset($s);

$all6Triggers = ['sugar', 'sodium', 'kcal', 'protein', 'condition', 'allergen'];
$missingTriggers = array_diff($all6Triggers, array_keys($triggersPresent));
check($missingTriggers === [] && $swapInvalid === [],
    'Gate 6a: Đủ 6/6 trigger_metric active (' . implode(', ', array_map(fn($k) => "{$k}=" . ($triggersPresent[$k] ?? 0), $all6Triggers)) . ')');

// Thử gọi SmartSwapService::suggest() cho từng trigger thực tế trên dữ liệu DB
$liveTriggerChecks = [
    'sodium'    => [['dish_id' => 1, 'qty' => 1, 'modifier_ids' => []], ['conditions' => [], 'allergies' => [], 'allergen_declared' => true]],
    'sugar'     => [['dish_id' => 6, 'qty' => 1, 'modifier_ids' => []], ['conditions' => [], 'allergies' => [], 'allergen_declared' => true]],
    'kcal'      => [['dish_id' => 19, 'qty' => 1, 'modifier_ids' => []], ['conditions' => [], 'allergies' => [], 'allergen_declared' => true]],
    'protein'   => [['dish_id' => 33, 'qty' => 1, 'modifier_ids' => []], ['conditions' => [], 'allergies' => [], 'allergen_declared' => true]],
    'condition' => [['dish_id' => 2, 'qty' => 1, 'modifier_ids' => []], ['conditions' => ['stomach'], 'allergies' => [], 'allergen_declared' => true]],
    'allergen'  => [['dish_id' => 5, 'qty' => 1, 'modifier_ids' => []], ['conditions' => [], 'allergies' => ['peanut'], 'allergen_declared' => true]],
];
$liveFails = [];
foreach ($liveTriggerChecks as $trig => [$line, $prof]) {
    $res = SmartSwapService::suggest([$line], $prof, $swaps, $dishesById, $modifiersById);
    $found = false;
    foreach ($res as $item) {
        if ($item['trigger_metric'] === $trig) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $liveFails[] = $trig;
    }
}
check($liveFails === [], 'Gate 6b: Cả 6/6 trigger đều sinh gợi ý SmartSwapService hợp lệ thực tế trên DB'
    . ($liveFails ? ' -> chưa sinh: ' . implode(', ', $liveFails) : ''));

// =============================================================================
// Cổng 7: Phủ đủ 10/10 mã dị ứng cụ thể & 4/4 mã rủi ro định tính
// =============================================================================
$coveredAllergens = [];
$coveredCautions = [];
foreach ($dishes as $d) {
    foreach ($d['allergens_json'] as $a) $coveredAllergens[$a] = true;
    foreach ($d['caution_conditions_json'] as $c) $coveredCautions[$c] = true;
}
$expectedAllergens = array_values(array_filter(array_keys((array)config('allergens', [])), fn($k) => $k !== 'other'));
$expectedCautions = array_keys(NutritionRules::qualitativeRisks());

$missingAllergens = array_diff($expectedAllergens, array_keys($coveredAllergens));
$missingCautions = array_diff($expectedCautions, array_keys($coveredCautions));

check($missingAllergens === [], 'Gate 7a: Bộ món ăn phủ đủ 10/10 mã dị ứng cụ thể'
    . ($missingAllergens ? ' -> thiếu: ' . implode(', ', $missingAllergens) : ''));
check($missingCautions === [], 'Gate 7b: Bộ món ăn phủ đủ 4/4 mã rủi ro định tính bệnh nền'
    . ($missingCautions ? ' -> thiếu: ' . implode(', ', $missingCautions) : ''));

echo sprintf("\nVALIDATE SUMMARY: PASSED=%d, FAILED=%d\n", $passed, count($errors));
exit($errors !== [] ? 1 : 0);
