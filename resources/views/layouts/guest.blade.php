<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'MakerChecker') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-slate-50 lg:grid lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-slate-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-teal-500/20 blur-3xl"></div>
            <a href="{{ url('/') }}" class="relative flex items-center gap-3 text-lg font-bold">
                <x-application-logo class="h-10 w-10 text-teal-500" />
                <span>MakerChecker</span>
            </a>
            <div class="relative max-w-lg">
                <span class="text-xs font-bold uppercase tracking-widest text-teal-300">Company approvals, made clearer</span>
                <h1 class="mt-5 text-5xl font-semibold leading-tight tracking-tight">Good decisions are made together.</h1>
                <p class="mt-6 text-lg leading-8 text-slate-300">Bring your team, wallet adjustments, and independent reviews together in your company workspace.</p>
            </div>
            <p class="relative text-sm text-slate-400">Built for accountable internal operations.</p>
        </aside>
        <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <a href="{{ url('/') }}" class="mb-8 flex items-center gap-3 lg:hidden">
                    <x-application-logo class="h-10 w-10 text-teal-700" />
                    <span class="text-lg font-bold tracking-tight text-slate-900">MakerChecker</span>
                </a>
                <div class="surface-card p-6 sm:p-9">
                    <p class="eyebrow">Operations workspace</p>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        @if (request()->routeIs('register')) {{ __('Create your company workspace') }}
                        @elseif (request()->routeIs('password.request')) {{ __('Reset your password') }}
                        @elseif (request()->routeIs('password.reset')) {{ __('Choose a new password') }}
                        @elseif (request()->routeIs('verification.notice')) {{ __('Verify your email') }}
                        @elseif (request()->routeIs('password.confirm')) {{ __('Confirm your password') }}
                        @else {{ __('Welcome back') }} @endif
                    </h2>
                    @if (request()->routeIs('register'))
                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('Create a workspace for your company. You will be its administrator and can invite makers and checkers.') }}</p>
                    @elseif (request()->routeIs('login'))
                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('Sign in to your company workspace. Invited team members should first use their password setup link.') }}</p>
                    @elseif (request()->routeIs('password.reset'))
                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('Choose a password for your account using the link you received.') }}</p>
                    @endif
                    <div class="mt-7">{{ $slot }}</div>
                </div>
                @if (request()->routeIs('login'))
                    <p class="mt-6 text-center text-sm text-slate-500">New company? <a href="{{ route('register') }}" class="font-semibold text-teal-700 hover:text-teal-900">Create a workspace</a></p>
                @endif
            </div>
        </main>
    </div>
</body>
</html>
