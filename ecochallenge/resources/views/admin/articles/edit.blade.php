@extends('layouts.eco')

@section('title', 'Ubah Artikel')

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.articles.index') }}" class="text-sm text-eco-800 hover:underline">← Kembali ke kelola artikel</a>

        <header class="my-5">
            <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">ADMINISTRATOR</p>
            <h1 class="mt-1 text-[clamp(1.5rem,3.5vw,2.1rem)] font-bold leading-tight tracking-tight text-eco-900">Ubah artikel.</h1>
        </header>

        @include('admin.articles._form', [
            'action' => route('admin.articles.update', $article),
            'method' => 'PUT',
            'submitLabel' => 'Simpan perubahan',
            'article' => $article,
        ])
    </div>
@endsection
