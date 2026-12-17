<?php

namespace App\Models;

use App\Services\MediaStorageService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['room_chat_id', 'pengirim_id', 'reply_to_id', 'isi_pesan', 'lampiran_path', 'lampiran_tipe', 'dibaca_pada', 'dihapus_oleh_pembeli', 'dihapus_oleh_penjual'])]
class Pesan extends Model
{
    protected $table = 'pesan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function roomChat(): BelongsTo
    {
        return $this->belongsTo(RoomChat::class, 'room_chat_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function urlLampiran(): ?string
    {
        return MediaStorageService::resolveUrl($this->lampiran_path);
    }

    public function cuplikanRingkas(): string
    {
        $teks = trim((string) $this->isi_pesan);
        if ($teks !== '') {
            return $teks;
        }

        return match ($this->lampiran_tipe) {
            'gambar' => '[Mengirim Gambar]',
            'video' => '[Mengirim Video]',
            default => '',
        };
    }

    /**
     * Escape seluruh teks pesan secara aman terhadap XSS, lalu ubah URL http/https
     * menjadi tautan yang dapat diklik.
     */
    public function formatPesanHtml(): string
    {
        $escaped = e((string) $this->isi_pesan);

        return (string) preg_replace_callback(
            '/\bhttps?:\/\/[^\s<>"\']+/i',
            function (array $matches) {
                $rawUrl = $matches[0];
                $cleanUrl = rtrim($rawUrl, '.,;!?)');
                $trailing = substr($rawUrl, strlen($cleanUrl));

                return '<a href="' . $cleanUrl . '" target="_blank" rel="noopener noreferrer nofollow" class="chat-bubble-link">'
                    . $cleanUrl
                    . '</a>'
                    . $trailing;
            },
            $escaped
        );
    }
}
