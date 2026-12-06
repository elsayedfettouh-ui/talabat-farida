<?php

namespace App\Payments;

/** A payment as Moyasar returns it; amounts in halalas. Only what the store keeps is read. */
final class GatewayPayment
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly int $amount,
        public readonly string $currency,
        public readonly int $refunded,
        public readonly ?string $method,
        public readonly ?string $brand,
        public readonly ?string $last4,
        public readonly ?string $message,
        public readonly ?int $orderNumber,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function from(array $data): self
    {
        $source = is_array($data['source'] ?? null) ? $data['source'] : [];
        $digits = preg_replace('/\D/', '', (string) ($source['number'] ?? ''));
        $order = $data['metadata']['order_number'] ?? null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            amount: (int) ($data['amount'] ?? 0),
            currency: strtoupper((string) ($data['currency'] ?? '')),
            refunded: (int) ($data['refunded'] ?? 0),
            method: isset($source['type']) ? mb_substr((string) $source['type'], 0, 20) : null,
            brand: isset($source['company']) ? mb_substr((string) $source['company'], 0, 20) : null,
            last4: strlen($digits) >= 4 ? substr($digits, -4) : null,
            message: isset($source['message']) ? mb_substr((string) $source['message'], 0, 255) : null,
            orderNumber: is_numeric($order) ? (int) $order : null,
        );
    }

    public function paid(): bool
    {
        return in_array($this->status, ['paid', 'captured'], true);
    }
}
