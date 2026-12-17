<?php

namespace App\Console\Commands;

use App\Models\Barang;
use App\Models\Pesan;
use App\Services\MediaStorageService;
use Illuminate\Console\Command;

class BersihkanMediaLama extends Command
{
    /**
     * @var string
     */
    protected $signature = 'barantau:bersihkan-media
                            {--hari-chat=60 : Hapus lampiran chat yang lebih lama dari N hari}
                            {--hari-barang=30 : Hapus file foto barang yang sudah dihapus lebih dari N hari}';

    /**
     * @var string
     */
    protected $description = 'Bersihkan lampiran media chat lama dan foto barang yang sudah dihapus untuk menghemat penyimpanan hosting.';

    public function handle(MediaStorageService $mediaService): int
    {
        $hariChat = max(1, (int) $this->option('hari-chat'));
        $hariBarang = max(1, (int) $this->option('hari-barang'));

        $jumlahLampiranChat = 0;
        Pesan::whereNotNull('lampiran_path')
            ->where('created_at', '<', now()->subDays($hariChat))
            ->chunkById(100, function ($pesanList) use ($mediaService, &$jumlahLampiranChat) {
                foreach ($pesanList as $pesan) {
                    $mediaService->delete($pesan->lampiran_path);

                    $pesan->forceFill([
                        'lampiran_path' => null,
                        'lampiran_tipe' => null,
                        'isi_pesan' => trim((string) $pesan->isi_pesan) !== ''
                            ? $pesan->isi_pesan
                            : '[Lampiran media telah kedaluwarsa]',
                    ])->save();

                    $jumlahLampiranChat++;
                }
            });

        $jumlahFotoBarang = 0;
        Barang::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays($hariBarang))
            ->with('foto')
            ->chunkById(50, function ($barangList) use ($mediaService, &$jumlahFotoBarang) {
                foreach ($barangList as $barang) {
                    foreach ($barang->foto as $foto) {
                        $mediaService->delete($foto->path_foto);
                        $foto->delete();
                        $jumlahFotoBarang++;
                    }
                }
            });

        $this->info("Pembersihan selesai: {$jumlahLampiranChat} lampiran chat lama & {$jumlahFotoBarang} foto barang terhapus dibersihkan.");

        return self::SUCCESS;
    }
}
