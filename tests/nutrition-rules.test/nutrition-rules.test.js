'use strict';

/**
 * Bộ kiểm thử đơn vị Node.js cho nutrition-engine.js & đối chiếu chéo 1:1 với PHP 8.4 (Task 1A.2).
 *
 * Chạy trực tiếp:
 *   node tests/nutrition-rules.test/nutrition-rules.test.js
 * Đối chiếu chéo trực tiếp với output PHP:
 *   node tests/nutrition-rules.test/nutrition-rules.test.js --php-bin="D:\Application\WampServer\bin\php\php8.4.0\php.exe"
 */

const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const NutritionEngine = require('../../public/assets/js/nutrition-engine.js');
const fixturesPath = path.join(__dirname, 'fixtures.json');
const fixtures = JSON.parse(fs.readFileSync(fixturesPath, 'utf8'));

// Tìm PHP binary nếu được truyền qua --php-bin=... hoặc tự dò PHP 8.4 WampServer / PATH
let phpBin = null;
for (const arg of process.argv.slice(2)) {
    if (arg.startsWith('--php-bin=')) {
        phpBin = arg.slice('--php-bin='.length);
    }
}
if (!phpBin) {
    const wampPhp84 = 'D:\\Application\\WampServer\\bin\\php\\php8.4.0\\php.exe';
    phpBin = fs.existsSync(wampPhp84) ? wampPhp84 : 'php';
}

let phpDump = null;
try {
    const rawOut = execFileSync(phpBin, [path.join(__dirname, 'NutritionRulesTest.php'), '--dump-json'], {
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });
    phpDump = JSON.parse(rawOut);
} catch (err) {
    console.error('[WARN] Không thể chạy PHP để đối chiếu chéo tự động:', err.message);
}

// Khởi tạo engine từ chính NutritionRules::toClientConfig() xuất từ PHP (Single Source of Truth)
const engine = phpDump && phpDump.client_config
    ? NutritionEngine.createEngine(phpDump.client_config)
    : NutritionEngine.createEngine();

const dishesById = fixtures.catalog.dishes;
const modifiersById = fixtures.catalog.modifiers;

let passed = 0;
let failed = 0;

function deepEqual(a, b) {
    if (a === b) return true;
    if (typeof a === 'number' && typeof b === 'number') {
        return Math.abs(a - b) < 1e-9;
    }
    if (a === null || b === null || typeof a !== 'object' || typeof b !== 'object') {
        return false;
    }
    if (Array.isArray(a) !== Array.isArray(b)) return false;
    if (Array.isArray(a)) {
        if (a.length !== b.length) return false;
        for (let i = 0; i < a.length; i++) {
            if (!deepEqual(a[i], b[i])) return false;
        }
        return true;
    }
    const keysA = Object.keys(a).sort();
    const keysB = Object.keys(b).sort();
    if (keysA.length !== keysB.length) return false;
    for (let i = 0; i < keysA.length; i++) {
        if (keysA[i] !== keysB[i]) return false;
        if (!deepEqual(a[keysA[i]], b[keysB[i]])) return false;
    }
    return true;
}

function assertEq(caseId, label, actual, expected) {
    if (deepEqual(actual, expected)) {
        passed++;
        console.log(`[PASS] ${caseId} - ${label}`);
    } else {
        failed++;
        console.error(`[FAIL] ${caseId} - ${label}`);
        console.error('       Expected:', JSON.stringify(expected));
        console.error('       Actual:  ', JSON.stringify(actual));
    }
}

// 1. Targets Cases
for (const tc of fixtures.targets_cases) {
    const res = tc.default_targets_conditions
        ? engine.getDefaultTargets(tc.default_targets_conditions)
        : engine.calculateTargets(tc.input);

    if (tc.default_targets_conditions) {
        for (const [k, v] of Object.entries(tc.expected)) {
            assertEq(tc.id, `default.${k}`, res[k], v);
        }
    } else {
        for (const [k, v] of Object.entries(tc.expected)) {
            if (k === 'targets' && v && typeof v === 'object') {
                for (const [tk, tv] of Object.entries(v)) {
                    assertEq(tc.id, `targets.${tk}`, res.targets ? res.targets[tk] : undefined, tv);
                }
            } else {
                assertEq(tc.id, k, res[k], v);
            }
        }
    }

    if (phpDump) {
        assertEq(tc.id, 'PHP<->JS 1:1 parity', res, phpDump.targets_cases[tc.id]);
    }
}

// 2. Dish + Modifier Cases
for (const tc of fixtures.dish_modifier_cases) {
    const dish = dishesById[String(tc.dish_id)];
    const selectedMods = tc.modifier_ids.map((mid) => modifiersById[String(mid)]);
    const allMods = (tc.all_modifier_ids || []).map((mid) => modifiersById[String(mid)]);
    const res = engine.calculateDishWithModifiers(dish, selectedMods, tc.qty || 1, allMods);

    for (const [k, v] of Object.entries(tc.expected)) {
        const actual = Object.prototype.hasOwnProperty.call(res.totals, k) ? res.totals[k] : res[k];
        assertEq(tc.id, k, actual, v);
    }

    if (phpDump) {
        assertEq(tc.id, 'PHP<->JS 1:1 parity', res, phpDump.dish_modifier_cases[tc.id]);
    }
}

// 3. Tray Analysis Cases
for (const tc of fixtures.tray_analysis_cases) {
    const hydrated = tc.tray.map((line) => ({
        dish: dishesById[String(line.dish_id)],
        modifiers: line.modifier_ids.map((mid) => modifiersById[String(mid)]),
        qty: line.qty || 1,
    }));
    const res = engine.analyzeTray(hydrated, tc.profile);

    for (const [k, v] of Object.entries(tc.expected)) {
        if (k.startsWith('P_') || k.startsWith('U_')) {
            assertEq(tc.id, `penalties.${k}`, res.penalties[k], v);
        } else if (k === 'active_condition_codes') {
            assertEq(tc.id, k, res.active_conditions.map((c) => c.code), v);
        } else if (k === 'archived_count') {
            assertEq(tc.id, k, res.archived_items.length, v);
        } else if (Object.prototype.hasOwnProperty.call(res.totals, k)) {
            assertEq(tc.id, `totals.${k}`, res.totals[k], v);
        } else {
            assertEq(tc.id, k, res[k], v);
        }
    }

    if (phpDump) {
        assertEq(tc.id, 'PHP<->JS 1:1 parity', res, phpDump.tray_analysis_cases[tc.id]);
    }
}

// 4. Smart Swap Cases
for (const tc of fixtures.smart_swap_cases) {
    const suggestions = engine.suggestSmartSwaps(tc.tray, tc.profile, tc.swaps, dishesById, modifiersById);
    assertEq(tc.id, 'swap_ids', suggestions.map((s) => s.swap_id), tc.expected_swap_ids);

    if (Object.prototype.hasOwnProperty.call(tc, 'expected_unverified_for_other') && suggestions.length > 0) {
        assertEq(tc.id, 'unverified_for_other', suggestions[0].unverified_for_other, tc.expected_unverified_for_other);
    }

    if (phpDump) {
        assertEq(tc.id, 'PHP<->JS 1:1 parity', suggestions, phpDump.smart_swap_cases[tc.id]);
    }
}

// 5. Apply Swap to Tray Cases
for (const tc of fixtures.apply_swap_cases) {
    const nextTray = engine.applySwapToTray(tc.tray, tc.line_index, tc.swap, dishesById, modifiersById);
    assertEq(tc.id, 'next_tray', nextTray, tc.expected_tray);

    if (phpDump) {
        assertEq(tc.id, 'PHP<->JS 1:1 parity', nextTray, phpDump.apply_swap_cases[tc.id]);
    }
}

if (!phpDump) {
    failed++;
    console.error('[FAIL] TC-1A2-18 - Không thể đối chiếu chéo với PHP');
} else if (phpDump.allergen_matrix && Array.isArray(phpDump.allergen_matrix.catalog)) {
    // 6. Exhaustive 100% Allergen Matrix Scan & 1:1 PHP <-> JS Parity (Task 1A.7)
    const matrix = phpDump.allergen_matrix;
    const all11 = matrix.allergens || [];
    let jsTotal = 0;
    const jsFailures = [];
    let parityDrift = 0;

    for (const entry of matrix.catalog) {
        const dishObj = entry.dish;
        const dishMods = entry.modifiers || [];
        const variants = [{ key: 'base', mods: [] }];
        for (const m of dishMods) {
            variants.push({ key: 'mod_' + m.id, mods: [m] });
        }

        for (const v of variants) {
            const unionSet = new Set(dishObj.allergens_json || []);
            for (const m of v.mods) {
                for (const a of (m.add_allergens_json || [])) unionSet.add(a);
            }
            const expectedUnion = Array.from(unionSet).sort();

            for (const code of all11) {
                jsTotal++;
                const res = engine.analyzeTray(
                    [{ dish: dishObj, modifiers: v.mods, qty: 1 }],
                    { conditions: [], allergies: [code], allergen_declared: true }
                );
                const comboKey = `${dishObj.id}:${v.key}:${code}`;
                const jsSig = {
                    safety_status: res.safety_status,
                    suppress_score_praise: res.suppress_score_praise,
                    conflicting_allergens: res.conflicting_allergens,
                    allergens: res.allergens,
                };

                if (!deepEqual(res.allergens, expectedUnion)) {
                    jsFailures.push(`${comboKey}: allergens mismatch`);
                }
                if (code === 'other') {
                    if (res.safety_status === 'green' || res.conflicting_allergens.length > 0) {
                        jsFailures.push(`${comboKey}: 'other' must never be green`);
                    }
                } else if (expectedUnion.includes(code)) {
                    if (res.safety_status !== 'red' || !res.suppress_score_praise || !res.conflicting_allergens.includes(code)) {
                        jsFailures.push(`${comboKey}: leaked allergen warning`);
                    }
                } else if (res.conflicting_allergens.includes(code)) {
                    jsFailures.push(`${comboKey}: false positive allergen`);
                }

                const phpSig = matrix.results ? matrix.results[comboKey] : null;
                if (!deepEqual(jsSig, phpSig)) {
                    parityDrift++;
                    if (jsFailures.length < 10) {
                        jsFailures.push(`${comboKey}: PHP<->JS drift`);
                    }
                }
            }
        }
    }

    assertEq('TC-1A7-MATRIX-JS', `JS quét 100% tổ hợp dị ứng (${jsTotal} tổ hợp, ${matrix.dish_count} món × tùy biến × 11 mã)`, jsFailures.length, 0);
    assertEq('TC-1A7-MATRIX-PARITY', `PHP<->JS 1:1 parity trên toàn bộ ${jsTotal} tổ hợp dị ứng`, parityDrift, 0);
    if (jsFailures.length > 0) {
        for (const msg of jsFailures.slice(0, 10)) {
            console.error('       ->', msg);
        }
    }
}

console.log(`\nJS & CROSS-PARITY TEST SUMMARY: PASSED=${passed}, FAILED=${failed}`);
process.exit(failed === 0 ? 0 : 1);
