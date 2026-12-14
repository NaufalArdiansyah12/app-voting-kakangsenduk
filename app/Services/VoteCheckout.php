<?php

namespace App\Services;

use App\Models\PeriodeVoting;
use App\Models\User;
use App\Models\VoteOrder;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VoteCheckout
{
    public function __construct(private MidtransSnap $gateway) {}

    public function start(User $user, array $input): VoteOrder
    {
        $reference = Str::lower($input['checkout_id']);
        [$order, $minutes] = DB::transaction(function () use ($user, $input, $reference): array {
            $period = PeriodeVoting::query()->where('slot_aktif', 1)->sharedLock()->first();
            $voter = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($voter->role === 'pemilih' && $voter->status === 'Aktif', 403);
            $existing = VoteOrder::find($reference);
            if ($existing) {
                abort_unless((int) $existing->user_id === $user->id, 404);

                return [$existing, null];
            }

            if (! $period?->isOpen()) {
                throw ValidationException::withMessages(['kontestan_id' => 'Periode voting sedang ditutup.']);
            }

            $contestant = $period->contestants()->sharedLock()->find($input['kontestan_id']);
            if (! $contestant) {
                throw ValidationException::withMessages(['kontestan_id' => 'Kontestan tidak tersedia pada periode ini.']);
            }

            $createdAt = now();
            $minutes = min(15, (int) $createdAt->diffInMinutes($period->tanggal_selesai));
            if ($minutes < 1 || ! $period->isOpen()) {
                throw ValidationException::withMessages(['kontestan_id' => 'Waktu tersisa tidak cukup untuk memulai pembayaran.']);
            }

            if (! $this->gateway->configured()) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran belum tersedia. Silakan coba lagi nanti.']);
            }

            $order = VoteOrder::make([
                'id' => $reference,
                'user_id' => $voter->id,
                'periode_id' => $period->id,
                'kontestan_id' => $contestant->id,
                'kategori' => $contestant->kategori,
                'quantity' => $input['quantity'],
                'gross_amount' => $input['quantity'] * VoteOrder::UNIT_PRICE,
                'status' => 'pending',
                'supporter' => isset($input['comment']) ? ($input['supporter'] ?? 'Pendukung') : null,
                'comment' => $input['comment'] ?? null,
                'expires_at' => $createdAt->copy()->addMinutes($minutes),
            ]);
            $order->created_at = $createdAt;
            $order->save();

            return [$order, $minutes];
        }, attempts: 3);

        if ($minutes === null) {
            return $order;
        }

        try {
            $order->update($this->gateway->checkout($order, $minutes));
        } catch (HttpClientException|RuntimeException) {
            VoteOrder::whereKey($order->id)->where('status', 'pending')->update(['status' => 'failed']);
        }

        return $order;
    }

    public function reconcile(VoteOrder $order, ?string $remoteReference = null): bool
    {
        $data = $this->gateway->status($remoteReference ?? $order->id);
        if ($data === null) {
            return false;
        }

        if (($data['order_id'] ?? null) !== $order->id
            || ! preg_match('/^'.(int) $order->gross_amount.'(?:\\.0{1,2})?$/D', (string) ($data['gross_amount'] ?? ''))
            || (isset($data['currency']) && $data['currency'] !== 'IDR')) {
            throw new RuntimeException('Identitas atau nominal transaksi Midtrans tidak cocok.');
        }

        $status = match ($data['transaction_status']) {
            'settlement' => 'paid',
            'capture' => ($data['fraud_status'] ?? null) === 'accept' ? 'paid' : null,
            'expire' => 'expired',
            'cancel', 'deny', 'failure' => 'failed',
            'refund', 'chargeback' => 'refunded',
            default => null,
        };
        if ($status === null) {
            return true;
        }

        DB::transaction(function () use ($order, $status): void {
            $record = VoteOrder::lockForUpdate()->findOrFail($order->id);
            if ($record->status === 'refunded' || ($record->status === 'paid' && $status !== 'refunded')) {
                return;
            }

            $record->status = $status;
            if ($status === 'paid') {
                $record->paid_at ??= now();
            }
            $record->save();
        }, attempts: 3);

        return true;
    }
}
