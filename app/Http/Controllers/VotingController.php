<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoteRequest;
use App\Models\VoteOrder;
use App\Services\MidtransSnap;
use App\Services\VoteCheckout;
use App\Services\VotingPeriodService;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class VotingController extends Controller
{
    public function show(Request $request, VotingPeriodService $periods, MidtransSnap $gateway): Response
    {
        $period = $periods->current();
        $pending = VoteOrder::query()->where('user_id', $request->user()->id)
            ->where('status', 'pending')->where('expires_at', '>', now())
            ->whereNotNull('checkout_url')->latest()->first(['id']);

        return Inertia::render('public/Voting', [
            'title' => 'Voting',
            'periode' => $period?->summary(),
            'kontestan' => $period?->isOpen() ? $period->contestants()->orderBy('nomor_peserta')->get()->map->publicProfile() : [],
            'checkout' => [
                'id' => (string) Str::uuid(),
                'unit_price' => VoteOrder::UNIT_PRICE,
                'max_quantity' => VoteOrder::MAX_QUANTITY,
                'available' => $gateway->configured(),
                'pending_url' => $pending ? route('voting.payment', $pending, false) : null,
            ],
            'riwayat' => fn () => $request->user()->voteOrders()
                ->with('contestant:id,nama')
                ->latest()->orderByDesc('id')->simplePaginate(8, ['*'], 'riwayat')
                ->appends($request->only('kontestan'))->fragment('riwayat-pembayaran')
                ->through(fn (VoteOrder $order) => [
                    'id' => $order->id,
                    'contestant' => $order->contestant->nama,
                    'category' => $order->kategori,
                    'quantity' => $order->quantity,
                    'amount' => $order->gross_amount,
                    'status' => $this->paymentState($order)['status'],
                    'created_at' => $order->created_at->toIso8601String(),
                    'comment' => $order->comment,
                    'url' => route('voting.payment', $order, false),
                ]),
        ]);
    }

    public function store(VoteRequest $request, VoteCheckout $checkout): RedirectResponse
    {
        return to_route('voting.payment', $checkout->start($request->user(), $request->validated()));
    }

    public function payment(Request $request, VoteOrder $order, MidtransSnap $gateway): Response
    {
        abort_unless((int) $order->user_id === $request->user()->id, 404);
        $state = $this->paymentState($order);
        $returning = $request->boolean('kembali') || $request->hasAny(['transaction_status', 'status_code', 'order_id']);

        return Inertia::render('public/VotePayment', [
            'order' => [
                ...$state,
                'id' => $order->id,
                'contestant' => $order->contestant->nama,
                'category' => $order->kategori,
                'quantity' => $order->quantity,
                'amount' => $order->gross_amount,
                'expires_at' => $order->expires_at->toIso8601String(),
                'leaderboard_url' => route('leaderboard', ['periode_id' => $order->periode_id], false),
            ],
            'launch_checkout' => ! $returning,
            'snap' => $state['checkout_url'] && ! $returning ? $gateway->embeddedCheckout($order) : null,
        ]);
    }

    public function refresh(Request $request, VoteOrder $order, VoteCheckout $checkout, MidtransSnap $gateway): JsonResponse|RedirectResponse
    {
        abort_unless((int) $order->user_id === $request->user()->id, 404);

        try {
            $shouldCheck = $request->expectsJson()
                ? $this->paymentState($order)['auto_check']
                : $order->status !== 'refunded';
            if ($gateway->configured() && $shouldCheck) {
                $checkout->reconcile($order);
            }
        } catch (HttpClientException|RuntimeException) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Status pembayaran belum dapat diperiksa.'], 503);
            }

            return to_route('voting.payment', $order)->withErrors(['payment' => 'Status pembayaran belum dapat diperiksa. Silakan coba lagi.']);
        }

        if ($request->expectsJson()) {
            return response()->json($this->paymentState($order->refresh()));
        }

        return to_route('voting.payment', $order);
    }

    private function paymentState(VoteOrder $order): array
    {
        // A payment made close to the deadline can take a little longer to settle.
        $pending = $order->status === 'pending';
        $autoCheck = $pending && $order->expires_at->copy()->addMinutes(2)->isFuture();

        return [
            'status' => $pending && ! $autoCheck ? 'expired' : $order->status,
            'checkout_url' => $pending && $order->expires_at->isFuture() ? $order->checkout_url : null,
            'auto_check' => $autoCheck,
        ];
    }

    public function notification(Request $request, MidtransSnap $gateway, VoteCheckout $checkout): HttpResponse
    {
        $notice = $request->validate([
            'order_id' => ['required', 'uuid'],
            'status_code' => ['required', 'string', 'size:3'],
            'gross_amount' => ['required', 'string', 'max:20'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_id' => ['nullable', 'uuid'],
        ]);
        abort_unless($gateway->validSignature($notice), 403);
        $order = VoteOrder::findOrFail($notice['order_id']);

        try {
            if (! $checkout->reconcile($order, $notice['transaction_id'] ?? null)) {
                return response('Status belum tersedia', 503);
            }
        } catch (HttpClientException|RuntimeException) {
            return response('Status belum terverifikasi', 503);
        }

        return response()->noContent();
    }
}
