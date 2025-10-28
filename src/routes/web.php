<?php

use App\Http\Controllers\BalanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('balance')->group(function () {
        Route::post('/deposit', [BalanceController::class, 'deposit'])->withoutMiddleware(['web']);
        Route::post('/withdraw', [BalanceController::class, 'withdraw'])->withoutMiddleware(['web']);
        Route::post('/transfer', [BalanceController::class, 'transfer'])->withoutMiddleware(['web']);
        Route::get('/{userId}', [BalanceController::class, 'getBalance'])->withoutMiddleware(['web']);
        Route::get('/{userId}/history', [BalanceController::class, 'getTransactionHistory'])->withoutMiddleware(['web']);
    });
});

Route::get('/', function () {
    return response()->json([
        'message' => 'Balance API',
        'endpoints' => [
            'POST /api/balance/deposit' => 'Пополнение баланса',
            'POST /api/balance/withdraw' => 'Списание с баланса',
            'POST /api/balance/transfer' => 'Перевод между пользователями',
            'GET /api/balance/{id}' => 'Получение баланса пользователя',
            'GET /api/balance/{id}/history' => 'История транзакций пользователя'
        ]
    ]);
});
