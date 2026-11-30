<?php

namespace App\Livewire\Admin;

use App\Models\Transaction;
use App\Providers\TransactionUpdated;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class TransactionHistory extends Component
{
    use WithoutUrlPagination, WithPagination;

    public $status;

    public $id;

    public $action;

    /**
     * Set transaction action and id for approval.
     */
    public function approve(int $id): void
    {
        $this->resetValidation();
        $this->action = 'approve';
        $this->id = $id;
    }

    /**
     * Set transaction action and id for rejection.
     */
    public function reject(int $id): void
    {
        $this->resetValidation();
        $this->action = 'reject';
        $this->id = $id;
    }

    /**
     * Reset transaction action and id.
     */
    public function resetUserAction(): void
    {
        $this->reset('action', 'id');
        $this->resetValidation();
    }

    /**
     * Confirm the user action for a transaction.
     */
    public function confirmUserAction(): void
    {
        $validated = Validator::make(
            ['id' => $this->id, 'action' => $this->action],
            [
                'id' => ['required', 'integer', 'min:1'],
                'action' => ['required', Rule::in(['approve', 'reject'])],
            ]
        )->validate();

        abort_unless(auth()->user()?->isChecker(), 403);
        $transaction = Transaction::whereHas('user', fn ($query) => $query->where('company_id', auth()->user()->company_id))
            ->find($validated['id']);
        abort_unless($transaction, 404);
        $this->authorize('update', $transaction);

        $status = $validated['action'] === 'approve' ? 'approved' : 'rejected';
        event(new TransactionUpdated($status, $transaction, auth()->user()));

        $this->dispatch('close-transaction-modal');
        $this->dispatch('update-total-frontend');
    }

    /**
     * Get the transaction history with user details based on status.
     */
    public function getTransactionHistory(): Paginator
    {
        abort_unless(auth()->user()?->isChecker(), 403);

        return Transaction::with('user')
            ->whereHas('user', fn ($query) => $query->where('company_id', auth()->user()->company_id))
            ->when($this->status, function ($query) {
                switch ($this->status) {
                    case 'approved':
                        $query->approved();
                        break;
                    case 'pending':
                        $query->pending();
                        break;
                    case 'rejected':
                        $query->rejected();
                        break;
                    default:
                        break;
                }
            })->orderBy('created_at', 'DESC')->paginate(10);
    }

    /**
     * Render the view for transaction history.
     */
    public function render(): View
    {
        return view('livewire.admin.transaction-history', ['transactions' => $this->getTransactionHistory()]);
    }
}
