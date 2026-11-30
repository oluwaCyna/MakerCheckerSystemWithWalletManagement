<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Index function to retrieve total users and total transactions and render the admin dashboard view.
     */
    public function index(): View
    {
        $companyId = auth()->user()->company_id;
        $total_users = User::where('company_id', $companyId)->count();
        $total_transactions = Transaction::whereHas('user', fn ($query) => $query->where('company_id', $companyId))->count();

        return view('admin-dashboard', compact('total_users', 'total_transactions'));
    }
}
