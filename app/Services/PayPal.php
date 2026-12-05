<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Thin client for the PayPal REST API (Orders v2 + Payments v2).
 *
 * .env:
 *   PAYPAL_MODE=sandbox            (or "live")
 *   PAYPAL_CLIENT_ID=...           from developer.paypal.com → Apps & Credentials
 *   PAYPAL_CLIENT_SECRET=...
 *   PAYPAL_WEBHOOK_ID=...          optional; enables POST /paypal/webhook
 */
class PayPal
{
    public function configured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.client_secret'));
    }

    /**
     * Create an order the buyer still has to approve on paypal.com.
     *
     * @return array{id: string, approve_url: string}
     */
    public function createOrder(float $amount, string $currency, string $description, string $reference, string $returnUrl, string $cancelUrl): array
    {
        $response = $this->api()
            ->withHeaders(['PayPal-Request-Id' => (string) Str::uuid()])
            ->post('/v2/checkout/orders', [
                'intent'         => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $reference,
                    'custom_id'    => $reference,
                    'description'  => Str::limit($description, 120, ''),
                    'amount'       => ['currency_code' => strtoupper($currency), 'value' => number_format($amount, 2, '.', '')],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name'          => config('app.name'),
                    'user_action'         => 'PAY_NOW',
                    'shipping_preference' => 'NO_SHIPPING',
                    'return_url'          => $returnUrl,
                    'cancel_url'          => $cancelUrl,
                ]]],
            ]);

        // "payer-action" is the current name of the redirect link, "approve" the older one.
        $approve = collect($response->json('links', []))
            ->first(fn ($link) => in_array($link['rel'] ?? null, ['payer-action', 'approve'], true));

        if ($response->failed() || ! $response->json('id') || ! $approve) {
            throw new RuntimeException('PayPal could not create the order: '.$this->reason($response));
        }

        return ['id' => $response->json('id'), 'approve_url' => $approve['href']];
    }

    /**
     * Take the money for an approved order.
     *
     * @return array{capture_id: string, amount: float, currency: string, reference: ?string}
     */
    public function captureOrder(string $orderId): array
    {
        $response = $this->api()
            ->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId])
            ->withBody('{}', 'application/json')
            ->post('/v2/checkout/orders/'.rawurlencode($orderId).'/capture');

        $unit = $response->json('purchase_units.0', []);
        $capture = $unit['payments']['captures'][0] ?? null;

        if ($response->failed() || $response->json('status') !== 'COMPLETED' || ($capture['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('PayPal did not complete the payment: '.$this->reason($response));
        }

        return [
            'capture_id' => (string) $capture['id'],
            'amount'     => (float) ($capture['amount']['value'] ?? 0),
            'currency'   => (string) ($capture['amount']['currency_code'] ?? ''),
            'reference'  => $capture['custom_id'] ?? $unit['reference_id'] ?? null,
        ];
    }

    /** Send a captured payment back to the buyer in full. Returns PayPal's refund id. */
    public function refundCapture(string $captureId): string
    {
        $response = $this->api()
            ->withHeaders(['PayPal-Request-Id' => 'refund-'.$captureId])
            ->withBody('{}', 'application/json')
            ->post('/v2/payments/captures/'.rawurlencode($captureId).'/refund');

        if ($response->failed() || ! in_array($response->json('status'), ['COMPLETED', 'PENDING'], true)) {
            throw new RuntimeException('PayPal could not refund the payment: '.$this->reason($response));
        }

        return (string) $response->json('id');
    }

    /**
     * Ask PayPal whether a webhook call really came from PayPal.
     * Needs PAYPAL_WEBHOOK_ID (shown next to the webhook in the developer dashboard).
     *
     * @param  array<string, ?string>  $headers  paypal-* headers of the incoming request
     */
    public function verifyWebhook(array $headers, array $event): bool
    {
        $webhookId = config('services.paypal.webhook_id');

        if (! $this->configured() || blank($webhookId)) {
            return false;
        }

        $response = $this->api()->post('/v1/notifications/verify-webhook-signature', [
            'auth_algo'         => $headers['paypal-auth-algo'] ?? null,
            'cert_url'          => $headers['paypal-cert-url'] ?? null,
            'transmission_id'   => $headers['paypal-transmission-id'] ?? null,
            'transmission_sig'  => $headers['paypal-transmission-sig'] ?? null,
            'transmission_time' => $headers['paypal-transmission-time'] ?? null,
            'webhook_id'        => $webhookId,
            'webhook_event'     => $event,
        ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())->withToken($this->token())->acceptJson()->asJson()->timeout(20);
    }

    private function token(): string
    {
        if (! $this->configured()) {
            throw new RuntimeException('PayPal is not configured.');
        }

        // Cache key depends on the client id so switching apps never reuses an old token.
        $key = 'paypal.token.'.md5($this->baseUrl().config('services.paypal.client_id'));

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $response = Http::baseUrl($this->baseUrl())
            ->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.client_secret'))
            ->asForm()
            ->timeout(20)
            ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if ($response->failed() || ! $response->json('access_token')) {
            throw new RuntimeException('PayPal rejected the API credentials.');
        }

        Cache::put($key, $response->json('access_token'), max(60, (int) $response->json('expires_in', 300) - 120));

        return $response->json('access_token');
    }

    private function baseUrl(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function reason($response): string
    {
        return (string) ($response->json('details.0.issue') ?? $response->json('name') ?? $response->json('error') ?? 'HTTP '.$response->status());
    }
}
