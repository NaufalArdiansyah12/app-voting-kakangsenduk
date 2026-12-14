<?php

namespace App\Services;

use App\Models\VoteOrder;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransSnap
{
    public function configured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /** @return array{checkout_url: string, snap_token: ?string} */
    public function checkout(VoteOrder $order, int $minutes): array
    {
        $host = $this->production() ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        $returnUrl = rtrim((string) config('app.url'), '/').route('voting.payment', ['order' => $order, 'kembali' => 1], false);
        $response = $this->client()->post("https://{$host}/snap/v1/transactions", [
            'transaction_details' => ['order_id' => $order->id, 'gross_amount' => $order->gross_amount],
            'item_details' => [['id' => 'vote', 'name' => 'Suara Kakang Senduk', 'price' => VoteOrder::UNIT_PRICE, 'quantity' => $order->quantity]],
            'callbacks' => ['finish' => $returnUrl, 'error' => $returnUrl],
            'gopay' => ['enable_callback' => true, 'callback_url' => $returnUrl],
            'expiry' => [
                'start_time' => $order->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $minutes,
            ],
        ])->throw();
        $url = $response->json('redirect_url');
        $token = $response->json('token');

        if (! is_string($url) || ! str_starts_with($url, "https://{$host}/snap/") || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Midtrans tidak mengembalikan URL checkout yang valid.');
        }

        return ['checkout_url' => $url, 'snap_token' => is_string($token) && filled($token) ? $token : null];
    }

    public function embeddedCheckout(VoteOrder $order): ?array
    {
        $key = config('services.midtrans.client_key');
        if (! $this->configured() || ! filled($key) || ! $order->snap_token || ! $order->checkout_url) {
            return null;
        }

        $host = $this->production() ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        if (parse_url($order->checkout_url, PHP_URL_HOST) !== $host) {
            return null;
        }

        return ['client_key' => $key, 'script_url' => "https://{$host}/snap/snap.js", 'token' => $order->snap_token];
    }

    public function status(string $reference): ?array
    {
        $host = $this->production() ? 'api.midtrans.com' : 'api.sandbox.midtrans.com';
        $response = $this->client()->get("https://{$host}/v2/".rawurlencode($reference).'/status');
        if ($response->notFound() || ($response->successful() && (string) $response->json('status_code') === '404')) {
            return null;
        }

        $data = $response->throw()->json();
        if (! is_array($data) || ! is_string($data['transaction_status'] ?? null)) {
            throw new RuntimeException('Status transaksi Midtrans tidak tersedia.');
        }

        return $data;
    }

    public function validSignature(array $notice): bool
    {
        $secret = config('services.midtrans.signature_secret_key');

        return $this->configured() && is_string($secret) && filled($secret) && hash_equals(
            hash('sha512', $notice['order_id'].$notice['status_code'].$notice['gross_amount'].$secret),
            $notice['signature_key'],
        );
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->connectTimeout(3)->timeout(8)->withoutRedirecting();
    }

    private function production(): bool
    {
        return (bool) config('services.midtrans.production');
    }
}
