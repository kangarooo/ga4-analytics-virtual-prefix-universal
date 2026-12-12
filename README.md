# GA4 Virtual Prefix (Universal)

**Version:** 3.0.0  
**Author:** Open Network  
**License:** GPL v2 or later  
**Requires WordPress:** 5.0 or higher  
**Requires PHP:** 7.0 or higher  

## 📋 Description

GA4 Virtual Prefix is a WordPress plugin that automatically prefixes Google Analytics 4 (GA4) page paths with domain names, enabling you to track multiple sites in a single GA4 property while keeping data separated and organized.

Perfect for:
- Multisite networks with multiple subdomains
- Single sites with multiple subdomains
- Agencies managing multiple client sites
- Companies with multiple branded domains

## 🎯 Key Features

- **Automatic Domain Prefixing** - Every page path is automatically prefixed with the domain name
- **Multisite Support** - Configure once for the entire network or customize per-site
- **Single-Site Support** - Works perfectly on standalone WordPress installations
- **Subdomain Detection** - Automatically detects and prefixes subdomains
- **Custom Override** - Manually set custom prefixes when needed
- **Admin Exclusion** - Optionally exclude admin traffic from analytics
- **Custom Events API** - JavaScript function for tracking custom events with automatic prefixing
- **Clean Code** - Well-documented, follows WordPress coding standards

## 📊 How It Works

Instead of tracking pages as:
```
/about
/contact
/blog/post-title
```

The plugin tracks them as:
```
/example.com/about
/blog.example.com/contact
/shop.example.com/blog/post-title
```

This allows you to:
- Use a single GA4 property for all sites
- Filter and segment by domain in GA4 reports
- Compare traffic across different sites
- Maintain organized, clean analytics data

## 🚀 Installation

### Automatic Installation (Recommended)
1. Download the plugin ZIP file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin"
4. Choose the ZIP file and click "Install Now"
5. Click "Activate Plugin" (or "Network Activate" for multisite)

### Manual Installation
1. Download and unzip the plugin
2. Upload the `ga4-virtual-prefix-universal` folder to `/wp-content/plugins/`
3. Go to WordPress Admin → Plugins
4. Activate "GA4 Virtual Prefix (Universal)"
5. For multisite: Network Activate in Network Admin

## ⚙️ Configuration

### For Multisite Networks

1. Go to **Network Admin → Settings → GA4 Virtual Prefix**
2. Enter your **GA4 Measurement ID** (format: G-XXXXXXXXXX)
3. Choose whether to **Exclude logged-in admins**
4. Optionally set a **Prefix Override** for custom naming
5. Click **Save Network Settings**

Individual subsites can also access **Settings → GA4 Virtual Prefix** to:
- Override the network GA4 ID with their own
- Customize their prefix
- Adjust admin exclusion

### For Single Sites

1. Go to **Settings → GA4 Virtual Prefix**
2. Enter your **GA4 Measurement ID** (format: G-XXXXXXXXXX)
3. Choose whether to **Exclude logged-in admins**
4. Optionally set a **Prefix Override** for custom naming
5. Click **Save Changes**

## 📖 Usage Examples

### Example 1: Basic Multisite Setup
```
Network Settings:
- GA4 ID: G-ABC123XYZ
- Exclude Admins: Yes
- Prefix Override: (leave blank)

Result:
- example.com → /example.com/page
- blog.example.com → /blog.example.com/page
- shop.example.com → /shop.example.com/page
```

### Example 2: Custom Prefix Override
```
Site Settings:
- GA4 ID: (inherit from network)
- Prefix Override: custom-brand

Result:
- All pages tracked as /custom-brand/page
```

### Example 3: Per-Site GA4 IDs
```
Network Setting:
- GA4 ID: G-NETWORK123

Subsite 1 Setting:
- GA4 ID: G-CLIENT456

Result:
- Main site uses G-NETWORK123
- Subsite 1 uses G-CLIENT456 (independent tracking)
```

## 🔧 Custom Event Tracking

The plugin provides a JavaScript API for tracking custom events:

```javascript
// Basic event
window.ga4vp_event('button_click', {
    button_name: 'signup',
    location: 'header'
});

// The event_prefix is automatically added:
// event_prefix: 'example.com'

// E-commerce event example
window.ga4vp_event('purchase', {
    transaction_id: 'T12345',
    value: 99.99,
    currency: 'USD'
});
```

## 🐛 Troubleshooting

### No data appearing in GA4?

**Check the following:**

1. **Correct Measurement ID** - Verify you entered the right G-XXXXXXXXXX
2. **Admin Exclusion** - If enabled, test in a private/incognito window
3. **Clear Cache** - Clear all WordPress caching plugins
4. **Ad Blockers** - Disable browser ad blockers for testing
5. **Browser Console** - Check F12 Developer Tools for JavaScript errors
6. **Network Tab** - Look for requests to `google-analytics.com/g/collect`

### Debug Mode

When logged in as an administrator, view the page source to see debug information:

```html
<!-- GA4 Virtual Prefix Debug -->
<!-- Version: 3.0.0 -->
<!-- Multisite: Yes/No -->
<!-- Current Domain: example.com -->
<!-- Measurement ID: G-XXXXXXXXXX -->
<!-- Prefix: example.com -->
<!-- Exclude Admins: Yes/No -->
<!-- /GA4 Virtual Prefix Debug -->
```

### Wrong prefix showing?

1. **Clear all caches** - WordPress cache, browser cache, CDN cache
2. **Check override field** - Make sure it's empty if you want auto-detection
3. **Wait a few minutes** - Some caching can take time to expire
4. **Hard refresh** - Press Ctrl+Shift+R (Cmd+Shift+R on Mac)

### Settings not saving in multisite?

1. **Network Activate** - Make sure plugin is network activated
2. **Check permissions** - You need `manage_network_options` capability
3. **PHP errors** - Check your error logs for any PHP warnings

## 🗑️ Database Cleanup

If you need to completely reset the plugin settings:

### Option 1: Use WordPress Uninstaller
1. Deactivate the plugin
2. Delete the plugin
3. All settings will be automatically removed

### Option 2: Manual Cleanup
Run these SQL queries in phpMyAdmin (backup first!):

```sql
-- For multisite
DELETE FROM wp_sitemeta WHERE meta_key LIKE 'ga4vp_%';

-- For all sites
DELETE FROM wp_options WHERE option_name LIKE 'ga4vp_%';
```

## 📋 Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- Valid Google Analytics 4 property
- `manage_options` capability (for site settings)
- `manage_network_options` capability (for network settings in multisite)

## 🔐 Security

The plugin follows WordPress security best practices:

- All user input is sanitized
- All output is escaped
- Nonce verification on form submissions
- Capability checks on all admin pages
- No data is stored in cookies or external databases
- Admin exclusion prevents data pollution

## 🆘 Support

### Getting Help

1. **Check the Troubleshooting section** above
2. **Review debug output** in page source when logged in as admin
3. **Test with diagnostic tool** (see below)
4. **Check GA4 Realtime** reports to see if data is arriving

### Diagnostic Test

Create a simple HTML file to test GA4 independently:

```html
<!DOCTYPE html>
<html>
<head>
    <title>GA4 Test</title>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-XXXXXXXXXX', {
            page_path: '/test-domain.com/test-page'
        });
    </script>
</head>
<body>
    <h1>GA4 Test Page</h1>
    <p>Check GA4 Realtime to see if this page appears.</p>
</body>
</html>
```

If this works but the plugin doesn't, the issue is with WordPress configuration.

## 📝 Changelog

### Version 3.0.0 (2024)
- Complete code rewrite from scratch
- Improved code organization and documentation
- Better priority system for settings
- Enhanced form accessibility
- Added uninstall cleanup handler
- Improved debug output
- Better WordPress coding standards compliance
- Added GPL license header

### Version 2.7.0
- Removed root prefix option (simplified)
- Added settings page to individual subsites
- Improved empty prefix clearing logic
- Added priority 1 to wp_head hook

### Version 2.6.0
- Added network-wide prefix override
- Improved multisite support
- Fixed subdomain detection
- Added debug output

### Version 2.5.0
- Initial release

## 📄 License

This plugin is licensed under the GPL v2 or later.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## 🤝 Contributing

Contributions are welcome! If you find a bug or have a feature request:

1. Check existing issues first
2. Create a detailed bug report or feature request
3. Include WordPress version, PHP version, and multisite status
4. Provide debug output if applicable

## 📞 Contact

**Author:** Open Network  
**Plugin URI:** [Your Website]  
**Support:** [Your Support URL]

## ⭐ Credits

Built with ❤️ for the WordPress community.

Special thanks to everyone who provided feedback and testing.

---

**Enjoy using GA4 Virtual Prefix!** If it helps your analytics workflow, please consider leaving a review. 🙏
