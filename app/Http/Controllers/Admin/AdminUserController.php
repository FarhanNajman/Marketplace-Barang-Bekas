<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $daftarPengguna = User::query()
            ->withCount([
                'barang',
                'barang as barang_tersedia_count' => fn ($q) => $q->where('status', 'tersedia'),
            ])
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($sub) use ($kataKunci) {
                    $sub->where('name', 'like', '%' . $kataKunci . '%')
                        ->orWhere('username', 'like', '%' . $kataKunci . '%')
                        ->orWhere('no_hp', 'like', '%' . $kataKunci . '%')
                        ->orWhere('email', 'like', '%' . $kataKunci . '%');
                });
            })
            ->when($statusFilter === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pengguna.index', compact(
            'daftarPengguna',
            'kataKunci',
            'statusFilter'
        ));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun dengan role Admin tidak dapat dinonaktifkan dari panel ini.');
        }

        $nextActiveState = ! $user->isActive();

        $user->forceFill([
            'is_active' => $nextActiveState,
            'dinonaktifkan_pada' => $nextActiveState ? null : now(),
        ])->save();

        $pesan = $nextActiveState
            ? 'Akun @' . $user->username . ' telah diaktifkan kembali.'
            : 'Akun @' . $user->username . ' telah dinonaktifkan (dibekukan).';

        return back()->with('status', $pesan);
    }
}
