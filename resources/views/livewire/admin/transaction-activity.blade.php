<div>
    <p class="eyebrow">{{ __('Activity') }}</p>
    <h2 class="mt-2 section-title">{{ __('Recent Transaction Activities') }}</h2>
    <p class="section-description">{{ __('A record of requests and decisions across the workspace.') }}</p>
    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
        <table class="data-table min-w-[560px]">
            <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">Activity</th></tr></thead>
            <tbody>
                @forelse ($transactionActivity as $item)
                    <tr wire:key="activity-{{ $item->id }}">
                        <td class="whitespace-nowrap"><div class="font-semibold text-slate-900">{{ $item->formatted_date }}</div><div class="mt-1 text-xs">{{ $item->formatted_time }}</div></td>
                        <td>{{ ucfirst($item->activity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-center">{{ __('No Transaction Activity Yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactionActivity->links() }}</div>
</div>
