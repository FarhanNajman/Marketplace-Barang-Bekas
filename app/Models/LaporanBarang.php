<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'barang_id',
    'pelapor_id',
    'alasan',
    'keterangan',
    'status',
    'catatan_admin',
    'ditangani_oleh',
    'ditangani_pada',
])]
class LaporanBarang extends Model
{
    protected $table = 'laporan_barang';

    public const DAFTAR_ALASAN = [
        'penipuan' => 'Indikasi Penipuan',
        'barang_terlarang' => 'Barang Terlarang / Ilegal',
        'sudah_terjual' => 'Barang Sudah Terjual Tapi Masih Tayang',
        'informasi_menyesatkan' => 'Foto, Harga, atau Deskripsi Menyesatkan',
        'spam_duplikat' => 'Spam atau Listing Duplikat',
        'lainnya' => 'Alasan Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'ditangani_pada' => 'datetime',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function labelAlasan(): string
    {
        return self::DAFTAR_ALASAN[$this->alasan] ?? $this->alasan;
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'ditindaklanjuti' => 'Ditindaklanjuti (Listing Diturunkan)',
            'diabaikan' => 'Diabaikan',
            default => 'Menunggu Tinjauan',
        };
    }
}
