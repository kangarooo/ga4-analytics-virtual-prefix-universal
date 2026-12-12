# GA4 Virtual Prefix (Universal)

A WordPress plugin that tracks many sites in **one** Google Analytics 4 property and keeps them apart by putting each site's domain in front of the page path.

| Visitor opens | GA4 "Page path" shows |
|---|---|
| `https://latvijai.lv/about` | `/latvijai.lv/about` |
| `https://runalatviski.latvijai.lv/about` | `/runalatviski.latvijai.lv/about` |
| `https://www.example.com/contact` | `/example.com/contact` (`www.` removed) |

Works on single sites, subdomain and subdirectory multisites, and multisites with mapped domains.

**Version:** 3.1.0 · **Requires:** WordPress 5.3+, PHP 7.0+ · **License:** GPL v2 or later

## Installation

1. On GitHub choose **Code → Download ZIP**.
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the ZIP.
3. **Network Activate** on a multisite, **Activate** on a single site.

## Settings

### Multisite — Network Admin → Settings → GA4 Virtual Prefix
- **GA4 Measurement ID** – used by every site that has no ID of its own.
- **Exclude logged-in administrators** – default on.
- **Prefix override** – leave blank. A value here gives *all* sites the same prefix.

### Every site — Settings → GA4 Virtual Prefix
- **GA4 Measurement ID** – leave blank to use the network ID; fill in to send this site to a different property.
- **Exclude logged-in administrators**
- **Prefix override** – leave blank to use the site's domain (shown as placeholder), or type your own, e.g. `maskedtruth`.

The info box at the top of the page shows the prefix and the Measurement ID actually in use.

### Which setting wins

| Setting | Order |
|---|---|
| Measurement ID | site → network → none (tracking off) |
| Prefix | site override → network override → site domain |
| Exclude admins | site → network → on |

## How it works

The plugin outputs the standard gtag.js snippet in `<head>` and sets `page_location` to a virtual URL that contains the prefix:

```js
gtag('config', 'G-XXXXXXXXXX', {
    page_location: location.protocol + '//' + location.host + '/' + prefix + location.pathname + location.search,
    page_prefix: prefix
});
```

GA4 builds its *Page path* dimension from `page_location`. (Versions before 3.1.0 used `page_path`, a Universal Analytics parameter that GA4 ignores, so the prefix never showed up in reports.)

The domain is read from the site's configured address (`home_url()`), not from the request's Host header, so a page cache can't store a wrong or spoofed prefix.

### Optional: report on the prefix as its own column
Each hit also carries a `page_prefix` parameter. To use it in reports, in GA4 go to **Admin → Custom definitions → Create custom dimension**, scope *Event*, parameter `page_prefix`. GA4's built-in **Hostname** dimension is another way to split traffic by site.

## Custom events

```js
window.ga4vp_event('signup_click', { location: 'header' });
// sends event "signup_click" with event_prefix: 'example.com' added
```

## Troubleshooting

- **No code in the page source** – are you logged in as an admin with exclusion on? Use a private window. Admins see an HTML comment like `<!-- GA4 Virtual Prefix 3.1.0 | ID: … | Prefix: … -->` that shows what's configured.
- **Old prefix still showing** – clear your page cache (and CDN cache).
- **Nothing in GA4 Realtime** – check the Measurement ID under GA4 **Admin → Data streams**, turn off ad blockers, and look in DevTools → Network for requests to `google-analytics.com/g/collect`.
- **Test GA4 without WordPress** – upload `tools/ga4-diagnostic.html`, open it, and watch Realtime. Delete it afterwards.
- **Reset all settings** – deleting the plugin from the Plugins screen removes every option it stored. `tools/ga4vp-cleanup.php` does the same without uninstalling; delete it right after use.

## Repository layout

```
ga4-virtual-prefix-universal.php   the plugin (single file)
tools/ga4-diagnostic.html          standalone GA4 test page
tools/ga4vp-cleanup.php            one-off settings reset script
PLUGIN-SPECIFICATION.md            technical specification
CHANGELOG.md                       version history
```

Each version is one commit in the history, each on top of the previous: 2.5.0 → 2.7.0 → 3.0.0 → 3.1.0.
