<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.css" rel="stylesheet">
    @livewireStyles

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
</head>

<body class="font-sans antialiased">
    <div class="min-h-screen bg-slate-50">
        @include('layouts.navigation')

        <!-- Page Heading -->
        @if (isset($header))
            <header class="border-b border-slate-200/70 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endif

        <!-- Page Content -->
        <main>
            {{ $slot }}
        </main>
    </div>

    <div class="fixed right-4 top-4 z-50 w-[calc(100%-2rem)] max-w-sm">
        @if (session('success'))
            <x-alert type="success" message="{{ session('success') }}" />
        @elseif(session('error'))
            <x-alert type="error" message="{{ session('error') }}" />
        @elseif(session('errors'))
            @foreach (session('errors') as $error)
                <x-alert type="error" message="{{ $error }}" />
            @endforeach
        @elseif($errors->any())
            @foreach ($errors->all() as $error)
                <x-alert type="error" message="{{ $error }}" />
            @endforeach
        @endif
    </div>

    @livewireScripts
</body>

</html>
