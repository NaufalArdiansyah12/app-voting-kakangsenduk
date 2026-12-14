<?php

namespace App\Services;

use App\Models\PeriodeVoting;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VotingPeriodService
{
    public function options(): Collection
    {
        return PeriodeVoting::query()->latest('tanggal_mulai')->latest('id')->get()
            ->map(fn (PeriodeVoting $period) => $period->summary());
    }

    public function current(?int $id = null): ?PeriodeVoting
    {
        if ($id !== null) {
            return PeriodeVoting::query()->findOrFail($id);
        }

        return PeriodeVoting::query()->where('slot_aktif', 1)->first()
            ?? PeriodeVoting::query()->latest('tanggal_mulai')->latest('id')->first();
    }

    public function publicPeriod(?int $id = null): ?PeriodeVoting
    {
        $current = $this->current();
        if ($id === null || $current?->id === $id) {
            return $current;
        }

        $period = $this->current($id);
        abort_unless($period->hasEnded(), 404);

        return $period;
    }

    public function save(?PeriodeVoting $period, array $input): void
    {
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $field) {
            $input[$field] = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $input[$field], 'Asia/Jakarta')->utc();
        }

        $this->write($period, $input);
    }

    public function setStatus(PeriodeVoting $period, string $status): void
    {
        $this->write($period, ['status' => $status]);
    }

    private function write(?PeriodeVoting $period, array $changes): void
    {
        try {
            DB::transaction(function () use ($period, $changes): void {
                $record = $period ? PeriodeVoting::query()->lockForUpdate()->findOrFail($period->id) : new PeriodeVoting;
                if ($record->hasEnded() && $changes !== ['status' => 'Nonaktif']) {
                    throw ValidationException::withMessages(['periode' => 'Periode yang sudah berakhir tidak dapat diubah atau dibuka kembali.']);
                }

                $record->fill($changes);
                if (array_key_exists('tanggal_selesai', $changes) && $record->hasEnded()) {
                    throw ValidationException::withMessages(['tanggal_selesai' => 'Jadwal selesai harus berada di masa depan.']);
                }

                $record->save();
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['status' => 'Nonaktifkan periode lain sebelum mengaktifkan periode ini.']);
        }
    }
}
