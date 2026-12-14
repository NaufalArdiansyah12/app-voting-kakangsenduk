<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'periode_id', 'nomor_peserta', 'nama', 'kategori', 'asal_instansi', 'foto',
    'tempat_lahir', 'tanggal_lahir', 'visi', 'misi', 'prestasi', 'deskripsi',
])]
class Kontestan extends Model
{
    protected $table = 'kontestan';

    /** @return BelongsTo<PeriodeVoting, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PeriodeVoting::class, 'periode_id');
    }

    /** @return HasMany<Voting, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Voting::class, 'kontestan_id');
    }

    public function voteOrders(): HasMany
    {
        return $this->hasMany(VoteOrder::class, 'kontestan_id');
    }

    public function scopeWithVoteTotals(Builder $query): Builder
    {
        return $query->withCount('votes')->withSum(
            ['voteOrders as paid_votes' => fn (Builder $orders) => $orders->where('status', 'paid')],
            'quantity',
        );
    }

    public function getHasVoteHistoryAttribute(): bool
    {
        return (bool) $this->votes_count || (bool) $this->vote_orders_exists;
    }

    public function getVoteTotalAttribute(): int
    {
        return (int) $this->votes_count + (int) $this->paid_votes;
    }

    public function publicProfile(): array
    {
        return [
            'id' => $this->id,
            'nomor_peserta' => $this->nomor_peserta,
            'nama' => $this->nama,
            'kategori' => $this->kategori,
            'asal_instansi' => $this->asal_instansi,
            'deskripsi' => $this->deskripsi,
            'foto_url' => $this->foto ? Storage::disk('public')->url($this->foto) : null,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }
}
