<?php

namespace Tests\Feature\Maker;

use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\SystemWalletSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_maker_can_see_create_transaction_form(): void
    {
        $maker = User::factory()->maker()->create();
        $this->actingAs($maker);

        $response = $this->get('/dashboard');

        $response->assertSee(['Request Wallet Adjustment', 'Type', 'Amount', 'Description']);
    }

    public function test_maker_without_wallet_can_not_create_transaction(): void
    {
        $maker = User::factory()->maker()->create();
        $this->actingAs($maker);

        $response = $this->post(route('transaction.create', [
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
        ]));

        $this->assertDatabaseMissing('transactions', [
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
            'status' => 'pending',
        ]);
    }

    public function test_maker_with_wallet_can_create_transaction_with_pending_status_and_see_it_in_transaction_history(): void
    {
        $maker = User::factory()->maker()->create();
        $this->actingAs($maker);

        $wallet = $this->post(route('wallet.create'), ['id' => $maker->id]);
        $response = $this->post(route('transaction.create', [
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transactions', [
            'user_id' => $maker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
            'status' => 'pending',
        ]);

        $history = $this->get('/dashboard');
        $history->assertSee(['Transaction History', 'Wallet credit', 'test transaction', '1,000.00', 'Pending']);
    }

    public function test_maker_cannot_create_a_transaction_with_an_unsupported_type(): void
    {
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        $this->actingAs($maker);

        $response = $this->post(route('transaction.create'), [
            'type' => 'transfer',
            'amount' => 100,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
        ]);

        $response->assertSessionHasErrors([
            'type' => 'The selected transaction type is invalid.',
        ]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_request_requires_a_reference_and_rejects_legacy_types(): void
    {
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        $this->actingAs($maker);

        $this->post(route('transaction.create'), [
            'type' => 'deposit', 'amount' => '1.00', 'description' => 'Adjustment',
        ])->assertSessionHasErrors(['type', 'reference']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_maker_can_attach_an_image_and_only_owner_or_reviewers_can_view_it(): void
    {
        Storage::fake('local');
        $maker = User::factory()->maker()->create();
        $this->seed(SystemWalletSeeder::class);
        $maker->createWallet();
        $other = User::factory()->maker()->create(['company_id' => $maker->company_id]);
        $checker = User::factory()->checker()->create(['company_id' => $maker->company_id]);
        $admin = User::factory()->admin()->create(['company_id' => $maker->company_id]);

        $this->actingAs($maker)->post(route('transaction.create'), [
            'type' => 'wallet_credit', 'reference' => 'ADJ-1', 'amount' => '1.00',
            'description' => 'Adjustment', 'attachment' => UploadedFile::fake()->image('evidence.png'),
        ])->assertSessionHasNoErrors();

        $transaction = Transaction::firstOrFail();
        Storage::disk('local')->assertExists($transaction->attachment_path);
        $url = route('transactions.attachment', $transaction);
        $this->get(route('user.dashboard'))->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs($checker)->get(route('admin.dashboard'))->assertSee($url);
        $this->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertOk();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_invalid_or_oversized_attachments_cannot_create_a_request(): void
    {
        Storage::fake('local');
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        $this->actingAs($maker);
        $data = ['type' => 'wallet_credit', 'reference' => 'ADJ-2', 'amount' => '1.00', 'description' => 'Adjustment'];

        foreach ([
            UploadedFile::fake()->createWithContent('fake.pdf', '<script>alert(1)</script>')->mimeType('text/html'),
            UploadedFile::fake()->image('large.png')->size(5121),
        ] as $file) {
            $this->post(route('transaction.create'), [...$data, 'attachment' => $file])
                ->assertSessionHasErrors('attachment');
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('request-attachments'));
    }

    public function test_failed_request_creation_removes_the_uploaded_attachment(): void
    {
        Storage::fake('local');
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        Transaction::creating(function (): void {
            throw new \RuntimeException('Request creation failed');
        });

        $this->actingAs($maker)->post(route('transaction.create'), [
            'type' => 'wallet_credit', 'reference' => 'ADJ-3', 'amount' => '1.00',
            'description' => 'Adjustment', 'attachment' => UploadedFile::fake()->image('evidence.png'),
        ])->assertServerError();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('request-attachments'));
    }

    public function test_maker_cannot_create_a_transaction_with_a_non_positive_amount(): void
    {
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        $this->actingAs($maker);

        foreach (['0', '-1'] as $amount) {
            $response = $this->post(route('transaction.create'), [
                'type' => 'wallet_credit',
                'amount' => $amount,
                'description' => 'Test transaction',
                'reference' => 'INTERNAL-123',
            ]);

            $response->assertSessionHasErrors([
                'amount' => 'The amount must be greater than zero.',
            ]);
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_maker_cannot_create_a_transaction_with_amounts_that_exceed_storage_precision(): void
    {
        $maker = User::factory()->maker()->create();
        $maker->createWallet();
        $this->actingAs($maker);

        foreach (['1.234', '100000000.00'] as $amount) {
            $response = $this->post(route('transaction.create'), [
                'type' => 'wallet_credit',
                'amount' => $amount,
                'description' => 'Test transaction',
                'reference' => 'INTERNAL-123',
            ]);

            $response->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_only_maker_can_create_transaction(): void
    {
        $checker = User::factory()->checker()->create();
        $this->actingAs($checker);

        $wallet = $this->post(route('wallet.create'), ['id' => $checker->id]);
        $response = $this->post(route('transaction.create', [
            'user_id' => $checker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
        ]));

        $this->assertDatabaseMissing('transactions', [
            'user_id' => $checker->id,
            'type' => 'wallet_credit',
            'amount' => 1000,
            'description' => 'Test transaction',
            'reference' => 'INTERNAL-123',
            'status' => 'pending',
        ]);
    }
}
