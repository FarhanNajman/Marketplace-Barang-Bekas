<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminKategoriController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));

        $kategoriList = Kategori::query()
            ->withCount('barang')
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where('nama_kategori', 'like', '%' . $kataKunci . '%');
            })
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.kategori.index', [
            'kategoriList' => $kategoriList,
            'kataKunci' => $kataKunci,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori,nama_kategori'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori tersebut sudah ada.',
        ]);

        Kategori::create([
            'nama_kategori' => trim($validated['nama_kategori']),
        ]);

        return redirect()
            ->route('admin.kategori.index')
            ->with('status', 'Kategori baru berhasil ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategori->id),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori tersebut sudah digunakan kategori lain.',
        ]);

        $kategori->update([
            'nama_kategori' => trim($validated['nama_kategori']),
        ]);

        return redirect()
            ->route('admin.kategori.index')
            ->with('status', 'Kategori "' . $kategori->nama_kategori . '" berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->barang()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.kategori.index')
                ->with('error', 'Kategori "' . $kategori->nama_kategori . '" tidak dapat dihapus karena masih memiliki listing barang.');
        }

        $nama = $kategori->nama_kategori;
        $kategori->delete();

        return redirect()
            ->route('admin.kategori.index')
            ->with('status', 'Kategori "' . $nama . '" berhasil dihapus.');
    }
}
