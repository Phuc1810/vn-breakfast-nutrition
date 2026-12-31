/**
 * Trang Phân tích Khay Bữa Sáng, Biểu đồ Macro Chart.js & Smart Swap 1 chạm (Task 1A.6 — G5).
 * 100% tính toán cục bộ bằng nutrition-engine.js (< 50ms, 0 HTTP request khi phân tích/Swap/Undo).
 * Chuẩn UMD: chạy trực tiếp trên Browser (Alpine.js) và require() được trên Node.js để kiểm thử.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvAnalysisPage = api;
        root.analysisPage = api.createAnalysisController;
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const TRIGGER_LABELS = Object.freeze({
        sugar: 'Giảm đường tự do',
        sodium: 'Giảm muối (Natri)',
        kcal: 'Cân bằng năng lượng',
        protein: 'Tăng chất đạm',
        condition: 'Phù hợp sức khỏe',
        allergen: 'Tránh chất dị ứng',
    });

    const OTHER_ALLERGEN_SWAP_NOTICE =
        'Gợi ý chỉ tối ưu chỉ số dinh dưỡng, chưa thể kiểm tra chất cần tránh khác ngoài danh sách — hãy tự kiểm tra thành phần và hỏi trực tiếp người bán.';

    const CROSS_CONTACT_NOTICE =
        'Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn.';

    function normalizeIds(ids) {
        if (!Array.isArray(ids)) return [];
        const set = new Set();
        for (let i = 0; i < ids.length; i++) {
            const n = parseInt(ids[i], 10);
            if (!Number.isNaN(n) && n > 0) set.add(n);
        }
        return Array.from(set).sort(function (a, b) { return a - b; });
    }

    function formatSigned(val, unit) {
        const num = Number(val || 0);
        if (Math.abs(num) < 1e-9) return '';
        const sign = num > 0 ? '+' : '';
        const rounded = Math.round(num * 10) / 10;
        return sign + rounded + (unit ? ' ' + unit : '');
    }

    function clampPct(actual, target) {
        const a = Number(actual || 0);
        const t = Number(target || 0);
        if (!Number.isFinite(a) || !Number.isFinite(t) || t <= 0 || a <= 0) {
            return { pct: 0, barWidth: 0 };
        }
        const pct = Math.round((a / t) * 100);
        return {
            pct: Math.max(0, pct),
            barWidth: Math.min(100, Math.max(3, Math.round((pct / 160) * 100))),
        };
    }

    function clonePlainLines(items) {
        return (Array.isArray(items) ? items : []).map(function (line) {
            return {
                dish_id: parseInt(line.dish_id || 0, 10),
                qty: parseInt(line.qty || 1, 10) || 1,
                modifier_ids: normalizeIds(line.modifier_ids),
                archived: Boolean(line.archived),
                cached_name: String(line.cached_name || ''),
            };
        });
    }

    function consolidateTrayItems(items, maxItemQty) {
        const cap = maxItemQty || 5;
        const merged = [];
        const activeIdxByKey = {};

        for (let i = 0; i < items.length; i++) {
            const line = items[i];
            if (line.archived) {
                merged.push(line);
                continue;
            }
            const mods = normalizeIds(line.modifier_ids);
            const key = line.dish_id + ':' + mods.join(',');
            if (Object.prototype.hasOwnProperty.call(activeIdxByKey, key)) {
                const idx = activeIdxByKey[key];
                merged[idx].qty = Math.min(cap, merged[idx].qty + line.qty);
            } else {
                activeIdxByKey[key] = merged.length;
                merged.push({
                    dish_id: line.dish_id,
                    qty: line.qty,
                    modifier_ids: mods,
                    archived: false,
                    cached_name: line.cached_name || '',
                });
            }
        }
        return merged;
    }

    /**
     * Khởi tạo Alpine component cho trang /analysis.
     * Hỗ trợ inject trayStore / datasetStore / engine / ChartCtor khi chạy unit-test trên Node.js.
     */
    function createAnalysisController(config) {
        const cfg = config || {};
        const allergensDict = cfg.allergens || {};
        const conditionsDict = cfg.conditions || {};
        const ChartOverride = cfg.Chart || null;
        let chartInstance = null;

        return {
            allergensDict: allergensDict,
            conditionsDict: conditionsDict,
            crossContactNotice: CROSS_CONTACT_NOTICE,
            otherAllergenSwapNotice: OTHER_ALLERGEN_SWAP_NOTICE,
            chartAvailable: true,
            lastActionFeedback: '',

            get tray() {
                if (cfg.trayStore) return cfg.trayStore;
                return this.$store ? this.$store.tray : null;
            },

            get dataset() {
                if (cfg.datasetStore) return cfg.datasetStore;
                return this.$store ? this.$store.dataset : null;
            },

            get engine() {
                if (cfg.engine) return cfg.engine;
                const ds = this.dataset;
                if (ds && ds.engine) return ds.engine;
                if (typeof globalThis !== 'undefined' && globalThis.NutritionEngine) {
                    return globalThis.NutritionEngine.createEngine();
                }
                return null;
            },

            get guestProfile() {
                const t = this.tray;
                if (t && typeof t.getGuestProfile === 'function') {
                    return t.getGuestProfile();
                }
                return { conditions: [], allergies: [], allergen_declared: false };
            },

            get analysis() {
                const t = this.tray;
                if (!t) return null;
                return t.analysis || null;
            },

            get isEmpty() {
                const a = this.analysis;
                return !a || a.is_empty === true;
            },

            get enrichedItems() {
                const t = this.tray;
                if (!t || !Array.isArray(t.enrichedItems)) return [];
                return t.enrichedItems;
            },

            get hasUndo() {
                const t = this.tray;
                return Boolean(t && t.undoSnapshot && Array.isArray(t.undoSnapshot.items));
            },

            get undoReason() {
                const t = this.tray;
                return (t && t.undoSnapshot && t.undoSnapshot.reason) || 'Vừa tối ưu Khay bữa sáng';
            },

            get profileSummary() {
                const p = this.guestProfile;
                const a = this.analysis;
                const targets = (a && a.targets) || (p && p.targets) || {
                    target_kcal: 500,
                    target_protein_g: 25,
                    target_carb_g: 69,
                    target_fat_g: 14,
                    max_free_sugar_g: 10,
                    max_sodium_mg: 600,
                };

                const allergies = Array.isArray(p.allergies) ? p.allergies : [];
                const conditions = Array.isArray(p.conditions) ? p.conditions : [];
                const hasCustomTargets = Boolean(p && p.targets && p.targets.target_kcal);
                const isPersonalized = hasCustomTargets || allergies.length > 0 || conditions.length > 0 || Boolean(p.allergen_declared);

                const allergyLabels = allergies.map(function (code) {
                    const meta = allergensDict[code];
                    return (meta && meta.label) ? meta.label : code;
                });
                const conditionLabels = conditions.map(function (code) {
                    return conditionsDict[code] || code;
                });

                return {
                    isPersonalized: isPersonalized,
                    hasCustomTargets: hasCustomTargets,
                    allergenDeclared: Boolean(p.allergen_declared),
                    hasOtherAllergen: allergies.includes('other'),
                    allergyCount: allergies.length,
                    conditionCount: conditions.length,
                    allergyLabels: allergyLabels,
                    conditionLabels: conditionLabels,
                    targets: targets,
                };
            },

            get safetyStatus() {
                const a = this.analysis;
                return a ? a.safety_status : null;
            },

            get showRedBanner() {
                return !this.isEmpty && this.safetyStatus === 'red';
            },

            get showYellowBanner() {
                return !this.isEmpty && this.safetyStatus === 'yellow';
            },

            get showGreenBanner() {
                return !this.isEmpty && this.safetyStatus === 'green';
            },

            get conflictingAllergenLabels() {
                const a = this.analysis;
                if (!a || !Array.isArray(a.conflicting_allergens)) return [];
                return a.conflicting_allergens.map(function (code) {
                    const meta = allergensDict[code];
                    return (meta && meta.label) ? meta.label : code;
                });
            },

            formatSafetyReason(reason) {
                if (!reason || typeof reason !== 'object') return '';
                const code = String(reason.code || '');
                if (code === 'allergen_not_declared') {
                    return 'Bạn chưa cho biết mình có dị ứng thực phẩm nào không, nên hệ thống tạm chưa xác nhận bữa sáng này an toàn hoàn toàn cho bạn.';
                }
                if (code === 'allergen_unverified') {
                    return 'Có món chưa được xác minh đầy đủ danh mục dị ứng — hãy hỏi trực tiếp người bán.';
                }
                if (code === 'allergen_other_selected') {
                    return 'Bạn có chất cần tránh khác ngoài danh sách — hãy hỏi trực tiếp người bán trước khi ăn.';
                }
                if (code === 'metric_red_kcal') return 'Năng lượng đang vượt cao so với mục tiêu 1 bữa sáng.';
                if (code === 'metric_red_free_sugar_g') return 'Đường tự do đang vượt cao so với mức gợi ý 1 bữa sáng.';
                if (code === 'metric_red_sodium_mg') return 'Lượng Natri (muối) đang vượt cao so với mức gợi ý 1 bữa sáng.';
                if (code === 'metric_yellow_kcal') return 'Năng lượng hơi cao hơn mục tiêu 1 bữa sáng.';
                if (code === 'metric_yellow_free_sugar_g') return 'Đường tự do hơi cao hơn mức gợi ý 1 bữa sáng.';
                if (code === 'metric_yellow_sodium_mg') return 'Lượng Natri (muối) hơi cao hơn mức gợi ý 1 bữa sáng.';
                if (code.startsWith('allergen_')) {
                    const aCode = code.slice('allergen_'.length);
                    const meta = allergensDict[aCode];
                    return 'Chứa thành phần dị ứng / không dung nạp: ' + ((meta && meta.label) ? meta.label : aCode) + '.';
                }
                return String(reason.message || reason.label || '');
            },

            get redReasons() {
                const a = this.analysis;
                const self = this;
                if (!a || !Array.isArray(a.safety_reasons)) return [];
                return a.safety_reasons
                    .filter(function (r) {
                        return r && (r.level === 'red' || r.severity === 'red');
                    })
                    .map(function (r) {
                        return Object.assign({}, r, { message: self.formatSafetyReason(r) });
                    });
            },

            get yellowReasons() {
                const a = this.analysis;
                const self = this;
                if (!a || !Array.isArray(a.safety_reasons)) return [];
                return a.safety_reasons
                    .filter(function (r) {
                        return r && (r.level === 'yellow' || r.severity === 'yellow');
                    })
                    .map(function (r) {
                        return Object.assign({}, r, { message: self.formatSafetyReason(r) });
                    });
            },

            get scoreHeadline() {
                const a = this.analysis;
                if (!a || a.is_empty) {
                    return {
                        shortStatus: '',
                        label: '',
                        subtext: '',
                        allowPraise: false,
                        badgeClass: 'badge-nutri-warn',
                        ringColor: '#808988',
                    };
                }

                // Quy tắc bắt buộc (§4.1c & §9.2): Khi có Đỏ dị ứng hoặc bệnh nền -> tắt mọi lời khen tích cực
                if (a.suppress_score_praise) {
                    return {
                        shortStatus: 'Độc lập cảnh báo',
                        label: 'Điểm cân bằng dinh dưỡng',
                        subtext: 'Cảnh báo dị ứng hoặc tình trạng sức khỏe phía trên luôn có mức ưu tiên cao hơn điểm cân bằng.',
                        allowPraise: false,
                        badgeClass: 'badge-nutri-danger',
                        ringColor: '#dc2626',
                    };
                }

                const score = Number(a.balance_score || 0);
                if (a.low_energy_warning) {
                    return {
                        shortStatus: 'Ít năng lượng',
                        label: 'Bữa sáng hơi ít năng lượng',
                        subtext: 'Tổng năng lượng đang dưới 35% mục tiêu bữa sáng nên điểm cân bằng được giới hạn trần.',
                        allowPraise: false,
                        badgeClass: 'badge-nutri-warn',
                        ringColor: '#b45309',
                    };
                }

                if (score >= 85) {
                    return {
                        shortStatus: 'Cân bằng tốt',
                        label: 'Bữa sáng hài hòa dưỡng chất',
                        subtext: 'Năng lượng, đạm, đường và muối đang phối hợp rất hợp lý với mục tiêu của bạn.',
                        allowPraise: true,
                        badgeClass: 'badge-nutri-safe',
                        ringColor: '#15803d',
                    };
                }
                if (score >= 65) {
                    return {
                        shortStatus: 'Khá ổn',
                        label: 'Khá ổn — có thể nhẹ hơn một chút',
                        subtext: 'Một vài chỉ số đang sát hoặc hơi vượt mức gợi ý — thử bấm tối ưu 1 chạm ở cột bên phải.',
                        allowPraise: true,
                        badgeClass: 'badge-nutri-warn',
                        ringColor: '#b45309',
                    };
                }
                return {
                    shortStatus: 'Cần điều chỉnh',
                    label: 'Đang lệch so với mức gợi ý',
                    subtext: 'Bữa sáng hơi nặng muối, đường hoặc năng lượng — hãy thử các gợi ý tối ưu 1 chạm ở cột bên phải.',
                    allowPraise: false,
                    badgeClass: 'badge-nutri-danger',
                    ringColor: '#dc2626',
                };
            },

            get scoreRingDashArray() {
                const a = this.analysis;
                const score = (a && !a.is_empty) ? Math.max(0, Math.min(100, Number(a.balance_score || 0))) : 0;
                const circ = 314.16;
                const filled = Math.round(((score / 100) * circ) * 100) / 100;
                return filled + ' ' + circ;
            },

            get macroSummary() {
                const a = this.analysis;
                if (!a || a.is_empty || !a.macro_pct) {
                    return { protein: 0, carb: 0, fat: 0 };
                }
                return {
                    protein: Number(a.macro_pct.protein || 0),
                    carb: Number(a.macro_pct.carb || 0),
                    fat: Number(a.macro_pct.fat || 0),
                };
            },

            get macroTotals() {
                const a = this.analysis;
                if (!a || a.is_empty || !a.totals) {
                    return { kcal: 0, protein_g: 0, carb_g: 0, fat_g: 0 };
                }
                return {
                    kcal: Math.round(Number(a.totals.kcal || 0)),
                    protein_g: Math.round(Number(a.totals.protein_g || 0) * 10) / 10,
                    carb_g: Math.round(Number(a.totals.carb_g || 0) * 10) / 10,
                    fat_g: Math.round(Number(a.totals.fat_g || 0) * 10) / 10,
                };
            },

            isStudioThumb(item) {
                if (!item) return false;
                const src = String(item.image_src || '').toLowerCase().split('?')[0];
                return src.endsWith('.png');
            },

            /**
             * 6 thanh tiến độ đối chiếu ngưỡng bữa sáng.
             * Trả mảng rỗng [] khi Khay trống.
             */
            get progressBars() {
                const a = this.analysis;
                if (!a || a.is_empty) return [];

                const totals = a.totals || {};
                const targets = a.targets || {};
                const redMetrics = Array.isArray(a.red_metrics) ? a.red_metrics : [];
                const yellowMetrics = Array.isArray(a.yellow_metrics) ? a.yellow_metrics : [];

                const kcalCalc = clampPct(totals.kcal, targets.target_kcal);
                let kcalStatus = 'safe';
                if (redMetrics.includes('kcal') || a.low_energy_warning) {
                    kcalStatus = 'danger';
                } else if (yellowMetrics.includes('kcal') || Number(totals.kcal || 0) < 0.7 * Number(targets.target_kcal || 500)) {
                    kcalStatus = 'warn';
                }

                const proCalc = clampPct(totals.protein_g, targets.target_protein_g);
                const proStatus = Number(totals.protein_g || 0) < 0.75 * Number(targets.target_protein_g || 25) ? 'warn' : 'safe';

                const carbCalc = clampPct(totals.carb_g, targets.target_carb_g);
                const carbStatus = (a.macro_pct && Number(a.macro_pct.carb || 0) > 70) ? 'warn' : 'safe';

                const fatCalc = clampPct(totals.fat_g, targets.target_fat_g);
                const fatStatus = Number(totals.fat_g || 0) > 1.2 * Number(targets.target_fat_g || 14) ? 'warn' : 'safe';

                const sugarCalc = clampPct(totals.free_sugar_g, targets.max_free_sugar_g);
                let sugarStatus = 'safe';
                if (redMetrics.includes('free_sugar_g')) sugarStatus = 'danger';
                else if (yellowMetrics.includes('free_sugar_g')) sugarStatus = 'warn';

                const sodiumCalc = clampPct(totals.sodium_mg, targets.max_sodium_mg);
                let sodiumStatus = 'safe';
                if (redMetrics.includes('sodium_mg')) sodiumStatus = 'danger';
                else if (yellowMetrics.includes('sodium_mg')) sodiumStatus = 'warn';

                function statusBarClass(status, defaultClass) {
                    if (status === 'danger') return 'is-danger';
                    if (status === 'warn') return 'is-warn';
                    return defaultClass;
                }

                function statusLabel(status, isLimit) {
                    if (status === 'danger') return isLimit ? 'Vượt nhiều' : 'Lệch mạnh';
                    if (status === 'warn') return isLimit ? 'Hơi cao' : 'Chưa tối ưu';
                    return 'Đạt mức';
                }

                return [
                    {
                        key: 'kcal',
                        label: 'Năng lượng',
                        actual: Math.round(Number(totals.kcal || 0)),
                        target: Math.round(Number(targets.target_kcal || 0)),
                        unit: 'kcal',
                        isLimit: false,
                        pct: kcalCalc.pct,
                        barWidth: kcalCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: kcalStatus,
                        statusText: statusLabel(kcalStatus, false),
                        barClass: statusBarClass(kcalStatus, 'is-safe'),
                        textClass: kcalStatus === 'danger' ? 'bsv-thresh-val is-danger' : (kcalStatus === 'warn' ? 'bsv-thresh-val is-warn' : 'bsv-thresh-val is-safe'),
                    },
                    {
                        key: 'protein_g',
                        label: 'Chất đạm',
                        actual: Math.round(Number(totals.protein_g || 0) * 10) / 10,
                        target: Math.round(Number(targets.target_protein_g || 0) * 10) / 10,
                        unit: 'g',
                        isLimit: false,
                        pct: proCalc.pct,
                        barWidth: proCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: proStatus,
                        statusText: proStatus === 'warn' ? 'Hơi ít đạm' : 'Đủ đạm',
                        barClass: statusBarClass(proStatus, 'is-protein'),
                        textClass: 'nutri-text-protein',
                    },
                    {
                        key: 'carb_g',
                        label: 'Tinh bột',
                        actual: Math.round(Number(totals.carb_g || 0) * 10) / 10,
                        target: Math.round(Number(targets.target_carb_g || 0) * 10) / 10,
                        unit: 'g',
                        isLimit: false,
                        pct: carbCalc.pct,
                        barWidth: carbCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: carbStatus,
                        statusText: carbStatus === 'warn' ? 'Hơi nhiều' : 'Cân đối',
                        barClass: statusBarClass(carbStatus, 'is-carb'),
                        textClass: 'nutri-text-carb',
                    },
                    {
                        key: 'fat_g',
                        label: 'Chất béo',
                        actual: Math.round(Number(totals.fat_g || 0) * 10) / 10,
                        target: Math.round(Number(targets.target_fat_g || 0) * 10) / 10,
                        unit: 'g',
                        isLimit: false,
                        pct: fatCalc.pct,
                        barWidth: fatCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: fatStatus,
                        statusText: fatStatus === 'warn' ? 'Hơi nhiều' : 'Cân đối',
                        barClass: statusBarClass(fatStatus, 'is-fat'),
                        textClass: 'nutri-text-fat',
                    },
                    {
                        key: 'free_sugar_g',
                        label: 'Đường tự do',
                        actual: Math.round(Number(totals.free_sugar_g || 0) * 10) / 10,
                        target: Math.round(Number(targets.max_free_sugar_g || 0) * 10) / 10,
                        unit: 'g',
                        isLimit: true,
                        pct: sugarCalc.pct,
                        barWidth: sugarCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: sugarStatus,
                        statusText: statusLabel(sugarStatus, true),
                        barClass: statusBarClass(sugarStatus, 'is-sugar'),
                        textClass: sugarStatus === 'danger' ? 'bsv-thresh-val is-danger' : (sugarStatus === 'warn' ? 'bsv-thresh-val is-warn' : 'nutri-text-sugar'),
                    },
                    {
                        key: 'sodium_mg',
                        label: 'Natri (muối)',
                        actual: Math.round(Number(totals.sodium_mg || 0)),
                        target: Math.round(Number(targets.max_sodium_mg || 0)),
                        unit: 'mg',
                        isLimit: true,
                        pct: sodiumCalc.pct,
                        barWidth: sodiumCalc.barWidth,
                        thresholdMarkerPct: 62.5,
                        status: sodiumStatus,
                        statusText: statusLabel(sodiumStatus, true),
                        barClass: statusBarClass(sodiumStatus, 'is-sodium'),
                        textClass: sodiumStatus === 'danger' ? 'bsv-thresh-val is-danger' : (sodiumStatus === 'warn' ? 'bsv-thresh-val is-warn' : 'nutri-text-sodium'),
                    },
                ];
            },

            /**
             * Chống Alert Fatigue cho món nước Việt:
             * Tính song song tổng Natri ước tính của Khay nếu bật "Không húp hết nước dùng"
             * trực tiếp từ dish_modifiers.delta_sodium_mg (không dùng % chung).
             */
            get brothReductionEstimate() {
                const a = this.analysis;
                const t = this.tray;
                const ds = this.dataset;
                if (!a || a.is_empty || !t || !ds || !ds.dishesById) return null;

                let savedSodium = 0;
                const candidates = [];

                for (let idx = 0; idx < t.items.length; idx++) {
                    const line = t.items[idx];
                    if (!line || line.archived) continue;
                    const dish = ds.dishesById[line.dish_id];
                    if (!dish || String(dish.status || 'published') !== 'published') continue;
                    if (String(dish.dish_type || '') !== 'soup') continue;

                    const selectedIds = normalizeIds(line.modifier_ids);
                    const allMods = Array.isArray(dish.modifiers) ? dish.modifiers : [];
                    let chosenMod = null;

                    for (let j = 0; j < allMods.length; j++) {
                        const mod = allMods[j];
                        if (!mod || String(mod.status || 'active') !== 'active') continue;
                        const modId = parseInt(mod.id || 0, 10);
                        const isBrothMod = mod.pref_key === 'less_broth' || mod.code === 'no_broth';
                        const deltaNa = parseInt(mod.delta_sodium_mg || 0, 10) || 0;
                        if (isBrothMod && deltaNa < 0) {
                            if (selectedIds.includes(modId)) {
                                chosenMod = null;
                                break;
                            }
                            chosenMod = mod;
                            break;
                        }
                    }

                    if (chosenMod) {
                        const qty = Math.max(1, parseInt(line.qty || 1, 10) || 1);
                        const deltaAbs = Math.abs(parseInt(chosenMod.delta_sodium_mg || 0, 10) || 0);
                        const lineSaved = deltaAbs * qty;
                        if (lineSaved > 0) {
                            savedSodium += lineSaved;
                            candidates.push({
                                lineIndex: idx,
                                dishId: parseInt(dish.id, 10),
                                dishName: String(dish.name_vi || ''),
                                modifierId: parseInt(chosenMod.id, 10),
                                modifierLabel: String(chosenMod.label_vi || 'Không húp hết nước dùng'),
                                savedSodium: lineSaved,
                            });
                        }
                    }
                }

                if (candidates.length === 0 || savedSodium <= 0) return null;

                const currentTotal = Number(a.totals.sodium_mg || 0);
                const estimatedTotal = Math.max(0, currentTotal - savedSodium);
                return {
                    currentTotalSodium: currentTotal,
                    savedSodium: savedSodium,
                    estimatedTotalSodium: estimatedTotal,
                    maxSodium: Number(a.targets.max_sodium_mg || 600),
                    candidates: candidates,
                };
            },

            /**
             * Top 3 gợi ý Smart Swap 1 chạm (chạy 100% cục bộ bằng nutrition-engine.js).
             */
            get smartSwaps() {
                const a = this.analysis;
                const t = this.tray;
                const ds = this.dataset;
                const eng = this.engine;
                if (!a || a.is_empty || !t || !ds || !eng) return [];

                const plainLines = t.items.map(function (line) {
                    return {
                        dish_id: parseInt(line.dish_id || 0, 10),
                        qty: parseInt(line.qty || 1, 10) || 1,
                        modifier_ids: normalizeIds(line.modifier_ids),
                    };
                });

                const rawSwaps = eng.suggestSmartSwaps(
                    plainLines,
                    this.guestProfile,
                    Array.isArray(ds.smartSwaps) ? ds.smartSwaps : [],
                    ds.dishesById || {},
                    ds.modifiersById || {}
                );

                const dishesById = ds.dishesById || {};
                const modifiersById = ds.modifiersById || {};

                return rawSwaps.map(function (swap) {
                    const sourceDish = dishesById[swap.source_dish_id];
                    const targetDish = swap.target_dish_id !== null ? dishesById[swap.target_dish_id] : null;
                    const targetMod = swap.target_modifier_id !== null ? modifiersById[swap.target_modifier_id] : null;

                    const actionType = swap.target_modifier_id !== null ? 'modifier' : 'dish';
                    const actionTitle = actionType === 'modifier'
                        ? ('Bật tùy biến: ' + (targetMod ? targetMod.label_vi : 'Tùy biến tối ưu'))
                        : ('Đổi sang: ' + (targetDish ? targetDish.name_vi : 'Món thay thế'));

                    const delta = swap.delta_preview || {};
                    const deltaChips = [];
                    if (delta.sodium_mg) {
                        deltaChips.push({
                            text: formatSigned(delta.sodium_mg, 'mg Na'),
                            tone: delta.sodium_mg < 0 ? 'safe' : 'warn',
                        });
                    }
                    if (delta.free_sugar_g) {
                        deltaChips.push({
                            text: formatSigned(delta.free_sugar_g, 'g đường'),
                            tone: delta.free_sugar_g < 0 ? 'safe' : 'warn',
                        });
                    }
                    if (delta.kcal) {
                        deltaChips.push({
                            text: formatSigned(delta.kcal, 'kcal'),
                            tone: 'neutral',
                        });
                    }
                    if (delta.protein_g) {
                        deltaChips.push({
                            text: formatSigned(delta.protein_g, 'g đạm'),
                            tone: delta.protein_g > 0 ? 'safe' : 'neutral',
                        });
                    }
                    if (delta.balance_score) {
                        deltaChips.push({
                            text: formatSigned(delta.balance_score, 'điểm'),
                            tone: delta.balance_score > 0 ? 'safe' : 'neutral',
                        });
                    }

                    return Object.assign({}, swap, {
                        sourceDishName: sourceDish ? String(sourceDish.name_vi || '') : ('Món #' + swap.source_dish_id),
                        actionType: actionType,
                        actionTitle: actionTitle,
                        triggerLabel: TRIGGER_LABELS[swap.trigger_metric] || 'Tối ưu bữa sáng',
                        deltaChips: deltaChips,
                        otherNotice: swap.unverified_for_other ? OTHER_ALLERGEN_SWAP_NOTICE : '',
                    });
                });
            },

            applySwap(swap) {
                const t = this.tray;
                if (!t || !swap) return false;
                const ok = t.applySwap(swap.line_index, swap);
                if (ok) {
                    this.lastActionFeedback = 'Đã áp dụng: ' + (swap.actionTitle || swap.reason_vi || 'Smart Swap');
                    this.syncMacroChart();
                }
                return ok;
            },

            /**
             * Nút 1 chạm trên hộp ước tính giảm Natri món nước (hỗ trợ Hoàn tác 1 chạm).
             */
            applyBrothReduction() {
                const est = this.brothReductionEstimate;
                const t = this.tray;
                const ds = this.dataset;
                if (!est || !t || !ds || !est.candidates.length) return false;

                const modifiersById = ds.modifiersById || {};
                const beforeSnapshot = clonePlainLines(t.items);
                const nextItems = clonePlainLines(t.items);

                for (let i = 0; i < est.candidates.length; i++) {
                    const cand = est.candidates[i];
                    const line = nextItems[cand.lineIndex];
                    if (!line || line.archived) continue;

                    const targetMod = modifiersById[cand.modifierId];
                    if (!targetMod) continue;

                    const targetGroup = targetMod.group_code ? String(targetMod.group_code) : null;
                    const targetExclusive = Boolean(targetMod.is_exclusive);

                    const filtered = line.modifier_ids.filter(function (existingId) {
                        const existingMod = modifiersById[existingId];
                        if (targetGroup !== null && existingMod) {
                            const existingGroup = existingMod.group_code ? String(existingMod.group_code) : null;
                            const existingExclusive = Boolean(existingMod.is_exclusive);
                            if (existingGroup === targetGroup && (targetExclusive || existingExclusive)) {
                                return false;
                            }
                        }
                        return true;
                    });
                    filtered.push(cand.modifierId);
                    line.modifier_ids = normalizeIds(filtered);
                }

                t.undoSnapshot = {
                    items: beforeSnapshot,
                    reason: 'Đã bật "Không húp hết nước dùng" (giảm ước tính ' + est.savedSodium + ' mg Natri)',
                };
                t.items = consolidateTrayItems(nextItems, 5);
                if (typeof t.setToast === 'function') {
                    t.setToast('Đã bật tùy biến không húp hết nước dùng — bấm Hoàn tác nếu muốn quay lại.', 'success');
                }
                if (typeof t.persist === 'function') {
                    t.persist();
                }
                this.lastActionFeedback = t.undoSnapshot.reason;
                this.syncMacroChart();
                return true;
            },

            undoSwap() {
                const t = this.tray;
                if (!t || typeof t.undoLastSwap !== 'function') return false;
                const ok = t.undoLastSwap();
                if (ok) {
                    this.lastActionFeedback = 'Đã hoàn tác Khay về trạng thái trước đó.';
                    this.syncMacroChart();
                }
                return ok;
            },

            updateItemQty(index, delta) {
                const t = this.tray;
                if (!t || typeof t.updateQty !== 'function') return;
                t.updateQty(index, delta);
                this.syncMacroChart();
            },

            removeItem(index) {
                const t = this.tray;
                if (!t || typeof t.removeItem !== 'function') return;
                t.removeItem(index);
                this.syncMacroChart();
            },

            clearTray() {
                const t = this.tray;
                if (!t || typeof t.clear !== 'function') return;
                t.clear();
                this.syncMacroChart();
            },

            destroyMacroChart() {
                if (chartInstance && typeof chartInstance.destroy === 'function') {
                    chartInstance.destroy();
                }
                chartInstance = null;
            },

            syncMacroChart() {
                const ChartCtor = ChartOverride || (typeof globalThis !== 'undefined' ? globalThis.Chart : null);
                if (typeof ChartCtor !== 'function') {
                    this.chartAvailable = false;
                    return false;
                }
                this.chartAvailable = true;

                if (this.isEmpty) {
                    this.destroyMacroChart();
                    return false;
                }

                const canvas = (this.$refs && this.$refs.macroChartCanvas) || null;
                if (!canvas) return false;

                const pct = this.macroSummary;
                const dataValues = [pct.protein, pct.carb, pct.fat];
                const hasData = (pct.protein + pct.carb + pct.fat) > 0;
                const seriesData = hasData ? dataValues : [1, 1, 1];

                if (chartInstance && chartInstance.canvas === canvas) {
                    chartInstance.data.datasets[0].data = seriesData;
                    chartInstance.update('none');
                    return true;
                }

                this.destroyMacroChart();
                chartInstance = new ChartCtor(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Chất đạm', 'Tinh bột', 'Chất béo'],
                        datasets: [{
                            data: seriesData,
                            backgroundColor: ['#0369a1', '#b45309', '#6d28d9'],
                            borderColor: '#fef9ef',
                            borderWidth: 2,
                            hoverOffset: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        cutout: '68%',
                        animation: { duration: 180 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        if (!hasData) return ctx.label + ': 0%';
                                        return ctx.label + ': ' + ctx.parsed + '% năng lượng';
                                    },
                                },
                            },
                        },
                    },
                });
                return true;
            },

            init() {
                const self = this;
                if (typeof this.$nextTick === 'function') {
                    this.$nextTick(function () {
                        self.syncMacroChart();
                    });
                }
                if (typeof this.$watch === 'function') {
                    this.$watch(
                        function () {
                            const a = self.analysis;
                            if (!a || a.is_empty) return 'empty';
                            return [
                                a.totals.kcal,
                                a.totals.protein_g,
                                a.totals.carb_g,
                                a.totals.fat_g,
                                a.totals.free_sugar_g,
                                a.totals.sodium_mg,
                                a.balance_score,
                            ].join('|');
                        },
                        function () {
                            if (typeof self.$nextTick === 'function') {
                                self.$nextTick(function () {
                                    self.syncMacroChart();
                                });
                            } else {
                                self.syncMacroChart();
                            }
                        }
                    );
                }
            },
        };
    }

    return {
        TRIGGER_LABELS: TRIGGER_LABELS,
        CROSS_CONTACT_NOTICE: CROSS_CONTACT_NOTICE,
        OTHER_ALLERGEN_SWAP_NOTICE: OTHER_ALLERGEN_SWAP_NOTICE,
        createAnalysisController: createAnalysisController,
    };
});
