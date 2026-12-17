<?php
namespace WWR;

/**
 * Builds a compact, stable payload from plain order data (no WooCommerce objects needed for tests).
 */
final class Payload
{
    /**
     * @param array<string,mixed> $order  keys: id, number, status, currency, total, subtotal, shipping_total, discount_total,
     *                                    payment_method, date_created, billing{...}, shipping{...}, items[...], meta{...}
     * @return array<string,mixed>
     */
    public static function build(string $event, array $order, string $siteUrl, ?string $previousStatus = null): array
    {
        $billing = $order['billing'] ?? [];
        return [
            'event' => $event,
            'id' => self::uuid(),
            'site' => $siteUrl,
            'occurred_at' => gmdate('c'),
            'order' => [
                'id' => (int) $order['id'],
                'number' => (string) ($order['number'] ?? $order['id']),
                'status' => $order['status'],
                'previous_status' => $previousStatus,
                'currency' => $order['currency'],
                'total' => self::money($order['total'] ?? 0),
                'subtotal' => self::money($order['subtotal'] ?? 0),
                'shipping_total' => self::money($order['shipping_total'] ?? 0),
                'discount_total' => self::money($order['discount_total'] ?? 0),
                'payment_method' => $order['payment_method'] ?? '',
                'created_at' => $order['date_created'] ?? null,
                'customer' => [
                    'first_name' => $billing['first_name'] ?? '',
                    'last_name' => $billing['last_name'] ?? '',
                    'email' => strtolower(trim($billing['email'] ?? '')),
                    'phone' => $billing['phone'] ?? '',
                    'city' => $billing['city'] ?? '',
                    'country' => $billing['country'] ?? '',
                ],
                'items' => array_map(static fn ($i) => [
                    'product_id' => (int) ($i['product_id'] ?? 0),
                    'sku' => (string) ($i['sku'] ?? ''),
                    'name' => (string) ($i['name'] ?? ''),
                    'quantity' => (int) ($i['quantity'] ?? 1),
                    'total' => self::money($i['total'] ?? 0),
                ], $order['items'] ?? []),
                'meta' => (object) ($order['meta'] ?? []),
            ],
        ];
    }

    public static function money($v): string
    {
        return number_format((float) $v, 2, '.', '');
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
