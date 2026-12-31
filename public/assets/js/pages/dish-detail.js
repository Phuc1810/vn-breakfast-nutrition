/**
 * Trang Chi tiết Món chuẩn SEO (G3 — /menus/{slug})
 * Tùy biến khẩu vị trực tiếp real-time (chặn loại trừ is_exclusive, cộng dị ứng, gỡ bệnh nền định tính)
 * và thêm vào Khay Bữa Sáng.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvDishDetailCore = api;
        root.dishDetailPage = function (config) {
            return api.createDishDetailController({
                dish: config && config.dish,
                rulesConfig: (config && config.rulesConfig) || null,
                allergensMeta: (config && config.allergensMeta) || {},
                nutritionEngine: root.NutritionEngine || null,
                storage: root.BsvTrayCore ? root.BsvTrayCore.createSafeStorage(root.localStorage) : null,
                getDataset: function () { return root.Alpine ? root.Alpine.store('dataset') : null; },
                getTray: function () { return root.Alpine ? root.Alpine.store('tray') : null; },
            });
        };
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const GUEST_PROFILE_KEY = 'bsv_guest_profile';

    const GROUP_LABELS = Object.freeze({
        noodle_portion: 'Lượng bánh phở / bún',
        rice_portion: 'Lượng cơm / xôi',
        sweetness: 'Mức độ ngọt / sữa đặc',
        broth: 'Nước dùng',
        spice: 'Độ cay',
    });

    const METRIC_LABELS_VI = Object.freeze({
        kcal: 'Calo',
        free_sugar_g: 'Đường tự do',
        sodium_mg: 'Natri',
    });

    function round1(val) {
        return Math.round(Number(val || 0) * 10) / 10;
    }

    function formatModifierTipLabel(mod) {
        if (!mod || !mod.is_healthy_tip) return '';
        if (Number(mod.delta_sodium_mg || 0) <= -50) return 'Giảm mặn';
        if (Number(mod.delta_free_sugar_g || 0) <= -2) return 'Giảm ngọt';
        if (Number(mod.delta_protein_g || 0) >= 4) return 'Tăng đạm';
        if (Number(mod.delta_kcal || 0) <= -30) return 'Nhẹ calo hơn';
        return 'Nên chọn';
    }

    function formatMetricWarningVi(metrics, level, dishType) {
        const list = Array.isArray(metrics) ? metrics : [];
        const unique = [];
        for (let i = 0; i < list.length; i++) {
            if (METRIC_LABELS_VI[list[i]] && !unique.includes(list[i])) {
                unique.push(list[i]);
            }
        }
        const isRed = level === 'red';
        if (unique.length === 0) {
            return isRed ? 'Vượt cao ngưỡng 1 bữa sáng' : 'Hơi vượt ngưỡng 1 bữa sáng';
        }
        if (unique.length === 1) {
            const code = unique[0];
            if (isRed) {
                if (code === 'sodium_mg') {
                    return dishType === 'soup' ? 'Nhiều Natri từ nước dùng' : 'Lượng Natri cao';
                }
                if (code === 'free_sugar_g') return 'Nhiều đường tự do';
                return 'Rất giàu năng lượng';
            }
            if (code === 'sodium_mg') return 'Hơi cao Natri';
            if (code === 'free_sugar_g') return 'Hơi nhiều đường tự do';
            return 'Hơi giàu năng lượng';
        }
        const names = unique.map(function (c) { return METRIC_LABELS_VI[c]; });
        return (isRed ? 'Cao ' : 'Hơi cao ') + names.join(' & ');
    }

    function computeMacroShares(totals) {
        const t = totals || {};
        const proteinKcal = Math.max(0, Number(t.protein_g || 0)) * 4;
        const carbKcal = Math.max(0, Number(t.carb_g || 0)) * 4;
        const fatKcal = Math.max(0, Number(t.fat_g || 0)) * 9;
        const totalMacroKcal = proteinKcal + carbKcal + fatKcal;
        const hasEnergy = totalMacroKcal >= 15;

        if (totalMacroKcal <= 0) {
            return { proteinPct: 0, carbPct: 0, fatPct: 0, hasEnergy: false };
        }

        let proteinPct = Math.round((proteinKcal / totalMacroKcal) * 100);
        let carbPct = Math.round((carbKcal / totalMacroKcal) * 100);
        if (proteinPct + carbPct > 100) {
            carbPct = Math.max(0, 100 - proteinPct);
        }
        const fatPct = Math.max(0, 100 - proteinPct - carbPct);

        return {
            proteinPct: proteinPct,
            carbPct: carbPct,
            fatPct: fatPct,
            hasEnergy: hasEnergy,
        };
    }

    function computeThresholdBars(totals, baseDish, qty, targets) {
        const t = totals || {};
        const d = baseDish || {};
        const q = Math.max(1, Number(qty || 1));
        const tg = targets || {};

        const defs = [
            {
                key: 'kcal',
                label: 'Năng lượng',
                unit: 'kcal',
                current: Math.round(Number(t.kcal || 0)),
                baseVal: Math.round(Number(d.kcal || 0) * q),
                target: Math.max(1, Math.round(Number(tg.target_kcal || 500))),
                isInt: true,
            },
            {
                key: 'free_sugar_g',
                label: 'Đường tự do',
                unit: 'g',
                current: round1(t.free_sugar_g),
                baseVal: round1(Number(d.free_sugar_g || 0) * q),
                target: Math.max(1, round1(tg.max_free_sugar_g || 10)),
                isInt: false,
            },
            {
                key: 'sodium_mg',
                label: 'Natri (muối)',
                unit: 'mg',
                current: Math.round(Number(t.sodium_mg || 0)),
                baseVal: Math.round(Number(d.sodium_mg || 0) * q),
                target: Math.max(1, Math.round(Number(tg.max_sodium_mg || 600))),
                isInt: true,
            },
        ];

        return defs.map(function (item) {
            const pct = item.target > 0 ? Math.round((item.current / item.target) * 100) : 0;
            const rawDelta = item.current - item.baseVal;
            const delta = item.isInt ? Math.round(rawDelta) : round1(rawDelta);
            let level = 'safe';
            if (pct > 150) {
                level = 'danger';
            } else if (pct > 100) {
                level = 'warn';
            }
            const barWidthPct = item.current <= 0
                ? 0
                : Math.min(100, Math.max(3, Math.round((pct / 160) * 100)));

            return {
                key: item.key,
                label: item.label,
                unit: item.unit,
                current: item.current,
                target: item.target,
                delta: delta,
                pct: pct,
                barWidthPct: barWidthPct,
                thresholdMarkerPct: 62.5,
                level: level,
            };
        });
    }

    function resolveBadgeAndSummary(dish, analysis, guestProfile) {
        const status = (analysis && analysis.safety_status) || 'yellow';
        const profile = guestProfile || {};
        const allergenDeclared = Boolean(profile.allergen_declared);
        const conflicting = (analysis && Array.isArray(analysis.conflicting_allergens))
            ? analysis.conflicting_allergens : [];
        const redMetrics = (analysis && Array.isArray(analysis.red_metrics))
            ? analysis.red_metrics : [];
        const yellowMetrics = (analysis && Array.isArray(analysis.yellow_metrics))
            ? analysis.yellow_metrics : [];
        const activeConditions = (analysis && Array.isArray(analysis.active_conditions))
            ? analysis.active_conditions : [];
        const hasOtherAllergy = Boolean(
            (analysis && analysis.has_other_allergy)
            || (Array.isArray(profile.allergies) && profile.allergies.includes('other'))
        );

        if (conflicting.length > 0) {
            return {
                badgeVariant: 'danger',
                badgeLabel: 'Cảnh báo dị ứng',
                statusSummary: 'Trùng thành phần dị ứng bạn đã khai báo',
            };
        }

        if (status === 'red') {
            return {
                badgeVariant: 'danger',
                badgeLabel: 'Nên hạn chế',
                statusSummary: formatMetricWarningVi(redMetrics, 'red', dish && dish.dish_type) + ' so với ngưỡng 1 bữa sáng',
            };
        }

        if (status === 'green') {
            return {
                badgeVariant: 'safe',
                badgeLabel: 'Phù hợp',
                statusSummary: 'An toàn dị ứng & đạt ngưỡng 1 bữa sáng',
            };
        }

        if (!allergenDeclared && yellowMetrics.length === 0 && activeConditions.length === 0 && !hasOtherAllergy) {
            return {
                badgeVariant: 'neutral',
                badgeLabel: 'Chưa lọc dị ứng',
                statusSummary: 'Chỉ số dinh dưỡng trong ngưỡng chuẩn — chưa lọc dị ứng',
            };
        }

        let summary = 'Cần cân nhắc trước khi thêm vào khay';
        if (yellowMetrics.length > 0) {
            summary = formatMetricWarningVi(yellowMetrics, 'yellow', dish && dish.dish_type) + ' so với ngưỡng 1 bữa sáng';
        } else if (activeConditions.length > 0) {
            summary = 'Có lưu ý với tình trạng sức khỏe bạn đã chọn';
        } else if (hasOtherAllergy) {
            summary = 'Cần tự kiểm tra chất dị ứng khác trước khi ăn';
        } else if (dish && !dish.allergen_verified) {
            summary = 'Thành phần dị ứng của món này chưa được xác minh đầy đủ';
        }

        return {
            badgeVariant: 'warn',
            badgeLabel: 'Cân nhắc',
            statusSummary: summary,
        };
    }

    function groupModifiers(modifiers) {
        const list = (Array.isArray(modifiers) ? modifiers : []).filter(function (m) {
            return m && String(m.status || 'active') === 'active';
        });
        const groupMap = {};
        const independent = [];

        for (let i = 0; i < list.length; i++) {
            const mod = list[i];
            if (mod.is_exclusive && mod.group_code) {
                const gc = String(mod.group_code);
                if (!groupMap[gc]) {
                    groupMap[gc] = {
                        group_code: gc,
                        label: GROUP_LABELS[gc] || ('Chọn 1 tùy chọn (' + gc + ')'),
                        items: [],
                    };
                }
                groupMap[gc].items.push(mod);
            } else {
                independent.push(mod);
            }
        }

        const exclusiveGroups = Object.keys(groupMap).sort().map(function (k) { return groupMap[k]; });
        return { exclusiveGroups, independent };
    }

    function toggleModifierInList(currentIds, targetMod, allModifiers) {
        const ids = Array.isArray(currentIds) ? currentIds.map(function (x) { return parseInt(x, 10); }) : [];
        const targetId = parseInt(targetMod.id, 10);
        if (ids.includes(targetId)) {
            return ids.filter(function (id) { return id !== targetId; });
        }

        const modById = {};
        for (let i = 0; i < (allModifiers || []).length; i++) {
            modById[parseInt(allModifiers[i].id, 10)] = allModifiers[i];
        }

        const targetGroup = targetMod.group_code ? String(targetMod.group_code) : null;
        const targetExclusive = Boolean(targetMod.is_exclusive);

        const next = ids.filter(function (existingId) {
            if (!targetGroup) return true;
            const existing = modById[existingId];
            if (!existing || !existing.group_code) return true;
            if (String(existing.group_code) === targetGroup && (targetExclusive || Boolean(existing.is_exclusive))) {
                return false;
            }
            return true;
        });

        next.push(targetId);
        return Array.from(new Set(next)).sort(function (a, b) { return a - b; });
    }

    function createDishDetailController(options) {
        const opts = options || {};
        const nutritionEngine = opts.nutritionEngine || null;
        const fallbackEngine = nutritionEngine
            ? (opts.rulesConfig ? nutritionEngine.createEngine(opts.rulesConfig) : nutritionEngine.createEngine())
            : null;
        const storage = opts.storage || null;
        const getDataset = typeof opts.getDataset === 'function' ? opts.getDataset : function () { return null; };
        const getTray = typeof opts.getTray === 'function' ? opts.getTray : function () { return null; };

        return {
            dish: opts.dish || null,
            allergensMeta: opts.allergensMeta || {},
            selectedModifierIds: [],
            qty: 1,
            guestProfile: { conditions: [], allergies: [], allergen_declared: false },
            addedToast: '',

            init() {
                const saved = storage ? storage.getJson(GUEST_PROFILE_KEY, null) : null;
                if (saved && typeof saved === 'object') {
                    this.guestProfile = {
                        conditions: Array.isArray(saved.conditions) ? saved.conditions : [],
                        allergies: Array.isArray(saved.allergies) ? saved.allergies : [],
                        allergen_declared: Boolean(saved.allergen_declared),
                        targets: saved.targets && typeof saved.targets === 'object' ? saved.targets : undefined,
                    };
                }
            },

            getEngine() {
                const ds = getDataset();
                return (ds && ds.engine) || fallbackEngine;
            },

            get hasCustomTargets() {
                return Boolean(
                    this.guestProfile
                    && this.guestProfile.targets
                    && Number(this.guestProfile.targets.target_kcal) > 0
                );
            },

            get allergenDeclared() {
                return Boolean(this.guestProfile && this.guestProfile.allergen_declared);
            },

            get modifierGroups() {
                if (!this.dish) return { exclusiveGroups: [], independent: [] };
                return groupModifiers(this.dish.modifiers || []);
            },

            toggleModifier(mod) {
                if (!this.dish) return;
                this.selectedModifierIds = toggleModifierInList(
                    this.selectedModifierIds,
                    mod,
                    this.dish.modifiers || []
                );
                this.addedToast = '';
            },

            resetModifiers() {
                this.selectedModifierIds = [];
                this.addedToast = '';
            },

            get evaluation() {
                const engine = this.getEngine();
                if (!this.dish || !engine) return null;

                const allMods = Array.isArray(this.dish.modifiers) ? this.dish.modifiers : [];
                const modSet = new Set(this.selectedModifierIds.map(function (x) { return parseInt(x, 10); }));
                const selectedMods = allMods.filter(function (m) { return modSet.has(parseInt(m.id, 10)); });

                const computed = engine.calculateDishWithModifiers(this.dish, selectedMods, this.qty, allMods);
                const analysis = engine.analyzeTray(
                    [{ dish: this.dish, modifiers: selectedMods, all_modifiers: allMods, qty: this.qty }],
                    this.guestProfile
                );

                const status = analysis.safety_status || 'yellow';
                const resolved = resolveBadgeAndSummary(this.dish, analysis, this.guestProfile);
                const macroShares = computeMacroShares(computed.totals);
                const thresholdBars = computeThresholdBars(
                    computed.totals,
                    this.dish,
                    this.qty,
                    analysis.targets
                );

                return {
                    computed: computed,
                    analysis: analysis,
                    safety_status: status,
                    badgeVariant: resolved.badgeVariant,
                    badgeLabel: resolved.badgeLabel,
                    statusSummary: resolved.statusSummary,
                    macroShares: macroShares,
                    thresholdBars: thresholdBars,
                    showCrossContactWarning: analysis.conflicting_allergens.length > 0,
                };
            },

            isConflictingAllergen(code) {
                const ev = this.evaluation;
                if (!ev || !ev.analysis || !Array.isArray(ev.analysis.conflicting_allergens)) {
                    return false;
                }
                return ev.analysis.conflicting_allergens.includes(code);
            },

            allergenLabel(code) {
                const meta = this.allergensMeta[code];
                return meta && meta.label ? meta.label : code;
            },

            modifierTipLabel(mod) {
                return formatModifierTipLabel(mod);
            },

            addToTray() {
                const tray = getTray();
                if (!tray || !this.dish) return false;
                const res = tray.addItem(this.dish.id, this.selectedModifierIds, this.qty);
                if (res && res.ok) {
                    this.addedToast = 'Đã thêm ' + this.qty + ' × "' + this.dish.name_vi + '" vào Khay sáng.';
                    return true;
                }
                return false;
            },
        };
    }

    return {
        groupModifiers,
        toggleModifierInList,
        formatModifierTipLabel,
        computeMacroShares,
        computeThresholdBars,
        createDishDetailController,
    };
});
