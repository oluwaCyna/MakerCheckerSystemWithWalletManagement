<?php

namespace Tests\Feature\Maker;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_maker_get_to_the_right_dashboard(): void
    {
        $user = User::factory()->maker()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_maker_can_see_dashboard_info_transaction_form_and_transaction_history(): void
    {
        $maker = User::factory()->maker()->create();
        $this->actingAs($maker);
        $response = $this->get('/dashboard');

        $response->assertSee(['Total Transactions', 'Balance', 'Request Wallet Adjustment', 'Transaction History']);
    }

    public function test_mobile_navigation_contains_an_accessible_dashboard_link(): void
    {
        $maker = User::factory()->maker()->create();

        $response = $this->actingAs($maker)->get(route('user.dashboard'))->assertOk()
            ->assertSee('aria-controls="mobile-navigation"', false);

        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $links = (new \DOMXPath($document))->query('//*[@id="mobile-navigation"]//a[@href="'.route('user.dashboard').'"]');
        $this->assertCount(1, $links);
        $this->assertStringNotContainsString('hidden', $links->item(0)->parentNode->getAttribute('class'));
    }

    public function test_wallet_type_selection_is_retained_after_validation_fails(): void
    {
        $maker = User::factory()->maker()->create();
        $maker->createWallet();

        $this->actingAs($maker)->from(route('user.dashboard'))->post(route('transaction.create'), [
            'type' => 'wallet_debit',
            'reference' => 'REQ-1',
            'amount' => '0',
            'description' => 'Adjustment',
        ])->assertSessionHasErrors('amount');

        $this->get(route('user.dashboard'))->assertSee('value="wallet_debit" selected', false);
    }
}
