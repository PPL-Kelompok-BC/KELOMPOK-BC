@extends('layouts.eco')

@section('title', 'Artikel Edukasi')

@section('content')
    {{-- PBI-35: daftar artikel (mockup M-11) --}}
    <header class="mb-6">
        <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">BELAJAR SAMBIL BERAKSI</p>
        <h1 class="mt-1 text-[clamp(1.75rem,4vw,2.5rem)] font-bold leading-[1.1] tracking-tight text-eco-900">Artikel edukasi lingkungan.</h1>
    </header>

    @if ($articles->isEmpty())
        <div dusk="article-empty" class="rounded-3xl border border-eco-100 bg-white p-10 text-center shadow-soft">
            <x-ui.icon name="globe" class="mx-auto size-10 text-eco-500" />
            <h2 class="mt-3 text-lg font-semibold text-eco-900">Belum ada artikel</h2>
            <p class="mt-1 text-slate-600">Artikel edukasi akan tampil di sini.</p>
        </div>
    @else
        @php
            $featured = $articles->first();
            $others = $articles->skip(1);
        @endphp

        <div class="grid items-start gap-5 {{ $others->isNotEmpty() ? 'lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]' : '' }}">
            {{-- Artikel terbaru --}}
            <article dusk="article-card" data-slug="{{ $featured->slug }}"
                     class="rounded-3xl border border-eco-100 bg-white p-5 shadow-soft">
                <div class="grid h-48 place-items-center rounded-2xl bg-eco-100" aria-hidden="true">
                    <x-ui.icon name="globe" class="size-16 text-eco-600" :stroke="1.4" />
                </div>
                <h2 class="mt-4 text-xl font-bold tracking-tight text-eco-900">{{ $featured->title }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $featured->summary() }}</p>
                <a href="{{ route('articles.show', $featured->slug) }}" dusk="article-link-{{ $featured->slug }}"
                   class="mt-4 inline-flex items-center gap-2 rounded-full bg-eco-800 px-5 py-3 text-sm font-semibold text-white outline-none transition hover:bg-eco-700 focus-visible:ring-4 focus-visible:ring-eco-200">
                    Baca selengkapnya <x-ui.icon name="arrow-right" class="size-4" />
                </a>
            </article>

            @if ($others->isNotEmpty())
                <div class="grid gap-4">
                    @foreach ($others as $article)
                        <article dusk="article-card" data-slug="{{ $article->slug }}">
                            <a href="{{ route('articles.show', $article->slug) }}" dusk="article-link-{{ $article->slug }}"
                               class="block rounded-2xl border border-eco-100 bg-white p-5 shadow-soft outline-none transition hover:border-eco-300 focus-visible:ring-4 focus-visible:ring-eco-200">
                                <h2 class="text-lg font-semibold leading-snug tracking-tight text-eco-900">{{ $article->title }}</h2>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $article->summary() }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Tamu hanya melihat artikel contoh --}}
        @if ($hasMore)
            <aside dusk="article-guest-cta" class="mt-6 flex flex-col items-start gap-4 rounded-3xl border border-eco-100 bg-eco-50 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-eco-900">Ini baru contoh artikelnya.</h2>
                    <p class="mt-1 text-sm text-slate-600">Masuk untuk lihat lebih banyak artikel edukasi lingkungan.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" dusk="article-guest-login"
                       class="inline-flex items-center gap-2 rounded-full bg-eco-800 px-5 py-3 text-sm font-semibold text-white outline-none transition hover:bg-eco-700 focus-visible:ring-4 focus-visible:ring-eco-200">
                        Masuk untuk lihat lebih banyak <x-ui.icon name="arrow-right" class="size-4" />
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center rounded-full border border-eco-200 px-5 py-3 text-sm font-semibold text-eco-800 outline-none transition hover:bg-white focus-visible:ring-4 focus-visible:ring-eco-200">
                            Daftar
                        </a>
                    @endif
                </div>
            </aside>
        @endif
    @endif
@endsection
