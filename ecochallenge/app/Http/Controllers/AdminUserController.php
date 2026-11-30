<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * PBI-39: Menampilkan daftar akun pengguna
     * dan menyediakan pencarian berdasarkan username atau email.
     */
    public function index(Request $request): View
    {
        $keyword = $request->input('q');

        $users = User::query()
            ->select([
                'id',
                'name',
                'username',
                'email',
                'role',
                'is_active',
                'total_points',
            ])
            ->when($keyword, function ($query, $keyword) {
                $query->where(function ($search) use ($keyword) {
                    $search->where('username', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'keyword'));
    }
}
