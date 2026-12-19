<?php

use Unitest_WP_Copy\WP_Mock_Utils;

/**
 * Preserve core's subtype filter without looking up persisted objects.
 */
if ( ! function_exists( 'get_object_subtype' ) ) :
	function get_object_subtype( $object_type, $object_id ) {
		if ( WP_Mock_Utils::has_handler( __FUNCTION__ ) ) {
			return WP_Mock_Utils::call( __FUNCTION__, func_get_args() );
		}

		return apply_filters( "get_object_subtype_{$object_type}", '', (int) $object_id );
	}
endif;
