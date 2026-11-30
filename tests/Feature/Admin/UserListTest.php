<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(\Database\Seeders\AdminSeeder::class);
    }

    public function test_admin_can_see_create_user_form(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(\Database\Seeders\SystemWalletSeeder::class);
        $this->actingAs($admin);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee(['Create team member', 'Email', 'Checker']);
    }

    public function test_admin_can_create_checker_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Notification::fake();

        $response = $this->post(route('admin.users.create'), [
            'email' => 'testq@example.com',
            'name' => 'Checker',
            'role' => 'checker',
        ]);

        $user = User::where('email', 'testq@example.com')->first();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertDatabaseHas('users', [
            'email' => 'testq@example.com',
            'name' => 'Checker',
            'role' => 'checker',
        ]);
        $this->assertFalse(Hash::check('password', $user->password));

        $this->post(route('logout'));

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_admin_seeder_sends_a_setup_link_only_when_creating_the_admin(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        Notification::assertSentTo($admin, ResetPassword::class);
        $this->assertFalse(Hash::check('password', $admin->password));

        $this->seed(\Database\Seeders\AdminSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('wallets', 2);
        $this->assertDatabaseHas('wallets', [
            'system_key' => \App\Models\Wallet::SYSTEM_POOL_KEY,
            'user_id' => null,
        ]);
        Notification::assertCount(1);
    }

    public function test_admin_can_see_make_checker_button_on_user_list_table(): void
    {
        $maker = User::factory()->maker()->create();

        $admin = User::factory()->admin()->create(['company_id' => $maker->company_id]);
        $this->seed(\Database\Seeders\SystemWalletSeeder::class);
        $this->actingAs($admin);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee(['User List', 'Make checker', strtolower($maker->email), ucwords($maker->name)]);
    }
}
