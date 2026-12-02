@extends('layouts.app')

@section('title', 'Admin Panel Antrian - PT Medika Digital Nusantara')

@section('body')
    {{-- Navbar Admin --}}
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center font-bold">
                    M
                </div>
                <div>
                    <h1 class="text-base font-bold text-slate-900 leading-tight">Admin Panel Antrian</h1>
                    <p class="text-xs text-slate-500">Petugas: <span class="font-medium text-slate-700">{{ auth()->user()->name }}</span></p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('public.index') }}" target="_blank"
                    class="text-xs sm:text-sm font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 px-3.5 py-2 rounded-xl transition">
                    Buka Layar Publik ↗
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="text-xs sm:text-sm font-semibold text-red-600 hover:bg-red-50 px-3.5 py-2 rounded-xl border border-red-200 transition cursor-pointer">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 py-8 w-full flex-1">
        {{-- Notifikasi --}}
        @if (session('sukses'))
            <div class="bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-3 rounded-xl mb-6 text-sm font-medium">
                {{ session('sukses') }}
            </div>
        @endif

        @if (session('info'))
            <div class="bg-amber-50 border border-amber-300 text-amber-800 px-4 py-3 rounded-xl mb-6 text-sm font-medium">
                {{ session('info') }}
            </div>
        @endif

        {{-- Ringkasan Statistik Antrian --}}
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Total Antrian</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
                <p class="text-xs font-medium text-amber-600">Menunggu</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-amber-600 mt-1">{{ $stats['waiting'] }}</p>
            </div>
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
                <p class="text-xs font-medium text-emerald-600">Selesai Dilayani</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mt-1">{{ $stats['completed'] }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Panel Kontrol Panggilan (Prev / Recall / Next) --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 text-center">
                    <span class="text-xs uppercase tracking-widest font-bold text-teal-600">Sedang Dilayani</span>

                    <div class="text-6xl sm:text-7xl font-black text-slate-900 my-4">
                        {{ $current ? $current->queue_number : '---' }}
                    </div>

                    <p class="text-sm font-medium text-slate-600">
                        {{ $current ? $current->patient_name : 'Tidak ada antrian aktif' }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1 mb-6">
                        {{ $current?->called_at ? 'Dipanggil pukul ' . $current->called_at->format('H:i:s') : 'Tekan Next untuk memanggil antrian' }}
                    </p>

                    <div class="grid grid-cols-3 gap-2.5">
                        <form action="{{ route('admin.prev') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold py-3 rounded-xl text-xs sm:text-sm transition cursor-pointer">
                                &larr; Prev
                            </button>
                        </form>

                        <form action="{{ route('admin.recall') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full bg-amber-500 hover:bg-amber-600 text-white font-semibold py-3 rounded-xl text-xs sm:text-sm transition cursor-pointer">
                                🔊 Ulangi
                            </button>
                        </form>

                        <form action="{{ route('admin.next') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full bg-teal-600 hover:bg-teal-700 text-white font-semibold py-3 rounded-xl text-xs sm:text-sm shadow-sm transition cursor-pointer">
                                Next &rarr;
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Tambah Antrian Manual & Reset --}}
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Tambah Antrian Manual (Walk-in)</h2>
                    <form action="{{ route('admin.store') }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="patient_name" maxlength="100" placeholder="Nama pengunjung"
                            class="flex-1 border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <button type="submit"
                            class="bg-slate-800 hover:bg-slate-900 text-white font-medium px-4 py-2 rounded-xl text-sm transition cursor-pointer">
                            Tambah
                        </button>
                    </form>

                    <div class="pt-4 border-t border-slate-100">
                        <form action="{{ route('admin.reset') }}" method="POST">
                            @csrf
                            <button type="submit" onclick="return confirm('Yakin ingin menghapus seluruh data antrian dan mengulang dari awal?')"
                                class="w-full text-xs font-semibold text-red-600 hover:bg-red-50 py-2.5 rounded-xl border border-red-200 transition cursor-pointer">
                                Reset Seluruh Antrian
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tabel Daftar Seluruh Antrian --}}
            <div class="lg:col-span-7">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                        <div>
                            <h2 class="font-bold text-slate-900">Daftar Seluruh Antrian</h2>
                            <p class="text-xs text-slate-500">Riwayat dan urutan antrian hari ini</p>
                        </div>
                        <span class="text-xs font-semibold bg-slate-100 text-slate-700 px-3 py-1 rounded-full">
                            {{ $queues->count() }} Data
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100">
                                <tr>
                                    <th class="px-5 py-3">Nomor</th>
                                    <th class="px-5 py-3">Nama Pengunjung</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Petugas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($queues as $q)
                                    <tr class="{{ $q->status === 'serving' ? 'bg-teal-50/70' : 'hover:bg-slate-50/70' }}">
                                        <td class="px-5 py-3.5 font-extrabold text-slate-900">{{ $q->queue_number }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">{{ $q->patient_name }}</td>
                                        <td class="px-5 py-3.5">
                                            @if ($q->status === 'serving')
                                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-teal-100 text-teal-800">Dipanggil</span>
                                            @elseif ($q->status === 'waiting')
                                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Menunggu</span>
                                            @else
                                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-200 text-slate-600">Selesai</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-xs text-slate-500">{{ $q->admin->name ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-10 text-center text-slate-400 text-sm">
                                            Belum ada data antrian. Tambahkan melalui form di samping atau halaman publik.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection