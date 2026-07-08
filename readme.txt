=== IPData.info Geolocation ===
Contributors: ipdatainfo
Tags: geolocation, ip, geoip, country, security
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show a visitor's country, city, flag and security flags (proxy/VPN/Tor/hosting) via a shortcode or block, with optional country blocking/redirect.

== Description ==

IPData.info Geolocation resolves each visitor's IP address through the free
[ipdata.info](https://ipdata.info) API and lets you:

* Display the visitor's country, city, flag emoji and security flags with the `[ipdata_geo]` shortcode or the "IPData.info Geo" block.
* Optionally block or redirect visitors by country.
* Cache results per IP (transient) so busy sites stay within the free-tier rate limit.

No API key is required for the free tier (50 requests/min). For higher limits,
[get a free API key](https://ipdata.info/register) and paste it into the settings.

== External service (privacy) ==

This plugin sends the visiting user's IP address to the third-party service
**ipdata.info** (https://ipdata.info) to resolve geolocation and security data.
The IP is transmitted to `https://ipdata.info/json/{ip}` on page views where the
shortcode/block or the country rule is active. See the ipdata.info
[Privacy Policy](https://ipdata.info/privacy) and
[Terms](https://ipdata.info/terms).

== Installation ==

1. Upload the plugin to `/wp-content/plugins/ipdata-wordpress` or install via the Plugins screen.
2. Activate it.
3. Go to **Settings > IPData.info** to (optionally) add an API key and configure caching / country rules.
4. Add `[ipdata_geo]` to any post/page, or insert the "IPData.info Geo" block.

== Frequently Asked Questions ==

= Does it need an API key? =
No. The free tier works with no key. A key raises rate limits — get one free at https://ipdata.info/register.

= Is the visitor IP shared with a third party? =
Yes — with ipdata.info, to perform the lookup. See the External service section above.

= It shows the wrong IP behind a CDN/proxy =
Enable "Trust proxy header" in settings only if your CDN/proxy sets X-Forwarded-For.

== Changelog ==

= 1.0.0 =
* Initial release: shortcode, block, settings, per-IP caching, optional country block/redirect.
