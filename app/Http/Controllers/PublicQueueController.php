<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicQueueController extends Controller
{
    public function index(): View
    {
        $current = Queue::where('status', 'serving')->first();
        $waiting = Queue::where('status', 'waiting')->orderBy('id', 'asc')->get();

        return view('public.index', compact('current', 'waiting'));
    }

    public function status(): JsonResponse
    {
        $current = Queue::where('status', 'serving')->first();
        $waiting = Queue::where('status', 'waiting')
            ->orderBy('id', 'asc')
            ->get(['id', 'queue_number', 'patient_name', 'status']);

        return response()->json([
            'current' => $current ? [
                'queue_number' => $current->queue_number,
                'patient_name' => $current->patient_name,
                'called_at'    => $current->called_at?->toIso8601String(),
                'called_time'  => $current->called_at?->format('H:i:s'),
            ] : null,
            'waiting'       => $waiting,
            'waiting_count' => $waiting->count(),
            'updated_at'    => now()->format('H:i:s'),
        ]);
    }

    public function takeTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['nullable', 'string', 'max:100'],
        ]);

        $queue = DB::transaction(function () use ($validated) {
            $lastQueue  = Queue::orderBy('id', 'desc')->lockForUpdate()->first();
            $nextNumber = $lastQueue ? ((int) substr($lastQueue->queue_number, 1)) + 1 : 1;

            return Queue::create([
                'queue_number' => 'A' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT),
                'patient_name' => $validated['patient_name'] ?: 'Pengunjung',
                'status'       => 'waiting',
            ]);
        });

        return back()->with('ticket', $queue->queue_number);
    }
}