/**
 * Trang Giới thiệu & Cẩm nang bữa sáng Việt (/about) — Gói A Hoàn Chỉnh.
 * Quản lý Thanh tiến độ đọc 2px, Video Masthead (tạm dừng & prefers-reduced-motion),
 * Trạm khám phá 6 dưỡng chất (kim cân bằng), Đồ thị đường huyết GI SVG tự vẽ nét,
 * Bản đồ 11 chip dị ứng và 2 Accordion công thức minh bạch.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvAboutPage = api;
        root.aboutPage = api.createAboutController;
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const SHORT_ALLERGEN_LABELS = Object.freeze({
        fish: 'Cá & nước mắm',
        crustacean_shellfish: 'Tôm / cua / ghẹ',
        mollusk: 'Nghêu / sò / ốc / mực',
        peanut: 'Đậu phộng (lạc)',
        tree_nut: 'Hạt cây',
        egg: 'Trứng',
        dairy_lactose: 'Sữa / Lactose',
        gluten: 'Lúa mì / Gluten',
        soy: 'Đậu nành',
        sesame: 'Mè (vừng)',
        other: 'Chất khác',
    });

    const ALLERGEN_ASK_TIPS = Object.freeze({
        fish: 'Hỏi người bán nước dùng có nêm nước mắm hoặc mắm ruốc không.',
        crustacean_shellfish: 'Hỏi kỹ nước lèo có ninh vỏ tôm, gạch cua hay mắm tôm không.',
        mollusk: 'Lưu ý quán bún, hủ tiếu thường trụng chung vợt hải sản.',
        peanut: 'Dặn không rắc đậu phộng và hỏi xem tương chấm có xay lạc không.',
        tree_nut: 'Đọc kỹ nhãn sữa hạt đóng hộp hoặc bánh nướng có hạt trước khi dùng.',
        egg: 'Dặn rõ không bơ sốt mayonnaise trứng khi mua bánh mì thịt nguội.',
        dairy_lactose: 'Chọn cà phê đen, sữa đậu nành nguyên chất hoặc dặn không bơ sữa.',
        gluten: 'Tránh bánh mì, mì sợi, quẩy; lưu ý nước tương thường có thành phần lúa mì.',
        soy: 'Hỏi kỹ gia vị ướp thịt hoặc nước chấm có dùng nước tương (xì dầu) không.',
        sesame: 'Dặn không rắc muối mè và hỏi xem món có rưới dầu mè thơm không.',
        other: 'Luôn thông báo trực tiếp thành phần cần tránh với người bán trước khi làm món.',
    });

    function fmtNum(val) {
        const n = Math.round(Number(val || 0) * 10) / 10;
        return Number.isInteger(n) ? String(n) : n.toFixed(1).replace('.', ',');
    }

    function buildNutrients(defaults) {
        const d = defaults || {};
        const kcal = Math.round(Number(d.target_kcal || 500));
        const pro = Math.round(Number(d.target_protein_g || 25));
        const carb = Math.round(Number(d.target_carb_g || 69));
        const fat = Math.round(Number(d.target_fat_g || 14));
        const sugar = fmtNum(d.max_free_sugar_g !== undefined ? d.max_free_sugar_g : 10);
        const sodium = Math.round(Number(d.max_sodium_mg || 600));

        return [
            {
                id: 'kcal',
                group: 'balance',
                name: 'Năng lượng',
                short: kcal + ' kcal',
                dotClass: 'is-kcal',
                valClass: 'bsv-gi-text-low',
                sub: 'Khoảng 25%–30% nhu cầu cả ngày',
                states: {
                    low: {
                        title: 'Khi ăn quá ít năng lượng (dưới 350 kcal)',
                        body: 'Cơ thể thiếu nhiên liệu đầu ngày, dễ uể oải, tụt tập trung lúc 10 giờ sáng và có xu hướng ăn bù quá tay vào bữa trưa.',
                        example: 'Ví dụ: Sáng chỉ uống một ly cà phê đen không đường (12 kcal).',
                    },
                    good: {
                        title: 'Khi vừa đủ năng lượng (khoảng ' + kcal + ' kcal)',
                        body: 'Khởi động trao đổi chất êm ái sau giấc ngủ, giúp đầu óc tỉnh táo và giữ nhịp làm việc đều đặn suốt buổi sáng.',
                        example: 'Ví dụ: Một tô Phở bò tái chín (455 kcal) hoặc một ổ Bánh mì thịt nguội (440 kcal).',
                    },
                    high: {
                        title: 'Khi quá nặng năng lượng (trên 750 kcal)',
                        body: 'Dễ gây nặng bụng, buồn ngủ sau ăn vì cơ thể phải tiêu hóa quá nhiều và tích tụ năng lượng dư thừa về lâu dài.',
                        example: 'Ví dụ: Một tô bún đặc biệt lớn kèm thêm một ly bạc xỉu nhiều sữa đặc.',
                    },
                },
            },
            {
                id: 'protein',
                group: 'balance',
                name: 'Chất đạm',
                short: pro + ' g',
                dotClass: 'is-protein',
                valClass: 'nutri-text-protein',
                sub: 'Chiếm 20% năng lượng bữa sáng',
                states: {
                    low: {
                        title: 'Khi thiếu chất đạm (dưới 18 g)',
                        body: 'Bữa sáng tiêu hóa quá nhanh, chỉ sau 1–2 tiếng đã đói cồn cào, dễ thèm đồ ngọt vặt và giảm sức bền cơ bắp.',
                        example: 'Ví dụ: Sáng chỉ ăn xôi trắng hoặc bánh mì chấm sữa đặc ít thịt trứng.',
                    },
                    good: {
                        title: 'Khi đủ chất đạm (khoảng 20–30 g)',
                        body: 'Tạo cảm giác no bền tới trưa, giúp đường huyết sau ăn ổn định hơn và duy trì khối cơ hiệu quả.',
                        example: 'Ví dụ: Một tô Phở bò (28,5 g đạm) hoặc Bánh mì thêm một quả trứng ốp la (26,5 g đạm).',
                    },
                    high: {
                        title: 'Khi ăn quá nhiều thịt mỡ cùng lúc',
                        body: 'Nạp quá nhiều thịt béo, nội tạng trong một bữa sáng dễ gây đầy bụng, nặng nề và chậm tiêu.',
                        example: 'Ví dụ: Bữa sáng gồm nhiều thịt quay mỡ kèm trứng và chả cùng lúc.',
                    },
                },
            },
            {
                id: 'carb',
                group: 'balance',
                name: 'Tinh bột',
                short: carb + ' g',
                dotClass: 'is-carb',
                valClass: 'nutri-text-carb',
                sub: 'Chiếm 55% năng lượng bữa sáng',
                states: {
                    low: {
                        title: 'Khi thiếu tinh bột',
                        body: 'Não bộ thiếu nguồn năng lượng trực tiếp, dễ choáng nhẹ, khó tập trung hoặc nhanh đuối khi vận động.',
                        example: 'Ví dụ: Sáng chỉ ăn một quả trứng luộc mà không kèm cơm, phở hay khoai.',
                    },
                    good: {
                        title: 'Khi cân đối tinh bột (khoảng 50–70 g)',
                        body: 'Cung cấp nguồn năng lượng sạch, đều đặn cho hoạt động trí óc và thể chất suốt buổi sáng.',
                        example: 'Ví dụ: Một tô phở hoặc bún lượng bánh vừa phải, hay một phần yến mạch.',
                    },
                    high: {
                        title: 'Khi ăn quá nhiều tinh bột trắng',
                        body: 'Đường huyết tăng vọt rồi tụt sớm, dễ gây buồn ngủ sau ăn và tăng tích mỡ nếu lặp lại mỗi ngày.',
                        example: 'Ví dụ: Một đĩa xôi lớn nhiều nếp kèm thêm bánh ngọt.',
                    },
                },
            },
            {
                id: 'fat',
                group: 'balance',
                name: 'Chất béo',
                short: fat + ' g',
                dotClass: 'is-fat',
                valClass: 'nutri-text-fat',
                sub: 'Chiếm 25% năng lượng bữa sáng',
                states: {
                    low: {
                        title: 'Khi quá ít chất béo',
                        body: 'Bữa ăn nhanh tiêu, dễ đói sớm và cơ thể hấp thu kém các vitamin tan trong dầu (A, D, E, K).',
                        example: 'Ví dụ: Chỉ ăn cháo trắng hoặc đồ uống hoàn toàn không có chất béo.',
                    },
                    good: {
                        title: 'Khi vừa đủ chất béo (khoảng 10–16 g)',
                        body: 'Hỗ trợ hấp thu vitamin, kéo dài cảm giác no và giúp món sáng thơm ngon, hài hòa hơn.',
                        example: 'Ví dụ: Bánh mì ít bơ sốt hoặc yến mạch kết hợp hạt dinh dưỡng.',
                    },
                    high: {
                        title: 'Khi dư dầu mỡ chiên rán',
                        body: 'Dễ gây nặng bụng, khó tiêu (nhất là với người đau dạ dày) và đẩy tổng năng lượng lên rất nhanh.',
                        example: 'Ví dụ: Món chiên ngập dầu kèm nhiều sốt béo hoặc mỡ hành.',
                    },
                },
            },
            {
                id: 'sugar',
                group: 'limit',
                name: 'Đường tự do',
                short: 'Tối đa ' + sugar + ' g',
                dotClass: 'is-sugar',
                valClass: 'nutri-text-sugar',
                sub: 'Tối đa 6 g nếu có Tiền tiểu đường',
                states: {
                    good: {
                        title: 'Giữ trong mức gợi ý (kể cả 0 g vẫn hoàn toàn tốt)',
                        body: 'Cơ thể không cần đường tự do pha thêm — giữ ở mức từ 0 đến ' + sugar + ' g giúp đường huyết êm, tỉnh táo bền lâu và hạn chế thèm ngọt.',
                        example: 'Ví dụ: Trà đá không đường (0 g) hoặc Sữa đậu nành ít đường (5 g).',
                    },
                    high: {
                        title: 'Khi thường xuyên dùng quá nhiều đường',
                        body: 'Dễ làm đường huyết tăng đột ngột, mau đói trở lại và về lâu dài tăng nguy cơ thừa cân, rối loạn chuyển hóa.',
                        example: 'Ví dụ: Một ly cà phê sữa đá phin có tới 21,5 g đường — vượt hơn gấp đôi mức gợi ý.',
                    },
                },
            },
            {
                id: 'sodium',
                group: 'limit',
                name: 'Natri (Muối)',
                short: 'Tối đa ' + sodium + ' mg',
                dotClass: 'is-sodium',
                valClass: 'nutri-text-sodium',
                sub: 'Tối đa 500 mg nếu Tăng huyết áp',
                states: {
                    good: {
                        title: 'Giữ trong mức gợi ý (tối đa ' + sodium + ' mg)',
                        body: 'Giữ cân bằng nước trong cơ thể nhẹ nhàng, không gây khát cổ buổi sáng và giảm áp lực lên mạch máu, thận.',
                        example: 'Ví dụ: Xôi xéo gà xé (520 mg) hoặc Cháo thịt bằm (540 mg).',
                    },
                    high: {
                        title: 'Khi thường xuyên ăn quá mặn',
                        body: 'Nước dùng đậm, nước mắm và thịt nguội dễ đẩy lượng muối lên trên 1.000 mg mỗi tô — về lâu dài tăng nguy cơ giữ nước và tăng huyết áp.',
                        example: 'Mẹo nhỏ: Để lại nửa bát nước dùng phở hoặc bún giúp giảm ngay gần 40% lượng muối.',
                    },
                },
            },
        ];
    }

    function buildGiCurves(dishImages) {
        const imgs = dishImages || {};
        return {
            low: {
                key: 'low',
                badge: 'GI Thấp · từ 55 trở xuống',
                badgeClass: 'badge-nutri-safe',
                color: '#15803d',
                fill: 'rgba(21, 128, 61, 0.12)',
                path: 'M 36 140 C 85 134, 130 105, 190 102 C 255 99, 320 112, 396 124',
                area: 'M 36 140 C 85 134, 130 105, 190 102 C 255 99, 320 112, 396 124 L 396 168 L 36 168 Z',
                peakX: 190,
                peakY: 102,
                labelX: 145,
                labelY: 90,
                peakLabel: 'Đỉnh êm · No bền 3 giờ',
                caption: 'Đường huyết tăng chậm và giữ ổn định suốt buổi sáng — rất phù hợp khi cần tập trung làm việc dài giờ hoặc kiểm soát cân nặng.',
                dishImg: imgs.low || '/assets/img/sua_dau.png',
                dishName: 'Sữa đậu nành ít đường',
                examples: ['Yến mạch sữa hạt & trứng', 'Sữa đậu nành ít đường', 'Trà đá / Cà phê đen không đường'],
            },
            medium: {
                key: 'medium',
                badge: 'GI Trung bình · từ 56 đến 69',
                badgeClass: 'badge-nutri-warn',
                color: '#b45309',
                fill: 'rgba(180, 83, 9, 0.12)',
                path: 'M 36 140 C 78 122, 118 68, 168 68 C 228 68, 290 108, 396 134',
                area: 'M 36 140 C 78 122, 118 68, 168 68 C 228 68, 290 108, 396 134 L 396 168 L 36 168 Z',
                peakX: 168,
                peakY: 68,
                labelX: 125,
                labelY: 56,
                peakLabel: 'Lên đều · Cân bằng',
                caption: 'Nhóm phổ biến nhất của phở, bún, hủ tiếu có nước dùng và thịt trứng đi kèm — đủ năng lượng buổi sáng mà không làm đường huyết tăng quá gắt.',
                dishImg: imgs.medium || '/assets/img/pho_bo.png',
                dishName: 'Phở bò tái chín',
                examples: ['Phở bò tái chín', 'Bún bò Huế', 'Hủ tiếu Nam Vang', 'Bún riêu cua'],
            },
            high: {
                key: 'high',
                badge: 'GI Cao · từ 70 trở lên',
                badgeClass: 'badge-nutri-danger',
                color: '#dc2626',
                fill: 'rgba(220, 38, 38, 0.12)',
                path: 'M 36 140 C 66 105, 92 26, 128 28 C 175 30, 215 148, 295 152 C 340 154, 370 146, 396 144',
                area: 'M 36 140 C 66 105, 92 26, 128 28 C 175 30, 215 148, 295 152 C 340 154, 370 146, 396 144 L 396 168 L 36 168 Z',
                peakX: 128,
                peakY: 28,
                labelX: 78,
                labelY: 16,
                peakLabel: 'Vọt nhanh 40 phút → Tụt sớm',
                caption: 'Món từ gạo nếp, bánh mì trắng hoặc cháo ninh nhừ làm đường huyết tăng sớm rồi hạ nhanh sau 2 giờ — dễ buồn ngủ và mau đói hơn.',
                dishImg: imgs.high || '/assets/img/banh_mi_thit.png',
                dishName: 'Bánh mì thịt nguội',
                examples: ['Bánh mì thịt nguội', 'Xôi xéo gà xé', 'Cháo sườn', 'Cơm tấm'],
            },
        };
    }

    function buildAllergenItems(allergensDict) {
        const dict = allergensDict && typeof allergensDict === 'object' ? allergensDict : {};
        return Object.keys(dict).map(function (code) {
            const meta = dict[code] || {};
            const kind = meta.kind === 'intolerance' ? 'intolerance' : 'allergy';
            return {
                code: code,
                shortLabel: SHORT_ALLERGEN_LABELS[code] || String(meta.label || code),
                fullLabel: String(meta.label || code),
                kind: kind,
                kindLabel: kind === 'intolerance' ? 'Không dung nạp' : 'Dị ứng',
                note: String(meta.note || 'Kiểm tra kỹ thành phần món ăn trước khi dùng.'),
                ask: ALLERGEN_ASK_TIPS[code] || ALLERGEN_ASK_TIPS.other,
            };
        });
    }

    function createAboutController(config) {
        const cfg = config || {};
        const nutrients = buildNutrients(cfg.defaults || {});
        const giCurves = buildGiCurves(cfg.dishImages || {});
        const allergenItems = buildAllergenItems(cfg.allergens || {});
        const firstAllergenCode = allergenItems.length > 0 ? allergenItems[0].code : '';

        return {
            nutrients: nutrients,
            activeNutrientId: 'kcal',
            activeNutrientState: 'good',
            activeGi: 'high',
            giRenderKey: 1,
            allergenItems: allergenItems,
            activeAllergenCode: firstAllergenCode,
            openBmr: false,
            openScore: false,
            readProgressPct: 0,
            videoPaused: false,

            init() {
                const self = this;
                if (typeof window === 'undefined') return;

                const reduced = typeof window.matchMedia === 'function'
                    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduced) {
                    this.videoPaused = true;
                    const vid = this.$refs && this.$refs.aboutHeroVideo;
                    if (vid && typeof vid.pause === 'function') {
                        vid.pause();
                    }
                }

                let ticking = false;
                const updateProgress = function () {
                    ticking = false;
                    const doc = document.documentElement;
                    const max = Math.max(1, (doc ? doc.scrollHeight : 0) - window.innerHeight);
                    const pct = Math.min(100, Math.max(0, ((window.scrollY || 0) / max) * 100));
                    self.readProgressPct = Math.round(pct * 10) / 10;
                };

                window.addEventListener('scroll', function () {
                    if (ticking) return;
                    ticking = true;
                    if (typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(updateProgress);
                    } else {
                        updateProgress();
                    }
                }, { passive: true });
                updateProgress();
            },

            toggleVideo() {
                const vid = this.$refs && this.$refs.aboutHeroVideo;
                if (!vid) {
                    this.videoPaused = !this.videoPaused;
                    return;
                }
                if (this.videoPaused) {
                    this.videoPaused = false;
                    if (typeof vid.play === 'function') {
                        const p = vid.play();
                        if (p && typeof p.catch === 'function') {
                            p.catch(function () {});
                        }
                    }
                } else {
                    this.videoPaused = true;
                    if (typeof vid.pause === 'function') {
                        vid.pause();
                    }
                }
            },

            selectNutrient(id) {
                const found = this.nutrients.find(function (n) { return n.id === id; });
                if (!found) return;
                this.activeNutrientId = id;
                if (found.group === 'limit' && this.activeNutrientState === 'low') {
                    this.activeNutrientState = 'good';
                }
            },

            setNutrientState(state) {
                const cur = this.activeNutrient;
                if (cur && cur.group === 'limit' && state === 'low') {
                    this.activeNutrientState = 'good';
                    return;
                }
                if (state === 'low' || state === 'good' || state === 'high') {
                    this.activeNutrientState = state;
                }
            },

            get activeNutrient() {
                const id = this.activeNutrientId;
                return this.nutrients.find(function (n) { return n.id === id; }) || this.nutrients[0];
            },

            get activeNutrientContent() {
                const nut = this.activeNutrient;
                const st = (nut.group === 'limit' && this.activeNutrientState === 'low')
                    ? 'good'
                    : this.activeNutrientState;
                return nut.states[st] || nut.states.good;
            },

            get gaugeNeedlePct() {
                const nut = this.activeNutrient;
                if (nut.group === 'limit') {
                    return this.activeNutrientState === 'high' ? 76 : 26;
                }
                if (this.activeNutrientState === 'low') return 16;
                if (this.activeNutrientState === 'high') return 84;
                return 50;
            },

            selectGi(tier) {
                if (!giCurves[tier]) return;
                this.activeGi = tier;
                this.giRenderKey += 1;
            },

            get giData() {
                return giCurves[this.activeGi] || giCurves.high;
            },

            selectAllergen(code) {
                const found = this.allergenItems.find(function (a) { return a.code === code; });
                if (found) {
                    this.activeAllergenCode = code;
                }
            },

            get activeAllergen() {
                const code = this.activeAllergenCode;
                return this.allergenItems.find(function (a) { return a.code === code; }) || this.allergenItems[0] || null;
            },
        };
    }

    return {
        buildNutrients: buildNutrients,
        buildGiCurves: buildGiCurves,
        buildAllergenItems: buildAllergenItems,
        createAboutController: createAboutController,
    };
});
