<?php
namespace WWR;

final class Admin
{
    public static function init(): void
    {
        add_action('admin_menu', static function () {
            add_submenu_page('woocommerce', 'Webhook Relay', 'Webhook Relay', 'manage_woocommerce', 'woo-webhook-relay', [self::class, 'render']);
        });
        add_action('admin_init', static function () {
            register_setting('wwr', 'wwr_endpoints', ['sanitize_callback' => static fn ($v) => sanitize_textarea_field((string) $v)]);
            register_setting('wwr', 'wwr_secret', ['sanitize_callback' => static fn ($v) => sanitize_text_field((string) $v)]);
        });
        add_action('admin_post_wwr_test', [self::class, 'send_test']);
    }

    public static function render(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $secret = (string) get_option('wwr_secret', '');
        if ($secret === '') {
            $secret = wp_generate_password(40, false);
            update_option('wwr_secret', $secret);
        }
        ?>
        <div class="wrap">
            <h1>Webhook Relay</h1>
            <form method="post" action="options.php">
                <?php settings_fields('wwr'); ?>
                <h2>Endpoints</h2>
                <p>One per line: <code>events | URL</code>. Events: <code>order.created</code>, <code>order.status.&lt;status&gt;</code>, <code>order.status.*</code>, <code>*</code>.</p>
                <textarea name="wwr_endpoints" rows="8" class="large-text code" placeholder="order.created | https://hook.make.com/xyz&#10;order.status.completed,order.status.refunded | https://n8n.example.com/webhook/woo"><?php echo esc_textarea((string) get_option('wwr_endpoints', '')); ?></textarea>
                <h2>Signing secret</h2>
                <input name="wwr_secret" class="regular-text code" value="<?php echo esc_attr($secret); ?>">
                <p class="description">Verify <code>X-Relay-Signature: sha256=HMAC_SHA256(raw_body, secret)</code> on the receiving side.</p>
                <?php submit_button(); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="wwr_test">
                <?php wp_nonce_field('wwr_test'); ?>
                <?php submit_button('Send test event to all endpoints', 'secondary'); ?>
            </form>
            <p>Delivery logs: <a href="<?php echo esc_url(admin_url('admin.php?page=wc-status&tab=logs')); ?>">WooCommerce → Status → Logs</a> (source <code>woo-webhook-relay</code>). Queue: <a href="<?php echo esc_url(admin_url('admin.php?page=wc-status&tab=action-scheduler&s=wwr_deliver')); ?>">Scheduled Actions</a>.</p>
        </div>
        <?php
    }

    public static function send_test(): void
    {
        check_admin_referer('wwr_test');
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Not allowed');
        }
        $sample = ['id' => 0, 'number' => 'TEST', 'status' => 'processing', 'currency' => get_woocommerce_currency(), 'total' => 0,
            'billing' => ['first_name' => 'Test', 'email' => get_option('admin_email')], 'items' => []];
        $payload = Payload::build('test', $sample, home_url());
        $body = wp_json_encode($payload);
        foreach (Endpoints::parse((string) get_option('wwr_endpoints', '')) as $e) {
            as_enqueue_async_action(Relay::ACTION, [$e['url'], $body, 1, $payload['id']], Relay::GROUP);
        }
        wp_safe_redirect(admin_url('admin.php?page=woo-webhook-relay&tested=1'));
        exit;
    }
}
