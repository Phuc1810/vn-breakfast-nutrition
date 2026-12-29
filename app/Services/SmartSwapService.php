<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Engine gợi ý và áp dụng Smart Swap 1 chạm (PROJECT_SPEC §4.1d).
 * Đảm bảo lọc đủ 4 điều kiện, dedupe cùng đích, sắp xếp tất định (priority ASC, id ASC).
 */
final class SmartSwapService
{
    /**
     * Áp dụng 1 quy tắc Smart Swap lên bản sao Khay bữa sáng (immutable).
     *
     * Định dạng mỗi dòng Khay: ['dish_id' => int, 'qty' => int, 'modifier_ids' => int[]]
     *
     * @param array<int, array<string, mixed>>        $trayLines
     * @param int                                     $lineIndex
     * @param array<string, mixed>                    $swap
     * @param array<int, array<string, mixed>>        $dishesById
     * @param array<int, array<string, mixed>>        $modifiersById
     * @return array<int, array<string, mixed>>|null  Trả null nếu swap không hợp lệ hoặc không tạo thay đổi
     */
    public static function applySwapToTray(
        array $trayLines,
        int $lineIndex,
        array $swap,
        array $dishesById,
        array $modifiersById
    ): ?array {
        if (!isset($trayLines[$lineIndex])) {
            return null;
        }

        $sourceLine = $trayLines[$lineIndex];
        $sourceDishId = (int)($sourceLine['dish_id'] ?? 0);
        $qty = max(1, min(NutritionRules::TRAY_MAX_ITEM_QTY, (int)($sourceLine['qty'] ?? 1)));
        $currentMods = array_values(array_unique(array_map('intval', is_array($sourceLine['modifier_ids'] ?? null) ? $sourceLine['modifier_ids'] : [])));
        sort($currentMods);

        $targetModifierId = isset($swap['target_modifier_id']) && $swap['target_modifier_id'] !== null
            ? (int)$swap['target_modifier_id']
            : null;
        $targetDishId = isset($swap['target_dish_id']) && $swap['target_dish_id'] !== null
            ? (int)$swap['target_dish_id']
            : null;

        // Phải có đúng 1 đích (XOR)
        if (($targetModifierId !== null) === ($targetDishId !== null)) {
            return null;
        }

        // Sao chép Khay mới (immutable)
        $nextTray = [];
        foreach ($trayLines as $idx => $line) {
            $mods = array_values(array_unique(array_map('intval', is_array($line['modifier_ids'] ?? null) ? $line['modifier_ids'] : [])));
            sort($mods);
            $nextTray[$idx] = [
                'dish_id'      => (int)($line['dish_id'] ?? 0),
                'qty'          => max(1, min(NutritionRules::TRAY_MAX_ITEM_QTY, (int)($line['qty'] ?? 1))),
                'modifier_ids' => $mods,
            ];
        }

        if ($targetModifierId !== null) {
            $mod = $modifiersById[$targetModifierId] ?? null;
            if (!is_array($mod)) {
                return null;
            }
            if ((int)($mod['dish_id'] ?? 0) !== $sourceDishId) {
                return null;
            }
            if ((string)($mod['status'] ?? 'active') !== 'active') {
                return null;
            }
            if (in_array($targetModifierId, $currentMods, true)) {
                return null; // Đã bật sẵn -> không tạo thay đổi
            }

            $targetGroup = isset($mod['group_code']) && $mod['group_code'] !== '' ? (string)$mod['group_code'] : null;
            $targetExclusive = !empty($mod['is_exclusive']);

            $filteredMods = [];
            foreach ($currentMods as $existingId) {
                $existingMod = $modifiersById[$existingId] ?? null;
                if ($targetGroup !== null && is_array($existingMod)) {
                    $existingGroup = isset($existingMod['group_code']) && $existingMod['group_code'] !== ''
                        ? (string)$existingMod['group_code']
                        : null;
                    $existingExclusive = !empty($existingMod['is_exclusive']);
                    if ($existingGroup === $targetGroup && ($targetExclusive || $existingExclusive)) {
                        continue; // Tự gỡ modifier xung đột cùng group_code
                    }
                }
                $filteredMods[] = $existingId;
            }

            $filteredMods[] = $targetModifierId;
            $filteredMods = array_values(array_unique($filteredMods));
            sort($filteredMods);

            $nextTray[$lineIndex]['modifier_ids'] = $filteredMods;
            $nextTray[$lineIndex]['qty'] = $qty;

            return self::consolidateIdenticalLines($nextTray);
        }

        // Trường hợp target_dish_id
        $targetDish = $dishesById[$targetDishId] ?? null;
        if (!is_array($targetDish) || (string)($targetDish['status'] ?? 'published') !== 'published') {
            return null;
        }
        if ($targetDishId === $sourceDishId && $currentMods === []) {
            return null;
        }

        // Tìm xem món đích (với danh sách modifier rỗng) đã có sẵn ở dòng khác trong Khay chưa
        $existingTargetIdx = null;
        foreach ($nextTray as $idx => $line) {
            if ($idx === $lineIndex) {
                continue;
            }
            if ($line['dish_id'] === $targetDishId && $line['modifier_ids'] === []) {
                $existingTargetIdx = $idx;
                break;
            }
        }

        if ($existingTargetIdx !== null) {
            $nextTray[$existingTargetIdx]['qty'] = min(
                NutritionRules::TRAY_MAX_ITEM_QTY,
                $nextTray[$existingTargetIdx]['qty'] + $qty
            );
            array_splice($nextTray, $lineIndex, 1);
            return array_values($nextTray);
        }

        $nextTray[$lineIndex] = [
            'dish_id'      => $targetDishId,
            'qty'          => $qty,
            'modifier_ids' => [],
        ];

        return array_values($nextTray);
    }

    /**
     * Đề xuất tối đa 3 gợi ý Smart Swap hợp lệ cho Khay hiện tại (PROJECT_SPEC §4.1d).
     *
     * @param array<int, array<string, mixed>> $trayLines
     * @param array<string, mixed>             $profile
     * @param array<int, array<string, mixed>> $swaps
     * @param array<int, array<string, mixed>> $dishesById
     * @param array<int, array<string, mixed>> $modifiersById
     * @return array<int, array<string, mixed>>
     */
    public static function suggest(
        array $trayLines,
        array $profile,
        array $swaps,
        array $dishesById,
        array $modifiersById
    ): array {
        $hydratedBefore = self::hydrateTray($trayLines, $dishesById, $modifiersById);
        $before = NutritionService::analyzeTray($hydratedBefore, $profile);
        if (!empty($before['is_empty'])) {
            return [];
        }

        $userAllergies = NutritionService::normalizeStringList(is_array($profile['allergies'] ?? null) ? $profile['allergies'] : []);
        $hasOtherAllergen = in_array('other', $userAllergies, true);
        $userSpecificAllergies = array_values(array_filter(
            $userAllergies,
            static fn(string $c): bool => $c !== 'other'
        ));

        $targets = $before['targets'];
        $totalsBefore = $before['totals'];

        $triggerSugar = NutritionRules::gt((float)$totalsBefore['free_sugar_g'], (float)$targets['max_free_sugar_g']);
        $triggerSodium = NutritionRules::gt((float)$totalsBefore['sodium_mg'], (float)$targets['max_sodium_mg']);
        $triggerKcalHigh = NutritionRules::gt((float)$totalsBefore['kcal'], (float)$targets['target_kcal']);
        $triggerKcalLow = NutritionRules::lt((float)$totalsBefore['kcal'], NutritionRules::CALORIE_LOW_RATIO * (float)$targets['target_kcal']);
        $triggerProtein = NutritionRules::lt((float)$totalsBefore['protein_g'], NutritionRules::PROTEIN_MIN_RATIO * (float)$targets['target_protein_g']);
        $triggerAllergen = $before['conflicting_allergens'] !== [];

        $beforeConditionCounts = self::countConditionsByGroup($before['active_conditions']);
        $beforeRedConditionCodes = self::extractRedConditionCodes($before['active_conditions']);

        $candidatesByKey = [];

        foreach ($trayLines as $lineIndex => $line) {
            $sourceDishId = (int)($line['dish_id'] ?? 0);
            $sourceDish = $dishesById[$sourceDishId] ?? null;
            if (!is_array($sourceDish) || (string)($sourceDish['status'] ?? 'published') !== 'published') {
                continue;
            }

            $lineMods = self::resolveModifiersForLine($line, $modifiersById);
            $lineComputedBefore = NutritionService::calculateDishWithModifiers($sourceDish, $lineMods, max(1, (int)($line['qty'] ?? 1)));
            $lineConflictingAllergens = array_values(array_intersect($lineComputedBefore['allergens'], $userSpecificAllergies));

            foreach ($swaps as $swap) {
                if (!is_array($swap)) {
                    continue;
                }
                if ((string)($swap['status'] ?? 'active') !== 'active') {
                    continue;
                }
                if ((int)($swap['source_dish_id'] ?? 0) !== $sourceDishId) {
                    continue;
                }

                $trigger = (string)($swap['trigger_metric'] ?? '');
                $condCode = isset($swap['condition_code']) && $swap['condition_code'] !== ''
                    ? (string)$swap['condition_code']
                    : null;

                // Kiểm tra trigger có đang kích hoạt không
                $isTriggered = match ($trigger) {
                    'sugar'     => $triggerSugar,
                    'sodium'    => $triggerSodium,
                    'kcal'      => $triggerKcalHigh || $triggerKcalLow,
                    'protein'   => $triggerProtein,
                    'condition' => $condCode !== null && ($beforeConditionCounts[$condCode] ?? 0) > 0,
                    'allergen'  => $triggerAllergen && $lineConflictingAllergens !== [],
                    default     => false,
                };

                if (!$isTriggered) {
                    continue;
                }

                $simulatedTray = self::applySwapToTray($trayLines, $lineIndex, $swap, $dishesById, $modifiersById);
                if ($simulatedTray === null) {
                    continue;
                }

                $hydratedAfter = self::hydrateTray($simulatedTray, $dishesById, $modifiersById);
                $after = NutritionService::analyzeTray($hydratedAfter, $profile);
                if (!empty($after['is_empty'])) {
                    continue;
                }

                // Kiểm tra đích hợp lệ cho Điều kiện #4 (dị ứng & allergen_verified)
                $targetDishId = isset($swap['target_dish_id']) && $swap['target_dish_id'] !== null ? (int)$swap['target_dish_id'] : null;
                $targetModifierId = isset($swap['target_modifier_id']) && $swap['target_modifier_id'] !== null ? (int)$swap['target_modifier_id'] : null;
                $targetDish = $targetDishId !== null ? ($dishesById[$targetDishId] ?? null) : $sourceDish;
                if (!is_array($targetDish)) {
                    continue;
                }

                $targetResultLine = self::findResultingLineAfterSwap($simulatedTray, $lineIndex, $targetDishId, $targetModifierId);
                $targetAllergens = [];
                if ($targetResultLine !== null) {
                    $tDish = $dishesById[(int)$targetResultLine['dish_id']] ?? $targetDish;
                    $tMods = self::resolveModifiersForLine($targetResultLine, $modifiersById);
                    $tComputed = NutritionService::calculateDishWithModifiers($tDish, $tMods, 1);
                    $targetAllergens = $tComputed['allergens'];
                }

                // =============================================================
                // ĐIỀU KIỆN 4: An toàn dị ứng & yêu cầu allergen_verified
                // =============================================================
                if (array_intersect($targetAllergens, $userSpecificAllergies) !== []) {
                    continue;
                }
                if (($userSpecificAllergies !== [] || $trigger === 'allergen') && empty($targetDish['allergen_verified'])) {
                    continue;
                }

                // =============================================================
                // ĐIỀU KIỆN 1: Giải quyết đúng nguyên nhân kích hoạt
                // =============================================================
                $totalsAfter = $after['totals'];
                $cond1Pass = false;

                if ($trigger === 'sugar') {
                    $b = (float)$totalsBefore['free_sugar_g'];
                    $a = (float)$totalsAfter['free_sugar_g'];
                    $cond1Pass = NutritionRules::gt($b, 0.0) && NutritionRules::gte(($b - $a) / $b, NutritionRules::SMART_SWAP_MIN_IMPROVEMENT);
                } elseif ($trigger === 'sodium') {
                    $b = (float)$totalsBefore['sodium_mg'];
                    $a = (float)$totalsAfter['sodium_mg'];
                    $cond1Pass = NutritionRules::gt($b, 0.0) && NutritionRules::gte(($b - $a) / $b, NutritionRules::SMART_SWAP_MIN_IMPROVEMENT);
                } elseif ($trigger === 'kcal') {
                    $b = (float)$totalsBefore['kcal'];
                    $a = (float)$totalsAfter['kcal'];
                    if ($triggerKcalHigh) {
                        $cond1Pass = NutritionRules::gt($b, 0.0) && NutritionRules::gte(($b - $a) / $b, NutritionRules::SMART_SWAP_MIN_IMPROVEMENT);
                    } else {
                        $minKcal = NutritionRules::CALORIE_LOW_RATIO * (float)$targets['target_kcal'];
                        $cond1Pass = (NutritionRules::gt($b, 0.0) && NutritionRules::gte(($a - $b) / $b, NutritionRules::SMART_SWAP_MIN_IMPROVEMENT))
                            || NutritionRules::gte($a, $minKcal);
                    }
                } elseif ($trigger === 'protein') {
                    $b = (float)$totalsBefore['protein_g'];
                    $a = (float)$totalsAfter['protein_g'];
                    $minPro = NutritionRules::PROTEIN_MIN_RATIO * (float)$targets['target_protein_g'];
                    $cond1Pass = (NutritionRules::gt($b, 0.0) && NutritionRules::gte(($a - $b) / $b, NutritionRules::SMART_SWAP_MIN_IMPROVEMENT))
                        || NutritionRules::gte($a, $minPro);
                } elseif ($trigger === 'condition' && $condCode !== null) {
                    $afterCounts = self::countConditionsByGroup($after['active_conditions']);
                    $cond1Pass = ($afterCounts[$condCode] ?? 0) < ($beforeConditionCounts[$condCode] ?? 0);
                } elseif ($trigger === 'allergen') {
                    $cond1Pass = count($after['conflicting_allergens']) < count($before['conflicting_allergens']);
                }

                if (!$cond1Pass) {
                    continue;
                }

                // =============================================================
                // ĐIỀU KIỆN 2: Cải thiện dinh dưỡng theo loại trigger (dùng raw_uncapped_penalty)
                // =============================================================
                $beforePenalty = (float)$before['raw_uncapped_penalty_exact'];
                $afterPenalty = (float)$after['raw_uncapped_penalty_exact'];

                $cond2Pass = match ($trigger) {
                    'sugar', 'sodium', 'kcal', 'protein' => NutritionRules::lt($afterPenalty, $beforePenalty),
                    'condition' => NutritionRules::lte($afterPenalty, $beforePenalty)
                        && (int)$after['balance_score'] >= (int)$before['balance_score'],
                    'allergen' => true,
                    default => false,
                };

                if (!$cond2Pass) {
                    continue;
                }

                // =============================================================
                // ĐIỀU KIỆN 3: Không làm phát sinh chỉ số Đỏ mới (định lượng + định tính Đỏ)
                // =============================================================
                $newRedMetrics = array_diff($after['red_metrics'], $before['red_metrics']);
                if ($newRedMetrics !== []) {
                    continue;
                }

                $afterRedCondCodes = self::extractRedConditionCodes($after['active_conditions']);
                $newRedCondCodes = array_diff($afterRedCondCodes, $beforeRedConditionCodes);
                if ($newRedCondCodes !== []) {
                    continue;
                }

                // Đạt cả 4 điều kiện -> tạo ứng viên & dedupe giữ priority nhỏ nhất (tie-break: swap.id ASC)
                $swapId = (int)($swap['id'] ?? 0);
                $priority = (int)($swap['priority'] ?? 10);
                $dedupeKey = sprintf('%d:m:%s:d:%s', $lineIndex, (string)($targetModifierId ?? 'none'), (string)($targetDishId ?? 'none'));

                $candidate = [
                    'swap_id'              => $swapId,
                    'line_index'           => $lineIndex,
                    'source_dish_id'       => $sourceDishId,
                    'trigger_metric'       => $trigger,
                    'condition_code'       => $condCode,
                    'target_dish_id'       => $targetDishId,
                    'target_modifier_id'   => $targetModifierId,
                    'reason_vi'            => (string)($swap['reason_vi'] ?? ''),
                    'priority'             => $priority,
                    'unverified_for_other' => $hasOtherAllergen,
                    'delta_preview'        => [
                        'kcal'          => NutritionRules::round1((float)$totalsAfter['kcal'] - (float)$totalsBefore['kcal']),
                        'free_sugar_g'  => NutritionRules::round1((float)$totalsAfter['free_sugar_g'] - (float)$totalsBefore['free_sugar_g']),
                        'sodium_mg'     => (int)$totalsAfter['sodium_mg'] - (int)$totalsBefore['sodium_mg'],
                        'protein_g'     => NutritionRules::round1((float)$totalsAfter['protein_g'] - (float)$totalsBefore['protein_g']),
                        'balance_score' => (int)$after['balance_score'] - (int)$before['balance_score'],
                    ],
                ];

                if (!isset($candidatesByKey[$dedupeKey])) {
                    $candidatesByKey[$dedupeKey] = $candidate;
                } else {
                    $prev = $candidatesByKey[$dedupeKey];
                    $isBetter = ($candidate['priority'] < $prev['priority'])
                        || ($candidate['priority'] === $prev['priority'] && $candidate['swap_id'] < $prev['swap_id']);
                    if ($isBetter) {
                        $candidatesByKey[$dedupeKey] = $candidate;
                    }
                }
            }
        }

        $results = array_values($candidatesByKey);
        usort($results, static function (array $a, array $b): int {
            return ($a['priority'] <=> $b['priority']) ?: ($a['swap_id'] <=> $b['swap_id']);
        });

        return array_slice($results, 0, NutritionRules::SMART_SWAP_MAX_SUGGESTIONS);
    }

    /**
     * @param array<int, array<string, mixed>> $trayLines
     * @return array<int, array<string, mixed>>
     */
    private static function consolidateIdenticalLines(array $trayLines): array
    {
        $merged = [];
        $indexByKey = [];

        foreach ($trayLines as $line) {
            $mods = $line['modifier_ids'];
            sort($mods);
            $key = $line['dish_id'] . ':' . implode(',', $mods);
            if (isset($indexByKey[$key])) {
                $existingIdx = $indexByKey[$key];
                $merged[$existingIdx]['qty'] = min(
                    NutritionRules::TRAY_MAX_ITEM_QTY,
                    $merged[$existingIdx]['qty'] + $line['qty']
                );
            } else {
                $indexByKey[$key] = count($merged);
                $merged[] = [
                    'dish_id'      => $line['dish_id'],
                    'qty'          => $line['qty'],
                    'modifier_ids' => $mods,
                ];
            }
        }

        return $merged;
    }

    /**
     * @param array<int, array<string, mixed>> $trayLines
     * @param array<int, array<string, mixed>> $dishesById
     * @param array<int, array<string, mixed>> $modifiersById
     * @return array<int, array<string, mixed>>
     */
    private static function hydrateTray(array $trayLines, array $dishesById, array $modifiersById): array
    {
        $hydrated = [];
        foreach ($trayLines as $line) {
            $dishId = (int)($line['dish_id'] ?? 0);
            if (!isset($dishesById[$dishId])) {
                continue;
            }
            $hydrated[] = [
                'dish'      => $dishesById[$dishId],
                'modifiers' => self::resolveModifiersForLine($line, $modifiersById),
                'qty'       => max(1, (int)($line['qty'] ?? 1)),
            ];
        }
        return $hydrated;
    }

    /**
     * @param array<string, mixed>             $line
     * @param array<int, array<string, mixed>> $modifiersById
     * @return array<int, array<string, mixed>>
     */
    private static function resolveModifiersForLine(array $line, array $modifiersById): array
    {
        $mods = [];
        foreach (is_array($line['modifier_ids'] ?? null) ? $line['modifier_ids'] : [] as $mid) {
            $id = (int)$mid;
            if (isset($modifiersById[$id])) {
                $mods[] = $modifiersById[$id];
            }
        }
        return $mods;
    }

    /**
     * @param array<int, array<string, mixed>> $simulatedTray
     * @return array<string, mixed>|null
     */
    private static function findResultingLineAfterSwap(
        array $simulatedTray,
        int $lineIndex,
        ?int $targetDishId,
        ?int $targetModifierId
    ): ?array {
        if ($targetDishId !== null) {
            foreach ($simulatedTray as $line) {
                if ((int)$line['dish_id'] === $targetDishId && $line['modifier_ids'] === []) {
                    return $line;
                }
            }
        }
        if ($targetModifierId !== null) {
            foreach ($simulatedTray as $line) {
                if (in_array($targetModifierId, $line['modifier_ids'], true)) {
                    return $line;
                }
            }
        }
        return $simulatedTray[$lineIndex] ?? null;
    }

    /**
     * @param array<int, array<string, string>> $activeConditions
     * @return array<string, int>
     */
    private static function countConditionsByGroup(array $activeConditions): array
    {
        $counts = [];
        foreach ($activeConditions as $c) {
            $group = $c['condition'];
            $counts[$group] = ($counts[$group] ?? 0) + 1;
        }
        return $counts;
    }

    /**
     * @param array<int, array<string, string>> $activeConditions
     * @return array<int, string>
     */
    private static function extractRedConditionCodes(array $activeConditions): array
    {
        $codes = [];
        foreach ($activeConditions as $c) {
            if (($c['severity'] ?? '') === 'red') {
                $codes[] = $c['code'];
            }
        }
        sort($codes);
        return $codes;
    }
}
