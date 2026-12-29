<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\CalculatorController;
use App\Controllers\HomeController;
use App\Controllers\MenuController;

/** @var Router $router */

// Mốc 1A — Các route Public
$router->get('/', [HomeController::class, 'index']);
$router->get('/calculator', [CalculatorController::class, 'index']);
$router->get('/menus', [MenuController::class, 'index']);
$router->get('/menus/{slug}', [MenuController::class, 'show']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/privacy', [HomeController::class, 'privacy']);
