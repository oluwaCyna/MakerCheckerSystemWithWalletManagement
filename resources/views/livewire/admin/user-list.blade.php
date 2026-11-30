<div class="mt-8 border-t border-slate-100 pt-6">
    <h2 class="section-title">{{ __('User List') }}</h2>
    <p class="section-description">{{ __('Manage who can review requests.') }}</p>
    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100">
        <table class="data-table min-w-[560px]">
            <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($users as $item)
                    <tr wire:key="user-{{ $item->id }}">
                        <td><div class="font-semibold text-slate-900">{{ ucwords($item->name) }}</div><div class="mt-1 text-xs">{{ strtolower($item->email) }}</div></td>
                        <td>{{ ucfirst($item->role) }}</td>
                        <td>
                            @if (!$item->isChecker())
                                <button type="button" class="font-semibold text-teal-700 hover:text-teal-900" x-on:click.prevent="$dispatch('open-modal', 'confirm-checker-action')" wire:click="approve({{ $item->id }})">Make checker</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center">{{ __('No Users Yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
    <x-modal name="confirm-checker-action" focusable>
        <div class="p-6 sm:p-8">
            <p class="eyebrow">{{ __('Confirm role change') }}</p>
            <h2 class="mt-2 text-xl font-semibold text-slate-900">{{ __('Are you sure you want to make this user a checker?') }}</h2>
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-700" role="alert">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="mt-6 flex justify-end gap-3" wire:loading.class="hidden" wire:target="approve, reject">
                <x-secondary-button id="close-user-modal" x-on:click="$dispatch('close')" wire:click="resetUserAction">{{ __('No') }}</x-secondary-button>
                @script
                    <script>$wire.on('close-user-modal', () => { document.querySelector('#close-user-modal').click() });</script>
                @endscript
                <x-primary-button wire:click="confirmUserAction" wire:loading.attr="disabled" wire:target="confirmUserAction">
                    <span wire:loading wire:target="confirmUserAction">{{ __('Saving...') }}</span><span wire:loading.remove wire:target="confirmUserAction">{{ __('Yes') }}</span>
                </x-primary-button>
            </div>
        </div>
    </x-modal>
</div>
