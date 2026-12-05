@extends('layouts.auth', ['title' => 'Reset password'])

@section('auth-content')
    <p class="eyebrow">Almost there</p>
    <h1 class="mt-2 text-3xl font-light">Reset password</h1>
    <p class="mt-2 text-sm text-ink/75">Choose a new password for your account.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.field
            name="email"
            type="email"
            label="Email"
            placeholder="you@example.com"
            autocomplete="email"
            inputmode="email"
            :value="$email"
            required
            autofocus
        />

        <x-form.field
            name="password"
            type="password"
            label="New password"
            placeholder="••••••••"
            autocomplete="new-password"
            hint="At least 8 characters, with upper and lower case letters, a number and a symbol. Passwords found in known data breaches are not allowed."
            required
        />

        <x-form.field
            name="password_confirmation"
            type="password"
            label="Confirm password"
            placeholder="••••••••"
            autocomplete="new-password"
            required
        />

        <div class="pt-2">
            <x-ui.button type="submit" size="lg" class="w-full">Reset password</x-ui.button>
        </div>
    </form>
@endsection
