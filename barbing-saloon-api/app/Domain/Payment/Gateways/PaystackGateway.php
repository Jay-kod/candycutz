<?php

declare(strict_types=1);

namespace App\Domain\Payment\Gateways;

use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Payment\DataObjects\GatewayCheckout;
use App\Domain\Payment\DataObjects\GatewayResult;
use App\Domain\Payment\DataObjects\WebhookEvent;
use App\Domain\Payment\Exceptions\PaymentException;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class PaystackGateway implements PaymentGateway
{
    protected string $secretKey;

    protected string $publicKey;

    protected string $baseUrl;

    protected CircuitBreakerService $circuitBreaker;

    public function __construct(?CircuitBreakerService $circuitBreaker = null)
    {
        $this->circuitBreaker = $circuitBreaker ?? app(CircuitBreakerService::class);

        $cachedCreds = Cache::remember('paystack_gateway_credentials', 1800, function () {
            return Setting::query()
                ->whereIn('key', ['paystack_secret_key', 'paystack_public_key'])
                ->get()
                ->pluck('value', 'key')
                ->toArray();
        });

        $this->secretKey = (! empty($cachedCreds['paystack_secret_key']))
            ? (string) $cachedCreds['paystack_secret_key']
            : (config('services.paystack.secret_key') ?: config('payments.gateways.paystack.secret_key', ''));
        $this->publicKey = (! empty($cachedCreds['paystack_public_key']))
            ? (string) $cachedCreds['paystack_public_key']
            : (config('services.paystack.public_key') ?: config('payments.gateways.paystack.public_key', ''));
        $this->baseUrl = config('services.paystack.base_url') ?: config('payments.gateways.paystack.base_url', 'https://api.paystack.co');
    }

    public function initiate(Payment $payment): GatewayCheckout
    {
        if (! $this->circuitBreaker->isAvailable('paystack')) {
            throw PaymentException::providerUnavailable('Paystack payment service is temporarily paused by circuit breaker due to upstream connection failures.');
        }

            $amountKobo = ($payment->amount_minor > 0 && ($payment->amount_minor >= 100000 || (int) $payment->amount_minor !== (int) $payment->amount))
                ? (int) $payment->amount_minor
                : ((($raw = (float) ($payment->amount_minor ?: $payment->amount)) > 0 && $raw < 100000) ? (int) round($raw * 100) : (int) $raw);
        $email = $payment->customer->email ?? $payment->customer_email ?? 'customer@candycutz.com';
        $reference = $payment->transaction_ref ?? $payment->reference ?? 'TXN_'.strtoupper(uniqid());

        $isFakeAllowed = app()->environment('local', 'testing') && config('payments.fake', false);

        if (empty($this->secretKey)) {
            if ($isFakeAllowed) {
                return new GatewayCheckout(
                    reference: $reference,
                    gateway: 'paystack',
                    authorization_url: url("/mock-paystack/checkout/{$reference}"),
                    access_code: 'mock_access_code',
                    amount_kobo: $amountKobo,
                );
            }

            throw PaymentException::notConfigured('Paystack secret key is not configured.');
        }

        $callbackUrl = config('payments.gateways.paystack.callback_url')
            ?: url('/api/v1/payments/return');

        if (str_contains($callbackUrl, '/payments/webhook')) {
            $callbackUrl = str_replace('/payments/webhook', '/payments/return', $callbackUrl);
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->acceptJson()
                ->timeout(15)
                ->post("{$this->baseUrl}/transaction/initialize", [
                    'amount' => $amountKobo,
                    'email' => $email,
                    'reference' => $reference,
                    'callback_url' => $callbackUrl,
                    'metadata' => [
                        'appointment_id' => $payment->appointment_id,
                        'customer_id' => $payment->customer_id,
                        'barber_id' => $payment->appointment?->barber_id,
                        'service_id' => $payment->appointment?->service_id,
                    ],
                ]);
        } catch (\Throwable $e) {
            $this->circuitBreaker->recordFailure('paystack', 'Paystack network timeout: '.$e->getMessage());
            throw PaymentException::providerUnavailable('Could not connect to Paystack: '.$e->getMessage());
        }

        if ($response->failed() || ! ($response->json('status') ?? false)) {
            Log::error('Paystack initialize failed: '.$response->body());
            if ($response->serverError()) {
                $this->circuitBreaker->recordFailure('paystack', 'Paystack server error: '.$response->body());
                throw PaymentException::providerUnavailable('Could not initialize Paystack transaction.');
            }
            throw PaymentException::providerRejected('Could not initialize Paystack transaction: '.$response->json('message', 'Unknown error'));
        }

        $this->circuitBreaker->recordSuccess('paystack');

        $data = $response->json('data');

        return new GatewayCheckout(
            reference: $data['reference'] ?? $reference,
            gateway: 'paystack',
            authorization_url: $data['authorization_url'],
            access_code: $data['access_code'],
            amount_kobo: $amountKobo,
        );
    }

    public function verify(string $reference): GatewayResult
    {
        if (! $this->circuitBreaker->isAvailable('paystack')) {
            throw PaymentException::providerUnavailable('Paystack verification service is temporarily paused by circuit breaker due to upstream outages.');
        }

        $isFakeAllowed = app()->environment('local', 'testing') && config('payments.fake', false);

        if (empty($this->secretKey)) {
            if ($isFakeAllowed) {
                return new GatewayResult(
                    reference: $reference,
                    status: 'success',
                    amount_kobo: 0,
                    gateway: 'paystack',
                );
            }

            throw PaymentException::notConfigured('Paystack secret key is not configured.');
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->acceptJson()
                ->timeout(15)
                ->retry(2, 100, throw: false)
                ->get("{$this->baseUrl}/transaction/verify/".rawurlencode($reference));
        } catch (\Throwable $e) {
            $this->circuitBreaker->recordFailure('paystack', 'Paystack verify timeout: '.$e->getMessage());
            throw PaymentException::providerUnavailable('Could not connect to Paystack for verification: '.$e->getMessage());
        }

        if ($response->failed() || ! ($response->json('status') ?? false)) {
            Log::error('Paystack verify failed: '.$response->body());
            if ($response->serverError()) {
                $this->circuitBreaker->recordFailure('paystack', 'Paystack verify server error: '.$response->body());
                throw PaymentException::providerUnavailable('Could not verify Paystack transaction.');
            }
            throw PaymentException::providerRejected('Could not verify Paystack transaction: '.$response->json('message', 'Unknown error'));
        }

        $this->circuitBreaker->recordSuccess('paystack');

        $data = $response->json('data');
        $status = match ($data['status'] ?? 'pending') {
            'success' => 'success',
            'failed' => 'failed',
            'abandoned' => 'failed',
            default => 'pending',
        };

        return new GatewayResult(
            reference: $data['reference'],
            status: $status,
            amount_kobo: (int) ($data['amount'] ?? 0),
            gateway: 'paystack',
            gateway_event_id: (string) ($data['id'] ?? ''),
            raw_payload: $data,
        );
    }

    public function refund(Payment $payment, int $amountMinor, string $reason = 'Customer refund requested by admin'): GatewayResult
    {
        if (! $this->circuitBreaker->isAvailable('paystack')) {
            throw PaymentException::providerUnavailable('Paystack refund service is temporarily paused by circuit breaker.');
        }

        $reference = $payment->transaction_ref ?: $payment->reference ?: $payment->gateway_reference;
        $isFakeAllowed = app()->environment('local', 'testing');

        if (empty($this->secretKey)) {
            if ($isFakeAllowed) {
                return new GatewayResult(
                    reference: $reference,
                    status: 'success',
                    amount_kobo: $amountMinor,
                    gateway: 'paystack',
                    raw_payload: ['message' => 'Refund mocked in local/test mode.'],
                );
            }

            throw PaymentException::notConfigured('Paystack secret key is not configured.');
        }

        $cleanReason = trim($reason) !== '' ? trim($reason) : 'CandyCutz booking refund';
        $customerNote = Str::limit($cleanReason, 240, '');
        $merchantNote = Str::limit("CandyCutz refund for payment #{$payment->id} ({$reference}): {$cleanReason}", 240, '');

        try {
            $response = Http::withToken($this->secretKey)
                ->acceptJson()
                ->timeout(15)
                ->retry(2, 100, throw: false)
                ->post("{$this->baseUrl}/refund", [
                    'transaction' => $reference,
                    'amount' => $amountMinor,
                    'currency' => $payment->currency ?: 'NGN',
                    'customer_note' => $customerNote,
                    'merchant_note' => $merchantNote,
                ]);
        } catch (\Throwable $e) {
            $this->circuitBreaker->recordFailure('paystack', 'Paystack refund timeout: '.$e->getMessage());
            throw PaymentException::providerUnavailable('Could not connect to Paystack for refund: '.$e->getMessage());
        }

        if ($response->failed() || ! ($response->json('status') ?? false)) {
            Log::error('Paystack refund failed: '.$response->body());
            if ($response->serverError()) {
                $this->circuitBreaker->recordFailure('paystack', 'Paystack refund server error: '.$response->body());
            }

            $providerMessage = (string) ($response->json('message') ?: 'Refund rejected by provider');

            return new GatewayResult(
                reference: $reference,
                status: 'failed',
                amount_kobo: $amountMinor,
                gateway: 'paystack',
                error_message: $providerMessage,
                raw_payload: [
                    'message' => $providerMessage,
                    'provider_response' => $response->json(),
                ],
            );
        }

        $this->circuitBreaker->recordSuccess('paystack');

        $data = $response->json('data') ?? [];
        $paystackStatus = strtolower((string) ($data['status'] ?? 'processed'));

        $mappedStatus = match ($paystackStatus) {
            'processed' => 'success',
            'pending', 'processing' => 'pending',
            'failed', 'needs-attention' => 'failed',
            default => 'pending',
        };

        return new GatewayResult(
            reference: $reference,
            status: $mappedStatus,
            amount_kobo: (int) ($data['amount'] ?? $amountMinor),
            gateway: 'paystack',
            gateway_event_id: (string) ($data['id'] ?? ''),
            error_message: $mappedStatus === 'failed'
                ? (string) ($data['customer_note'] ?? $data['merchant_note'] ?? $response->json('message') ?? 'Paystack refund failed.')
                : null,
            raw_payload: $data,
        );
    }

    public function verifyRefund(string $refundId): GatewayResult
    {
        if (empty($this->secretKey)) {
            throw PaymentException::notConfigured('Paystack secret key is not configured.');
        }

        $response = Http::withToken($this->secretKey)
            ->acceptJson()
            ->timeout(15)
            ->get("{$this->baseUrl}/refund/".rawurlencode($refundId));

        if ($response->failed() || ! ($response->json('status') ?? false)) {
            return new GatewayResult(
                reference: $refundId,
                status: 'pending',
                amount_kobo: 0,
                gateway: 'paystack',
                error_message: (string) ($response->json('message') ?? 'Unable to verify refund status.'),
                raw_payload: $response->json() ?? [],
            );
        }

        $data = $response->json('data') ?? [];
        $paystackStatus = strtolower((string) ($data['status'] ?? 'pending'));
        $mappedStatus = match ($paystackStatus) {
            'processed' => 'success',
            'failed', 'needs-attention' => 'failed',
            default => 'pending',
        };

        return new GatewayResult(
            reference: (string) ($data['transaction_reference'] ?? $data['transaction']['reference'] ?? $refundId),
            status: $mappedStatus,
            amount_kobo: (int) ($data['amount'] ?? 0),
            gateway: 'paystack',
            gateway_event_id: (string) ($data['id'] ?? $refundId),
            error_message: $mappedStatus === 'failed'
                ? (string) ($data['customer_note'] ?? $data['merchant_note'] ?? $response->json('message') ?? 'Paystack refund failed.')
                : null,
            raw_payload: $data,
        );
    }

    public function connectionDiagnostics(bool $liveProbe = false, bool $force = false): array
    {
        $hasSecret = ! empty($this->secretKey);
        $hasPublic = ! empty($this->publicKey);
        $mode = match (true) {
            ! $hasSecret => 'unconfigured',
            str_starts_with($this->secretKey, 'sk_live_') => 'live',
            str_starts_with($this->secretKey, 'sk_test_') => 'test',
            default => 'configured',
        };
        $circuitOpen = ! $this->circuitBreaker->isAvailable('paystack');

        $base = [
            'configured' => $hasSecret && $hasPublic,
            'has_secret_key' => $hasSecret,
            'has_public_key' => $hasPublic,
            'mode' => $mode,
            'circuit_state' => $circuitOpen ? 'open' : 'closed',
            'reachable' => null,
            'latency_ms' => null,
            'balance_ngn' => null,
            'balance_minor' => null,
            'status_label' => ! $hasSecret ? 'Unconfigured' : ($circuitOpen ? 'Circuit Open' : ucfirst($mode).' Ready'),
            'checked_at' => now()->toIso8601String(),
        ];

        if (! $liveProbe || ! $hasSecret) {
            return $base;
        }

        if (! $force) {
            $cached = Cache::get('paystack_gateway_probe');
            if (is_array($cached)) {
                return array_merge($base, $cached);
            }
        }

        $startedAt = microtime(true);
        try {
            $res = Http::withToken($this->secretKey)
                ->acceptJson()
                ->timeout(8)
                ->get("{$this->baseUrl}/balance");

            $latencyMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));

            if ($res->status() === 401) {
                $probe = [
                    'reachable' => false,
                    'latency_ms' => $latencyMs,
                    'status_label' => 'Invalid Secret Key',
                    'error' => 'Paystack rejected the configured secret key (HTTP 401).',
                ];
            } elseif ($res->status() === 403) {
                // Merchant key lacks balance read scope; verify key against lightweight /bank list
                $bankRes = Http::withToken($this->secretKey)->acceptJson()->timeout(6)->get("{$this->baseUrl}/bank", ['perPage' => 1]);
                $ok = $bankRes->successful();
                if ($ok) {
                    $this->circuitBreaker->recordSuccess('paystack');
                }
                $probe = [
                    'reachable' => $ok,
                    'latency_ms' => $latencyMs,
                    'status_label' => $ok ? ucfirst($mode).' Verified (Balance Restricted)' : 'Gateway Unauthorized',
                ];
            } elseif ($res->successful() && ($res->json('status') ?? false)) {
                $this->circuitBreaker->recordSuccess('paystack');
                $balances = $res->json('data') ?? [];
                $ngnEntry = collect(is_array($balances) ? $balances : [])->firstWhere('currency', 'NGN');
                $balanceMinor = is_array($ngnEntry) ? (int) ($ngnEntry['balance'] ?? 0) : null;

                $probe = [
                    'reachable' => true,
                    'latency_ms' => $latencyMs,
                    'balance_minor' => $balanceMinor,
                    'balance_ngn' => $balanceMinor !== null ? round($balanceMinor / 100, 2) : null,
                    'status_label' => ucfirst($mode).' Connected & Verified',
                ];
            } else {
                $probe = [
                    'reachable' => false,
                    'latency_ms' => $latencyMs,
                    'status_label' => 'Gateway Degraded',
                    'error' => (string) ($res->json('message') ?? 'Unexpected response from Paystack.'),
                ];
            }
        } catch (\Throwable $e) {
            $probe = [
                'reachable' => false,
                'latency_ms' => max(1, (int) round((microtime(true) - $startedAt) * 1000)),
                'status_label' => 'Gateway Unreachable',
                'error' => $e->getMessage(),
            ];
        }

        Cache::put('paystack_gateway_probe', $probe, 60);

        return array_merge($base, $probe);
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    public function handleWebhook(string $rawPayload, array $headers): WebhookEvent
    {
        $signatureHeader = $headers['x-paystack-signature']
            ?? $headers['X-Paystack-Signature']
            ?? $headers['HTTP_X_PAYSTACK_SIGNATURE']
            ?? null;

        if (is_array($signatureHeader)) {
            $signatureHeader = $signatureHeader[0] ?? '';
        }

        if (! $signatureHeader) {
            throw PaymentException::webhookSignatureInvalid('Missing Paystack signature header.');
        }

        if (empty($this->secretKey)) {
            throw PaymentException::notConfigured('Paystack webhook verification unavailable without configured keys.');
        }

        $expectedSignature = hash_hmac('sha512', $rawPayload, $this->secretKey);

        if (! hash_equals($expectedSignature, $signatureHeader)) {
            throw PaymentException::webhookSignatureInvalid('Invalid Paystack webhook signature.');
        }

        $payload = json_decode($rawPayload, true);
        if (! $payload) {
            throw new RuntimeException('Invalid JSON payload in webhook.');
        }

        $event = $payload['event'] ?? 'unknown';
        $data = $payload['data'] ?? [];
        $reference = (string) ($data['reference'] ?? $data['transaction_reference'] ?? ($data['transaction']['reference'] ?? ''));
        $amount = (int) ($data['amount'] ?? 0);
        $eventId = (string) ($data['id'] ?? '');

        // Map Paystack charge & refund events to standardized status
        $status = match ($event) {
            'charge.success', 'refund.processed' => 'success',
            'charge.failed', 'refund.failed', 'refund.needs-attention' => 'failed',
            default => 'pending', // e.g. refund.pending, refund.processing, charge.dispute.create
        };

        return new WebhookEvent(
            event_type: $event,
            reference: $reference,
            gateway_event_id: $eventId,
            amount_kobo: $amount,
            status: $status,
            gateway: 'paystack',
            raw_payload: $payload,
        );
    }
}
