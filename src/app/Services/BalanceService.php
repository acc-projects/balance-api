<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\UserNotFoundException;
use App\Models\Transaction;
use App\Models\User;

class BalanceService
{
    public function __construct(
        private readonly TransactionManager $transactionManager
    ) {}

    public function deposit(int $userId, float $amount, string $comment = ''): Transaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException("Deposit amount must be positive");
        }

        return $this->transactionManager->transactionalOperation(
            fn() => $this->processTransaction($userId, $amount, $comment, 'deposit'),
            ['user_id' => $userId, 'amount' => $amount, 'type' => 'deposit']
        );
    }

    public function withdraw(int $userId, float $amount, string $comment = ''): Transaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException("Withdrawal amount must be positive");
        }

        return $this->transactionManager->transactionalOperation(
            fn() => $this->processTransaction($userId, -$amount, $comment, 'withdraw'),
            ['user_id' => $userId, 'amount' => -$amount, 'type' => 'withdraw']
        );
    }

    public function transfer(int $fromUserId, int $toUserId, float $amount, string $comment = ''): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException("Transfer amount must be positive");
        }

        if ($fromUserId === $toUserId) {
            throw new \InvalidArgumentException("Cannot transfer to the same user");
        }

        return $this->transactionManager->transactionalOperation(
            function () use ($fromUserId, $toUserId, $amount, $comment) {
                // Создаем транзакцию списания
                $withdrawalTransaction = $this->processTransaction(
                    $fromUserId,
                    -$amount,
                    "Transfer to user {$toUserId}: {$comment}",
                    'transfer_out',
                    $toUserId
                );

                // Создаем транзакцию зачисления
                $depositTransaction = $this->processTransaction(
                    $toUserId,
                    $amount,
                    "Transfer from user {$fromUserId}: {$comment}",
                    'transfer_in',
                    $fromUserId
                );

                return [
                    'withdraw' => $withdrawalTransaction,
                    'deposit' => $depositTransaction,
                ];
            },
            [
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => $amount,
                'type' => 'transfer'
            ]
        );
    }

    private function processTransaction(int $userId, float $amount, string $comment, string $type, ?int $relatedUserId = null): Transaction
    {
        $user = User::where('id', $userId)->lockForUpdate()->first();

        if (!$user) {
            throw new UserNotFoundException("User with ID {$userId} not found");
        }

        $oldBalance = $user->current_balance;
        $newBalance = $oldBalance + $amount;

        if ($newBalance < 0) {
            throw new InsufficientFundsException(
                "Insufficient funds. Current balance: {$oldBalance}, attempted operation: {$amount}"
            );
        }

        $user->current_balance = $newBalance;
        $user->save();

        return Transaction::create([
            'user_id' => $userId,
            'type' => $type,
            'amount' => $amount,
            'related_user_id' => $relatedUserId,
            'comment' => $comment,
        ]);
    }

    public function getBalance(int $userId): float
    {
        $user = User::find($userId);

        if (!$user) {
            throw new UserNotFoundException("User with ID {$userId} not found");
        }

        return $user->current_balance;
    }

    public function getTransactionHistory(int $userId, int $limit = 10): array
    {
        $user = User::find($userId);

        if (!$user) {
            throw new UserNotFoundException("User with ID {$userId} not found");
        }

        $transactions = $user->transactions()
            ->with(['relatedUser' => function ($query) {
                $query->select('id', 'name', 'email');
            }])
            ->latest()
            ->limit($limit)
            ->get();

        return [
            'user' => $user->only(['id', 'name', 'email', 'current_balance']),
            'transactions' => $transactions
        ];
    }
}
