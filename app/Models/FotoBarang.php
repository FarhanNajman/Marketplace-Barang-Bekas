<?php

namespace App\Models;

use App\Services\MediaStorageService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['barang_id', 'path_foto'])]
class FotoBarang extends Model
{
    protected $table = 'foto_barang';

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function urlFoto(): string
    {
        return MediaStorageService::resolveUrl($this->path_foto) ?? '';
    }
}

