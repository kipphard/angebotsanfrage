<?php
/**
 * Plugin Name:       Kipphard Request a Quote for WooCommerce
 * Plugin URI:        https://kipphard.com/products/angebotsanfrage
 * Description:       Lets B2B and wholesale customers add products to a quote list and submit a request — without exposing prices. Honest scope, clean UX.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            André Kipphard
 * Author URI:        https://kipphard.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kipphard-request-a-quote
 * Domain Path:       /languages
 *
 * @package Kipphard\Angebotsanfrage
 */

defined( 'ABSPATH' ) || exit;

define( 'KIPPHARD_REQUEST_A_QUOTE_VERSION', '0.4.0' );
define( 'KIPPHARD_REQUEST_A_QUOTE_FILE', __FILE__ );
define( 'KIPPHARD_REQUEST_A_QUOTE_DIR', plugin_dir_path( __FILE__ ) );
define( 'KIPPHARD_REQUEST_A_QUOTE_URL', plugin_dir_url( __FILE__ ) );
define( 'KIPPHARD_REQUEST_A_QUOTE_SLUG', 'kipphard-request-a-quote' );

/**
 * Minimaler PSR-4-Autoloader für den Kipphard\Angebotsanfrage\-Namespace.
 * Kipphard\Angebotsanfrage\Foo_Bar → includes/class-foo-bar.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Kipphard\\Angebotsanfrage\\';
		if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $relative ) ) . '.php';
		$path     = KIPPHARD_REQUEST_A_QUOTE_DIR . 'includes/' . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

// Shared design system (kip-ui). Injected into the build at /shared by build-zip;
// guarded so the plugin still runs unstyled if it's absent.
$kipphard_request_a_quote_shared_autoload = KIPPHARD_REQUEST_A_QUOTE_DIR . 'shared/autoload.php';
if ( is_readable( $kipphard_request_a_quote_shared_autoload ) ) {
	require_once $kipphard_request_a_quote_shared_autoload;
}

register_activation_hook( __FILE__, array( '\Kipphard\Angebotsanfrage\Plugin', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\Kipphard\Angebotsanfrage\Plugin::instance()->boot();
	}
);
