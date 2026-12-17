<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBarangController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $kategoriId = $request->query('kategori_id');
        $kecamatanId = $request->query('kecamatan_id');

        $daftarBarang = Barang::query()
            ->with(['penjual', 'kategori', 'kecamatan.induk', 'fotoUtama'])
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($sub) use ($kataKunci) {
                    $sub->where('nama_barang', 'like', '%' . $kataKunci . '%')
                        ->orWhere('deskripsi', 'like', '%' . $kataKunci . '%')
                        ->orWhereHas('penjual', function ($userQuery) use ($kataKunci) {
                            $userQuery->where('name', 'like', '%' . $kataKunci . '%')
                                ->orWhere('username', 'like', '%' . $kataKunci . '%');
                        });
                });
            })
            ->when(in_array($statusFilter, ['tersedia', 'terjual'], true), function ($query) use ($statusFilter) {
                $query->where('status', $statusFilter);
            })
            ->when(! empty($kategoriId), function ($query) use ($kategoriId) {
                $query->where('kategori_id', (int) $kategoriId);
            })
            ->when(! empty($kecamatanId), function ($query) use ($kecamatanId) {
                $query->where('kecamatan_id', (int) $kecamatanId);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $kategoriList = Kategori::orderBy('nama_kategori')->get();
        $kecamatanList = Wilayah::with('induk')
            ->where('jenis_wilayah', 'kecamatan')
            ->orderBy('nama_wilayah')
            ->get();

        return view('admin.barang.index', compact(
            'daftarBarang',
            'kategoriList',
            'kecamatanList',
            'kataKunci',
            'statusFilter',
            'kategoriId',
            'kecamatanId'
        ));
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $nama = $barang->nama_barang;
        $barang->delete();

        return back()->with('status', 'Listing "' . $nama . '" berhasil diturunkan (take down) dari katalog.');
    }
}
