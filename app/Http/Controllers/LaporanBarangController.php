<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LaporanBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LaporanBarangController extends Controller
{
    /**
     * Simpan laporan pengguna terhadap suatu listing barang.
     */
    public function store(Request $request, Barang $barang): RedirectResponse
    {
        $userId = (int) Auth::id();

        if ($userId === (int) $barang->user_id) {
            return back()->with('error', 'Anda tidak dapat melaporkan listing milik Anda sendiri.');
        }

        $sudahMelaporMenunggu = LaporanBarang::where('barang_id', $barang->id)
            ->where('pelapor_id', $userId)
            ->where('status', 'menunggu')
            ->exists();

        if ($sudahMelaporMenunggu) {
            return back()->with('error', 'Anda sudah mengirimkan laporan untuk listing ini dan masih menunggu peninjauan admin.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', Rule::in(array_keys(LaporanBarang::DAFTAR_ALASAN))],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Silakan pilih alasan pelaporan terlebih dahulu.',
            'alasan.in' => 'Alasan pelaporan yang dipilih tidak valid.',
            'keterangan.max' => 'Keterangan tambahan maksimal 500 karakter.',
        ]);

        LaporanBarang::create([
            'barang_id' => $barang->id,
            'pelapor_id' => $userId,
            'alasan' => $validated['alasan'],
            'keterangan' => ! empty($validated['keterangan']) ? trim($validated['keterangan']) : null,
            'status' => 'menunggu',
        ]);

        return back()->with('status', 'Terima kasih. Laporan Anda telah dikirim dan akan segera ditinjau oleh Admin BARANTAU.');
    }
}
