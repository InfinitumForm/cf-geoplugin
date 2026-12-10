# Geo Controller for WordPress

*Formerly known as CF Geo Plugin*

[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759B?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP 7.0+](https://img.shields.io/badge/PHP-7.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Geo Controller 9.0.9](https://img.shields.io/badge/Geo%20Controller-9.0.9-2EA44F?style=flat-square)](https://github.com/InfinitumForm/cf-geoplugin)
[![License GPLv2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-blue?style=flat-square)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
[![WooCommerce Integration](https://img.shields.io/badge/WooCommerce-Integration-96588A?style=flat-square&logo=woocommerce&logoColor=white)](https://woocommerce.com/)

[![GitHub Stars](https://img.shields.io/github/stars/InfinitumForm/cf-geoplugin?style=flat-square&logo=github)](https://github.com/InfinitumForm/cf-geoplugin/stargazers)
[![GitHub Forks](https://img.shields.io/github/forks/InfinitumForm/cf-geoplugin?style=flat-square&logo=github)](https://github.com/InfinitumForm/cf-geoplugin/forks)
[![GitHub Issues](https://img.shields.io/github/issues/InfinitumForm/cf-geoplugin?style=flat-square&logo=github)](https://github.com/InfinitumForm/cf-geoplugin/issues)
[![Last Commit](https://img.shields.io/github/last-commit/InfinitumForm/cf-geoplugin/master?style=flat-square&logo=github)](https://github.com/InfinitumForm/cf-geoplugin/commits/master/)

[![Official Website](https://img.shields.io/badge/Website-Geo%20Controller-0073AA?style=flat-square)](https://wpgeocontroller.com/)
[![Documentation](https://img.shields.io/badge/Documentation-Read%20the%20Docs-0073AA?style=flat-square&logo=readthedocs&logoColor=white)](https://wpgeocontroller.com/documentation/)
[![Download ZIP](https://img.shields.io/badge/Download-ZIP-2EA44F?style=flat-square&logo=github&logoColor=white)](https://github.com/InfinitumForm/cf-geoplugin/archive/refs/heads/master.zip)

> [!IMPORTANT]
> **Temporary WordPress.org availability notice**
>
> Geo Controller is temporarily unavailable through the WordPress Plugin Directory while we work to align the plugin with its current development and distribution requirements. The directory review does not in itself indicate an interruption of existing installations or GeoAPI services.
>
> During this period, users who need to download or manually update the plugin can use this official GitHub repository. We aim to complete the necessary adjustments within the next few days. Availability on WordPress.org will resume following approval from its review team.
>
> [Download Geo Controller (ZIP)](https://github.com/InfinitumForm/cf-geoplugin/archive/refs/heads/master.zip)

---

## What is Geo Controller?

**Geo Controller** is a free WordPress geolocation and geotargeting plugin that uses visitor IP addresses to personalize website content, display geographic information, redirect visitors, integrate Google Maps, and localize WooCommerce experiences.

With shortcodes, PHP functions, and JavaScript integrations, you can display location-specific content in posts, pages, widgets, and custom templates, control navigation menus and banners, and adapt website functionality to visitor locations.

Geo Controller also lets you configure a default geographic location for your WordPress website. Optional commercial features and external services are available depending on your configuration and license.

## Key Features

- **IP geolocation:** Visitor country, region, city, coordinates, and other available geographic data.
- **Geotargeting:** Location-based shortcodes, conditional content, banners, and navigation menus.
- **Geo redirects:** Geographic redirection rules for localized websites and landing pages.
- **Google Maps:** Customizable maps, zoom levels, markers, and info windows.
- **WooCommerce:** Geolocation, country-based payment options, and currency-related integrations.
- **Dynamic CSS and JavaScript:** Location-based customization of website appearance and behavior.
- **Geo Defender:** Visitor access control using geographic, IP, proxy, and TOR-related rules.
- **Developer APIs:** PHP, JavaScript, and REST API integrations.
- **SEO tools:** Geographic redirects and geotag support.
- **Privacy tools:** Privacy-related settings and supporting policy templates.

IP geolocation is approximate. VPNs, proxies, mobile networks, and shared connections can affect location accuracy. Some features require an active license or external service. Review the documentation and applicable privacy requirements before deployment.

## Requirements

| Component | Minimum requirement |
| --- | --- |
| WordPress | 6.0 or later |
| PHP | 7.0 or later |

## Installation

### Install or update from GitHub

1. Download the [plugin ZIP archive](https://github.com/InfinitumForm/cf-geoplugin/archive/refs/heads/master.zip).
2. Extract the archive and rename the extracted plugin directory to `cf-geoplugin` if necessary.
3. For a new installation, upload the directory to:

   ```text
   /wp-content/plugins/cf-geoplugin/
   ```

4. For an existing installation, back up your website and replace the existing `cf-geoplugin` directory with the updated plugin files. Do not install a second copy under a different directory name.
5. Activate the plugin if necessary through **Plugins** in the WordPress administration panel.
6. Configure the plugin under **Settings > Geo Controller**.

The ZIP archive contains the current `master` branch. Check the plugin version before updating a production website.

### Install from WordPress.org

Once the directory review is complete, the plugin will again be available through its official [WordPress.org plugin page](https://wordpress.org/plugins/cf-geoplugin/).

## Usage

### Shortcode

```text
[cfgeo_map latitude="40.7128" longitude="-74.0060" zoom="12"]
```

### PHP

```php
<?php
$data = CFGP_U::api();
echo 'Your country is: ' . esc_html($data->country);
```

### JavaScript

```javascript
cfgeo.get(function(data) {
    alert("Hello visitor from " + data.country);
});
```

For additional examples, configuration instructions, and developer references, see the [official documentation](https://wpgeocontroller.com/documentation/).

## Add-ons

For GPS-based location support, see the free [GPS Add-on](https://github.com/CreativForm/wordpress-geoplugin-gps).

## Contributing

Contributions, bug reports, and suggestions are welcome.

1. Fork this repository.
2. Create a branch for your fix or feature.
3. Submit a pull request describing your changes.

To report a bug or request a feature, [open an issue](https://github.com/InfinitumForm/cf-geoplugin/issues). Please include the relevant WordPress, PHP, and plugin versions and clear steps to reproduce the issue. Do not include credentials, license keys, or personal data in public issues.

## Contact and Support

- **Website:** [wpgeocontroller.com](https://wpgeocontroller.com/)
- **Documentation:** [Geo Controller Documentation](https://wpgeocontroller.com/documentation/)
- **WordPress.org:** [cf-geoplugin](https://wordpress.org/plugins/cf-geoplugin/)
- **GitHub Issues:** [Report an issue](https://github.com/InfinitumForm/cf-geoplugin/issues)
- **Email:** [info@wpgeocontroller.com](mailto:info@wpgeocontroller.com)
- **Company:** [INFINITUM FORM®](https://infinitumform.com/)

## License

Geo Controller is distributed under the [GNU General Public License v2 or later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), as declared in the plugin metadata.

Copyright © 2014-present [Ivijan-Stefan Stipic](mailto:info@wpgeocontroller.com).

Developed and maintained by [INFINITUM FORM®](https://infinitumform.com/).
