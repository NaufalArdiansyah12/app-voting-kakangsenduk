<?php

namespace Tests\Feature;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\DatabaseTestCase;
use ZipArchive;

class AdminBackendTest extends DatabaseTestCase
{
    public function test_period_creation_uses_jakarta_time_and_finalization_freezes_the_period(): void
    {
        $this->travelTo(now('UTC')->setDate(2027, 1, 2)->setTime(1, 30));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->withoutVite();
        $input = [
            'nama_periode' => 'Periode 2027', 'tanggal_mulai' => '2027-01-02T08:00',
            'tanggal_selesai' => '2027-01-02T09:00', 'status' => 'Aktif',
        ];
        $storeUrl = route('admin.periods.store');

        $this->post($storeUrl, array_replace($input, ['tanggal_selesai' => '2027-01-02T07:00']))->assertSessionHasErrors('tanggal_selesai');
        $this->post($storeUrl, $input)->assertRedirect(route('admin.periods.index'));
        $period = PeriodeVoting::query()->sole();
        $this->assertSame('2027-01-02 01:00:00', $period->tanggal_mulai->toDateTimeString());
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('periode.fase', 'terbuka'));
        $this->get(route('admin.periods.index'))->assertInertia(fn (Assert $page) => $page->component('admin/Periods')->where('periode.data.0.id', $period->id));
        $this->post($storeUrl, $input)->assertSessionHasErrors('status');
        $this->patch(route('admin.periods.deactivate', $period))->assertRedirect(route('admin.periods.index'));
        $this->assertFalse($period->refresh()->isOpen());
        $this->patch(route('admin.periods.activate', $period))->assertRedirect(route('admin.periods.index'));
        $this->assertTrue($period->refresh()->isOpen());
        $this->travelTo($period->tanggal_selesai);
        $this->patch(route('admin.periods.update', $period), $input)->assertSessionHasErrors('periode');
        $this->patch(route('admin.periods.activate', $period))->assertSessionHasErrors('periode');
    }

    public function test_contestant_crud_replaces_photos_and_protects_vote_history(): void
    {
        Storage::fake('public');
        $period = $this->period();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->withoutVite();
        $data = [
            'periode_id' => $period->id, 'nomor_peserta' => '01', 'nama' => 'Arif', 'kategori' => 'Kakang',
            'asal_instansi' => 'Sekolah Uji',
        ];
        $store = route('admin.contestants.store');
        $this->post($store, $data + ['foto' => UploadedFile::fake()->createWithContent('bukan-foto.txt', 'Teks biasa')])
            ->assertSessionHasErrors('foto');
        $this->post($store, $data + ['foto' => $this->image()])->assertRedirect();
        $contestant = Kontestan::query()->sole();
        $original = $contestant->foto;
        Storage::disk('public')->assertExists($original);
        $this->post($store, $data)->assertSessionHasErrors('nomor_peserta');
        $edit = route('admin.contestants.update', $contestant);
        $this->post($edit, array_replace($data, ['_method' => 'PATCH', 'foto' => $this->image(), 'nama' => 'Arif Baru']))->assertRedirect();
        $contestant->refresh();
        $this->assertSame('Arif Baru', $contestant->nama);
        Storage::disk('public')->assertMissing($original);
        Storage::disk('public')->assertExists($contestant->foto);
        $this->get(route('contestants.index', ['keyword' => 'Arif', 'kategori' => 'Kakang']))
            ->assertInertia(fn (Assert $page) => $page->where('kontestan.total', 1));
        $this->get(route('contestants.show', $contestant))->assertInertia(fn (Assert $page) => $page
            ->where('kontestan.nama', 'Arif Baru')->missing('kontestan.foto'));
        $this->get(route('contestants.show', 9999))->assertNotFound();

        User::factory()->create()->votes()->create(['kontestan_id' => $contestant->id, 'periode_id' => $period->id, 'kategori' => 'Kakang']);
        $this->get(route('admin.contestants.index', ['periode_id' => $period->id]))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Contestants')->where('kontestan.data.0.jumlah_suara', 1)->where('pilihan_periode.0.id', $period->id));
        $this->get(route('admin.contestants.edit', $contestant))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Contestants')->where('editor.mode', 'edit')->where('editor.record.jumlah_suara', 1)
            ->where('periode.id', $period->id));
        $this->get(route('contestants.index'))->assertInertia(fn (Assert $page) => $page->missing('kontestan.data.0.jumlah_suara'));
        $this->patch($edit, array_replace($data, ['kategori' => 'Senduk']))->assertSessionHasErrors('kategori');
        $this->delete(route('admin.contestants.destroy', $contestant))->assertSessionHasErrors('kontestan');
        $this->assertDatabaseCount('voting', 1);
        $this->post($store, array_replace($data, ['nomor_peserta' => '02']))->assertRedirect();
        $unused = Kontestan::query()->where('nomor_peserta', '02')->sole();
        $this->delete(route('admin.contestants.destroy', $unused))->assertRedirect();
        $this->assertModelMissing($unused);
    }

    public function test_contestant_dialog_routes_keep_list_context_and_validation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->withoutVite();
        $period = $this->period();
        $list = ['periode_id' => $period->id, 'keyword' => 'Nala', 'kategori' => 'Senduk'];
        $create = route('admin.contestants.create', $list);

        $this->get($create)->assertInertia(fn (Assert $page) => $page->component('admin/Contestants')
            ->where('editor.mode', 'create')->where('filter.keyword', 'Nala')->where('filter.kategori', 'Senduk'));
        $this->from($create)->post(route('admin.contestants.store', $list), ['periode_id' => $period->id])
            ->assertRedirect($create)->assertSessionHasErrors('nama');
        $this->post(route('admin.contestants.store', $list), [
            'periode_id' => $period->id, 'nomor_peserta' => '01', 'nama' => 'Nala',
            'kategori' => 'Senduk', 'asal_instansi' => 'Sanggar uji',
        ])->assertRedirect(route('admin.contestants.index', $list));
        $this->get(route('admin.contestants.index', $list))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Contestants')->where('editor', null)->where('kontestan.data.0.nama', 'Nala'));
    }

    public function test_voter_status_can_be_changed_by_admin_and_revokes_voting_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $voter = User::factory()->create();
        $this->actingAs($admin)->withoutVite();

        $this->get(route('admin.voters.index'))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Voters')->where('pemilih.total', 1)->where('pemilih.data.0.id', $voter->id)->missing('pemilih.data.0.password'));
        $this->patch(route('admin.voters.update', $admin), ['status' => 'Nonaktif'])->assertForbidden();
        $this->patch(route('admin.voters.update', $voter), ['status' => 'Nonaktif', 'keyword' => $voter->nama])
            ->assertRedirect(route('admin.voters.index', ['keyword' => $voter->nama]));
        $this->actingAs($voter->refresh())->get(route('voting.show'))->assertForbidden();
    }

    public function test_reports_and_exports_are_scoped_and_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $voter = User::factory()->create();
        $period = $this->period();
        $contestant = $period->contestants()->create([
            'nomor_peserta' => '01', 'nama' => 'Peserta Laporan', 'kategori' => 'Kakang', 'asal_instansi' => 'Uji',
        ]);
        $voter->votes()->create(['kontestan_id' => $contestant->id, 'periode_id' => $period->id, 'kategori' => 'Kakang']);
        $this->actingAs($voter)->get(route('admin.export.excel'))->assertForbidden();
        $this->actingAs($admin)->withoutVite();
        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Dashboard')->where('total_pemilih', 1)->where('laporan.total_kontestan', 1)->where('laporan.total_suara', 1));
        $this->get(route('admin.results'))->assertInertia(fn (Assert $page) => $page
            ->component('admin/Results')->where('pilihan_periode.0.id', $period->id)
            ->where('laporan.kategori.Kakang.total_suara', 1)->where('laporan.kategori.Senduk.total_suara', 0));

        $xlsx = $this->get(route('admin.export.excel'))->assertOk()->assertDownload('hasil-voting.xlsx')->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'voting-xlsx-');
        file_put_contents($file, $xlsx);
        $archive = new ZipArchive;
        try {
            $this->assertTrue($archive->open($file));
            $this->assertStringContainsString('Peserta Laporan', $archive->getFromName('xl/worksheets/sheet1.xml'));
            $archive->close();
        } finally {
            unlink($file);
        }

        $pdf = $this->get(route('admin.export.pdf'))->assertOk()->assertDownload('hasil-voting.pdf')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_partial_dashboard_reload_includes_a_new_vote_for_the_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $voter = User::factory()->create();
        $period = $this->period();
        $period->update(['status' => 'Aktif']);
        $contestant = $period->contestants()->create([
            'nomor_peserta' => '01', 'nama' => 'Peserta Laporan', 'kategori' => 'Senduk', 'asal_instansi' => 'Uji',
        ]);
        $url = route('admin.dashboard', ['periode_id' => $period->id]);

        $initial = $this->actingAs($admin)->withoutVite()->get($url)
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')->where('laporan.total_suara', 0));
        $id = (string) Str::uuid();
        config(['services.midtrans.server_key' => 'sandbox-test-key', 'inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test',
            ]),
            "https://api.sandbox.midtrans.com/v2/{$id}/status" => Http::response([
                'order_id' => $id, 'gross_amount' => '6000.00', 'transaction_status' => 'settlement',
            ]),
        ]);
        $this->actingAs($voter)->post(route('voting.store'), [
            'kontestan_id' => $contestant->id, 'quantity' => 3, 'checkout_id' => $id,
        ])->assertRedirect(route('voting.payment', $id));
        $this->post(route('voting.payment.refresh', $id))->assertRedirect(route('voting.payment', $id));

        $this->actingAs($admin)->get($url, [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'admin/Dashboard',
            'X-Inertia-Partial-Data' => 'laporan,pilihan_periode',
            'X-Inertia-Version' => $initial->viewData('page')['version'],
        ])->assertOk()
            ->assertJsonPath('props.laporan.periode.id', $period->id)
            ->assertJsonPath('props.laporan.total_suara', 3)
            ->assertJsonPath('props.laporan.kategori.Senduk.peringkat.0.jumlah_suara', 3)
            ->assertJsonPath('props.pilihan_periode.0.id', $period->id)
            ->assertJsonMissingPath('props.total_pemilih');
    }

    private function period(): PeriodeVoting
    {
        return PeriodeVoting::create([
            'nama_periode' => 'Periode ujian', 'tanggal_mulai' => now()->subDay(), 'tanggal_selesai' => now()->addDay(),
        ]);
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('peserta.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jFKkAAAAASUVORK5CYII=',
        ));
    }
}
