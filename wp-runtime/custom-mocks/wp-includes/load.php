<?php
/**
 * Runtime-adapted WordPress bootstrap functions from wp-includes/load.php.
 */

use Unitest_WP_Copy\WP_Mock_Utils;

/**
 * Use the in-memory current site instead of querying the network tables.
 */
if ( ! function_exists( 'get_current_network_id' ) ) :
	function get_current_network_id() {
		if ( WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}

		return is_multisite() ? absint( get_current_site()->id ?? 1 ) : 1;
	}
endif;

/**
 * No-op replacement for the WordPress early translation bootstrap.
 *
 * The isolated runtime uses source-string translation fallbacks and therefore
 * does not need to load translation files before diagnostic messages.
 */
if ( ! function_exists( 'wp_load_translations_early' ) ) :
	function wp_load_translations_early() {
		// Intentionally left empty.
	}
endif;
