<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    /** Pesan saat non-admin mencoba mengakses halaman admin. */
    private const MSG_ADMIN_ONLY = 'Akses ditolak. Halaman ini hanya untuk Admin.';

    /** Alamat halaman daftar kategori, dipakai ulang setelah tambah, ubah, dan hapus. */
    private const INDEX_URL = '/admin/categories';

    public function index(Request $request): View
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, self::MSG_ADMIN_ONLY);
        }

        $categories = Category::withCount('challenges')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, self::MSG_ADMIN_ONLY);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        Category::create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect(self::INDEX_URL)
            ->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, self::MSG_ADMIN_ONLY);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,' . $category->id],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect(self::INDEX_URL)
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, self::MSG_ADMIN_ONLY);
        }

        if ($category->challenges()->count() > 0) {
            return redirect(self::INDEX_URL)
                ->with('error', 'Kategori yang masih memiliki challenge tidak dapat dihapus.');
        }

        $category->delete();

        return redirect(self::INDEX_URL)
            ->with('success', 'Kategori berhasil dihapus.');
    }
}