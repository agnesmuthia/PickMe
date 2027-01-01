<?php
/**
 * Plugin Name:       Pickme Core
 * Description:       Data produk, tautan afiliasi, pencatatan klik, kalkulator komisi, alat menulis artikel, pemantau SEO, dan alat menumbuhkan pengunjung untuk PickMe.
 * Version:           1.2.1
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            PickMe
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pickme-core
 */

declare(strict_types=1);

namespace PickMe\Core;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.2.1';
const FILE    = __FILE__;
const DIR     = __DIR__;

spl_autoload_register(
	static function ( string $name ): void {
		if ( ! str_starts_with( $name, __NAMESPACE__ . '\\' ) ) {
			return;
		}
		$path = DIR . '/src/' . str_replace( '\\', '/', substr( $name, strlen( __NAMESPACE__ ) + 1 ) ) . '.php';
		if ( is_file( $path ) ) {
			require $path;
		}
	}
);

require DIR . '/src/api.php';

register_activation_hook( __FILE__, Plugin::activate( ... ) );
register_deactivation_hook( __FILE__, Plugin::deactivate( ... ) );
add_action( 'plugins_loaded', Plugin::boot( ... ) );
