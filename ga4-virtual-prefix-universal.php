<?php
/**
 * Plugin Name:       GA4 Virtual Prefix (Universal)
 * Plugin URI:        https://github.com/kangarooo/ga4-analytics-virtual-prefix-universal
 * Description:       GA4 virtual page & event prefixing for single-site, subdomains, and multisite WordPress installs.
 * Version:           3.1.0
 * Requires at least: 5.3
 * Requires PHP:      7.0
 * Author:            Open Network
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Network:           true
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'GA4VP_VERSION', '3.1.0' );

/* ============================================================================
 * HELPERS
 * ========================================================================= */

/**
 * Normalise a host name: lowercase, no port, no leading "www.".
 */
function ga4vp_normalize_host( $host ) {
    $host = strtolower( (string) $host );
    $host = preg_replace( '/:\d+$/', '', $host );
    return preg_replace( '/^www\./', '', $host );
}

/**
 * The current site's domain, taken from its configured home URL.
 *
 * Uses home_url() rather than the HTTP Host header: the header can be
 * spoofed and, with a page cache, a spoofed value could be cached for
 * every visitor. home_url() is per-site in multisite and follows
 * mapped domains.
 */
function ga4vp_site_domain() {
    return ga4vp_normalize_host( wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/**
 * Keep only a valid GA4 Measurement ID (G-XXXXXXXXXX), otherwise empty.
 */
function ga4vp_sanitize_measurement_id( $value ) {
    $value = strtoupper( trim( sanitize_text_field( (string) $value ) ) );
    return preg_match( '/^G-[A-Z0-9]{4,20}$/', $value ) ? $value : '';
}

/**
 * Clean a prefix: allow letters, digits, dots, dashes, underscores, slashes.
 */
function ga4vp_sanitize_prefix( $value ) {
    $value = strtolower( trim( sanitize_text_field( (string) $value ) ) );
    $value = preg_replace( '#[^a-z0-9._/\-]#', '', $value );
    return trim( $value, '/' );
}

/**
 * Measurement ID. Priority: site option → network option → empty.
 */
function ga4vp_get_measurement_id() {
    $site_id = get_option( 'ga4vp_measurement_id', '' );
    if ( ! empty( $site_id ) ) {
        return $site_id;
    }
    if ( is_multisite() ) {
        return (string) get_site_option( 'ga4vp_measurement_id', '' );
    }
    return '';
}

/**
 * Prefix. Priority: site override → network override → site domain.
 */
function ga4vp_get_prefix() {
    $site_prefix = get_option( 'ga4vp_site_prefix', '' );
    if ( ! empty( $site_prefix ) ) {
        return $site_prefix;
    }
    if ( is_multisite() ) {
        $network_prefix = get_site_option( 'ga4vp_network_prefix', '' );
        if ( ! empty( $network_prefix ) ) {
            return $network_prefix;
        }
    }
    return ga4vp_site_domain();
}

/**
 * Admin exclusion. Priority: site setting → network setting → true.
 */
function ga4vp_exclude_admins() {
    $site_setting = get_option( 'ga4vp_exclude_admins', null );
    if ( null !== $site_setting && '' !== $site_setting ) {
        return (bool) $site_setting;
    }
    if ( is_multisite() ) {
        return (bool) get_site_option( 'ga4vp_exclude_admins', 1 );
    }
    return true;
}

/* ============================================================================
 * NETWORK SETTINGS (multisite only)
 * ========================================================================= */

if ( is_multisite() ) {

    add_action( 'network_admin_menu', function () {
        add_submenu_page(
            'settings.php',
            'GA4 Virtual Prefix',
            'GA4 Virtual Prefix',
            'manage_network_options',
            'ga4vp-network',
            'ga4vp_render_network_page'
        );
    } );

    function ga4vp_render_network_page() {
        if ( ! current_user_can( 'manage_network_options' ) ) {
            return;
        }

        if ( isset( $_POST['ga4vp_submit'] ) ) {
            check_admin_referer( 'ga4vp_network_settings' );

            $raw_id = wp_unslash( $_POST['ga4vp_measurement_id'] ?? '' );
            $id     = ga4vp_sanitize_measurement_id( $raw_id );
            update_site_option( 'ga4vp_measurement_id', $id );

            update_site_option( 'ga4vp_exclude_admins', empty( $_POST['ga4vp_exclude_admins'] ) ? 0 : 1 );

            $prefix = ga4vp_sanitize_prefix( wp_unslash( $_POST['ga4vp_network_prefix'] ?? '' ) );
            if ( '' === $prefix ) {
                delete_site_option( 'ga4vp_network_prefix' );
            } else {
                update_site_option( 'ga4vp_network_prefix', $prefix );
            }

            if ( '' !== trim( $raw_id ) && '' === $id ) {
                echo '<div class="notice notice-error"><p>The Measurement ID must look like <code>G-XXXXXXXXXX</code>. It was not saved.</p></div>';
            } else {
                echo '<div class="notice notice-success"><p><strong>Settings saved.</strong> Clear your page cache so visitors get the new code.</p></div>';
            }
        }

        $measurement_id = get_site_option( 'ga4vp_measurement_id', '' );
        $exclude_admins = get_site_option( 'ga4vp_exclude_admins', 1 );
        $prefix         = get_site_option( 'ga4vp_network_prefix', '' );
        ?>
        <div class="wrap">
            <h1>GA4 Virtual Prefix — Network Settings</h1>

            <div class="notice notice-info inline">
                <p>These settings apply to every site in the network. A site can override them under its own <em>Settings → GA4 Virtual Prefix</em>.</p>
                <p>Each site is tracked under its own domain, e.g. <code>/example.com/about</code> and <code>/blog.example.com/about</code>.</p>
            </div>

            <form method="post" action="">
                <?php wp_nonce_field( 'ga4vp_network_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ga4vp_measurement_id">GA4 Measurement ID</label></th>
                        <td>
                            <input type="text" id="ga4vp_measurement_id" name="ga4vp_measurement_id"
                                   value="<?php echo esc_attr( $measurement_id ); ?>"
                                   placeholder="G-XXXXXXXXXX" class="regular-text">
                            <p class="description">Used by every site that has no ID of its own.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Admin tracking</th>
                        <td>
                            <label>
                                <input type="checkbox" name="ga4vp_exclude_admins" value="1" <?php checked( (int) $exclude_admins, 1 ); ?>>
                                Exclude logged-in administrators from tracking
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ga4vp_network_prefix">Prefix override <span style="font-weight:normal">(optional)</span></label></th>
                        <td>
                            <input type="text" id="ga4vp_network_prefix" name="ga4vp_network_prefix"
                                   value="<?php echo esc_attr( $prefix ); ?>"
                                   placeholder="each site's own domain" class="regular-text">
                            <p class="description">Leave blank so each site uses its own domain. A value here gives <strong>all</strong> sites the same prefix.</p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="ga4vp_submit" class="button button-primary" value="Save Network Settings">
                </p>
            </form>
        </div>
        <?php
    }
}

/* ============================================================================
 * SITE SETTINGS (every site)
 * ========================================================================= */

add_action( 'admin_menu', function () {
    add_options_page(
        'GA4 Virtual Prefix',
        'GA4 Virtual Prefix',
        'manage_options',
        'ga4vp-site',
        'ga4vp_render_site_page'
    );
} );

add_action( 'admin_init', function () {
    register_setting( 'ga4vp_site_settings', 'ga4vp_measurement_id', array(
        'type'              => 'string',
        'sanitize_callback' => function ( $value ) {
            $clean = ga4vp_sanitize_measurement_id( $value );
            if ( '' !== trim( (string) $value ) && '' === $clean ) {
                add_settings_error( 'ga4vp_measurement_id', 'ga4vp_bad_id', 'The Measurement ID must look like G-XXXXXXXXXX. It was not saved.' );
            }
            return $clean;
        },
    ) );

    register_setting( 'ga4vp_site_settings', 'ga4vp_exclude_admins', array(
        'type'              => 'integer',
        'sanitize_callback' => function ( $value ) {
            return empty( $value ) ? 0 : 1;
        },
    ) );

    register_setting( 'ga4vp_site_settings', 'ga4vp_site_prefix', array(
        'type'              => 'string',
        'sanitize_callback' => 'ga4vp_sanitize_prefix',
    ) );
} );

// "Settings" link on the Plugins screen.
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ga4vp-site' ) ) . '">Settings</a>' );
    return $links;
} );
add_filter( 'network_admin_plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    array_unshift( $links, '<a href="' . esc_url( network_admin_url( 'settings.php?page=ga4vp-network' ) ) . '">Settings</a>' );
    return $links;
} );

function ga4vp_render_site_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $measurement_id = get_option( 'ga4vp_measurement_id', '' );
    $exclude_admins = ga4vp_exclude_admins();
    $prefix         = get_option( 'ga4vp_site_prefix', '' );
    $domain         = ga4vp_site_domain();
    $network_id     = is_multisite() ? get_site_option( 'ga4vp_measurement_id', '' ) : '';
    $effective_id   = ga4vp_get_measurement_id();
    ?>
    <div class="wrap">
        <h1>GA4 Virtual Prefix</h1>
        <?php settings_errors( 'ga4vp_measurement_id' ); ?>

        <div class="notice notice-info inline">
            <p>Pages on this site are sent to GA4 as <code>/<?php echo esc_html( ga4vp_get_prefix() ); ?>/page-path</code>.</p>
            <p>Measurement ID in use: <code><?php echo $effective_id ? esc_html( $effective_id ) : 'none — tracking is off'; ?></code></p>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'ga4vp_site_settings' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="ga4vp_measurement_id">GA4 Measurement ID</label></th>
                    <td>
                        <input type="text" id="ga4vp_measurement_id" name="ga4vp_measurement_id"
                               value="<?php echo esc_attr( $measurement_id ); ?>"
                               placeholder="<?php echo esc_attr( $network_id ? $network_id : 'G-XXXXXXXXXX' ); ?>" class="regular-text">
                        <?php if ( is_multisite() ) : ?>
                            <p class="description">Leave blank to use the network ID<?php echo $network_id ? ': <code>' . esc_html( $network_id ) . '</code>' : ' (none set yet)'; ?>.</p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Admin tracking</th>
                    <td>
                        <input type="hidden" name="ga4vp_exclude_admins" value="0">
                        <label>
                            <input type="checkbox" name="ga4vp_exclude_admins" value="1" <?php checked( $exclude_admins ); ?>>
                            Exclude logged-in administrators from tracking
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ga4vp_site_prefix">Prefix override <span style="font-weight:normal">(optional)</span></label></th>
                    <td>
                        <input type="text" id="ga4vp_site_prefix" name="ga4vp_site_prefix"
                               value="<?php echo esc_attr( $prefix ); ?>"
                               placeholder="<?php echo esc_attr( $domain ); ?>" class="regular-text">
                        <p class="description">Leave blank to use this site's domain: <code><?php echo esc_html( $domain ); ?></code></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/* ============================================================================
 * FRONTEND TRACKING CODE
 * ========================================================================= */

add_action( 'wp_head', function () {

    // Never track previews inside the Customizer.
    if ( is_customize_preview() ) {
        return;
    }

    $measurement_id = ga4vp_get_measurement_id();
    $prefix         = ga4vp_get_prefix();
    $is_admin_user  = current_user_can( 'manage_options' );

    if ( $is_admin_user ) {
        echo "\n<!-- GA4 Virtual Prefix " . esc_html( GA4VP_VERSION ) . ' | ID: ' . esc_html( $measurement_id ? $measurement_id : 'NOT SET' ) . ' | Prefix: ' . esc_html( $prefix ) . ' | Exclude admins: ' . ( ga4vp_exclude_admins() ? 'yes' : 'no' ) . " -->\n";
    }

    if ( empty( $measurement_id ) ) {
        return;
    }

    if ( $is_admin_user && ga4vp_exclude_admins() ) {
        echo "<!-- GA4 Virtual Prefix: not loaded for you (admin tracking excluded) -->\n";
        return;
    }
    ?>
<!-- GA4 Virtual Prefix -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $measurement_id ); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
(function () {
    var prefix = '<?php echo esc_js( $prefix ); ?>';
    var l = window.location;
    // GA4 builds "Page path" from page_location, so the prefix goes into the URL path.
    gtag('config', '<?php echo esc_js( $measurement_id ); ?>', {
        page_location: l.protocol + '//' + l.host + '/' + prefix + l.pathname + l.search,
        page_prefix: prefix
    });
    window.ga4vp_event = function (name, params) {
        params = params || {};
        params.event_prefix = prefix;
        gtag('event', name, params);
    };
})();
</script>
    <?php
}, 1 );

/* ============================================================================
 * UNINSTALL
 * ========================================================================= */

register_uninstall_hook( __FILE__, 'ga4vp_uninstall' );

function ga4vp_uninstall() {
    $options = array( 'ga4vp_measurement_id', 'ga4vp_exclude_admins', 'ga4vp_site_prefix' );

    if ( is_multisite() ) {
        delete_site_option( 'ga4vp_measurement_id' );
        delete_site_option( 'ga4vp_exclude_admins' );
        delete_site_option( 'ga4vp_network_prefix' );
        delete_site_option( 'ga4vp_force_root_prefix' ); // left over from 2.x

        foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $blog_id ) {
            switch_to_blog( $blog_id );
            foreach ( $options as $option ) {
                delete_option( $option );
            }
            restore_current_blog();
        }
    } else {
        foreach ( $options as $option ) {
            delete_option( $option );
        }
    }
}
