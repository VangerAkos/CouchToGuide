<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ededce">
    <meta name="robots" content="noindex">

    <title>{{ isset($title) ? $title.' — ' : '' }}Guide workspace — CouchToGuide</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream-canvas font-sans text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-cream-canvas">
        Skip to content
    </a>

    <div class="flex min-h-screen">
        @include('guide.partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            @include('guide.partials.topbar')

            <main id="main" class="flex-1 px-5 pb-16 pt-8 sm:px-8 lg:pt-10">
                <div class="mx-auto w-full max-w-[900px]">
                    @if (session('status'))
                        <div class="mb-6 border border-ink-border bg-cream-1 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-6 border border-red-800/40 bg-cream-4 px-4 py-3 text-sm" role="alert">
                            @foreach ($errors->all() as $message)
                                <p>{{ $message }}</p>
                            @endforeach
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <div data-guide-toast hidden role="status" aria-live="polite" class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-ink px-5 py-2.5 text-sm text-cream-canvas shadow-lg"></div>
</body>
</html>
