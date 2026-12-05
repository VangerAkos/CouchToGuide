<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ededce">

    <title>{{ isset($title) ? $title.' — CouchToGuide' : 'CouchToGuide — In-Person Local Tour Guides in the Balkans' }}</title>
    <meta name="description" content="{{ $description ?? 'Book verified in-person local tour guides for cities, events, and iconic venues across the Balkans. No virtual tours—real people, real places.' }}">
    <meta property="og:title" content="{{ $title ?? 'CouchToGuide — In-Person Local Tour Guides in the Balkans' }}">
    <meta property="og:description" content="{{ $description ?? 'Book verified in-person local tour guides for cities, events, and iconic venues across the Balkans.' }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream-canvas font-sans text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:text-cream-canvas">
        Skip to content
    </a>

    @include('partials.header')

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
</body>
</html>
