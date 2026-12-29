/**
 * Từ điển Dinh dưỡng & Modal Tùy biến Real-time (G3 — /menus)
 * Lọc 2 tầng 100% phía Client trên Alpine.store('dataset'), tìm kiếm không dấu,
 * chặn tùy biến xung đột is_exclusive và cảnh báo lây nhiễm chéo dị ứng.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvMenusCore = api;
        root.menusPage = function (config) {
            return api.createMenusController({
                initialDishes: (config && config.initialDishes) || [],
                rulesConfig: (config && config.rulesConfig) || null,
                allergensMeta: (config && config.allergensMeta) || {},
                reportErrorBase: (config && config.reportErrorBase) || '',
                menusBaseUrl: (config && config.menusBaseUrl) || '/menus',
                nutritionEngine: root.NutritionEngine || null,
                storage: root.BsvTrayCore ? root.BsvTrayCore.createSafeStorage(root.localStorage) : null,
                sessionStorage: root.sessionStorage || null,
                getDataset: function () { return root.Alpine ? root.Alpine.store('dataset') : null; },
                getTray: function () { return root.Alpine ? root.Alpine.store('tray') : null; },
                openBootstrapModal: function () {
                    const el = root.document && root.document.getElementById('dishCustomizeModal');
                    if (el && root.bootstrap && root.bootstrap.Modal) {
                        root.bootstrap.Modal.getOrCreateInstance(el).show();
                    }
                },
                closeBootstrapModal: function () {
                    const el = root.document && root.document.getElementById('dishCustomizeModal');
                    if (el && root.bootstrap && root.bootstrap.Modal) {
                        const inst = root.bootstrap.Modal.getInstance(el);
                        if (inst) inst.hide();
                    }
                },
            });
        };
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const QUICK_FILTER_KEY = 'bsv_quick_filter';
    const GUEST_PROFILE_KEY = 'bsv_guest_profile';

    const GROUP_LABELS = Object.freeze({
        noodle_portion: 'Lượng bánh phở / bún',
        rice_portion: 'Lượng cơm / xôi',
        sweetness: 'Mức độ ngọt / sữa đặc',
        broth: 'Nước dùng',
        spice: 'Độ cay',
    });

    const SAFETY_RANK = Object.freeze({
        green: 0,
        yellow: 1,
        red: 2,
    });

    /**
     * Chuẩn hóa chuỗi tìm kiếm không dấu tiếng Việt (khớp 1:1 với Helpers::normalizeSearchText PHP).
     */
    function normalizeSearchText(text) {
        let s = String(text || '');
        if (typeof s.normalize === 'function') {
            s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        s = s.toLowerCase().replace(/đ/g, 'd');
        s = s.replace(/[^a-z0-9\s]+/g, ' ').replace(/\s+/g, ' ').trim();
        return s;
    }

    function buildReportErrorUrl(base, dishName) {
        const cleanBase = String(base || '').trim();
        if (!cleanBase) return '';
        const cleanDish = String(dishName || '').trim();
        if (cleanBase.includes('{dish_name}')) {
            return cleanBase.replace('{dish_name}', encodeURIComponent(cleanDish));
        }
        if (!cleanDish) return cleanBase;
        if (cleanBase.toLowerCase().startsWith('mailto:')) {
            if (cleanBase.toLowerCase().includes('subject=')) {
                return cleanBase + encodeURIComponent(' - ' + cleanDish);
            }
            const sep = cleanBase.includes('?') ? '&' : '?';
            return cleanBase + sep + 'subject=' + encodeURIComponent('Báo sai số dinh dưỡng - ' + cleanDish);
        }
        const sep = cleanBase.includes('?') ? '&' : '?';
        return cleanBase + sep + 'dish=' + encodeURIComponent(cleanDish);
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

        const exclusiveGroups = Object.keys(groupMap).sort().map(function (k) {
            return groupMap[k];
        });

        return { exclusiveGroups, independent };
    }

    function toggleModifierInList(currentIds, targetMod, allModifiers) {
        const ids = Array.isArray(currentIds) ? currentIds.map(function (x) { return parseInt(x, 10); }) : [];
        const targetId = parseInt(targetMod.id, 10);

        if (ids.includes(targetId)) {
            return ids.filter(function (id) { return id !== targetId; });
        }

        const modById = {};
        const all = Array.isArray(allModifiers) ? allModifiers : [];
        for (let i = 0; i < all.length; i++) {
            modById[parseInt(all[i].id, 10)] = all[i];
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

    function evaluateSingleDish(engine, dish, selectedModifierIds, qty, profile) {
        const allMods = Array.isArray(dish.modifiers) ? dish.modifiers : [];
        const modSet = new Set((selectedModifierIds || []).map(function (x) { return parseInt(x, 10); }));
        const selectedMods = allMods.filter(function (m) { return modSet.has(parseInt(m.id, 10)); });

        const computed = engine.calculateDishWithModifiers(dish, selectedMods, qty || 1, allMods);
        const analysis = engine.analyzeTray(
            [{ dish: dish, modifiers: selectedMods, all_modifiers: allMods, qty: qty || 1 }],
            profile || {}
        );

        const status = analysis.safety_status || 'yellow';
        const prof = profile || {};
        const userAllergies = Array.isArray(prof.allergies) ? prof.allergies : [];
        const hasOther = userAllergies.includes('other');

        let badgeLabel = 'Cân nhắc';
        let subLabel = '';
        if (status === 'green') {
            badgeLabel = 'Phù hợp';
            subLabel = 'Đạt ngưỡng theo dữ liệu hiện có';
        } else if (status === 'red') {
            badgeLabel = 'Hạn chế';
            if (analysis.conflicting_allergens.length > 0) {
                subLabel = 'Xung đột dị ứng';
            } else if (analysis.active_conditions.some(function (c) { return c.severity === 'red'; })) {
                subLabel = 'Không hợp bệnh nền';
            } else {
                subLabel = 'Vượt > 150% ngưỡng';
            }
        } else {
            badgeLabel = 'Cân nhắc';
            if (!prof.allergen_declared) {
                subLabel = 'Chưa kiểm tra dị ứng của bạn';
            } else if (!dish.allergen_verified) {
                subLabel = 'Chưa xác minh dị ứng';
            } else if (hasOther) {
                subLabel = 'Có chất cần tránh khác — hỏi người bán';
            } else if (analysis.yellow_metrics.length > 0) {
                subLabel = 'Vượt 100%–150% ngưỡng';
            } else {
                subLabel = 'Lưu ý bệnh nền';
            }
        }

        const hasCaffeineTag = Array.isArray(dish.tags_json) && dish.tags_json.includes('caffeine');

        return {
            dish: dish,
            computed: computed,
            analysis: analysis,
            safety_status: status,
            badgeLabel: badgeLabel,
            subLabel: subLabel,
            hasCaffeineTag: hasCaffeineTag,
            showCrossContactWarning: analysis.conflicting_allergens.length > 0,
            estimatedSodiumWithoutBroth: computed.estimated_sodium_without_broth,
        };
    }

    function createMenusController(options) {
        const opts = options || {};
        const nutritionEngine = opts.nutritionEngine || null;
        const fallbackEngine = nutritionEngine
            ? (opts.rulesConfig ? nutritionEngine.createEngine(opts.rulesConfig) : nutritionEngine.createEngine())
            : null;
        const storage = opts.storage || null;
        const ss = opts.sessionStorage || null;
        const getDataset = typeof opts.getDataset === 'function' ? opts.getDataset : function () { return null; };
        const getTray = typeof opts.getTray === 'function' ? opts.getTray : function () { return null; };
        const openModalFn = typeof opts.openBootstrapModal === 'function' ? opts.openBootstrapModal : function () {};
        const closeModalFn = typeof opts.closeBootstrapModal === 'function' ? opts.closeBootstrapModal : function () {};

        const ctrl = {
            initialDishes: Array.isArray(opts.initialDishes) ? opts.initialDishes : [],
            allergensMeta: opts.allergensMeta || {},
            reportErrorBase: opts.reportErrorBase || '',
            menusBaseUrl: opts.menusBaseUrl || '/menus',

            // Bộ lọc Tầng 1
            search: '',
            category: 'all',
            region: 'all',
            dishType: 'all',

            // Bộ lọc Tầng 2
            showAdvancedFilters: false,
            giLevel: 'all',
            selectedTags: [],
            maxPrepMinutes: null,
            onlySafeAllergens: false,
            hideRedConditions: false,
            sortBy: 'fit',

            // Trạng thái nhận từ Widget 10s
            quickFilterApplied: false,
            quickFilterSummary: '',

            // Hồ sơ cục bộ của Guest
            guestProfile: { conditions: [], allergies: [], allergen_declared: false },

            // State Modal Tùy biến Real-time
            activeDish: null,
            modalModifierIds: [],
            modalQty: 1,

            // Toast phản hồi sau khi thêm Khay (Quyết định #4)
            addedToast: '',

            init() {
                this.loadGuestProfile();
                this.consumeQuickFilter();
            },

            getEngine() {
                const ds = getDataset();
                return (ds && ds.engine) || fallbackEngine;
            },

            getAllDishes() {
                const ds = getDataset();
                if (ds && ds.loaded && Array.isArray(ds.dishes) && ds.dishes.length > 0) {
                    return ds.dishes;
                }
                return this.initialDishes;
            },

            loadGuestProfile() {
                const saved = storage ? storage.getJson(GUEST_PROFILE_KEY, null) : null;
                if (!saved || typeof saved !== 'object') {
                    this.guestProfile = { conditions: [], allergies: [], allergen_declared: false };
                    return;
                }
                this.guestProfile = {
                    conditions: Array.isArray(saved.conditions) ? saved.conditions : [],
                    allergies: Array.isArray(saved.allergies) ? saved.allergies : [],
                    allergen_declared: Boolean(saved.allergen_declared),
                    targets: saved.targets && typeof saved.targets === 'object' ? saved.targets : undefined,
                };
            },

            // Quyết định #2: đọc 1 lần từ sessionStorage rồi xóa ngay để lần sau không kẹt bộ lọc
            consumeQuickFilter() {
                if (!ss || typeof ss.getItem !== 'function') return false;
                let raw = null;
                try {
                    raw = ss.getItem(QUICK_FILTER_KEY);
                } catch (_) {
                    return false;
                }
                if (!raw) return false;

                try {
                    const qf = JSON.parse(raw);
                    if (qf && typeof qf === 'object') {
                        if (Array.isArray(qf.tags) && qf.tags.length > 0) {
                            this.selectedTags = qf.tags.slice();
                        }
                        if (qf.max_prep_minutes !== null && qf.max_prep_minutes !== undefined) {
                            this.maxPrepMinutes = parseInt(qf.max_prep_minutes, 10) || null;
                        }
                        this.quickFilterApplied = true;
                        this.showAdvancedFilters = true;
                        const parts = [];
                        if (this.selectedTags.length > 0) parts.push(this.selectedTags.join(', '));
                        if (this.maxPrepMinutes) parts.push('≤ ' + this.maxPrepMinutes + ' phút');
                        this.quickFilterSummary = parts.join(' · ') || 'Gợi ý nhanh 10s';
                    }
                } catch (_) {
                    // Bỏ qua JSON hỏng
                }

                try {
                    if (typeof ss.removeItem === 'function') {
                        ss.removeItem(QUICK_FILTER_KEY);
                    }
                } catch (_) {
                    // Bỏ qua
                }
                return this.quickFilterApplied;
            },

            toggleTagFilter(tag) {
                const idx = this.selectedTags.indexOf(tag);
                if (idx === -1) this.selectedTags.push(tag);
                else this.selectedTags.splice(idx, 1);
            },

            resetFilters() {
                this.search = '';
                this.category = 'all';
                this.region = 'all';
                this.dishType = 'all';
                this.giLevel = 'all';
                this.selectedTags = [];
                this.maxPrepMinutes = null;
                this.onlySafeAllergens = false;
                this.hideRedConditions = false;
                this.sortBy = 'fit';
                this.quickFilterApplied = false;
                this.quickFilterSummary = '';
            },

            get filteredEntries() {
                const engine = this.getEngine();
                if (!engine) return [];

                const dishes = this.getAllDishes();
                const searchNorm = normalizeSearchText(this.search);
                const entries = [];

                for (let i = 0; i < dishes.length; i++) {
                    const dish = dishes[i];
                    if (!dish || String(dish.status || 'published') !== 'published') continue;

                    // Tầng 1: Search không dấu, Category, Region, Dish type
                    if (searchNorm !== '') {
                        const haystack = normalizeSearchText((dish.search_text || '') + ' ' + (dish.name_vi || '') + ' ' + (dish.name_en || ''));
                        if (!haystack.includes(searchNorm)) continue;
                    }
                    if (this.category !== 'all' && dish.category !== this.category) continue;
                    if (this.region !== 'all' && dish.region !== this.region) continue;
                    if (this.dishType !== 'all' && dish.dish_type !== this.dishType) continue;

                    // Tầng 2: GI, Tags, Thời gian chuẩn bị
                    if (this.giLevel !== 'all' && dish.gi_level !== this.giLevel) continue;
                    if (this.maxPrepMinutes !== null && Number(dish.prep_minutes || 99) > this.maxPrepMinutes) continue;
                    if (this.selectedTags.length > 0) {
                        const dTags = Array.isArray(dish.tags_json) ? dish.tags_json : [];
                        const matchesAllTags = this.selectedTags.every(function (t) { return dTags.includes(t); });
                        if (!matchesAllTags) continue;
                    }

                    const evalRes = evaluateSingleDish(engine, dish, [], 1, this.guestProfile);

                    // Quyết định #1: chỉ ẩn món dị ứng khi người dùng bật nút gạt "onlySafeAllergens"
                    if (this.onlySafeAllergens && evalRes.analysis.conflicting_allergens.length > 0) {
                        continue;
                    }
                    if (this.hideRedConditions && evalRes.analysis.active_conditions.some(function (c) { return c.severity === 'red'; })) {
                        continue;
                    }

                    entries.push(evalRes);
                }

                // Quyết định #3: Mặc định Xanh -> Vàng -> Đỏ (cùng mức theo id ASC)
                const sortBy = this.sortBy;
                entries.sort(function (a, b) {
                    if (sortBy === 'kcal_asc') return a.dish.kcal - b.dish.kcal || a.dish.id - b.dish.id;
                    if (sortBy === 'protein_desc') return b.dish.protein_g - a.dish.protein_g || a.dish.id - b.dish.id;
                    if (sortBy === 'sugar_asc') return a.dish.free_sugar_g - b.dish.free_sugar_g || a.dish.id - b.dish.id;
                    if (sortBy === 'sodium_asc') return a.dish.sodium_mg - b.dish.sodium_mg || a.dish.id - b.dish.id;

                    const ra = SAFETY_RANK[a.safety_status] !== undefined ? SAFETY_RANK[a.safety_status] : 9;
                    const rb = SAFETY_RANK[b.safety_status] !== undefined ? SAFETY_RANK[b.safety_status] : 9;
                    if (ra !== rb) return ra - rb;
                    return a.dish.id - b.dish.id;
                });

                return entries;
            },

            // =================================================================
            // MODAL TÙY BIẾN REAL-TIME
            // =================================================================
            openCustomize(dish) {
                this.activeDish = dish;
                this.modalModifierIds = [];
                this.modalQty = 1;
                openModalFn();
            },

            get modalModifierGroups() {
                if (!this.activeDish) return { exclusiveGroups: [], independent: [] };
                return groupModifiers(this.activeDish.modifiers || []);
            },

            toggleModalModifier(mod) {
                if (!this.activeDish) return;
                this.modalModifierIds = toggleModifierInList(
                    this.modalModifierIds,
                    mod,
                    this.activeDish.modifiers || []
                );
            },

            get modalEval() {
                const engine = this.getEngine();
                if (!this.activeDish || !engine) return null;
                return evaluateSingleDish(engine, this.activeDish, this.modalModifierIds, this.modalQty, this.guestProfile);
            },

            get modalReportUrl() {
                if (!this.activeDish) return '';
                return buildReportErrorUrl(this.reportErrorBase, this.activeDish.name_vi);
            },

            allergenLabel(code) {
                const meta = this.allergensMeta[code];
                return meta && meta.label ? meta.label : code;
            },

            detailUrl(slug) {
                return this.menusBaseUrl.replace(/\/$/, '') + '/' + encodeURIComponent(String(slug || ''));
            },

            addQuickToTray(dish) {
                const tray = getTray();
                if (!tray) return false;
                const res = tray.addItem(dish.id, [], 1);
                if (res && res.ok) {
                    this.addedToast = 'Đã thêm "' + dish.name_vi + '" vào Khay sáng.';
                    return true;
                }
                return false;
            },

            addCustomizedToTray() {
                const tray = getTray();
                if (!tray || !this.activeDish) return false;
                const res = tray.addItem(this.activeDish.id, this.modalModifierIds, this.modalQty);
                if (res && res.ok) {
                    const name = this.activeDish.name_vi;
                    const qty = this.modalQty;
                    closeModalFn();
                    this.addedToast = 'Đã thêm ' + qty + ' × "' + name + '" (đã tùy biến) vào Khay sáng.';
                    return true;
                }
                return false;
            },
        };

        return ctrl;
    }

    return {
        QUICK_FILTER_KEY,
        GUEST_PROFILE_KEY,
        normalizeSearchText,
        buildReportErrorUrl,
        groupModifiers,
        toggleModifierInList,
        evaluateSingleDish,
        createMenusController,
    };
});
