<?php

namespace Tests\Feature;

use App\Livewire\Admin\PoolFunding;
use App\Models\PoolFundingRequest;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\SystemWalletSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PoolFundingTest extends TestCase
{
    use RefreshDatabase;

    public function test_checker_requests_and_admin_approves_external_funding_once(): void
    {
        $checker = User::factory()->checker()->create();
        $this->seed(SystemWalletSeeder::class);
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $pool = Wallet::where('system_key', Wallet::SYSTEM_POOL_KEY)->firstOrFail();

        Livewire::actingAs($checker)->test(PoolFunding::class)
            ->set('amount', '100.25')
            ->set('reference', 'BANK-123')
            ->set('description', 'Confirmed external receipt')
            ->call('submit')->assertHasNoErrors();

        $request = PoolFundingRequest::firstOrFail();
        $this->assertSame(0, $pool->fresh()->balance);
        $this->assertSame('pending', $request->status);

        Livewire::actingAs($admin)->test(PoolFunding::class)
            ->call('decide', $request->id, 'approve')->assertHasNoErrors()
            ->call('decide', $request->id, 'approve')->assertHasErrors(['decision']);

        $this->assertSame(100.25, $pool->fresh()->balance);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame($admin->id, $request->fresh()->decided_by);
        $this->assertNotNull($request->fresh()->decided_at);
        $this->assertDatabaseHas('wallet_movements', [
            'wallet_id' => $pool->id,
            'pool_funding_request_id' => $request->id,
            'recorded_by' => $admin->id,
            'direction' => 'credit',
            'amount' => 100.25,
            'balance_after' => 100.25,
        ]);
        $this->assertDatabaseCount('wallet_movements', 1);
    }

    public function test_only_checker_can_request_and_only_admin_can_decide(): void
    {
        $checker = User::factory()->checker()->create();
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $maker = User::factory()->maker()->create(['company_id' => $checker->company_id]);
        $request = PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '1.00',
            'reference' => 'AUTH-1', 'description' => 'External receipt',
        ]);

        Livewire::actingAs($admin)->test(PoolFunding::class)->call('submit')->assertForbidden();
        Livewire::actingAs($checker)->test(PoolFunding::class)->call('decide', $request->id, 'approve')->assertForbidden();
        Livewire::actingAs($maker)->test(PoolFunding::class)->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_funding_validation_and_rejection_do_not_change_pool(): void
    {
        $checker = User::factory()->checker()->create();
        $this->seed(SystemWalletSeeder::class);
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $request = PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '1.00',
            'reference' => 'DUPLICATE', 'description' => 'External receipt',
        ]);

        Livewire::actingAs($checker)->test(PoolFunding::class)
            ->set('amount', '0.001')->set('reference', 'DUPLICATE')->set('description', '')
            ->call('submit')->assertHasErrors(['amount', 'reference', 'description']);
        Livewire::actingAs($admin)->test(PoolFunding::class)
            ->call('decide', $request->id, 'reject')->assertHasNoErrors()
            ->call('decide', $request->id, 'approve')->assertHasErrors(['decision']);

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame(0, Wallet::where('system_key', Wallet::SYSTEM_POOL_KEY)->firstOrFail()->balance);
        $this->assertDatabaseCount('wallet_movements', 0);
    }

    public function test_funding_cannot_overflow_pool_or_be_self_approved_after_role_change(): void
    {
        $checker = User::factory()->checker()->create();
        $this->seed(SystemWalletSeeder::class);
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $pool = Wallet::where('system_key', Wallet::SYSTEM_POOL_KEY)->firstOrFail();
        $pool->update(['balance' => '99999999.99']);
        $request = PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '0.01',
            'reference' => 'LIMIT', 'description' => 'External receipt',
        ]);

        Livewire::actingAs($admin)->test(PoolFunding::class)
            ->call('decide', $request->id, 'approve')->assertHasErrors(['decision']);
        $checker->update(['role' => 'admin']);
        Livewire::actingAs($checker)->test(PoolFunding::class)
            ->call('decide', $request->id, 'approve')->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertDatabaseCount('wallet_movements', 0);
    }

    public function test_missing_system_pool_produces_a_visible_error(): void
    {
        $checker = User::factory()->checker()->create();
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $request = PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '1.00',
            'reference' => 'MISSING-POOL', 'description' => 'External receipt',
        ]);

        Livewire::actingAs($admin)->test(PoolFunding::class)
            ->call('decide', $request->id, 'approve')
            ->assertHasErrors(['decision'])
            ->assertSee('The system pool wallet is missing.');
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_checker_can_attach_a_pdf_to_funding_and_reviewers_can_view_it(): void
    {
        Storage::fake('local');
        $checker = User::factory()->checker()->create();
        $this->seed(SystemWalletSeeder::class);
        $otherChecker = User::factory()->checker()->create(['company_id' => $checker->company_id]);
        $admin = User::factory()->admin()->create(['company_id' => $checker->company_id]);
        $maker = User::factory()->maker()->create(['company_id' => $checker->company_id]);

        Livewire::actingAs($checker)->test(PoolFunding::class)
            ->set('amount', '25.00')->set('reference', 'RECEIPT-1')
            ->set('description', 'External receipt')
            ->set('attachment', UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\n%%EOF"))
            ->call('submit')->assertHasNoErrors();

        $request = PoolFundingRequest::firstOrFail();
        Storage::disk('local')->assertExists($request->attachment_path);
        $url = route('pool-funding.attachment', $request);
        $this->actingAs($checker)->get(route('admin.dashboard'))->assertSee($url);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertSame("%PDF-1.4\n%%EOF", $response->streamedContent());
        $this->actingAs($otherChecker)->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($maker)->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_funding_rejects_invalid_and_oversized_attachments(): void
    {
        Storage::fake('local');
        $checker = User::factory()->checker()->create();

        foreach ([
            UploadedFile::fake()->createWithContent('fake.pdf', '<script>alert(1)</script>'),
            UploadedFile::fake()->image('large.png')->size(5121),
        ] as $file) {
            Livewire::actingAs($checker)->test(PoolFunding::class)
                ->set('amount', '1.00')->set('reference', 'RECEIPT-2')->set('description', 'External receipt')
                ->set('attachment', $file)->call('submit')->assertHasErrors(['attachment']);
        }

        $this->assertDatabaseCount('pool_funding_requests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('request-attachments'));
    }

    public function test_missing_attachment_returns_not_found(): void
    {
        Storage::fake('local');
        $checker = User::factory()->checker()->create();
        $request = PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '1.00', 'reference' => 'NO-FILE',
            'description' => 'External receipt',
        ]);

        $this->actingAs($checker)->get(route('pool-funding.attachment', $request))->assertNotFound();
    }

    public function test_attachment_migration_cannot_be_rolled_back_while_a_file_is_referenced(): void
    {
        $checker = User::factory()->checker()->create();
        PoolFundingRequest::create([
            'company_id' => $checker->company_id, 'requested_by' => $checker->id, 'amount' => '1.00', 'reference' => 'KEEP-FILE',
            'description' => 'External receipt', 'attachment_path' => 'request-attachments/evidence.pdf',
        ]);
        $migration = require database_path('migrations/2026_11_30_115454_add_attachment_paths_to_requests.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot roll back while requests reference attachments.');
        $migration->down();
    }

    public function test_transaction_type_migration_preserves_existing_transactions_and_activity_foreign_keys(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.migration_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('migration_test');

        try {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
            });
            (require database_path('migrations/2024_07_15_162153_create_transactions_table.php'))->up();
            (require database_path('migrations/2024_07_15_165525_create_transaction_activities_table.php'))->up();
            DB::table('users')->insert(['id' => 1]);
            DB::table('transactions')->insert(['id' => 7, 'user_id' => 1, 'type' => 'deposit', 'amount' => 10]);
            DB::table('transaction_activities')->insert(['transaction_id' => 7, 'activity' => 'Existing activity']);

            $migration = require database_path('migrations/2026_11_30_113528_extend_transaction_types_for_wallet_adjustments.php');
            $migration->up();
            DB::table('transactions')->insert(['id' => 8, 'user_id' => 1, 'type' => 'wallet_credit', 'amount' => 1]);

            $this->assertSame('deposit', DB::table('transactions')->where('id', 7)->value('type'));
            $this->assertSame('Existing activity', DB::table('transaction_activities')->where('transaction_id', 7)->value('activity'));
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
            $this->assertSame(1, DB::selectOne('PRAGMA foreign_keys')->foreign_keys);

            DB::table('transactions')->where('id', 8)->delete();
            $migration->down();
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
            $this->assertSame('Existing activity', DB::table('transaction_activities')->where('transaction_id', 7)->value('activity'));
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('migration_test');
        }
    }
}
