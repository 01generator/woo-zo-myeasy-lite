<?php
/**
 * Plugin Name:       MyEasy Lite
 * Plugin URI:        https://github.com/01generator/woo-zo-myeasy-lite
 * Description:       Create, print, and manually track Easy Mail vouchers from WooCommerce orders.
 * Version:           0.1.3
 * Author:            01generator
 * Author URI:        https://01generator.com
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.txt
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Text Domain:       woo-zo-myeasy-lite
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('Woo_Zo_Myeasy_Lite_VERSION', '0.1.3');
define('Woo_Zo_Myeasy_Lite_SLUG', 'woo-zo-myeasy-lite');
define('Woo_Zo_Myeasy_Lite_FILE', __FILE__);
define('Woo_Zo_Myeasy_Lite_PATH', plugin_dir_path(__FILE__));
define('Woo_Zo_Myeasy_Lite_URL', plugin_dir_url(__FILE__));
define('Woo_Zo_Myeasy_Lite_PRO_URL_EN', 'https://01generator.com/wordpress-plugins/woocommerce-plugins/greek-woocommerce-plugins/courier-integration-woocommerce/myeasy-pro-for-woocommerce');
define('Woo_Zo_Myeasy_Lite_PRO_URL_EL', 'https://01generator.com/el/wordpress-plugins/woocommerce-plugins/greek-woocommerce-plugins/courier-integration-woocommerce/myeasy-pro-sindesi-easy-mail-woocommerce');

$woo_zo_myeasy_lite_autoload = Woo_Zo_Myeasy_Lite_PATH . 'vendor/autoload.php';
if (file_exists($woo_zo_myeasy_lite_autoload)) {
    require_once $woo_zo_myeasy_lite_autoload;
}

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 */
add_action('before_woocommerce_init', function () {
    if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            Woo_Zo_Myeasy_Lite_FILE,
            true
        );
    }
});

/**
 * Return the localized public product URL for MyEasy Pro.
 *
 * @return string
 */
function woo_zo_myeasy_lite_get_pro_url()
{
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();

    return strpos($locale, 'el') === 0
        ? Woo_Zo_Myeasy_Lite_PRO_URL_EL
        : Woo_Zo_Myeasy_Lite_PRO_URL_EN;
}

require_once Woo_Zo_Myeasy_Lite_PATH . 'includes/class-woo-zo-myeasy-lite-activator.php';
require_once Woo_Zo_Myeasy_Lite_PATH . 'includes/class-woo-zo-myeasy-lite-deactivator.php';
require_once Woo_Zo_Myeasy_Lite_PATH . 'includes/class-woo-zo-myeasy-lite.php';

register_activation_hook(__FILE__, array('Woo_Zo_Myeasy_Lite_Activator', 'activate'));
register_deactivation_hook(__FILE__, array('Woo_Zo_Myeasy_Lite_Deactivator', 'deactivate'));

/**
 * Bootstrap the MyEasy Lite plugin instance.
 *
 * @return void
 */
function run_woo_zo_myeasy_lite()
{
    $plugin = new Woo_Zo_Myeasy_Lite();
    $plugin->run();
}

run_woo_zo_myeasy_lite();
