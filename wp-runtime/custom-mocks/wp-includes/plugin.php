<?php

use Unitest_WP_Copy\WP_Mock_Utils;
use Unitest_WP_Copy\WP_Options;

if ( ! function_exists( 'register_uninstall_hook' ) ) :
	function register_uninstall_hook( $file, $callback ) {
		if ( WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}

		if ( is_array( $callback ) && is_object( $callback[0] ) ) {
			_doing_it_wrong( __FUNCTION__, __( 'Only a static class method or function can be used in an uninstall hook.' ), '3.1.0' );
			return;
		}

		$plugins = (array) get_option( 'uninstall_plugins' );
		$plugins[ plugin_basename( $file ) ] = $callback;
		WP_Options::set( 'uninstall_plugins', $plugins );
	}
endif;
