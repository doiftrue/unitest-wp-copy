<?php

// ------------------auto-generated---------------------

// wp-includes/icons.php (WP 7.2)
if( ! function_exists( 'wp_is_valid_icon_name' ) ) :
	function wp_is_valid_icon_name( $icon_name ) {
		return is_string( $icon_name )
			&& preg_match( '#^[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?/[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?$#D', $icon_name );
	}
endif;

