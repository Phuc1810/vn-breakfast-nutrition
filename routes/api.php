<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\Api\AnalysisApiController;
use App\Controllers\Api\DishApiController;
use App\Controllers\Api\HealthApiController;

/** @var Router $router */

// Kiểm tra kết nối PHP 8.4 + MySQL + dataset_version + rules_version
$router->get('/api/health', [HealthApiController::class, 'check']);

// Task 1A.3: Danh mục món sáng công khai (ETag / 304) & Phân tích Khay phía Server
$router->get('/api/dishes', [DishApiController::class, 'index']);
$router->post('/api/analyze', [AnalysisApiController::class, 'analyze']);
