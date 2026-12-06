@extends('layouts.eco')

@section('title', 'Riwayat Klaim')

@section('content')
    @php
        // Total emisi ditulis sama dengan kartu dashboard: gram, atau kilogram mulai 1000 g.
        $gram = $summary['co2e_gram'];
        $totalEmisi = $gram >= 1000
            ? rtrim(rtrim(number_format($gram / 1000, 1, ',', '.'), '0'), ',').' kg'
            : number_format($gram, 0, ',', '.').' g';

        // Proposal subbab 2.2.3: klaim Diterima atau Dibatalkan. Nilai 'rejected' di basis data
        // adalah klaim yang dibatalkan; 'pending' hanya tersisa dari data lama.
        $statusKlaim = [
            \App\Models\Claim::STATUS_APPROVED => ['Diterima', 'bg-green-100 text-green-800'],
            \App\Models\Claim::STATUS_REJECTED => ['Dibatalkan', 'bg-red-100 text-red-700'],
            \App\Models\Claim::STATUS_PENDING => ['Menunggu verifikasi', 'bg-amber-100 text-amber-800'],
        ];
    @endphp

    {{-- PBI-32 s.d. PBI-34: riwayat aktivitas (mockup M-09) --}}
    <header class="mb-6">
        <p class="text-[0.7rem] font-bold tracking-[0.2em] text-eco-700">JEJAK LANGKAHMU</p>
        <h1 class="mt-1 text-[clamp(1.75rem,4vw,2.5rem)] font-bold leading-[1.1] tracking-tight text-eco-900">Klaim saya</h1>
        <p class="mt-2 text-slate-600">Riwayat bukti challenge yang pernah kamu kirim.</p>
    </header>

    {{-- PBI-34: ringkasan --}}
    <section aria-label="Ringkasan" class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        <x-ui.stat icon="award" label="Total poin" :value="number_format($summary['points'])"
                   hint="Dari klaim yang diterima" dusk="history-points" />
        <x-ui.stat icon="flame" tone="amber" label="Streak" :value="$summary['streak'].' hari'"
                   hint="Streak berjalan" dusk="history-streak" />
        <x-ui.stat icon="leaf" tone="violet" label="Estimasi CO₂e" :value="$totalEmisi"
                   hint="Perkiraan yang dihindari, bukan hasil pengukuran" dusk="history-co2e" />
    </section>

    @if ($claims->isEmpty())
        <div dusk="history-empty" class="rounded-3xl border border-eco-100 bg-white p-10 text-center shadow-soft">
            <x-ui.icon name="clipboard-list" class="mx-auto size-10 text-eco-500" />
            <h2 class="mt-3 text-lg font-semibold text-eco-900">Belum ada aktivitas</h2>
            <p class="mt-1 text-slate-600">Mulai dari <a href="{{ route('challenges.index') }}" class="text-eco-800 hover:underline">katalog challenge</a>.</p>
        </div>
    @else
        {{-- PBI-32 dan PBI-33: daftar klaim, terbaru di atas --}}
        <ul class="space-y-3">
            @foreach ($claims as $claim)
                @php
                    [$label, $warna] = $statusKlaim[$claim->status] ?? [ucfirst($claim->status), 'bg-slate-100 text-slate-600'];
                    $diterima = $claim->status === \App\Models\Claim::STATUS_APPROVED;
                    $dibatalkan = $claim->status === \App\Models\Claim::STATUS_REJECTED;
                @endphp
                <li data-claim="{{ $claim->id }}" dusk="history-claim-{{ $claim->id }}">
                    <a href="{{ route('claims.show', $claim) }}"
                       class="block rounded-2xl border border-eco-100 bg-white p-5 shadow-soft outline-none transition hover:border-eco-300 focus-visible:ring-4 focus-visible:ring-eco-200">
                        <span class="flex flex-wrap items-center justify-between gap-3">
                            <span class="min-w-0">
                                <span class="block font-semibold text-eco-900">{{ $claim->challenge->title }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $claim->claim_date->translatedFormat('d M Y') }}</span>
                            </span>
                            <span class="flex flex-wrap items-center gap-3 text-sm">
                                <span class="font-semibold {{ $diterima ? 'text-eco-900' : 'text-slate-400' }}">{{ $diterima ? '+'.number_format($claim->points_awarded) : '0' }} poin</span>
                                <span class="{{ $diterima ? 'text-slate-600' : 'text-slate-400' }}">{{ $diterima ? number_format($claim->co2e_awarded_gram) : '0' }} g CO₂e</span>
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $label }}</span>
                            </span>
                        </span>
                        {{-- Alasan hanya untuk klaim yang dibatalkan. --}}
                        @if ($dibatalkan && filled($claim->cancel_reason))
                            <span class="mt-2 block text-sm text-red-700">Alasan pembatalan: {{ $claim->cancel_reason }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
