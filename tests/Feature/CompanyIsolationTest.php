<?php

namespace Tests\Feature;

use App\Livewire\Admin\PoolFunding;
use App\Livewire\Admin\TransactionHistory;
use App\Livewire\Admin\UserList;
use App\Models\Company;
use App\Models\PoolFundingRequest;
use App\Models\Transaction;
use App\Models\TransactionActivity;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_admin_and_an_empty_company_pool(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'company_name' => 'Acme',
            'name' => 'Company Administrator',
            'email' => 'admin@acme.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'maker',
        ])->assertRedirect();

        $admin = User::where('email', 'admin@acme.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertSame('Acme', $admin->company->name);
        $this->assertDatabaseHas('wallets', [
            'company_id' => $admin->company_id,
            'system_key' => Wallet::SYSTEM_POOL_KEY,
            'balance' => 0,
            'user_id' => null,
        ]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_team_creation_is_limited_by_role_and_company(): void
    {
        Notification::fake();
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $company->id]);
        $checker = User::factory()->checker()->create(['company_id' => $company->id]);
        $maker = User::factory()->maker()->create(['company_id' => $company->id]);

        foreach ([[$admin, 'checker'], [$admin, 'maker'], [$checker, 'maker']] as $index => [$actor, $role]) {
            $email = "invite-$index@example.test";
            $this->actingAs($actor)->post(route('admin.users.create'), [
                'name' => 'New Member', 'email' => $email, 'role' => $role, 'company_id' => $other->id,
            ])->assertSessionHasNoErrors();
            $member = User::where('email', $email)->firstOrFail();
            $this->assertSame($company->id, $member->company_id);
            $this->assertSame($role, $member->role);
            Notification::assertSentTo($member, ResetPassword::class);
        }

        $this->actingAs($checker)->post(route('admin.users.create'), [
            'name' => 'Denied', 'email' => 'denied@example.test', 'role' => 'checker',
        ])->assertForbidden();
        $this->actingAs($maker)->post(route('admin.users.create'), [
            'name' => 'Denied', 'email' => 'denied@example.test', 'role' => 'maker',
        ])->assertRedirect();
        $this->assertDatabaseMissing('users', ['email' => 'denied@example.test']);
    }

    public function test_review_lists_decisions_and_attachments_cannot_cross_companies(): void
    {
        Storage::fake('local');
        Notification::fake();
        $first = Company::factory()->create();
        $second = Company::factory()->create();
        $admin = User::factory()->admin()->create(['company_id' => $first->id]);
        $checker = User::factory()->checker()->create(['company_id' => $second->id]);
        $maker = User::factory()->maker()->create(['company_id' => $second->id]);
        $first->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => '50']);
        $second->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => '75']);
        $maker->createWallet();
        Storage::disk('local')->put('request-attachments/other.pdf', '%PDF-1.4');
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'wallet_credit', 'amount' => 10,
            'description' => 'Other company request', 'attachment_path' => 'request-attachments/other.pdf',
        ]);
        TransactionActivity::create(['transaction_id' => $transaction->id, 'activity' => 'Other company activity']);
        $funding = PoolFundingRequest::create([
            'company_id' => $second->id, 'requested_by' => $checker->id, 'amount' => 20,
            'reference' => 'OTHER-REF', 'description' => 'Other funding', 'attachment_path' => 'request-attachments/other.pdf',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('total_users', 1)->assertViewHas('total_transactions', 0)
            ->assertDontSee('Other company request')->assertDontSee('Other company activity')
            ->assertDontSee('OTHER-REF')->assertDontSee($maker->email);
        $this->get(route('transactions.attachment', $transaction))->assertNotFound();
        $this->get(route('pool-funding.attachment', $funding))->assertNotFound();

        Livewire::actingAs($admin)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'approve')->call('confirmUserAction')->assertNotFound();
        Livewire::actingAs($admin)->test(PoolFunding::class)->call('decide', $funding->id, 'approve')->assertNotFound();
        Livewire::actingAs($admin)->test(UserList::class)->set('id', $maker->id)->call('confirmUserAction')->assertNotFound();
        Livewire::actingAs($admin)->test(UserList::class)->set('id', $admin->id)->call('confirmUserAction')->assertNotFound();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame('pending', $funding->fresh()->status);
        $this->assertSame('maker', $maker->fresh()->role);
        $this->assertFalse($admin->can('update', $transaction));
        $this->assertFalse($admin->can('update', $maker));
        $this->assertEquals(50, $first->pool->fresh()->balance);
        $this->assertEquals(75, $second->pool->fresh()->balance);
    }

    public function test_each_company_can_use_the_same_external_reference_and_its_own_pool(): void
    {
        $first = Company::factory()->create();
        $second = Company::factory()->create();
        $first->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => 0]);
        $second->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => 0]);
        $checker1 = User::factory()->checker()->create(['company_id' => $first->id]);
        $checker2 = User::factory()->checker()->create(['company_id' => $second->id]);
        $admin = User::factory()->admin()->create(['company_id' => $first->id]);

        foreach ([$checker1, $checker2] as $checker) {
            Livewire::actingAs($checker)->test(PoolFunding::class)
                ->set('amount', '25')->set('reference', 'SAME-REFERENCE')->set('description', 'Receipt')
                ->call('submit')->assertHasNoErrors();
        }

        $request = PoolFundingRequest::where('company_id', $first->id)->firstOrFail();
        Livewire::actingAs($admin)->test(PoolFunding::class)->call('decide', $request->id, 'approve')->assertHasNoErrors();
        $this->assertEquals(25, $first->pool->fresh()->balance);
        $this->assertEquals(0, $second->pool->fresh()->balance);

        Livewire::actingAs($checker1)->test(PoolFunding::class)
            ->set('amount', '25')->set('reference', 'SAME-REFERENCE')->set('description', 'Duplicate receipt')
            ->call('submit')->assertHasErrors(['reference']);
    }

    public function test_wallet_approval_uses_only_the_requesting_company_pool(): void
    {
        Notification::fake();
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $company->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => 100]);
        $other->pool()->create(['system_key' => Wallet::SYSTEM_POOL_KEY, 'balance' => 500]);
        $maker = User::factory()->maker()->create(['company_id' => $company->id]);
        $checker = User::factory()->checker()->create(['company_id' => $company->id]);
        $wallet = $maker->createWallet();
        $transaction = Transaction::create([
            'user_id' => $maker->id, 'type' => 'wallet_credit', 'amount' => 25, 'description' => 'Adjustment',
        ]);

        Livewire::actingAs($checker)->test(TransactionHistory::class)
            ->set('id', $transaction->id)->set('action', 'approve')->call('confirmUserAction')->assertHasNoErrors();

        $this->assertEquals(25, $wallet->fresh()->balance);
        $this->assertEquals(75, $company->pool->fresh()->balance);
        $this->assertEquals(500, $other->pool->fresh()->balance);
    }

    public function test_failed_invitation_does_not_leave_an_unusable_account(): void
    {
        $admin = User::factory()->admin()->create();
        Password::shouldReceive('sendResetLink')->once()->andReturn(Password::RESET_THROTTLED);

        $this->actingAs($admin)->post(route('admin.users.create'), [
            'name' => 'New Member', 'email' => 'new@example.test', 'role' => 'maker',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_the_only_company_administrator_cannot_delete_their_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_company_schema_refuses_to_run_against_an_existing_installation(): void
    {
        $migration = require database_path('migrations/2014_10_11_000000_create_companies_table.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Existing installations require a separate data migration.');
        $migration->up();
    }
}
