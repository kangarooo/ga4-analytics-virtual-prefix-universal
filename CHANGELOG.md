# Changelog

## 3.1.0
- **Fix:** the prefix now actually reaches GA4. It is sent in `page_location`; the old `page_path` parameter is ignored by GA4.
- **Fix:** the domain comes from the site's address (`home_url()`) instead of the HTTP Host header, so cached pages can't carry a wrong or spoofed prefix.
- **Fix:** unticking "Exclude admins" on a site's settings page now saves reliably.
- **Fix:** uninstall now cleans every site, not just the first 100.
- Measurement IDs are validated (`G-XXXXXXXXXX`); a bad value shows an error instead of being saved.
- Prefix overrides are cleaned to safe characters.
- Site settings page shows the prefix and Measurement ID actually in use.
- "Settings" link on the Plugins screen (site and network).
- Not loaded inside the Customizer preview.
- Shorter one-line debug comment for admins.

## 3.0.0
- Full rewrite: clear priority (site → network → default) for every setting.
- Settings page on every subsite, network page for defaults.
- Uninstall handler, README and specification.

## 2.7.0
- Measurement ID, admin exclusion and prefix override set once in Network Admin.
- Prefix is the full domain with dots (`www.` removed); `/root/` option removed.
- Admin debug comments in the page source.

## 2.5.0
- Original plugin: subdomain-only prefix, optional `/root/` prefix for the multisite main site.
