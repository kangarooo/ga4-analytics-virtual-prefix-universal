<?php
/**
 * GA4 Virtual Prefix - Database Cleanup Script
 * 
 * Upload this file to your WordPress root directory and visit it once in your browser.
 * Then DELETE this file immediately for security.
 * 
 * URL: https://yourdomain.com/ga4vp-cleanup.php
 */

// Require WordPress
require_once('wp-load.php');

// Security check - must be logged in as admin
if (!current_user_can('manage_options')) {
    die('Access denied. You must be logged in as an administrator.');
}

echo '<h1>GA4 Virtual Prefix - Database Cleanup</h1>';
echo '<p>This script will remove ALL plugin settings from the database.</p>';

if (is_multisite()) {
    echo '<h2>Multisite Network Options</h2>';
    
    // Delete network options
    $deleted = [];
    
    if (delete_site_option('ga4vp_measurement_id')) {
        $deleted[] = 'ga4vp_measurement_id';
    }
    if (delete_site_option('ga4vp_exclude_admins')) {
        $deleted[] = 'ga4vp_exclude_admins';
    }
    if (delete_site_option('ga4vp_force_root_prefix')) {
        $deleted[] = 'ga4vp_force_root_prefix (old)';
    }
    if (delete_site_option('ga4vp_network_prefix')) {
        $deleted[] = 'ga4vp_network_prefix';
    }
    
    if (count($deleted) > 0) {
        echo '<p style="color: green;">✅ Deleted network options: ' . implode(', ', $deleted) . '</p>';
    } else {
        echo '<p>No network options found to delete.</p>';
    }
    
    // Get all sites and clean their options too
    $sites = get_sites();
    foreach ($sites as $site) {
        switch_to_blog($site->blog_id);
        
        echo '<h3>Site: ' . get_bloginfo('name') . ' (ID: ' . $site->blog_id . ')</h3>';
        
        $site_deleted = [];
        if (delete_option('ga4vp_measurement_id')) {
            $site_deleted[] = 'ga4vp_measurement_id';
        }
        if (delete_option('ga4vp_exclude_admins')) {
            $site_deleted[] = 'ga4vp_exclude_admins';
        }
        if (delete_option('ga4vp_site_prefix')) {
            $site_deleted[] = 'ga4vp_site_prefix';
        }
        
        if (count($site_deleted) > 0) {
            echo '<p style="color: green;">✅ Deleted site options: ' . implode(', ', $site_deleted) . '</p>';
        } else {
            echo '<p>No site options found to delete.</p>';
        }
        
        restore_current_blog();
    }
    
} else {
    echo '<h2>Single Site Options</h2>';
    
    $deleted = [];
    
    if (delete_option('ga4vp_measurement_id')) {
        $deleted[] = 'ga4vp_measurement_id';
    }
    if (delete_option('ga4vp_exclude_admins')) {
        $deleted[] = 'ga4vp_exclude_admins';
    }
    if (delete_option('ga4vp_site_prefix')) {
        $deleted[] = 'ga4vp_site_prefix';
    }
    
    if (count($deleted) > 0) {
        echo '<p style="color: green;">✅ Deleted options: ' . implode(', ', $deleted) . '</p>';
    } else {
        echo '<p>No options found to delete.</p>';
    }
}

echo '<hr>';
echo '<h2>✅ Cleanup Complete!</h2>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li><strong style="color: red;">DELETE THIS FILE (ga4vp-cleanup.php) IMMEDIATELY!</strong></li>';
echo '<li>Go to ' . (is_multisite() ? 'Network Admin → Settings → GA4 Virtual Prefix' : 'Settings → GA4 Virtual Prefix') . '</li>';
echo '<li>Enter your GA4 Measurement ID</li>';
echo '<li>Configure settings</li>';
echo '<li>Save</li>';
echo '<li>Clear all caches</li>';
echo '<li>Test in a private window</li>';
echo '</ol>';
?>
