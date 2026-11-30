<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow break-words">{{ Auth::user()->company->name }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('User Dashboard') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Create and follow your wallet adjustment requests.') }}</p>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="surface-card p-6">
                <p class="text-sm font-medium text-slate-500">{{ __('Total Transactions') }}</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $total_transactions }}</p>
                <p class="mt-2 text-sm text-slate-500">{{ __('Requests you have submitted') }}</p>
            </div>
            <div class="overflow-hidden rounded-2xl bg-slate-900 p-6 text-white shadow-sm">
                <p class="text-sm font-medium text-slate-300">{{ __('Balance') }}</p>
                @if ($auth_user->hasWallet())
                    <p class="mt-3 text-3xl font-bold tracking-tight">{{ $total_balance }}</p>
                    <p class="mt-2 text-sm text-slate-300">{{ __('Your current wallet balance') }}</p>
                @else
                    <p class="mt-3 text-sm text-slate-300">{{ __('Create your wallet before making a request.') }}</p>
                    <form class="mt-4" method="POST" action="{{ route('wallet.create') }}">
                        @csrf
                        <x-primary-button>{{ __('Create Wallet') }}</x-primary-button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
            <section class="surface-card p-6 sm:p-8 lg:col-span-2" x-data="{ type: @js(old('type', 'wallet_credit')), submitting: false }">
                <p class="eyebrow">{{ __('New request') }}</p>
                <h2 class="mt-2 section-title">{{ __('Request Wallet Adjustment') }}</h2>
                <p class="section-description">{{ __('Provide the details a reviewer needs to make a decision.') }}</p>
                <form method="POST" action="{{ route('transaction.create') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 sm:grid-cols-2" @submit="submitting = true">
                    @csrf
                    <div class="sm:col-span-2">
                        <x-input-label for="type" :value="__('Type')" />
                        <x-select-input id="type" class="mt-2 block w-full" name="type" x-model="type" :options="[
                            'wallet_credit' => 'Wallet credit (pool to your wallet)',
                            'wallet_debit' => 'Wallet debit (your wallet to pool)',
                        ]" :value="old('type', 'wallet_credit')" required />
                        <p class="mt-2 text-sm text-slate-500" x-text="type === 'wallet_credit' ? 'Request funds from the system pool.' : 'Return funds from your wallet to the system pool.'"></p>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="amount" :value="__('Amount')" />
                        <x-text-input id="amount" class="mt-2 block w-full" type="number" name="amount" :value="old('amount')" step="0.01" min="0.01" placeholder="0.00" required />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="reference" :value="__('Internal reference')" />
                        <x-text-input id="reference" class="mt-2 block w-full" type="text" name="reference" :value="old('reference')" maxlength="100" placeholder="e.g. ADJ-001" required />
                        <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="description" :value="__('Description')" />
                        <x-text-input id="description" class="mt-2 block w-full" type="text" name="description" :value="old('description')" placeholder="What is this adjustment for?" required />
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="attachment" :value="__('Supporting attachment (optional)')" />
                        <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold file:text-slate-700" />
                        <p class="mt-2 text-xs text-slate-500">{{ __('PDF or image, up to 5 MB.') }}</p>
                        <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-primary-button x-bind:disabled="submitting"><span x-show="!submitting">{{ __('Submit Request') }}</span><span x-show="submitting" x-cloak>{{ __('Submitting...') }}</span></x-primary-button>
                    </div>
                </form>
            </section>
            <aside class="rounded-2xl border border-teal-100 bg-teal-50 p-6">
                <p class="eyebrow">{{ __('How it works') }}</p>
                <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ __('A little context goes a long way.') }}</h2>
                <ol class="mt-5 flex flex-col gap-5 text-sm leading-6 text-slate-600">
                    <li><span class="font-semibold text-teal-800">01.</span> {{ __('Choose a credit or debit for your wallet.') }}</li>
                    <li><span class="font-semibold text-teal-800">02.</span> {{ __('Add a reference and the reason for your request.') }}</li>
                    <li><span class="font-semibold text-teal-800">03.</span> {{ __('A different reviewer will approve or reject it.') }}</li>
                </ol>
            </aside>
        </div>
        <section class="surface-card mt-6 p-6 sm:p-8">
            <livewire:user.transaction-history />
        </section>
    </div>
</x-app-layout>
