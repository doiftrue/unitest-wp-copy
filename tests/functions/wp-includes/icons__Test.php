<?php

class icons__Test extends \PHPUnit\Framework\TestCase {

	public function test__wp_is_valid_icon_name(): void {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "Icon name validation unavailable on WP $wp_ver" );
		}

		$this->assertTrue( wp_is_valid_icon_name( 'my-plugin/arrow_left' ) );
		foreach ( [ 'plus', 'core/Plus', 'core/-plus', 'core/a/b', null ] as $name ) {
			$this->assertFalse( wp_is_valid_icon_name( $name ) );
		}
	}
}
