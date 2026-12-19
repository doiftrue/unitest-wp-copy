<?php

class update__Test extends \PHPUnit\Framework\TestCase {

	public function test__wp_get_translation_update_id(): void {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "Translation update IDs unavailable on WP $wp_ver" );
		}

		$update = [ 'slug' => 'demo', 'type' => 'plugin', 'version' => '1.0', 'language' => 'de_DE' ];
		$id = wp_get_translation_update_id( $update );
		$this->assertSame( $id, wp_get_translation_update_id( (object) array_reverse( $update ) ) );
		$update['language'] = 'fr_FR';
		$this->assertNotSame( $id, wp_get_translation_update_id( $update ) );
	}
}
