@extends('layouts.eco')

@section('title', 'Kelola Freeze Streak')

@section('content')
<div class="space-y-8">
    <section class="relative animate-fade-up overflow-hidden rounded-3xl bg-gradient-to-br from-eco-950 via-eco-900 to-eco-700 p-6 text-white shadow-lift sm:p-9">
        <div class="pointer-events-none absolute inset-0 opacity-[0.12]" style="background-image:radial-gradient(circle at 1px 1px,#fff 1px,transparent 0);background-size:22px 22px"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 size-72 rounded-full bg-lime-eco/25 blur-3xl"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4 sm:gap-5">
                <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-white/10 text-lime-eco ring-4 ring-white/10 sm:size-20">
                    <x-ui.icon name="shield-check" class="size-8 sm:size-10" />
                </span>
                <div class="min-w-0">
                    <p class="text-[0.7rem] font-bold tracking-[0.2em] text-lime-eco">MANAJEMEN GANGGUAN SISTEM</p>
                    <h1 class="mt-1 text-2xl font-bold leading-tight tracking-tight sm:text-3xl">Kelola Freeze Streak</h1>
                    <p class="mt-1 text-sm text-eco-100">Tandai tanggal gangguan teknis (WIB) agar streak harian mahasiswa tidak ter-reset.</p>
                </div>
            </div>
            <div class="shrink-0">
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        </div>
    </section>

    <section aria-labelledby="judul-form-freeze" class="rounded-3xl bg-white p-6 shadow-soft ring-1 ring-black/5 sm:p-8">
        <div class="border-b border-slate-100 pb-5">
            <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">TAMBAH TANGGAL</p>
            <h2 id="judul-form-freeze" class="mt-1 text-xl font-bold tracking-tight text-eco-900">
                Tandai Tanggal Gangguan Sistem
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Setiap tanggal hanya dapat ditandai satu kali dan disimpan permanen sebagai riwayat audit dalam zona waktu Asia/Jakarta (WIB).
            </p>
        </div>

        @if (session('success'))
            <div class="mt-5 rounded-xl border border-eco-200 bg-eco-50 px-4 py-3 text-sm font-medium text-eco-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.streak-freezes.store') }}" novalidate class="mt-6 rounded-2xl bg-slate-50/80 p-4 ring-1 ring-slate-200/70">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div>
                    <label for="freeze_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Tanggal Gangguan
                    </label>
                    <input
                        type="date"
                        id="freeze_date"
                        name="freeze_date"
                        value="{{ old('freeze_date') }}"
                        class="mt-1.5 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 shadow-sm focus:border-eco-500 focus:ring-eco-500"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="reason" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Alasan Gangguan
                    </label>
                    <input
                        type="text"
                        id="reason"
                        name="reason"
                        maxlength="255"
                        value="{{ old('reason') }}"
                        placeholder="Contoh: Maintenance server dan jaringan kampus"
                        class="mt-1.5 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 shadow-sm focus:border-eco-500 focus:ring-eco-500"
                    >
                </div>

                <div>
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-eco-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-eco-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-eco-500 lg:w-auto"
                    >
                        Simpan
                    </button>
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-700" role="alert">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </form>
    </section>

    <section aria-labelledby="judul-daftar-freeze" class="rounded-3xl bg-white p-6 shadow-soft ring-1 ring-black/5 sm:p-8">
        <div class="mb-5">
            <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">DAFTAR TANGGAL FREEZE</p>
            <h2 id="judul-daftar-freeze" class="mt-1 text-xl font-bold tracking-tight text-eco-900">
                Riwayat Tanggal Gangguan Sistem
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Diurutkan dari tanggal gangguan terbaru. Data riwayat disimpan permanen dan berubah menjadi terselesaikan setelah gangguan berakhir.
            </p>
        </div>

        @if ($streakFreezes->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada tanggal freeze streak yang ditandai.</p>
                <p class="mt-1 text-xs text-slate-500">Gunakan formulir di atas untuk menambahkan tanggal gangguan sistem.</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-eco-950/[0.03] text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">No</th>
                            <th scope="col" class="px-4 py-3.5">Tanggal Freeze</th>
                            <th scope="col" class="px-4 py-3.5">Alasan Gangguan</th>
                            <th scope="col" class="px-4 py-3.5">Ditandai Oleh</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($streakFreezes as $index => $freeze)
                            <tr class="transition hover:bg-eco-50/40">
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-500">{{ $index + 1 }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-eco-900">
                                    {{ $freeze->freeze_date->format('Y-m-d') }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">{{ $freeze->reason }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">
                                    {{ $freeze->marker?->name ?? 'Admin' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($freeze->isResolved())
                                        <span class="inline-flex items-center rounded-full border border-eco-200 bg-eco-50 px-3 py-1.5 text-xs font-semibold text-eco-800" style="padding:0.25rem 0.75rem;">
                                            Terselesaikan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-semibold" style="padding:0.25rem 0.75rem;background-color:#fef3c7;border-color:#fde68a;color:#92400e;">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    @if ($freeze->isResolved())
                                        <div class="inline-flex flex-col items-end">
                                            <span class="text-xs font-semibold text-eco-700">Terselesaikan</span>
                                            @if ($freeze->resolved_at)
                                                <span class="text-xs" style="font-size:0.7rem;color:#64748b;">
                                                    {{ $freeze->resolved_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i') }} WIB
                                                    @if ($freeze->resolver)
                                                        &middot; {{ $freeze->resolver->name }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <form method="POST"
                                              action="{{ route('admin.streak-freezes.resolve', $freeze) }}"
                                              class="inline"
                                              onsubmit="return confirm('Tandai gangguan tanggal {{ $freeze->freeze_date->format('Y-m-d') }} sebagai terselesaikan? Data riwayat akan tetap tersimpan.')">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center rounded-lg border border-eco-200 bg-eco-50 px-3 py-1.5 text-xs font-semibold text-eco-800 transition hover:bg-eco-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-eco-500"
                                            >
                                                Tandai Selesai
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection