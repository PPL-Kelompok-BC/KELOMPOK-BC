@extends('layouts.eco')

@section('title', $article->title)

@section('content')
    {{-- PBI-35: baca artikel --}}
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('articles.index') }}" dusk="article-back" class="text-sm text-eco-800 hover:underline">← Kembali ke daftar artikel</a>

        <article class="mt-4 rounded-3xl border border-eco-100 bg-white p-6 shadow-soft sm:p-9">
            <h1 dusk="article-title" class="text-[clamp(1.6rem,3.5vw,2.25rem)] font-bold leading-tight tracking-tight text-eco-900">{{ $article->title }}</h1>
            <p dusk="article-date" class="mt-2 text-sm text-slate-500">
                Terbit <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('d M Y') }}</time>
            </p>
            <div dusk="article-content" class="mt-6 break-words leading-relaxed text-slate-700">{!! nl2br(e($article->content)) !!}</div>
        </article>
    </div>
@endsection
