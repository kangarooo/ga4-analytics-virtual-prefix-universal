<?php
/**
 * Plugin Name: GA4 Virtual Prefix (Universal)
 * Description: GA4 virtual page & event prefixing for single-site, subdomains, and multisite WordPress installs.
 * Version: 2.5.0
 * Author: Open Network
 */

if ( ! defined('ABSPATH') ) exit;

/* ======================================================
 * OPTION HELPERS
 * ====================================================== */

function ga4vp_get_ga_id() {
    if ( is_multisite() ) {
        $net = get_site_option('ga4vp_measurement_id');
        if ( $net ) return $net;
    }
    return get_option('ga4vp_measurement_id');
}

function ga4vp_exclude_admins() {
    if ( is_multisite() ) {
        return (bool) get_site_option('ga4vp_exclude_admins', 1);
    }
    return (bool) get_option('ga4vp_exclude_admins', 1);
}

function ga4vp_force_root_prefix() {
    if ( is_multisite() ) {
        return (bool) get_site_option('ga4vp_force_root_prefix', 1);
    }
    // Single-site: always false, locked
    return false;
}

/* ======================================================
 * PREFIX LOGIC
 * ====================================================== */

function ga4vp_get_prefix() {

    // Manual override
    $override = get_option('ga4vp_site_prefix');
    if ( $override ) return sanitize_title($override);

    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    $home = strtolower(parse_url(home_url(), PHP_URL_HOST));

    // SINGLE-SITE root → no prefix
    if ( ! is_multisite() && $host === $home ) {
        return '';
    }

    // MULTISITE root
    if ( is_multisite() && $host === $home ) {
        return ga4vp_force_root_prefix() ? 'root' : '';
    }

    // Subdomain
    if ( str_ends_with($host, '.' . $home) ) {
        return sanitize_title(str_replace('.' . $home, '', $host));
    }

    return is_multisite() && ga4vp_force_root_prefix() ? 'root' : '';
}

/* ======================================================
 * SITE STRUCTURE INFO
 * ====================================================== */

function ga4vp_structure_info() {

    if ( is_multisite() ) {
        return [
            'type' => 'Multisite',
            'desc' => 'Multisite detected. You can choose whether the main site uses a prefix.',
            'example' => ga4vp_force_root_prefix()
                ? 'Main site → /root/<br>Subsites → /{site-prefix}/'
                : 'Main site → /<br>Subsites → /{site-prefix}/'
        ];
    }

    return [
        'type' => 'Single site',
        'desc' => 'Single-site WordPress. Root domain is never prefixed. Subdomains are automatically prefixed.',
        'example' => 'Root → /<br>Subdomain → /subdomain/'
    ];
}

/* ======================================================
 * NETWORK SETTINGS (MULTISITE)
 * ====================================================== */

if ( is_multisite() ) {

    add_action('network_admin_menu', function () {
        add_submenu_page(
            'settings.php',
            'GA4 Virtual Prefix',
            'GA4 Virtual Prefix',
            'manage_network_options',
            'ga4vp-network',
            'ga4vp_network_page'
        );
    });

    function ga4vp_network_page() {

        if ( isset($_POST['submit']) ) {
            check_admin_referer('ga4vp_network');

            update_site_option('ga4vp_measurement_id', sanitize_text_field($_POST['ga4vp_measurement_id']));
            update_site_option('ga4vp_exclude_admins', (int) ($_POST['ga4vp_exclude_admins'] ?? 0));
            update_site_option('ga4vp_force_root_prefix', (int) ($_POST['ga4vp_force_root_prefix'] ?? 0));

            echo '<div class="updated"><p>Settings saved.</p></div>';
        }

        $info = ga4vp_structure_info();
        ?>
        <div class="wrap">
            <h1>GA4 Virtual Prefix — Network Settings</h1>

            <div class="notice notice-info">
                <p><strong>Site structure:</strong> <?php echo esc_html($info['type']); ?></p>
                <p><?php echo esc_html($info['desc']); ?></p>
                <p><em><?php echo $info['example']; ?></em></p>
            </div>

            <form method="post">
                <?php wp_nonce_field('ga4vp_network'); ?>
                <table class="form-table">

                    <tr>
                        <th>GA4 Measurement ID</th>
                        <td>
                            <input type="text" name="ga4vp_measurement_id"
                                   value="<?php echo esc_attr(get_site_option('ga4vp_measurement_id')); ?>"
                                   placeholder="G-XXXXXXXXXX">
                        </td>
                    </tr>

                    <tr>
                        <th>Exclude logged-in admins</th>
                        <td>
                            <input type="hidden" name="ga4vp_exclude_admins" value="0">
                            <label>
                                <input type="checkbox" name="ga4vp_exclude_admins" value="1"
                                    <?php checked(1, get_site_option('ga4vp_exclude_admins', 1)); ?>>
                                Exclude logged-in admins
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th>Prefix main site (multisite)</th>
                        <td>
                            <input type="hidden" name="ga4vp_force_root_prefix" value="0">
                            <label>
                                <input type="checkbox" name="ga4vp_force_root_prefix" value="1"
                                    <?php checked(1, get_site_option('ga4vp_force_root_prefix', 1)); ?>>
                                Use <code>/root/</code> prefix for main site
                            </label>
                            <p class="description">Recommended for analytics separation.</p>
                        </td>
                    </tr>

                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

/* ======================================================
 * SINGLE-SITE SETTINGS
 * ====================================================== */

add_action('admin_menu', function () {
    add_options_page(
        'GA4 Virtual Prefix',
        'GA4 Virtual Prefix',
        'manage_options',
        'ga4vp-site',
        'ga4vp_site_page'
    );
});

add_action('admin_init', function () {
    register_setting('ga4vp_site', 'ga4vp_measurement_id');
    register_setting('ga4vp_site', 'ga4vp_site_prefix');
    register_setting('ga4vp_site', 'ga4vp_exclude_admins', [
        'default' => 1,
        'sanitize_callback' => fn($v) => $v ? 1 : 0
    ]);
});

function ga4vp_site_page() {

    $info = ga4vp_structure_info();
    ?>
    <div class="wrap">
        <h1>GA4 Virtual Prefix</h1>

        <div class="notice notice-info">
            <p><strong>Site structure:</strong> <?php echo esc_html($info['type']); ?></p>
            <p><?php echo esc_html($info['desc']); ?></p>
            <p><em><?php echo $info['example']; ?></em></p>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields('ga4vp_site'); ?>
            <table class="form-table">

                <tr>
                    <th>GA4 Measurement ID</th>
                    <td>
                        <input type="text" name="ga4vp_measurement_id"
                               value="<?php echo esc_attr(get_option('ga4vp_measurement_id')); ?>"
                               placeholder="G-XXXXXXXXXX">
                    </td>
                </tr>

                <tr>
                    <th>Prefix main site</th>
                    <td>
                        <input type="checkbox" checked disabled>
                        <span style="opacity:.6">Automatic (single-site)</span>
                        <p class="description">Single-site root domains are never prefixed.</p>
                    </td>
                </tr>

                <tr>
                    <th>Exclude logged-in admins</th>
                    <td>
                        <input type="hidden" name="ga4vp_exclude_admins" value="0">
                        <label>
                            <input type="checkbox" name="ga4vp_exclude_admins" value="1"
                                <?php checked(1, get_option('ga4vp_exclude_admins', 1)); ?>>
                            Exclude logged-in admins
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Override prefix (optional)</th>
                    <td>
                        <input type="text" name="ga4vp_site_prefix"
                               value="<?php echo esc_attr(get_option('ga4vp_site_prefix')); ?>">
                    </td>
                </tr>

            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/* ======================================================
 * FRONTEND GA4 LOADER
 * ====================================================== */

add_action('wp_head', function () {

    if ( is_admin() ) return;
    if ( ga4vp_exclude_admins() && is_user_logged_in() ) return;

    $ga_id = ga4vp_get_ga_id();
    if ( ! $ga_id ) return;

    $prefix = ga4vp_get_prefix();
    ?>
    <!-- GA4 Virtual Prefix -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($ga_id); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', '<?php echo esc_attr($ga_id); ?>', {
            page_path: '<?php echo $prefix ? '/' . esc_js($prefix) : ''; ?>' + window.location.pathname,
            page_prefix: '<?php echo esc_js($prefix); ?>'
        });

        window.ga4vp_event = function(name, params = {}) {
            params.event_prefix = '<?php echo esc_js($prefix); ?>';
            gtag('event', name, params);
        };
    </script>
    <?php
});