@extends('layouts.auth', ['title' => 'Create account'])

@section('auth-content')
    <p class="eyebrow">Get started</p>
    <h1 class="mt-2 text-3xl font-light">Create account</h1>
    <p class="mt-2 text-sm text-ink/75">Join CouchToGuide to book in-person guides across the Balkans and plan your next meetup.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <x-form.field
            name="name"
            type="text"
            label="Name"
            placeholder="Your name"
            autocomplete="name"
            required
            autofocus
        />

        <x-form.field
            name="email"
            type="email"
            label="Email"
            placeholder="you@example.com"
            autocomplete="email"
            inputmode="email"
            required
        />

        <x-form.field
            name="password"
            type="password"
            label="Password"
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
            <x-ui.button type="submit" size="lg" class="w-full">Create account</x-ui.button>
        </div>
    </form>

    <p class="mt-6 border-t border-ink-border pt-5 text-center text-sm text-ink/75">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-ink hover:underline">Log in</a>
    </p>
    <p class="mt-3 text-center text-sm text-ink/75">
        Want to host tours instead?
        <a href="{{ route('guide.apply') }}" class="font-medium text-ink hover:underline">Apply as a guide</a>
    </p>
@endsection
