<?php

// Needed only for mock tests: loads 10up/wp_mock classes.
require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class media__mockable__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
		$GLOBALS['_wp_additional_image_sizes'] = [];
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		$GLOBALS['_wp_additional_image_sizes'] = [];
		parent::tearDown();
	}

	public function test__wp_is_cross_origin_isolated_request(): void {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "Cross-origin isolation unavailable on WP $wp_ver" );
		}

		$key = '_wp_cross_origin_isolated';
		$exists = array_key_exists( $key, $GLOBALS );
		$previous = $GLOBALS[ $key ] ?? null;
		try {
			unset( $GLOBALS[ $key ] );
			$this->assertFalse( wp_is_cross_origin_isolated_request() );
			$GLOBALS[ $key ] = true;
			$this->assertTrue( wp_is_cross_origin_isolated_request() );
		} finally {
			if ( $exists ) {
				$GLOBALS[ $key ] = $previous;
			} else {
				unset( $GLOBALS[ $key ] );
			}
		}
	}

	public function test__wp_is_cross_origin_isolated_request__mockable_handler(): void {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "Cross-origin isolation unavailable on WP $wp_ver" );
		}

		\WP_Mock::userFunction( 'wp_is_cross_origin_isolated_request' )->once()->andReturn( true );
		$this->assertTrue( wp_is_cross_origin_isolated_request() );
	}

	public function test__wp_get_additional_image_sizes() {
		$this->assertSame( [], wp_get_additional_image_sizes() );
		$GLOBALS['_wp_additional_image_sizes']['card'] = [ 'width' => 320 ];
		$this->assertSame( [ 'card' => [ 'width' => 320 ] ], wp_get_additional_image_sizes() );
	}

	public function test__wp_get_additional_image_sizes__mockable_handler() {
		\WP_Mock::userFunction( 'wp_get_additional_image_sizes', [ 'return' => [ 'mocked' => [ 'width' => 10 ] ] ] );
		$this->assertSame( [ 'mocked' => [ 'width' => 10 ] ], wp_get_additional_image_sizes() );
	}

	public function test__wp_high_priority_element_flag__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_high_priority_element_flag' )->once()->andReturn( false );
		$this->assertFalse( wp_high_priority_element_flag() );
	}

	public function test__wp_get_chromium_major_version(): void {
		if ( $wp_ver = wp_version_compare( '< 7.1.0' ) ) {
			$this->markTestSkipped( "Chromium detection unavailable on WP $wp_ver" );
		}

		$server = $_SERVER;
		try {
			unset( $_SERVER['HTTP_USER_AGENT'] );
			$this->assertNull( wp_get_chromium_major_version() );
			$_SERVER['HTTP_USER_AGENT'] = 'Firefox/132.0';
			$this->assertNull( wp_get_chromium_major_version() );
			$_SERVER['HTTP_USER_AGENT'] = 'Chrome/132.0.1';
			$this->assertSame( 132, wp_get_chromium_major_version() );
		} finally {
			$_SERVER = $server;
		}
	}

	public function test__wp_get_chromium_major_version__mockable_handler(): void {
		if ( $wp_ver = wp_version_compare( '< 7.1.0' ) ) {
			$this->markTestSkipped( "Chromium detection unavailable on WP $wp_ver" );
		}

		\WP_Mock::userFunction( 'wp_get_chromium_major_version' )->once()->andReturn( 123 );
		$this->assertSame( 123, wp_get_chromium_major_version() );
	}
}
