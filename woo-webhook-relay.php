<?php
/**
 * Plugin Name:          Woo Webhook Relay
 * Description:          Sends compact, HMAC-signed WooCommerce order events to n8n, Make, Zapier, GoHighLevel or your own API, with background delivery and exponential-backoff retries.
 * Version:              1.0.0
 * Requires at least:    6.4
 * Requires PHP:         8.0
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * Author:               Rahmat Ullah
 * Author URI:           https://rahmatanik.com
 * License:              GPL-2.0-or-later
 * Text Domain:          woo-webhook-relay
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/includes/class-endpoints.php';
require_once __DIR__ . '/includes/class-payload.php';
require_once __DIR__ . '/includes/class-signer.php';
require_once __DIR__ . '/includes/class-retry-policy.php';
require_once __DIR__ . '/includes/class-relay.php';
require_once __DIR__ . '/includes/class-admin.php';

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_action('plugins_loaded', static function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    WWR\Relay::init();
    WWR\Admin::init();
});
