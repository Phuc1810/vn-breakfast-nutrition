/**
 * Trang chủ — Widget Gợi ý nhanh 10 giây (G2 — PROJECT_SPEC §5.1)
 * Lưu bộ lọc qua sessionStorage['bsv_quick_filter'] (tuyệt đối không gắn tình trạng sức khỏe lên URL query).
 * Chuẩn UMD: chạy trực tiếp với Alpine.js trên Browser và test được bằng Node.js.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvHomeCore = api;
        root.homeQuickFilter = function (config) {
            return api.createHomeQuickFilter({
                menusEnabled: Boolean(config && config.menusEnabled),
                menusUrl: (config && config.menusUrl) || '/menus',
                sessionStorage: root.sessionStorage || null,
                localStorage: root.localStorage || null,
                getDataset: function () { return root.Alpine ? root.Alpine.store('dataset') : null; },
                getTray: function () { return root.Alpine ? root.Alpine.store('tray') : null; },
                navigate: function (url) { root.location.href = url; },
            });
        };

        // Adaptive Header trên Trang chủ: trong suốt trên Video -> tự chuyển nền kem Parchment khi cuộn / mở menu mobile
        (function initAdaptiveHomeHeader() {
            if (!root.document) return;
            const setup = function () {
                const header = root.document.querySelector('[data-adaptive-header="1"]');
                if (!header) return;

                const syncHeight = function () {
                    const h = Math.max(56, Math.round(header.getBoundingClientRect().height));
                    root.document.documentElement.style.setProperty('--bsv-header-h', h + 'px');
                };

                // Hysteresis (bật ở > 56px, chỉ tắt khi < 24px) + rAF throttle chống giật rung tại ranh giới cuộn
                let isScrolled = false;
                let scrollTicking = false;
                const applyScrollState = function () {
                    scrollTicking = false;
                    const y = root.scrollY || root.pageYOffset || 0;
                    if (!isScrolled && y > 56) {
                        isScrolled = true;
                        header.classList.add('is-scrolled');
                    } else if (isScrolled && y < 24) {
                        isScrolled = false;
                        header.classList.remove('is-scrolled');
                    }
                };

                const onScroll = function () {
                    if (scrollTicking) return;
                    scrollTicking = true;
                    if (typeof root.requestAnimationFrame === 'function') {
                        root.requestAnimationFrame(applyScrollState);
                    } else {
                        applyScrollState();
                    }
                };

                const navCollapse = root.document.getElementById('mainNavbar');
                if (navCollapse) {
                    navCollapse.addEventListener('show.bs.collapse', function () {
                        header.classList.add('is-menu-open');
                    });
                    navCollapse.addEventListener('hidden.bs.collapse', function () {
                        header.classList.remove('is-menu-open');
                    });
                }

                syncHeight();
                applyScrollState();
                root.addEventListener('scroll', onScroll, { passive: true });
                root.addEventListener('resize', syncHeight, { passive: true });
            };

            if (root.document.readyState === 'loading') {
                root.document.addEventListener('DOMContentLoaded', setup, { once: true });
            } else {
                setup();
            }
        })();
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const SCHEMA_VERSION = 1;
    const QUICK_FILTER_KEY = 'bsv_quick_filter';
    const GUEST_PROFILE_KEY = 'bsv_guest_profile';

    function safeSessionSet(ss, key, payload) {
        try {
            if (ss && typeof ss.setItem === 'function') {
                ss.setItem(key, JSON.stringify(payload));
                return true;
            }
        } catch (_) {
            // Bỏ qua lỗi Private Mode / chặn storage
        }
        return false;
    }

    function safeLocalGet(ls, key) {
        try {
            if (ls && typeof ls.getItem === 'function') {
                const raw = ls.getItem(key);
                return raw ? JSON.parse(raw) : null;
            }
        } catch (_) {
            return null;
        }
        return null;
    }

    function buildQuickFilterPayload(state) {
        const tags = [];
        if (state.goal === 'high_protein') tags.push('high_protein');
        if (state.goal === 'low_sugar') tags.push('low_sugar');
        if (state.stomach === 'stomach') tags.push('stomach_friendly');
        if (state.stomach === 'light') tags.push('light');

        return {
            schema_version: SCHEMA_VERSION,
            goal: state.goal || 'balanced',
            time: state.time || 'any',
            stomach: state.stomach || 'normal',
            tags: tags,
            max_prep_minutes: state.time === 'fast' ? 10 : null,
            created_at: new Date().toISOString(),
        };
    }

    /**
     * Lọc danh sách món gợi ý tức thì trên Client (dùng ở 1A.4 khi /menus chưa mở).
     */
    function filterDishesLocally(dishes, filterPayload, guestProfile) {
        const list = Array.isArray(dishes) ? dishes : [];
        const userAllergies = (guestProfile && Array.isArray(guestProfile.allergies) ? guestProfile.allergies : [])
            .filter(function (c) { return c !== 'other'; });

        const reqTags = Array.isArray(filterPayload.tags) ? filterPayload.tags : [];
        const maxPrep = filterPayload.max_prep_minutes;

        const safeDishes = list.filter(function (dish) {
            if (!dish || String(dish.status || 'published') !== 'published') return false;
            const dishAllergens = Array.isArray(dish.allergens_json) ? dish.allergens_json : [];
            if (userAllergies.length > 0) {
                const hasConflict = dishAllergens.some(function (a) { return userAllergies.includes(a); });
                if (hasConflict) return false;
            }
            return true;
        });

        const strictMatches = safeDishes.filter(function (dish) {
            if (maxPrep !== null && Number(dish.prep_minutes || 99) > maxPrep) {
                return false;
            }
            const dishTags = Array.isArray(dish.tags_json) ? dish.tags_json : [];
            for (let i = 0; i < reqTags.length; i++) {
                if (!dishTags.includes(reqTags[i])) return false;
            }
            return true;
        });

        if (strictMatches.length > 0) {
            return { exact: true, dishes: strictMatches.slice(0, 4) };
        }

        // Fallback nhẹ: khớp ít nhất 1 tag hoặc tiêu chí thời gian
        const relaxed = safeDishes.filter(function (dish) {
            const dishTags = Array.isArray(dish.tags_json) ? dish.tags_json : [];
            const tagHit = reqTags.length > 0 && reqTags.some(function (t) { return dishTags.includes(t); });
            const timeHit = maxPrep !== null && Number(dish.prep_minutes || 99) <= maxPrep;
            return tagHit || timeHit;
        });

        return { exact: false, dishes: (relaxed.length > 0 ? relaxed : safeDishes).slice(0, 4) };
    }

    function prefersReducedMotion(win) {
        try {
            if (win && typeof win.matchMedia === 'function') {
                return Boolean(win.matchMedia('(prefers-reduced-motion: reduce)').matches);
            }
        } catch (_) {
            return false;
        }
        return false;
    }

    function createHomeQuickFilter(options) {
        const opts = options || {};
        const menusEnabled = Boolean(opts.menusEnabled);
        const menusUrl = opts.menusUrl || '/menus';
        const ss = opts.sessionStorage || null;
        const ls = opts.localStorage || null;
        const getDataset = typeof opts.getDataset === 'function' ? opts.getDataset : function () { return null; };
        const getTray = typeof opts.getTray === 'function' ? opts.getTray : function () { return null; };
        const navigate = typeof opts.navigate === 'function' ? opts.navigate : function () {};
        const win = typeof opts.window !== 'undefined' ? opts.window : (typeof window !== 'undefined' ? window : null);
        const reducedMotion = prefersReducedMotion(win);

        return {
            goal: 'balanced',
            time: 'any',
            stomach: 'normal',
            showPreview: false,
            previewExact: true,
            previewDishes: [],
            addedDishId: null,
            widgetOpen: false,
            videoPaused: reducedMotion,
            videoAvailable: !reducedMotion,

            init() {
                if (reducedMotion && this.$refs && this.$refs.heroVideo) {
                    try {
                        this.$refs.heroVideo.pause();
                    } catch (_) {
                        // Bỏ qua nếu trình duyệt chưa nạp media
                    }
                }
            },

            openWidget() {
                this.widgetOpen = true;
                if (typeof this.$nextTick === 'function') {
                    this.$nextTick(() => {
                        const panel = this.$refs && this.$refs.quickFilterPanel;
                        if (panel && typeof panel.scrollIntoView === 'function' && win && win.innerWidth < 992) {
                            panel.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'nearest' });
                        }
                    });
                }
            },

            closeWidget() {
                this.widgetOpen = false;
            },

            toggleWidget() {
                if (this.widgetOpen) {
                    this.closeWidget();
                } else {
                    this.openWidget();
                }
            },

            toggleHeroVideo() {
                const video = this.$refs && this.$refs.heroVideo;
                if (!video || !this.videoAvailable) return;
                try {
                    if (video.paused) {
                        const p = video.play();
                        if (p && typeof p.catch === 'function') {
                            p.catch(() => {
                                this.videoPaused = true;
                            });
                        }
                        this.videoPaused = false;
                    } else {
                        video.pause();
                        this.videoPaused = true;
                    }
                } catch (_) {
                    this.videoPaused = true;
                }
            },

            onVideoError() {
                this.videoAvailable = false;
                this.videoPaused = true;
            },

            submit() {
                const payload = buildQuickFilterPayload({
                    goal: this.goal,
                    time: this.time,
                    stomach: this.stomach,
                });

                // Lưu bộ lọc vào sessionStorage — TUYỆT ĐỐI KHÔNG gắn tình trạng sức khỏe lên URL query
                safeSessionSet(ss, QUICK_FILTER_KEY, payload);

                if (menusEnabled) {
                    const targetUrl = menusUrl + '#quick-filter';
                    navigate(targetUrl);
                    return { navigated: true, url: targetUrl, payload: payload };
                }

                // Ở Mốc 1A.4 (khi /menus chưa mở): lọc & hiển thị ngay từ $store.dataset.dishes
                const ds = getDataset();
                const allDishes = ds && Array.isArray(ds.dishes) ? ds.dishes : [];
                const profile = safeLocalGet(ls, GUEST_PROFILE_KEY);
                const filtered = filterDishesLocally(allDishes, payload, profile);

                this.previewExact = filtered.exact;
                this.previewDishes = filtered.dishes;
                this.showPreview = true;
                this.addedDishId = null;

                return { navigated: false, url: null, payload: payload, preview: filtered };
            },

            addSuggestedToTray(dishId) {
                const tray = getTray();
                if (!tray) return false;
                const res = tray.addItem(dishId, [], 1);
                if (res && res.ok) {
                    this.addedDishId = dishId;
                    return true;
                }
                return false;
            },
        };
    }

    return {
        SCHEMA_VERSION,
        QUICK_FILTER_KEY,
        buildQuickFilterPayload,
        filterDishesLocally,
        createHomeQuickFilter,
    };
});
