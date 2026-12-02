<?php
/**
 * Konfigurasi WooCommerce, API key Laravel, webhook, dan produk DUMMY.
 * Idempoten. Dijalankan: wp eval-file /setup/configure.php (lihat scripts/setup-wp.sh).
 * Mencetak "KEY=..." hanya saat API key baru dibuat.
 */

// Opsi toko
$options = [
    'woocommerce_currency' => 'IDR',
    'woocommerce_price_num_decimals' => '0',
    'woocommerce_price_thousand_sep' => '.',
    'woocommerce_price_decimal_sep' => ',',
    'woocommerce_default_country' => 'ID:JT',
    'woocommerce_store_city' => 'Semarang',
    'woocommerce_store_address' => 'ISI DARI KLIEN',
    'woocommerce_allowed_countries' => 'all',
    'woocommerce_ship_to_countries' => '',
    'woocommerce_weight_unit' => 'kg',
    'woocommerce_dimension_unit' => 'cm',
    'woocommerce_calc_taxes' => 'no', // pertanyaan klien, lihat TODO-KLIEN.md
    'woocommerce_manage_stock' => 'yes',
    'woocommerce_custom_orders_table_enabled' => 'yes',
    'woocommerce_custom_orders_table_data_sync_enabled' => 'no',
    'blog_public' => '0', // noindex sampai go-live
];
foreach ($options as $name => $value) {
    update_option($name, $value);
}

// Email pelanggan dikirim Laravel (dua bahasa); matikan duplikatnya di WooCommerce.
foreach (['customer_on_hold_order', 'customer_processing_order', 'customer_completed_order', 'customer_refunded_order', 'customer_new_account'] as $email) {
    update_option("woocommerce_{$email}_settings", [...(array) get_option("woocommerce_{$email}_settings", []), 'enabled' => 'no']);
}

// API key khusus Laravel
global $wpdb;
$table = $wpdb->prefix . 'woocommerce_api_keys';
$admin = get_users(['role' => 'administrator', 'number' => 1])[0];
if (getenv('ROTATE_KEY')) {
    $wpdb->delete($table, ['description' => 'Laravel storefront']);
}
if (! $wpdb->get_var($wpdb->prepare("SELECT key_id FROM $table WHERE description = %s", 'Laravel storefront'))) {
    $ck = 'ck_' . wc_rand_hash();
    $cs = 'cs_' . wc_rand_hash();
    $wpdb->insert($table, [
        'user_id' => $admin->ID,
        'description' => 'Laravel storefront',
        'permissions' => 'read_write',
        'consumer_key' => wc_api_hash($ck),
        'consumer_secret' => $cs,
        'truncated_key' => substr($ck, -7),
    ]);
    echo "WC_CONSUMER_KEY=$ck\nWC_CONSUMER_SECRET=$cs\n";
}

// Webhook ke Laravel
wp_set_current_user($admin->ID);
$url = getenv('WC_WEBHOOK_URL');
$secret = getenv('WC_WEBHOOK_SECRET');
if ($url && $secret) {
    $store = WC_Data_Store::load('webhook');
    $existing = [];
    foreach ($store->get_webhooks_ids() as $id) {
        $existing[wc_get_webhook($id)->get_topic()] = $id;
    }
    foreach (['product.created', 'product.updated', 'product.deleted', 'order.updated'] as $topic) {
        $webhook = new WC_Webhook($existing[$topic] ?? 0);
        $webhook->set_name("Laravel $topic");
        $webhook->set_user_id($admin->ID);
        $webhook->set_topic($topic);
        $webhook->set_delivery_url($url);
        $webhook->set_secret($secret);
        $webhook->set_api_version('wp_api_v3');
        $webhook->set_status('active');
        $webhook->set_failure_count(0);
        $webhook->save();
    }
}
