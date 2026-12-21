@extends('layouts.eco')

@section('title', 'Dashboard Admin & Laporan')

@section('content')
@php
    $user = auth()->user();
    $tiles = collect([
        ['label' => 'Kelola kategori', 'desc' => 'Tambah, ubah, dan hapus kategori challenge.', 'icon' => 'clipboard-list', 'route' => 'admin.categories.index'],
        ['label' => 'Kelola challenge', 'desc' => 'Lihat, filter, dan atur status challenge.', 'icon' => 'list-checks', 'route' => 'admin.challenges.index'],
        ['label' => 'Tambah challenge', 'desc' => 'Buat challenge baru lengkap dengan kriteria bukti.', 'icon' => 'plus', 'route' => 'admin.challenges.create'],
        ['label' => 'Tinjau klaim', 'desc' => 'Setujui atau batalkan bukti dari mahasiswa.', 'icon' => 'badge-check', 'route' => 'admin.claims.index'],
        ['label' => 'Kelola artikel', 'desc' => 'Tambah, ubah, hapus, dan terbitkan artikel edukasi.', 'icon' => 'globe', 'route' => 'admin.articles.index'],
        ['label' => 'Tanggal freeze', 'desc' => 'Atur tanggal gangguan sistem untuk menjaga streak.', 'icon' => 'shield-check', 'route' => 'admin.streak-freezes.index'],
        ['label' => 'Leaderboard', 'desc' => 'Pantau peringkat mahasiswa menurut poin.', 'icon' => 'trophy', 'route' => 'leaderboard.index'],
    ])->filter(fn ($t) => Route::has($t['route']));

    $pdfParams = array_filter([
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
@endphp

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
                    <p class="text-[0.7rem] font-bold tracking-[0.2em] text-lime-eco">DASHBOARD ADMIN & LAPORAN</p>
                    <h1 class="mt-1 text-2xl font-bold leading-tight tracking-tight sm:text-3xl">Halo, {{ $user->name }}.</h1>
                    <p class="mt-1 text-sm text-eco-100">Ringkasan pengguna, challenge, klaim, dan rekap pengurangan emisi CO<sub>2</sub>e EcoChallenge.</p>
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Ringkasan Statistik">
        <div class="mb-3 flex items-center justify-between">
            <div>
                <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">RINGKASAN SISTEM</p>
                <h2 class="mt-0.5 text-lg font-bold text-eco-900">Statistik Pengguna, Challenge, dan Klaim</h2>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <x-ui.stat
                icon="users"
                label="Mahasiswa aktif"
                :value="number_format($students)"
                :hint="'Dari ' . number_format($totalUsers) . ' pengguna terdaftar'"
                class="animate-fade-up [animation-delay:60ms]"
            />
            <x-ui.stat
                icon="target"
                tone="violet"
                label="Challenge aktif"
                :value="number_format($challenges)"
                :hint="'Dari ' . number_format($totalChallenges) . ' total challenge'"
                class="animate-fade-up [animation-delay:120ms]"
            />
            <x-ui.stat
                icon="hourglass"
                tone="amber"
                label="Klaim menunggu"
                :value="number_format($pending)"
                :hint="'Dari ' . number_format($totalClaims) . ' total klaim masuk'"
                class="animate-fade-up [animation-delay:180ms]"
            />
            <x-ui.stat
                icon="circle-check"
                tone="sky"
                label="Klaim disetujui"
                :value="number_format($approved)"
                hint="Poin & emisi terverifikasi"
                class="animate-fade-up [animation-delay:240ms]"
            />
        </div>
    </section>

    <section aria-labelledby="judul-rekap-kategori" class="rounded-3xl bg-white p-6 shadow-soft ring-1 ring-black/5 sm:p-8">
        <div class="flex flex-col gap-4 border-b border-slate-100 pb-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">LAPORAN REKAPITULASI</p>
                <h2 id="judul-rekap-kategori" class="mt-1 text-xl font-bold tracking-tight text-eco-900">
                    Rekap Klaim dan Estimasi Emisi per Kategori
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Filterisasi per tanggal: <span class="font-semibold text-eco-800">{{ $periodLabel }}</span>
                    &middot; Total emisi terhindar: <span class="font-semibold text-eco-700">{{ $periodCo2e['value'] }} {{ $periodCo2e['unit'] }} CO<sub>2</sub>e</span>
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('admin.dashboard.report-pdf', $pdfParams) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-eco-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-eco-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-eco-500">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Unduh Laporan PDF</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="mt-6 rounded-2xl bg-slate-50/80 p-4 ring-1 ring-slate-200/70">
            <p class="mb-3 text-xs font-bold tracking-wider text-eco-700">Filterisasi per Tanggal</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div>
                    <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Tanggal Mulai
                    </label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="{{ old('start_date', $startDate) }}"
                        class="mt-1.5 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 shadow-sm focus:border-eco-500 focus:ring-eco-500"
                    >
                </div>

                <div>
                    <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Tanggal Akhir
                    </label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ old('end_date', $endDate) }}"
                        class="mt-1.5 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 shadow-sm focus:border-eco-500 focus:ring-eco-500"
                    >
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-eco-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-eco-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-eco-500"
                    >
                        Terapkan Filter
                    </button>

                    @if ($startDate || $endDate)
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
                        >
                            Reset Periode
                        </a>
                    @endif
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-700" role="alert">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </form>

        @if ($categoryRecaps->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada kategori challenge.</p>
                <p class="mt-1 text-xs text-slate-500">Tambahkan kategori terlebih dahulu untuk melihat rekap klaim dan emisi per kategori.</p>
            </div>
        @else
            @if ($periodApprovedCount === 0)
                <div class="mt-5 rounded-xl border border-amber-200/80 bg-amber-50/70 px-4 py-3 text-sm text-amber-800">
                    Belum ada klaim yang disetujui pada periode <strong>{{ $periodLabel }}</strong>.
                </div>
            @endif

            <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-eco-950/[0.03] text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">No</th>
                            <th scope="col" class="px-4 py-3.5">Kategori Challenge</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Challenge Aktif</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Klaim Disetujui</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Estimasi Emisi Dihindari</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($categoryRecaps as $index => $recap)
                            <tr class="transition hover:bg-eco-50/40">
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3.5 font-semibold text-eco-900">{{ $recap['name'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right text-slate-600">
                                    {{ number_format($recap['active_challenges_count']) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-medium text-slate-800">
                                    {{ number_format($recap['approved_claims_count']) }} klaim
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-eco-700">
                                    {{ $recap['co2e']['value'] }} {{ $recap['co2e']['unit'] }} CO<sub>2</sub>e
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-eco-50/70 font-semibold text-eco-950">
                        <tr>
                            <td colspan="2" class="px-4 py-3.5">Total Keseluruhan ({{ $periodLabel }})</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                {{ number_format($categoryRecaps->sum('active_challenges_count')) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                {{ number_format($periodApprovedCount) }} klaim
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right text-eco-800">
                                {{ $periodCo2e['value'] }} {{ $periodCo2e['unit'] }} CO<sub>2</sub>e
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="judul-pintasan">
        <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">PINTASAN</p>
        <h2 id="judul-pintasan" class="mb-4 mt-1 text-xl font-bold tracking-tight text-eco-900">Yang sering dikerjakan</h2>
        <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">
            @foreach ($tiles as $tile)
                <a href="{{ route($tile['route']) }}"
                   class="group flex items-center gap-4 rounded-2xl bg-white p-4 shadow-soft ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-lift focus-visible:ring-2 focus-visible:ring-eco-500 sm:p-5">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-eco-100 text-eco-700 transition group-hover:bg-eco-800 group-hover:text-lime-eco"><x-ui.icon :name="$tile['icon']" class="size-6" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-eco-900">{{ $tile['label'] }}</span>
                        <span class="block text-sm text-slate-500">{{ $tile['desc'] }}</span>
                    </span>
                    <x-ui.icon name="arrow-up-right" class="size-5 text-slate-300 transition group-hover:text-eco-700" />
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection