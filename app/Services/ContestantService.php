<?php

namespace App\Services;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContestantService
{
    public function save(?Kontestan $contestant, array $input): void
    {
        $disk = Storage::disk('public');
        $file = $input['foto'] ?? null;
        unset($input['foto']);
        $newPhoto = $file instanceof UploadedFile ? $disk->putFile('kontestan', $file) : null;
        if ($newPhoto === false) {
            throw ValidationException::withMessages(['foto' => 'Foto gagal disimpan. Silakan coba lagi.']);
        }

        try {
            $oldPhoto = DB::transaction(function () use ($contestant, $input, $newPhoto): ?string {
                $target = (int) $input['periode_id'];
                $sources = [$target, $contestant?->periode_id ?? $target];
                $periods = PeriodeVoting::query()->whereKey($sources)->orderBy('id')->sharedLock()->get()->keyBy('id');
                $record = $contestant ? Kontestan::query()->lockForUpdate()->findOrFail($contestant->id) : new Kontestan;
                if (! $periods->has($target) || ($contestant && ! $periods->has($record->periode_id))) {
                    throw ValidationException::withMessages(['periode_id' => 'Periode berubah. Muat ulang halaman dan coba lagi.']);
                }

                $this->ensureEditable($periods[$target]);
                if ($contestant) {
                    $this->ensureEditable($periods[$record->periode_id]);
                    if (($record->kategori !== $input['kategori'] || (int) $record->periode_id !== $target)
                        && $this->hasVoteHistory($record)) {
                        throw ValidationException::withMessages(['kategori' => 'Kategori dan periode kontestan yang memiliki riwayat suara atau pesanan tidak dapat diubah.']);
                    }
                }

                $record->fill($input);
                $oldPhoto = $newPhoto ? $record->foto : null;
                if ($newPhoto) {
                    $record->foto = $newPhoto;
                }
                $record->save();

                return $oldPhoto;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($newPhoto) {
                $disk->delete($newPhoto);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['nomor_peserta' => 'Nomor peserta sudah digunakan pada kategori dan periode ini.']);
            }

            throw $exception;
        }

        if ($oldPhoto) {
            $disk->delete($oldPhoto);
        }
    }

    public function remove(Kontestan $contestant): void
    {
        $photo = DB::transaction(function () use ($contestant): ?string {
            $period = PeriodeVoting::query()->sharedLock()->findOrFail($contestant->periode_id);
            $record = Kontestan::query()->lockForUpdate()->findOrFail($contestant->id);
            if ((int) $record->periode_id !== $period->id) {
                throw ValidationException::withMessages(['kontestan' => 'Periode kontestan berubah. Muat ulang halaman dan coba lagi.']);
            }

            $this->ensureEditable($period);
            if ($this->hasVoteHistory($record)) {
                throw ValidationException::withMessages(['kontestan' => 'Kontestan yang memiliki riwayat suara atau pesanan tidak dapat dihapus.']);
            }

            $record->delete();

            return $record->foto;
        }, attempts: 3);

        if ($photo) {
            Storage::disk('public')->delete($photo);
        }
    }

    private function hasVoteHistory(Kontestan $contestant): bool
    {
        return $contestant->votes()->sharedLock()->first(['id']) !== null
            || $contestant->voteOrders()->sharedLock()->first(['id']) !== null;
    }

    private function ensureEditable(PeriodeVoting $period): void
    {
        if ($period->hasEnded()) {
            throw ValidationException::withMessages(['periode_id' => 'Kontestan pada periode yang sudah berakhir tidak dapat diubah.']);
        }
    }
}
