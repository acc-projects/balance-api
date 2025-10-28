<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\BalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BalanceController extends Controller
{
    public function __construct(
        private readonly BalanceService $balanceService
    ) {}

    public function deposit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'comment' => 'sometimes|string|max:500'
        ]);

        $transaction = $this->balanceService->deposit(
            $validated['user_id'],
            $validated['amount'],
            $validated['comment'] ?? ''
        );

        $currentBalance = $this->balanceService->getBalance($validated['user_id']);

        return ApiResponse::success(
            data: [
                'transaction' => $transaction->load('user'),
                'new_balance' => $currentBalance
            ],
            message: 'Deposit successful'
        );
    }

    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'comment' => 'sometimes|string|max:500'
        ]);

        $transaction = $this->balanceService->withdraw(
            $validated['user_id'],
            $validated['amount'],
            $validated['comment'] ?? ''
        );

        return ApiResponse::success($transaction);

        $currentBalance = $this->balanceService->getBalance($validated['user_id']);

        return ApiResponse::success(
            data: [
                'transaction' => $transaction->load('user'),
                'new_balance' => $currentBalance
            ],
            message: 'Withdrawal successful'
        );
    }

    public function transfer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_user_id' => 'required|integer|exists:users,id',
            'to_user_id' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'comment' => 'sometimes|string|max:500'
        ]);

        $result = $this->balanceService->transfer(
            $validated['from_user_id'],
            $validated['to_user_id'],
            $validated['amount'],
            $validated['comment'] ?? ''
        );

        // Загружаем связанные данные для транзакций
        $result['withdraw']->load(['user', 'relatedUser']);
        $result['deposit']->load(['user', 'relatedUser']);

        // Получаем актуальные балансы
        $fromUserBalance = $this->balanceService->getBalance($validated['from_user_id']);
        $toUserBalance = $this->balanceService->getBalance($validated['to_user_id']);

        return ApiResponse::success(
            data: [
                'transactions' => $result,
                'balances' => [
                    'from_user' => $fromUserBalance,
                    'to_user' => $toUserBalance
                ]
            ],
            message: 'Transfer completed successfully'
        );
    }

    public function getBalance(int $userId): JsonResponse
    {
        $balance = $this->balanceService->getBalance($userId);

        return ApiResponse::success(
            data: ['balance' => $balance],
            message: 'Balance retrieved successfully'
        );
    }

    public function getTransactionHistory(int $userId): JsonResponse
    {
        $history = $this->balanceService->getTransactionHistory($userId);

        return ApiResponse::success(
            data: $history,
            message: 'Transaction history retrieved successfully'
        );
    }
}
