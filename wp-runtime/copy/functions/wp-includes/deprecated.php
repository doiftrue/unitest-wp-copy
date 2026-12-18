<?php

// ------------------auto-generated---------------------

// wp-includes/deprecated.php (WP 7.2)
if( ! function_exists( '_print_scripts' ) ) :
	function _print_scripts(): void {
		global $wp_scripts;
	
		_deprecated_function( __FUNCTION__, '7.2.0' );
	
		if ( ! empty( $wp_scripts->print_html ) ) {
			echo $wp_scripts->print_html;
		}
	}
endif;

// wp-includes/deprecated.php (WP 7.2)
if( ! function_exists( '_truncate_post_slug' ) ) :
	function _truncate_post_slug( $slug, $length = 200 ) {
		_deprecated_function( __FUNCTION__, '7.2.0', 'wp_truncate_slug()' );
	
		return wp_truncate_slug( $slug, $length );
	}
endif;

// wp-includes/deprecated.php (WP 7.2)
if( ! function_exists( 'addslashes_gpc' ) ) :
	function addslashes_gpc( $gpc ) {
		_deprecated_function( __FUNCTION__, '7.0.0', 'wp_slash()' );
		return wp_slash( $gpc );
	}
endif;

// wp-includes/deprecated.php (WP 7.2)
if( ! function_exists( 'wp_kses_html_error' ) ) :
	function wp_kses_html_error( $attr ) {
		_deprecated_function( __FUNCTION__, '7.2.0' );
	
		return preg_replace( '/^("[^"]*("|$)|\'[^\']*(\'|$)|\S)*\s*/', '', $attr );
	}
endif;

// wp-includes/deprecated.php (WP 7.2)
if( ! function_exists( 'wp_sanitize_script_attributes' ) ) :
	function wp_sanitize_script_attributes( $attributes ) {
		_deprecated_function( __FUNCTION__, '7.0.0', 'wp_get_script_tag() or wp_get_inline_script_tag()' );
	
		$attributes_string = '';
		foreach ( $attributes as $attribute_name => $attribute_value ) {
			if ( is_bool( $attribute_value ) ) {
				if ( $attribute_value ) {
					$attributes_string .= ' ' . esc_attr( $attribute_name );
				}
			} else {
				$attributes_string .= sprintf( ' %1$s="%2$s"', esc_attr( $attribute_name ), esc_attr( $attribute_value ) );
			}
		}
		return $attributes_string;
	}
endif;

