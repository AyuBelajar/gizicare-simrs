<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatOrderDiet extends Model
{
    use Auditable;

    protected $table = 'riwayat_order_diet';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;   // waktu diisi otomatis oleh database
    protected $guarded = [];
    protected $casts = ['waktu' => 'datetime'];

    public function orderDiet(): BelongsTo
    {
        return $this->belongsTo(OrderDiet::class, 'id_order', 'id_order');
    }

    public function ahliGizi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
