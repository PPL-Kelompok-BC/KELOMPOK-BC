@extends('layouts.eco')

@section('title', 'Kelola Artikel')

@section('content')
    {{-- PBI-35 (tambahan): admin mengelola artikel --}}
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">ADMINISTRATOR</p>
            <h1 class="mt-1 text-[clamp(1.75rem,4vw,2.5rem)] font-bold leading-[1.1] tracking-tight text-eco-900">Kelola artikel.</h1>
            <p class="mt-1 text-slate-600">Tambah, ubah, dan hapus artikel edukasi. Artikel berstatus draf tidak tampil untuk mahasiswa dan tamu.</p>
        </div>

        <a href="{{ route('admin.articles.create') }}" dusk="article-add"
           class="inline-flex items-center gap-2 rounded-full bg-eco-800 px-5 py-3 text-sm font-semibold text-white outline-none transition hover:bg-eco-700 focus-visible:ring-4 focus-visible:ring-eco-200">
            + Tambah artikel
        </a>
    </header>

    @if (session('success'))
        <div dusk="flash-success" role="alert" class="mb-5 rounded-2xl border border-eco-200 bg-eco-50 p-4 text-sm font-medium text-eco-900">
            {{ session('success') }}
        </div>
    @endif

    @if ($articles->isEmpty())
        <div dusk="admin-article-empty" class="rounded-3xl border border-eco-100 bg-white p-10 text-center shadow-soft">
            <h2 class="text-lg font-semibold text-eco-900">Belum ada artikel</h2>
            <p class="mt-1 text-slate-600">Klik "Tambah artikel" untuk membuat artikel pertama.</p>
        </div>
    @else
        <p class="mb-3 text-sm text-slate-600" aria-live="polite">Menampilkan {{ $articles->count() }} artikel</p>

        <div class="overflow-x-auto rounded-3xl border border-eco-100 bg-white shadow-soft">
            <table class="w-full text-left text-sm">
                <thead class="bg-eco-50 text-eco-900">
                    <tr>
                        <th scope="col" class="px-4 py-3">Judul</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Tanggal terbit</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-eco-100">
                    @foreach ($articles as $article)
                        <tr dusk="admin-article-row" data-slug="{{ $article->slug }}">
                            <td class="px-4 py-3 font-medium text-eco-900">{{ $article->title }}</td>
                            <td class="px-4 py-3">
                                @if ($article->is_published)
                                    <span class="rounded-full bg-eco-100 px-3 py-1 text-xs font-semibold text-eco-800">Terbit</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Draf</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $article->published_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.articles.edit', $article) }}" dusk="article-edit-{{ $article->slug }}"
                                       class="rounded-full border border-eco-200 px-4 py-2 text-xs font-semibold text-eco-800 outline-none transition hover:bg-eco-50 focus-visible:ring-4 focus-visible:ring-eco-200">
                                        Ubah
                                    </a>
                                    <form action="{{ route('admin.articles.destroy', $article) }}" method="POST"
                                          onsubmit="return confirm('Yakin hapus artikel ini? Artikel yang dihapus tidak bisa dikembalikan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" dusk="article-delete-{{ $article->slug }}"
                                                class="rounded-full border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-700 outline-none transition hover:bg-rose-50 focus-visible:ring-4 focus-visible:ring-rose-200">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
