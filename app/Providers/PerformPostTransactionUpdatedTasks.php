<?php

namespace App\Providers;

use App\Models\Transaction;
use App\Models\TransactionActivity;
use App\Models\Wallet;
use App\Models\WalletMovement;
use App\Notifications\TransactionApproved;
use App\Notifications\TransactionRejected;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerformPostTransactionUpdatedTasks
{
    public function handle(TransactionUpdated $event): void
    {
        if (! in_array($event->status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Choose approve or reject.',
            ]);
        }

        $transaction = DB::transaction(function () use ($event): Transaction {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($event->transaction->id);

            abort_unless($event->actor->can('update', $transaction), 403);

            if (! $transaction->isPending()) {
                throw ValidationException::withMessages([
                    'transaction' => 'This transaction is no longer pending.',
                ]);
            }

            if ($event->status === 'approved') {
                $this->applyApprovedBalances($transaction, $event->actor->id);
            }

            $transaction->status = $event->status;
            $transaction->decided_by = $event->actor->id;
            $transaction->decided_at = now();
            $transaction->save();

            $amount = number_format((float) $transaction->amount, 2);
            $name = $transaction->user->name;

            TransactionActivity::create([
                'transaction_id' => $transaction->id,
                'activity' => "$name {$transaction->type_label} request of NGN $amount was {$event->status}",
            ]);

            return $transaction;
        }, 3);

        try {
            if ($event->status === 'approved') {
                $transaction->user->notify(new TransactionApproved($transaction));
            } else {
                $transaction->user->notify(new TransactionRejected($transaction));
            }
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('transaction_notification_error', 'The decision was saved, but the notification could not be sent.');
        }
    }

    private function applyApprovedBalances(Transaction $transaction, int $actorId): void
    {
        if (! in_array($transaction->type, ['wallet_credit', 'wallet_debit'], true)) {
            throw ValidationException::withMessages([
                'transaction' => 'Legacy requests cannot be approved. Create a new wallet adjustment request.',
            ]);
        }

        $userWallet = Wallet::query()
            ->where('user_id', $transaction->user_id)
            ->where('company_id', $transaction->user->company_id)
            ->lockForUpdate()
            ->first();
        $systemWallet = Wallet::query()
            ->where('company_id', $transaction->user->company_id)
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->lockForUpdate()
            ->first();

        if (! $userWallet || ! $systemWallet) {
            throw ValidationException::withMessages([
                'transaction' => 'A required wallet is missing. Contact an administrator.',
            ]);
        }

        if ($transaction->type === 'wallet_credit') {
            if (! $systemWallet->hasSufficientBalance($transaction->amount)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The system pool has insufficient funds.',
                ]);
            }

            if (! $userWallet->canAddToWallet($transaction->amount)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The user wallet balance would exceed its limit.',
                ]);
            }

            $systemWallet->reduceFromWallet($transaction->amount);
            $userWallet->addToWallet($transaction->amount);
        } else {
            if (! $userWallet->hasSufficientBalance($transaction->amount)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The user wallet has insufficient funds.',
                ]);
            }

            if (! $systemWallet->canAddToWallet($transaction->amount)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The system pool balance would exceed its limit.',
                ]);
            }

            $userWallet->reduceFromWallet($transaction->amount);
            $systemWallet->addToWallet($transaction->amount);
        }

        $userWallet->save();
        $systemWallet->save();

        foreach ([
            [$userWallet, $transaction->type === 'wallet_credit' ? 'credit' : 'debit'],
            [$systemWallet, $transaction->type === 'wallet_credit' ? 'debit' : 'credit'],
        ] as [$wallet, $direction]) {
            WalletMovement::create([
                'wallet_id' => $wallet->id,
                'transaction_id' => $transaction->id,
                'recorded_by' => $actorId,
                'direction' => $direction,
                'amount' => $transaction->amount,
                'balance_after' => $wallet->balance,
            ]);
        }
    }
}
