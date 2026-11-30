<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'MakerChecker') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-slate-50">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-6 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10 text-teal-700" />
                <span class="text-lg font-bold tracking-tight text-slate-900">MakerChecker</span>
            </a>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ Auth::user()->isChecker() ? route('admin.dashboard') : route('user.dashboard') }}" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="whitespace-nowrap px-2 py-2 text-sm font-semibold text-slate-700 hover:text-teal-700">Log in</a>
                    <a href="{{ route('register') }}" class="whitespace-nowrap rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Get started</a>
                @endauth
            </div>
        </nav>
        <main class="mx-auto max-w-7xl px-4 pb-20 pt-10 sm:px-6 sm:pt-20 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-teal-800">
                        <span class="h-2 w-2 rounded-full bg-teal-500"></span> Company approvals, made clearer
                    </span>
                    <h1 class="mt-6 text-4xl font-bold leading-tight tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">Better decisions start with <span class="text-teal-700">a second look.</span></h1>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">Give your company its own workspace for wallet adjustments, supporting evidence, and independent reviews.</p>
                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        @auth
                            <a href="{{ Auth::user()->isChecker() ? route('admin.dashboard') : route('user.dashboard') }}" class="inline-flex rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">Open workspace <span class="ml-3" aria-hidden="true">&rarr;</span></a>
                        @else
                            <a href="{{ route('register') }}" class="inline-flex rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">Create a company workspace <span class="ml-3" aria-hidden="true">&rarr;</span></a>
                            <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-teal-700">Already have an account? Log in</a>
                        @endauth
                    </div>
                </div>
                <div class="relative rounded-3xl bg-slate-900 p-6 text-white shadow-2xl shadow-slate-900/20 sm:p-9">
                    <div class="absolute right-8 top-8 h-24 w-24 rounded-full bg-teal-400/20 blur-2xl"></div>
                    <p class="text-xs font-bold uppercase tracking-widest text-teal-300">A simple, thoughtful workflow</p>
                    <h2 class="mt-3 text-2xl font-semibold">From request to review</h2>
                    <div class="mt-8 flex flex-col gap-4">
                        <div class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-5"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-400/20 font-bold text-teal-300">1</span><div><h3 class="font-semibold">Create a company workspace</h3><p class="mt-1 text-sm leading-6 text-slate-300">Register as an administrator and invite your makers and checkers.</p></div></div>
                        <div class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-5"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-400/20 font-bold text-teal-300">2</span><div><h3 class="font-semibold">Make a request</h3><p class="mt-1 text-sm leading-6 text-slate-300">Makers request wallet credits or debits with a reference, reason, and optional attachment.</p></div></div>
                        <div class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-5"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-400/20 font-bold text-teal-300">3</span><div><h3 class="font-semibold">Review independently</h3><p class="mt-1 text-sm leading-6 text-slate-300">A different checker or administrator decides, with approved adjustments recorded against your company pool.</p></div></div>
                    </div>
                </div>
            </div>
            <p class="mt-16 border-t border-slate-200 pt-6 text-sm text-slate-500">For internal approvals. External payments and receipts must be verified outside the application.</p>
        </main>
    </div>
</body>
</html>
