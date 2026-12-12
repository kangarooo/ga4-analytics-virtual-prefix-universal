<?php
/**
 * Plugin Name: GA4 Virtual Prefix (Universal)
 * Description: GA4 virtual page & event prefixing for single-site, subdomains, and multisite WordPress installs.
 * Version: 3.0.0
 * Author: Open Network
 * Network: true
 * License: GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * Get the GA4 Measurement ID
 * Priority: Site option → Network option → null
 */
function ga4vp_get_measurement_id() {
    // Check site-specific setting first
    $site_id = get_option( 'ga4vp_measurement_id' );
    if ( ! empty( $site_id ) ) {
        return $site_id;
    }
    
    // Fall back to network setting in multisite
    if ( is_multisite() ) {
        $network_id = get_site_option( 'ga4vp_measurement_id' );
        if ( ! empty( $network_id ) ) {
            return $network_id;
        }
    }
    
    return null;
}

/**
 * Get the domain prefix
 * Priority: Site override → Network override → Auto-detect domain
 */
function ga4vp_get_prefix() {
    // Check site-specific override first
    $site_prefix = get_option( 'ga4vp_site_prefix' );
    if ( ! empty( $site_prefix ) ) {
        return trim( $site_prefix );
    }
    
    // Check network override in multisite
    if ( is_multisite() ) {
        $network_prefix = get_site_option( 'ga4vp_network_prefix' );
        if ( ! empty( $network_prefix ) ) {
            return trim( $network_prefix );
        }
    }
    
    // Auto-detect from current domain
    $host = strtolower( $_SERVER['HTTP_HOST'] ?? '' );
    $host = preg_replace( '/:\d+$/', '', $host ); // Remove port
    $host = preg_replace( '/^www\./', '', $host ); // Remove www.
    
    return $host;
}

/**
 * Check if admin tracking should be excluded
 * Priority: Site setting → Network setting → Default (true)
 */
function ga4vp_exclude_admins() {
    // Get site setting
    $site_setting = get_option( 'ga4vp_exclude_admins' );
    if ( $site_setting !== false ) {
        return (bool) $site_setting;
    }
    
    // Get network setting in multisite
    if ( is_multisite() ) {
        $network_setting = get_site_option( 'ga4vp_exclude_admins' );
        if ( $network_setting !== false ) {
            return (bool) $network_setting;
        }
    }
    
    // Default to excluding admins
    return true;
}

/**
 * Get site structure information for display
 */
function ga4vp_get_structure_info() {
    if ( is_multisite() ) {
        return array(
            'type' => 'Multisite Network',
            'description' => 'Analytics can be configured network-wide or per-site. Each site uses its full domain as prefix.',
            'example' => 'Main site: /example.com/<br>Subsite: /blog.example.com/'
        );
    }
    
    return array(
        'type' => 'Single Site',
        'description' => 'Uses full domain name as prefix. The www. prefix is automatically removed.',
        'example' => 'example.com → /example.com/<br>www.example.com → /example.com/'
    );
}

/* ============================================================================
 * NETWORK SETTINGS PAGE (Multisite Only)
 * ========================================================================= */

if ( is_multisite() ) {
    
    // Add network settings page
    add_action( 'network_admin_menu', function() {
        add_submenu_page(
            'settings.php',
            'GA4 Virtual Prefix',
            'GA4 Virtual Prefix',
            'manage_network_options',
            'ga4vp-network',
            'ga4vp_render_network_page'
        );
    });
    
    // Render network settings page
    function ga4vp_render_network_page() {
        
        // Handle form submission
        if ( isset( $_POST['ga4vp_submit'] ) ) {
            check_admin_referer( 'ga4vp_network_settings' );
            
            // Save Measurement ID
            $measurement_id = sanitize_text_field( $_POST['ga4vp_measurement_id'] ?? '' );
            update_site_option( 'ga4vp_measurement_id', $measurement_id );
            
            // Save admin exclusion
            $exclude_admins = isset( $_POST['ga4vp_exclude_admins'] ) ? 1 : 0;
            update_site_option( 'ga4vp_exclude_admins', $exclude_admins );
            
            // Save prefix override
            $prefix_override = trim( sanitize_text_field( $_POST['ga4vp_network_prefix'] ?? '' ) );
            if ( empty( $prefix_override ) ) {
                delete_site_option( 'ga4vp_network_prefix' );
            } else {
                update_site_option( 'ga4vp_network_prefix', $prefix_override );
            }
            
            echo '<div class="notice notice-success"><p><strong>Settings saved.</strong></p></div>';
        }
        
        // Get current values
        $measurement_id = get_site_option( 'ga4vp_measurement_id', '' );
        $exclude_admins = get_site_option( 'ga4vp_exclude_admins', 1 );
        $prefix_override = get_site_option( 'ga4vp_network_prefix', '' );
        $current_domain = preg_replace( '/^www\./', '', preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '' ) );
        
        $info = ga4vp_get_structure_info();
        ?>
        <div class="wrap">
            <h1>GA4 Virtual Prefix — Network Settings</h1>
            
            <div class="notice notice-info">
                <p><strong>Site Structure:</strong> <?php echo esc_html( $info['type'] ); ?></p>
                <p><?php echo esc_html( $info['description'] ); ?></p>
                <p><em><?php echo $info['example']; ?></em></p>
            </div>
            
            <form method="post" action="">
                <?php wp_nonce_field( 'ga4vp_network_settings' ); ?>
                
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="ga4vp_measurement_id">GA4 Measurement ID</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="ga4vp_measurement_id" 
                                   name="ga4vp_measurement_id" 
                                   value="<?php echo esc_attr( $measurement_id ); ?>" 
                                   placeholder="G-XXXXXXXXXX"
                                   class="regular-text">
                            <p class="description">This ID will be used across all sites in the network (unless overridden per-site).</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Admin Tracking</th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" 
                                           name="ga4vp_exclude_admins" 
                                           value="1" 
                                           <?php checked( $exclude_admins, 1 ); ?>>
                                    Exclude logged-in administrators from tracking
                                </label>
                                <p class="description">Prevents analytics tracking for users with admin capabilities.</p>
                            </fieldset>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="ga4vp_network_prefix">Prefix Override <span style="font-weight:normal">(optional)</span></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="ga4vp_network_prefix" 
                                   name="ga4vp_network_prefix" 
                                   value="<?php echo esc_attr( $prefix_override ); ?>" 
                                   placeholder="<?php echo esc_attr( $current_domain ); ?>"
                                   class="regular-text">
                            <p class="description">Leave blank to use domain name: <code><?php echo esc_html( $current_domain ); ?></code></p>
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
 * SITE SETTINGS PAGE (All Sites)
 * ========================================================================= */

// Add site settings page
add_action( 'admin_menu', function() {
    add_options_page(
        'GA4 Virtual Prefix',
        'GA4 Virtual Prefix',
        'manage_options',
        'ga4vp-site',
        'ga4vp_render_site_page'
    );
});

// Register settings
add_action( 'admin_init', function() {
    register_setting( 'ga4vp_site_settings', 'ga4vp_measurement_id', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field'
    ));
    
    register_setting( 'ga4vp_site_settings', 'ga4vp_exclude_admins', array(
        'type' => 'integer',
        'default' => 1
    ));
    
    register_setting( 'ga4vp_site_settings', 'ga4vp_site_prefix', array(
        'type' => 'string',
        'sanitize_callback' => function( $value ) {
            $value = trim( sanitize_text_field( $value ) );
            if ( empty( $value ) ) {
                delete_option( 'ga4vp_site_prefix' );
                return '';
            }
            return $value;
        }
    ));
});

// Render site settings page
function ga4vp_render_site_page() {
    
    // Get current values
    $measurement_id = get_option( 'ga4vp_measurement_id', '' );
    $exclude_admins = get_option( 'ga4vp_exclude_admins', 1 );
    $prefix_override = get_option( 'ga4vp_site_prefix', '' );
    $current_domain = preg_replace( '/^www\./', '', preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '' ) );
    
    $info = ga4vp_get_structure_info();
    
    // Get network setting if multisite
    $network_id = '';
    if ( is_multisite() ) {
        $network_id = get_site_option( 'ga4vp_measurement_id', '' );
    }
    ?>
    <div class="wrap">
        <h1>GA4 Virtual Prefix</h1>
        
        <div class="notice notice-info">
            <p><strong>Site Structure:</strong> <?php echo esc_html( $info['type'] ); ?></p>
            <p><?php echo esc_html( $info['description'] ); ?></p>
            <p><em><?php echo $info['example']; ?></em></p>
        </div>
        
        <form method="post" action="options.php">
            <?php settings_fields( 'ga4vp_site_settings' ); ?>
            
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="ga4vp_measurement_id">GA4 Measurement ID</label>
                    </th>
                    <td>
                        <input type="text" 
                               id="ga4vp_measurement_id" 
                               name="ga4vp_measurement_id" 
                               value="<?php echo esc_attr( $measurement_id ); ?>" 
                               placeholder="G-XXXXXXXXXX"
                               class="regular-text">
                        <?php if ( is_multisite() && ! empty( $network_id ) ): ?>
                            <p class="description">Leave blank to use network setting: <code><?php echo esc_html( $network_id ); ?></code></p>
                        <?php else: ?>
                            <p class="description">Your Google Analytics 4 Measurement ID</p>
                        <?php endif; ?>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Admin Tracking</th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" 
                                       name="ga4vp_exclude_admins" 
                                       value="1" 
                                       <?php checked( $exclude_admins, 1 ); ?>>
                                Exclude logged-in administrators from tracking
                            </label>
                            <p class="description">Prevents analytics tracking for users with admin capabilities.</p>
                        </fieldset>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="ga4vp_site_prefix">Prefix Override <span style="font-weight:normal">(optional)</span></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="ga4vp_site_prefix" 
                               name="ga4vp_site_prefix" 
                               value="<?php echo esc_attr( $prefix_override ); ?>" 
                               placeholder="<?php echo esc_attr( $current_domain ); ?>"
                               class="regular-text">
                        <p class="description">Leave blank to use domain name: <code><?php echo esc_html( $current_domain ); ?></code></p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/* ============================================================================
 * FRONTEND GA4 TRACKING CODE
 * ========================================================================= */

add_action( 'wp_head', function() {
    
    // Don't load in admin area
    if ( is_admin() ) {
        return;
    }
    
    // Get configuration
    $measurement_id = ga4vp_get_measurement_id();
    $prefix = ga4vp_get_prefix();
    $exclude_admins = ga4vp_exclude_admins();
    
    // Debug output for administrators
    if ( current_user_can( 'manage_options' ) ) {
        echo "\n<!-- GA4 Virtual Prefix Debug -->\n";
        echo "<!-- Version: 3.0.0 -->\n";
        echo "<!-- Multisite: " . ( is_multisite() ? 'Yes' : 'No' ) . " -->\n";
        echo "<!-- Current Domain: " . esc_html( $_SERVER['HTTP_HOST'] ?? 'unknown' ) . " -->\n";
        echo "<!-- Measurement ID: " . ( $measurement_id ? esc_html( $measurement_id ) : 'NOT SET' ) . " -->\n";
        echo "<!-- Prefix: " . ( $prefix ? esc_html( $prefix ) : 'NONE' ) . " -->\n";
        echo "<!-- Exclude Admins: " . ( $exclude_admins ? 'Yes' : 'No' ) . " -->\n";
        echo "<!-- /GA4 Virtual Prefix Debug -->\n\n";
    }
    
    // Don't load if no Measurement ID
    if ( empty( $measurement_id ) ) {
        if ( current_user_can( 'manage_options' ) ) {
            echo "<!-- GA4 Virtual Prefix: No Measurement ID configured -->\n";
        }
        return;
    }
    
    // Don't load if admin and exclusion enabled
    if ( $exclude_admins && current_user_can( 'manage_options' ) ) {
        echo "<!-- GA4 Virtual Prefix: Admin tracking disabled -->\n";
        return;
    }
    
    // Output GA4 tracking code
    ?>
<!-- GA4 Virtual Prefix -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $measurement_id ); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());

gtag('config', '<?php echo esc_js( $measurement_id ); ?>', {
    page_path: '/<?php echo esc_js( $prefix ); ?>' + window.location.pathname,
    page_prefix: '<?php echo esc_js( $prefix ); ?>',
    page_location: window.location.href,
    page_title: document.title
});

window.ga4vp_event = function(name, params) {
    params = params || {};
    params.event_prefix = '<?php echo esc_js( $prefix ); ?>';
    gtag('event', name, params);
};
</script>
    <?php
}, 1 ); // Priority 1 to load early

/* ============================================================================
 * HELPER: Clean up on uninstall (optional)
 * ========================================================================= */

register_uninstall_hook( __FILE__, 'ga4vp_uninstall' );

function ga4vp_uninstall() {
    // Remove network options
    if ( is_multisite() ) {
        delete_site_option( 'ga4vp_measurement_id' );
        delete_site_option( 'ga4vp_exclude_admins' );
        delete_site_option( 'ga4vp_network_prefix' );
        
        // Remove options from all sites
        $sites = get_sites();
        foreach ( $sites as $site ) {
            switch_to_blog( $site->blog_id );
            delete_option( 'ga4vp_measurement_id' );
            delete_option( 'ga4vp_exclude_admins' );
            delete_option( 'ga4vp_site_prefix' );
            restore_current_blog();
        }
    } else {
        // Remove single-site options
        delete_option( 'ga4vp_measurement_id' );
        delete_option( 'ga4vp_exclude_admins' );
        delete_option( 'ga4vp_site_prefix' );
    }
}
