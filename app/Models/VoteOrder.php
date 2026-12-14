<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id', 'user_id', 'periode_id', 'kontestan_id', 'kategori', 'quantity', 'gross_amount',
    'status', 'supporter', 'comment', 'checkout_url', 'snap_token', 'expires_at', 'paid_at',
])]
class VoteOrder extends Model
{
    public const UNIT_PRICE = 2000;

    public const MAX_QUANTITY = 1000;

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function contestant(): BelongsTo
    {
        return $this->belongsTo(Kontestan::class, 'kontestan_id');
    }
}
