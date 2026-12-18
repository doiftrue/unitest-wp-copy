<?php

// ------------------auto-generated---------------------

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'wp_is_development_mode' ) ) :
	function wp_is_development_mode( $mode ) {
		$current_mode = wp_get_development_mode();
		if ( empty( $current_mode ) ) {
			return false;
		}
	
		// Return true if the current mode encompasses all modes.
		if ( 'all' === $current_mode ) {
			return true;
		}
	
		// Return true if the current mode is the given mode.
		return $mode === $current_mode;
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'wp_is_json_media_type' ) ) :
	function wp_is_json_media_type( $media_type ) {
		static $cache = array();
	
		if ( ! isset( $cache[ $media_type ] ) ) {
			$cache[ $media_type ] = (bool) preg_match( '/(^|\s|,)application\/([\w!#\$&\-\^\.\+]+\+)?json(\+oembed)?($|\s|;|,)/i', $media_type );
		}
	
		return $cache[ $media_type ];
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'wp_is_ini_value_changeable' ) ) :
	function wp_is_ini_value_changeable( $setting ) {
		static $ini_all;
	
		if ( ! isset( $ini_all ) ) {
			$ini_all = false;
			// Sometimes `ini_get_all()` is disabled via the `disable_functions` option for "security purposes".
			if ( function_exists( 'ini_get_all' ) ) {
				$ini_all = ini_get_all();
			}
		}
	
		if ( isset( $ini_all[ $setting ]['access'] )
			&& ( INI_ALL === $ini_all[ $setting ]['access'] || INI_USER === $ini_all[ $setting ]['access'] )
		) {
			return true;
		}
	
		// If we were unable to retrieve the details, fail gracefully to assume it's changeable.
		if ( ! is_array( $ini_all ) ) {
			return true;
		}
	
		return false;
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'absint' ) ) :
	function absint( $maybeint ): int {
		if ( is_float( $maybeint ) ) {
			if ( ! is_finite( $maybeint ) ) {
				// Casting `NAN` or `INF` to int has produced `0` since PHP 7.0.
				return 0;
			}
	
			if ( $maybeint <= (float) PHP_INT_MIN || $maybeint >= (float) PHP_INT_MAX ) {
				// Casting a float beyond the integer range is unreliable and warns as of PHP 8.5.
				return PHP_INT_MAX;
			}
		}
	
		/*
		 * Casting from an unknown type is the entire contract of this function, so this conversion is
		 * deliberate: arrays, objects, and resources are converted exactly as PHP has always converted
		 * them here, and narrowing the type first would change long-standing behavior. PHPStan flags
		 * such casts for good reason, but that reasoning does not apply here; if the rule level is
		 * ever raised to 9, the resulting `cast.int` error will need to be ignored or baselined.
		 */
		$maybeint = (int) $maybeint;
	
		if ( PHP_INT_MIN === $maybeint ) {
			// `abs( PHP_INT_MIN )` overflows to a float, as `PHP_INT_MAX` is one less than `-PHP_INT_MIN`.
			return PHP_INT_MAX;
		}
	
		return abs( $maybeint );
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'wp_convert_hr_to_bytes' ) ) :
	function wp_convert_hr_to_bytes( $value ) {
		$value = strtolower( trim( $value ) );
		$bytes = (int) $value;
	
		if ( str_contains( $value, 'g' ) ) {
			$bytes *= GB_IN_BYTES;
		} elseif ( str_contains( $value, 'm' ) ) {
			$bytes *= MB_IN_BYTES;
		} elseif ( str_contains( $value, 'k' ) ) {
			$bytes *= KB_IN_BYTES;
		}
	
		// Deal with large (float) values which run into the maximum integer size.
		return min( $bytes, PHP_INT_MAX );
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'is_wp_error' ) ) :
	function is_wp_error( $thing ) {
		$is_wp_error = ( $thing instanceof WP_Error );
	
		if ( $is_wp_error ) {
			/**
			 * Fires when `is_wp_error()` is called and its parameter is an instance of WP_Error.
			 *
			 * @since 5.6.0
			 *
			 * @param WP_Error $thing The error object passed to `is_wp_error()`.
			 */
			do_action( 'is_wp_error_instance', $thing );
		}
	
		return $is_wp_error;
	}
endif;

// wp-includes/load.php (WP 7.2)
if( ! function_exists( 'timer_start' ) ) :
	function timer_start() {
		global $timestart;
	
		$timestart = microtime( true );
	
		return true;
	}
endif;

