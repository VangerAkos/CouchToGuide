@extends('layouts.auth', ['title' => 'Verify your email'])

@section('auth-content')
    <p class="eyebrow">Check your inbox</p>
    <h1 class="mt-2 text-3xl font-light">Verify your email</h1>
    <p class="mt-2 text-sm text-ink/75">
        We sent a verification link to <span class="font-medium text-ink">{{ auth()->user()->email }}</span>.
        Open the link in that email to finish setting up your account.
    </p>

    @if (session('status'))
        <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" size="lg" class="w-full">Resend verification email</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="outline" size="lg" class="w-full">Log out</x-ui.button>
        </form>
    </div>
@endsection
