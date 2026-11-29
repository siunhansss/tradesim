<?php

use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\PriceController;
use Illuminate\Support\Facades\Route;

/*
| REST API chỉ đọc (FR-26, thiết kế mục 6.5). Tiền tố /api/v1, xác thực token Sanctum.
| Tài liệu OpenAPI: docs/api/openapi.yaml (phục vụ tại /api/v1/openapi.yaml).
*/

Route::prefix('v1')->name('api.')->group(function () {
    Route::get('/openapi.yaml', fn () => response((string) file_get_contents(base_path('docs/api/openapi.yaml')), 200, ['Content-Type' => 'application/yaml; charset=UTF-8']))
        ->name('openapi');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('/prices', [PriceController::class, 'index'])->middleware('abilities:prices:read')->name('prices.index');
        Route::get('/portfolio', [PortfolioController::class, 'index'])->middleware('abilities:portfolio:read')->name('portfolio.index');
    });
});
