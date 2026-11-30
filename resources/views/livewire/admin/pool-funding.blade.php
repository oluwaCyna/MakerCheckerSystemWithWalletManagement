<div class="my-6">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('System Pool Funding') }}</h2>
    <p class="mt-2 text-sm text-gray-600">
        {{ __('Record funds already received externally. An administrator must verify and approve each request; this does not transfer money.') }}
    </p>

    @if (session('pool_funding_success'))
        <p class="mt-4 text-sm text-green-700" role="status">{{ session('pool_funding_success') }}</p>
    @endif
    @error('decision')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    @if (auth()->user()->role === 'checker')
        <form wire:submit="submit" class="mt-4 flex flex-col gap-4">
            <div>
                <x-input-label for="funding-amount" :value="__('Amount')" />
                <x-text-input id="funding-amount" type="number" step="0.01" min="0.01" wire:model="amount" class="block w-full" required />
                <x-input-error :messages="$errors->get('amount')" />
            </div>
            <div>
                <x-input-label for="funding-reference" :value="__('External payment reference')" />
                <x-text-input id="funding-reference" type="text" wire:model="reference" class="block w-full" required />
                <x-input-error :messages="$errors->get('reference')" />
            </div>
            <div>
                <x-input-label for="funding-description" :value="__('Evidence or notes')" />
                <x-text-input id="funding-description" type="text" wire:model="description" class="block w-full" required />
                <x-input-error :messages="$errors->get('description')" />
            </div>
            <div>
                <x-input-label for="funding-attachment" :value="__('Supporting attachment (optional)')" />
                <input id="funding-attachment" type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" class="block w-full text-sm" />
                <p class="text-sm text-gray-600">{{ __('PDF or image, up to 5 MB.') }}</p>
                <p wire:loading wire:target="attachment" class="text-sm text-gray-600">{{ __('Uploading attachment...') }}</p>
                <x-input-error :messages="$errors->get('attachment')" />
            </div>
            <div><x-primary-button wire:loading.attr="disabled" wire:target="submit,attachment">{{ __('Submit funding request') }}</x-primary-button></div>
        </form>
    @endif

    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead><tr class="text-left"><th class="p-3">Reference</th><th class="p-3">Amount</th><th class="p-3">Requested by</th><th class="p-3">Notes</th><th class="p-3">Status</th><th class="p-3">Reviewed by</th><th class="p-3">Action</th></tr></thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($fundingRequests as $request)
                    <tr wire:key="funding-{{ $request->id }}">
                        <td class="p-3">{{ $request->reference }}</td>
                        <td class="p-3">{{ number_format((float) $request->amount, 2) }}</td>
                        <td class="p-3">{{ $request->requester->name }}</td>
                        <td class="p-3">
                            {{ $request->description }}
                            @if ($request->attachment_path)
                                <a class="block text-indigo-700 underline" href="{{ route('pool-funding.attachment', $request) }}" target="_blank" rel="noopener">{{ __('View attachment') }}</a>
                            @endif
                        </td>
                        <td class="p-3">{{ ucfirst($request->status) }}</td>
                        <td class="p-3">{{ $request->reviewer?->name ?? '-' }}</td>
                        <td class="p-3">
                            @if (auth()->user()->isAdmin() && $request->status === 'pending')
                                <button type="button" class="text-green-900" wire:click="decide({{ $request->id }}, 'approve')" wire:loading.attr="disabled">{{ __('Approve') }}</button>
                                <button type="button" class="text-red-900" wire:click="decide({{ $request->id }}, 'reject')" wire:loading.attr="disabled">{{ __('Reject') }}</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="p-3" colspan="7">{{ __('No funding requests yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $fundingRequests->links() }}</div>
    </div>
</div>
