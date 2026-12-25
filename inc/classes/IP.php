<?php

/**
 * IP control
 *
 * @link          http://infinitumform.com/
 * @since         8.0.0
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       2.0.0
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_IP')) :
    class CFGP_IP extends CFGP_Global
    {
        /**
         * Get client IP address (high level lookup)
         *
         * @since	1.3.5
         *
         * @author  Ivijan-Stefan Stipic
         *
         * @return $string Client IP
         */
        public static function get()
        {
            if ($ip = CFGP_Cache::get('IP')) {
                return $ip;
            }

            $findIP      = [];
            $blacklistIP = self::blocked();
            $remote_addr = isset($_SERVER['REMOTE_ADDR'])
                ? self::validate_any(filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP))
                : false;
            $trusted_proxy = self::is_trusted_proxy($remote_addr);

            // Enable cloudflare
            if (
                CFGP_Options::get('enable_cloudflare', false)
                && self::is_cloudflare_proxy($remote_addr)
                && isset($_SERVER['HTTP_CF_CONNECTING_IP'])
                && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])
            ) {
                $findIP[] = 'HTTP_CF_CONNECTING_IP';
            }

            if ($trusted_proxy) {
                $findIP = apply_filters('cfgp/ip/constants', array_merge($findIP, [
                    'HTTP_X_REAL_IP',
                    'HTTP_X_FORWARDED_FOR', // X-Forwarded-For: <client>, <proxy1>, <proxy2> client = client ip address; https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-Forwarded-For
                    'HTTP_X_FORWARDED',
                    'HTTP_X_CLUSTER_CLIENT_IP', // Private LAN address
                    'REMOTE_ADDR', // Most reliable way, can be tricked by proxy so check it after proxies
                    'HTTP_FORWARDED_FOR',
                    'HTTP_FORWARDED', // Forwarded: by=<identifier>; for=<identifier>; host=<host>; proto=<http|https>; https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Forwarded
                    'HTTP_CLIENT_IP', // Shared Interner services - Very easy to manipulate and most unreliable way
                ]));
            } else {
                $findIP = ['REMOTE_ADDR'];
            }

            $ip = '';
            // start looping

            foreach ($findIP as $http) {
                if (empty($http)) {
                    continue;
                }

                // Check in $_SERVER
                if (isset($_SERVER[$http]) && !empty($_SERVER[$http])) {
                    $ip = sanitize_text_field(wp_unslash($_SERVER[$http]));
                }

                // check in getenv() for any case
                if (empty($ip) && function_exists('getenv')) {
                    $ip = wp_unslash(sanitize_text_field(getenv($http)));
                }

                // Check if here is multiple IP's
                if (!empty($ip) && preg_match('/([,;]+)/', $ip)) {
                    $ips = str_replace(';', ',', $ip);
                    $ips = explode(',', $ips);
                    $ips = array_map('wp_unslash', $ips);
                    $ips = array_map('trim', $ips);
                    $ips = array_filter($ips);

                    $ipf = [];

                    foreach ($ips as $ipx) {
                        if (self::filter($ipx, $blacklistIP) !== false) {
                            $ipf[] = $ipx;
                        }
                    }

                    $ipMAX = count($ipf);

                    if ($ipMAX > 0) {
                        if ($ipMAX > 1) {
                            if ('HTTP_X_FORWARDED_FOR' == $http) {
                                return CFGP_Cache::set('IP', $ipf[0]);
                            } else {
                                return CFGP_Cache::set('IP', end($ipf));
                            }
                        } else {
                            return CFGP_Cache::set('IP', $ipf[0]);
                        }
                    }

                    $ips = $ipf = $ipx = $ipMAX = null;
                }

                // Check if IP is real and valid
                if (self::filter($ip, $blacklistIP) !== false) {
                    return CFGP_Cache::set('IP', $ip);
                }
            }

            // let's try hacking into apache?
            if ($trusted_proxy && function_exists('apache_request_headers')) {
                $headers = apache_request_headers();

                if (
                    array_key_exists('X-Forwarded-For', $headers)
                    && filter_var($headers['X-Forwarded-For'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                    && in_array($headers['X-Forwarded-For'], $blacklistIP, true) === false
                ) {

                    // Well Somethimes can be tricky to find IP if have more then one
                    $ips = str_replace(';', ',', $headers['X-Forwarded-For']);
                    $ips = explode(',', $ips);
                    $ips = array_map('wp_unslash', $ips);
                    $ips = array_map('sanitize_text_field', $ips);

                    $ipf = [];

                    foreach ($ips as $ipx) {
                        if (self::filter($ipx, $blacklistIP) !== false) {
                            $ipf[] = $ipx;
                        }
                    }

                    $ipMAX = count($ipf);

                    if ($ipMAX > 0) {
                        /*if($ipMAX > 1)
                            return end($ipf);
                        else*/
                        return CFGP_Cache::set('IP', $ipf[0]);
                    }

                    $ips = $ipf = $ipx = $ipMAX = null;
                }
            }

            // Let's ask server?
            $external_servers = apply_filters('cfgp/ip/external_servers', [
                'https://ident.me',
            ]);

            // We have already cached this IP?
            if ($ip = CFGP_DB_Cache::get('localhost-ip')) {
                return CFGP_Cache::set('IP', $ip);
            }

            // let's try the last thing, why not?
            if (CFGP_U::service_connected()) {
                foreach ($external_servers as $server) {
                    if (wp_parse_url($server, PHP_URL_SCHEME) !== 'https') {
                        continue;
                    }
                    $response = wp_safe_remote_get($server, ['timeout' => 3, 'redirection' => 0, 'user-agent' => 'Geo-Controller/' . CFGP_VERSION]);

                    if (is_array($response) && !is_wp_error($response)) {
                        $ip = $response['body'];

                        if (self::filter($ip) !== false) {
                            CFGP_DB_Cache::set('localhost-ip', $ip, DAY_IN_SECONDS);

                            return CFGP_Cache::set('IP', $ip);
                        }
                    }
                }
            }

            // OK, this is the end :(
            return false;
        }

        /**
         * List of blacklisted IP's
         *
         * @since   4.0.0
         *
         * @author  Ivijan-Stefan Stipic
         *
         * @pharam  $list - array of bad IP's  IP => RANGE or IP
         *
         * @return $array of blacklisted IP's
         */
        public static function blocked($list = [])
        {
            // Static cache to avoid redundant computations
            static $cachedBlockedIPs = null;

            if ($cachedBlockedIPs !== null) {
                return $cachedBlockedIPs;
            }

            $blacklist = apply_filters('cfgp/ip/blacklist', [
                '0.0.0.0'       => 8, // RFC1122 "This IP address is reserved for the network loopback interface"
                '127.0.0.0'     => 8, // RFC1122 "This IP address is reserved for the network loopback interface"
                self::server()  => 0, // Current server
                '10.0.0.0'      => 8, // RFC1918 "Private-Use"
                '100.64.0.0'    => 10, // RFC6598 "Shared Address Space"
                '169.254.0.0'   => 16, // RFC3927 "Link Local"
                '172.16.0.0'    => 12, // RFC1918 "Private-Use"
                '192.0.0.0'     => 24, // RFC6890 "IPv4 Special-Use"
                '192.0.2.0'     => 24, // RFC5737 "Documentation"
                '192.88.99.0'   => 24, // RFC3068 "6to4"
                '192.168.0.0'   => 8, // RFC1918 "Private-Use"
                '192.168.1.0'   => 255, // RFC3330 "TEST-NET-1"
                '198.18.0.0'    => 15, // RFC2544 "Benchmarking"
                '198.51.100.0'  => 24, // RFC3330 "Benchmarking"
                '203.0.113.0'   => 24, // RFC3330 "Benchmarking"
                '224.0.0.0'     => 4, // RFC3171 "Multicast"
                '240.0.0.0'     => 4, // RFC1112 "Reserved"
                '255.255.255.0' => 255, // RFC919 "Reserved"
            ]);

            if (!empty($list) && is_array($list)) {
                $blacklist = array_merge($blacklist, $list);
            }

            $blacklistIP = [];

            foreach ($blacklist as $key => $num) {
                if (is_int($key)) {
                    $blacklistIP[] = $num;
                } else {
                    $breakIP = explode('.', $key);
                    $lastNum = (int)end($breakIP);
                    array_pop($breakIP);
                    $connectIP = implode('.', $breakIP) . '.';

                    if ($lastNum >= $num) {
                        $blacklistIP[] = $key;
                    } else {
                        for ($i = $lastNum; $i <= $num; $i++) {
                            $blacklistIP[] = $connectIP . $i;
                        }
                    }
                }
            }

            $blacklistIP = array_map('trim', $blacklistIP);
            $blacklistIP = array_filter($blacklistIP);

            // Store result in both static and persistent cache
            $cachedBlockedIPs = $blacklistIP;

            return $cachedBlockedIPs;
        }

        /**
         * Detect server IP address
         *
         * @since    4.0.0
         *
         * @author   Ivijan-Stefan Stipic
         *
         * @return $string Server IP
         */
        public static function server()
        {

            if ($ip_server = CFGP_Cache::get('IP-server')) {
                return $ip_server;
            }

            $proxy = CFGP_U::proxy();

            if ($proxy) {
                $_SERVER['SERVER_ADDR'] = CFGP_Options::get('proxy_ip');
            }

            $findIP = apply_filters('cfgp/ip/server_constants', [
                'SERVER_ADDR',
                'SERVER_NAME',
                'LOCAL_ADDR',
            ]);

            $ip = '';

            // start looping
            foreach ($findIP as $http) {
                // Check in $_SERVER
                if (isset($_SERVER[$http]) && !empty($_SERVER[$http])) {
                    $ip = sanitize_text_field(wp_unslash($_SERVER[$http]));
                }

                if (empty($ip) && function_exists('getenv')) {
                    $ip = wp_unslash(sanitize_text_field(getenv($http)));
                }

                // Check if here is multiple IP's
                if ($http == 'SERVER_NAME') {
                    $ip = sanitize_text_field(isset($_SERVER['SERVER_NAME']) && function_exists('gethostbyname') ? gethostbyname(sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME']))) : '');
                }

                // Check if IP is real and valid
                if (self::validate_any($ip)) {
                    return CFGP_Cache::set('IP-server', $ip);
                }
            }

            if (version_compare(PHP_VERSION, '5.3.0', '>=') && function_exists('gethostname')) {
                $gethostname = preg_replace(['~https?:\/\/~','~^w{3}\.~'], '', gethostbyname(gethostname()));

                return CFGP_Cache::set('IP-server', $gethostname);
            } elseif (version_compare(PHP_VERSION, '5.3.0', '<') && function_exists('php_uname')) {
                $gethostbyname = preg_replace(['~https?:\/\/~','~^w{3}\.~'], '', gethostbyname(php_uname('n')));

                return CFGP_Cache::set('IP-server', $gethostbyname);
            } else {
                $hostname = preg_replace(['~https?:\/\/~','~^w{3}\.~'], '', gethostbyname(trim((string) shell_exec('hostname'))));

                return CFGP_Cache::set('IP-server', $hostname);
            }

            return false;
        }

        /*
         * Validate any IP address
         */
        public static function validate_any($ip)
        {

            if (!is_string($ip)) {
                return false;
            }

            if (function_exists('filter_var') && !empty($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                do_action('cfgp/ip/validate_any', $ip);
                return $ip;
            } elseif (!function_exists('filter_var') && !empty($ip) && preg_match('/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/', $ip)) {
                do_action('cfgp/ip/validate_any', $ip);
                return $ip;
            }

            return false;
        }

        /**
         * Check whether the direct network peer is an explicitly trusted proxy.
         */
        private static function is_trusted_proxy($ip)
        {
            if (!self::validate_any($ip)) {
                return false;
            }

            $trusted_proxies = apply_filters('cfgp/ip/trusted_proxies', [], $ip);

            if (!is_array($trusted_proxies)) {
                $trusted_proxies = preg_split('/[\s,]+/', (string)$trusted_proxies, -1, PREG_SPLIT_NO_EMPTY);
            }

            if (CFGP_Options::get('enable_cloudflare', false)) {
                $trusted_proxies = array_merge($trusted_proxies, self::cloudflare_proxies());
            }

            foreach ($trusted_proxies as $trusted_proxy) {
                if (self::ip_in_cidr($ip, trim((string)$trusted_proxy))) {
                    return true;
                }
            }

            return false;
        }

        /**
         * Check whether an IP belongs to Cloudflare's published proxy ranges.
         */
        private static function is_cloudflare_proxy($ip)
        {
            if (!self::validate_any($ip)) {
                return false;
            }

            foreach (self::cloudflare_proxies() as $trusted_proxy) {
                if (self::ip_in_cidr($ip, $trusted_proxy)) {
                    return true;
                }
            }

            return false;
        }

        /**
         * Cloudflare IP ranges published at https://www.cloudflare.com/ips/.
         */
        private static function cloudflare_proxies()
        {
            return apply_filters('cfgp/ip/cloudflare_proxies', [
                '173.245.48.0/20',
                '103.21.244.0/22',
                '103.22.200.0/22',
                '103.31.4.0/22',
                '141.101.64.0/18',
                '108.162.192.0/18',
                '190.93.240.0/20',
                '188.114.96.0/20',
                '197.234.240.0/22',
                '198.41.128.0/17',
                '162.158.0.0/15',
                '104.16.0.0/13',
                '104.24.0.0/14',
                '172.64.0.0/13',
                '131.0.72.0/22',
                '2400:cb00::/32',
                '2606:4700::/32',
                '2803:f800::/32',
                '2405:b500::/32',
                '2405:8100::/32',
                '2a06:98c0::/29',
                '2c0f:f248::/32',
            ]);
        }

        /**
         * Match an IPv4 or IPv6 address against an address or CIDR range.
         */
        private static function ip_in_cidr($ip, $range)
        {
            if (strpos($range, '/') === false) {
                return $ip === $range;
            }

            list($network, $prefix) = explode('/', $range, 2);
            $ip_binary              = @inet_pton($ip);
            $network_binary         = @inet_pton($network);

            if ($ip_binary === false || $network_binary === false || strlen($ip_binary) !== strlen($network_binary)) {
                return false;
            }

            $prefix   = (int)$prefix;
            $max_bits = strlen($ip_binary) * 8;

            if ($prefix < 0 || $prefix > $max_bits) {
                return false;
            }

            $bytes = (int)floor($prefix / 8);
            $bits  = $prefix % 8;

            if ($bytes > 0 && substr($ip_binary, 0, $bytes) !== substr($network_binary, 0, $bytes)) {
                return false;
            }

            if ($bits === 0) {
                return true;
            }

            $mask = (0xFF << (8 - $bits)) & 0xFF;

            return (ord($ip_binary[$bytes]) & $mask) === (ord($network_binary[$bytes]) & $mask);
        }

        /**
         * Detect is client using proxy
         *
         * @since    8.0.0
         *
         * @author   Ivijan-Stefan Stipic
         *
         * @return (bool) true/false
         */
        public static function is_proxy()
        {
            static $proxy = null;

            // Return cached proxy
            if (null !== $proxy) {
                return $proxy;
            }

            $proxy = false;

            // Check is proxy using HTTP headers
            $proxy_headers = apply_filters('cfgp/ip/proxy_headers', ['HTTP_X_REAL_IP','HTTP_X_PROXY_ID','CLIENT_IP','FORWARDED','FORWARDED_FOR','FORWARDED_FOR_IP','VIA','X_FORWARDED','X_FORWARDED_FOR','HTTP_CLIENT_IP','HTTP_FORWARDED','HTTP_FORWARDED_FOR','HTTP_FORWARDED_FOR_IP','HTTP_PROXY_CONNECTION','HTTP_VIA','HTTP_X_FORWARDED','Proxy-Connection','X-PROXY-ID','MT-PROXY-ID','X-TINYPROXY','PROXY-AGENT','CLIENT-IP','HTTP_X_CLUSTER_CLIENT_IP','HTTP_X_FORWARDED_FOR']);

            foreach ($proxy_headers as $header) {
                if (isset($_SERVER[$header])) {
                    $proxy = true;
                    break;
                }
            }

            do_action('cfgp/ip/is_proxy', $proxy);

            return $proxy;
        }

        /**
         * Detect is running on the local machine
         *
         * @since    8.0.0
         *
         * @author   Ivijan-Stefan Stipic
         *
         * @return (bool) true/false
         */
        public static function is_localhost(): bool
		{
			// Cloudflare means external request
			if (
				CFGP_Options::get('enable_cloudflare', false)
				&& self::is_cloudflare_proxy(filter_var(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''), FILTER_VALIDATE_IP))
				&& !empty($_SERVER['HTTP_CF_CONNECTING_IP'])
			) {
				return false;
			}

			$cache_name = '__is_localhost_' . get_current_blog_id();

			$is_localhost = CFGP_Cache::get($cache_name, null);

			if (null !== $is_localhost) {
				return (bool) $is_localhost;
			}

			$ip   = null;
			$host = strtolower(trim((string)wp_parse_url(home_url(), PHP_URL_HOST), '[]'));

			// Detect IP
			if (!empty($_SERVER['REMOTE_ADDR'])) {
				$ip = filter_var(
					wp_unslash($_SERVER['REMOTE_ADDR']),
					FILTER_VALIDATE_IP
				);
			}

			$localhost = false;

			// 1. IP based detection
			if (!empty($ip)) {
				if (
					'::1' === $ip
					|| (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($ip, '127.') === 0)
				) {
					$localhost = true;
				}
			}

			// 2. Hostname based detection (PHP 7 compatible ends_with)
			if (!$localhost && !empty($host)) {
				if (
					$host === 'localhost'
					|| self::ends_with($host, '.localhost')
					|| self::ends_with($host, '.test')
					|| self::ends_with($host, '.local')
				) {
					$localhost = true;
				}
			}

			CFGP_Cache::set($cache_name, $localhost);

			return $localhost;
		}

		/**
		 * PHP 7 compatible ends_with helper.
		 *
		 * @param string $haystack
		 * @param string $needle
		 * @return bool
		 */
		private static function ends_with($haystack, $needle)
		{
			// Native PHP 8+ support
			if (function_exists('str_ends_with')) {
				return str_ends_with($haystack, $needle);
			}

			// Normalize types (safety)
			$haystack = (string) $haystack;
			$needle   = (string) $needle;

			$length = strlen($needle);

			if ($length === 0) {
				return true;
			}

			// Faster than substr in many cases
			return $length <= strlen($haystack)
				&& substr_compare($haystack, $needle, -$length) === 0;
		}

        /**
         * Check is IP valid or not
         *
         * @since	1.3.5
         *
         * @author  Ivijan-Stefan Stipic
         *
         * @return (string) IP address or (bool) false
         */
        public static function filter($ip, $blacklistIP = [])
        {
            $ip = is_string($ip) ? rest_is_ip_address($ip) : false;
            if (!$ip) {
                return false;
            }
            do_action('cfgp/ip/filter', $ip, $blacklistIP);

            return (!empty($ip) && in_array($ip, $blacklistIP, true) === false) ? $ip : false;
        }

        /*
         * Instance
         * @verson    1.0.0
         */
        public static function instance()
        {
            $class    = self::class;
            $instance = CFGP_Cache::get($class);

            if (!$instance) {
                $instance = CFGP_Cache::set($class, new self());
            }

            return $instance;
        }
    }
endif;
