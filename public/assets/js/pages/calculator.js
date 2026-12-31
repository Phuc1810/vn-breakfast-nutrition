/**
 * Trang Tính ngưỡng bữa sáng (G1 — /calculator)
 * Chạy 100% cục bộ trên trình duyệt qua NutritionEngine & BsvTrayCore.createSafeStorage.
 * Tuyệt đối không gửi dữ liệu sức khỏe/dị ứng của Guest lên Server và không lưu cờ sàng lọc y tế.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.BsvCalculatorCore = api;
        root.calculatorPage = function (rulesConfig) {
            return api.createCalculatorController({
                rulesConfig: rulesConfig || null,
                nutritionEngine: root.NutritionEngine || null,
                storage: root.BsvTrayCore
                    ? root.BsvTrayCore.createSafeStorage(root.localStorage)
                    : null,
            });
        };
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const SCHEMA_VERSION = 1;
    const GUEST_PROFILE_KEY = 'bsv_guest_profile';

    const DEFAULT_SAMPLE_INPUT = Object.freeze({
        gender: 'male',
        birth_date: '1997-06-01',
        height_cm: 170,
        weight_kg: 62,
        activity_level: 'sedentary',
        goal: 'maintain',
        conditions: [],
        allergies: [],
    });

    const REJECT_MESSAGES = Object.freeze({
        UNDER_18: 'Hệ thống chỉ hỗ trợ người trưởng thành từ 18 tuổi trở lên. Với đối tượng dưới 18 tuổi, hãy tham khảo hướng dẫn của bác sĩ nhi khoa hoặc chuyên gia dinh dưỡng.',
        AGE_OUT_OF_RANGE: 'Tuổi cần nằm trong khoảng hợp lệ từ 18 đến 100 tuổi.',
        INVALID_BIRTH_DATE: 'Ngày sinh không hợp lệ. Vui lòng chọn đúng ngày/tháng/năm.',
        MISSING_AGE: 'Vui lòng nhập ngày sinh để hệ thống xác nhận độ tuổi ≥ 18.',
        PREGNANT_OR_LACTATING: 'Hệ thống không phục vụ phụ nữ đang mang thai hoặc cho con bú vì nhu cầu dinh dưỡng cần được bác sĩ sản khoa/dinh dưỡng theo dõi riêng.',
        EXCLUDED_MEDICAL_CONDITION: 'Hệ thống không phục vụ người có bệnh thận, bệnh lý nặng cần phác đồ lâm sàng hoặc rối loạn ăn uống. Vui lòng tuân theo chỉ định của bác sĩ điều trị.',
        HEIGHT_OUT_OF_RANGE: 'Chiều cao hợp lệ nằm trong khoảng 100 – 230 cm.',
        WEIGHT_OUT_OF_RANGE: 'Cân nặng hợp lệ nằm trong khoảng 30 – 200 kg.',
        INVALID_GENDER: 'Vui lòng chọn giới tính.',
        INVALID_ACTIVITY_LEVEL: 'Mức vận động không hợp lệ.',
        INVALID_GOAL: 'Mục tiêu bữa sáng không hợp lệ.',
    });

    function createFallbackStorage() {
        const mem = new Map();
        return {
            getJson(key, fallback) {
                if (!mem.has(key)) return fallback;
                try { return JSON.parse(mem.get(key)); } catch (_) { return fallback; }
            },
            setJson(key, val) {
                mem.set(key, JSON.stringify(val));
            },
            removeItem(key) {
                mem.delete(key);
            },
        };
    }

    function createCalculatorController(options) {
        const opts = options || {};
        const nutritionEngine = opts.nutritionEngine || null;
        const engine = nutritionEngine
            ? (opts.rulesConfig ? nutritionEngine.createEngine(opts.rulesConfig) : nutritionEngine.createEngine())
            : null;
        const storage = opts.storage || createFallbackStorage();
        const referenceDate = opts.referenceDate || null;

        const ctrl = {
            gender: DEFAULT_SAMPLE_INPUT.gender,
            birth_date: DEFAULT_SAMPLE_INPUT.birth_date,
            height_cm: DEFAULT_SAMPLE_INPUT.height_cm,
            weight_kg: DEFAULT_SAMPLE_INPUT.weight_kg,
            activity_level: DEFAULT_SAMPLE_INPUT.activity_level,
            goal: DEFAULT_SAMPLE_INPUT.goal,
            conditions: [],
            allergies: [],
            noAllergyChecked: false,
            allergenDeclared: false,

            // Cờ sàng lọc y tế & xác nhận phạm vi (CHỈ giữ trên RAM phiên hiện tại, TUYỆT ĐỐI không lưu localStorage/DB)
            is_pregnant_or_lactating: false,
            has_excluded_medical_condition: false,
            eligibilityConfirmed: false,
            showExcludedOptions: false,
            confirmError: '',
            allergenError: '',

            // Trạng thái UI
            isSampleProfile: true,
            hasSavedProfile: false,
            savedBanner: '',
            savedReminder: '',
            clearedBanner: '',

            init() {
                this.loadSavedProfile();
            },

            loadSavedProfile() {
                const saved = storage.getJson(GUEST_PROFILE_KEY, null);
                if (!saved || typeof saved !== 'object' || saved.schema_version !== SCHEMA_VERSION) {
                    this.isSampleProfile = true;
                    this.hasSavedProfile = false;
                    this.eligibilityConfirmed = false;
                    return false;
                }

                this.gender = saved.gender === 'female' ? 'female' : 'male';
                this.birth_date = typeof saved.birth_date === 'string' && saved.birth_date !== ''
                    ? saved.birth_date
                    : DEFAULT_SAMPLE_INPUT.birth_date;
                this.height_cm = Number(saved.height_cm) || DEFAULT_SAMPLE_INPUT.height_cm;
                this.weight_kg = Number(saved.weight_kg) || DEFAULT_SAMPLE_INPUT.weight_kg;
                this.activity_level = typeof saved.activity_level === 'string' ? saved.activity_level : 'light';
                this.goal = typeof saved.goal === 'string' ? saved.goal : 'maintain';
                this.conditions = Array.isArray(saved.conditions) ? saved.conditions.slice() : [];
                this.allergies = Array.isArray(saved.allergies) ? saved.allergies.slice() : [];
                this.allergenDeclared = Boolean(saved.allergen_declared);
                this.noAllergyChecked = this.allergenDeclared && this.allergies.length === 0;
                this.isSampleProfile = false;
                this.hasSavedProfile = true;
                this.eligibilityConfirmed = true;
                return true;
            },

            markEdited() {
                this.savedBanner = '';
                this.savedReminder = '';
                this.clearedBanner = '';
                this.confirmError = '';
                this.allergenError = '';
            },

            toggleExcludedOptions() {
                this.showExcludedOptions = !this.showExcludedOptions;
            },

            onExclusionFlagChanged() {
                this.markEdited();
                if (this.is_pregnant_or_lactating || this.has_excluded_medical_condition) {
                    this.eligibilityConfirmed = false;
                }
            },

            onEligibilityConfirmChanged() {
                this.confirmError = '';
                if (this.eligibilityConfirmed) {
                    this.is_pregnant_or_lactating = false;
                    this.has_excluded_medical_condition = false;
                    this.showExcludedOptions = false;
                }
            },

            toggleCondition(code) {
                this.markEdited();
                const idx = this.conditions.indexOf(code);
                if (idx === -1) this.conditions.push(code);
                else this.conditions.splice(idx, 1);
            },

            toggleNoAllergy() {
                this.markEdited();
                this.noAllergyChecked = !this.noAllergyChecked;
                if (this.noAllergyChecked) {
                    this.allergies = [];
                    this.allergenDeclared = true;
                } else {
                    this.allergenDeclared = this.allergies.length > 0;
                }
            },

            toggleAllergen(code) {
                this.markEdited();
                const idx = this.allergies.indexOf(code);
                if (idx === -1) {
                    this.allergies.push(code);
                } else {
                    this.allergies.splice(idx, 1);
                }

                if (this.allergies.length > 0) {
                    this.noAllergyChecked = false;
                    this.allergenDeclared = true;
                } else {
                    this.allergenDeclared = this.noAllergyChecked;
                }
            },

            get hasOtherAllergen() {
                return this.allergies.includes('other');
            },

            get result() {
                if (!engine) {
                    return { eligible: false, reject_reasons: ['ENGINE_UNAVAILABLE'] };
                }

                const payload = {
                    gender: this.gender,
                    birth_date: this.birth_date,
                    height_cm: this.height_cm,
                    weight_kg: this.weight_kg,
                    activity_level: this.activity_level,
                    goal: this.goal,
                    conditions: this.conditions.slice(),
                    is_pregnant_or_lactating: Boolean(this.is_pregnant_or_lactating),
                    has_excluded_medical_condition: Boolean(this.has_excluded_medical_condition),
                };
                if (referenceDate) {
                    payload.reference_date = referenceDate;
                }
                return engine.calculateTargets(payload);
            },

            get isUnderweight() {
                const res = this.result;
                return Boolean(res && res.eligible && typeof res.bmi === 'number' && res.bmi < 18.5);
            },

            get bmiCategory() {
                const res = this.result;
                if (!res || !res.eligible) return '';
                if (res.bmi < 18.5) return 'Thiếu cân (< 18.5)';
                if (res.bmi < 23.0) return 'Bình thường (chuẩn châu Á)';
                if (res.bmi < 25.0) return 'Thừa cân nhẹ (23 – 24.9)';
                return 'Thừa cân / Béo phì (≥ 25)';
            },

            get rejectMessages() {
                const res = this.result;
                if (!res || res.eligible) return [];
                return (res.reject_reasons || []).map(function (code) {
                    return REJECT_MESSAGES[code] || ('Thông tin chưa hợp lệ: ' + code);
                });
            },

            get isHardExcluded() {
                const res = this.result;
                if (!res || res.eligible) return false;
                const reasons = res.reject_reasons || [];
                return reasons.includes('UNDER_18')
                    || reasons.includes('PREGNANT_OR_LACTATING')
                    || reasons.includes('EXCLUDED_MEDICAL_CONDITION');
            },

            get canSave() {
                return Boolean(
                    this.result
                    && this.result.eligible
                    && this.allergenDeclared
                    && this.eligibilityConfirmed
                );
            },

            scrollToAllergenSection() {
                if (typeof document === 'undefined' || !document.getElementById) return;
                const el = document.getElementById('allergenSection');
                if (el && typeof el.scrollIntoView === 'function') {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            },

            submitProfile() {
                const res = this.result;
                if (!res || !res.eligible) {
                    this.savedBanner = '';
                    return { ok: false, reasons: (res && res.reject_reasons) || ['INELIGIBLE'] };
                }

                if (!this.allergenDeclared) {
                    this.savedBanner = '';
                    this.allergenError = 'Vui lòng chọn ít nhất 1 nhóm thực phẩm cần tránh hoặc tick "Tôi không có dị ứng" ở Mục 3 trước khi áp dụng.';
                    this.scrollToAllergenSection();
                    return { ok: false, reasons: ['ALLERGEN_DECLARATION_REQUIRED'] };
                }

                this.allergenError = '';

                if (!this.eligibilityConfirmed) {
                    this.savedBanner = '';
                    this.confirmError = 'Vui lòng tick ô xác nhận phạm vi áp dụng ở trên trước khi lưu. Nếu bạn thuộc nhóm loại trừ, hãy tham khảo trực tiếp bác sĩ thay vì dùng công cụ này.';
                    return { ok: false, reasons: ['CONFIRMATION_REQUIRED'] };
                }

                this.confirmError = '';
                return this.saveProfile();
            },

            saveProfile() {
                const res = this.result;
                if (!res || !res.eligible) {
                    this.savedBanner = '';
                    return { ok: false, reasons: (res && res.reject_reasons) || ['INELIGIBLE'] };
                }

                // Đồng bộ mục tiêu hiệu lực nếu BMI < 18.5 đã khóa Giảm cân
                if (res.goal_adjusted_for_low_bmi && this.goal === 'lose_weight') {
                    this.goal = res.effective_goal;
                }

                // Tuyệt đối KHÔNG lưu cờ sàng lọc y tế ngoài phạm vi (is_pregnant_or_lactating, has_excluded_medical_condition)
                const profileToSave = {
                    schema_version: SCHEMA_VERSION,
                    rules_version: res.rules_version || '1.0',
                    gender: this.gender,
                    birth_date: this.birth_date,
                    height_cm: Number(this.height_cm),
                    weight_kg: Number(this.weight_kg),
                    activity_level: this.activity_level,
                    goal: res.effective_goal,
                    conditions: this.conditions.slice().sort(),
                    allergies: this.allergies.slice().sort(),
                    allergen_declared: Boolean(this.allergenDeclared),
                    targets: res.targets,
                    updated_at: new Date().toISOString(),
                };

                storage.setJson(GUEST_PROFILE_KEY, profileToSave);
                this.isSampleProfile = false;
                this.hasSavedProfile = true;
                this.clearedBanner = '';
                this.savedBanner = 'Đã áp dụng ngưỡng bữa sáng của bạn (' + res.targets.target_kcal + ' kcal) cục bộ trên trình duyệt này.';
                this.savedReminder = '';

                return { ok: true, profile: profileToSave };
            },

            clearLocalProfile() {
                storage.removeItem(GUEST_PROFILE_KEY);
                this.gender = DEFAULT_SAMPLE_INPUT.gender;
                this.birth_date = DEFAULT_SAMPLE_INPUT.birth_date;
                this.height_cm = DEFAULT_SAMPLE_INPUT.height_cm;
                this.weight_kg = DEFAULT_SAMPLE_INPUT.weight_kg;
                this.activity_level = DEFAULT_SAMPLE_INPUT.activity_level;
                this.goal = DEFAULT_SAMPLE_INPUT.goal;
                this.conditions = [];
                this.allergies = [];
                this.noAllergyChecked = false;
                this.allergenDeclared = false;
                this.is_pregnant_or_lactating = false;
                this.has_excluded_medical_condition = false;
                this.eligibilityConfirmed = false;
                this.showExcludedOptions = false;
                this.confirmError = '';
                this.allergenError = '';
                this.isSampleProfile = true;
                this.hasSavedProfile = false;
                this.savedBanner = '';
                this.savedReminder = '';
                this.clearedBanner = 'Đã xóa toàn bộ hồ sơ sức khỏe tạm khỏi trình duyệt này.';
                return { ok: true };
            },
        };

        return ctrl;
    }

    return {
        SCHEMA_VERSION,
        GUEST_PROFILE_KEY,
        DEFAULT_SAMPLE_INPUT,
        REJECT_MESSAGES,
        createCalculatorController,
    };
});
