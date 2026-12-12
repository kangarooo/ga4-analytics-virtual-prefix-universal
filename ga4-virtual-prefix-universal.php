<?php
/**
 * Plugin Name: GA4 Virtual Prefix (Universal)
 * Description: GA4 virtual page & event prefixing for single-site, subdomains, and multisite WordPress installs.
 * Version: 2.7.0
 * Author: Open Network
 * Network: true
 */

if ( ! defined('ABSPATH') ) exit;

/* ======================================================
 * OPTION HELPERS
 * ====================================================== */

function ga4vp_get_ga_id() {
    if ( is_multisite() ) {
        // In multisite, ALWAYS use network setting for all sites
        return get_site_option('ga4vp_measurement_id');
    }
    // Single site uses its own option
    return get_option('ga4vp_measurement_id');
}

function ga4vp_exclude_admins() {
    if ( is_multisite() ) {
        // In multisite, ALWAYS use network setting for all sites
        return (bool) get_site_option('ga4vp_exclude_admins', 1);
    }
    // Single site uses its own option
    return (bool) get_option('ga4vp_exclude_admins', 1);
}

/* ======================================================
 * PREFIX LOGIC
 * ====================================================== */

function ga4vp_get_prefix() {

    // Get current host and remove port if present
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    
    // Remove www. if present
    $host = preg_replace('/^www\./', '', $host);

    // Check for manual override
    if ( is_multisite() ) {
        $override = get_site_option('ga4vp_network_prefix');
        if ( $override ) return $override;
    } else {
        $override = get_option('ga4vp_site_prefix');
        if ( $override ) return $override;
    }
    
    // Return the full domain as prefix
    return $host;
}

/* ======================================================
 * SITE STRUCTURE INFO
 * ====================================================== */

function ga4vp_structure_info() {

    if ( is_multisite() ) {
        return [
            'type' => 'Multisite',
            'desc' => 'Multisite detected. Analytics are configured network-wide. Each site uses its full domain as prefix.',
            'example' => 'Main site → /example.com/<br>Subsites → /subdomain.example.com/'
        ];
    }

    return [
        'type' => 'Single site',
        'desc' => 'Single-site WordPress. Uses full domain name as prefix (www. is automatically removed).',
        'example' => 'example.com → /example.com/<br>www.example.com → /example.com/'
    ];
}

/* ======================================================
 * NETWORK SETTINGS (MULTISITE ONLY)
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
            
            // Clear the option if empty, otherwise save it
            $network_prefix = isset($_POST['ga4vp_network_prefix']) ? trim(sanitize_text_field($_POST['ga4vp_network_prefix'])) : '';
            if ( $network_prefix === '' ) {
                delete_site_option('ga4vp_network_prefix');
            } else {
                update_site_option('ga4vp_network_prefix', $network_prefix);
            }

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
                                   placeholder="G-XXXXXXXXXX"
                                   style="width: 300px;">
                            <p class="description">This ID will be used across all sites in the network.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Exclude logged-in admins</th>
                        <td>
                            <input type="hidden" name="ga4vp_exclude_admins" value="0">
                            <label>
                                <input type="checkbox" name="ga4vp_exclude_admins" value="1"
                                    <?php checked(1, get_site_option('ga4vp_exclude_admins', 1)); ?>>
                                Exclude logged-in admins from tracking
                            </label>
                            <p class="description">Prevents tracking for any logged-in user with admin capabilities.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Override prefix (optional)</th>
                        <td>
                            <?php
                            $current_host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
                            $current_host = preg_replace('/^www\./', '', $current_host);
                            ?>
                            <input type="text" name="ga4vp_network_prefix"
                                   value="<?php echo esc_attr(get_site_option('ga4vp_network_prefix')); ?>"
                                   placeholder="<?php echo esc_attr($current_host); ?>"
                                   style="width: 300px;">
                            <p class="description">Leave blank to use domain name: <code><?php echo esc_html($current_host); ?></code></p>
                        </td>
                    </tr>

                </table>
                <?php submit_button('Save Network Settings'); ?>
            </form>
        </div>
        <?php
    }
}

/* ======================================================
 * SINGLE-SITE SETTINGS (SINGLE-SITE MODE ONLY)
 * ====================================================== */

// Add settings page for single-site OR individual subsites in multisite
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
    register_setting('ga4vp_site', 'ga4vp_site_prefix', [
        'sanitize_callback' => function($value) {
            // Trim and check if empty
            $value = trim(sanitize_text_field($value));
            if ( $value === '' ) {
                delete_option('ga4vp_site_prefix');
                return '';
            }
            return $value;
        }
    ]);
    register_setting('ga4vp_site', 'ga4vp_exclude_admins', [
        'default' => 1,
        'sanitize_callback' => function($v) { return $v ? 1 : 0; }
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
                               placeholder="G-XXXXXXXXXX"
                               style="width: 300px;">
                        <?php if ( is_multisite() ): ?>
                        <p class="description">Leave blank to use network-wide setting: <code><?php echo esc_html(get_site_option('ga4vp_measurement_id') ?: 'Not set'); ?></code></p>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <th>Exclude logged-in admins</th>
                    <td>
                        <input type="hidden" name="ga4vp_exclude_admins" value="0">
                        <label>
                            <input type="checkbox" name="ga4vp_exclude_admins" value="1"
                                <?php checked(1, get_option('ga4vp_exclude_admins', 1)); ?>>
                            Exclude logged-in admins from tracking
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Override prefix (optional)</th>
                    <td>
                        <?php
                        $current_host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
                        $current_host = preg_replace('/^www\./', '', $current_host);
                        ?>
                        <input type="text" name="ga4vp_site_prefix"
                               value="<?php echo esc_attr(get_option('ga4vp_site_prefix')); ?>"
                               placeholder="<?php echo esc_attr($current_host); ?>"
                               style="width: 300px;">
                        <p class="description">Leave blank to use domain name: <code><?php echo esc_html($current_host); ?></code></p>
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
    
    $ga_id = ga4vp_get_ga_id();
    $prefix = ga4vp_get_prefix();
    
    // Debug info for admins
    if ( current_user_can('manage_options') ) {
        echo "\n<!-- GA4 Virtual Prefix Debug -->\n";
        echo "<!-- Is Multisite: " . (is_multisite() ? 'YES' : 'NO') . " -->\n";
        echo "<!-- Is Main Site: " . (is_multisite() && is_main_site() ? 'YES' : 'NO') . " -->\n";
        echo "<!-- Current Host: " . esc_html($_SERVER['HTTP_HOST'] ?? 'unknown') . " -->\n";
        echo "<!-- GA4 ID: " . ($ga_id ? esc_html($ga_id) : 'NOT SET') . " -->\n";
        echo "<!-- Prefix: " . ($prefix ? esc_html($prefix) : 'NONE') . " -->\n";
        echo "<!-- Exclude Admins: " . (ga4vp_exclude_admins() ? 'YES' : 'NO') . " -->\n";
        
        if ( is_multisite() ) {
            echo "<!-- Override Setting: " . esc_html(get_site_option('ga4vp_network_prefix') ?: 'NOT SET') . " -->\n";
            $network = get_network();
            echo "<!-- Network Domain: " . esc_html($network->domain) . " -->\n";
            $current_blog = get_blog_details();
            if ( $current_blog ) {
                echo "<!-- Blog Path: " . esc_html($current_blog->path) . " -->\n";
                echo "<!-- Blog Domain: " . esc_html($current_blog->domain) . " -->\n";
            }
        } else {
            echo "<!-- Override Setting: " . esc_html(get_option('ga4vp_site_prefix') ?: 'NOT SET') . " -->\n";
        }
        echo "<!-- /GA4 Virtual Prefix Debug -->\n\n";
    }
    
    // Check if GA4 ID is set
    if ( ! $ga_id ) {
        if ( current_user_can('manage_options') ) {
            echo '<!-- GA4 Virtual Prefix: No Measurement ID configured -->' . "\n";
        }
        return;
    }
    
    // Check if we should exclude this user
    if ( ga4vp_exclude_admins() && current_user_can('manage_options') ) {
        echo '<!-- GA4 Virtual Prefix: Admin tracking disabled (you are excluded) -->' . "\n";
        return;
    }

    ?>
<!-- GA4 Virtual Prefix -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($ga_id); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());

gtag('config', '<?php echo esc_js($ga_id); ?>', {
    page_path: '/<?php echo esc_js($prefix); ?>' + window.location.pathname,
    page_prefix: '<?php echo esc_js($prefix); ?>',
    page_location: window.location.href,
    page_title: document.title
});

window.ga4vp_event = function(name, params) {
    params = params || {};
    params.event_prefix = '<?php echo esc_js($prefix); ?>';
    gtag('event', name, params);
};
</script>
    <?php
}, 1);
