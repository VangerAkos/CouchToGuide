@extends('layouts.app')

@section('content')
    <section class="bg-cream-canvas py-12 sm:py-16 md:py-24">
        <div class="mx-auto w-full max-w-[460px] px-4 sm:px-6">
            <x-ui.card tone="tone1" :padded="false" class="p-6 sm:p-8 md:p-10">
                @yield('auth-content')
            </x-ui.card>
        </div>
    </section>
@endsection
