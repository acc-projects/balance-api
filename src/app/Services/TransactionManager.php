<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\TransactionException;
use App\Exceptions\UserNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionManager
{
    /**
     * @template T
     * @param callable(): T $callback
     * @param array $context
     * @return T
     * @throws TransactionException
     */
    public function transactionalOperation(callable $callback, array $context = []): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (UserNotFoundException|InsufficientFundsException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Transactional operation failed', [
                'context' => $context,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new TransactionException(
                "Operation failed due to technical error",
                previous: $e
            );
        }
    }
}
