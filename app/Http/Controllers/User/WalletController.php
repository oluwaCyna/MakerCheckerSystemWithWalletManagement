<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    /**
     * Create a wallet for the authenticated user.
     *
     * @param  Request  $request  The current request.
     * @return RedirectResponse A redirect response indicating the result of the wallet creation.
     */
    public function create(Request $request): RedirectResponse
    {
        $this->authorize('create', Wallet::class);

        $request->user()->createWallet();

        return redirect()->back()->with('success', 'Wallet created successfully');
    }
}
