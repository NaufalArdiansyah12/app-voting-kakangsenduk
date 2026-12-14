<?php

namespace Tests\Feature;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;
use App\Models\User;
use App\Models\VoteOrder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\DatabaseTestCase;

class VotingFlowTest extends DatabaseTestCase
{
    private const KEY = 'sandbox-test-key';

    private const SIGNATURE_SECRET = 'sandbox-webhook-test-key';

    private const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const CHECKOUT = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.midtrans.server_key' => self::KEY,
            'services.midtrans.signature_secret_key' => self::SIGNATURE_SECRET,
            'services.midtrans.production' => false,
            'inertia.ssr.enabled' => false,
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    public function test_verified_purchases_accumulate_for_the_same_category_and_keep_legacy_votes(): void
    {
        $user = User::factory()->create();
        $period = $this->period('Aktif');
        $first = $this->contestant($period, '02');
        $second = $this->contestant($period, '01');
        $user->votes()->create(['kontestan_id' => $first->id, 'periode_id' => $period->id, 'kategori' => 'Kakang']);

        $one = $this->selection($first, 3) + ['comment' => 'Semangat!', 'supporter' => 'Warga'];
        $two = $this->selection($second, 2);
        $status = 'pending';
        Http::fake([
            self::SNAP => Http::response(['redirect_url' => self::CHECKOUT]),
            'https://api.sandbox.midtrans.com/v2/*' => function (Request $request) use ($one, $two, &$status) {
                $id = str_contains($request->url(), $one['checkout_id']) ? $one['checkout_id'] : $two['checkout_id'];

                return Http::response([
                    'order_id' => $id, 'transaction_status' => $status,
                    'gross_amount' => ($id === $one['checkout_id'] ? '6000.00' : '4000.00'),
                ]);
            },
        ]);

        $this->actingAs($user);
        $this->get(route('voting.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('public/Voting')->where('checkout.unit_price', 2000));
        $this->post(route('voting.store'), $one)->assertRedirect(route('voting.payment', $one['checkout_id']));
        $this->post(route('voting.store'), $one)->assertRedirect(route('voting.payment', $one['checkout_id']));
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::SNAP
            && $request['transaction_details']['gross_amount'] === 6000
            && $request['item_details'][0]['quantity'] === 3);
        $this->post(route('voting.store'), $two)->assertRedirect(route('voting.payment', $two['checkout_id']));
        $this->assertDatabaseCount('vote_orders', 2);
        $this->assertDatabaseCount('voting', 1);
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('pesan_dukungan', 0));
        $this->postJson(route('payments.midtrans'), $this->notice($one['checkout_id'], '6000.00'))->assertNoContent();
        $this->get(route('leaderboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('laporan.total_suara', 1));

        $status = 'settlement';
        $this->postJson(route('payments.midtrans'), $this->notice($one['checkout_id'], '6000.00'))->assertNoContent();
        $this->postJson(route('payments.midtrans'), $this->notice($one['checkout_id'], '6000.00'))->assertNoContent();
        $this->post(route('voting.payment.refresh', $two['checkout_id']))->assertRedirect(route('voting.payment', $two['checkout_id']));
        $this->get(route('voting.payment', $one['checkout_id']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'paid')->where('order.checkout_url', null));
        $this->get(route('voting.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('riwayat.data', 2)
            ->where('riwayat.data.0.status', 'paid')
            ->missing('riwayat.data.0.checkout_url')
            ->missing('riwayat.data.0.user_id'));
        $this->actingAs(User::factory()->create());
        $this->get(route('voting.show'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('riwayat.data', 0));
        $this->get(route('voting.payment', $one['checkout_id']))->assertNotFound();
        $this->actingAs($user);
        $this->get(route('leaderboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('laporan.total_suara', 6)
            ->where('laporan.kategori.Kakang.peringkat.0.id', $first->id)
            ->where('laporan.kategori.Kakang.peringkat.0.jumlah_suara', 4));
        $this->get(route('contestants.show', $first))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('pesan_dukungan', 1)->where('pesan_dukungan.0.comment', 'Semangat!')->where('pesan_dukungan.0.supporter', 'Warga')
            ->missing('pesan_dukungan.0.user_id')->missing('pesan_dukungan.0.checkout_url'));

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('laporan.total_suara', 6));
        $this->get(route('admin.voters.index', ['keyword' => $user->email]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('pemilih.data.0.suara_kakang', 6));

        $status = 'refund';
        $this->postJson(route('payments.midtrans'), $this->notice($one['checkout_id'], '6000.00'))->assertNoContent();
        $status = 'settlement';
        $this->postJson(route('payments.midtrans'), $this->notice($one['checkout_id'], '6000.00'))->assertNoContent();
        $this->get(route('leaderboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('laporan.total_suara', 3));
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('pesan_dukungan', 0));
    }

    public function test_checkout_checks_role_quantity_amount_and_period(): void
    {
        $period = $this->period('Aktif');
        $contestant = $this->contestant($period);
        $outside = $this->contestant($this->period());
        $selection = $this->selection($contestant);
        $url = route('voting.store');

        $this->post($url, $selection)->assertRedirect(route('login'))->assertHeader('X-Vote-Code', 'UNAUTHENTICATED');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post($url, $selection)->assertForbidden();
        $this->actingAs(User::factory()->create(['status' => 'Nonaktif']))->post($url, $selection)->assertForbidden();
        $this->actingAs(User::factory()->create())->post($url, $selection + [
            'user_id' => 1, 'kategori' => 'Senduk', 'periode_id' => $outside->periode_id, 'gross_amount' => 1,
        ])->assertSessionHasErrors(['user_id', 'kategori', 'periode_id', 'gross_amount']);
        $this->post($url, $this->selection($contestant, 0))->assertSessionHasErrors('quantity');
        $this->post($url, $this->selection($contestant, VoteOrder::MAX_QUANTITY + 1))->assertSessionHasErrors('quantity');
        $this->post($url, $this->selection($outside))->assertSessionHasErrors('kontestan_id');

        $this->travelTo($period->tanggal_mulai->copy()->subSecond());
        $this->post($url, $selection)->assertSessionHasErrors('kontestan_id');
        $this->travelTo($period->tanggal_selesai);
        $this->post($url, $selection)->assertSessionHasErrors('kontestan_id');
        Http::assertNothingSent();
        $this->assertDatabaseCount('vote_orders', 0);
    }

    public function test_return_parameters_and_invalid_notifications_cannot_credit_an_order(): void
    {
        $contestant = $this->contestant($this->period('Aktif'));
        $user = User::factory()->create();
        $selection = $this->selection($contestant);
        $id = $selection['checkout_id'];
        Http::fake([
            self::SNAP => Http::response(['redirect_url' => self::CHECKOUT]),
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([
                'order_id' => $id, 'transaction_status' => 'settlement', 'gross_amount' => '1999.00',
            ]),
        ]);
        $this->actingAs($user)->post(route('voting.store'), $selection)->assertRedirect();
        $this->get(route('voting.payment', [$id, 'transaction_status' => 'settlement']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'pending'));
        $this->actingAs(User::factory()->create())->get(route('voting.payment', $id))->assertNotFound();
        $this->post(route('voting.payment.refresh', $id))->assertNotFound();
        $notice = $this->notice($id, '2000.00');
        $this->postJson(route('payments.midtrans'), array_replace($notice, ['signature_key' => str_repeat('0', 128)]))->assertForbidden();
        $this->postJson(route('payments.midtrans'), array_replace($notice, [
            'signature_key' => hash('sha512', $id.'2002000.00'.self::KEY),
        ]))->assertForbidden();
        $this->postJson(route('payments.midtrans'), $notice)->assertServiceUnavailable();
        $this->assertDatabaseHas('vote_orders', ['id' => $id, 'status' => 'pending']);
        $this->assertDatabaseCount('voting', 0);
    }

    public function test_gateway_failure_stays_unpaid_and_unconfigured_checkout_creates_no_order(): void
    {
        $contestant = $this->contestant($this->period('Aktif'));
        $this->actingAs(User::factory()->create());
        $selection = $this->selection($contestant);
        config(['services.midtrans.server_key' => null]);
        $this->post(route('voting.store'), $selection)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('vote_orders', 0);
        config(['services.midtrans.server_key' => self::KEY]);
        Http::fake([self::SNAP => Http::response([], 503)]);
        $this->post(route('voting.store'), $selection)->assertRedirect(route('voting.payment', $selection['checkout_id']));
        $this->assertDatabaseHas('vote_orders', ['id' => $selection['checkout_id'], 'status' => 'failed', 'checkout_url' => null]);
    }

    public function test_snap_opens_automatically_and_return_visits_only_check_status(): void
    {
        $contestant = $this->contestant($this->period('Aktif'));
        $this->actingAs(User::factory()->create());
        $selection = $this->selection($contestant, 3);
        $id = $selection['checkout_id'];
        Http::fake([self::SNAP => Http::response(['redirect_url' => self::CHECKOUT, 'token' => 'sandbox-token'])]);

        $this->post(route('voting.store'), $selection)->assertRedirect(route('voting.payment', $id));
        Http::assertSent(fn (Request $request) => str_ends_with($request['callbacks']['finish'], '/'.$id.'?kembali=1'));
        $this->assertDatabaseHas('vote_orders', ['id' => $id, 'snap_token' => 'sandbox-token']);
        $this->get(route('voting.payment', $id))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('launch_checkout', true)->where('snap', null)->where('order.checkout_url', self::CHECKOUT));

        config(['services.midtrans.client_key' => 'sandbox-public-client-key']);
        $this->get(route('voting.payment', $id))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('launch_checkout', true)->where('snap.token', 'sandbox-token')
            ->where('snap.client_key', 'sandbox-public-client-key')
            ->where('snap.script_url', 'https://app.sandbox.midtrans.com/snap/snap.js'));
        $this->get(route('voting.payment', ['order' => $id, 'kembali' => 1]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('launch_checkout', false)->where('snap', null)->where('order.auto_check', true));
        $this->get(route('voting.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->missing('riwayat.data.0.snap_token')->missing('riwayat.data.0.checkout_url'));
    }

    public function test_automatic_payment_check_returns_verified_state_without_an_inertia_redirect(): void
    {
        $contestant = $this->contestant($this->period('Aktif'));
        $voter = User::factory()->create();
        $selection = $this->selection($contestant, 3) + ['comment' => 'Dukungan otomatis'];
        $id = $selection['checkout_id'];
        $endpoint = route('voting.payment.refresh', $id);
        Http::fake([
            self::SNAP => Http::response(['redirect_url' => self::CHECKOUT]),
            "https://api.sandbox.midtrans.com/v2/{$id}/status" => Http::sequence()
                ->push([], 503)
                ->push(['order_id' => $id, 'gross_amount' => '6000.00', 'transaction_status' => 'pending'])
                ->push(['order_id' => $id, 'gross_amount' => '6000.00', 'transaction_status' => 'settlement']),
        ]);

        $this->actingAs($voter)->post(route('voting.store'), $selection)->assertRedirect();
        $this->actingAs(User::factory()->create())->postJson($endpoint)->assertNotFound();
        $this->actingAs($voter)->postJson($endpoint)->assertServiceUnavailable();
        $this->postJson($endpoint)->assertOk()->assertJsonPath('status', 'pending')->assertJsonPath('auto_check', true);
        $this->postJson($endpoint)->assertOk()->assertExactJson([
            'status' => 'paid',
            'checkout_url' => null,
            'auto_check' => false,
        ]);
        $this->postJson($endpoint)->assertOk()->assertJsonPath('status', 'paid');
        Http::assertSentCount(4);

        $page = $this->get(route('home'))->assertOk()->viewData('page');
        $this->get(route('home'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $page['version'],
            'X-Inertia-Partial-Component' => 'Home',
            'X-Inertia-Partial-Data' => 'pesan_dukungan',
        ])->assertOk()->assertJsonPath('props.pesan_dukungan.0.comment', 'Dukungan otomatis')
            ->assertJsonMissingPath('props.kontestan_pilihan');
    }

    private function selection(Kontestan $contestant, int $quantity = 1): array
    {
        return ['kontestan_id' => $contestant->id, 'quantity' => $quantity, 'checkout_id' => (string) Str::uuid()];
    }

    private function notice(string $reference, string $amount): array
    {
        return [
            'order_id' => $reference,
            'status_code' => '200',
            'gross_amount' => $amount,
            'signature_key' => hash('sha512', $reference.'200'.$amount.self::SIGNATURE_SECRET),
        ];
    }

    private function period(string $status = 'Nonaktif'): PeriodeVoting
    {
        return PeriodeVoting::create([
            'nama_periode' => 'Periode uji', 'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(), 'status' => $status,
        ]);
    }

    private function contestant(PeriodeVoting $period, string $number = '01'): Kontestan
    {
        return $period->contestants()->create([
            'nomor_peserta' => $number, 'nama' => 'Peserta Uji', 'kategori' => 'Kakang', 'asal_instansi' => 'Instansi Uji',
        ]);
    }
}
