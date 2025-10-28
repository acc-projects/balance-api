<?php

namespace Tests\Unit\Services;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\UserNotFoundException;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\TransactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BalanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private BalanceService $balanceService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->balanceService = new BalanceService(
            new TransactionManager()
        );
    }

    #[Test]
    public function it_can_deposit_money_to_user()
    {
        $user = User::factory()->create(['current_balance' => 100.00]);

        $transaction = $this->balanceService->deposit(
            $user->id,
            50.00,
            'Test deposit'
        );

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals('deposit', $transaction->type);
        $this->assertEquals(50.00, $transaction->amount);
        $this->assertEquals($user->id, $transaction->user_id);

        $user->refresh();

        $this->assertEquals(150.00, $user->current_balance);
    }

    #[Test]
    public function it_throws_exception_when_depositing_to_nonexistent_user()
    {
        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessage('User with ID 999 not found');

        $this->balanceService->deposit(999, 50.00);
    }

    #[Test]
    public function it_throws_exception_when_deposit_amount_is_negative()
    {
        $user = User::factory()->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Deposit amount must be positive');

        $this->balanceService->deposit($user->id, -50.00);
    }

    #[Test]
    public function it_can_withdraw_money_from_user()
    {
        $user = User::factory()->create(['current_balance' => 100.00]);

        $transaction = $this->balanceService->withdraw(
            $user->id,
            30.00,
            'Test withdrawal'
        );

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals('withdraw', $transaction->type);
        $this->assertEquals(-30.00, $transaction->amount);

        $user->refresh();

        $this->assertEquals(70.00, $user->current_balance);
    }

    #[Test]
    public function it_throws_exception_when_withdrawing_insufficient_funds()
    {
        $user = User::factory()->create(['current_balance' => 50.00]);

        $this->expectException(InsufficientFundsException::class);
        $this->expectExceptionMessage('Insufficient funds');

        $this->balanceService->withdraw($user->id, 100.00);
    }

    #[Test]
    public function it_can_transfer_money_between_users()
    {
        $fromUser = User::factory()->create(['current_balance' => 100.00]);
        $toUser = User::factory()->create(['current_balance' => 50.00]);

        $result = $this->balanceService->transfer(
            $fromUser->id,
            $toUser->id,
            40.00,
            'Test transfer'
        );

        $this->assertIsArray($result);
        $this->assertArrayHasKey('withdraw', $result);
        $this->assertArrayHasKey('deposit', $result);

        $this->assertEquals('transfer_out', $result['withdraw']->type);
        $this->assertEquals(-40.00, $result['withdraw']->amount);

        $this->assertEquals('transfer_in', $result['deposit']->type);
        $this->assertEquals(40.00, $result['deposit']->amount);

        $fromUser->refresh();
        $toUser->refresh();

        $this->assertEquals(60.00, $fromUser->current_balance); // 100 - 40 = 60
        $this->assertEquals(90.00, $toUser->current_balance);   // 50 + 40 = 90
    }

    #[Test]
    public function it_prevents_transfer_to_same_user()
    {
        $user = User::factory()->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot transfer to the same user');

        $this->balanceService->transfer($user->id, $user->id, 10.00);
    }

    #[Test]
    public function it_can_get_user_balance()
    {
        $user = User::factory()->create(['current_balance' => 123.45]);

        $balance = $this->balanceService->getBalance($user->id);

        $this->assertEquals(123.45, $balance);
    }

    #[Test]
    public function it_can_get_transaction_history()
    {
        $user = User::factory()->create();

        Transaction::factory()->count(3)->create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => 10.00
        ]);

        $history = $this->balanceService->getTransactionHistory($user->id, 2);

        $this->assertIsArray($history);
        $this->assertArrayHasKey('user', $history);
        $this->assertArrayHasKey('transactions', $history);

        $this->assertCount(2, $history['transactions']);
    }
}
