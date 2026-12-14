<?php

namespace Tests\Feature;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;
use App\Models\User;
use App\Models\Voting;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\DatabaseTestCase;

class VotingSchemaTest extends DatabaseTestCase
{
    public function test_votes_resolve_the_user_contestant_and_period(): void
    {
        $user = User::factory()->create();
        $period = $this->createPeriod();
        $kakang = $this->createContestant($period);
        $senduk = $this->createContestant($period, 'Senduk');
        $otherPeriod = $this->createPeriod();
        $otherKakang = $this->createContestant($otherPeriod);

        $vote = $this->createVote($user, $kakang);
        $this->createVote($user, $senduk);
        $this->createVote($user, $otherKakang);

        $this->assertTrue($vote->user->is($user));
        $this->assertTrue($vote->contestant->is($kakang));
        $this->assertTrue($vote->period->is($period));
        $this->assertTrue($kakang->period->is($period));
        $this->assertSame(3, $user->votes()->count());
        $this->assertSame(1, $kakang->votes()->count());
        $this->assertSame(2, $period->votes()->count());
        $this->assertSame(2, $period->contestants()->count());
        $this->assertSame('pemilih', $user->refresh()->role);
        $this->assertSame('Aktif', $user->status);
    }

    public function test_a_second_vote_in_the_same_category_and_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $period = $this->createPeriod();
        $first = $this->createContestant($period);
        $second = $this->createContestant($period, number: '02');
        $this->createVote($user, $first);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createVote($user, $second);
    }

    public function test_a_vote_for_a_contestant_in_a_different_period_is_rejected(): void
    {
        $contestant = $this->createContestant($this->createPeriod());
        $otherPeriod = $this->createPeriod();
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        Voting::create([
            'user_id' => $user->id,
            'kontestan_id' => $contestant->id,
            'periode_id' => $otherPeriod->id,
            'kategori' => $contestant->kategori,
        ]);
    }

    public function test_only_one_period_can_be_active_at_a_time(): void
    {
        $this->createPeriod('Aktif');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createPeriod('Aktif');
    }

    private function createPeriod(string $status = 'Nonaktif'): PeriodeVoting
    {
        return PeriodeVoting::create([
            'nama_periode' => 'Periode uji',
            'tanggal_mulai' => '2026-12-01 00:00:00',
            'tanggal_selesai' => '2026-12-15 00:00:00',
            'status' => $status,
        ]);
    }

    private function createContestant(PeriodeVoting $period, string $category = 'Kakang', string $number = '01'): Kontestan
    {
        return $period->contestants()->create([
            'nomor_peserta' => $number,
            'nama' => 'Peserta uji',
            'kategori' => $category,
            'asal_instansi' => 'Instansi uji',
        ]);
    }

    private function createVote(User $user, Kontestan $contestant): Voting
    {
        return $user->votes()->create([
            'kontestan_id' => $contestant->id,
            'periode_id' => $contestant->periode_id,
            'kategori' => $contestant->kategori,
        ]);
    }
}
