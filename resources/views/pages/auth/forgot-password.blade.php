@extends('layouts.auth', ['title' => 'Forgot password'])

@section('auth-content')
    <p class="eyebrow">Account help</p>
    <h1 class="mt-2 text-3xl font-light">Forgot password</h1>
    <p class="mt-2 text-sm text-ink/75">Enter the email you signed up with and we will send you a link to reset your password.</p>

    @if (session('status'))
        <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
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

        <div class="pt-2">
            <x-ui.button type="submit" size="lg" class="w-full">Send reset link</x-ui.button>
        </div>
    </form>

    <p class="mt-6 border-t border-ink-border pt-5 text-center text-sm text-ink/75">
        Remembered your password?
        <a href="{{ route('login') }}" class="font-medium text-ink hover:underline">Log in</a>
    </p>
@endsection
