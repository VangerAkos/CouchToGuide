@extends('layouts.auth', ['title' => 'Sign up'])

@section('auth-content')
    <p class="eyebrow">Create account</p>
    <h1 class="mt-2 text-3xl font-light">Join CouchToGuide</h1>
    <p class="mt-2 text-sm text-ink/75">Real people, real cities. Create a traveler account to book in-person guides.</p>

    @if (session('status'))
        <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <x-form.field
            name="name"
            label="Full name"
            placeholder="Clara Lindqvist"
            autocomplete="name"
            maxlength="255"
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
            maxlength="255"
            required
        />

        <x-form.field
            name="password"
            type="password"
            label="Password"
            placeholder="Create a password"
            autocomplete="new-password"
            minlength="8"
            hint="At least 8 characters with upper and lower case letters, a number and a symbol."
            required
        />

        <x-form.field
            name="password_confirmation"
            type="password"
            label="Confirm password"
            placeholder="Repeat your password"
            autocomplete="new-password"
            minlength="8"
            required
        />

        <div class="space-y-3 pt-2">
            <x-ui.button type="submit" size="lg" class="w-full">Sign up</x-ui.button>
            <x-ui.button :href="url('/auth/google/redirect')" variant="outline" size="lg" class="w-full">Continue with Google</x-ui.button>
        </div>

        <p class="text-center text-xs leading-relaxed text-ink/60">
            By signing up you agree to our
            <a href="{{ url('/terms') }}" class="underline underline-offset-2 hover:text-ink">Terms</a>
            and
            <a href="{{ url('/privacy') }}" class="underline underline-offset-2 hover:text-ink">Privacy Policy</a>.
        </p>
    </form>

    <div class="mt-6 space-y-2 border-t border-ink-border pt-5 text-center text-sm text-ink/75">
        <p>
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-ink hover:underline">Log in</a>
        </p>
        <p>
            Want to show travelers your city?
            <a href="{{ url('/become-a-guide') }}" class="font-medium text-ink hover:underline">Apply as a guide</a>
        </p>
    </div>
@endsection
