<div>
    @if (session('transaction_notification_error'))
        <p class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-700" role="alert">{{ session('transaction_notification_error') }}</p>
    @endif
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">{{ __('Review queue') }}</p>
            <h2 class="mt-2 section-title">{{ __('Transaction History') }}</h2>
            <p class="section-description">{{ __('Review wallet adjustments and their supporting details.') }}</p>
        </div>
        <div>
            <label for="review-status" class="sr-only">{{ __('Filter requests by status') }}</label>
            <select id="review-status" wire:model.live="status" class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-teal-500 focus:ring-teal-500 sm:w-auto">
                <option value="all">All statuses</option><option value="approved">Approved</option><option value="pending">Pending</option><option value="rejected">Rejected</option>
            </select>
        </div>
    </div>
    <p wire:loading wire:target="status" class="mt-3 text-sm text-slate-500" role="status">{{ __('Updating requests...') }}</p>
    <p class="mt-4 text-xs text-slate-400 sm:hidden">{{ __('Scroll horizontally to see all details and actions.') }}</p>
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100">
        <table class="data-table min-w-[760px]">
            <thead><tr><th scope="col">Name</th><th scope="col">Type &amp; Desc.</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($transactions as $item)
                    <tr wire:key="review-transaction-{{ $item->id }}">
                        <td><div class="font-semibold text-slate-900">{{ ucwords($item->user->name) }}</div><div class="mt-1 text-xs">{{ strtolower($item->user->email) }}</div></td>
                        <td>
                            <div class="font-semibold text-slate-900">{{ $item->type_label }}</div>
                            <div class="mt-1">{{ strtolower($item->description) }}</div>
                            @if ($item->reference)<div class="mt-1 text-xs">Reference: {{ $item->reference }}</div>@endif
                            @if ($item->attachment_path)<a class="mt-1 inline-block font-semibold text-teal-700 underline" href="{{ route('transactions.attachment', $item) }}" target="_blank" rel="noopener">{{ __('View attachment') }}</a>@endif
                        </td>
                        <td class="whitespace-nowrap font-semibold">{{ $item->formatted_amount }}</td>
                        <td><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold @if ($item->status === 'approved') bg-emerald-50 text-emerald-700 @elseif ($item->status === 'pending') bg-amber-50 text-amber-700 @else bg-red-50 text-red-700 @endif">{{ ucfirst($item->status) }}</span></td>
                        <td class="whitespace-nowrap">
                            @if ($item->isPending())
                                <div class="flex gap-3">
                                    @if (in_array($item->type, ['wallet_credit', 'wallet_debit'], true))
                                        <button type="button" class="font-semibold text-teal-700 hover:text-teal-900" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-action')" wire:click="approve({{ $item->id }})">Approve</button>
                                    @endif
                                    <button type="button" class="font-semibold text-red-700 hover:text-red-900" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-action')" wire:click="reject({{ $item->id }})">Reject</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">{{ __('No Transaction Yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
    <x-modal name="confirm-user-action" focusable>
        <div class="p-6 sm:p-8">
            <p class="eyebrow">{{ __('Confirm decision') }}</p>
            <h2 class="mt-2 text-xl font-semibold text-slate-900">{{ "Are you sure you want to $action this transaction?" }}</h2>
            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert" aria-live="assertive">
                    <ul class="flex list-disc flex-col gap-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="mt-6 flex justify-end gap-3" wire:loading.class="hidden" wire:target="approve, reject">
                <x-secondary-button id="close-transaction-modal" x-on:click="$dispatch('close')" wire:click="resetUserAction">{{ __('No') }}</x-secondary-button>
                @script
                    <script>$wire.on('close-transaction-modal', () => { document.querySelector('#close-transaction-modal').click() });</script>
                @endscript
                <x-primary-button wire:click="confirmUserAction" wire:loading.attr="disabled" wire:target="confirmUserAction">
                    <span wire:loading wire:target="confirmUserAction">{{ __('Saving...') }}</span><span wire:loading.remove wire:target="confirmUserAction">{{ __('Yes') }}</span>
                </x-primary-button>
            </div>
        </div>
    </x-modal>
</div>
