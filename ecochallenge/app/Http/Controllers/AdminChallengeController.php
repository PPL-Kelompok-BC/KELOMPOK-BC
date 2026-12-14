<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChallengeRequest;
use App\Http\Requests\UpdateChallengeRequest;
use App\Models\Category;
use App\Models\Challenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminChallengeController extends Controller
{
    /**
     * PBI-08: Menampilkan daftar challenge untuk admin.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $status = $request->query('status', 'all');

        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $challenges = Challenge::with('category')
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderBy('title')
            ->get();

        return view('admin.challenges.index', compact(
            'challenges',
            'status'
        ));
    }

    /**
     * PBI-09: Menampilkan formulir tambah challenge.
     */
    public function create(): View
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.challenges.create', compact('categories'));
    }

    /**
     * PBI-09: Menyimpan challenge baru.
     */
    public function store(StoreChallengeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Challenge::create([
            ...$validated,
            'created_by' => auth()->id(),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()
            ->route('admin.challenges.index')
            ->with('success', 'Challenge berhasil ditambahkan.');
    }

    /**
     * PBI-10: Menampilkan formulir edit challenge.
     */
    public function edit(Challenge $challenge): View
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $categories = Category::where('is_active', true)
            ->orWhere('id', $challenge->category_id)
            ->orderBy('name')
            ->get();

        return view('admin.challenges.edit', compact(
            'challenge',
            'categories'
        ));
    }

    /**
     * PBI-10: Memvalidasi dan menyimpan perubahan challenge.
     */
    public function update(UpdateChallengeRequest $request, Challenge $challenge): RedirectResponse
    {
        // Poin klaim yang sudah tersimpan tidak ikut berubah.
        $challenge->update($request->validated());

        return redirect()
            ->route('admin.challenges.index')
            ->with('success', 'Challenge berhasil diperbarui.');
    }

    /**
     * PBI-11: Menonaktifkan challenge.
     */
    public function deactivate(Challenge $challenge): RedirectResponse
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $challenge->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.challenges.index')
            ->with('success', 'Challenge berhasil dinonaktifkan.');
    }

    /**
     * PBI-11: Mengaktifkan kembali challenge.
     */
    public function activate(Challenge $challenge): RedirectResponse
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $challenge->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.challenges.index')
            ->with('success', 'Challenge berhasil diaktifkan kembali.');
    }
}
