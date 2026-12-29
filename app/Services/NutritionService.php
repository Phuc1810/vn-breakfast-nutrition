<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Engine tính toán ngưỡng cá nhân, tùy biến món ăn, Huy hiệu An toàn & Điểm Cân bằng (PROJECT_SPEC §4.1a-c).
 */
final class NutritionService
{
    /**
     * Tính tuổi chính xác theo ngày sinh (YYYY-MM-DD) tại múi giờ Việt Nam.
     */
    public static function calculateAgeFromBirthDate(string $birthDate, ?string $referenceDate = null): ?int
    {
        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $dob = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, $tz);
        if ($dob === false || $dob->format('Y-m-d') !== $birthDate) {
            return null;
        }

        $ref = $referenceDate !== null
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $referenceDate, $tz)
            : new DateTimeImmutable('today', $tz);

        if ($ref === false) {
            return null;
        }
        if ($dob > $ref) {
            return -1;
        }

        return (int)$dob->diff($ref)->y;
    }

    /**
     * Trả về ngưỡng 6 chỉ số mặc định (có áp trần siết bệnh nền nếu được truyền).
     *
     * @param array<int, string> $conditions
     * @return array<string, int|float|string>
     */
    public static function getDefaultTargets(array $conditions = []): array
    {
        $conditions = self::normalizeStringList($conditions);
        $maxSugar = in_array('prediabetes', $conditions, true)
            ? (float)NutritionRules::CONDITION_LIMITS['prediabetes']['max_free_sugar_g']
            : (float)NutritionRules::DEFAULT_TARGETS['max_free_sugar_g'];
        $maxSodium = in_array('hypertension', $conditions, true)
            ? (int)NutritionRules::CONDITION_LIMITS['hypertension']['max_sodium_mg']
            : (int)NutritionRules::DEFAULT_TARGETS['max_sodium_mg'];

        return [
            'rules_version'    => NutritionRules::RULES_VERSION,
            'target_kcal'      => (int)NutritionRules::DEFAULT_TARGETS['target_kcal'],
            'target_protein_g' => (int)NutritionRules::DEFAULT_TARGETS['target_protein_g'],
            'target_carb_g'    => (int)NutritionRules::DEFAULT_TARGETS['target_carb_g'],
            'target_fat_g'     => (int)NutritionRules::DEFAULT_TARGETS['target_fat_g'],
            'max_free_sugar_g' => $maxSugar,
            'max_sodium_mg'    => $maxSodium,
        ];
    }

    /**
     * Tính BMI, BMR (Mifflin-St Jeor), TDEE, sàn calo ngày & 6 chỉ số ngưỡng bữa sáng.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function calculateTargets(array $input): array
    {
        $rejectReasons = [];

        if (!empty($input['is_pregnant_or_lactating'])) {
            $rejectReasons[] = 'PREGNANT_OR_LACTATING';
        }
        if (!empty($input['has_excluded_medical_condition'])) {
            $rejectReasons[] = 'EXCLUDED_MEDICAL_CONDITION';
        }

        $age = null;
        if (isset($input['birth_date']) && is_string($input['birth_date']) && $input['birth_date'] !== '') {
            $refDate = isset($input['reference_date']) && is_string($input['reference_date']) ? $input['reference_date'] : null;
            $age = self::calculateAgeFromBirthDate($input['birth_date'], $refDate);
            if ($age === null) {
                $rejectReasons[] = 'INVALID_BIRTH_DATE';
            }
        } elseif (isset($input['age']) && is_numeric($input['age'])) {
            $age = (int)$input['age'];
        } else {
            $rejectReasons[] = 'MISSING_AGE';
        }

        if ($age !== null) {
            if ($age < NutritionRules::AGE_MIN) {
                $rejectReasons[] = 'UNDER_18';
            } elseif ($age > NutritionRules::AGE_MAX) {
                $rejectReasons[] = 'AGE_OUT_OF_RANGE';
            }
        }

        $gender = (string)($input['gender'] ?? '');
        if (!in_array($gender, ['male', 'female'], true)) {
            $rejectReasons[] = 'INVALID_GENDER';
        }

        $heightCm = isset($input['height_cm']) && is_numeric($input['height_cm']) ? (float)$input['height_cm'] : -1.0;
        if (NutritionRules::lt($heightCm, (float)NutritionRules::HEIGHT_MIN_CM) || NutritionRules::gt($heightCm, (float)NutritionRules::HEIGHT_MAX_CM)) {
            $rejectReasons[] = 'HEIGHT_OUT_OF_RANGE';
        }

        $weightKg = isset($input['weight_kg']) && is_numeric($input['weight_kg']) ? (float)$input['weight_kg'] : -1.0;
        if (NutritionRules::lt($weightKg, NutritionRules::WEIGHT_MIN_KG) || NutritionRules::gt($weightKg, NutritionRules::WEIGHT_MAX_KG)) {
            $rejectReasons[] = 'WEIGHT_OUT_OF_RANGE';
        }

        $activityLevel = (string)($input['activity_level'] ?? 'light');
        if (!array_key_exists($activityLevel, NutritionRules::ACTIVITY_FACTORS)) {
            $rejectReasons[] = 'INVALID_ACTIVITY_LEVEL';
        }

        $requestedGoal = (string)($input['goal'] ?? 'maintain');
        if (!array_key_exists($requestedGoal, NutritionRules::BREAKFAST_RATIOS)) {
            $rejectReasons[] = 'INVALID_GOAL';
        }

        if ($rejectReasons !== []) {
            return [
                'eligible'       => false,
                'reject_reasons' => array_values(array_unique($rejectReasons)),
                'rules_version'  => NutritionRules::RULES_VERSION,
            ];
        }

        $conditions = self::normalizeStringList(is_array($input['conditions'] ?? null) ? $input['conditions'] : []);

        $heightM = $heightCm / 100.0;
        $bmi = NutritionRules::round1($weightKg / ($heightM * $heightM));

        $effectiveGoal = $requestedGoal;
        $goalAdjustedForLowBmi = false;
        if (NutritionRules::lt($bmi, NutritionRules::BMI_UNDERWEIGHT_LIMIT) && $requestedGoal === 'lose_weight') {
            $effectiveGoal = 'maintain';
            $goalAdjustedForLowBmi = true;
        }

        $bmrRaw = (10.0 * $weightKg) + (6.25 * $heightCm) - (5.0 * (float)$age) + ($gender === 'male' ? 5.0 : -161.0);
        $bmr = NutritionRules::round1($bmrRaw);
        $tdee = NutritionRules::roundInt($bmrRaw * NutritionRules::ACTIVITY_FACTORS[$activityLevel]);

        $floorRaw = max((float)NutritionRules::DAILY_FLOOR[$gender], $bmrRaw);
        $dailyFloor = NutritionRules::roundInt($floorRaw);

        $dailyTarget = match ($effectiveGoal) {
            'lose_weight' => NutritionRules::roundInt(max($floorRaw, (float)($tdee + NutritionRules::GOAL_CALORIE_ADJUSTMENT['lose_weight']))),
            'gain_muscle' => $tdee + NutritionRules::GOAL_CALORIE_ADJUSTMENT['gain_muscle'],
            default       => $tdee,
        };

        $targetKcal = NutritionRules::roundInt((float)$dailyTarget * NutritionRules::BREAKFAST_RATIOS[$effectiveGoal]);
        $targetProtein = NutritionRules::roundInt(((float)$targetKcal * NutritionRules::MACRO_RATIOS['protein']) / 4.0);
        $targetCarb = NutritionRules::roundInt(((float)$targetKcal * NutritionRules::MACRO_RATIOS['carb']) / 4.0);
        $targetFat = NutritionRules::roundInt(((float)$targetKcal * NutritionRules::MACRO_RATIOS['fat']) / 9.0);

        $maxFreeSugar = in_array('prediabetes', $conditions, true)
            ? (float)NutritionRules::CONDITION_LIMITS['prediabetes']['max_free_sugar_g']
            : (float)NutritionRules::DEFAULT_TARGETS['max_free_sugar_g'];
        $maxSodium = in_array('hypertension', $conditions, true)
            ? (int)NutritionRules::CONDITION_LIMITS['hypertension']['max_sodium_mg']
            : (int)NutritionRules::DEFAULT_TARGETS['max_sodium_mg'];

        return [
            'eligible'                  => true,
            'reject_reasons'            => [],
            'rules_version'             => NutritionRules::RULES_VERSION,
            'age'                       => $age,
            'bmi'                       => $bmi,
            'bmr'                       => $bmr,
            'tdee'                      => $tdee,
            'daily_floor'               => $dailyFloor,
            'daily_target'              => $dailyTarget,
            'requested_goal'            => $requestedGoal,
            'effective_goal'            => $effectiveGoal,
            'goal_adjusted_for_low_bmi' => $goalAdjustedForLowBmi,
            'targets'                   => [
                'rules_version'    => NutritionRules::RULES_VERSION,
                'target_kcal'      => $targetKcal,
                'target_protein_g' => $targetProtein,
                'target_carb_g'    => $targetCarb,
                'target_fat_g'     => $targetFat,
                'max_free_sugar_g' => $maxFreeSugar,
                'max_sodium_mg'    => $maxSodium,
            ],
        ];
    }

    /**
     * Tính 6 chỉ số, tập dị ứng (HỢP) & rủi ro định tính (HIỆU) cho 1 món kèm các tùy biến đang bật.
     *
     * @param array<string, mixed>              $dish
     * @param array<int, array<string, mixed>>  $selectedModifiers
     * @param int                               $qty
     * @param array<int, array<string, mixed>>  $allDishModifiers  Tùy chọn: để ước tính Natri sau "không húp nước"
     * @return array<string, mixed>
     */
    public static function calculateDishWithModifiers(
        array $dish,
        array $selectedModifiers = [],
        int $qty = 1,
        array $allDishModifiers = []
    ): array {
        $qty = max(1, $qty);
        $dishId = isset($dish['id']) ? (int)$dish['id'] : null;

        $kcal = (float)($dish['kcal'] ?? 0.0);
        $carb = (float)($dish['carb_g'] ?? 0.0);
        $protein = (float)($dish['protein_g'] ?? 0.0);
        $fat = (float)($dish['fat_g'] ?? 0.0);
        $sugar = (float)($dish['free_sugar_g'] ?? 0.0);
        $sodium = (int)($dish['sodium_mg'] ?? 0);

        $allergens = self::extractListField($dish, 'allergens_json', 'allergens');
        $cautions = self::extractListField($dish, 'caution_conditions_json', 'caution_conditions');
        $removedCautions = [];
        $appliedModifierIds = [];
        $removedArchivedModifierIds = [];

        foreach ($selectedModifiers as $mod) {
            if (!is_array($mod)) {
                continue;
            }
            if ($dishId !== null && isset($mod['dish_id']) && (int)$mod['dish_id'] !== $dishId) {
                continue;
            }
            $modStatus = (string)($mod['status'] ?? 'active');
            if ($modStatus !== 'active') {
                if (isset($mod['id'])) {
                    $removedArchivedModifierIds[] = (int)$mod['id'];
                }
                continue;
            }

            if (isset($mod['id'])) {
                $appliedModifierIds[] = (int)$mod['id'];
            }

            $kcal += (float)($mod['delta_kcal'] ?? 0.0);
            $carb += (float)($mod['delta_carb_g'] ?? 0.0);
            $protein += (float)($mod['delta_protein_g'] ?? 0.0);
            $fat += (float)($mod['delta_fat_g'] ?? 0.0);
            $sugar += (float)($mod['delta_free_sugar_g'] ?? 0.0);
            $sodium += (int)($mod['delta_sodium_mg'] ?? 0);

            // Hợp dị ứng (tuyệt đối không gỡ mã dị ứng gốc)
            foreach (self::extractListField($mod, 'add_allergens_json', 'add_allergens') as $code) {
                $allergens[] = $code;
            }

            // Thu thập mã rủi ro định tính được gỡ
            foreach (self::extractListField($mod, 'remove_conditions_json', 'remove_conditions') as $code) {
                $removedCautions[] = $code;
            }
        }

        $unitKcal = max(0.0, $kcal);
        $unitCarb = max(0.0, $carb);
        $unitProtein = max(0.0, $protein);
        $unitFat = max(0.0, $fat);
        $unitSugar = max(0.0, $sugar);
        $unitSodium = max(0, $sodium);

        $allergens = self::uniqueSorted($allergens);
        $removedSet = array_flip(self::uniqueSorted($removedCautions));
        $effectiveCautions = [];
        foreach (self::uniqueSorted($cautions) as $c) {
            if (!isset($removedSet[$c])) {
                $effectiveCautions[] = $c;
            }
        }

        sort($appliedModifierIds);
        sort($removedArchivedModifierIds);

        // Ước tính Natri nếu áp dụng tùy biến "không húp nước dùng" (từ delta_sodium_mg thực tế của món)
        $estimatedSodiumWithoutBroth = null;
        foreach ($allDishModifiers as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            if (($candidate['status'] ?? 'active') !== 'active') {
                continue;
            }
            $candId = isset($candidate['id']) ? (int)$candidate['id'] : null;
            if ($candId !== null && in_array($candId, $appliedModifierIds, true)) {
                continue;
            }
            $isBrothMod = (($candidate['pref_key'] ?? null) === 'less_broth')
                || (($candidate['code'] ?? null) === 'no_broth');
            $deltaSod = (int)($candidate['delta_sodium_mg'] ?? 0);
            if ($isBrothMod && $deltaSod < 0) {
                $estimatedSodiumWithoutBroth = max(0, $unitSodium + $deltaSod) * $qty;
                break;
            }
        }

        return [
            'dish_id'                        => $dishId,
            'qty'                            => $qty,
            'applied_modifier_ids'           => $appliedModifierIds,
            'removed_archived_modifier_ids'  => $removedArchivedModifierIds,
            'totals'                         => [
                'kcal'         => NutritionRules::round1($unitKcal * $qty),
                'carb_g'       => NutritionRules::round1($unitCarb * $qty),
                'protein_g'    => NutritionRules::round1($unitProtein * $qty),
                'fat_g'        => NutritionRules::round1($unitFat * $qty),
                'free_sugar_g' => NutritionRules::round1($unitSugar * $qty),
                'sodium_mg'    => $unitSodium * $qty,
            ],
            'allergens'                      => $allergens,
            'allergen_verified'              => (bool)($dish['allergen_verified'] ?? false),
            'caution_conditions'             => $effectiveCautions,
            'gi_level'                       => (string)($dish['gi_level'] ?? 'medium'),
            'dish_type'                      => (string)($dish['dish_type'] ?? 'dry'),
            'tags'                           => self::extractListField($dish, 'tags_json', 'tags'),
            'estimated_sodium_without_broth' => $estimatedSodiumWithoutBroth,
        ];
    }

    /**
     * Phân tích toàn bộ Khay bữa sáng: tổng 6 chỉ số, Huy hiệu An toàn & Điểm Cân bằng (PROJECT_SPEC §4.1b-c).
     *
     * Mỗi phần tử trong $trayItems có dạng:
     *   ['dish' => array, 'modifiers' => array[], 'qty' => int, 'all_modifiers' => array[] (tùy chọn)]
     *
     * @param array<int, array<string, mixed>> $trayItems
     * @param array<string, mixed>             $profile
     * @return array<string, mixed>
     */
    public static function analyzeTray(array $trayItems, array $profile = []): array
    {
        $userConditions = self::normalizeStringList(is_array($profile['conditions'] ?? null) ? $profile['conditions'] : []);
        $userAllergies = self::normalizeStringList(is_array($profile['allergies'] ?? null) ? $profile['allergies'] : []);
        $allergenDeclared = (bool)($profile['allergen_declared'] ?? false);
        $hasOtherAllergen = in_array('other', $userAllergies, true);
        $userSpecificAllergies = array_values(array_filter(
            $userAllergies,
            static fn(string $code): bool => $code !== 'other'
        ));

        $targets = self::resolveTargets($profile, $userConditions);

        $activeComputed = [];
        $archivedItems = [];

        foreach ($trayItems as $idx => $item) {
            if (!is_array($item) || !isset($item['dish']) || !is_array($item['dish'])) {
                continue;
            }
            $dish = $item['dish'];
            $status = (string)($dish['status'] ?? 'published');
            if ($status !== 'published') {
                $archivedItems[] = [
                    'line_index' => $idx,
                    'dish_id'    => isset($dish['id']) ? (int)$dish['id'] : null,
                    'name_vi'    => (string)($dish['name_vi'] ?? ''),
                    'status'     => $status,
                ];
                continue;
            }

            $selectedMods = is_array($item['modifiers'] ?? null) ? $item['modifiers'] : [];
            $allMods = is_array($item['all_modifiers'] ?? null) ? $item['all_modifiers'] : [];
            $qty = max(1, (int)($item['qty'] ?? 1));

            $activeComputed[] = self::calculateDishWithModifiers($dish, $selectedMods, $qty, $allMods);
        }

        // Khay rỗng hoặc chỉ còn món archived -> không chấm 0 điểm Đỏ
        if ($activeComputed === []) {
            return [
                'rules_version'          => NutritionRules::RULES_VERSION,
                'is_empty'               => true,
                'targets'                => $targets,
                'totals'                 => [
                    'kcal'         => 0.0,
                    'carb_g'       => 0.0,
                    'protein_g'    => 0.0,
                    'fat_g'        => 0.0,
                    'free_sugar_g' => 0.0,
                    'sodium_mg'    => 0,
                ],
                'macro_pct'              => ['protein' => 0.0, 'carb' => 0.0, 'fat' => 0.0],
                'metric_ratios'          => ['kcal' => 0.0, 'free_sugar_g' => 0.0, 'sodium_mg' => 0.0, 'protein_g' => 0.0],
                'allergens'              => [],
                'conflicting_allergens'  => [],
                'all_allergens_verified' => true,
                'active_conditions'      => [],
                'red_metrics'            => [],
                'yellow_metrics'         => [],
                'safety_status'          => null,
                'safety_reasons'         => [],
                'suppress_score_praise'  => false,
                'penalties'              => [
                    'P_sugar' => 0.0, 'P_kcal' => 0.0, 'P_sodium' => 0.0, 'P_protein' => 0.0, 'P_macro' => 0.0,
                    'U_sugar' => 0.0, 'U_kcal' => 0.0, 'U_sodium' => 0.0,
                ],
                'raw_score'              => null,
                'raw_uncapped_penalty'   => 0.0,
                'score_cap'              => null,
                'low_energy_warning'     => false,
                'balance_score'          => null,
                'active_item_count'      => 0,
                'archived_items'         => $archivedItems,
            ];
        }

        $sumKcal = 0.0;
        $sumCarb = 0.0;
        $sumProtein = 0.0;
        $sumFat = 0.0;
        $sumSugar = 0.0;
        $sumSodium = 0;

        $trayAllergens = [];
        $allAllergensVerified = true;
        $rawCautionCodes = [];
        $hasHighGiDish = false;
        $hasCaffeineDish = false;
        $hasSolidOrSoupDish = false;

        foreach ($activeComputed as $c) {
            $sumKcal += (float)$c['totals']['kcal'];
            $sumCarb += (float)$c['totals']['carb_g'];
            $sumProtein += (float)$c['totals']['protein_g'];
            $sumFat += (float)$c['totals']['fat_g'];
            $sumSugar += (float)$c['totals']['free_sugar_g'];
            $sumSodium += (int)$c['totals']['sodium_mg'];

            foreach ($c['allergens'] as $a) {
                $trayAllergens[] = $a;
            }
            if (!$c['allergen_verified']) {
                $allAllergensVerified = false;
            }
            foreach ($c['caution_conditions'] as $cc) {
                $rawCautionCodes[] = $cc;
            }
            if ($c['gi_level'] === 'high') {
                $hasHighGiDish = true;
            }
            if (in_array('caffeine', $c['tags'], true)) {
                $hasCaffeineDish = true;
            }
            if (in_array($c['dish_type'], ['soup', 'dry'], true)) {
                $hasSolidOrSoupDish = true;
            }
        }

        $totals = [
            'kcal'         => NutritionRules::round1($sumKcal),
            'carb_g'       => NutritionRules::round1($sumCarb),
            'protein_g'    => NutritionRules::round1($sumProtein),
            'fat_g'        => NutritionRules::round1($sumFat),
            'free_sugar_g' => NutritionRules::round1($sumSugar),
            'sodium_mg'    => $sumSodium,
        ];

        $trayAllergens = self::uniqueSorted($trayAllergens);
        $conflictingAllergens = self::uniqueSorted(array_values(array_intersect($trayAllergens, $userSpecificAllergies)));

        // Tập hợp rủi ro định tính còn hiệu lực theo bệnh nền của người dùng
        $riskCatalog = NutritionRules::qualitativeRisks();
        $activeConditionsMap = [];

        foreach (self::uniqueSorted($rawCautionCodes) as $code) {
            if (!isset($riskCatalog[$code])) {
                continue;
            }
            $meta = $riskCatalog[$code];
            if (in_array($meta['condition'], $userConditions, true)) {
                $activeConditionsMap[$code] = [
                    'code'      => $code,
                    'condition' => $meta['condition'],
                    'severity'  => $meta['severity'],
                    'label'     => $meta['label'],
                ];
            }
        }

        if ($hasHighGiDish && in_array('prediabetes', $userConditions, true)) {
            $activeConditionsMap['prediabetes_high_gi'] = [
                'code'      => 'prediabetes_high_gi',
                'condition' => 'prediabetes',
                'severity'  => 'yellow',
                'label'     => 'Món có chỉ số đường huyết (GI) cao',
            ];
        }

        if ($hasCaffeineDish && !$hasSolidOrSoupDish && in_array('stomach', $userConditions, true)) {
            $activeConditionsMap['stomach_caffeine_empty'] = [
                'code'      => 'stomach_caffeine_empty',
                'condition' => 'stomach',
                'severity'  => 'red',
                'label'     => 'Đồ uống chứa caffeine dùng khi bụng rỗng (chưa kèm món ăn)',
            ];
        }

        ksort($activeConditionsMap);
        $activeConditions = array_values($activeConditionsMap);

        // Tỷ lệ chỉ số so với ngưỡng
        $targetKcal = (float)$targets['target_kcal'];
        $targetPro = (float)$targets['target_protein_g'];
        $targetFat = (float)$targets['target_fat_g'];
        $maxSugar = (float)$targets['max_free_sugar_g'];
        $maxSodium = (float)$targets['max_sodium_mg'];

        $kcalRatio = $targetKcal > 0 ? $totals['kcal'] / $targetKcal : 0.0;
        $sugarRatio = $maxSugar > 0 ? $totals['free_sugar_g'] / $maxSugar : 0.0;
        $sodiumRatio = $maxSodium > 0 ? $totals['sodium_mg'] / $maxSodium : 0.0;
        $proteinRatio = $targetPro > 0 ? $totals['protein_g'] / $targetPro : 0.0;

        $redMetrics = [];
        $yellowMetrics = [];
        foreach (['kcal' => $kcalRatio, 'free_sugar_g' => $sugarRatio, 'sodium_mg' => $sodiumRatio] as $metric => $ratio) {
            if (NutritionRules::gt($ratio, NutritionRules::SAFETY_RED_RATIO)) {
                $redMetrics[] = $metric;
            } elseif (NutritionRules::gt($ratio, NutritionRules::SAFETY_YELLOW_RATIO)) {
                $yellowMetrics[] = $metric;
            }
        }

        // Đánh giá Huy hiệu An toàn (Food Safety Status) — PROJECT_SPEC §4.1b
        $safetyReasons = [];
        $hasRedCondition = false;
        $hasYellowCondition = false;

        foreach ($conflictingAllergens as $allergenCode) {
            $safetyReasons[] = [
                'level' => 'red',
                'code'  => 'allergen_' . $allergenCode,
                'label' => 'Chứa thành phần dị ứng / không dung nạp: ' . $allergenCode,
            ];
        }

        foreach ($activeConditions as $cond) {
            if ($cond['severity'] === 'red') {
                $hasRedCondition = true;
            } else {
                $hasYellowCondition = true;
            }
            $safetyReasons[] = [
                'level' => $cond['severity'],
                'code'  => $cond['code'],
                'label' => $cond['label'],
            ];
        }

        foreach ($redMetrics as $m) {
            $safetyReasons[] = [
                'level' => 'red',
                'code'  => 'metric_red_' . $m,
                'label' => 'Vượt trên 150% ngưỡng bữa sáng: ' . $m,
            ];
        }

        foreach ($yellowMetrics as $m) {
            $safetyReasons[] = [
                'level' => 'yellow',
                'code'  => 'metric_yellow_' . $m,
                'label' => 'Vượt trên 100% đến 150% ngưỡng bữa sáng: ' . $m,
            ];
        }

        if (!$allAllergensVerified) {
            $safetyReasons[] = [
                'level' => 'yellow',
                'code'  => 'allergen_unverified',
                'label' => 'Món chưa được xác minh đầy đủ danh mục dị ứng',
            ];
        }

        if (!$allergenDeclared) {
            $safetyReasons[] = [
                'level' => 'yellow',
                'code'  => 'allergen_not_declared',
                'label' => 'Chưa kiểm tra dị ứng của bạn',
            ];
        }

        if ($hasOtherAllergen) {
            $safetyReasons[] = [
                'level' => 'yellow',
                'code'  => 'allergen_other_selected',
                'label' => 'Bạn có chất cần tránh khác ngoài danh sách — hãy hỏi trực tiếp người bán',
            ];
        }

        $hasAllergenConflict = $conflictingAllergens !== [];

        if ($redMetrics !== [] || $hasAllergenConflict || $hasRedCondition) {
            $safetyStatus = 'red';
        } elseif ($yellowMetrics !== [] || $hasYellowCondition || !$allAllergensVerified || !$allergenDeclared || $hasOtherAllergen) {
            $safetyStatus = 'yellow';
        } else {
            $safetyStatus = 'green';
        }

        $suppressScorePraise = $hasAllergenConflict || $hasRedCondition;

        // Tính Điểm Cân bằng (BalanceScore) & raw_uncapped_penalty — PROJECT_SPEC §4.1c
        $uSugar = NutritionRules::gt($totals['free_sugar_g'], $maxSugar)
            ? NutritionRules::PENALTY_WEIGHTS['sugar'] * (($totals['free_sugar_g'] - $maxSugar) / $maxSugar)
            : 0.0;
        $pSugar = min((float)NutritionRules::PENALTY_WEIGHTS['sugar'], $uSugar);

        $lowKcalThreshold = NutritionRules::CALORIE_LOW_RATIO * $targetKcal;
        if (NutritionRules::gt($totals['kcal'], $targetKcal)) {
            $uKcal = NutritionRules::PENALTY_WEIGHTS['kcal'] * (($totals['kcal'] - $targetKcal) / $targetKcal);
            $pKcal = min((float)NutritionRules::PENALTY_WEIGHTS['kcal'], $uKcal);
        } elseif (NutritionRules::lt($totals['kcal'], $lowKcalThreshold)) {
            $pKcal = NutritionRules::PENALTY_WEIGHTS['kcal'] * (1.0 - ($totals['kcal'] / $lowKcalThreshold));
            $uKcal = $pKcal;
        } else {
            $pKcal = 0.0;
            $uKcal = 0.0;
        }

        $uSodium = NutritionRules::gt((float)$totals['sodium_mg'], $maxSodium)
            ? NutritionRules::PENALTY_WEIGHTS['sodium'] * (((float)$totals['sodium_mg'] - $maxSodium) / $maxSodium)
            : 0.0;
        $pSodium = min((float)NutritionRules::PENALTY_WEIGHTS['sodium'], $uSodium);

        $minPro = NutritionRules::PROTEIN_MIN_RATIO * $targetPro;
        $pProtein = NutritionRules::lt($totals['protein_g'], $minPro)
            ? NutritionRules::PENALTY_WEIGHTS['protein'] * min(1.0, ($minPro - $totals['protein_g']) / $minPro)
            : 0.0;

        $pMacro = 0.0;
        if (NutritionRules::gte($totals['kcal'], NutritionRules::LOW_ENERGY_CAP_START * $targetKcal) && NutritionRules::gt($totals['kcal'], 0.0)) {
            $fatExceeded = NutritionRules::gt($totals['fat_g'], NutritionRules::FAT_MAX_RATIO * $targetFat);
            $carbRatioExceeded = NutritionRules::gt((4.0 * $totals['carb_g']) / $totals['kcal'], NutritionRules::CARB_KCAL_MAX_RATIO);
            if ($fatExceeded || $carbRatioExceeded) {
                $pMacro = (float)NutritionRules::PENALTY_WEIGHTS['macro'];
            }
        }

        $rawScore = 100.0 - ($pSugar + $pKcal + $pSodium + $pProtein + $pMacro);
        $rawUncappedPenalty = $uSugar + $uKcal + $uSodium + $pProtein + $pMacro;

        // Trần tăng tuyến tính mượt cho bữa quá ít năng lượng (0.35 -> 0.55)
        if (NutritionRules::lte($kcalRatio, NutritionRules::LOW_ENERGY_CAP_START)) {
            $scoreCap = NutritionRules::LOW_ENERGY_CAP_MIN;
            $lowEnergyWarning = true;
        } elseif (NutritionRules::lt($kcalRatio, NutritionRules::LOW_ENERGY_CAP_END)) {
            $span = NutritionRules::LOW_ENERGY_CAP_END - NutritionRules::LOW_ENERGY_CAP_START;
            $capDelta = NutritionRules::LOW_ENERGY_CAP_MAX - NutritionRules::LOW_ENERGY_CAP_MIN;
            $scoreCap = NutritionRules::roundInt(
                NutritionRules::LOW_ENERGY_CAP_MIN + (($kcalRatio - NutritionRules::LOW_ENERGY_CAP_START) / $span) * $capDelta
            );
            $lowEnergyWarning = false;
        } else {
            $scoreCap = NutritionRules::LOW_ENERGY_CAP_MAX;
            $lowEnergyWarning = false;
        }

        $clampedScore = max(0, min(100, NutritionRules::roundInt($rawScore)));
        $balanceScore = min($scoreCap, $clampedScore);

        // Tỉ lệ Macro thực tế (%)
        $macroKcal = (4.0 * $totals['protein_g']) + (4.0 * $totals['carb_g']) + (9.0 * $totals['fat_g']);
        $macroPct = $macroKcal > 0.0 ? [
            'protein' => NutritionRules::round1(((4.0 * $totals['protein_g']) / $macroKcal) * 100.0),
            'carb'    => NutritionRules::round1(((4.0 * $totals['carb_g']) / $macroKcal) * 100.0),
            'fat'     => NutritionRules::round1(((9.0 * $totals['fat_g']) / $macroKcal) * 100.0),
        ] : ['protein' => 0.0, 'carb' => 0.0, 'fat' => 0.0];

        return [
            'rules_version'          => NutritionRules::RULES_VERSION,
            'is_empty'               => false,
            'targets'                => $targets,
            'totals'                 => $totals,
            'macro_pct'              => $macroPct,
            'metric_ratios'          => [
                'kcal'         => NutritionRules::round1($kcalRatio * 100.0),
                'free_sugar_g' => NutritionRules::round1($sugarRatio * 100.0),
                'sodium_mg'    => NutritionRules::round1($sodiumRatio * 100.0),
                'protein_g'    => NutritionRules::round1($proteinRatio * 100.0),
            ],
            'allergens'              => $trayAllergens,
            'conflicting_allergens'  => $conflictingAllergens,
            'all_allergens_verified' => $allAllergensVerified,
            'active_conditions'      => $activeConditions,
            'red_metrics'            => $redMetrics,
            'yellow_metrics'         => $yellowMetrics,
            'safety_status'          => $safetyStatus,
            'safety_reasons'         => $safetyReasons,
            'suppress_score_praise'  => $suppressScorePraise,
            'penalties'              => [
                'P_sugar'   => NutritionRules::round1($pSugar),
                'P_kcal'    => NutritionRules::round1($pKcal),
                'P_sodium'  => NutritionRules::round1($pSodium),
                'P_protein' => NutritionRules::round1($pProtein),
                'P_macro'   => NutritionRules::round1($pMacro),
                'U_sugar'   => NutritionRules::round1($uSugar),
                'U_kcal'    => NutritionRules::round1($uKcal),
                'U_sodium'  => NutritionRules::round1($uSodium),
            ],
            'raw_score'              => NutritionRules::round1($rawScore),
            'raw_uncapped_penalty'   => NutritionRules::round1($rawUncappedPenalty),
            'raw_uncapped_penalty_exact' => $rawUncappedPenalty,
            'score_cap'              => $scoreCap,
            'low_energy_warning'     => $lowEnergyWarning,
            'balance_score'          => $balanceScore,
            'active_item_count'      => count($activeComputed),
            'archived_items'         => $archivedItems,
        ];
    }

    /**
     * @param array<string, mixed> $profile
     * @param array<int, string>   $conditions
     * @return array<string, int|float|string>
     */
    private static function resolveTargets(array $profile, array $conditions): array
    {
        $defaults = self::getDefaultTargets($conditions);
        $raw = $profile['targets'] ?? null;
        if (!is_array($raw)) {
            return $defaults;
        }

        return [
            'rules_version'    => (string)($raw['rules_version'] ?? NutritionRules::RULES_VERSION),
            'target_kcal'      => isset($raw['target_kcal']) ? (int)$raw['target_kcal'] : (int)$defaults['target_kcal'],
            'target_protein_g' => isset($raw['target_protein_g']) ? (int)$raw['target_protein_g'] : (int)$defaults['target_protein_g'],
            'target_carb_g'    => isset($raw['target_carb_g']) ? (int)$raw['target_carb_g'] : (int)$defaults['target_carb_g'],
            'target_fat_g'     => isset($raw['target_fat_g']) ? (int)$raw['target_fat_g'] : (int)$defaults['target_fat_g'],
            'max_free_sugar_g' => isset($raw['max_free_sugar_g']) ? (float)$raw['max_free_sugar_g'] : (float)$defaults['max_free_sugar_g'],
            'max_sodium_mg'    => isset($raw['max_sodium_mg']) ? (int)$raw['max_sodium_mg'] : (int)$defaults['max_sodium_mg'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<int, string>
     */
    public static function extractListField(array $row, string $primaryKey, string $fallbackKey): array
    {
        $val = $row[$primaryKey] ?? ($row[$fallbackKey] ?? []);
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            $val = is_array($decoded) ? $decoded : [];
        }
        return is_array($val) ? self::normalizeStringList($val) : [];
    }

    /**
     * @param array<int, mixed> $list
     * @return array<int, string>
     */
    public static function normalizeStringList(array $list): array
    {
        $out = [];
        foreach ($list as $item) {
            if (is_string($item) && trim($item) !== '') {
                $out[] = trim($item);
            }
        }
        return self::uniqueSorted($out);
    }

    /**
     * @param array<int, string> $list
     * @return array<int, string>
     */
    public static function uniqueSorted(array $list): array
    {
        $unique = array_values(array_unique($list));
        sort($unique);
        return $unique;
    }
}
