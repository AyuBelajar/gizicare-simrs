<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peringatan extends Model
{
    use Auditable;

    protected $table = 'peringatan';
    protected $primaryKey = 'id_peringatan';
    public $timestamps = false;   // created_at diisi otomatis oleh database
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public const JENIS = ['bentrok_alergi', 'sisa_makanan'];

    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat', 'id_rawat');
    }

    /** Peringatan yang belum ditangani — dipakai banner Monitoring (A8) & dashboard to-do (A2). */
    public function scopeBaru($query)
    {
        return $query->where('status', 'baru');
    }
}
