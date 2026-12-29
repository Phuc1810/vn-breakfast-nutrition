<?php
declare(strict_types=1);

return [
    'name'                     => $_ENV['APP_NAME'] ?? 'Bếp Sáng Việt',
    'env'                      => $_ENV['APP_ENV'] ?? 'local',
    'debug'                    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'stage'                    => $_ENV['APP_STAGE'] ?? '1A', // 1A | 1B | 2 | 3
    'url'                      => rtrim((string)($_ENV['APP_URL'] ?? 'http://localhost:8000'), '/'),
    'timezone'                 => $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
    'policy_version'           => '1.0',
    'rules_version'            => '1.0',
    'report_error_url'         => $_ENV['REPORT_ERROR_URL'] ?? ($_ENV['REPORT_ERROR_FORM_URL'] ?? ''),
    'default_meta_description' => 'Trợ lý dinh dưỡng & kiểm soát bữa sáng Việt: tra cứu 6 chỉ số dinh dưỡng, tùy biến khẩu vị thực tế và tối ưu bữa sáng an toàn.',

    // Feature flag theo từng trang đã có route thật (tránh link chết 404 trong lúc phát triển tuần tự)
    // Task 1A.1: home, about, privacy | 1A.4: +calculator | 1A.5: +menus | 1A.6: +analysis
    'enabled_pages' => [
        'home',
        'calculator',
        'menus',
        'analysis',
        'about',
        'privacy',
    ],

    // 11 mã Dị ứng & Không dung nạp cố định (PROJECT_SPEC §2 #7 — không gồm yếu tố cay)
    // Phân loại kind: 'allergy' | 'intolerance' | 'other' để hiển thị mô tả trung tính trên UI
    'allergens' => [
        'fish' => [
            'label' => 'Cá & nước mắm / mắm cá',
            'kind'  => 'allergy',
            'note'  => 'Phổ biến trong hầu hết nước dùng và nước chấm Việt',
        ],
        'crustacean_shellfish' => [
            'label' => 'Giáp xác (tôm, cua, ghẹ)',
            'kind'  => 'allergy',
            'note'  => 'Thường có trong bún riêu, mì Quảng, chả tôm, mắm ruốc',
        ],
        'mollusk' => [
            'label' => 'Nhuyễn thể (nghêu, sò, ốc, mực, bạch tuộc)',
            'kind'  => 'allergy',
            'note'  => 'Thường có trong bún ốc, hủ tiếu hải sản, dầu hào',
        ],
        'peanut' => [
            'label' => 'Đậu phộng (lạc)',
            'kind'  => 'allergy',
            'note'  => 'Thường có trong mì Quảng, xôi, nước chấm tương đậu phộng',
        ],
        'tree_nut' => [
            'label' => 'Hạt cây (hạt điều, hạnh nhân, óc chó...)',
            'kind'  => 'allergy',
            'note'  => 'Có trong một số loại ngũ cốc, sữa hạt, bánh ngọt',
        ],
        'egg' => [
            'label' => 'Trứng',
            'kind'  => 'allergy',
            'note'  => 'Có trong bánh mì ốp la, sốt mayonnaise, chả trứng, mì trứng',
        ],
        'dairy_lactose' => [
            'label' => 'Sữa / không dung nạp lactose (sữa đặc, bơ, phô mai)',
            'kind'  => 'intolerance',
            'note'  => 'Gồm dị ứng đạm sữa và không dung nạp lactose; phổ biến trong cà phê sữa, bạc xỉu',
        ],
        'gluten' => [
            'label' => 'Lúa mì / Gluten (bánh mì, mì sợi)',
            'kind'  => 'intolerance',
            'note'  => 'Có trong bánh mì, mì trứng, quẩy, một số loại nước tương',
        ],
        'soy' => [
            'label' => 'Đậu nành (nước tương, đậu hũ)',
            'kind'  => 'allergy',
            'note'  => 'Có trong sữa đậu nành, nước tương, đậu hũ, tương đen',
        ],
        'sesame' => [
            'label' => 'Mè (vừng)',
            'kind'  => 'allergy',
            'note'  => 'Có trong xôi muối vừng, vỏ bánh mì, dầu mè',
        ],
        'other' => [
            'label' => 'Chất cần tránh khác ngoài danh sách',
            'kind'  => 'other',
            'note'  => 'Hệ thống chưa tự nhận diện — không hiển thị huy hiệu Xanh và luôn nhắc hỏi trực tiếp người bán',
        ],
    ],

    // 3 nhóm bệnh nền nhẹ hỗ trợ (mỡ máu & gout hiện chưa hỗ trợ)
    'conditions' => [
        'stomach'      => 'Đau dạ dày / trào ngược',
        'prediabetes'  => 'Tiền tiểu đường / cần kiểm soát đường',
        'hypertension' => 'Cao huyết áp / cần giảm muối',
    ],

    // 4 mã nguyên nhân rủi ro định tính lưu trong dishes.caution_conditions_json
    // (Riêng prediabetes GI cao suy trực tiếp từ dishes.gi_level = 'high'; caffeine kiểm ở cấp Khay)
    'qualitative_risks' => [
        'stomach_spicy'          => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Cay / sa tế kích ứng dạ dày'],
        'stomach_acidic'         => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Chua kích ứng dạ dày'],
        'stomach_fried_fat'      => ['condition' => 'stomach',      'severity' => 'red',    'label' => 'Chiên ngập dầu khó tiêu'],
        'hypertension_fermented' => ['condition' => 'hypertension', 'severity' => 'yellow', 'label' => 'Chứa mắm đậm / dưa muối'],
    ],

    // Giới hạn upload ảnh (PROJECT_SPEC §9.1)
    'upload' => [
        'dir'           => dirname(__DIR__) . '/public/uploads',
        'max_bytes'     => 2 * 1024 * 1024, // 2 MB
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'placeholder'   => 'assets/img/dish-placeholder.png',
    ],
];
