
@extends('layouts.admin')

@section('title', 'Kelola Akun Pengguna')

@section('content')
    <div class="space-y-6">

        <div>
            <h1 class="text-2xl font-bold text-[#143D29]">
                Kelola Akun Pengguna
            </h1>
            <p class="mt-1 text-sm text-stone-500">
                Lihat dan pantau informasi akun pengguna EcoChallenge.
            </p>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
            <form action="{{ route('admin.users.index') }}" method="GET"
                  class="flex flex-col gap-3 sm:flex-row">

                <input
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Cari berdasarkan username atau email..."
                    class="w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-1 focus:ring-emerald-600"
                >

                <button
                    type="submit"
                    class="rounded-lg bg-[#1F6E4A] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#143D29]">
                    Cari
                </button>

                @if($keyword)
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="rounded-lg border border-stone-300 px-5 py-2.5 text-center text-sm font-semibold text-stone-600 hover:bg-stone-100">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">

            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="font-semibold text-stone-800">
                    Daftar Akun Pengguna
                </h2>
                <p class="mt-1 text-xs text-stone-500">
                    Total akun ditemukan: {{ $users->total() }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase text-stone-500">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Username</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Poin</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-stone-100">
                        @forelse($users as $user)
                            <tr class="hover:bg-stone-50">
                                <td class="px-5 py-4 font-medium text-stone-800">
                                    {{ $user->name }}
                                </td>

                                <td class="px-5 py-4 text-stone-600">
                                    {{ $user->username }}
                                </td>

                                <td class="px-5 py-4 text-stone-600">
                                    {{ $user->email }}
                                </td>

                                <td class="px-5 py-4">
                                    {{ ucfirst($user->role) }}
                                </td>

                                <td class="px-5 py-4">
                                    @if($user->is_active)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-stone-600">
                                    {{ number_format($user->total_points) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-stone-500">
                                    Akun tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-200 px-5 py-4">
                {{ $users->links() }}
            </div>

        </div>
    </div>
@endsection
