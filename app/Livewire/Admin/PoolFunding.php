<?php

namespace App\Livewire\Admin;

use App\Http\RequestAttachment;
use App\Models\PoolFundingRequest;
use App\Models\Wallet;
use App\Models\WalletMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class PoolFunding extends Component
{
    use WithFileUploads, WithoutUrlPagination, WithPagination;

    public $amount;

    public $reference;

    public $description;

    public $attachment;

    public function submit(): void
    {
        abort_unless(auth()->user()?->role === 'checker', 403);

        $validated = $this->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
            'reference' => ['required', 'string', 'max:100', Rule::unique('pool_funding_requests')->where('company_id', auth()->user()->company_id)],
            'description' => ['required', 'string', 'max:2000'],
            'attachment' => RequestAttachment::rules(),
        ]);

        try {
            RequestAttachment::save($this->attachment, function (?string $path) use ($validated): void {
                PoolFundingRequest::create([
                    'company_id' => auth()->user()->company_id,
                    'amount' => $validated['amount'],
                    'reference' => $validated['reference'],
                    'description' => $validated['description'],
                    'requested_by' => auth()->id(),
                    'attachment_path' => $path,
                ]);
            });
        } catch (QueryException $exception) {
            if (PoolFundingRequest::query()->where('company_id', auth()->user()->company_id)->where('reference', $validated['reference'])->exists()) {
                throw ValidationException::withMessages(['reference' => 'This external reference has already been used.']);
            }

            throw $exception;
        }

        $this->reset('amount', 'reference', 'description', 'attachment');
        session()->flash('pool_funding_success', 'Funding request submitted for admin review.');
    }

    public function decide(int $id, string $decision): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw ValidationException::withMessages(['decision' => 'Choose approve or reject.']);
        }

        DB::transaction(function () use ($id, $decision): void {
            $request = PoolFundingRequest::query()->where('company_id', auth()->user()->company_id)->lockForUpdate()->find($id);
            abort_unless($request, 404);
            if ($request->requested_by === auth()->id()) {
                abort(403);
            }
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'This funding request is no longer pending.']);
            }

            if ($decision === 'approve') {
                $wallet = Wallet::query()->where('company_id', $request->company_id)->where('system_key', Wallet::SYSTEM_POOL_KEY)->lockForUpdate()->first();
                if (! $wallet) {
                    throw ValidationException::withMessages(['decision' => 'The system pool wallet is missing. Contact an administrator.']);
                }
                if (! $wallet->canAddToWallet($request->amount)) {
                    throw ValidationException::withMessages(['decision' => 'The system pool balance would exceed its limit.']);
                }

                $wallet->addToWallet($request->amount);
                $wallet->save();
                WalletMovement::create([
                    'wallet_id' => $wallet->id,
                    'pool_funding_request_id' => $request->id,
                    'recorded_by' => auth()->id(),
                    'direction' => 'credit',
                    'amount' => $request->amount,
                    'balance_after' => $wallet->balance,
                ]);
            }

            $request->status = $decision === 'approve' ? 'approved' : 'rejected';
            $request->decided_by = auth()->id();
            $request->decided_at = now();
            $request->save();
        }, 3);

        $this->resetValidation('decision');
        $this->dispatch('update-total-frontend');
        session()->flash('pool_funding_success', 'Funding request reviewed.');
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->isChecker(), 403);

        return view('livewire.admin.pool-funding', [
            'fundingRequests' => PoolFundingRequest::query()
                ->where('company_id', auth()->user()->company_id)
                ->with(['requester', 'reviewer'])
                ->latest('id')
                ->paginate(20),
        ]);
    }
}
