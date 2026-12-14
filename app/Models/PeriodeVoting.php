<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_periode', 'tanggal_mulai', 'tanggal_selesai', 'status'])]
#[Hidden(['slot_aktif'])]
class PeriodeVoting extends Model
{
    protected $table = 'periode_voting';

    protected $attributes = ['status' => 'Nonaktif'];

    /** @return HasMany<Kontestan, $this> */
    public function contestants(): HasMany
    {
        return $this->hasMany(Kontestan::class, 'periode_id');
    }

    /** @return HasMany<Voting, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Voting::class, 'periode_id');
    }

    public function hasEnded(): bool
    {
        return $this->tanggal_selesai?->lessThanOrEqualTo(now()) ?? false;
    }

    public function isOpen(): bool
    {
        $now = now();

        return $this->status === 'Aktif' && $this->tanggal_mulai->lessThanOrEqualTo($now) && $this->tanggal_selesai->greaterThan($now);
    }

    public function summary(): array
    {
        $now = now();
        $phase = match (true) {
            $this->tanggal_selesai->lessThanOrEqualTo($now) => 'berakhir',
            $this->tanggal_mulai->greaterThan($now) => 'belum_dimulai',
            $this->status === 'Aktif' => 'terbuka',
            default => 'tertutup',
        };

        return [
            'id' => $this->id,
            'nama_periode' => $this->nama_periode,
            'tanggal_mulai' => $this->tanggal_mulai->toIso8601String(),
            'tanggal_selesai' => $this->tanggal_selesai->toIso8601String(),
            'status' => $this->status,
            'fase' => $phase,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }
}
