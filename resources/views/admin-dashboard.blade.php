<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow break-words">{{ Auth::user()->company->name }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Review Dashboard') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Review requests and keep your operations moving.') }}</p>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="surface-card p-6">
                <p class="text-sm font-medium text-slate-500">{{ __('Total Users') }}</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $total_users }}</p>
                <p class="mt-2 text-sm text-slate-500">{{ __('People in the workspace') }}</p>
            </div>
            <div class="surface-card p-6">
                <p class="text-sm font-medium text-slate-500">{{ __('Total Transactions') }}</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $total_transactions }}</p>
                <p class="mt-2 text-sm text-slate-500">{{ __('Requests across all statuses') }}</p>
            </div>
            <livewire:admin.balance />
        </div>

        <div class="mt-6 flex flex-col gap-6">
            <section class="surface-card p-6 sm:p-8"><livewire:admin.transaction-history /></section>
            <section class="surface-card p-6 sm:p-8"><livewire:admin.pool-funding /></section>
            <section class="surface-card p-6 sm:p-8"><livewire:admin.transaction-activity /></section>

            <section class="surface-card p-6 sm:p-8">
                    <p class="eyebrow">{{ __('Team') }}</p>
                    <h2 class="mt-2 section-title">{{ __('Create team member') }}</h2>
                    <p class="section-description">{{ __('Send a password setup link to a new team member.') }}</p>
                    <form method="POST" action="{{ route('admin.users.create') }}" class="mt-6 grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        @csrf
                        <div class="lg:col-span-2">
                            <x-input-label for="name" :value="__('Name')" />
                            <x-text-input id="name" class="mt-2 block w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                        <div class="lg:col-span-2">
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autocomplete="email" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div class="lg:col-span-2">
                            <x-input-label for="role" :value="__('Role')" />
                            <select id="role" name="role" class="mt-2 block w-full rounded-xl border-slate-200" required>
                                <option value="maker" @selected(old('role') === 'maker')>{{ __('Maker') }}</option>
                                @if (Auth::user()->isAdmin())
                                    <option value="checker" @selected(old('role') === 'checker')>{{ __('Checker') }}</option>
                                @endif
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>
                        <div><x-primary-button>{{ __('Create team member') }}</x-primary-button></div>
                    </form>
                    @if (Auth::user()->isAdmin())
                        <livewire:admin.user-list />
                    @endif
            </section>
        </div>
    </div>
</x-app-layout>
