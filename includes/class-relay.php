<?php
namespace WWR;

use WC_Order;

final class Relay
{
    public const ACTION = 'wwr_deliver';
    public const GROUP = 'woo-webhook-relay';

    public static function init(): void
    {
        add_action('woocommerce_checkout_order_processed', [self::class, 'on_created'], 20, 1);
        add_action('woocommerce_store_api_checkout_order_processed', [self::class, 'on_created_block'], 20, 1);
        add_action('woocommerce_order_status_changed', [self::class, 'on_status'], 20, 3);
        add_action(self::ACTION, [self::class, 'deliver'], 10, 4);
    }

    public static function on_created($orderId): void
    {
        $order = wc_get_order($orderId);
        if ($order) {
            self::dispatch('order.created', $order);
        }
    }

    public static function on_created_block($order): void
    {
        if ($order instanceof WC_Order) {
            self::dispatch('order.created', $order);
        }
    }

    public static function on_status($orderId, string $from, string $to): void
    {
        $order = wc_get_order($orderId);
        if ($order) {
            self::dispatch('order.status.' . $to, $order, $from);
        }
    }

    /** @return array<string,mixed> */
    public static function order_data(WC_Order $o): array
    {
        $items = [];
        foreach ($o->get_items() as $item) {
            $product = $item->get_product();
            $items[] = [
                'product_id' => $item->get_product_id(),
                'sku' => $product ? $product->get_sku() : '',
                'name' => $item->get_name(),
                'quantity' => $item->get_quantity(),
                'total' => $item->get_total(),
            ];
        }
        return [
            'id' => $o->get_id(),
            'number' => $o->get_order_number(),
            'status' => $o->get_status(),
            'currency' => $o->get_currency(),
            'total' => $o->get_total(),
            'subtotal' => $o->get_subtotal(),
            'shipping_total' => $o->get_shipping_total(),
            'discount_total' => $o->get_discount_total(),
            'payment_method' => $o->get_payment_method(),
            'date_created' => $o->get_date_created() ? $o->get_date_created()->date('c') : null,
            'billing' => $o->get_address('billing'),
            'items' => $items,
            'meta' => apply_filters('wwr_order_meta', [], $o),
        ];
    }

    public static function dispatch(string $event, WC_Order $order, ?string $from = null): void
    {
        $urls = Endpoints::for_event(Endpoints::parse((string) get_option('wwr_endpoints', '')), $event);
        if (!$urls) {
            return;
        }
        $payload = apply_filters('wwr_payload', Payload::build($event, self::order_data($order), home_url(), $from), $order, $event);
        $body = wp_json_encode($payload);
        foreach ($urls as $url) {
            as_enqueue_async_action(self::ACTION, [$url, $body, 1, $payload['id']], self::GROUP);
        }
    }

    public static function deliver(string $url, string $body, int $attempt, string $deliveryId): void
    {
        $secret = (string) get_option('wwr_secret', '');
        $headers = Signer::headers($body, $secret) + ['X-Relay-Delivery' => $deliveryId, 'X-Relay-Attempt' => (string) $attempt];
        $res = wp_remote_post($url, ['timeout' => 15, 'headers' => $headers, 'body' => $body, 'redirection' => 0]);
        $status = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
        $logger = wc_get_logger();
        $ctx = ['source' => 'woo-webhook-relay'];

        if ($status >= 200 && $status < 300) {
            $logger->info("Delivered $deliveryId to $url (attempt $attempt, HTTP $status)", $ctx);
            return;
        }
        $policy = new Retry_Policy();
        $delay = $policy->retryable($status) ? $policy->delay($attempt + 1) : null;
        $reason = is_wp_error($res) ? $res->get_error_message() : "HTTP $status";
        if ($delay === null) {
            $logger->error("Gave up on $deliveryId to $url after attempt $attempt: $reason", $ctx);
            do_action('wwr_delivery_failed', $url, $body, $reason);
            return;
        }
        $logger->warning("Retrying $deliveryId to $url in {$delay}s: $reason", $ctx);
        as_schedule_single_action(time() + $delay, self::ACTION, [$url, $body, $attempt + 1, $deliveryId], self::GROUP);
    }
}
