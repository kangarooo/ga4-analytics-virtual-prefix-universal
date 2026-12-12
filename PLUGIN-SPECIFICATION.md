# GA4 Virtual Prefix (Universal) - Plugin Specification

## Overview
**Plugin Name:** GA4 Virtual Prefix (Universal)  
**Version:** 3.1.0  
**Purpose:** Automatically prefix GA4 page paths with domain names to enable multi-site analytics tracking in a single GA4 property  
**Author:** Open Network  

## Problem Statement
When running multiple WordPress sites (either as separate installations or as a multisite network), tracking all sites in a single GA4 property without domain prefixes causes data confusion - you can't distinguish which site traffic came from. Standard GA4 implementations don't provide automatic virtual path prefixing.

## Solution
This plugin automatically prefixes all GA4 page paths with the site's domain name, enabling:
- Single GA4 property tracking across multiple sites
- Clear separation of traffic by domain
- Automatic subdomain detection and prefixing
- Network-wide configuration for multisite installations
- Per-site override capabilities

---

## Core Features

### 1. Automatic Domain Prefixing
- **Behavior:** Automatically detects the current domain and uses it as a prefix
- **Format:** `/domain.com/page-path` instead of just `/page-path`
- **www Handling:** Automatically strips `www.` from domain names
- **Examples:**
  - `example.com/about` → GA4 records as `/example.com/about`
  - `blog.example.com/post` → GA4 records as `/blog.example.com/post`
  - `www.example.com/contact` → GA4 records as `/example.com/contact`

### 2. Multisite Support
- **Network Admin Settings:** Configure GA4 ID and settings once for all sites
- **Individual Site Settings:** Each subsite can also access settings for overrides
- **Cascading Configuration:** Sites inherit network settings by default, can override if needed
- **No Accidental Changes:** Network settings provide a fallback if site settings are blank

### 3. Single-Site Support
- **Standalone Mode:** Works perfectly on regular WordPress installations
- **Subdomain Tracking:** Automatically detects and prefixes subdomains
- **Simple Configuration:** Standard WordPress settings page under Settings menu

### 4. Manual Prefix Override
- **Network Level:** Override prefix for all sites in multisite
- **Site Level:** Override prefix for individual sites
- **Use Cases:** 
  - Custom branding/naming conventions
  - Testing different prefix structures
  - Consolidating similar domains under one prefix

### 5. Admin Exclusion
- **Purpose:** Prevent admin traffic from polluting analytics data
- **Scope:** Excludes any logged-in user with `manage_options` capability
- **Configurable:** Can be enabled/disabled at network or site level
- **Default:** Enabled by default

### 6. Custom Event Tracking
- **JavaScript API:** `window.ga4vp_event(name, params)`
- **Auto-Prefixing:** Automatically adds `event_prefix` parameter to all events
- **Example:**
  ```javascript
  window.ga4vp_event('button_click', {
      button_name: 'signup',
      page_section: 'header'
  });
  // Automatically includes: event_prefix: 'domain.com'
  ```

---

## Technical Specifications

### Installation Requirements
- **WordPress Version:** 5.3 or higher
- **PHP Version:** 7.0 or higher
- **Multisite Compatibility:** Full support for subdomain and subdirectory multisite
- **Network Activation:** Recommended for multisite (Network: true header)

### File Structure
```
ga4-virtual-prefix-universal.php (single file plugin)
├── Plugin Header
├── Option Helpers (get GA ID, exclusion settings)
├── Prefix Logic (domain detection and override handling)
├── Network Settings Page (multisite only)
├── Site Settings Page (all installations)
└── Frontend GA4 Loader (wp_head hook)
```

### Database Storage

#### Network Options (Multisite)
- `ga4vp_measurement_id` - Network-wide GA4 Measurement ID
- `ga4vp_exclude_admins` - Network-wide admin exclusion setting (boolean)
- `ga4vp_network_prefix` - Network-wide prefix override (optional)

#### Site Options (All Sites)
- `ga4vp_measurement_id` - Site-specific GA4 Measurement ID
- `ga4vp_exclude_admins` - Site-specific admin exclusion setting (boolean)
- `ga4vp_site_prefix` - Site-specific prefix override (optional)

### GA4 Implementation

#### Script Output Location
- **Hook:** `wp_head` with priority 1
- **Position:** Early in `<head>` to ensure proper tracking
- **Conditional:** Only loads on frontend (not in admin area)

#### Script Structure
```html
<!-- GA4 Virtual Prefix -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());

(function () {
    var prefix = 'domain.com';
    var l = window.location;
    gtag('config', 'G-XXXXXXXXXX', {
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
```

#### Parameters Sent to GA4
- `page_location` - Virtual URL with the prefix as the first path segment; GA4 derives *Page path* from it
- `page_prefix` - The domain prefix (register as an event-scoped custom dimension to report on it)
- Page title and referrer are left to gtag's defaults
- `event_prefix` - Domain prefix added to all custom events

---

## User Interface

### Network Settings Page
**Location:** Network Admin → Settings → GA4 Virtual Prefix  
**Capability Required:** `manage_network_options`

**Fields:**
1. **GA4 Measurement ID**
   - Type: Text input
   - Format: G-XXXXXXXXXX
   - Description: "This ID will be used across all sites in the network."

2. **Exclude logged-in admins**
   - Type: Checkbox
   - Default: Checked
   - Description: "Prevents tracking for any logged-in user with admin capabilities."

3. **Override prefix (optional)**
   - Type: Text input
   - Placeholder: Current network domain
   - Description: "Leave blank to use domain name: [current domain]"

### Site Settings Page
**Location:** Settings → GA4 Virtual Prefix  
**Capability Required:** `manage_options`

**Fields:**
1. **GA4 Measurement ID**
   - Type: Text input
   - Format: G-XXXXXXXXXX
   - Description (Multisite): "Leave blank to use network-wide setting: [network ID]"
   - Description (Single-site): Standard GA4 ID input

2. **Exclude logged-in admins**
   - Type: Checkbox
   - Default: Checked
   - Description: "Exclude logged-in admins from tracking"

3. **Override prefix (optional)**
   - Type: Text input
   - Placeholder: Current site domain
   - Description: "Leave blank to use domain name: [current domain]"

### Info Notice
Both settings pages display:
- **Site structure:** Multisite or Single site
- **Description:** Brief explanation of how prefixing works
- **Example:** Visual example of how domains are prefixed

---

## Configuration Priority

### GA4 Measurement ID Selection
1. **Site-specific ID** (if set) → Use this
2. **Network ID** (if multisite and set) → Use this
3. **None** → Don't load GA4 script

### Prefix Determination
1. **Site-specific override** (if set) → Use this
2. **Network override** (if multisite and set) → Use this
3. **Auto-detect domain** → Strip www., use full domain

### Admin Exclusion
1. **Site-specific setting** → Use this
2. **Network setting** (if multisite) → Use this
3. **Default** → Exclude admins (true)

---

## Debug Mode

### Admin Debug Output
When logged in as admin, HTML comments show:
```html
<!-- GA4 Virtual Prefix Debug -->
<!-- Is Multisite: YES/NO -->
<!-- Is Main Site: YES/NO -->
<!-- Current Host: domain.com -->
<!-- GA4 ID: G-XXXXXXXXXX or NOT SET -->
<!-- Prefix: domain.com or NONE -->
<!-- Exclude Admins: YES/NO -->
<!-- Override Setting: custom-prefix or NOT SET -->
<!-- Network Domain: main.com (multisite only) -->
<!-- Blog Path: / (multisite only) -->
<!-- Blog Domain: subdomain.main.com (multisite only) -->
<!-- /GA4 Virtual Prefix Debug -->
```

### Status Messages
- `<!-- GA4 Virtual Prefix: No Measurement ID configured -->` - No GA4 ID set
- `<!-- GA4 Virtual Prefix: Admin tracking disabled (you are excluded) -->` - Admin exclusion active

---

## Use Cases

### Use Case 1: Multisite Network
**Scenario:** Company with main site + 5 subdomain subsites  
**Setup:**
- Network Admin sets GA4 ID: G-COMPANY123
- Each subsite automatically gets tracking
- Main site: `company.com` → `/company.com/`
- Blog: `blog.company.com` → `/blog.company.com/`
- Shop: `shop.company.com` → `/shop.company.com/`

**Benefits:**
- Single GA4 property for all sites
- Clear separation in reports
- One-time configuration

### Use Case 2: Separate Domains in Multisite
**Scenario:** Agency managing client sites on one network  
**Setup:**
- Network has multiple mapped domains
- Client A: `clienta.com` → `/clienta.com/`
- Client B: `clientb.com` → `/clientb.com/`
- Each client can override with their own GA4 ID if needed

**Benefits:**
- Centralized management
- Per-client analytics if desired
- Automatic domain detection

### Use Case 3: Single Site with Subdomains
**Scenario:** Blog with language subdomains  
**Setup:**
- Main: `blog.com` → `/blog.com/`
- Spanish: `es.blog.com` → `/es.blog.com/`
- French: `fr.blog.com` → `/fr.blog.com/`

**Benefits:**
- Track all languages in one property
- Compare traffic across languages
- Automatic subdomain prefixing

### Use Case 4: Custom Prefix Override
**Scenario:** Company rebranding from old-domain.com to new-domain.com  
**Setup:**
- Set override prefix: `brand-name`
- All sites use: `/brand-name/` regardless of actual domain
- Maintains historical data consistency

**Benefits:**
- Consistent naming during transitions
- Custom branding in analytics
- Independent of domain changes

---

## Data Cleanup

### Manual Cleanup Script
**File:** `ga4vp-cleanup.php`  
**Purpose:** Remove all plugin database options for fresh start  
**Usage:**
1. Upload to WordPress root
2. Visit in browser while logged in as admin
3. Delete file immediately after use

**What it clears:**
- All network options (multisite)
- All site-specific options (all sites)
- Old deprecated options (ga4vp_force_root_prefix)

---

## Troubleshooting

### Common Issues

#### 1. No tracking data appearing
**Check:**
- Correct GA4 Measurement ID entered
- Not logged in as admin (if exclusion enabled)
- Cache cleared after configuration
- Ad blockers disabled
- Browser console for errors
- Network tab for google-analytics.com requests

#### 2. Wrong prefix showing
**Check:**
- Cache cleared (very important!)
- Override prefix field (should be empty for auto-detect)
- Debug output to see actual prefix being used
- Database cleanup may be needed

#### 3. Settings not saving in multisite
**Check:**
- Plugin is Network Activated
- Have `manage_network_options` capability
- PHP errors in WordPress debug log
- Database permissions

#### 4. Plugin not showing on subsites
**Resolution:** This is by design for security. Settings appear on individual subsites in current version (2.7.0+)

---

## Security Considerations

### Input Sanitization
- All user inputs sanitized with `sanitize_text_field()`
- Measurement IDs validated against G-XXXXXXXXXX format (via sanitization)
- Prefix overrides cleaned with `trim()` and XSS protection

### Capability Checks
- Network settings: `manage_network_options`
- Site settings: `manage_options`
- Nonce verification on all form submissions

### Output Escaping
- `esc_attr()` for HTML attributes
- `esc_js()` for JavaScript strings
- `esc_html()` for HTML content
- Prevents XSS attacks

### Admin Exclusion
- Protects analytics from admin testing/browsing
- Uses `current_user_can('manage_options')` check
- Cannot be bypassed by URL parameters

---

## Performance Considerations

### Script Loading
- **Async loading:** GA4 script loads asynchronously
- **Priority 1:** Loads early but doesn't block rendering
- **Conditional:** Only loads on frontend, not admin
- **Lightweight:** Single PHP file, no external dependencies

### Database Queries
- Options cached by WordPress
- Minimal queries (3-4 per page load)
- No custom database tables
- Uses WordPress options API efficiently

### Caching Compatibility
- Compatible with all major caching plugins
- No dynamic content that prevents caching
- Settings changes require cache clear

---

## Future Enhancement Ideas

### Potential Features
1. **GA4 Event Builder UI** - Visual interface for common event tracking
2. **Cross-Domain Tracking** - Automatic linker parameter setup
3. **Enhanced E-commerce** - Automatic product tracking with prefixes
4. **Custom Dimensions Mapping** - Map prefix to specific GA4 dimensions
5. **Analytics Dashboard** - View basic stats in WordPress admin
6. **Automatic Cache Clearing** - Clear common caches on settings save
7. **Import/Export Settings** - Backup and restore configuration
8. **Bulk Site Configuration** - Apply settings to multiple sites at once

### Deprecated Features
- **ga4vp_force_root_prefix** - Removed in v2.7.0 (simplified to always use domain)

---

## Support & Documentation

### Plugin Header
```php
/**
 * Plugin Name: GA4 Virtual Prefix (Universal)
 * Description: GA4 virtual page & event prefixing for single-site, subdomains, and multisite WordPress installs.
 * Version: 2.7.0
 * Author: Open Network
 * Network: true
 */
```

### Required PHP Functions
- `is_multisite()` - Check if multisite
- `is_main_site()` - Check if main network site
- `get_network()` - Get network object
- `get_site_option()` / `update_site_option()` - Network options
- `get_option()` / `update_option()` - Site options
- `current_user_can()` - Capability checks
- `sanitize_text_field()` - Input sanitization
- `esc_attr()`, `esc_js()`, `esc_html()` - Output escaping

### WordPress Hooks Used
- `network_admin_menu` - Add network settings page
- `admin_menu` - Add site settings page  
- `admin_init` - Register settings
- `wp_head` - Output GA4 script

---

## Version History

### 3.1.0 (Current)
- Prefix sent via `page_location` (GA4 ignores `page_path`)
- Domain read from `home_url()` instead of the HTTP Host header
- Measurement ID and prefix validation
- See CHANGELOG.md for the full list

### 3.0.0
- Full rewrite with site → network → default priority

### 2.7.0
- Removed root prefix option (simplified)
- Added settings page to individual subsites
- Improved empty prefix clearing logic
- Added priority 1 to wp_head hook
- Better compatibility with older PHP versions

### 2.6.0
- Added network-wide prefix override
- Improved multisite support
- Fixed subdomain detection
- Added debug output

### 2.5.0 (Original)
- Initial release
- Basic prefix functionality
- Network settings for multisite
- Single-site support

---

## Testing Checklist

### Before Release
- [ ] Test on WordPress 5.0+
- [ ] Test on PHP 7.0, 7.4, 8.0, 8.1
- [ ] Test single-site installation
- [ ] Test multisite subdomain installation
- [ ] Test multisite subdirectory installation
- [ ] Test with WP Super Cache
- [ ] Test with W3 Total Cache
- [ ] Test with Cloudflare
- [ ] Verify GA4 Realtime tracking
- [ ] Verify custom events work
- [ ] Test admin exclusion
- [ ] Test settings inheritance
- [ ] Test database cleanup script
- [ ] Security audit (nonces, escaping, sanitization)
- [ ] Code review for WordPress coding standards

### User Acceptance Testing
- [ ] Non-technical user can configure
- [ ] Settings descriptions are clear
- [ ] Debug info helps troubleshooting
- [ ] Error messages are helpful
- [ ] Data appears correctly in GA4

---

## License & Credits
**License:** GPL v2 or later  
**Author:** Open Network  
**Credits:** Built for WordPress multisite analytics consolidation  

---

## Contact & Support
For issues, questions, or feature requests:
- Check debug output first
- Clear all caches
- Review troubleshooting section
- Use cleanup script if database corruption suspected

---

*End of Specification Document*
