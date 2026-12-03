<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderDiet extends Model
{
    use Auditable;

    protected $table = 'order_diet';
    protected $primaryKey = 'id_order';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['tgl_mulai' => 'date', 'tgl_selesai' => 'date'];

    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat', 'id_rawat');
    }

    public function jenisDiet(): BelongsTo
    {
        return $this->belongsTo(JenisDiet::class, 'id_diet', 'id_diet');
    }

    public function bentukMakanan(): BelongsTo
    {
        return $this->belongsTo(BentukMakanan::class, 'id_bentuk', 'id_bentuk');
    }

    public function ahliGizi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatOrderDiet::class, 'id_order', 'id_order')->orderByDesc('waktu');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Order diet yang berlaku pada tanggal tertentu.
     * Dipakai rekap porsi & etiket dapur (B1, B2) dan Laporan (D2) — pakai scope ini,
     * jangan tulis ulang query-nya, supaya hasilnya sama di semua halaman.
     * Contoh: OrderDiet::berlakuPada(today())->with('jenisDiet', 'bentukMakanan')->get()
     */
    public function scopeBerlakuPada($query, $tanggal = null)
    {
        $tanggal ??= today();

        return $query->where('status', 'aktif')
            ->whereDate('tgl_mulai', '<=', $tanggal)
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tgl_selesai')->orWhereDate('tgl_selesai', '>=', $tanggal);
            });
    }
}
