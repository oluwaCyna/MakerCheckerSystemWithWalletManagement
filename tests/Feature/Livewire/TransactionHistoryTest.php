<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Admin\TransactionHistory;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\SystemWalletSeeder;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function renders_successfully()
    {
        Livewire::actingAs(User::factory()->checker()->create())->test(TransactionHistory::class)
            ->assertStatus(200);
    }

    public function test_maker_not_authurize_to__approve_or_reject_a_transaction()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $admin = User::factory()->admin()->create(['company_id' => $maker->company_id]);

        $wallet = Wallet::create(['company_id' => $maker->company_id, 'user_id' => $maker->id]);
        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 2000,
            'description' => 'Test transaction',
        ]);

        $this->assertFalse($maker->can('update', $transaction));
        Livewire::actingAs($maker)->test(TransactionHistory::class)->assertForbidden();
    }

    public function test_checker_and_admin_can__approve_or_reject_a_transaction()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $admin = User::factory()->admin()->create(['company_id' => $maker->company_id]);

        $wallet = Wallet::create(['company_id' => $maker->company_id, 'user_id' => $maker->id]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();
        $systemWallet->balance = '10000.00';
        $systemWallet->save();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 2000,
            'description' => 'Test transaction',
        ]);

        Livewire::actingAs($checker)
            ->test(TransactionHistory::class)
            ->set('id', $transaction->id)
            ->set('action', 'approve')
            ->call('confirmUserAction')
            ->assertHasNoErrors()
            ->assertSee($transaction->type_label)
            ->assertSee(strtolower($transaction->description))
            ->assertSee(number_format($transaction->amount))
            ->assertSee(ucfirst('approved'));

        $this->assertSame(2000, $wallet->fresh()->balance);
        $this->assertSame(8000, $systemWallet->fresh()->balance);
        $this->assertSame($checker->id, $transaction->fresh()->decided_by);
        $this->assertNotNull($transaction->fresh()->decided_at);
        $this->assertDatabaseHas('wallet_movements', ['wallet_id' => $wallet->id, 'transaction_id' => $transaction->id, 'direction' => 'credit', 'amount' => 2000, 'balance_after' => 2000, 'recorded_by' => $checker->id]);
        $this->assertDatabaseHas('wallet_movements', ['wallet_id' => $systemWallet->id, 'transaction_id' => $transaction->id, 'direction' => 'debit', 'amount' => 2000, 'balance_after' => 8000, 'recorded_by' => $checker->id]);

        $rejectedTransaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 2000,
            'description' => 'Rejected transaction',
        ]);

        Livewire::actingAs($admin)
            ->test(TransactionHistory::class)
            ->set('id', $rejectedTransaction->id)
            ->set('action', 'reject')
            ->call('confirmUserAction')
            ->assertHasNoErrors()
            ->assertSee($rejectedTransaction->type_label)
            ->assertSee(strtolower($rejectedTransaction->description))
            ->assertSee(number_format($rejectedTransaction->amount))
            ->assertSee(ucfirst('rejected'));

        $this->assertSame(2000, $wallet->fresh()->balance);
        $this->assertSame(8000, $systemWallet->fresh()->balance);
    }

    public function test_a_transaction_cannot_be_approved_more_than_once()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create([
            'company_id' => $maker->company_id, 'user_id' => $maker->id,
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
            'type' => 'wallet_credit',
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
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create([
            'company_id' => $maker->company_id, 'user_id' => $maker->id,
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
            'type' => 'wallet_debit',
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
        $this->assertDatabaseHas('wallet_movements', ['wallet_id' => $wallet->id, 'transaction_id' => $transaction->id, 'direction' => 'debit', 'amount' => 100, 'balance_after' => 400]);
        $this->assertDatabaseHas('wallet_movements', ['wallet_id' => $systemWallet->id, 'transaction_id' => $transaction->id, 'direction' => 'credit', 'amount' => 100, 'balance_after' => 1100]);
    }

    public function test_legacy_requests_cannot_be_approved_but_can_be_rejected(): void
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'deposit', 'amount' => 10, 'description' => 'Legacy request',
        ]);

        Livewire::actingAs($checker)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'approve')
            ->call('confirmUserAction')->assertHasErrors(['transaction'])
            ->assertSee('Legacy requests cannot be approved.')
            ->set('action', 'reject')->call('confirmUserAction')->assertHasNoErrors();

        $this->assertSame('rejected', $transaction->fresh()->status);
        $this->assertDatabaseCount('wallet_movements', 0);
    }

    public function test_requester_cannot_review_their_own_request_after_role_change(): void
    {
        $maker = User::factory()->maker()->create();
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'wallet_credit', 'amount' => 1, 'description' => 'Own request',
        ]);
        $maker->update(['role' => 'checker']);

        Livewire::actingAs($maker)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'reject')
            ->call('confirmUserAction')->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
    }

    public function test_wallet_credit_transfers_fractional_amounts_exactly(): void
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create(['company_id' => $maker->company_id, 'user_id' => $maker->id, 'balance' => '0.10']);
        $this->seed(SystemWalletSeeder::class);
        $pool = Wallet::where('system_key', Wallet::SYSTEM_POOL_KEY)->firstOrFail();
        $pool->update(['balance' => '0.20']);
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'wallet_credit', 'amount' => '0.03', 'description' => 'Adjustment',
        ]);

        Livewire::actingAs($checker)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'approve')
            ->call('confirmUserAction')->assertHasNoErrors();

        $this->assertSame(0.13, $wallet->fresh()->balance);
        $this->assertSame(0.17, $pool->fresh()->balance);
        $this->assertDatabaseCount('wallet_movements', 2);
    }

    public function test_notification_failure_does_not_make_a_saved_decision_look_unsuccessful(): void
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'wallet_credit', 'amount' => 1, 'description' => 'Adjustment',
        ]);
        $notifications = \Mockery::mock(Dispatcher::class);
        $notifications->shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->app->instance(Dispatcher::class, $notifications);

        Livewire::actingAs($checker)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'reject')
            ->call('confirmUserAction')->assertHasNoErrors()
            ->assertSee('The decision was saved, but the notification could not be sent.');

        $this->assertSame('rejected', $transaction->fresh()->status);
    }

    public function test_deposit_approval_fails_when_the_system_pool_has_insufficient_funds()
    {
        $maker = User::factory()->maker()->create();
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create([
            'company_id' => $maker->company_id, 'user_id' => $maker->id,
            'balance' => '0.00',
        ]);
        $this->seed(SystemWalletSeeder::class);
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();

        $transaction = Transaction::create([
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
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
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create([
            'company_id' => $maker->company_id, 'user_id' => $maker->id,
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
            'type' => 'wallet_credit',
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
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $wallet = Wallet::create([
            'company_id' => $maker->company_id, 'user_id' => $maker->id,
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
            'type' => 'wallet_debit',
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
