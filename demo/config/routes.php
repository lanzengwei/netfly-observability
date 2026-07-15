<?php

declare(strict_types=1);

use Hyperf\HttpServer\Router\Router;
use Netfly\HyperfObservability\Metrics\MetricsController;

Router::get('/', [App\Controller\IndexController::class, 'index']);
Router::get('/order', [App\Controller\IndexController::class, 'order']);
Router::get('/simulate', [App\Controller\IndexController::class, 'simulate']);
Router::get('/grpc-demo', [App\Controller\IndexController::class, 'grpcDemo']);
Router::get('/error', [App\Controller\IndexController::class, 'error']);
Router::get('/metrics', [MetricsController::class, 'index']);
