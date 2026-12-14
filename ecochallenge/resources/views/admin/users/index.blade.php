
@extends('layouts.admin')

@section('title', 'Kelola Akun')

@section('content')
    <div class="space-y-4">

        {{-- Header dan pencarian --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="mb-1 flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.15em] text-emerald-800">
                        Pengguna
                    </span>
                </div>

                <h1 class="text-xl font-bold text-[#143D29]">
                    Kelola Akun Pengguna
                </h1>
            </div>

            <form
                action="{{ route('admin.users.index') }}"
                method="GET"
                class="flex w-full gap-2 sm:w-auto sm:min-w-[300px]"
            >
                <input
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Cari username atau email..."
                    class="w-full rounded-full border border-stone-200 bg-white px-4 py-2 text-xs text-stone-700 shadow-sm outline-none transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                >

                <button
                    type="submit"
                    class="rounded-full bg-[#1F6E4A] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#143D29]"
                >
                    Cari
                </button>

                @if($keyword)
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-100"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Notifikasi --}}
        @if(session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Tabel akun pengguna --}}
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">

                    <thead class="bg-white text-[9px] font-semibold uppercase tracking-wider text-stone-500">
                        <tr>
                            <th class="px-4 py-3">Username</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3">Poin</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-stone-100">

                        @forelse($users as $user)
                            <tr class="transition hover:bg-stone-50">

                                {{-- Username --}}
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-stone-700">
                                    {{ $user->username }}
                                </td>

                                {{-- Email --}}
                                <td class="whitespace-nowrap px-4 py-3 text-stone-600">
                                    {{ $user->email }}
                                </td>

                                {{-- Peran --}}
                                <td class="whitespace-nowrap px-4 py-3 text-stone-600">
                                    {{ ucfirst($user->role) }}
                                </td>

                                {{-- Poin --}}
                                <td class="whitespace-nowrap px-4 py-3 text-stone-600">
                                    {{ number_format($user->total_points) }}
                                </td>

                                {{-- Status --}}
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    @if($user->is_active)
                                        <span class="inline-block rounded-full bg-[#E6F0DF] px-3 py-1 text-[10px] font-semibold text-[#527A3C]">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-block rounded-full bg-[#F6E3DC] px-3 py-1 text-[10px] font-semibold text-[#A65D48]">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                {{-- Aksi --}}
                                <td class="whitespace-nowrap px-4 py-3 text-center">

                                    @if($user->is_active)

                                        @if(auth()->id() === $user->id)
                                            <span class="text-[10px] text-stone-400">
                                                Akun sendiri
                                            </span>
                                        @else
                                            <form
                                                action="{{ route('admin.users.deactivate', $user) }}"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menonaktifkan akun ini?')"
                                            >
                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="rounded-full bg-[#F6E3DC] px-3 py-1.5 text-[10px] font-semibold text-[#A65D48] transition hover:bg-[#EFD1C7]"
                                                >
                                                    Nonaktifkan
                                                </button>
                                            </form>
                                        @endif

                                    @else

                                        <form
                                            action="{{ route('admin.users.activate', $user) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin mengaktifkan kembali akun ini?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="rounded-full border border-stone-200 bg-white px-3 py-1.5 text-[10px] font-semibold text-[#527A3C] transition hover:bg-[#E6F0DF]"
                                            >
                                                Aktifkan
                                            </button>
                                        </form>

                                    @endif

                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-stone-500">
                                    Akun tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

        </div>

        {{-- Keterangan --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[10px] text-stone-500">
                Akun nonaktif tidak bisa login dan tidak tampil di leaderboard.
            </p>

            <div class="text-xs text-stone-500">
                {{ $users->links() }}
            </div>
        </div>

    </div>
@endsection
