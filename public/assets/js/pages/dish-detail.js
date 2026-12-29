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
                const badgeLabel = status === 'green' ? 'Phù hợp' : (status === 'red' ? 'Hạn chế' : 'Cân nhắc');

                return {
                    computed: computed,
                    analysis: analysis,
                    safety_status: status,
                    badgeLabel: badgeLabel,
                    showCrossContactWarning: analysis.conflicting_allergens.length > 0,
                };
            },

            allergenLabel(code) {
                const meta = this.allergensMeta[code];
                return meta && meta.label ? meta.label : code;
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
        createDishDetailController,
    };
});
