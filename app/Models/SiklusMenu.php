<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiklusMenu extends Model
{
    use Auditable;

    protected $table = 'siklus_menu';
    protected $primaryKey = 'id_menu';
    public $timestamps = false;
    protected $guarded = [];

        /** Panjang satu siklus menu (hari). */
    public const JUMLAH_HARI = 10;

    /** Tanggal acuan hari ke-1 siklus. */
    private const TANGGAL_AWAL = '2026-01-01';

    /**
     * Hari ke berapa dalam siklus untuk tanggal tertentu (opsi A: berdasarkan kalender).
     * Contoh: SiklusMenu::hariKe() → hari ini; SiklusMenu::hariKe('2026-12-05').
     */
    public static function hariKe($tanggal = null): int
    {
        $selisih = (int) floor(
            \Illuminate\Support\Carbon::parse(self::TANGGAL_AWAL)
                ->diffInDays(\Illuminate\Support\Carbon::parse($tanggal ?? today())->startOfDay(), false)
        );

        return (($selisih % self::JUMLAH_HARI) + self::JUMLAH_HARI) % self::JUMLAH_HARI + 1;
    }

    /** Menu untuk tanggal tertentu. Contoh: SiklusMenu::untukTanggal(today())->where('id_diet', 3)->get() */
    public function scopeUntukTanggal($query, $tanggal = null)
    {
        return $query->where('hari_ke', self::hariKe($tanggal));
    }

    public function waktuMakan(): BelongsTo
    {
        return $this->belongsTo(WaktuMakan::class, 'id_waktu', 'id_waktu');
    }

    public function jenisDiet(): BelongsTo
    {
        return $this->belongsTo(JenisDiet::class, 'id_diet', 'id_diet');
    }
}