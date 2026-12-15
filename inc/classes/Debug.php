<?php

/**
 * Add controls of the navigation menu
 *
 * @link          http://infinitumform.com/
 * @since         8.0.1
 *
 * @package       cf-geoplugin
 *
 * @author        Ivijan-Stefan Stipic
 *
 * @version       1.0.0
 */
// Prevent direct access.
if (!defined('WPINC')) {
    exit;
}

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('CFGP_Debug', false)) : class CFGP_Debug extends CFGP_Global
{
    private static $data = [];

    /*
     * Save informations to array
     */
    public static function save($value, $title = null, $uniue = false)
    {

        static $collection;

        $name = '';

        if ($uniue === true) {
            $name = md5(serialize([$value, $title]));

            if (isset($collection[$name])) {
                return $collection[$name];
            }
        }

        if (!(is_string($value) || is_numeric($value))) {
            $value = var_export($value, 1);
        }

        if (!empty($title)) {
            self::title($title);
        }

        $key                = self::key();
        self::$data[ $key ] = $value;

        if ($uniue === true) {
            $collection[$name];
        }

        return self::$data[ $key ];
    }

    /*
     * Print informations
     */
    public static function print($echo = false)
    {
        if ($echo === true) {
            if (!empty(self::$data)) {
                echo wp_kses_post(join(PHP_EOL, self::$data));
            }
        } else {
            if (!empty(self::$data)) {
                return wp_kses_post(join(PHP_EOL, self::$data));
            }

            return null;
        }
    }

    /*
     * Write log file
     */
    public static function write($path, $filename = 'cf_geoplugin_debug.log')
    {
        if (!self::$data || !path_is_absolute($path) || wp_is_stream($path)
            || wp_basename($filename) !== $filename || !preg_match('/^[a-z0-9._-]+\.log$/iD', $filename)) {
            return false;
        }

        // Require an existing local directory and keep generated logs out of the distributable plugin.
        $directory = realpath($path);
        $plugin = realpath(CFGP_ROOT);
        if (!$directory || !$plugin || !is_dir($directory)
            || stripos(trailingslashit(wp_normalize_path($directory)), trailingslashit(wp_normalize_path($plugin))) === 0) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        global $wp_filesystem;
        if (!WP_Filesystem(false, $directory) || !$wp_filesystem->is_writable($directory)) {
            return false;
        }

        $target = trailingslashit($directory) . $filename;
        if (is_link($target)) {
            return false;
        }
        $line = str_repeat('=', 69);
        $log = implode(PHP_EOL, [$line, __('Geo Controller Debug', 'cf-geoplugin') . ' - ' . gmdate('c'), $line]);
        $log .= PHP_EOL . wp_strip_all_tags(implode(PHP_EOL, self::$data)) . PHP_EOL;
        return $wp_filesystem->put_contents($target, $log, 0600) ? $target : false;
    }


    /*
     * Write log file
     */
    private static function title($title)
    {
        self::$data[self::key()] = '+=====================================================================';
        self::$data[self::key()] = '| ' . $title;
        self::$data[self::key()] = '+=====================================================================';
    }

    /*
     * PRIVATE: Generate key
     */
    private static function key()
    {
        static $i = -1;
        ++$i;

        return $i;
    }
}
endif;
