<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetrikHarian extends Model
{
    protected $table = 'metrik_harian';

    protected $fillable = [
        'nomor_whatsapp_id', 'tanggal', 'pesan_masuk', 'pesan_keluar', 'balasan_ai',
        'balasan_manusia', 'belum_dibalas', 'rata_waktu_balas', 'prospek_baru', 'konversi',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }

    public function nomorWhatsapp(): BelongsTo
    {
        return $this->belongsTo(NomorWhatsapp::class, 'nomor_whatsapp_id');
    }
}
