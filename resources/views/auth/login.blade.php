@extends('layouts.app')

@section('title', 'Login Admin - PT Medika Digital Nusantara')

@section('body')
    <div class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="max-w-md w-full bg-white p-8 rounded-3xl shadow-sm border border-slate-200">
            <div class="text-center mb-6">
                <div class="w-12 h-12 rounded-2xl bg-teal-600 text-white flex items-center justify-center font-bold text-xl mx-auto mb-3 shadow-sm">
                    M
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Login Admin Panel</h1>
                <p class="text-xs text-slate-500 mt-1">PT Medika Digital Nusantara</p>
            </div>

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-xl mb-5">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Email Petugas</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@medika.com') }}" required
                        class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                    <input type="password" name="password" value="password" required
                        class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        <span>Ingat sesi saya</span>
                    </label>
                    <span class="text-slate-400">Demo: admin@medika.com</span>
                </div>

                <button type="submit"
                    class="w-full bg-teal-600 hover:bg-teal-700 text-white font-semibold py-3 rounded-xl text-sm shadow-sm transition cursor-pointer">
                    Masuk ke Dashboard Admin
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                <a href="{{ route('public.index') }}" class="text-xs font-medium text-slate-500 hover:text-teal-700 transition">
                    &larr; Kembali ke Layar Antrian Publik
                </a>
            </div>
        </div>
    </div>
@endsection