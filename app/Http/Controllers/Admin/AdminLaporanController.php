<?php

namespace App\Http\Controllers\Admin;

use App\Events\PesanChatTerkirim;
use App\Http\Controllers\Controller;
use App\Models\LaporanBarang;
use App\Models\LaporanPesan;
use App\Models\Pesan;
use App\Models\RoomChat;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AdminLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $alasanFilter = trim((string) $request->query('alasan', ''));
        $kataKunci = trim((string) $request->query('q', ''));

        $daftarLaporan = LaporanBarang::query()
            ->with(['barang.penjual', 'barang.fotoUtama', 'pelapor', 'penangan'])
            ->when(in_array($statusFilter, ['menunggu', 'ditindaklanjuti', 'diabaikan'], true), function ($query) use ($statusFilter) {
                $query->where('status', $statusFilter);
            })
            ->when(array_key_exists($alasanFilter, LaporanBarang::DAFTAR_ALASAN), function ($query) use ($alasanFilter) {
                $query->where('alasan', $alasanFilter);
            })
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($sub) use ($kataKunci) {
                    $sub->where('keterangan', 'like', '%' . $kataKunci . '%')
                        ->orWhereHas('barang', function ($b) use ($kataKunci) {
                            $b->withTrashed()->where('nama_barang', 'like', '%' . $kataKunci . '%');
                        })
                        ->orWhereHas('pelapor', function ($u) use ($kataKunci) {
                            $u->where('name', 'like', '%' . $kataKunci . '%')
                                ->orWhere('username', 'like', '%' . $kataKunci . '%');
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $jumlahMenunggu = LaporanBarang::where('status', 'menunggu')->count();
        $daftarAlasan = LaporanBarang::DAFTAR_ALASAN;

        $daftarLaporanPesan = LaporanPesan::with(['pelapor', 'terlapor', 'penangan'])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest('id')
            ->take(20)
            ->get();

        $jumlahLaporanPesanMenunggu = LaporanPesan::where('status', 'menunggu')->count();

        return view('admin.laporan.index', compact(
            'daftarLaporan',
            'jumlahMenunggu',
            'daftarAlasan',
            'daftarLaporanPesan',
            'jumlahLaporanPesanMenunggu',
            'statusFilter',
            'alasanFilter',
            'kataKunci'
        ));
    }

    public function abaikanPesan(Request $request, LaporanPesan $laporanPesan, WebPushService $webPushService): RedirectResponse
    {
        $laporanPesan->update([
            'status' => 'diabaikan',
            'catatan_admin' => 'Setelah peninjauan, pesan tidak melanggar ketentuan BARANTAU.',
            'ditangani_oleh' => Auth::id(),
            'ditangani_pada' => now(),
        ]);

        $this->kirimNotifikasiPesanKePelapor(
            new LaporanBarang([
                'id' => $laporanPesan->id,
                'pelapor_id' => $laporanPesan->pelapor_id,
                'alasan' => $laporanPesan->labelAlasan(),
            ]),
            'diabaikan',
            'Laporan pesan Anda (#P' . $laporanPesan->id . ') telah ditinjau oleh Admin BARANTAU.',
            $webPushService
        );

        return back()->with('status', 'Laporan pesan #' . $laporanPesan->id . ' telah ditandai diabaikan.');
    }

    public function tindaklanjutiPesan(Request $request, LaporanPesan $laporanPesan, WebPushService $webPushService): RedirectResponse
    {
        $terlapor = $laporanPesan->terlapor;
        if ($terlapor && ! $terlapor->isAdmin() && $terlapor->isActive()) {
            $terlapor->forceFill([
                'is_active' => false,
                'dinonaktifkan_pada' => now(),
            ])->save();
        }

        $laporanPesan->update([
            'status' => 'ditindaklanjuti',
            'catatan_admin' => 'Akun pengirim pesan telah dinonaktifkan oleh admin.',
            'ditangani_oleh' => Auth::id(),
            'ditangani_pada' => now(),
        ]);

        $this->kirimNotifikasiPesanKePelapor(
            new LaporanBarang([
                'id' => $laporanPesan->id,
                'pelapor_id' => $laporanPesan->pelapor_id,
                'alasan' => $laporanPesan->labelAlasan(),
            ]),
            'ditindaklanjuti',
            'Laporan pesan Anda (#P' . $laporanPesan->id . ') telah ditindaklanjuti dan akun pelanggar telah dinonaktifkan.',
            $webPushService
        );

        return back()->with('status', 'Laporan pesan #' . $laporanPesan->id . ' ditindaklanjuti dan akun pengirim dinonaktifkan.');
    }

    public function abaikan(Request $request, LaporanBarang $laporan, WebPushService $webPushService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $catatan = ! empty($validated['catatan_admin']) ? trim($validated['catatan_admin']) : null;

        $laporan->update([
            'status' => 'diabaikan',
            'catatan_admin' => $catatan,
            'ditangani_oleh' => Auth::id(),
            'ditangani_pada' => now(),
        ]);

        $this->kirimNotifikasiPesanKePelapor($laporan, 'diabaikan', $catatan, $webPushService);

        return back()->with('status', 'Laporan #' . $laporan->id . ' telah ditandai sebagai diabaikan dan pemberitahuan dikirim ke pelapor.');
    }

    public function tindaklanjuti(Request $request, LaporanBarang $laporan, WebPushService $webPushService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $barang = $laporan->barang;
        if ($barang && ! $barang->trashed()) {
            $barang->delete();
        }

        $catatan = ! empty($validated['catatan_admin'])
            ? trim($validated['catatan_admin'])
            : 'Listing diturunkan oleh admin karena melanggar ketentuan.';

        $laporanMenungguTerkait = LaporanBarang::with('barang')
            ->where('barang_id', $laporan->barang_id)
            ->where('status', 'menunggu')
            ->get();

        foreach ($laporanMenungguTerkait as $itemLaporan) {
            $itemLaporan->update([
                'status' => 'ditindaklanjuti',
                'catatan_admin' => $catatan,
                'ditangani_oleh' => Auth::id(),
                'ditangani_pada' => now(),
            ]);

            $this->kirimNotifikasiPesanKePelapor($itemLaporan, 'ditindaklanjuti', $catatan, $webPushService);
        }

        return back()->with('status', 'Listing terkait telah diturunkan, laporan ditandai ditindaklanjuti, dan pemberitahuan otomatis dikirim ke pelapor.');
    }

    /**
     * Kirim pesan otomatis ke room chat pelapor mengenai hasil peninjauan laporan oleh Admin.
     */
    protected function kirimNotifikasiPesanKePelapor(
        LaporanBarang $laporan,
        string $keputusan,
        ?string $catatan,
        WebPushService $webPushService
    ): void {
        $adminId = (int) Auth::id();
        $pelaporId = (int) $laporan->pelapor_id;

        if ($pelaporId <= 0 || $pelaporId === $adminId) {
            return;
        }

        $roomChat = RoomChat::whereNull('barang_id')
            ->where('pembeli_id', $pelaporId)
            ->first();

        if (! $roomChat) {
            $roomChat = RoomChat::create([
                'barang_id' => null,
                'pembeli_id' => $pelaporId,
                'penjual_id' => $adminId,
            ]);
        }

        $namaBarang = $laporan->barang?->nama_barang ?? 'Listing Barang';
        $labelAlasan = $laporan->labelAlasan();

        $isiPesan = $keputusan === 'ditindaklanjuti'
            ? "Pembaruan Laporan Iklan (#{$laporan->id})\n"
                . "Listing: {$namaBarang}\n"
                . "Alasan: {$labelAlasan}\n"
                . "Keputusan Admin: Ditindaklanjuti — Iklan telah diturunkan dari katalog BARANTAU."
            : "Pembaruan Laporan Iklan (#{$laporan->id})\n"
                . "Listing: {$namaBarang}\n"
                . "Alasan: {$labelAlasan}\n"
                . "Keputusan Admin: Diabaikan — Setelah peninjauan, iklan tetap diizinkan tayang.";

        if (! empty($catatan)) {
            $isiPesan .= "\nCatatan Admin: {$catatan}";
        }

        $pesan = Pesan::create([
            'room_chat_id' => $roomChat->id,
            'pengirim_id' => $adminId,
            'isi_pesan' => $isiPesan,
            'dibaca_pada' => null,
        ]);

        $pesan->load('pengirim');
        $roomChat->touch();

        $unreadCountPelapor = Pesan::where('pengirim_id', '!=', $pelaporId)
            ->whereNull('dibaca_pada')
            ->whereHas('roomChat', function ($q) use ($pelaporId) {
                $q->where('pembeli_id', $pelaporId)
                    ->orWhere('penjual_id', $pelaporId);
            })
            ->count();

        try {
            broadcast(new PesanChatTerkirim(
                $pesan,
                $pelaporId,
                'Pembaruan Laporan BARANTAU',
                $unreadCountPelapor
            ))->toOthers();
        } catch (Throwable) {
            // Tetap simpan pesan meski daemon Reverb sedang tidak aktif
        }

        $webPushService->sendToUser(
            $pelaporId,
            [
                'title' => 'Pembaruan Laporan BARANTAU',
                'body' => 'Admin telah meninjau laporan Anda mengenai "' . Str::limit($namaBarang, 45) . '".',
                'url' => route('chat.show', $roomChat->id),
                'room_chat_id' => (int) $roomChat->id,
                'tag' => 'barantau-chat-room-' . $roomChat->id,
                'timestamp' => now()->timestamp * 1000,
            ],
            $adminId
        );
    }
}
