<div>
    <p class="eyebrow">{{ __('Funding') }}</p>
    <h2 class="mt-2 section-title">{{ __('System Pool Funding') }}</h2>
    <p class="section-description">{{ __('Record funds already received externally. An administrator must verify and approve each request; this does not transfer money.') }}</p>

    @if (session('pool_funding_success'))
        <p class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('pool_funding_success') }}</p>
    @endif
    @error('decision')
        <p class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    @if (auth()->user()->role === 'checker')
        <form wire:submit="submit" class="mt-6 grid gap-4 rounded-2xl bg-slate-50 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <x-input-label for="funding-amount" :value="__('Amount')" />
                <x-text-input id="funding-amount" type="number" step="0.01" min="0.01" wire:model="amount" class="mt-2 block w-full" placeholder="0.00" required />
                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="funding-reference" :value="__('External payment reference')" />
                <x-text-input id="funding-reference" type="text" wire:model="reference" class="mt-2 block w-full" required />
                <x-input-error :messages="$errors->get('reference')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="funding-description" :value="__('Evidence or notes')" />
                <x-text-input id="funding-description" type="text" wire:model="description" class="mt-2 block w-full" required />
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="funding-attachment" :value="__('Supporting attachment (optional)')" />
                <input id="funding-attachment" type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" class="mt-2 block w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold file:text-slate-700" />
                <p class="mt-2 text-xs text-slate-500">{{ __('PDF or image, up to 5 MB.') }}</p>
                <p wire:loading wire:target="attachment" class="mt-2 text-sm text-teal-700" role="status">{{ __('Uploading attachment...') }}</p>
                <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-primary-button wire:loading.attr="disabled" wire:target="submit,attachment">
                    <span wire:loading.remove wire:target="submit">{{ __('Submit funding request') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Submitting...') }}</span>
                </x-primary-button>
            </div>
        </form>
    @endif

    <p class="mt-6 text-sm font-semibold text-slate-900">{{ __('Funding requests') }}</p>
    <p class="mt-1 text-xs text-slate-400 sm:hidden">{{ __('Scroll horizontally to see all details and actions.') }}</p>
    <div class="mt-3 overflow-x-auto rounded-xl border border-slate-100">
        <table class="data-table min-w-[900px]">
            <thead><tr><th scope="col">Reference</th><th scope="col">Amount</th><th scope="col">Requested by</th><th scope="col">Notes</th><th scope="col">Status</th><th scope="col">Reviewed by</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($fundingRequests as $request)
                    <tr wire:key="funding-{{ $request->id }}">
                        <td class="font-semibold text-slate-900">{{ $request->reference }}</td>
                        <td class="whitespace-nowrap font-semibold">{{ number_format((float) $request->amount, 2) }}</td>
                        <td>{{ $request->requester->name }}</td>
                        <td>{{ $request->description }}
                            @if ($request->attachment_path)<a class="mt-1 block font-semibold text-teal-700 underline" href="{{ route('pool-funding.attachment', $request) }}" target="_blank" rel="noopener">{{ __('View attachment') }}</a>@endif
                        </td>
                        <td><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold @if ($request->status === 'approved') bg-emerald-50 text-emerald-700 @elseif ($request->status === 'pending') bg-amber-50 text-amber-700 @else bg-red-50 text-red-700 @endif">{{ ucfirst($request->status) }}</span></td>
                        <td>{{ $request->reviewer?->name ?? '-' }}</td>
                        <td>
                            @if (auth()->user()->isAdmin() && $request->status === 'pending')
                                <div class="flex gap-3">
                                    <button type="button" class="font-semibold text-teal-700 hover:text-teal-900 disabled:opacity-50" wire:click="decide({{ $request->id }}, 'approve')" wire:loading.attr="disabled">{{ __('Approve') }}</button>
                                    <button type="button" class="font-semibold text-red-700 hover:text-red-900 disabled:opacity-50" wire:click="decide({{ $request->id }}, 'reject')" wire:loading.attr="disabled">{{ __('Reject') }}</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-center" colspan="7">{{ __('No funding requests yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $fundingRequests->links() }}</div>
</div>
