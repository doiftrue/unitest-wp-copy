<?php

// ------------------auto-generated---------------------

// wp-includes/media.php (WP 7.2)
if( ! function_exists( 'wp_is_cross_origin_isolated_request' ) ) :
	function wp_is_cross_origin_isolated_request(): bool {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		global $_wp_cross_origin_isolated;
	
		return true === $_wp_cross_origin_isolated;
	}
endif;

// wp-includes/media.php (WP 7.2)
if( ! function_exists( 'wp_get_chromium_major_version' ) ) :
	function wp_get_chromium_major_version(): ?int {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return null;
		}
		if ( preg_match( '#Chrome/(\d+)#', $_SERVER['HTTP_USER_AGENT'], $matches ) ) {
			return (int) $matches[1];
		}
		return null;
	}
endif;

// wp-includes/media.php (WP 7.2)
if( ! function_exists( 'wp_high_priority_element_flag' ) ) :
	function wp_high_priority_element_flag( $value = null ): bool {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $high_priority_element = true;
	
		if ( is_bool( $value ) ) {
			$high_priority_element = $value;
		}
	
		return $high_priority_element;
	}
endif;

// wp-includes/media.php (WP 7.2)
if( ! function_exists( 'wp_get_additional_image_sizes' ) ) :
	function wp_get_additional_image_sizes() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		global $_wp_additional_image_sizes;
	
		if ( ! $_wp_additional_image_sizes ) {
			$_wp_additional_image_sizes = array();
		}
	
		return $_wp_additional_image_sizes;
	}
endif;

