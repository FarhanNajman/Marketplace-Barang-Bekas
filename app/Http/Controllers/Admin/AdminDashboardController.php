<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LaporanBarang;
use App\Models\RoomChat;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $hariIni = Carbon::today();
        $hariIniIso = $hariIni->toDateString();

        $durasiHari = (int) $request->query('durasi', 7);
        if (! in_array($durasiHari, [7, 14, 30, 90], true)) {
            $durasiHari = 7;
        }

        $pakaiRentangKalender = $request->filled('tanggal_mulai') || $request->filled('tanggal_selesai');

        if ($pakaiRentangKalender) {
            try {
                $tanggalSelesai = $request->filled('tanggal_selesai')
                    ? Carbon::parse((string) $request->query('tanggal_selesai'))->startOfDay()
                    : $hariIni->copy();
            } catch (\Throwable) {
                $tanggalSelesai = $hariIni->copy();
            }

            if ($tanggalSelesai->gt($hariIni)) {
                $tanggalSelesai = $hariIni->copy();
            }

            try {
                $tanggalMulai = $request->filled('tanggal_mulai')
                    ? Carbon::parse((string) $request->query('tanggal_mulai'))->startOfDay()
                    : $tanggalSelesai->copy()->subDays($durasiHari - 1);
            } catch (\Throwable) {
                $tanggalMulai = $tanggalSelesai->copy()->subDays($durasiHari - 1);
            }

            if ($tanggalMulai->gt($tanggalSelesai)) {
                $tanggalMulai = $tanggalSelesai->copy();
            }

            if ($tanggalMulai->diffInDays($tanggalSelesai) > 365) {
                $tanggalMulai = $tanggalSelesai->copy()->subDays(365);
            }
        } else {
            $tanggalSelesai = $hariIni->copy();
            $tanggalMulai = $hariIni->copy()->subDays($durasiHari - 1);
        }

        $jumlahHariTerpilih = $tanggalMulai->diffInDays($tanggalSelesai) + 1;
        $tanggalMulaiIso = $tanggalMulai->toDateString();
        $tanggalSelesaiIso = $tanggalSelesai->toDateString();
        $totalPengguna = User::where('role', '!=', 'admin')->count();
        $totalPenggunaAktif = User::where('role', '!=', 'admin')->where('is_active', true)->count();
        $totalPenggunaNonaktif = User::where('role', '!=', 'admin')->where('is_active', false)->count();

        $totalBarangTersedia = Barang::where('status', 'tersedia')->count();
        $totalBarangTerjual = Barang::where('status', 'terjual')->count();
        $totalRoomChat = RoomChat::count();
        $totalKategori = Kategori::count();
        $totalKecamatan = Wilayah::where('jenis_wilayah', 'kecamatan')->count();
        $jumlahLaporanMenunggu = LaporanBarang::where('status', 'menunggu')->count();

        $topKategori = Kategori::withCount('barang')
            ->orderByDesc('barang_count')
            ->orderBy('nama_kategori')
            ->take(5)
            ->get();

        $topKecamatan = Wilayah::with('induk')
            ->where('jenis_wilayah', 'kecamatan')
            ->withCount('barang')
            ->orderByDesc('barang_count')
            ->orderBy('nama_wilayah')
            ->take(5)
            ->get();

        $barangTerbaru = Barang::with(['penjual', 'kategori', 'kecamatan.induk', 'fotoUtama'])
            ->latest('id')
            ->take(6)
            ->get();

        $penggunaTerbaru = User::where('role', '!=', 'admin')
            ->withCount('barang')
            ->latest('id')
            ->take(5)
            ->get();

        // Data grafik aktivitas sesuai rentang tanggal kalender / durasi terpilih
        $labelGrafik = [];
        $barangGrafik = [];
        $barangTerjualGrafik = [];
        $chatGrafik = [];
        $akunGrafik = [];

        foreach (CarbonPeriod::create($tanggalMulai, $tanggalSelesai) as $tanggal) {
            $labelGrafik[] = $tanggal->translatedFormat('d M');
            $barangGrafik[] = Barang::whereDate('created_at', $tanggal)->count();
            $barangTerjualGrafik[] = Barang::where('status', 'terjual')->whereDate('updated_at', $tanggal)->count();
            $chatGrafik[] = RoomChat::whereDate('created_at', $tanggal)->count();
            $akunGrafik[] = User::where('role', '!=', 'admin')->whereDate('created_at', $tanggal)->count();
        }

        return view('admin.dashboard', compact(
            'totalPengguna',
            'totalPenggunaAktif',
            'totalPenggunaNonaktif',
            'totalBarangTersedia',
            'totalBarangTerjual',
            'totalRoomChat',
            'totalKategori',
            'totalKecamatan',
            'jumlahLaporanMenunggu',
            'topKategori',
            'topKecamatan',
            'barangTerbaru',
            'penggunaTerbaru',
            'durasiHari',
            'pakaiRentangKalender',
            'jumlahHariTerpilih',
            'hariIniIso',
            'tanggalMulaiIso',
            'tanggalSelesaiIso',
            'labelGrafik',
            'barangGrafik',
            'barangTerjualGrafik',
            'chatGrafik',
            'akunGrafik'
        ));
    }
}
