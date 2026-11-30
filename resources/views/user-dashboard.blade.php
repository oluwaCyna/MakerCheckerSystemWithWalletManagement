<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('User Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 gap-5 my-6 sm:grid-cols-2 lg:grid-cols-4">

                    <div class="col-span-2 p-4 transition-shadow border rounded-lg shadow-sm hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div class="flex flex-col space-y-2">
                                <span class="text-gray-400">Total Transactions</span>
                                <span class="text-4xl font-bold">{{ $total_transactions }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-2 p-4 transition-shadow border rounded-lg shadow-sm hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div class="flex flex-col space-y-2">
                                <span class="text-gray-400">Balance</span>
                                @if ($auth_user->hasWallet())
                                    <span class="text-4xl font-bold">{{ $total_balance }}</span>
                                @else
                                <form method="POST" action="{{ route('wallet.create') }}">
                                    @csrf
                                    <x-primary-button class="ms-4">
                                        {{ __('Create Wallet') }}
                                    </x-primary-button>
                                </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="font-semibold text-xl text-gray-800 leading-tight py-3">
                    {{ __('Request Wallet Adjustment') }}
                </h2>

                <div class="">
                    <form method="POST" action="{{ route('transaction.create') }}" enctype="multipart/form-data">
                        @csrf

                        <!-- Type -->
                        <div>
                            <x-input-label for="type" :value="__('Type')" />
                            <x-select-input id="type" class="block mt-1 w-full" type="text" name="type"
                                :options="[
                                    'wallet_credit' => 'Wallet credit (pool to your wallet)',
                                    'wallet_debit' => 'Wallet debit (your wallet to pool)',
                                ]" :value="old('type')" required autofocus />
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <!-- Amount -->
                        <div class="mt-4">
                            <x-input-label for="amount" :value="__('Amount')" />
                            <x-text-input id="amount" class="block mt-1 w-full" type="number" name="amount"
                                :value="old('amount')" step="0.01" min="0.01" required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="reference" :value="__('Internal reference')" />
                            <x-text-input id="reference" class="block mt-1 w-full" type="text" name="reference"
                                :value="old('reference')" maxlength="100" required />
                            <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                        </div>

                        <!-- Description -->
                        <div class="mt-4">
                            <x-input-label for="description" :value="__('Description')" />

                            <x-text-input id="description" class="block mt-1 w-full" type="text" name="description"
                                :value="old('description')" required />

                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="attachment" :value="__('Supporting attachment (optional)')" />
                            <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" class="block mt-1 w-full text-sm" />
                            <p class="text-sm text-gray-600">{{ __('PDF or image, up to 5 MB.') }}</p>
                            <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-4">

                            <x-primary-button class="ms-4">
                                {{ __('Submit Request') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
        
                <livewire:user.transaction-history />
            </div>
        </div>
    </div>
</x-app-layout>
