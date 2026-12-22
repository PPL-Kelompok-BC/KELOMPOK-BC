<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StreakFreeze;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StreakFreezeController extends Controller
{
    private function ensureAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
    }

    public function index(): View
    {
        $this->ensureAdmin();

        $streakFreezes = StreakFreeze::with(['marker', 'resolver'])
            ->orderByDesc('freeze_date')
            ->get();

        return view('admin.streak-freezes.index', compact('streakFreezes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'freeze_date' => ['required', 'date', 'unique:streak_freezes,freeze_date'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'freeze_date.required' => 'Tanggal gangguan wajib diisi.',
            'freeze_date.date' => 'Format tanggal gangguan tidak valid.',
            'freeze_date.unique' => 'Tanggal freeze sudah terdaftar.',
            'reason.required' => 'Alasan gangguan wajib diisi.',
        ]);

        StreakFreeze::create([
            'freeze_date' => $validated['freeze_date'],
            'reason' => $validated['reason'],
            'marked_by' => Auth::id(),
            'status' => StreakFreeze::STATUS_ACTIVE,
        ]);

        return redirect()
            ->route('admin.streak-freezes.index')
            ->with('success', 'Tanggal freeze streak berhasil ditambahkan.');
    }

    public function resolve(StreakFreeze $streakFreeze): RedirectResponse
    {
        $this->ensureAdmin();

        if ($streakFreeze->isResolved()) {
            return redirect()
                ->route('admin.streak-freezes.index')
                ->with('success', 'Tanggal freeze streak sudah berstatus terselesaikan.');
        }

        $streakFreeze->update([
            'status' => StreakFreeze::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.streak-freezes.index')
            ->with('success', 'Status freeze streak berhasil diperbarui menjadi terselesaikan.');
    }
}