<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Nguồn hằng số & quy ước toán học duy nhất cho toàn hệ thống (PROJECT_SPEC §4.1).
 * Xuất JSON qua toClientConfig() để nutrition-engine.js dùng chung 1:1.
 */
final class NutritionRules
{
    public const string RULES_VERSION = '1.0';
    public const float EPSILON = 1e-9;

    public const int AGE_MIN = 18;
    public const int AGE_MAX = 100;
    public const int HEIGHT_MIN_CM = 100;
    public const int HEIGHT_MAX_CM = 230;
    public const float WEIGHT_MIN_KG = 30.0;
    public const float WEIGHT_MAX_KG = 200.0;
    public const float BMI_UNDERWEIGHT_LIMIT = 18.5;

    /** @var array<string, float> */
    public const array ACTIVITY_FACTORS = [
        'sedentary' => 1.2,
        'light'     => 1.375,
        'moderate'  => 1.55,
        'active'    => 1.725,
    ];

    /** @var array<string, int> */
    public const array DAILY_FLOOR = [
        'male'   => 1500,
        'female' => 1200,
    ];

    /** @var array<string, int> */
    public const array GOAL_CALORIE_ADJUSTMENT = [
        'lose_weight' => -400,
        'maintain'    => 0,
        'gain_muscle' => 250,
    ];

    /** @var array<string, float> */
    public const array BREAKFAST_RATIOS = [
        'lose_weight' => 0.25,
        'maintain'    => 0.27,
        'gain_muscle' => 0.30,
    ];

    /** @var array<string, float> */
    public const array MACRO_RATIOS = [
        'protein' => 0.20,
        'carb'    => 0.55,
        'fat'     => 0.25,
    ];

    /** @var array<string, int|float> */
    public const array DEFAULT_TARGETS = [
        'target_kcal'      => 500,
        'target_protein_g' => 25,
        'target_carb_g'    => 69,
        'target_fat_g'     => 14,
        'max_free_sugar_g' => 10.0,
        'max_sodium_mg'    => 600,
    ];

    /** @var array<string, array<string, int|float>> */
    public const array CONDITION_LIMITS = [
        'prediabetes'  => ['max_free_sugar_g' => 6.0],
        'hypertension' => ['max_sodium_mg' => 500],
    ];

    /** @var array<string, int> */
    public const array PENALTY_WEIGHTS = [
        'sugar'   => 25,
        'kcal'    => 25,
        'sodium'  => 20,
        'protein' => 15,
        'macro'   => 15,
    ];

    public const float SAFETY_YELLOW_RATIO = 1.0;
    public const float SAFETY_RED_RATIO = 1.5;

    public const float CALORIE_LOW_RATIO = 0.70;
    public const float PROTEIN_MIN_RATIO = 0.75;
    public const float FAT_MAX_RATIO = 1.20;
    public const float CARB_KCAL_MAX_RATIO = 0.70;

    public const float LOW_ENERGY_CAP_START = 0.35;
    public const float LOW_ENERGY_CAP_END = 0.55;
    public const int LOW_ENERGY_CAP_MIN = 45;
    public const int LOW_ENERGY_CAP_MAX = 100;

    public const float SMART_SWAP_MIN_IMPROVEMENT = 0.15;
    public const int SMART_SWAP_MAX_SUGGESTIONS = 3;

    public const int TRAY_MAX_ITEM_QTY = 5;
    public const int TRAY_MAX_TOTAL_QTY = 15;

    /** @var array<string, array{condition: string, severity: string, label: string}> */
    public const array FALLBACK_QUALITATIVE_RISKS = [
        'stomach_spicy'          => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Cay / sa tế kích ứng dạ dày'],
        'stomach_acidic'         => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Chua kích ứng dạ dày'],
        'stomach_fried_fat'      => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Chiên ngập dầu khó tiêu'],
        'hypertension_fermented' => ['condition' => 'hypertension', 'severity' => 'yellow', 'label' => 'Chứa mắm đậm / dưa muối'],
    ];

    public static function round1(float $value): float
    {
        $rounded = round($value, 1, PHP_ROUND_HALF_UP);
        return abs($rounded) < 1e-12 ? 0.0 : $rounded;
    }

    public static function roundInt(float $value): int
    {
        return (int)round($value, 0, PHP_ROUND_HALF_UP);
    }

    public static function gt(float $a, float $b): bool
    {
        return ($a - $b) > self::EPSILON;
    }

    public static function gte(float $a, float $b): bool
    {
        return ($a - $b) >= -self::EPSILON;
    }

    public static function lt(float $a, float $b): bool
    {
        return ($b - $a) > self::EPSILON;
    }

    public static function lte(float $a, float $b): bool
    {
        return ($b - $a) >= -self::EPSILON;
    }

    /**
     * Trả về bản đồ 4 mã rủi ro định tính từ config/app.php (có fallback an toàn).
     *
     * @return array<string, array{condition: string, severity: string, label: string}>
     */
    public static function qualitativeRisks(): array
    {
        if (function_exists('config')) {
            $risks = config('qualitative_risks');
            if (is_array($risks) && $risks !== []) {
                return $risks;
            }
        }
        return self::FALLBACK_QUALITATIVE_RISKS;
    }

    /**
     * Xuất toàn bộ cấu hình quy tắc cho Client JS (nutrition-engine.js).
     *
     * @return array<string, mixed>
     */
    public static function toClientConfig(): array
    {
        $allergens = function_exists('config') ? config('allergens', []) : [];
        $conditions = function_exists('config') ? config('conditions', []) : [];

        return [
            'rules_version'              => self::RULES_VERSION,
            'epsilon'                    => self::EPSILON,
            'age_min'                    => self::AGE_MIN,
            'age_max'                    => self::AGE_MAX,
            'height_min_cm'              => self::HEIGHT_MIN_CM,
            'height_max_cm'              => self::HEIGHT_MAX_CM,
            'weight_min_kg'              => self::WEIGHT_MIN_KG,
            'weight_max_kg'              => self::WEIGHT_MAX_KG,
            'bmi_underweight_limit'      => self::BMI_UNDERWEIGHT_LIMIT,
            'activity_factors'           => self::ACTIVITY_FACTORS,
            'daily_floor'                => self::DAILY_FLOOR,
            'goal_calorie_adjustment'    => self::GOAL_CALORIE_ADJUSTMENT,
            'breakfast_ratios'           => self::BREAKFAST_RATIOS,
            'macro_ratios'               => self::MACRO_RATIOS,
            'default_targets'            => self::DEFAULT_TARGETS,
            'condition_limits'           => self::CONDITION_LIMITS,
            'penalty_weights'            => self::PENALTY_WEIGHTS,
            'safety_yellow_ratio'        => self::SAFETY_YELLOW_RATIO,
            'safety_red_ratio'           => self::SAFETY_RED_RATIO,
            'calorie_low_ratio'          => self::CALORIE_LOW_RATIO,
            'protein_min_ratio'          => self::PROTEIN_MIN_RATIO,
            'fat_max_ratio'              => self::FAT_MAX_RATIO,
            'carb_kcal_max_ratio'        => self::CARB_KCAL_MAX_RATIO,
            'low_energy_cap_start'       => self::LOW_ENERGY_CAP_START,
            'low_energy_cap_end'         => self::LOW_ENERGY_CAP_END,
            'low_energy_cap_min'         => self::LOW_ENERGY_CAP_MIN,
            'low_energy_cap_max'         => self::LOW_ENERGY_CAP_MAX,
            'smart_swap_min_improvement' => self::SMART_SWAP_MIN_IMPROVEMENT,
            'smart_swap_max_suggestions' => self::SMART_SWAP_MAX_SUGGESTIONS,
            'tray_max_item_qty'          => self::TRAY_MAX_ITEM_QTY,
            'tray_max_total_qty'         => self::TRAY_MAX_TOTAL_QTY,
            'qualitative_risks'          => self::qualitativeRisks(),
            'allergens'                  => is_array($allergens) ? $allergens : [],
            'conditions'                 => is_array($conditions) ? $conditions : [],
        ];
    }
}
