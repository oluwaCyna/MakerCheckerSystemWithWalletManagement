<div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">{{ __('Your requests') }}</p>
            <h2 class="mt-2 section-title">{{ __('Transaction History') }}</h2>
            <p class="section-description">{{ __('Follow the status of your wallet adjustments.') }}</p>
        </div>
        <div>
            <label for="maker-status" class="sr-only">{{ __('Filter requests by status') }}</label>
            <select id="maker-status" wire:model.live="status" class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-teal-500 focus:ring-teal-500 sm:w-auto">
                <option value="all">All statuses</option><option value="approved">Approved</option><option value="pending">Pending</option><option value="rejected">Rejected</option>
            </select>
        </div>
    </div>
    <p wire:loading wire:target="status" class="mt-3 text-sm text-slate-500" role="status">{{ __('Updating requests...') }}</p>
    <p class="mt-4 text-xs text-slate-400 sm:hidden">{{ __('Scroll horizontally to see all details.') }}</p>
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100">
        <table class="data-table min-w-[580px]">
            <thead><tr><th scope="col">Type &amp; Desc.</th><th scope="col">Amount</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($transactions as $item)
                    <tr wire:key="maker-transaction-{{ $item->id }}">
                        <td>
                            <div class="font-semibold text-slate-900">{{ $item->type_label }}</div>
                            @if ($item->reference)<div class="mt-1 text-xs text-slate-500">Reference: {{ $item->reference }}</div>@endif
                            <div class="mt-1">{{ strtolower($item->description) }}</div>
                            @if ($item->attachment_path)<a class="mt-1 inline-block font-semibold text-teal-700 underline" href="{{ route('transactions.attachment', $item) }}" target="_blank" rel="noopener">{{ __('View attachment') }}</a>@endif
                        </td>
                        <td class="whitespace-nowrap font-semibold">{{ $item->formatted_amount }}</td>
                        <td><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold @if ($item->status === 'approved') bg-emerald-50 text-emerald-700 @elseif ($item->status === 'pending') bg-amber-50 text-amber-700 @else bg-red-50 text-red-700 @endif">{{ ucfirst($item->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center">{{ __('No Transaction Yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
</div>
