<nav x-data="{ open: false }" class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-20 items-center justify-between gap-6">
            <div class="flex items-center gap-10">
                <a href="{{ Auth::user()->isChecker() ? route('admin.dashboard') : route('user.dashboard') }}" class="flex items-center gap-3">
                    <x-application-logo class="h-10 w-10 text-teal-700" />
                    <span class="leading-tight">
                        <span class="block text-base font-bold tracking-tight text-slate-900">MakerChecker</span>
                        <span class="block text-xs text-slate-500">Operations workspace</span>
                    </span>
                </a>
                <a href="{{ Auth::user()->isChecker() ? route('admin.dashboard') : route('user.dashboard') }}"
                    class="hidden rounded-lg bg-teal-50 px-4 py-2 text-sm font-semibold text-teal-800 sm:inline-flex">
                    {{ __('Dashboard') }}
                </a>
            </div>

            <div class="hidden items-center gap-3 sm:flex">
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold capitalize text-slate-600">{{ Auth::user()->role }}</span>
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-600">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" /></svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-navigation" aria-label="Toggle navigation"
                class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-teal-600 sm:hidden">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path x-show="!open" stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path x-show="open" x-cloak stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6 6 18" />
                </svg>
            </button>
        </div>
    </div>

    <div id="mobile-navigation" x-show="open" x-cloak x-transition class="border-t border-slate-100 px-4 py-4 sm:hidden">
        <div class="flex flex-col gap-1">
            <x-responsive-nav-link :href="Auth::user()->isChecker() ? route('admin.dashboard') : route('user.dashboard')" :active="request()->routeIs('admin.dashboard', 'user.dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 hover:bg-slate-50">{{ __('Log Out') }}</button>
            </form>
            <div class="mt-2 border-t border-slate-100 px-4 pt-4">
                <p class="text-sm font-semibold text-slate-900">{{ Auth::user()->name }}</p>
                <p class="break-all text-xs text-slate-500">{{ Auth::user()->email }}</p>
            </div>
        </div>
    </div>
</nav>
