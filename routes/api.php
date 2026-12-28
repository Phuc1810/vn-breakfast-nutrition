<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\Api\HealthApiController;

/** @var Router $router */

// Kiểm tra kết nối PHP 8.4 + MySQL + dataset_version + rules_version
$router->get('/api/health', [HealthApiController::class, 'check']);
