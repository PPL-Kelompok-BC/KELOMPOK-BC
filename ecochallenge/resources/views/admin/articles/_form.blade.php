{{-- Formulir tambah dan ubah artikel. Variabel: $action, $method (POST atau PUT), $submitLabel, $article (boleh kosong). --}}
@php
    $statusDipilih = old('status', isset($article) ? ($article->is_published ? 'terbit' : 'draf') : 'draf');
@endphp

<form action="{{ $action }}" method="POST" class="rounded-3xl border border-eco-100 bg-white p-6 shadow-soft sm:p-8">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    {{-- Judul --}}
    <div class="mb-5">
        <label for="title" class="mb-2 block text-sm font-semibold text-eco-900">Judul artikel</label>
        <input type="text" id="title" name="title" value="{{ old('title', $article->title ?? '') }}" maxlength="255"
               placeholder="Contoh: Hemat Listrik di Kos"
               class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-eco-600 focus:ring-4 focus:ring-eco-100">
        @error('title')
            <p dusk="error-title" class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5">
        <label for="excerpt" class="mb-2 block text-sm font-semibold text-eco-900">Ringkasan <span class="font-normal text-slate-500">(boleh kosong, nanti diambil dari awal isi)</span></label>
        <textarea id="excerpt" name="excerpt" rows="2" maxlength="500"
                  placeholder="Satu atau dua kalimat yang tampil di daftar artikel"
                  class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-eco-600 focus:ring-4 focus:ring-eco-100">{{ old('excerpt', $article->excerpt ?? '') }}</textarea>
        @error('excerpt')
            <p dusk="error-excerpt" class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
    </div>

    {{-- Isi --}}
    <div class="mb-5">
        <label for="content" class="mb-2 block text-sm font-semibold text-eco-900">Isi artikel</label>
        <textarea id="content" name="content" rows="10"
                  placeholder="Tulis isi artikel di sini"
                  class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-eco-600 focus:ring-4 focus:ring-eco-100">{{ old('content', $article->content ?? '') }}</textarea>
        @error('content')
            <p dusk="error-content" class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
    </div>

    {{-- Status --}}
    <div class="mb-6">
        <label for="status" class="mb-2 block text-sm font-semibold text-eco-900">Status</label>
        <select id="status" name="status" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-eco-600 focus:ring-4 focus:ring-eco-100">
            <option value="draf" @selected($statusDipilih === 'draf')>Simpan sebagai draf (belum tampil)</option>
            <option value="terbit" @selected($statusDipilih === 'terbit')>Terbitkan (langsung tampil)</option>
        </select>
        @error('status')
            <p dusk="error-status" class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="submit" dusk="article-save"
                class="rounded-full bg-eco-800 px-6 py-3 text-sm font-semibold text-white outline-none transition hover:bg-eco-700 focus-visible:ring-4 focus-visible:ring-eco-200">
            {{ $submitLabel }}
        </button>
        <a href="{{ route('admin.articles.index') }}"
           class="rounded-full border border-slate-300 px-6 py-3 text-sm font-semibold outline-none transition hover:bg-slate-50 focus-visible:ring-4 focus-visible:ring-eco-200">
            Batal
        </a>
    </div>
</form>
