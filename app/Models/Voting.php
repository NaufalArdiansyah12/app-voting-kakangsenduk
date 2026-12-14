<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'kontestan_id', 'periode_id', 'kategori'])]
class Voting extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'voting';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Kontestan, $this> */
    public function contestant(): BelongsTo
    {
        return $this->belongsTo(Kontestan::class, 'kontestan_id');
    }

    /** @return BelongsTo<PeriodeVoting, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PeriodeVoting::class, 'periode_id');
    }
}
