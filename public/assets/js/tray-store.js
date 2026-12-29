/**
 * Global Dataset Cache & Breakfast Tray Store (Task 1A.3 — PROJECT_SPEC §4.1d & §8.2)
 * Đăng ký Alpine.store('dataset') và Alpine.store('tray') trên sự kiện alpine:init.
 * Chuẩn UMD: chạy trực tiếp trên Browser và có thể require() để unit-test trên Node.js.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvTrayCore = api;
        api.registerAlpineStores(root);
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const SCHEMA_VERSION = 1;
    const VISIBILITY_THROTTLE_MS = 5000;
    const MAX_ITEM_QTY = 5;
    const MAX_TOTAL_QTY = 15;

    const STORAGE_KEYS = Object.freeze({
        DATASET_CACHE: 'bsv_dataset_cache',
        TRAY: 'bsv_tray',
        GUEST_PROFILE: 'bsv_guest_profile',
    });

    /**
     * Bọc localStorage trong try/catch kèm fallback in-memory (chống crash Private Mode / chặn cookie).
     */
    function createSafeStorage(rawStorage) {
        const memory = new Map();

        function getItem(key) {
            try {
                if (rawStorage && typeof rawStorage.getItem === 'function') {
                    const val = rawStorage.getItem(key);
                    if (val !== null) return val;
                }
            } catch (_) {
                // Fallback sang bộ nhớ RAM
            }
            return memory.has(key) ? memory.get(key) : null;
        }

        function setItem(key, value) {
            const strVal = String(value);
            memory.set(key, strVal);
            try {
                if (rawStorage && typeof rawStorage.setItem === 'function') {
                    rawStorage.setItem(key, strVal);
                }
            } catch (_) {
                // Bỏ qua SecurityError / QuotaExceededError, vẫn giữ bản RAM
            }
        }

        function removeItem(key) {
            memory.delete(key);
            try {
                if (rawStorage && typeof rawStorage.removeItem === 'function') {
                    rawStorage.removeItem(key);
                }
            } catch (_) {
                // Bỏ qua lỗi trình duyệt
            }
        }

        function getJson(key, fallback) {
            const raw = getItem(key);
            if (!raw) return fallback;
            try {
                const parsed = JSON.parse(raw);
                return parsed !== null && typeof parsed === 'object' ? parsed : fallback;
            } catch (_) {
                return fallback;
            }
        }

        function setJson(key, data) {
            try {
                setItem(key, JSON.stringify(data));
            } catch (_) {
                // Không làm sập giao diện nếu serialize lỗi
            }
        }

        return { getItem, setItem, removeItem, getJson, setJson };
    }

    function normalizeModifierIds(ids) {
        if (!Array.isArray(ids)) return [];
        const set = new Set();
        for (let i = 0; i < ids.length; i++) {
            const n = parseInt(ids[i], 10);
            if (!Number.isNaN(n) && n > 0) set.add(n);
        }
        return Array.from(set).sort(function (a, b) { return a - b; });
    }

    function cloneItems(items) {
        return (Array.isArray(items) ? items : []).map(function (item) {
            return {
                dish_id: parseInt(item.dish_id, 10),
                qty: parseInt(item.qty, 10),
                modifier_ids: normalizeModifierIds(item.modifier_ids),
                archived: Boolean(item.archived),
                cached_name: String(item.cached_name || ''),
            };
        });
    }

    function buildIndexes(dishes) {
        const dishesById = {};
        const modifiersById = {};
        const list = Array.isArray(dishes) ? dishes : [];

        for (let i = 0; i < list.length; i++) {
            const dish = list[i];
            if (!dish || dish.id === undefined || dish.id === null) continue;
            const dId = parseInt(dish.id, 10);
            dishesById[dId] = dish;

            const mods = Array.isArray(dish.modifiers) ? dish.modifiers : [];
            for (let j = 0; j < mods.length; j++) {
                const mod = mods[j];
                if (!mod || mod.id === undefined || mod.id === null) continue;
                modifiersById[parseInt(mod.id, 10)] = mod;
            }
        }
        return { dishesById, modifiersById };
    }

    /**
     * Tạo object cho Alpine.store('dataset').
     */
    function createDatasetStore(options) {
        const opts = options || {};
        const storage = opts.storage || createSafeStorage(null);
        const apiClient = opts.apiClient || null;
        const nutritionEngine = opts.nutritionEngine || null;
        const apiUrl = opts.apiUrl || '/api/dishes';
        const throttleMs = typeof opts.throttleMs === 'number' ? opts.throttleMs : VISIBILITY_THROTTLE_MS;
        const getNow = typeof opts.now === 'function' ? opts.now : function () { return Date.now(); };
        const onUpdated = typeof opts.onUpdated === 'function' ? opts.onUpdated : function () {};

        const store = {
            loaded: false,
            loading: false,
            error: '',
            etag: '',
            datasetVersion: 0,
            rulesVersion: '1.0',
            rules: null,
            dishes: [],
            dishesById: {},
            modifiersById: {},
            smartSwaps: [],
            engine: nutritionEngine ? nutritionEngine.createEngine() : null,
            lastSyncedAt: 0,

            hydrateFromCache() {
                const cached = storage.getJson(STORAGE_KEYS.DATASET_CACHE, null);
                if (!cached || cached.schema_version !== SCHEMA_VERSION || !Array.isArray(cached.dishes)) {
                    return false;
                }
                this.applyPayload(cached, cached.etag || '', false);
                return true;
            },

            applyPayload(payload, etag, persist) {
                const dishes = Array.isArray(payload.dishes) ? payload.dishes : [];
                const swaps = Array.isArray(payload.smart_swaps) ? payload.smart_swaps : [];
                const indexes = buildIndexes(dishes);

                this.etag = etag || this.etag || '';
                this.datasetVersion = parseInt(payload.dataset_version || 1, 10);
                this.rulesVersion = String(payload.rules_version || '1.0');
                this.rules = payload.rules || null;
                this.dishes = dishes;
                this.dishesById = indexes.dishesById;
                this.modifiersById = indexes.modifiersById;
                this.smartSwaps = swaps;
                this.loaded = true;
                this.error = '';

                if (nutritionEngine) {
                    this.engine = this.rules
                        ? nutritionEngine.createEngine(this.rules)
                        : nutritionEngine.createEngine();
                }

                if (persist) {
                    storage.setJson(STORAGE_KEYS.DATASET_CACHE, {
                        schema_version: SCHEMA_VERSION,
                        etag: this.etag,
                        dataset_version: this.datasetVersion,
                        rules_version: this.rulesVersion,
                        rules: this.rules,
                        dishes: this.dishes,
                        smart_swaps: this.smartSwaps,
                        cached_at: new Date(getNow()).toISOString(),
                    });
                }

                onUpdated(this);
            },

            async sync(force) {
                if (!apiClient) return { ok: false, skipped: true };
                const nowMs = getNow();
                if (!force && this.lastSyncedAt > 0 && (nowMs - this.lastSyncedAt) < throttleMs) {
                    return { ok: true, throttled: true };
                }
                if (this.loading) {
                    return { ok: true, busy: true };
                }

                this.loading = true;
                this.error = '';
                try {
                    const headers = this.etag ? { 'If-None-Match': this.etag } : {};
                    const res = await apiClient.get(apiUrl, headers);
                    this.lastSyncedAt = getNow();

                    if (res.notModified || res.status === 304) {
                        if (res.etag) this.etag = res.etag;
                        return { ok: true, notModified: true };
                    }

                    if (res.ok && res.body && res.body.success && res.body.data) {
                        this.applyPayload(res.body.data, res.etag || '', true);
                        return { ok: true, updated: true, datasetVersion: this.datasetVersion };
                    }

                    this.error = (res.body && res.body.message) || 'Không thể tải danh mục món ăn.';
                    return { ok: false, error: this.error };
                } catch (_) {
                    this.error = 'Mất kết nối máy chủ — đang sử dụng dữ liệu đã lưu tạm.';
                    return { ok: false, error: this.error };
                } finally {
                    this.loading = false;
                }
            },
        };

        return store;
    }

    /**
     * Tạo object cho Alpine.store('tray').
     */
    function createTrayStore(options) {
        const opts = options || {};
        const storage = opts.storage || createSafeStorage(null);
        const getDataset = typeof opts.getDataset === 'function' ? opts.getDataset : function () { return null; };
        const nutritionEngine = opts.nutritionEngine || null;
        const placeholderImg = opts.placeholderImg || '/assets/img/dish-placeholder.png';

        const store = {
            items: [],
            undoSnapshot: null,
            toastMessage: '',
            toastLevel: 'info',

            hydrate() {
                const saved = storage.getJson(STORAGE_KEYS.TRAY, null);
                if (!saved || saved.schema_version !== SCHEMA_VERSION || !Array.isArray(saved.items)) {
                    this.items = [];
                    this.undoSnapshot = null;
                    return;
                }
                this.items = cloneItems(saved.items).filter(function (line) {
                    return line.dish_id > 0 && line.qty >= 1 && line.qty <= MAX_ITEM_QTY;
                });
                this.undoSnapshot = saved.undo_snapshot && Array.isArray(saved.undo_snapshot.items)
                    ? {
                        items: cloneItems(saved.undo_snapshot.items),
                        reason: String(saved.undo_snapshot.reason || ''),
                    }
                    : null;
            },

            persist() {
                const ds = getDataset();
                storage.setJson(STORAGE_KEYS.TRAY, {
                    schema_version: SCHEMA_VERSION,
                    rules_version: ds ? ds.rulesVersion : '1.0',
                    dataset_version: ds ? ds.datasetVersion : 0,
                    items: cloneItems(this.items),
                    undo_snapshot: this.undoSnapshot
                        ? {
                            items: cloneItems(this.undoSnapshot.items),
                            reason: this.undoSnapshot.reason,
                        }
                        : null,
                });
            },

            setToast(message, level) {
                this.toastMessage = String(message || '');
                this.toastLevel = level || 'info';
            },

            dismissToast() {
                this.toastMessage = '';
            },

            get totalUnits() {
                let sum = 0;
                for (let i = 0; i < this.items.length; i++) {
                    sum += parseInt(this.items[i].qty || 0, 10);
                }
                return sum;
            },

            getGuestProfile() {
                const saved = storage.getJson(STORAGE_KEYS.GUEST_PROFILE, null);
                if (!saved || typeof saved !== 'object') {
                    return { conditions: [], allergies: [], allergen_declared: false };
                }
                return {
                    conditions: Array.isArray(saved.conditions) ? saved.conditions : [],
                    allergies: Array.isArray(saved.allergies) ? saved.allergies : [],
                    allergen_declared: Boolean(saved.allergen_declared),
                    targets: saved.targets && typeof saved.targets === 'object' ? saved.targets : undefined,
                };
            },

            addItem(dishId, modifierIds, qty) {
                const dId = parseInt(dishId, 10);
                const addQty = parseInt(qty !== undefined ? qty : 1, 10);
                if (Number.isNaN(dId) || dId <= 0 || Number.isNaN(addQty) || addQty < 1) {
                    return { ok: false, reason: 'INVALID_INPUT' };
                }

                // Quyết định #4: chặn thao tác vượt trần, giữ nguyên số cũ + báo toast rõ
                if (this.totalUnits + addQty > MAX_TOTAL_QTY) {
                    this.setToast('Khay bữa sáng chỉ chứa tối đa ' + MAX_TOTAL_QTY + ' đơn vị món.', 'warning');
                    return { ok: false, reason: 'MAX_TOTAL_QTY' };
                }

                const sortedMods = normalizeModifierIds(modifierIds || []);
                const key = dId + ':' + sortedMods.join(',');
                let existingIdx = -1;
                for (let i = 0; i < this.items.length; i++) {
                    const line = this.items[i];
                    if (line.archived) continue;
                    const lineKey = line.dish_id + ':' + normalizeModifierIds(line.modifier_ids).join(',');
                    if (lineKey === key) {
                        existingIdx = i;
                        break;
                    }
                }

                if (existingIdx !== -1) {
                    if (this.items[existingIdx].qty + addQty > MAX_ITEM_QTY) {
                        this.setToast('Mỗi món (cùng tùy biến) chỉ thêm tối đa ' + MAX_ITEM_QTY + ' phần.', 'warning');
                        return { ok: false, reason: 'MAX_ITEM_QTY' };
                    }
                    this.items[existingIdx].qty += addQty;
                } else {
                    if (addQty > MAX_ITEM_QTY) {
                        this.setToast('Mỗi món (cùng tùy biến) chỉ thêm tối đa ' + MAX_ITEM_QTY + ' phần.', 'warning');
                        return { ok: false, reason: 'MAX_ITEM_QTY' };
                    }
                    const ds = getDataset();
                    const dish = ds && ds.dishesById ? ds.dishesById[dId] : null;
                    this.items.push({
                        dish_id: dId,
                        qty: addQty,
                        modifier_ids: sortedMods,
                        archived: false,
                        cached_name: dish ? String(dish.name_vi || '') : '',
                    });
                }

                this.persist();
                return { ok: true };
            },

            updateQty(index, delta) {
                if (index < 0 || index >= this.items.length) return { ok: false, reason: 'INVALID_INDEX' };
                const line = this.items[index];
                if (line.archived && delta > 0) {
                    this.setToast('Món không còn khả dụng — hãy xóa khỏi Khay.', 'warning');
                    return { ok: false, reason: 'ARCHIVED_DISH' };
                }

                const step = parseInt(delta, 10);
                const nextQty = line.qty + step;
                if (nextQty <= 0) {
                    this.removeItem(index);
                    return { ok: true, removed: true };
                }
                if (step > 0 && nextQty > MAX_ITEM_QTY) {
                    this.setToast('Mỗi món (cùng tùy biến) chỉ thêm tối đa ' + MAX_ITEM_QTY + ' phần.', 'warning');
                    return { ok: false, reason: 'MAX_ITEM_QTY' };
                }
                if (step > 0 && (this.totalUnits + step) > MAX_TOTAL_QTY) {
                    this.setToast('Khay bữa sáng chỉ chứa tối đa ' + MAX_TOTAL_QTY + ' đơn vị món.', 'warning');
                    return { ok: false, reason: 'MAX_TOTAL_QTY' };
                }

                line.qty = nextQty;
                this.persist();
                return { ok: true };
            },

            removeItem(index) {
                if (index < 0 || index >= this.items.length) return;
                this.items.splice(index, 1);
                this.persist();
            },

            clear() {
                this.items = [];
                this.undoSnapshot = null;
                this.persist();
            },

            applySwap(lineIndex, swap) {
                const ds = getDataset();
                const engine = (ds && ds.engine) || (nutritionEngine ? nutritionEngine.createEngine() : null);
                if (!ds || !engine) return false;

                const plainLines = this.items.map(function (line) {
                    return {
                        dish_id: line.dish_id,
                        qty: line.qty,
                        modifier_ids: normalizeModifierIds(line.modifier_ids),
                    };
                });

                const nextLines = engine.applySwapToTray(plainLines, lineIndex, swap, ds.dishesById, ds.modifiersById);
                if (!nextLines) return false;

                this.undoSnapshot = {
                    items: cloneItems(this.items),
                    reason: String((swap && swap.reason_vi) || 'Đã áp dụng gợi ý tối ưu Smart Swap'),
                };

                this.items = nextLines.map(function (line) {
                    const dish = ds.dishesById[line.dish_id];
                    return {
                        dish_id: line.dish_id,
                        qty: line.qty,
                        modifier_ids: normalizeModifierIds(line.modifier_ids),
                        archived: !dish,
                        cached_name: dish ? String(dish.name_vi || '') : '',
                    };
                });

                this.setToast('Đã áp dụng Smart Swap. Bạn có thể bấm Hoàn tác nếu muốn quay lại.', 'success');
                this.persist();
                return true;
            },

            undoLastSwap() {
                if (!this.undoSnapshot || !Array.isArray(this.undoSnapshot.items)) {
                    return false;
                }
                this.items = cloneItems(this.undoSnapshot.items);
                this.undoSnapshot = null;
                this.setToast('Đã hoàn tác thay đổi Smart Swap.', 'info');
                this.persist();
                return true;
            },

            /**
             * Đồng bộ lại Khay khi danh mục món thay đổi:
             * - Món bị archived -> giữ dòng hiển thị "Món không còn khả dụng" & loại khỏi tổng
             * - Tùy biến bị archived -> tự động gỡ ra, báo toast & tính lại 6 chỉ số
             */
            reconcileWithDataset() {
                const ds = getDataset();
                if (!ds || !ds.loaded) return { archivedDishes: 0, removedModifiers: 0 };

                let archivedDishes = 0;
                let removedModifiers = 0;
                const nextItems = [];

                for (let i = 0; i < this.items.length; i++) {
                    const line = this.items[i];
                    const dish = ds.dishesById[line.dish_id];
                    if (!dish || String(dish.status || 'published') !== 'published') {
                        archivedDishes++;
                        nextItems.push({
                            dish_id: line.dish_id,
                            qty: line.qty,
                            modifier_ids: normalizeModifierIds(line.modifier_ids),
                            archived: true,
                            cached_name: line.cached_name || ('Món #' + line.dish_id),
                        });
                        continue;
                    }

                    const validMods = [];
                    const origMods = normalizeModifierIds(line.modifier_ids);
                    for (let j = 0; j < origMods.length; j++) {
                        const mid = origMods[j];
                        const mod = ds.modifiersById[mid];
                        if (mod && parseInt(mod.dish_id, 10) === parseInt(dish.id, 10) && String(mod.status || 'active') === 'active') {
                            validMods.push(mid);
                        } else {
                            removedModifiers++;
                        }
                    }

                    nextItems.push({
                        dish_id: line.dish_id,
                        qty: line.qty,
                        modifier_ids: validMods,
                        archived: false,
                        cached_name: String(dish.name_vi || line.cached_name || ''),
                    });
                }

                // Gộp lại các dòng hợp lệ bị trùng nhau sau khi gỡ modifier archived
                const merged = [];
                const activeIdxByKey = {};
                for (let i = 0; i < nextItems.length; i++) {
                    const line = nextItems[i];
                    if (line.archived) {
                        merged.push(line);
                        continue;
                    }
                    const key = line.dish_id + ':' + line.modifier_ids.join(',');
                    if (Object.prototype.hasOwnProperty.call(activeIdxByKey, key)) {
                        const idx = activeIdxByKey[key];
                        merged[idx].qty = Math.min(MAX_ITEM_QTY, merged[idx].qty + line.qty);
                    } else {
                        activeIdxByKey[key] = merged.length;
                        merged.push(line);
                    }
                }

                this.items = merged;

                if (removedModifiers > 0) {
                    this.setToast('Một tùy biến không còn khả dụng đã được tự động gỡ và tính lại chỉ số.', 'warning');
                } else if (archivedDishes > 0) {
                    this.setToast('Có món trong Khay hiện không còn khả dụng và đã được loại khỏi tổng dinh dưỡng.', 'warning');
                }

                this.persist();
                return { archivedDishes, removedModifiers };
            },

            get hydratedItems() {
                const ds = getDataset();
                const result = [];
                for (let i = 0; i < this.items.length; i++) {
                    const line = this.items[i];
                    const dish = ds && ds.dishesById ? ds.dishesById[line.dish_id] : null;
                    if (!dish || line.archived) {
                        result.push({
                            dish: {
                                id: line.dish_id,
                                name_vi: line.cached_name || ('Món #' + line.dish_id),
                                status: 'archived',
                            },
                            modifiers: [],
                            qty: line.qty,
                        });
                        continue;
                    }
                    const mods = [];
                    const mids = normalizeModifierIds(line.modifier_ids);
                    for (let j = 0; j < mids.length; j++) {
                        const m = ds.modifiersById[mids[j]];
                        if (m) mods.push(m);
                    }
                    result.push({
                        dish: dish,
                        modifiers: mods,
                        all_modifiers: Array.isArray(dish.modifiers) ? dish.modifiers : [],
                        qty: line.qty,
                    });
                }
                return result;
            },

            get analysis() {
                const ds = getDataset();
                const engine = (ds && ds.engine) || (nutritionEngine ? nutritionEngine.createEngine() : null);
                if (!engine) return null;
                return engine.analyzeTray(this.hydratedItems, this.getGuestProfile());
            },

            get enrichedItems() {
                const ds = getDataset();
                const engine = (ds && ds.engine) || (nutritionEngine ? nutritionEngine.createEngine() : null);
                const out = [];

                for (let i = 0; i < this.items.length; i++) {
                    const line = this.items[i];
                    const dish = ds && ds.dishesById ? ds.dishesById[line.dish_id] : null;
                    const isArchived = Boolean(line.archived) || (ds && ds.loaded && !dish);

                    if (isArchived || !dish) {
                        out.push({
                            index: i,
                            dish_id: line.dish_id,
                            qty: line.qty,
                            isArchived: isArchived,
                            name_vi: line.cached_name || ('Món #' + line.dish_id),
                            image_src: placeholderImg,
                            modifier_labels: [],
                            totals: { kcal: 0, free_sugar_g: 0, sodium_mg: 0, protein_g: 0 },
                        });
                        continue;
                    }

                    const mods = [];
                    const modLabels = [];
                    const mids = normalizeModifierIds(line.modifier_ids);
                    for (let j = 0; j < mids.length; j++) {
                        const m = ds.modifiersById[mids[j]];
                        if (m) {
                            mods.push(m);
                            modLabels.push(String(m.label_vi || m.code || ''));
                        }
                    }

                    const computed = engine
                        ? engine.calculateDishWithModifiers(dish, mods, line.qty, dish.modifiers || [])
                        : { totals: { kcal: 0, free_sugar_g: 0, sodium_mg: 0, protein_g: 0 } };

                    out.push({
                        index: i,
                        dish_id: line.dish_id,
                        qty: line.qty,
                        isArchived: false,
                        name_vi: String(dish.name_vi || ''),
                        image_src: dish.image_src || placeholderImg,
                        modifier_labels: modLabels,
                        totals: computed.totals,
                    });
                }

                return out;
            },
        };

        return store;
    }

    function registerAlpineStores(win) {
        if (!win || !win.document) return;

        win.document.addEventListener('alpine:init', function () {
            if (!win.Alpine) return;

            const appCfg = win.BSV_APP || {};
            const storage = createSafeStorage(win.localStorage);
            let trayStoreRef = null;

            const datasetStore = createDatasetStore({
                storage: storage,
                apiClient: win.ApiClient || null,
                nutritionEngine: win.NutritionEngine || null,
                apiUrl: appCfg.apiDishesUrl || '/api/dishes',
                throttleMs: VISIBILITY_THROTTLE_MS,
                onUpdated: function () {
                    if (trayStoreRef) {
                        trayStoreRef.reconcileWithDataset();
                    }
                },
            });

            const trayStore = createTrayStore({
                storage: storage,
                getDataset: function () { return win.Alpine.store('dataset'); },
                nutritionEngine: win.NutritionEngine || null,
                placeholderImg: appCfg.placeholderImg || '/assets/img/dish-placeholder.png',
            });
            trayStoreRef = trayStore;

            win.Alpine.store('dataset', datasetStore);
            win.Alpine.store('tray', trayStore);

            // Khôi phục dữ liệu từ localStorage an toàn ngay lập tức
            const reactiveDataset = win.Alpine.store('dataset');
            const reactiveTray = win.Alpine.store('tray');
            trayStoreRef = reactiveTray;

            reactiveTray.hydrate();
            if (reactiveDataset.hydrateFromCache()) {
                reactiveTray.reconcileWithDataset();
            }

            // Đồng bộ danh mục món với Server qua ETag (không chặn render)
            reactiveDataset.sync(false);

            // Tự kiểm tra lại ETag khi người dùng chuyển tab quay lại (throttle 5s)
            win.document.addEventListener('visibilitychange', function () {
                if (win.document.visibilityState === 'visible') {
                    reactiveDataset.sync(false);
                }
            });
        });
    }

    return {
        SCHEMA_VERSION,
        VISIBILITY_THROTTLE_MS,
        MAX_ITEM_QTY,
        MAX_TOTAL_QTY,
        STORAGE_KEYS,
        createSafeStorage,
        createDatasetStore,
        createTrayStore,
        registerAlpineStores,
    };
});
