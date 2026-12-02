<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminQueueController extends Controller
{
    public function index(): View
    {
        $current = Queue::where('status', 'serving')->first();
        $queues  = Queue::with('admin')->orderBy('id', 'asc')->get();

        $stats = [
            'total'     => $queues->count(),
            'waiting'   => $queues->where('status', 'waiting')->count(),
            'completed' => $queues->where('status', 'completed')->count(),
        ];

        return view('admin.dashboard', compact('current', 'queues', 'stats'));
    }

    public function next(): RedirectResponse
    {
        return DB::transaction(function () {
            $current   = Queue::where('status', 'serving')->lockForUpdate()->first();
            $nextQueue = Queue::where('status', 'waiting')->orderBy('id', 'asc')->lockForUpdate()->first();

            if (! $current && ! $nextQueue) {
                return back()->with('info', 'Belum ada antrian yang tersedia.');
            }

            if ($current) {
                $current->update(['status' => 'completed']);
            }

            if ($nextQueue) {
                $nextQueue->update([
                    'status'    => 'serving',
                    'served_by' => Auth::id(),
                    'called_at' => now(),
                ]);

                return back()->with('sukses', "Memanggil nomor antrian {$nextQueue->queue_number}.");
            }

            return back()->with('info', 'Seluruh antrian telah selesai dilayani.');
        });
    }

    public function prev(): RedirectResponse
    {
        return DB::transaction(function () {
            $previousQueue = Queue::where('status', 'completed')->orderBy('id', 'desc')->lockForUpdate()->first();

            if (! $previousQueue) {
                return back()->with('info', 'Sudah berada di antrian paling awal.');
            }

            $current = Queue::where('status', 'serving')->lockForUpdate()->first();
            if ($current) {
                $current->update([
                    'status'    => 'waiting',
                    'called_at' => null,
                ]);
            }

            $previousQueue->update([
                'status'    => 'serving',
                'served_by' => Auth::id(),
                'called_at' => now(),
            ]);

            return back()->with('sukses', "Kembali memanggil nomor antrian {$previousQueue->queue_number}.");
        });
    }

    public function recall(): RedirectResponse
    {
        $current = Queue::where('status', 'serving')->first();

        if (! $current) {
            return back()->with('info', 'Tidak ada antrian aktif untuk dipanggil ulang.');
        }

        $current->update([
            'served_by' => Auth::id(),
            'called_at' => now(),
        ]);

        return back()->with('sukses', "Memanggil ulang nomor antrian {$current->queue_number}.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['nullable', 'string', 'max:100'],
        ]);

        $queue = DB::transaction(function () use ($validated) {
            $lastQueue  = Queue::orderBy('id', 'desc')->lockForUpdate()->first();
            $nextNumber = $lastQueue ? ((int) substr($lastQueue->queue_number, 1)) + 1 : 1;

            return Queue::create([
                'queue_number' => 'A' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT),
                'patient_name' => $validated['patient_name'] ?: 'Pengunjung Umum',
                'status'       => 'waiting',
            ]);
        });

        return back()->with('sukses', "Nomor antrian {$queue->queue_number} berhasil ditambahkan.");
    }

    public function reset(): RedirectResponse
    {
        Queue::truncate();

        return back()->with('sukses', 'Seluruh data antrian berhasil di-reset ke awal.');
    }
}