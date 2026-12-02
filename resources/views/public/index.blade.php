@extends('layouts.app')

@section('title', 'Layar Antrian Publik - PT Medika Digital Nusantara')

@section('body')
    {{-- Header / Navbar --}}
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-teal-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                    M
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">PT Medika Digital Nusantara</h1>
                    <p class="text-xs text-slate-500">Sistem Informasi Antrian Layanan Terpadu</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3">
                {{-- Tombol Aktivasi Suara Panggilan --}}
                <button id="sound-toggle" type="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                    <span id="sound-icon">🔇</span>
                    <span id="sound-label">Suara: Nonaktif</span>
                </button>

                {{-- Indikator Live Realtime --}}
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-full border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    Live
                </span>

                <a href="{{ route('login') }}"
                    class="text-xs sm:text-sm font-semibold text-teal-700 hover:text-teal-800 bg-teal-50 hover:bg-teal-100 px-3.5 py-1.5 rounded-lg transition">
                    Panel Admin &rarr;
                </a>
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="max-w-6xl mx-auto px-4 py-8 w-full flex-1">
        @if (session('ticket'))
            <div class="bg-teal-50 border border-teal-300 text-teal-900 px-5 py-4 rounded-2xl mb-6 flex flex-wrap justify-between items-center gap-2 shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🎫</span>
                    <span>Nomor antrian Anda berhasil diterbitkan: <strong class="text-xl text-teal-700 ml-1">{{ session('ticket') }}</strong></span>
                </div>
                <span class="text-xs font-medium bg-white text-teal-800 px-3 py-1 rounded-full border border-teal-200">
                    Silakan menunggu panggilan
                </span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Kolom Kiri: Kartu Nomor Antrian Aktif & Ambil Nomor --}}
            <div class="lg:col-span-7 space-y-6">
                <div id="current-card"
                    class="bg-gradient-to-br from-teal-600 via-teal-700 to-emerald-800 text-white rounded-3xl p-8 sm:p-10 shadow-lg text-center transition-all duration-300">
                    <span class="inline-block uppercase tracking-widest text-xs font-semibold bg-white/15 text-teal-50 px-3.5 py-1 rounded-full mb-3">
                        Nomor Antrian Sedang Dilayani
                    </span>

                    <div id="current-number" class="text-7xl sm:text-8xl md:text-9xl font-black tracking-tight my-3 drop-shadow-sm">
                        {{ $current ? $current->queue_number : '---' }}
                    </div>

                    <p id="current-patient" class="text-lg sm:text-xl font-medium text-teal-50">
                        {{ $current ? $current->patient_name : 'Belum ada antrian dipanggil' }}
                    </p>

                    <div class="mt-6 pt-4 border-t border-white/15 flex flex-wrap justify-center gap-4 text-xs text-teal-100">
                        <span>Loket Pelayanan Utama</span>
                        <span>&bull;</span>
                        <span>Sinkronisasi: <strong id="last-updated">{{ now()->format('H:i:s') }}</strong></span>
                    </div>
                </div>

                {{-- Form Pengambilan Nomor Antrian Mandiri --}}
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <div class="mb-3">
                        <h2 class="text-base font-bold text-slate-900">Ambil Nomor Antrian Baru</h2>
                        <p class="text-xs text-slate-500">Masukkan nama Anda untuk mendapatkan nomor antrian berikutnya secara otomatis.</p>
                    </div>

                    <form action="{{ route('public.take') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text" name="patient_name" maxlength="100" placeholder="Nama lengkap pengunjung (opsional)"
                            class="flex-1 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                        <button type="submit"
                            class="bg-teal-600 hover:bg-teal-700 text-white font-semibold px-6 py-2.5 rounded-xl text-sm shadow-sm transition cursor-pointer">
                            + Ambil Antrian
                        </button>
                    </form>
                </div>
            </div>

            {{-- Kolom Kanan: Daftar Antrian Berikutnya --}}
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 h-full flex flex-col">
                    <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Daftar Antrian Menunggu</h2>
                            <p class="text-xs text-slate-500">Urutan panggilan berikutnya</p>
                        </div>
                        <span id="waiting-badge" class="text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 px-3 py-1 rounded-full">
                            {{ $waiting->count() }} Menunggu
                        </span>
                    </div>

                    <div id="queue-list" class="space-y-2.5 max-h-[430px] overflow-y-auto pr-1 flex-1">
                        @forelse ($waiting as $index => $item)
                            <div class="flex justify-between items-center p-3.5 rounded-xl {{ $index === 0 ? 'bg-teal-50/70 border border-teal-200' : 'bg-slate-50 border border-slate-100' }}">
                                <div class="flex items-center gap-3">
                                    <span class="font-extrabold text-teal-700 text-base">{{ $item->queue_number }}</span>
                                    <span class="text-sm font-medium text-slate-700">{{ $item->patient_name }}</span>
                                </div>
                                <span class="text-xs font-semibold {{ $index === 0 ? 'text-teal-700 bg-teal-100' : 'text-amber-700 bg-amber-100/70' }} px-2.5 py-1 rounded-md">
                                    {{ $index === 0 ? 'Berikutnya' : 'Menunggu' }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-12 text-slate-400">
                                <p class="text-sm font-medium">Tidak ada antrian dalam daftar tunggu</p>
                                <p class="text-xs mt-1">Silakan ambil nomor antrian baru di samping</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-8">
        <div class="max-w-6xl mx-auto px-4 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} PT Medika Digital Nusantara &bull; Online Queue Management System
        </div>
    </footer>

    <script>
        let lastCalledAt = @json($current?->called_at?->toIso8601String());
        let lastQueueNumber = @json($current?->queue_number);
        let soundEnabled = false;

        const soundToggleBtn = document.getElementById('sound-toggle');
        const soundIcon = document.getElementById('sound-icon');
        const soundLabel = document.getElementById('sound-label');

        // Nada bel klinik 2-tone menggunakan Web Audio API
        function playChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;

                const notes = [523.25, 659.25]; // C5 -> E5
                notes.forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + i * 0.22);

                    gain.gain.setValueAtTime(0.18, now + i * 0.22);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.22 + 0.45);

                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + i * 0.22);
                    osc.stop(now + i * 0.22 + 0.45);
                });
            } catch (e) {
                console.warn('AudioContext tidak didukung:', e);
            }
        }

        // Pengumuman suara otomatis Bahasa Indonesia
        function announceQueue(queueNumber) {
            if (!soundEnabled) return;

            playChime();

            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                const spelledNumber = queueNumber.split('').join(' ');
                const utterance = new SpeechSynthesisUtterance(
                    `Nomor antrian, ${spelledNumber}, silakan menuju loket pelayanan.`
                );
                utterance.lang = 'id-ID';
                utterance.rate = 0.92;
                setTimeout(() => window.speechSynthesis.speak(utterance), 450);
            }
        }

        soundToggleBtn.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            if (soundEnabled) {
                soundIcon.textContent = '🔊';
                soundLabel.textContent = 'Suara: Aktif';
                soundToggleBtn.className = 'inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full border border-teal-300 bg-teal-50 text-teal-800 transition cursor-pointer';
                playChime();
            } else {
                soundIcon.textContent = '🔇';
                soundLabel.textContent = 'Suara: Nonaktif';
                soundToggleBtn.className = 'inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer';
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
            }
        });

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        async function fetchQueueStatus() {
            try {
                const response = await fetch("{{ route('public.status') }}", {
                    headers: { 'Accept': 'application/json' }
                });
                if (!response.ok) return;

                const data = await response.json();
                const currentCardEl = document.getElementById('current-card');
                const currentNumberEl = document.getElementById('current-number');
                const currentPatientEl = document.getElementById('current-patient');
                const waitingBadgeEl = document.getElementById('waiting-badge');
                const queueListEl = document.getElementById('queue-list');
                const lastUpdatedEl = document.getElementById('last-updated');

                const newNumber = data.current ? data.current.queue_number : '---';
                const newPatient = data.current ? data.current.patient_name : 'Belum ada antrian dipanggil';
                const newCalledAt = data.current ? data.current.called_at : null;

                // Deteksi perubahan nomor antrian atau aksi Panggil Ulang (Recall)
                if (data.current && (newNumber !== lastQueueNumber || newCalledAt !== lastCalledAt)) {
                    currentCardEl.classList.add('ring-4', 'ring-amber-300', 'scale-[1.01]');
                    setTimeout(() => {
                        currentCardEl.classList.remove('ring-4', 'ring-amber-300', 'scale-[1.01]');
                    }, 1000);

                    announceQueue(newNumber);
                }

                lastQueueNumber = data.current ? newNumber : null;
                lastCalledAt = newCalledAt;

                currentNumberEl.textContent = newNumber;
                currentPatientEl.textContent = newPatient;
                waitingBadgeEl.textContent = `${data.waiting_count} Menunggu`;
                lastUpdatedEl.textContent = data.updated_at;

                if (data.waiting.length === 0) {
                    queueListEl.innerHTML = `
                        <div class="text-center py-12 text-slate-400">
                            <p class="text-sm font-medium">Tidak ada antrian dalam daftar tunggu</p>
                            <p class="text-xs mt-1">Silakan ambil nomor antrian baru di samping</p>
                        </div>`;
                } else {
                    queueListEl.innerHTML = data.waiting.map((item, idx) => `
                        <div class="flex justify-between items-center p-3.5 rounded-xl ${idx === 0 ? 'bg-teal-50/70 border border-teal-200' : 'bg-slate-50 border border-slate-100'}">
                            <div class="flex items-center gap-3">
                                <span class="font-extrabold text-teal-700 text-base">${escapeHtml(item.queue_number)}</span>
                                <span class="text-sm font-medium text-slate-700">${escapeHtml(item.patient_name || 'Pengunjung')}</span>
                            </div>
                            <span class="text-xs font-semibold ${idx === 0 ? 'text-teal-700 bg-teal-100' : 'text-amber-700 bg-amber-100/70'} px-2.5 py-1 rounded-md">
                                ${idx === 0 ? 'Berikutnya' : 'Menunggu'}
                            </span>
                        </div>
                    `).join('');
                }
            } catch (error) {
                console.error('Gagal menyinkronkan antrian:', error);
            }
        }

        setInterval(fetchQueueStatus, 2000);
    </script>
@endsection