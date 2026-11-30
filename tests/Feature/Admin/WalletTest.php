<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\AdminSeeder::class);
    }

    public function test_admin_can_see_system_wallet_balance(): void
    {
        $wallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail();

        $admin = User::factory()->admin()->create(['company_id' => $wallet->company_id]);
        $this->actingAs($admin);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee(['NGN', number_format($wallet->balance, 2)]);
    }

    public function test_admin_can_not_create_wallet(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $response = $this->post(route('wallet.create'), ['id' => $admin->id]);

        $response->assertStatus(302);
        $this->assertDatabaseMissing('wallets', [
            'user_id' => $admin->id,
            'balance' => 0.00,
        ]);
    }
}
