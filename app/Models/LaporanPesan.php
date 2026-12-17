<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pesan_id',
    'room_chat_id',
    'pelapor_id',
    'terlapor_id',
    'cuplikan_pesan',
    'alasan',
    'keterangan',
    'status',
    'catatan_admin',
    'ditangani_oleh',
    'ditangani_pada',
])]
class LaporanPesan extends Model
{
    protected $table = 'laporan_pesan';

    public const DAFTAR_ALASAN = [
        'penipuan_transfer' => 'Indikasi Penipuan / Arahkan Transaksi Mencurigakan',
        'kata_kasar' => 'Kata Kasar, Ancaman, atau Pelecehan',
        'spam_promosi' => 'Spam atau Promosi Tidak Terkait',
        'tautan_berbahaya' => 'Tautan / Link Phishing Mencurigakan',
        'lainnya' => 'Pelanggaran Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'ditangani_pada' => 'datetime',
        ];
    }

    public function pesan(): BelongsTo
    {
        return $this->belongsTo(Pesan::class, 'pesan_id');
    }

    public function roomChat(): BelongsTo
    {
        return $this->belongsTo(RoomChat::class, 'room_chat_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terlapor_id');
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
            'ditindaklanjuti' => 'Ditindaklanjuti',
            'diabaikan' => 'Diabaikan',
            default => 'Menunggu Tinjauan',
        };
    }
}
