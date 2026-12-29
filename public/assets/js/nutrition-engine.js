/**
 * Client-side Nutrition & Smart Swap Engine (Task 1A.2 — PROJECT_SPEC §4.1)
 * Cài đặt đồng nhất 1:1 với App\Services\NutritionRules, NutritionService & SmartSwapService.
 * Chuẩn UMD: dùng trực tiếp trên Browser (window.NutritionEngine) và Node.js (require()).
 */
(function (root, factory) {
    'use strict';
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.NutritionEngine = factory();
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const DEFAULT_RULES_CONFIG = Object.freeze({
        rules_version: '1.0',
        epsilon: 1e-9,
        age_min: 18,
        age_max: 100,
        height_min_cm: 100,
        height_max_cm: 230,
        weight_min_kg: 30.0,
        weight_max_kg: 200.0,
        bmi_underweight_limit: 18.5,
        activity_factors: {
            sedentary: 1.2,
            light: 1.375,
            moderate: 1.55,
            active: 1.725,
        },
        daily_floor: {
            male: 1500,
            female: 1200,
        },
        goal_calorie_adjustment: {
            lose_weight: -400,
            maintain: 0,
            gain_muscle: 250,
        },
        breakfast_ratios: {
            lose_weight: 0.25,
            maintain: 0.27,
            gain_muscle: 0.30,
        },
        macro_ratios: {
            protein: 0.20,
            carb: 0.55,
            fat: 0.25,
        },
        default_targets: {
            target_kcal: 500,
            target_protein_g: 25,
            target_carb_g: 69,
            target_fat_g: 14,
            max_free_sugar_g: 10.0,
            max_sodium_mg: 600,
        },
        condition_limits: {
            prediabetes: { max_free_sugar_g: 6.0 },
            hypertension: { max_sodium_mg: 500 },
        },
        penalty_weights: {
            sugar: 25,
            kcal: 25,
            sodium: 20,
            protein: 15,
            macro: 15,
        },
        safety_yellow_ratio: 1.0,
        safety_red_ratio: 1.5,
        calorie_low_ratio: 0.70,
        protein_min_ratio: 0.75,
        fat_max_ratio: 1.20,
        carb_kcal_max_ratio: 0.70,
        low_energy_cap_start: 0.35,
        low_energy_cap_end: 0.55,
        low_energy_cap_min: 45,
        low_energy_cap_max: 100,
        smart_swap_min_improvement: 0.15,
        smart_swap_max_suggestions: 3,
        tray_max_item_qty: 5,
        tray_max_total_qty: 15,
        qualitative_risks: {
            stomach_spicy: { condition: 'stomach', severity: 'red', label: 'Cay / sa tế kích ứng dạ dày' },
            stomach_acidic: { condition: 'stomach', severity: 'red', label: 'Chua kích ứng dạ dày' },
            stomach_fried_fat: { condition: 'stomach', severity: 'red', label: 'Chiên ngập dầu khó tiêu' },
            hypertension_fermented: { condition: 'hypertension', severity: 'yellow', label: 'Chứa mắm đậm / dưa muối' },
        },
    });

    function mergeConfig(customConfig) {
        if (!customConfig || typeof customConfig !== 'object') {
            return DEFAULT_RULES_CONFIG;
        }
        return Object.assign({}, DEFAULT_RULES_CONFIG, customConfig);
    }

    function createEngine(customConfig) {
        const cfg = mergeConfig(customConfig);
        const EPS = Number(cfg.epsilon || 1e-9);

        function round1(value) {
            const num = Number(value);
            const sign = num < 0 ? -1 : 1;
            const abs = Math.abs(num);
            const rounded = sign * (Math.floor(abs * 10 + 0.5 + 1e-9) / 10);
            return Math.abs(rounded) < 1e-12 ? 0 : rounded;
        }

        function roundInt(value) {
            const num = Number(value);
            const sign = num < 0 ? -1 : 1;
            const abs = Math.abs(num);
            const rounded = sign * Math.floor(abs + 0.5 + 1e-9);
            return rounded === 0 ? 0 : rounded;
        }

        function gt(a, b) {
            return (a - b) > EPS;
        }

        function gte(a, b) {
            return (a - b) >= -EPS;
        }

        function lt(a, b) {
            return (b - a) > EPS;
        }

        function lte(a, b) {
            return (b - a) >= -EPS;
        }

        function uniqueSortedStrings(list) {
            if (!Array.isArray(list)) return [];
            const set = new Set();
            for (let i = 0; i < list.length; i++) {
                const item = list[i];
                if (typeof item === 'string' && item.trim() !== '') {
                    set.add(item.trim());
                }
            }
            return Array.from(set).sort();
        }

        function uniqueSortedInts(list) {
            if (!Array.isArray(list)) return [];
            const set = new Set();
            for (let i = 0; i < list.length; i++) {
                const n = parseInt(list[i], 10);
                if (!Number.isNaN(n)) {
                    set.add(n);
                }
            }
            return Array.from(set).sort(function (a, b) {
                return a - b;
            });
        }

        function extractListField(row, primaryKey, fallbackKey) {
            if (!row || typeof row !== 'object') return [];
            let val = row[primaryKey] !== undefined ? row[primaryKey] : row[fallbackKey];
            if (typeof val === 'string') {
                try {
                    val = JSON.parse(val);
                } catch (e) {
                    val = [];
                }
            }
            return uniqueSortedStrings(Array.isArray(val) ? val : []);
        }

        function getById(mapObj, id) {
            if (!mapObj || id === null || id === undefined) return null;
            if (Object.prototype.hasOwnProperty.call(mapObj, id)) return mapObj[id];
            const strId = String(id);
            if (Object.prototype.hasOwnProperty.call(mapObj, strId)) return mapObj[strId];
            return null;
        }

        function parseStrictYmd(str) {
            if (typeof str !== 'string') return null;
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(str);
            if (!m) return null;
            const y = parseInt(m[1], 10);
            const mo = parseInt(m[2], 10);
            const d = parseInt(m[3], 10);
            const dt = new Date(Date.UTC(y, mo - 1, d));
            if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== mo - 1 || dt.getUTCDate() !== d) {
                return null;
            }
            return { y: y, mo: mo, d: d };
        }

        function todayVietnamYmd() {
            try {
                return new Intl.DateTimeFormat('en-CA', {
                    timeZone: 'Asia/Ho_Chi_Minh',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                }).format(new Date());
            } catch (e) {
                const now = new Date();
                const vn = new Date(now.getTime() + 7 * 3600 * 1000);
                return vn.toISOString().slice(0, 10);
            }
        }

        function calculateAgeFromBirthDate(birthDate, referenceDate) {
            const dob = parseStrictYmd(birthDate);
            if (!dob) return null;
            const ref = parseStrictYmd(referenceDate || todayVietnamYmd());
            if (!ref) return null;

            if (
                dob.y > ref.y ||
                (dob.y === ref.y && dob.mo > ref.mo) ||
                (dob.y === ref.y && dob.mo === ref.mo && dob.d > ref.d)
            ) {
                return -1;
            }

            let age = ref.y - dob.y;
            if (ref.mo < dob.mo || (ref.mo === dob.mo && ref.d < dob.d)) {
                age -= 1;
            }
            return age;
        }

        function getDefaultTargets(conditions) {
            const conds = uniqueSortedStrings(conditions || []);
            const maxSugar = conds.includes('prediabetes')
                ? Number(cfg.condition_limits.prediabetes.max_free_sugar_g)
                : Number(cfg.default_targets.max_free_sugar_g);
            const maxSodium = conds.includes('hypertension')
                ? parseInt(cfg.condition_limits.hypertension.max_sodium_mg, 10)
                : parseInt(cfg.default_targets.max_sodium_mg, 10);

            return {
                rules_version: cfg.rules_version,
                target_kcal: parseInt(cfg.default_targets.target_kcal, 10),
                target_protein_g: parseInt(cfg.default_targets.target_protein_g, 10),
                target_carb_g: parseInt(cfg.default_targets.target_carb_g, 10),
                target_fat_g: parseInt(cfg.default_targets.target_fat_g, 10),
                max_free_sugar_g: maxSugar,
                max_sodium_mg: maxSodium,
            };
        }

        function calculateTargets(input) {
            const inp = input || {};
            const rejectReasons = [];

            if (inp.is_pregnant_or_lactating) {
                rejectReasons.push('PREGNANT_OR_LACTATING');
            }
            if (inp.has_excluded_medical_condition) {
                rejectReasons.push('EXCLUDED_MEDICAL_CONDITION');
            }

            let age = null;
            if (typeof inp.birth_date === 'string' && inp.birth_date !== '') {
                age = calculateAgeFromBirthDate(inp.birth_date, inp.reference_date || null);
                if (age === null) {
                    rejectReasons.push('INVALID_BIRTH_DATE');
                }
            } else if (inp.age !== undefined && inp.age !== null && inp.age !== '' && !Number.isNaN(Number(inp.age))) {
                age = parseInt(inp.age, 10);
            } else {
                rejectReasons.push('MISSING_AGE');
            }

            if (age !== null) {
                if (age < cfg.age_min) {
                    rejectReasons.push('UNDER_18');
                } else if (age > cfg.age_max) {
                    rejectReasons.push('AGE_OUT_OF_RANGE');
                }
            }

            const gender = String(inp.gender || '');
            if (gender !== 'male' && gender !== 'female') {
                rejectReasons.push('INVALID_GENDER');
            }

            const heightCm = (inp.height_cm !== undefined && inp.height_cm !== null && inp.height_cm !== '' && !Number.isNaN(Number(inp.height_cm)))
                ? Number(inp.height_cm)
                : -1;
            if (lt(heightCm, cfg.height_min_cm) || gt(heightCm, cfg.height_max_cm)) {
                rejectReasons.push('HEIGHT_OUT_OF_RANGE');
            }

            const weightKg = (inp.weight_kg !== undefined && inp.weight_kg !== null && inp.weight_kg !== '' && !Number.isNaN(Number(inp.weight_kg)))
                ? Number(inp.weight_kg)
                : -1;
            if (lt(weightKg, cfg.weight_min_kg) || gt(weightKg, cfg.weight_max_kg)) {
                rejectReasons.push('WEIGHT_OUT_OF_RANGE');
            }

            const activityLevel = String(inp.activity_level || 'light');
            if (!Object.prototype.hasOwnProperty.call(cfg.activity_factors, activityLevel)) {
                rejectReasons.push('INVALID_ACTIVITY_LEVEL');
            }

            const requestedGoal = String(inp.goal || 'maintain');
            if (!Object.prototype.hasOwnProperty.call(cfg.breakfast_ratios, requestedGoal)) {
                rejectReasons.push('INVALID_GOAL');
            }

            if (rejectReasons.length > 0) {
                return {
                    eligible: false,
                    reject_reasons: Array.from(new Set(rejectReasons)),
                    rules_version: cfg.rules_version,
                };
            }

            const conditions = uniqueSortedStrings(inp.conditions || []);

            const heightM = heightCm / 100.0;
            const bmi = round1(weightKg / (heightM * heightM));

            let effectiveGoal = requestedGoal;
            let goalAdjustedForLowBmi = false;
            if (lt(bmi, cfg.bmi_underweight_limit) && requestedGoal === 'lose_weight') {
                effectiveGoal = 'maintain';
                goalAdjustedForLowBmi = true;
            }

            const bmrRaw = (10.0 * weightKg) + (6.25 * heightCm) - (5.0 * age) + (gender === 'male' ? 5.0 : -161.0);
            const bmr = round1(bmrRaw);
            const tdee = roundInt(bmrRaw * cfg.activity_factors[activityLevel]);

            const floorRaw = Math.max(Number(cfg.daily_floor[gender]), bmrRaw);
            const dailyFloor = roundInt(floorRaw);

            let dailyTarget;
            if (effectiveGoal === 'lose_weight') {
                dailyTarget = roundInt(Math.max(floorRaw, tdee + cfg.goal_calorie_adjustment.lose_weight));
            } else if (effectiveGoal === 'gain_muscle') {
                dailyTarget = tdee + cfg.goal_calorie_adjustment.gain_muscle;
            } else {
                dailyTarget = tdee;
            }

            const targetKcal = roundInt(dailyTarget * cfg.breakfast_ratios[effectiveGoal]);
            const targetProtein = roundInt((targetKcal * cfg.macro_ratios.protein) / 4.0);
            const targetCarb = roundInt((targetKcal * cfg.macro_ratios.carb) / 4.0);
            const targetFat = roundInt((targetKcal * cfg.macro_ratios.fat) / 9.0);

            const maxFreeSugar = conditions.includes('prediabetes')
                ? Number(cfg.condition_limits.prediabetes.max_free_sugar_g)
                : Number(cfg.default_targets.max_free_sugar_g);
            const maxSodium = conditions.includes('hypertension')
                ? parseInt(cfg.condition_limits.hypertension.max_sodium_mg, 10)
                : parseInt(cfg.default_targets.max_sodium_mg, 10);

            return {
                eligible: true,
                reject_reasons: [],
                rules_version: cfg.rules_version,
                age: age,
                bmi: bmi,
                bmr: bmr,
                tdee: tdee,
                daily_floor: dailyFloor,
                daily_target: dailyTarget,
                requested_goal: requestedGoal,
                effective_goal: effectiveGoal,
                goal_adjusted_for_low_bmi: goalAdjustedForLowBmi,
                targets: {
                    rules_version: cfg.rules_version,
                    target_kcal: targetKcal,
                    target_protein_g: targetProtein,
                    target_carb_g: targetCarb,
                    target_fat_g: targetFat,
                    max_free_sugar_g: maxFreeSugar,
                    max_sodium_mg: maxSodium,
                },
            };
        }

        function calculateDishWithModifiers(dish, selectedModifiers, qty, allDishModifiers) {
            const q = Math.max(1, parseInt(qty || 1, 10) || 1);
            const dishId = dish && dish.id !== undefined && dish.id !== null ? parseInt(dish.id, 10) : null;

            let kcal = Number(dish.kcal || 0);
            let carb = Number(dish.carb_g || 0);
            let protein = Number(dish.protein_g || 0);
            let fat = Number(dish.fat_g || 0);
            let sugar = Number(dish.free_sugar_g || 0);
            let sodium = parseInt(dish.sodium_mg || 0, 10) || 0;

            const allergens = extractListField(dish, 'allergens_json', 'allergens').slice();
            const cautions = extractListField(dish, 'caution_conditions_json', 'caution_conditions');
            const removedCautions = [];
            const appliedModifierIds = [];
            const removedArchivedModifierIds = [];

            const mods = Array.isArray(selectedModifiers) ? selectedModifiers : [];
            for (let i = 0; i < mods.length; i++) {
                const mod = mods[i];
                if (!mod || typeof mod !== 'object') continue;
                if (dishId !== null && mod.dish_id !== undefined && mod.dish_id !== null && parseInt(mod.dish_id, 10) !== dishId) {
                    continue;
                }
                const modStatus = String(mod.status || 'active');
                if (modStatus !== 'active') {
                    if (mod.id !== undefined && mod.id !== null) {
                        removedArchivedModifierIds.push(parseInt(mod.id, 10));
                    }
                    continue;
                }

                if (mod.id !== undefined && mod.id !== null) {
                    appliedModifierIds.push(parseInt(mod.id, 10));
                }

                kcal += Number(mod.delta_kcal || 0);
                carb += Number(mod.delta_carb_g || 0);
                protein += Number(mod.delta_protein_g || 0);
                fat += Number(mod.delta_fat_g || 0);
                sugar += Number(mod.delta_free_sugar_g || 0);
                sodium += parseInt(mod.delta_sodium_mg || 0, 10) || 0;

                const addedAllergens = extractListField(mod, 'add_allergens_json', 'add_allergens');
                for (let j = 0; j < addedAllergens.length; j++) {
                    allergens.push(addedAllergens[j]);
                }

                const remConds = extractListField(mod, 'remove_conditions_json', 'remove_conditions');
                for (let j = 0; j < remConds.length; j++) {
                    removedCautions.push(remConds[j]);
                }
            }

            const unitKcal = Math.max(0.0, kcal);
            const unitCarb = Math.max(0.0, carb);
            const unitProtein = Math.max(0.0, protein);
            const unitFat = Math.max(0.0, fat);
            const unitSugar = Math.max(0.0, sugar);
            const unitSodium = Math.max(0, sodium);

            const sortedAllergens = uniqueSortedStrings(allergens);
            const removedSet = new Set(uniqueSortedStrings(removedCautions));
            const effectiveCautions = uniqueSortedStrings(cautions).filter(function (c) {
                return !removedSet.has(c);
            });

            appliedModifierIds.sort(function (a, b) { return a - b; });
            removedArchivedModifierIds.sort(function (a, b) { return a - b; });

            let estimatedSodiumWithoutBroth = null;
            const allMods = Array.isArray(allDishModifiers) ? allDishModifiers : [];
            for (let i = 0; i < allMods.length; i++) {
                const cand = allMods[i];
                if (!cand || typeof cand !== 'object') continue;
                if (String(cand.status || 'active') !== 'active') continue;
                const candId = cand.id !== undefined && cand.id !== null ? parseInt(cand.id, 10) : null;
                if (candId !== null && appliedModifierIds.includes(candId)) continue;
                const isBrothMod = cand.pref_key === 'less_broth' || cand.code === 'no_broth';
                const deltaSod = parseInt(cand.delta_sodium_mg || 0, 10) || 0;
                if (isBrothMod && deltaSod < 0) {
                    estimatedSodiumWithoutBroth = Math.max(0, unitSodium + deltaSod) * q;
                    break;
                }
            }

            return {
                dish_id: dishId,
                qty: q,
                applied_modifier_ids: appliedModifierIds,
                removed_archived_modifier_ids: removedArchivedModifierIds,
                totals: {
                    kcal: round1(unitKcal * q),
                    carb_g: round1(unitCarb * q),
                    protein_g: round1(unitProtein * q),
                    fat_g: round1(unitFat * q),
                    free_sugar_g: round1(unitSugar * q),
                    sodium_mg: unitSodium * q,
                },
                allergens: sortedAllergens,
                allergen_verified: Boolean(dish.allergen_verified),
                caution_conditions: effectiveCautions,
                gi_level: String(dish.gi_level || 'medium'),
                dish_type: String(dish.dish_type || 'dry'),
                tags: extractListField(dish, 'tags_json', 'tags'),
                estimated_sodium_without_broth: estimatedSodiumWithoutBroth,
            };
        }

        function resolveTargets(profile, userConditions) {
            const defaults = getDefaultTargets(userConditions);
            const raw = profile && profile.targets && typeof profile.targets === 'object' ? profile.targets : null;
            if (!raw) return defaults;

            return {
                rules_version: String(raw.rules_version || cfg.rules_version),
                target_kcal: raw.target_kcal !== undefined ? parseInt(raw.target_kcal, 10) : defaults.target_kcal,
                target_protein_g: raw.target_protein_g !== undefined ? parseInt(raw.target_protein_g, 10) : defaults.target_protein_g,
                target_carb_g: raw.target_carb_g !== undefined ? parseInt(raw.target_carb_g, 10) : defaults.target_carb_g,
                target_fat_g: raw.target_fat_g !== undefined ? parseInt(raw.target_fat_g, 10) : defaults.target_fat_g,
                max_free_sugar_g: raw.max_free_sugar_g !== undefined ? Number(raw.max_free_sugar_g) : defaults.max_free_sugar_g,
                max_sodium_mg: raw.max_sodium_mg !== undefined ? parseInt(raw.max_sodium_mg, 10) : defaults.max_sodium_mg,
            };
        }

        function analyzeTray(trayItems, profile) {
            const prof = profile || {};
            const userConditions = uniqueSortedStrings(prof.conditions || []);
            const userAllergies = uniqueSortedStrings(prof.allergies || []);
            const allergenDeclared = Boolean(prof.allergen_declared);
            const hasOtherAllergen = userAllergies.includes('other');
            const userSpecificAllergies = userAllergies.filter(function (c) { return c !== 'other'; });

            const targets = resolveTargets(prof, userConditions);
            const items = Array.isArray(trayItems) ? trayItems : [];

            const activeComputed = [];
            const archivedItems = [];

            for (let idx = 0; idx < items.length; idx++) {
                const item = items[idx];
                if (!item || !item.dish || typeof item.dish !== 'object') continue;
                const dish = item.dish;
                const status = String(dish.status || 'published');
                if (status !== 'published') {
                    archivedItems.push({
                        line_index: idx,
                        dish_id: dish.id !== undefined && dish.id !== null ? parseInt(dish.id, 10) : null,
                        name_vi: String(dish.name_vi || ''),
                        status: status,
                    });
                    continue;
                }
                const selectedMods = Array.isArray(item.modifiers) ? item.modifiers : [];
                const allMods = Array.isArray(item.all_modifiers) ? item.all_modifiers : [];
                const qty = Math.max(1, parseInt(item.qty || 1, 10) || 1);
                activeComputed.push(calculateDishWithModifiers(dish, selectedMods, qty, allMods));
            }

            if (activeComputed.length === 0) {
                return {
                    rules_version: cfg.rules_version,
                    is_empty: true,
                    targets: targets,
                    totals: { kcal: 0, carb_g: 0, protein_g: 0, fat_g: 0, free_sugar_g: 0, sodium_mg: 0 },
                    macro_pct: { protein: 0, carb: 0, fat: 0 },
                    metric_ratios: { kcal: 0, free_sugar_g: 0, sodium_mg: 0, protein_g: 0 },
                    allergens: [],
                    conflicting_allergens: [],
                    all_allergens_verified: true,
                    active_conditions: [],
                    red_metrics: [],
                    yellow_metrics: [],
                    safety_status: null,
                    safety_reasons: [],
                    suppress_score_praise: false,
                    penalties: {
                        P_sugar: 0, P_kcal: 0, P_sodium: 0, P_protein: 0, P_macro: 0,
                        U_sugar: 0, U_kcal: 0, U_sodium: 0,
                    },
                    raw_score: null,
                    raw_uncapped_penalty: 0,
                    score_cap: null,
                    low_energy_warning: false,
                    balance_score: null,
                    active_item_count: 0,
                    archived_items: archivedItems,
                };
            }

            let sumKcal = 0;
            let sumCarb = 0;
            let sumProtein = 0;
            let sumFat = 0;
            let sumSugar = 0;
            let sumSodium = 0;

            const trayAllergensRaw = [];
            let allAllergensVerified = true;
            const rawCautionCodes = [];
            let hasHighGiDish = false;
            let hasCaffeineDish = false;
            let hasSolidOrSoupDish = false;

            for (let i = 0; i < activeComputed.length; i++) {
                const c = activeComputed[i];
                sumKcal += c.totals.kcal;
                sumCarb += c.totals.carb_g;
                sumProtein += c.totals.protein_g;
                sumFat += c.totals.fat_g;
                sumSugar += c.totals.free_sugar_g;
                sumSodium += c.totals.sodium_mg;

                for (let j = 0; j < c.allergens.length; j++) trayAllergensRaw.push(c.allergens[j]);
                if (!c.allergen_verified) allAllergensVerified = false;
                for (let j = 0; j < c.caution_conditions.length; j++) rawCautionCodes.push(c.caution_conditions[j]);
                if (c.gi_level === 'high') hasHighGiDish = true;
                if (c.tags.includes('caffeine')) hasCaffeineDish = true;
                if (c.dish_type === 'soup' || c.dish_type === 'dry') hasSolidOrSoupDish = true;
            }

            const totals = {
                kcal: round1(sumKcal),
                carb_g: round1(sumCarb),
                protein_g: round1(sumProtein),
                fat_g: round1(sumFat),
                free_sugar_g: round1(sumSugar),
                sodium_mg: sumSodium,
            };

            const trayAllergens = uniqueSortedStrings(trayAllergensRaw);
            const conflictingAllergens = uniqueSortedStrings(
                trayAllergens.filter(function (a) { return userSpecificAllergies.includes(a); })
            );

            const riskCatalog = cfg.qualitative_risks || DEFAULT_RULES_CONFIG.qualitative_risks;
            const activeConditionsMap = {};
            const sortedCautionCodes = uniqueSortedStrings(rawCautionCodes);

            for (let i = 0; i < sortedCautionCodes.length; i++) {
                const code = sortedCautionCodes[i];
                const meta = riskCatalog[code];
                if (!meta) continue;
                if (userConditions.includes(meta.condition)) {
                    activeConditionsMap[code] = {
                        code: code,
                        condition: meta.condition,
                        severity: meta.severity,
                        label: meta.label,
                    };
                }
            }

            if (hasHighGiDish && userConditions.includes('prediabetes')) {
                activeConditionsMap.prediabetes_high_gi = {
                    code: 'prediabetes_high_gi',
                    condition: 'prediabetes',
                    severity: 'yellow',
                    label: 'Món có chỉ số đường huyết (GI) cao',
                };
            }

            if (hasCaffeineDish && !hasSolidOrSoupDish && userConditions.includes('stomach')) {
                activeConditionsMap.stomach_caffeine_empty = {
                    code: 'stomach_caffeine_empty',
                    condition: 'stomach',
                    severity: 'red',
                    label: 'Đồ uống chứa caffeine dùng khi bụng rỗng (chưa kèm món ăn)',
                };
            }

            const activeConditions = Object.keys(activeConditionsMap).sort().map(function (k) {
                return activeConditionsMap[k];
            });

            const targetKcal = Number(targets.target_kcal);
            const targetPro = Number(targets.target_protein_g);
            const targetFat = Number(targets.target_fat_g);
            const maxSugar = Number(targets.max_free_sugar_g);
            const maxSodium = Number(targets.max_sodium_mg);

            const kcalRatio = targetKcal > 0 ? totals.kcal / targetKcal : 0;
            const sugarRatio = maxSugar > 0 ? totals.free_sugar_g / maxSugar : 0;
            const sodiumRatio = maxSodium > 0 ? totals.sodium_mg / maxSodium : 0;
            const proteinRatio = targetPro > 0 ? totals.protein_g / targetPro : 0;

            const redMetrics = [];
            const yellowMetrics = [];
            const checkedRatios = [
                ['kcal', kcalRatio],
                ['free_sugar_g', sugarRatio],
                ['sodium_mg', sodiumRatio],
            ];

            for (let i = 0; i < checkedRatios.length; i++) {
                const metric = checkedRatios[i][0];
                const ratio = checkedRatios[i][1];
                if (gt(ratio, cfg.safety_red_ratio)) {
                    redMetrics.push(metric);
                } else if (gt(ratio, cfg.safety_yellow_ratio)) {
                    yellowMetrics.push(metric);
                }
            }

            const safetyReasons = [];
            let hasRedCondition = false;
            let hasYellowCondition = false;

            for (let i = 0; i < conflictingAllergens.length; i++) {
                const code = conflictingAllergens[i];
                safetyReasons.push({
                    level: 'red',
                    code: 'allergen_' + code,
                    label: 'Chứa thành phần dị ứng / không dung nạp: ' + code,
                });
            }

            for (let i = 0; i < activeConditions.length; i++) {
                const cond = activeConditions[i];
                if (cond.severity === 'red') hasRedCondition = true;
                else hasYellowCondition = true;
                safetyReasons.push({
                    level: cond.severity,
                    code: cond.code,
                    label: cond.label,
                });
            }

            for (let i = 0; i < redMetrics.length; i++) {
                safetyReasons.push({
                    level: 'red',
                    code: 'metric_red_' + redMetrics[i],
                    label: 'Vượt trên 150% ngưỡng bữa sáng: ' + redMetrics[i],
                });
            }

            for (let i = 0; i < yellowMetrics.length; i++) {
                safetyReasons.push({
                    level: 'yellow',
                    code: 'metric_yellow_' + yellowMetrics[i],
                    label: 'Vượt trên 100% đến 150% ngưỡng bữa sáng: ' + yellowMetrics[i],
                });
            }

            if (!allAllergensVerified) {
                safetyReasons.push({
                    level: 'yellow',
                    code: 'allergen_unverified',
                    label: 'Món chưa được xác minh đầy đủ danh mục dị ứng',
                });
            }

            if (!allergenDeclared) {
                safetyReasons.push({
                    level: 'yellow',
                    code: 'allergen_not_declared',
                    label: 'Chưa kiểm tra dị ứng của bạn',
                });
            }

            if (hasOtherAllergen) {
                safetyReasons.push({
                    level: 'yellow',
                    code: 'allergen_other_selected',
                    label: 'Bạn có chất cần tránh khác ngoài danh sách — hãy hỏi trực tiếp người bán',
                });
            }

            const hasAllergenConflict = conflictingAllergens.length > 0;
            let safetyStatus;
            if (redMetrics.length > 0 || hasAllergenConflict || hasRedCondition) {
                safetyStatus = 'red';
            } else if (yellowMetrics.length > 0 || hasYellowCondition || !allAllergensVerified || !allergenDeclared || hasOtherAllergen) {
                safetyStatus = 'yellow';
            } else {
                safetyStatus = 'green';
            }

            const suppressScorePraise = hasAllergenConflict || hasRedCondition;

            // BalanceScore & raw_uncapped_penalty (§4.1c)
            const w = cfg.penalty_weights;
            const uSugar = gt(totals.free_sugar_g, maxSugar)
                ? w.sugar * ((totals.free_sugar_g - maxSugar) / maxSugar)
                : 0;
            const pSugar = Math.min(w.sugar, uSugar);

            const lowKcalThreshold = cfg.calorie_low_ratio * targetKcal;
            let pKcal = 0;
            let uKcal = 0;
            if (gt(totals.kcal, targetKcal)) {
                uKcal = w.kcal * ((totals.kcal - targetKcal) / targetKcal);
                pKcal = Math.min(w.kcal, uKcal);
            } else if (lt(totals.kcal, lowKcalThreshold)) {
                pKcal = w.kcal * (1.0 - (totals.kcal / lowKcalThreshold));
                uKcal = pKcal;
            }

            const uSodium = gt(totals.sodium_mg, maxSodium)
                ? w.sodium * ((totals.sodium_mg - maxSodium) / maxSodium)
                : 0;
            const pSodium = Math.min(w.sodium, uSodium);

            const minPro = cfg.protein_min_ratio * targetPro;
            const pProtein = lt(totals.protein_g, minPro)
                ? w.protein * Math.min(1.0, (minPro - totals.protein_g) / minPro)
                : 0;

            let pMacro = 0;
            if (gte(totals.kcal, cfg.low_energy_cap_start * targetKcal) && gt(totals.kcal, 0)) {
                const fatExceeded = gt(totals.fat_g, cfg.fat_max_ratio * targetFat);
                const carbRatioExceeded = gt((4.0 * totals.carb_g) / totals.kcal, cfg.carb_kcal_max_ratio);
                if (fatExceeded || carbRatioExceeded) {
                    pMacro = w.macro;
                }
            }

            const rawScore = 100.0 - (pSugar + pKcal + pSodium + pProtein + pMacro);
            const rawUncappedPenalty = uSugar + uKcal + uSodium + pProtein + pMacro;

            let scoreCap;
            let lowEnergyWarning;
            if (lte(kcalRatio, cfg.low_energy_cap_start)) {
                scoreCap = cfg.low_energy_cap_min;
                lowEnergyWarning = true;
            } else if (lt(kcalRatio, cfg.low_energy_cap_end)) {
                const span = cfg.low_energy_cap_end - cfg.low_energy_cap_start;
                const capDelta = cfg.low_energy_cap_max - cfg.low_energy_cap_min;
                scoreCap = roundInt(cfg.low_energy_cap_min + ((kcalRatio - cfg.low_energy_cap_start) / span) * capDelta);
                lowEnergyWarning = false;
            } else {
                scoreCap = cfg.low_energy_cap_max;
                lowEnergyWarning = false;
            }

            const clampedScore = Math.max(0, Math.min(100, roundInt(rawScore)));
            const balanceScore = Math.min(scoreCap, clampedScore);

            const macroKcal = (4.0 * totals.protein_g) + (4.0 * totals.carb_g) + (9.0 * totals.fat_g);
            const macroPct = macroKcal > 0 ? {
                protein: round1(((4.0 * totals.protein_g) / macroKcal) * 100.0),
                carb: round1(((4.0 * totals.carb_g) / macroKcal) * 100.0),
                fat: round1(((9.0 * totals.fat_g) / macroKcal) * 100.0),
            } : { protein: 0, carb: 0, fat: 0 };

            return {
                rules_version: cfg.rules_version,
                is_empty: false,
                targets: targets,
                totals: totals,
                macro_pct: macroPct,
                metric_ratios: {
                    kcal: round1(kcalRatio * 100.0),
                    free_sugar_g: round1(sugarRatio * 100.0),
                    sodium_mg: round1(sodiumRatio * 100.0),
                    protein_g: round1(proteinRatio * 100.0),
                },
                allergens: trayAllergens,
                conflicting_allergens: conflictingAllergens,
                all_allergens_verified: allAllergensVerified,
                active_conditions: activeConditions,
                red_metrics: redMetrics,
                yellow_metrics: yellowMetrics,
                safety_status: safetyStatus,
                safety_reasons: safetyReasons,
                suppress_score_praise: suppressScorePraise,
                penalties: {
                    P_sugar: round1(pSugar),
                    P_kcal: round1(pKcal),
                    P_sodium: round1(pSodium),
                    P_protein: round1(pProtein),
                    P_macro: round1(pMacro),
                    U_sugar: round1(uSugar),
                    U_kcal: round1(uKcal),
                    U_sodium: round1(uSodium),
                },
                raw_score: round1(rawScore),
                raw_uncapped_penalty: round1(rawUncappedPenalty),
                raw_uncapped_penalty_exact: rawUncappedPenalty,
                score_cap: scoreCap,
                low_energy_warning: lowEnergyWarning,
                balance_score: balanceScore,
                active_item_count: activeComputed.length,
                archived_items: archivedItems,
            };
        }

        function consolidateIdenticalLines(trayLines) {
            const merged = [];
            const indexByKey = {};
            for (let i = 0; i < trayLines.length; i++) {
                const line = trayLines[i];
                const mods = uniqueSortedInts(line.modifier_ids || []);
                const key = line.dish_id + ':' + mods.join(',');
                if (Object.prototype.hasOwnProperty.call(indexByKey, key)) {
                    const idx = indexByKey[key];
                    merged[idx].qty = Math.min(cfg.tray_max_item_qty, merged[idx].qty + line.qty);
                } else {
                    indexByKey[key] = merged.length;
                    merged.push({
                        dish_id: line.dish_id,
                        qty: line.qty,
                        modifier_ids: mods,
                    });
                }
            }
            return merged;
        }

        function applySwapToTray(trayLines, lineIndex, swap, dishesById, modifiersById) {
            if (!Array.isArray(trayLines) || lineIndex < 0 || lineIndex >= trayLines.length) {
                return null;
            }
            const sourceLine = trayLines[lineIndex];
            const sourceDishId = parseInt(sourceLine.dish_id || 0, 10);
            const qty = Math.max(1, Math.min(cfg.tray_max_item_qty, parseInt(sourceLine.qty || 1, 10) || 1));
            const currentMods = uniqueSortedInts(sourceLine.modifier_ids || []);

            const targetModifierId = swap.target_modifier_id !== undefined && swap.target_modifier_id !== null
                ? parseInt(swap.target_modifier_id, 10)
                : null;
            const targetDishId = swap.target_dish_id !== undefined && swap.target_dish_id !== null
                ? parseInt(swap.target_dish_id, 10)
                : null;

            if ((targetModifierId !== null) === (targetDishId !== null)) {
                return null;
            }

            const nextTray = trayLines.map(function (line) {
                return {
                    dish_id: parseInt(line.dish_id || 0, 10),
                    qty: Math.max(1, Math.min(cfg.tray_max_item_qty, parseInt(line.qty || 1, 10) || 1)),
                    modifier_ids: uniqueSortedInts(line.modifier_ids || []),
                };
            });

            if (targetModifierId !== null) {
                const mod = getById(modifiersById, targetModifierId);
                if (!mod) return null;
                if (parseInt(mod.dish_id || 0, 10) !== sourceDishId) return null;
                if (String(mod.status || 'active') !== 'active') return null;
                if (currentMods.includes(targetModifierId)) return null;

                const targetGroup = mod.group_code ? String(mod.group_code) : null;
                const targetExclusive = Boolean(mod.is_exclusive);

                const filteredMods = currentMods.filter(function (existingId) {
                    const existingMod = getById(modifiersById, existingId);
                    if (targetGroup !== null && existingMod) {
                        const existingGroup = existingMod.group_code ? String(existingMod.group_code) : null;
                        const existingExclusive = Boolean(existingMod.is_exclusive);
                        if (existingGroup === targetGroup && (targetExclusive || existingExclusive)) {
                            return false;
                        }
                    }
                    return true;
                });

                filteredMods.push(targetModifierId);
                nextTray[lineIndex].modifier_ids = uniqueSortedInts(filteredMods);
                nextTray[lineIndex].qty = qty;

                return consolidateIdenticalLines(nextTray);
            }

            const targetDish = getById(dishesById, targetDishId);
            if (!targetDish || String(targetDish.status || 'published') !== 'published') {
                return null;
            }
            if (targetDishId === sourceDishId && currentMods.length === 0) {
                return null;
            }

            let existingTargetIdx = -1;
            for (let i = 0; i < nextTray.length; i++) {
                if (i === lineIndex) continue;
                if (nextTray[i].dish_id === targetDishId && nextTray[i].modifier_ids.length === 0) {
                    existingTargetIdx = i;
                    break;
                }
            }

            if (existingTargetIdx !== -1) {
                nextTray[existingTargetIdx].qty = Math.min(
                    cfg.tray_max_item_qty,
                    nextTray[existingTargetIdx].qty + qty
                );
                nextTray.splice(lineIndex, 1);
                return nextTray;
            }

            nextTray[lineIndex] = {
                dish_id: targetDishId,
                qty: qty,
                modifier_ids: [],
            };
            return nextTray;
        }

        function resolveModifiersForLine(line, modifiersById) {
            const mods = [];
            const ids = Array.isArray(line.modifier_ids) ? line.modifier_ids : [];
            for (let i = 0; i < ids.length; i++) {
                const mod = getById(modifiersById, parseInt(ids[i], 10));
                if (mod) mods.push(mod);
            }
            return mods;
        }

        function hydrateTray(trayLines, dishesById, modifiersById) {
            const hydrated = [];
            for (let i = 0; i < trayLines.length; i++) {
                const line = trayLines[i];
                const dish = getById(dishesById, parseInt(line.dish_id || 0, 10));
                if (!dish) continue;
                hydrated.push({
                    dish: dish,
                    modifiers: resolveModifiersForLine(line, modifiersById),
                    qty: Math.max(1, parseInt(line.qty || 1, 10) || 1),
                });
            }
            return hydrated;
        }

        function findResultingLineAfterSwap(simulatedTray, lineIndex, targetDishId, targetModifierId) {
            if (targetDishId !== null) {
                for (let i = 0; i < simulatedTray.length; i++) {
                    if (simulatedTray[i].dish_id === targetDishId && simulatedTray[i].modifier_ids.length === 0) {
                        return simulatedTray[i];
                    }
                }
            }
            if (targetModifierId !== null) {
                for (let i = 0; i < simulatedTray.length; i++) {
                    if (simulatedTray[i].modifier_ids.includes(targetModifierId)) {
                        return simulatedTray[i];
                    }
                }
            }
            return simulatedTray[lineIndex] || null;
        }

        function countConditionsByGroup(activeConditions) {
            const counts = {};
            for (let i = 0; i < activeConditions.length; i++) {
                const g = activeConditions[i].condition;
                counts[g] = (counts[g] || 0) + 1;
            }
            return counts;
        }

        function extractRedConditionCodes(activeConditions) {
            return activeConditions
                .filter(function (c) { return c.severity === 'red'; })
                .map(function (c) { return c.code; })
                .sort();
        }

        function suggestSmartSwaps(trayLines, profile, swaps, dishesById, modifiersById) {
            const hydratedBefore = hydrateTray(trayLines, dishesById, modifiersById);
            const before = analyzeTray(hydratedBefore, profile);
            if (before.is_empty) return [];

            const prof = profile || {};
            const userAllergies = uniqueSortedStrings(prof.allergies || []);
            const hasOtherAllergen = userAllergies.includes('other');
            const userSpecificAllergies = userAllergies.filter(function (c) { return c !== 'other'; });

            const targets = before.targets;
            const totalsBefore = before.totals;

            const triggerSugar = gt(totalsBefore.free_sugar_g, targets.max_free_sugar_g);
            const triggerSodium = gt(totalsBefore.sodium_mg, targets.max_sodium_mg);
            const triggerKcalHigh = gt(totalsBefore.kcal, targets.target_kcal);
            const triggerKcalLow = lt(totalsBefore.kcal, cfg.calorie_low_ratio * targets.target_kcal);
            const triggerProtein = lt(totalsBefore.protein_g, cfg.protein_min_ratio * targets.target_protein_g);
            const triggerAllergen = before.conflicting_allergens.length > 0;

            const beforeConditionCounts = countConditionsByGroup(before.active_conditions);
            const beforeRedConditionCodes = extractRedConditionCodes(before.active_conditions);

            const candidatesByKey = {};

            for (let lineIndex = 0; lineIndex < trayLines.length; lineIndex++) {
                const line = trayLines[lineIndex];
                const sourceDishId = parseInt(line.dish_id || 0, 10);
                const sourceDish = getById(dishesById, sourceDishId);
                if (!sourceDish || String(sourceDish.status || 'published') !== 'published') continue;

                const lineMods = resolveModifiersForLine(line, modifiersById);
                const lineComputedBefore = calculateDishWithModifiers(sourceDish, lineMods, Math.max(1, parseInt(line.qty || 1, 10) || 1));
                const lineConflictingAllergens = lineComputedBefore.allergens.filter(function (a) {
                    return userSpecificAllergies.includes(a);
                });

                for (let sIdx = 0; sIdx < swaps.length; sIdx++) {
                    const swap = swaps[sIdx];
                    if (!swap || typeof swap !== 'object') continue;
                    if (String(swap.status || 'active') !== 'active') continue;
                    if (parseInt(swap.source_dish_id || 0, 10) !== sourceDishId) continue;

                    const trigger = String(swap.trigger_metric || '');
                    const condCode = swap.condition_code ? String(swap.condition_code) : null;

                    let isTriggered = false;
                    if (trigger === 'sugar') isTriggered = triggerSugar;
                    else if (trigger === 'sodium') isTriggered = triggerSodium;
                    else if (trigger === 'kcal') isTriggered = triggerKcalHigh || triggerKcalLow;
                    else if (trigger === 'protein') isTriggered = triggerProtein;
                    else if (trigger === 'condition') isTriggered = condCode !== null && (beforeConditionCounts[condCode] || 0) > 0;
                    else if (trigger === 'allergen') isTriggered = triggerAllergen && lineConflictingAllergens.length > 0;

                    if (!isTriggered) continue;

                    const simulatedTray = applySwapToTray(trayLines, lineIndex, swap, dishesById, modifiersById);
                    if (!simulatedTray) continue;

                    const hydratedAfter = hydrateTray(simulatedTray, dishesById, modifiersById);
                    const after = analyzeTray(hydratedAfter, profile);
                    if (after.is_empty) continue;

                    const targetDishId = swap.target_dish_id !== undefined && swap.target_dish_id !== null
                        ? parseInt(swap.target_dish_id, 10)
                        : null;
                    const targetModifierId = swap.target_modifier_id !== undefined && swap.target_modifier_id !== null
                        ? parseInt(swap.target_modifier_id, 10)
                        : null;
                    const targetDish = targetDishId !== null ? getById(dishesById, targetDishId) : sourceDish;
                    if (!targetDish) continue;

                    const targetResultLine = findResultingLineAfterSwap(simulatedTray, lineIndex, targetDishId, targetModifierId);
                    let targetAllergens = [];
                    if (targetResultLine) {
                        const tDish = getById(dishesById, targetResultLine.dish_id) || targetDish;
                        const tMods = resolveModifiersForLine(targetResultLine, modifiersById);
                        targetAllergens = calculateDishWithModifiers(tDish, tMods, 1).allergens;
                    }

                    // Điều kiện 4: An toàn dị ứng & allergen_verified
                    const hasTargetConflict = targetAllergens.some(function (a) {
                        return userSpecificAllergies.includes(a);
                    });
                    if (hasTargetConflict) continue;
                    if ((userSpecificAllergies.length > 0 || trigger === 'allergen') && !targetDish.allergen_verified) {
                        continue;
                    }

                    // Điều kiện 1: Giải quyết đúng nguyên nhân kích hoạt
                    const totalsAfter = after.totals;
                    let cond1Pass = false;

                    if (trigger === 'sugar') {
                        const b = totalsBefore.free_sugar_g;
                        const a = totalsAfter.free_sugar_g;
                        cond1Pass = gt(b, 0) && gte((b - a) / b, cfg.smart_swap_min_improvement);
                    } else if (trigger === 'sodium') {
                        const b = totalsBefore.sodium_mg;
                        const a = totalsAfter.sodium_mg;
                        cond1Pass = gt(b, 0) && gte((b - a) / b, cfg.smart_swap_min_improvement);
                    } else if (trigger === 'kcal') {
                        const b = totalsBefore.kcal;
                        const a = totalsAfter.kcal;
                        if (triggerKcalHigh) {
                            cond1Pass = gt(b, 0) && gte((b - a) / b, cfg.smart_swap_min_improvement);
                        } else {
                            const minKcal = cfg.calorie_low_ratio * targets.target_kcal;
                            cond1Pass = (gt(b, 0) && gte((a - b) / b, cfg.smart_swap_min_improvement)) || gte(a, minKcal);
                        }
                    } else if (trigger === 'protein') {
                        const b = totalsBefore.protein_g;
                        const a = totalsAfter.protein_g;
                        const minPro = cfg.protein_min_ratio * targets.target_protein_g;
                        cond1Pass = (gt(b, 0) && gte((a - b) / b, cfg.smart_swap_min_improvement)) || gte(a, minPro);
                    } else if (trigger === 'condition' && condCode !== null) {
                        const afterCounts = countConditionsByGroup(after.active_conditions);
                        cond1Pass = (afterCounts[condCode] || 0) < (beforeConditionCounts[condCode] || 0);
                    } else if (trigger === 'allergen') {
                        cond1Pass = after.conflicting_allergens.length < before.conflicting_allergens.length;
                    }

                    if (!cond1Pass) continue;

                    // Điều kiện 2: Cải thiện dinh dưỡng (dùng raw_uncapped_penalty)
                    const beforePenalty = before.raw_uncapped_penalty_exact;
                    const afterPenalty = after.raw_uncapped_penalty_exact;
                    let cond2Pass = false;
                    if (trigger === 'sugar' || trigger === 'sodium' || trigger === 'kcal' || trigger === 'protein') {
                        cond2Pass = lt(afterPenalty, beforePenalty);
                    } else if (trigger === 'condition') {
                        cond2Pass = lte(afterPenalty, beforePenalty) && after.balance_score >= before.balance_score;
                    } else if (trigger === 'allergen') {
                        cond2Pass = true;
                    }
                    if (!cond2Pass) continue;

                    // Điều kiện 3: Không phát sinh chỉ số Đỏ mới (định lượng + định tính Đỏ)
                    const hasNewRedMetric = after.red_metrics.some(function (m) {
                        return !before.red_metrics.includes(m);
                    });
                    if (hasNewRedMetric) continue;

                    const afterRedCondCodes = extractRedConditionCodes(after.active_conditions);
                    const hasNewRedCond = afterRedCondCodes.some(function (c) {
                        return !beforeRedConditionCodes.includes(c);
                    });
                    if (hasNewRedCond) continue;

                    const swapId = parseInt(swap.id || 0, 10);
                    const priority = parseInt(swap.priority !== undefined ? swap.priority : 10, 10);
                    const dedupeKey = lineIndex + ':m:' + (targetModifierId !== null ? targetModifierId : 'none') + ':d:' + (targetDishId !== null ? targetDishId : 'none');

                    const candidate = {
                        swap_id: swapId,
                        line_index: lineIndex,
                        source_dish_id: sourceDishId,
                        trigger_metric: trigger,
                        condition_code: condCode,
                        target_dish_id: targetDishId,
                        target_modifier_id: targetModifierId,
                        reason_vi: String(swap.reason_vi || ''),
                        priority: priority,
                        unverified_for_other: hasOtherAllergen,
                        delta_preview: {
                            kcal: round1(totalsAfter.kcal - totalsBefore.kcal),
                            free_sugar_g: round1(totalsAfter.free_sugar_g - totalsBefore.free_sugar_g),
                            sodium_mg: totalsAfter.sodium_mg - totalsBefore.sodium_mg,
                            protein_g: round1(totalsAfter.protein_g - totalsBefore.protein_g),
                            balance_score: after.balance_score - before.balance_score,
                        },
                    };

                    if (!Object.prototype.hasOwnProperty.call(candidatesByKey, dedupeKey)) {
                        candidatesByKey[dedupeKey] = candidate;
                    } else {
                        const prev = candidatesByKey[dedupeKey];
                        if (candidate.priority < prev.priority || (candidate.priority === prev.priority && candidate.swap_id < prev.swap_id)) {
                            candidatesByKey[dedupeKey] = candidate;
                        }
                    }
                }
            }

            const results = Object.keys(candidatesByKey).map(function (k) { return candidatesByKey[k]; });
            results.sort(function (a, b) {
                if (a.priority !== b.priority) return a.priority - b.priority;
                return a.swap_id - b.swap_id;
            });

            return results.slice(0, cfg.smart_swap_max_suggestions);
        }

        return {
            rulesVersion: cfg.rules_version,
            config: cfg,
            round1: round1,
            roundInt: roundInt,
            calculateAgeFromBirthDate: calculateAgeFromBirthDate,
            getDefaultTargets: getDefaultTargets,
            calculateTargets: calculateTargets,
            calculateDishWithModifiers: calculateDishWithModifiers,
            analyzeTray: analyzeTray,
            applySwapToTray: applySwapToTray,
            suggestSmartSwaps: suggestSmartSwaps,
        };
    }

    const defaultInstance = createEngine(DEFAULT_RULES_CONFIG);

    return Object.assign(
        {
            createEngine: createEngine,
            DEFAULT_RULES_CONFIG: DEFAULT_RULES_CONFIG,
        },
        defaultInstance
    );
});
