<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminWilayahController extends Controller
{
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $jenisFilter = trim((string) $request->query('jenis', ''));

        $wilayahList = Wilayah::query()
            ->with('induk.induk')
            ->withCount(['subWilayah', 'barang'])
            ->when(in_array($jenisFilter, ['provinsi', 'kabupaten_kota', 'kecamatan'], true), function ($query) use ($jenisFilter) {
                $query->where('jenis_wilayah', $jenisFilter);
            })
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where('nama_wilayah', 'like', '%' . $kataKunci . '%');
            })
            ->orderByRaw("FIELD(jenis_wilayah, 'provinsi', 'kabupaten_kota', 'kecamatan')")
            ->orderBy('nama_wilayah')
            ->paginate(20)
            ->withQueryString();

        $provinsiList = Wilayah::where('jenis_wilayah', 'provinsi')
            ->orderBy('nama_wilayah')
            ->get();

        $kabupatenList = Wilayah::with('induk')
            ->where('jenis_wilayah', 'kabupaten_kota')
            ->orderBy('nama_wilayah')
            ->get();

        return view('admin.wilayah.index', compact(
            'wilayahList',
            'provinsiList',
            'kabupatenList',
            'kataKunci',
            'jenisFilter'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_wilayah' => ['required', 'string', 'max:100'],
            'jenis_wilayah' => ['required', Rule::in(['provinsi', 'kabupaten_kota', 'kecamatan'])],
            'id_induk' => ['nullable', 'integer', 'exists:wilayah,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'nama_wilayah.required' => 'Nama wilayah wajib diisi.',
            'nama_wilayah.max' => 'Nama wilayah maksimal 100 karakter.',
            'jenis_wilayah.required' => 'Tingkat wilayah wajib dipilih.',
            'latitude.between' => 'Latitude harus berada di antara -90 hingga 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 hingga 180.',
        ]);

        $jenis = $validated['jenis_wilayah'];
        $idInduk = $validated['id_induk'] ?? null;

        if ($errorInduk = $this->validateIndukForJenis($jenis, $idInduk)) {
            return back()->withInput()->with('error', $errorInduk);
        }

        Wilayah::create([
            'nama_wilayah' => trim($validated['nama_wilayah']),
            'jenis_wilayah' => $jenis,
            'id_induk' => $jenis === 'provinsi' ? null : $idInduk,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
        ]);

        return redirect()
            ->route('admin.wilayah.index')
            ->with('status', 'Wilayah "' . trim($validated['nama_wilayah']) . '" berhasil ditambahkan.');
    }

    public function update(Request $request, Wilayah $wilayah): RedirectResponse
    {
        $validated = $request->validate([
            'nama_wilayah' => ['required', 'string', 'max:100'],
            'id_induk' => ['nullable', 'integer', 'exists:wilayah,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'nama_wilayah.required' => 'Nama wilayah wajib diisi.',
            'nama_wilayah.max' => 'Nama wilayah maksimal 100 karakter.',
            'latitude.between' => 'Latitude harus berada di antara -90 hingga 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 hingga 180.',
        ]);

        $idInduk = $wilayah->jenis_wilayah === 'provinsi'
            ? null
            : ($validated['id_induk'] ?? $wilayah->id_induk);

        if ($errorInduk = $this->validateIndukForJenis($wilayah->jenis_wilayah, $idInduk, $wilayah->id)) {
            return back()->with('error', $errorInduk);
        }

        $wilayah->update([
            'nama_wilayah' => trim($validated['nama_wilayah']),
            'id_induk' => $idInduk,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
        ]);

        return redirect()
            ->route('admin.wilayah.index', $request->only(['q', 'jenis', 'page']))
            ->with('status', 'Data wilayah "' . $wilayah->nama_wilayah . '" berhasil diperbarui.');
    }

    public function destroy(Wilayah $wilayah): RedirectResponse
    {
        if ($wilayah->subWilayah()->exists()) {
            return back()->with('error', 'Wilayah "' . $wilayah->nama_wilayah . '" tidak dapat dihapus karena masih memiliki sub-wilayah di bawahnya.');
        }

        if ($wilayah->barang()->withTrashed()->exists()) {
            return back()->with('error', 'Wilayah "' . $wilayah->nama_wilayah . '" tidak dapat dihapus karena masih digunakan oleh listing barang.');
        }

        $nama = $wilayah->nama_wilayah;
        $wilayah->delete();

        return back()->with('status', 'Wilayah "' . $nama . '" berhasil dihapus.');
    }

    protected function validateIndukForJenis(string $jenis, ?int $idInduk, ?int $selfId = null): ?string
    {
        if ($jenis === 'provinsi') {
            return null;
        }

        if (! $idInduk) {
            return $jenis === 'kabupaten_kota'
                ? 'Kabupaten/Kota wajib memilih Provinsi induk.'
                : 'Kecamatan wajib memilih Kabupaten/Kota induk.';
        }

        if ($selfId && $idInduk === $selfId) {
            return 'Wilayah tidak boleh menjadi induk bagi dirinya sendiri.';
        }

        $induk = Wilayah::find($idInduk);
        $expectedParentType = $jenis === 'kabupaten_kota' ? 'provinsi' : 'kabupaten_kota';

        if (! $induk || $induk->jenis_wilayah !== $expectedParentType) {
            return $jenis === 'kabupaten_kota'
                ? 'Induk Kabupaten/Kota harus berupa data Provinsi yang valid.'
                : 'Induk Kecamatan harus berupa data Kabupaten/Kota yang valid.';
        }

        return null;
    }
}
