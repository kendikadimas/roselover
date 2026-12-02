<?php
/**
 * Plugin Name: Roselover Headless
 * Description: WordPress hanya sebagai backend: alihkan frontend publik, matikan XML-RPC, penyesuaian lokal.
 */

defined('ABSPATH') || exit;

// XML-RPC mati total.
if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
    http_response_code(403);
    exit;
}
add_filter('xmlrpc_enabled', '__return_false');

// Semua rute frontend publik -> domain Laravel. template_redirect tidak jalan untuk
// wp-admin, wp-login.php, maupun wp-json, jadi ketiganya otomatis dikecualikan.
add_action('template_redirect', function () {
    $frontend = getenv('ROSELOVER_FRONTEND_URL') ?: (defined('ROSELOVER_FRONTEND_URL') ? ROSELOVER_FRONTEND_URL : '');
    if (! $frontend || is_robots()) {
        return;
    }
    wp_redirect(rtrim($frontend, '/') . '/', 302);
    exit;
}, 0);

// Daftar user lewat REST publik tidak perlu.
add_filter('rest_endpoints', function (array $endpoints) {
    if (! is_user_logged_in()) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }

    return $endpoints;
});

// ---- HANYA LOKAL. Di produksi (HTTPS) blok ini tidak aktif. ----
if (wp_get_environment_type() === 'local') {
    // WooCommerce hanya menerima Basic Auth lewat HTTPS. Pura-pura HTTPS HANYA selama autentikasi
    // (prioritas WooCommerce = 15), supaya URL gambar dll. tetap http.
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/wp-json/wc/') && ! empty($_SERVER['PHP_AUTH_USER'])) {
        add_filter('determine_current_user', function ($user) {
            $_SERVER['HTTPS'] = 'on';

            return $user;
        }, 14);
        add_filter('determine_current_user', function ($user) {
            unset($_SERVER['HTTPS']);

            return $user;
        }, 16);
    }
    // Izinkan webhook ke Laravel di host (IP privat, port 8000).
    add_filter('http_request_host_is_external', fn ($external, $host) => $host === 'host.docker.internal' ? true : $external, 10, 2);
    add_filter('http_allowed_safe_ports', fn (array $ports) => [...$ports, 8000]);
}
