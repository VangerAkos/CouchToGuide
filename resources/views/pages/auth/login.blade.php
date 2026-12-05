@extends('layouts.auth', ['title' => 'Log in'])

@section('auth-content')
    <p class="eyebrow">Welcome back</p>
    <h1 class="mt-2 text-3xl font-light">Log in</h1>
    <p class="mt-2 text-sm text-ink/75">Sign in to manage upcoming in-person meetups and saved guides.</p>

    @if (session('status'))
        <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <x-form.field
            name="email"
            type="email"
            label="Email"
            placeholder="you@example.com"
            autocomplete="email"
            inputmode="email"
            required
            autofocus
        />

        <x-form.field
            name="password"
            type="password"
            label="Password"
            placeholder="••••••••"
            autocomplete="current-password"
            required
        >
            <x-slot:label-action>
                <a href="{{ route('password.request') }}" class="text-xs text-ink/75 hover:text-ink hover:underline">Forgot password?</a>
            </x-slot:label-action>
        </x-form.field>

        <x-form.checkbox name="remember" label="Keep me logged in" />

        <div class="space-y-3 pt-2">
            <x-ui.button type="submit" size="lg" class="w-full">Log in</x-ui.button>
            <x-ui.button :href="url('/auth/google/redirect')" variant="outline" size="lg" class="w-full">Continue with Google</x-ui.button>
        </div>
    </form>

    <p class="mt-6 border-t border-ink-border pt-5 text-center text-sm text-ink/75">
        New to CouchToGuide?
        <a href="{{ route('register') }}" class="font-medium text-ink hover:underline">Sign up</a>
    </p>
@endsection
