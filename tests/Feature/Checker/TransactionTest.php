<?php

namespace Tests\Feature\Checker;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\AdminSeeder::class);
    }

    public function test_checker_can_create_makers_but_not_checkers(): void
    {
        $checker = User::factory()->checker()->create();
        $this->seed(\Database\Seeders\SystemWalletSeeder::class);
        $this->actingAs($checker);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee(['Create team member', 'Maker'])->assertDontSee('<option value="checker"', false);
    }

    public function test_checker_can_see_approve_and_reject_button_on_transaction_history_table(): void
    {
        $maker = User::factory()->maker()->create();
        $this->actingAs($maker);

        $wallet = $this->post(route('wallet.create'), ['id' => $maker->id]);
        $transaction = $this->post(route('transaction.create', [
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'reference' => 'INTERNAL-123',
            'amount' => 1000,
            'description' => 'Test transaction',
        ]));

        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $this->seed(\Database\Seeders\SystemWalletSeeder::class);
        $this->actingAs($checker);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee(['Transaction History', 'Approve', 'Reject', 'Wallet credit', 'test transaction', '1,000.00']);
    }
}
