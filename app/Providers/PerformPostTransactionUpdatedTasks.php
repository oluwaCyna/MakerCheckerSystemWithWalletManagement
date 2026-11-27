<?php

namespace App\Providers;

use App\Models\Transaction;
use App\Models\TransactionActivity;
use App\Models\Wallet;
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

            if (! $transaction->isPending()) {
                throw ValidationException::withMessages([
                    'transaction' => 'This transaction is no longer pending.',
                ]);
            }

            if ($event->status === 'approved') {
                $this->applyApprovedBalances($transaction);
            }

            $transaction->status = $event->status;
            $transaction->save();

            $amount = number_format((float) $transaction->amount, 2);
            $name = $transaction->user->name;

            TransactionActivity::create([
                'transaction_id' => $transaction->id,
                'activity' => "$name $transaction->type transaction of NGN $amount was {$event->status}",
            ]);

            return $transaction;
        }, 3);

        if ($event->status === 'approved') {
            $transaction->user->notify(new TransactionApproved($transaction));
        } else {
            $transaction->user->notify(new TransactionRejected($transaction));
        }
    }

    private function applyApprovedBalances(Transaction $transaction): void
    {
        $userWallet = Wallet::query()
            ->where('user_id', $transaction->user_id)
            ->lockForUpdate()
            ->firstOrFail();
        $systemWallet = Wallet::query()
            ->where('system_key', Wallet::SYSTEM_POOL_KEY)
            ->lockForUpdate()
            ->firstOrFail();

        if ($transaction->type === 'deposit') {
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
    }
}
