<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Admin\TransactionHistory;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\SystemWalletSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function renders_successfully()
    {
        Livewire::test(TransactionHistory::class)
            ->assertStatus(200);
    }

    public function test_maker_not_authurize_to__approve_or_reject_a_transaction()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $admin = User::factory()->admin()->create();

        $wallet = Wallet::create(['user_id' => $maker->id]);
        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => 2000,
            'description' => 'Test transaction',
        ]);

        Livewire::actingAs($maker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasNoErrors()
            ->assertForbidden();
    }

    public function test_checker_and_admin_can__approve_or_reject_a_transaction()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $admin = User::factory()->admin()->create();

        $wallet = Wallet::create(['user_id' => $maker->id]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '10000.00';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => 2000,
            'description' => 'Test transaction',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasNoErrors()
            ->assertSee(ucfirst($transaction->type))
            ->assertSee(strtolower($transaction->description))
            ->assertSee(number_format($transaction->amount))
            ->assertSee(ucfirst('approved'));

        $this->assertSame(2000, $wallet->fresh()->balance);
        $this->assertSame(8000, $systemWallet->fresh()->balance);

        $rejectedTransaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => 2000,
            'description' => 'Rejected transaction',
        ]);

        Livewire::actingAs($admin)
            ->test(TransactionHistory::class)
            ->set('id', $rejectedTransaction->id)
            ->set('action', 'reject')
            ->call('confirmUserAction')
            ->assertHasNoErrors()
            ->assertSee(ucfirst($rejectedTransaction->type))
            ->assertSee(strtolower($rejectedTransaction->description))
            ->assertSee(number_format($rejectedTransaction->amount))
            ->assertSee(ucfirst('rejected'));

        $this->assertSame(2000, $wallet->fresh()->balance);
        $this->assertSame(8000, $systemWallet->fresh()->balance);
    }

    public function test_a_transaction_cannot_be_approved_more_than_once()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $wallet = Wallet::create([
            'user_id' => $maker->id,
            'balance' => '0.00',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '1000.00';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => 100,
            'description' => 'One-time transaction',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasNoErrors();

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasErrors(['transaction']);

        $this->assertSame(100, $wallet->fresh()->balance);
        $this->assertSame(900, $systemWallet->fresh()->balance);
        $this->assertSame('approved', $transaction->fresh()->status);
        $this->assertDatabaseCount('transaction_activities', 1);
    }

    public function test_approved_data_transaction_debits_the_user_and_credits_the_system_pool()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $wallet = Wallet::create([
            'user_id' => $maker->id,
            'balance' => '500.00',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '1000.00';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'data',
            'amount' => 100,
            'description' => 'Data purchase',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasNoErrors();

        $this->assertSame(400, $wallet->fresh()->balance);
        $this->assertSame(1100, $systemWallet->fresh()->balance);
        $this->assertSame('approved', $transaction->fresh()->status);
    }

    public function test_deposit_approval_fails_when_the_system_pool_has_insufficient_funds()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $wallet = Wallet::create([
            'user_id' => $maker->id,
            'balance' => '0.00',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => 100,
            'description' => 'Unfunded pool transaction',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasErrors(['transaction'])
            ->assertSee('The system pool has insufficient funds.')
            ->call('resetUserAction')
            ->assertHasNoErrors()
            ->assertDontSee('The system pool has insufficient funds.');

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame(0, $wallet->fresh()->balance);
        $this->assertSame(0, $systemWallet->fresh()->balance);
        $this->assertDatabaseCount('transaction_activities', 0);
    }

    public function test_deposit_approval_fails_when_the_user_wallet_would_exceed_its_limit()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $wallet = Wallet::create([
            'user_id' => $maker->id,
            'balance' => '99999999.99',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '0.01';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'deposit',
            'amount' => '0.01',
            'description' => 'Wallet limit deposit',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasErrors(['transaction']);

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame(99999999.99, $wallet->fresh()->balance);
        $this->assertSame(0.01, $systemWallet->fresh()->balance);
        $this->assertDatabaseCount('transaction_activities', 0);
    }

    public function test_data_approval_fails_when_the_user_has_insufficient_funds()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create();
        $wallet = Wallet::create([
            'user_id' => $maker->id,
            'balance' => '50.00',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '0.00';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'data',
            'amount' => 100,
            'description' => 'Unfunded data purchase',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasErrors(['transaction']);

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame(50, $wallet->fresh()->balance);
        $this->assertSame(0, $systemWallet->fresh()->balance);
        $this->assertDatabaseCount('transaction_activities', 0);
    }
}
