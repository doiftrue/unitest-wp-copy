<?php

// ------------------auto-generated---------------------

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'is_utf8_charset' ) ) :
	function is_utf8_charset( $blog_charset = null ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		return _is_utf8_charset( $blog_charset ?? get_option( 'blog_charset' ) );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_is_serving_rest_request' ) ) :
	function wp_is_serving_rest_request() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_unique_prefixed_id' ) ) :
	function wp_unique_prefixed_id( $prefix = '' ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $id_counters = array();
	
		if ( ! is_string( $prefix ) ) {
			wp_trigger_error(
				__FUNCTION__,
				sprintf( 'The prefix must be a string. "%s" data type given.', gettype( $prefix ) )
			);
			$prefix = '';
		}
	
		if ( ! isset( $id_counters[ $prefix ] ) ) {
			$id_counters[ $prefix ] = 0;
		}
	
		$id = ++$id_counters[ $prefix ];
	
		return $prefix . (string) $id;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_trigger_error' ) ) :
	function wp_trigger_error( $function_name, $message, $error_level = E_USER_NOTICE ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		/**
		 * Always fires when the given function triggers a user-level error/warning/notice/deprecation message.
		 *
		 * Can be used to attach custom error handlers even if WP_DEBUG is not truthy.
		 *
		 * @since 7.0.0
		 *
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		do_action( 'wp_trigger_error_always_run', $function_name, $message, $error_level );
	
		/**
		 * Filters whether to trigger an error.
		 *
		 * @since 7.0.0
		 *
		 * @param bool   $trigger       Whether to trigger the error. Default true.
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		if ( ! apply_filters( 'wp_trigger_error_trigger_error', true, $function_name, $message, $error_level ) ) {
			return;
		}
	
		// Bail out if WP_DEBUG is not turned on.
		if ( ! WP_DEBUG ) {
			return;
		}
	
		/**
		 * Fires when the given function triggers a user-level error/warning/notice/deprecation message.
		 *
		 * Can be used for debug backtracking.
		 *
		 * @since 6.4.0
		 *
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		do_action( 'wp_trigger_error_run', $function_name, $message, $error_level );
	
		if ( ! empty( $function_name ) ) {
			$message = sprintf( '%s(): %s', $function_name, $message );
		}
	
		$message = wp_kses(
			$message,
			array(
				'a'      => array( 'href' => true ),
				'br'     => array(),
				'code'   => array(),
				'em'     => array(),
				'strong' => array(),
			),
			array( 'http', 'https' )
		);
	
		if ( E_USER_ERROR === $error_level ) {
			throw new WP_Exception( $message );
		}
	
		trigger_error( $message, $error_level );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_timezone_string' ) ) :
	function wp_timezone_string() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		$timezone_string = get_option( 'timezone_string' );
	
		if ( $timezone_string ) {
			return $timezone_string;
		}
	
		$offset  = (float) get_option( 'gmt_offset' );
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );
	
		$sign      = ( $offset < 0 ) ? '-' : '+';
		$abs_hour  = abs( $hours );
		$abs_mins  = abs( $minutes * 60 );
		$tz_offset = sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );
	
		return $tz_offset;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'current_datetime' ) ) :
	function current_datetime() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		return new DateTimeImmutable( 'now', wp_timezone() );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'is_php_version_compatible' ) ) :
	function is_php_version_compatible( $required ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		return empty( $required ) || version_compare( PHP_VERSION, $required, '>=' );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'is_wp_version_compatible' ) ) :
	function is_wp_version_compatible( $required ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		if (
			defined( 'WP_RUN_CORE_TESTS' )
			&& WP_RUN_CORE_TESTS
			&& isset( $GLOBALS['_wp_tests_wp_version'] )
		) {
			$wp_version = $GLOBALS['_wp_tests_wp_version'];
		} else {
			$wp_version = wp_get_wp_version();
		}
	
		// Strip off any -alpha, -RC, -beta, -src suffixes.
		list( $version ) = explode( '-', $wp_version );
	
		if ( is_string( $required ) ) {
			$trimmed = trim( $required );
	
			if ( substr_count( $trimmed, '.' ) > 1 && str_ends_with( $trimmed, '.0' ) ) {
				$required = substr( $trimmed, 0, -2 );
			}
		}
	
		return empty( $required ) || version_compare( $version, $required, '>=' );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_unique_id' ) ) :
	function wp_unique_id( $prefix = '' ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $id_counter = 0;
		return $prefix . (string) ++$id_counter;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_generate_uuid4' ) ) :
	function wp_generate_uuid4() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $backup_randomizer = false;
		$randomizer               = function_exists( 'wp_rand' ) ? 'wp_rand' : $backup_randomizer;
	
		if ( false === $randomizer ) {
			try {
				random_int( 0, 15705 );
				$backup_randomizer = 'random_int';
			} catch ( Exception $e ) {
				$backup_randomizer = 'mt_rand';
			}
			$randomizer = $backup_randomizer;
		}
	
		/** @var lowercase-string&non-falsy-string $uuid The %x conversion only produces lowercase hex digits. */
		$uuid = sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0x0fff ) | 0x4000,
			$randomizer( 0, 0x3fff ) | 0x8000,
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff )
		);
	
		return $uuid;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_suspend_cache_addition' ) ) :
	function wp_suspend_cache_addition( $suspend = null ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $_suspend = false;
	
		if ( is_bool( $suspend ) ) {
			$_suspend = $suspend;
		}
	
		return $_suspend;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'wp_timezone_override_offset' ) ) :
	function wp_timezone_override_offset() {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		$timezone_string = get_option( 'timezone_string' );
		if ( ! $timezone_string ) {
			return false;
		}
	
		$timezone_object = timezone_open( $timezone_string );
		$datetime_object = date_create();
		if ( false === $timezone_object || false === $datetime_object ) {
			return false;
		}
	
		return round( timezone_offset_get( $timezone_object, $datetime_object ) / HOUR_IN_SECONDS, 2 );
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'force_ssl_admin' ) ) :
	function force_ssl_admin( $force = null ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		static $forced = false;
	
		if ( ! is_null( $force ) ) {
			$old_forced = $forced;
			$forced     = (bool) $force;
			return $old_forced;
		}
	
		return $forced;
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( '_deprecated_function' ) ) :
	function _deprecated_function( $function_name, $version, $replacement = '' ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
	
		/**
		 * Fires when a deprecated function is called.
		 *
		 * @since 2.5.0
		 *
		 * @param string $function_name The function that was called.
		 * @param string $replacement   The function that should have been called.
		 * @param string $version       The version of WordPress that deprecated the function.
		 */
		do_action( 'deprecated_function_run', $function_name, $replacement, $version );
	
		/**
		 * Filters whether to trigger an error for deprecated functions.
		 *
		 * @since 2.5.0
		 *
		 * @param bool $trigger Whether to trigger the error for deprecated functions. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_function_trigger_error', true ) ) {
			if ( function_exists( '__' ) ) {
				if ( $replacement ) {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number, 3: Alternative function name. */
						__( 'Function %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
						$function_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number. */
						__( 'Function %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
						$function_name,
						$version
					);
				}
			} else {
				if ( $replacement ) {
					$message = sprintf(
						'Function %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
						$function_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						'Function %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.',
						$function_name,
						$version
					);
				}
			}
	
			wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}
endif;

// wp-includes/functions.php (WP 7.2)
if( ! function_exists( 'current_time' ) ) :
	function current_time( $type, $gmt = false ) {
		if ( \Unitest_WP_Copy\WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return \Unitest_WP_Copy\WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}
	
		// Don't use non-GMT timestamp, unless you know the difference and really need to.
		if ( 'timestamp' === $type || 'U' === $type ) {
			return $gmt ? time() : time() + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		}
	
		if ( 'mysql' === $type ) {
			$type = 'Y-m-d H:i:s';
		}
	
		$timezone = $gmt ? new DateTimeZone( 'UTC' ) : wp_timezone();
		$datetime = new DateTime( 'now', $timezone );
	
		return $datetime->format( $type );
	}
endif;

