<?php

namespace App\Livewire\Admin;

use App\Models\Wallet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class Balance extends Component
{
    /**
     * Retrieves the formatted balance of the system pool wallet.
     *
     * This function is triggered when the 'update-total-frontend' event is fired.
     *
     * @return string The formatted balance of the wallet.
     */
    #[On('update-total-frontend')]
    public function getTotalBalance(): string
    {
        abort_unless(auth()->user()?->isChecker(), 403);

        return (string) Wallet::query()
            ->where('company_id', auth()->user()->company_id)
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->firstOrFail()
            ->formatted_balance;
    }

    /**
     * Renders the livewire component for the admin balance.
     */
    public function render(): View
    {
        return view('livewire.admin.balance', ['total_balance' => $this->getTotalBalance()]);
    }
}
