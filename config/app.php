<?php
declare(strict_types=1);

return [
    'name'             => $_ENV['APP_NAME'] ?? 'Bếp Sáng Việt',
    'env'              => $_ENV['APP_ENV'] ?? 'local',
    'debug'            => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'stage'            => $_ENV['APP_STAGE'] ?? '1A', // 1A | 1B | 2 | 3
    'url'              => rtrim((string)($_ENV['APP_URL'] ?? 'http://localhost:8000'), '/'),
    'timezone'         => $_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh',
    'policy_version'   => '1.0',
    'rules_version'    => '1.0',
    'report_error_url' => $_ENV['REPORT_ERROR_URL'] ?? '',

    // 11 mã Dị ứng & Không dung nạp cố định (PROJECT_SPEC §2 #7 — không gồm yếu tố cay)
    'allergens' => [
        'fish'                 => 'Cá & nước mắm / mắm cá',
        'crustacean_shellfish' => 'Giáp xác (tôm, cua, ghẹ)',
        'mollusk'              => 'Nhuyễn thể (nghêu, sò, ốc, mực, bạch tuộc)',
        'peanut'               => 'Đậu phộng (lạc)',
        'tree_nut'             => 'Hạt cây (hạt điều, hạnh nhân, óc chó...)',
        'egg'                  => 'Trứng',
        'dairy_lactose'        => 'Sữa / không dung nạp lactose (sữa đặc, bơ, phô mai)',
        'gluten'               => 'Lúa mì / Gluten (bánh mì, mì sợi)',
        'soy'                  => 'Đậu nành (nước tương, đậu hũ)',
        'sesame'               => 'Mè (vừng)',
        'other'                => 'Chất cần tránh khác ngoài danh sách',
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
