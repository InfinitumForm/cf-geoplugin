=== Geo Controller - IP Geolocation & Geotargeting ===
Contributors: ivijanstefan, creativform
Donate link: https://ko-fi.com/ivijanstefanstipic
Tags: geolocation, geotargeting, geoip, woocommerce, redirect
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 9.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Commercial: https://wpgeocontroller.com/

WordPress geolocation and geotargeting with IP lookup, geo redirects, dynamic content, WooCommerce localization and visitor blocking.

== Description ==

Geo Controller is a WordPress geolocation and geotargeting plugin that uses IP location data to personalize website content, redirect visitors by country or region, localize WooCommerce, and control geographic access. It combines location-based shortcodes, conditional content, geo redirects, country flags, Google Maps, Geo Defender, and developer APIs in one plugin.

Previously known as CF Geo Plugin, Geo Controller continues the development of the original WordPress geolocation plugin under its new name. Existing users can continue using supported shortcodes, integrations, and location-based functionality without switching to a different plugin. The four-character CFGP prefix is used by the current codebase. The old CF_Geoplugin class predates that prefix and is retained with historical public identifiers solely for backward compatibility with existing integrations.

= WordPress IP Geolocation =

Geo Controller resolves a visitor's IP address through the Geo Controller API and makes the available location data accessible in WordPress. Depending on the lookup response and enabled options, this can include country, region, city, postcode, coordinates, timezone, language, currency, ISP, hostname, proxy, TOR, and device information.

* IPv4 and IPv6 lookup support
* Trusted proxy and Cloudflare-aware IP detection
* Configurable SSL, proxy, cache, and API transport settings
* Default values when requested data is unavailable
* Optional DNS, ISP, currency, and device-related data

IP geolocation is approximate. VPNs, proxies, mobile networks, shared connections, CDN configuration, and database accuracy can affect results. Review [data sources and accuracy](https://wpgeocontroller.com/documentation/concepts/data-sources-and-accuracy) and [IP detection guidance](https://wpgeocontroller.com/documentation/concepts/ip-detection-proxies-vpn-cdns) before using location data for important decisions.

= Geotargeting and Dynamic Content =

Use WordPress shortcodes to display visitor data or conditionally show content by country, region, city, continent, postcode, EU status, VAT status, proxy, TOR, or device type. Geo Banner rules provide another way to target text, media, and other WordPress content.

Common examples:

    [cfgeo return="country"]
    [cfgeo return="city" default="Your Default Text"]
    [cfgeo include="US,GB,DE"]Content for selected countries.[/cfgeo]
    [in_eu]Content for EU visitors.[/in_eu]

Nested shortcodes remain available in conditional content where the surrounding WordPress content area processes shortcodes. Optional Simple Shortcodes, such as `[cfgeo_city]`, must be enabled in Geo Controller settings. See the [shortcode reference](https://wpgeocontroller.com/documentation/quick-start/geo-controller-shortcodes) for supported attributes and return values.

Location-specific HTML can be affected by full-page caching when one cached response is shared between visitors. Follow the [dynamic content and caching guidance](https://wpgeocontroller.com/documentation/concepts/dynamic-content-and-caching) and test every rule with a safe fallback.

= Common Geolocation Use Cases =

Geo Controller can be used to create location-aware WordPress experiences without building a separate geolocation system.

* Display different content, messages, banners, or affiliate links based on visitor location.
* Redirect visitors to country-specific pages, regional websites, or localized content.
* Show local contact information, phone numbers, addresses, and Google Maps.
* Customize WooCommerce payment options and currency information by visitor location.
* Restrict access from selected countries, IP addresses, proxies, or TOR networks.
* Provide location-based information to custom themes, plugins, forms, and integrations.

These features can be combined using shortcodes, conditional content, WordPress integrations, and developer APIs. All locally implemented features are available without a paid subscription. Features that rely on external GeoAPI data depend on service availability and the applicable API allowance.

= Geo Redirects and Geographic SEO Redirection =

Create ordered geographic rules for pages, posts, custom post types, or site-wide destinations. Rules can evaluate supported country, region, city, and postcode values, with exclusions, bot handling, referrer controls, and CSV import/export tools.

Available response codes are 301, 302, 303, 307, 308, and 404. Choose the response that matches the intended behavior: permanent redirects should not be used while destinations are still being tested, and 404 returns a not-found response rather than redirecting the visitor.

Redirects do not guarantee search-engine results or legal compliance. Avoid redirect loops, keep destinations crawlable where appropriate, and test caching, canonical URLs, language settings, and bot behavior before production use.

= WooCommerce Geolocation, Currency and Payments =

The included WooCommerce integration can use Geo Controller location data to support:

* Customer geolocation and location data saved with orders
* Country-based payment gateway visibility
* Local currency information and currency conversion
* EU and VAT-aware content
* Classic Checkout, Checkout Blocks, Store API, and HPOS workflows

All included WooCommerce controls are available without a paid subscription. GeoAPI-dependent data is subject to the availability and capabilities of the external service. Currency results are informational and may not match the final rate used by a payment provider, bank, tax service, or accounting system.

= Geo Defender and Visitor Access Control =

Geo Defender can restrict access using configured geographic and IP rules, with support for TOR, proxy, and spam-related signals where available. Administrators can configure a response, allow trusted addresses, receive notifications, and use the existing recovery mechanism if a rule blocks administrative access.

Geolocation and reputation signals can be incomplete or incorrect. Geo Defender is an access-control aid, not a replacement for authentication, a firewall, malware protection, or professional security and compliance review. Test rules carefully before enabling them on a production site.

= Google Maps, Country Flags and Geographic Metadata =

Enable `[cfgeo_map]` to display a single-point Google Map for a detected or specified location. A valid Google Maps API key is required.

    [cfgeo_map longitude="-74.0059" latitude="40.7128" zoom="15" title="My Company Name"]
        <h3>My Company Name</h3>
        <p>No Name Street 35, New York, USA</p>
        <p>We have what you need</p>
    [/cfgeo_map]

Geo tags can add configured geographic metadata to selected public content. Country flags are available through `[cfgeo_flag]`, including custom country, size, class, ID, inline CSS, and include/exclude options.

Examples:

    [cfgeo_flag]
    [cfgeo_flag country="ca" size="32px"]

Read the [Google Maps shortcode documentation](https://wpgeocontroller.com/documentation/quick-start/geo-controller-shortcodes/cfgeo_map) before enabling map output. Google Maps is a separate external service with its own account, billing, terms, and privacy behavior.

= Integrations and Developer Features =

The plugin contains dedicated integration code for WooCommerce, Elementor, Contact Form 7, Gravity Forms, BuddyBoss Platform, WooPlatnica, and Yoast SEO. It also includes Cloudflare-aware IP handling and settings intended for common caching configurations. Compatibility still depends on the active theme, plugin versions, cache/CDN behavior, and site configuration.

Developers can use:

* `CFGP_U::api()` for the current structured geodata array
* `CFGP_U::api('country_code')` for a single available field
* `CFGP_API::lookup()` for an explicit advanced lookup
* `window.cfgeo` when the plugin's JavaScript output is enabled
* Native WordPress `do_shortcode()` in templates that intentionally render shortcode content
* The optional REST lookup API when enabled and configured by the administrator, with appropriate authentication.

Always validate returned keys and provide fallbacks because not every lookup returns every field.

= Free Plugin and GeoAPI Subscriptions =

Locally implemented WordPress features are free. GeoAPI is an independently hosted service that performs geolocation and related processing. The service enforces the standard free allowance of up to 500 daily lookups. Optional subscriptions provide additional capacity or server-side capabilities. See the [service plans](https://wpgeocontroller.com/pricing).

Geo Controller depends on an external API service for IP lookup data. Review the [Privacy Policy](https://wpgeocontroller.com/privacy-policy) and [privacy, consent, and compliance documentation](https://wpgeocontroller.com/documentation/concepts/privacy-consent-and-compliance) to decide how the service fits your site's disclosures and legal obligations.

= Project History and Credits =

Geo Controller, originally known as CF Geo Plugin, was created and developed by Ivijan-Stefan Stipic as an independent software developer. The project was subsequently transferred to INFINITUM FORM, its current owner and publisher and the operator of the external GeoAPI service. INFINITUM FORM is a Serbian business operated by Ivana Skenderovic. Ivijan-Stefan Stipic continues contributing as a software developer.

INFINITUM FORM took over the previous business, Creativ Form. The organization retains the historical WordPress.org username `creativform`. The account `ivijanstefan` represents the individual developer.

== Installation ==

1. Install **Geo Controller** from the WordPress Plugins screen, or upload the plugin files to `/wp-content/plugins/cf-geoplugin/`.
2. Activate the plugin.
3. Review the data disclosure and choose **Connect GeoAPI** in the WordPress admin notice to authorize remote lookups. The free service allowance requires no paid subscription. Use **Disconnect GeoAPI** in Geo Controller settings to revoke consent. The same page lets you reconnect after disconnecting. On multisite, network consent covers sites without their own saved preference. Site administrators can manage consent for their own site.
4. Open **Geo Controller** in WordPress administration and review the general, feature, cache, and proxy settings. Then test a basic lookup with `[cfgeo return="country" default="Unknown"]`.
5. Configure only the modules you need, then test location rules with caching enabled exactly as it will be in production.

When the plugin is uninstalled through WordPress, its plugin options, license data, transients, and plugin-owned database data are removed. Back up any configuration you may need before uninstalling.

== Frequently Asked Questions ==

= Is Geo Controller free? =

Yes. Local plugin features are free. The external service offers a standard free allowance of up to 500 API lookups per day. See the [service plans](https://wpgeocontroller.com/pricing) for optional service capabilities and capacity.

= Is Geo Controller the same plugin as CF Geo Plugin? =

Yes. Geo Controller was previously known as CF Geo Plugin. It is the continuation of the same WordPress plugin, with ongoing development, improved functionality, and maintained compatibility with supported existing shortcodes and integrations. Existing users do not need to install a separate plugin or migrate to a different product.

= What information is sent to an external service? =

IP geolocation requires communication with the Geo Controller API. An IP address and technical request data are processed to return approximate location information. Optional Google Maps output communicates with Google when enabled. Review the [Privacy Policy](https://wpgeocontroller.com/privacy-policy) and document these services appropriately for your site.

= How accurate is IP geolocation? =

IP geolocation estimates network location; it does not verify a person's physical position. Country results are generally more reliable than city or postcode results. VPNs, proxies, mobile carriers, corporate gateways, satellite connections, and incorrect trusted-proxy settings can change the detected IP or location. Provide fallback content and avoid using an IP result as the sole basis for high-impact decisions.

= How can I test content for another country, region, or city? =

Use a controlled connection or reputable testing service that provides an exit point in the target location, then confirm the detected IP and fields on Geo Controller's Debug page. Clear relevant page and plugin caches between tests. Do not assume that one VPN endpoint represents every visitor in that location.

= Why does every visitor see the same location-based content? =

A full-page cache or CDN may be serving one visitor's rendered HTML to everyone. Exclude pages that require per-visitor output, use the plugin's supported dynamic/AJAX behavior where appropriate, and purge caches after changing rules. See [dynamic content and caching](https://wpgeocontroller.com/documentation/concepts/dynamic-content-and-caching).

= Why is a field empty or showing its default value? =

The provider may not have that field for the detected IP, the daily allowance may have been reached, the request may have failed, or proxy/CDN settings may identify the wrong address. Check the Debug page, the displayed API response and error, SSL/proxy settings, trusted forwarding headers, and server logs. Use a `default` shortcode value for expected gaps.

= Can I use shortcodes in a custom theme or template? =

Yes, when the template processes WordPress shortcodes. For example:

`echo do_shortcode('[cfgeo return="country" default="Unknown"]');`

Use [WordPress do_shortcode()](https://developer.wordpress.org/reference/functions/do_shortcode/) only where rendering administrator-controlled shortcode content is appropriate.

= How do I access geolocation data in PHP? =

Use the current helper and validate keys defensively:

    $data = CFGP_U::api();
    $country = is_array($data) ? ($data['country'] ?? '') : '';
    $country_code = CFGP_U::api('country_code');

    $response = CFGP_API::lookup('8.8.8.8', ['dns' => true]);
    $city = is_array($response) ? ($response['city'] ?? '') : '';

See the [PHP integration documentation](https://wpgeocontroller.com/documentation/advanced-usage/php-integration). Historic global variables from older CF Geo Plugin releases should not be used for new integrations.

= How do I access geolocation data in JavaScript? =

Enable the plugin's JavaScript output, then read the generated `window.cfgeo` object after it is available:

`if (window.cfgeo) {
    console.log(window.cfgeo.country);
}`

See the [JavaScript integration documentation](https://wpgeocontroller.com/documentation/advanced-usage/javascript-integration).

= Can I populate Contact Form 7 fields? =

Yes, if JavaScript output is enabled. A form can contain fields such as:

    [text* city placeholder "* City Name"]
    [text* country placeholder "* Country Name"]

Your site script can then assign `window.cfgeo.city` and `window.cfgeo.country` after checking that the object and fields exist. Escape or validate values for the target context.

= Does Geo Controller slow down a site? =

Any API call and location-dependent rendering has a cost. Geo Controller caches lookup data and supports dynamic loading options, but actual impact depends on hosting, network latency, cache configuration, enabled modules, and traffic. Measure the relevant pages and avoid unnecessary repeated lookups.

= Does Geo Controller make a site legally compliant? =

No plugin can guarantee compliance automatically. Geo Controller provides location-aware conditions that may support a site's implementation, but the site owner remains responsible for notices, consent, access rules, data processing, taxes, and applicable law. Obtain qualified advice where needed.

= Where can I get help? =

Start with the [documentation](https://wpgeocontroller.com/documentation). If the issue remains, use [Contact & Support](https://wpgeocontroller.com/contact-and-support) and include the plugin version, WordPress version, relevant settings, Debug output with secrets removed, and steps to reproduce.

== Screenshots ==

1. Geo Controller Available shortcodes and values
2. CF Google Map shortcodes and setup
3. Anti Spam Protection settings
4. Geo Controller global settings
5. Debug Mode for Geo Controller and IP Lookup
6. Adding shortcode in text editor
7. Admin bar quick links
8. Example 1
9. Example 2
10. Example 3
11. SEO Redirection settings
12. Contact Form 7 settings
13. Available tags
14. WooCommerce Settings

== Changelog ==

= 9.1.3 =
* Use the bundled subscription catalog until GeoAPI is connected; fetch current product data only with consent.
* Sanitize documentation shortcode HTML, crawler inputs, menu selections, location selector requests, and external AJAX API inputs.
* Resolve Defender recovery tokens and login sessions using their original site or multisite network scope.
* Preserve existing public identifiers, hooks, shortcodes, integration classes, and stored settings.

= 9.1.2 =
* Sanitize conditional shortcode fallbacks, including cached responses, and tighten validation of settings input, consent form data, and IP addresses.
* Require explicit administrator consent for GeoAPI requests and installation enrollment. Preserve valid cached locations, local browser information, and existing subscriptions and settings.
* Send individual, deduplicated upgrade notices to authorized administrators of existing installations that still need consent. Fresh installations skip the email.
* Prefix WordPress transient keys owned by Geo Controller while preserving existing prefixed keys and database and Redis cache keys.

= 9.1.1 =
* Harden public geolocation and cached shortcode and banner responses by limiting exposed fields and validating cached content before rendering.
* Escape geo placeholders for their HTML text, attribute, or URL context. Validate URL protocols and skip executable contexts.
* Limit geo placeholder processing to HTML responses and respect output buffers owned by other plugins.
* Keep Defender recovery cookies compatible with PHP 7.0 through 7.2.

= 9.1.0 =
* Send geolocation requests over HTTPS with POST by default.
* Keep serving valid cached locations when the daily quota is exhausted or the API is temporarily unavailable.
* Detect zero remaining lookups and coordinate retries across WordPress requests.
* Use the configured site address for API calls and support optional automatic installation authentication.
* Restore PHP 7.0 parsing for the administration map script.
* Make all included local WordPress controls available without a subscription. GeoAPI enforces its own lookup allowances and service entitlements.
* Enable GeoAPI lookups by default as part of the plugin's core functionality and omit administrator email and WordPress version from routine requests.
* Harden REST and AJAX authentication and public cache responses, and preserve upstream errors and quota reset behavior.
* Preserve WooCommerce payment rules using the checkout country when GeoAPI is unavailable.
* Improve plugin table installation, Multisite isolation, output buffering, and per-request proxy handling.
* Fix explicit-IP shortcodes and escape plain geolocation values. Apply local Defender IP rules even when GeoAPI is unavailable.
* Improve administrative input validation and update project history, attribution, and service documentation.

= 9.0.9 =
* Improved API security and authorization.
* Fixed WooCommerce payment gateway filtering

= 9.0.8 =
* Geo Controller Site Health updates.

= 9.0.7 =
* Fix crawler detection, improve Googlebot and Bingbot recognition, CIDR validation, and correct bot detection caching.

= 9.0.6 =
* Fixed a fatal error during WordPress initialization caused by an early user capability check. Deferred plugin integration notifications until WordPress user functions are available.

= 9.0.5 =
* Reworked the WordPress.org readme with clearer geolocation, geotargeting, WooCommerce, access-control, privacy, caching, and licensing guidance.
* Added accessible Copy controls for shortcode, geo tag, CSS property, and Google Maps syntax examples, with fallback and translated feedback.
* Refined the five primary admin pages with cleaner, compact tabs, tables, sections, descriptions, focus states, and responsive controls.
* Aligned Simple Shortcodes tab visibility with its standard feature setting.

= 9.0.4 =
* Fixed [in_eu] and [not_in_eu] shortcode registration after the Simple Shortcodes option moved from beta to standard settings.

= 9.0.3 =
* Security: moved dedicated Geo Controller API endpoints to HTTPS and removed the former automatic direct-IP HTTP downgrade.
* API: added centralized, backward-compatible GET/POST transport selection; GET remains the default, while POST sends API parameters in the request body.
* Added an optional Defender emergency direct-IP HTTP fallback that is disabled by default and excludes license keys, API secrets, authentication tokens, passwords, and renewal data.
* Security: validated forwarding headers against trusted proxy and Cloudflare ranges, bounded and rate-limited public location requests, and restricted integration actions to administrators.
* Security: safely JSON-encoded dynamic geolocation JavaScript property names and values so remote or cached data cannot escape the inline object.
* Compatibility: preserved geolocation, Defender, licensing, API response handling, product information, Live News, and WordPress update integrations.

= 9.0.2 =
* Fixed escaped shortcode examples and interactive map configuration output.
* Moved the Simple Shortcodes option to standard feature settings and kept Redis caching experimental.
* Compatibility: improved WooCommerce Classic Checkout, Checkout Blocks, Store API, and HPOS order handling.
* Fixed WooCommerce price conversion, geolocation, payment-country restrictions, and gateway settings output.

= 9.0.1 =
* Fixed license renewal synchronization for renewed subscription activations.
* Added automatic renewal revalidation for valid subscription activations.
* Improved expired-license renewal diagnostics and administrator guidance.

= 9.0.0 =
* Compatibility: maintained PHP 7.0 to PHP 8.4 support.
* Stabilized shortcode and Geo Banner caching across transient, database, and Redis modes.
* Fixed cache cleanup and prevented Geo Banner caching when disabled.
* Stabilized shortcode, GPS, Geo Banner, and Google Map attributes while preserving legacy support.
* Added optional REST API transport for public authentication and lookups; AJAX remains the default.
* Added API transport settings and endpoint documentation.
* Preserved existing API responses and access-token behavior.
* Security: protected Defender saves, previews, and bypass cookies with capability, nonce, and method checks.
* Security: limited permanent Defender bypass to administrators and removed legacy recovery and bot bypasses.
* Security: added single-use recovery links for temporary WordPress login access.
* Security: protected global and page-level SEO settings with capability, nonce, and method checks.
* Fixed postcode matching, country-city redirects, exclusion rules, empty CSV exports, and import rollbacks.
* CSS display controls now preserve flex, grid, inline, inline-block, table, and other display modes.

== Upgrade Notice ==

= 9.1.3 =
This update extends GeoAPI consent to live subscription catalog requests, improves input and output handling, and fixes multisite Defender recovery. Existing public integration identifiers remain unchanged.

= 9.1.2 =
GeoAPI now requires explicit consent. Use Connect GeoAPI in WordPress admin to authorize remote lookups. Eligible administrators on existing installations receive a one-time email. This update also improves input validation, shortcode output safety, and transient key isolation.

= 9.1.1 =
Geo placeholders now use context-aware escaping and URL validation. Public geolocation and cache responses are hardened, and Defender recovery cookies support PHP 7.0 through 7.2.

= 9.1.0 =
Geolocation defaults to HTTPS POST. Settings, subscriptions, valid caches, and saved consent carry forward. If consent is pending, choose Connect GeoAPI in WordPress admin. Authorized administrators on existing installations receive one email each. The free allowance requires no paid subscription.

= 9.0.9 =
* Improved API security and authorization.
* Fixed WooCommerce payment gateway filtering

= 9.0.8 =
* Geo Controller Site Health updates.

= 9.0.7 =
* Fix crawler detection, improve Googlebot and Bingbot recognition, CIDR validation, and correct bot detection caching.

== Other Notes ==

= Plugin Links =

* [Geo Controller Website](https://wpgeocontroller.com/)
* [Documentation](https://wpgeocontroller.com/documentation)
* [Contact & Support](https://wpgeocontroller.com/contact-and-support)
* [Terms and Conditions](https://wpgeocontroller.com/terms-and-conditions)
* [Privacy Policy](https://wpgeocontroller.com/privacy-policy)

= External Services and Privacy =

* GeoAPI (api.wpgeocontroller.com) is the external geolocation service that powers Geo Controller. An administrator must explicitly connect GeoAPI before the plugin sends requests. When a feature needs a lookup, the plugin can send the visitor IP being looked up, server IP, configured site host, plugin version, timestamp, and lookup options such as base currency, DNS/ISP lookup, and blacklist checks. Routine lookups omit administrator email and WordPress version. Where applicable, requests include a legacy license key or authentication and license verification headers. If the service offers installation enrollment, enrollment sends the site host, installation ID, and enrollment credentials. GeoAPI also provides currency and location reference data. Subscription activation, renewal, and deactivation use the credentials required by those workflows. Disabling remote lookups leaves valid cached data and local fallbacks available where supported. [Terms of Use](https://wpgeocontroller.com/terms-and-conditions) and [Privacy Policy](https://wpgeocontroller.com/privacy-policy).
* Geo Controller website (wpgeocontroller.com). The subscription screen uses the bundled product catalog unless GeoAPI has been explicitly connected. With GeoAPI consent, opening that screen may request and cache current product information; without consent, no catalog request is sent. Live News & Info is off by default and requires a separate opt-in. These requests send the server's connection information and the requested resource. Purchase and support visits use the information the administrator provides. [Terms](https://wpgeocontroller.com/terms-and-conditions) and [privacy policy](https://wpgeocontroller.com/privacy-policy).
* ident.me. When GeoAPI is connected and the plugin needs a public IP address that local detection cannot determine, the server can call ident.me over HTTPS. The provider receives the originating server IP address. See its [usage terms and privacy information](https://api.ident.me/).
* Google Maps Platform. Configured Google Maps features load maps in the visitor's browser or in the WordPress editor. Google receives the browser's IP address, request metadata, the configured maps key, and relevant map coordinates or searches. Maps are optional. [Terms](https://cloud.google.com/maps-platform/terms) and [privacy policy](https://policies.google.com/privacy).

For WooCommerce, location-based personalization does not replace regulatory, sanctions, fraud prevention, or payment processor controls. External apps authenticate over HTTPS POST. Lookup supports HTTPS POST with body credentials or HTTPS GET with the X-CFGP-API-Key and Authorization: Bearer headers. Credentials in URL parameters are ignored. New tokens expire 90 days after issuance. Existing legacy tokens have a 90-day transition window starting when this release initializes on the site. Authenticate again to obtain a fresh token.

Review the [Privacy Policy](https://wpgeocontroller.com/privacy-policy), [Terms and Conditions](https://wpgeocontroller.com/terms-and-conditions), and [privacy documentation](https://wpgeocontroller.com/documentation/concepts/privacy-consent-and-compliance) before deployment.
