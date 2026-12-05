@extends('layouts.app', ['title' => $block->title])

@section('content')
    <div class="container-page py-14 md:py-20">
        <div class="max-w-2xl">
            <p class="eyebrow">CouchToGuide</p>
            <h1 class="mt-2 text-3xl font-light">{{ $block->title }}</h1>

            @foreach (preg_split('/\R{2,}/', trim((string) $block->text)) as $paragraph)
                @if (str_starts_with($paragraph, '## '))
                    <h2 class="mt-10 text-xl font-light tracking-tight">{{ trim(substr($paragraph, 3)) }}</h2>
                @else
                    <p class="mt-4 text-base leading-relaxed text-ink/80">{{ $paragraph }}</p>
                @endif
            @endforeach

            @if ($page === 'contact' && $supportEmail)
                <p class="mt-4 text-base leading-relaxed text-ink/80">
                    Email us at <a href="mailto:{{ $supportEmail }}" class="font-medium text-ink hover:underline">{{ $supportEmail }}</a>.
                </p>
            @endif

            @if ($block->image_url)
                <x-ui.media-image :src="$block->image_url" :alt="$block->title" aspect="aspect-[16/7]" class="mt-8" />
            @endif
        </div>
    </div>
@endsection
