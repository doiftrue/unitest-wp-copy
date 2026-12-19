<?php

// ------------------auto-generated---------------------

// wp-includes/update.php (WP 7.2)
if( ! function_exists( 'wp_get_translation_update_id' ) ) :
	function wp_get_translation_update_id( $update ) {
		$update = (object) $update;
	
		return md5(
			wp_json_encode(
				array(
					'type'     => $update->type ?? '',
					'slug'     => $update->slug ?? '',
					'language' => $update->language ?? '',
					'version'  => $update->version ?? '',
				)
			)
		);
	}
endif;

