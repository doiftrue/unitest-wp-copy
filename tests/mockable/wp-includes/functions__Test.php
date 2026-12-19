<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class functions__mockable__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__wp_generate_uuid4(): void {
		$this->assertTrue( wp_is_uuid( wp_generate_uuid4(), 4 ) );
	}

	public function test__wp_generate_uuid4__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_generate_uuid4', [ 'return' => 'mocked-uuid' ] );
		$this->assertSame( 'mocked-uuid', wp_generate_uuid4() );
	}

	public function test__wp_unique_id(): void {
		$first = wp_unique_id( 'mockable-unique-' );
		$this->assertNotSame( $first, wp_unique_id( 'mockable-unique-' ) );
	}

	public function test__wp_unique_id__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_unique_id', [ 'return' => 'fixed-id' ] );
		$this->assertSame( 'fixed-id', wp_unique_id( 'prefix-' ) );
	}

	public function test__wp_unique_prefixed_id(): void {
		$first = wp_unique_prefixed_id( 'mockable-prefixed-' );
		$this->assertNotSame( $first, wp_unique_prefixed_id( 'mockable-prefixed-' ) );
	}

	public function test__wp_unique_prefixed_id__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_unique_prefixed_id', [ 'return' => 'fixed-prefixed-id' ] );
		$this->assertSame( 'fixed-prefixed-id', wp_unique_prefixed_id( 'prefix-' ) );
	}

	public function test__current_datetime__mockable_handler(): void {
		$datetime = new DateTimeImmutable( '2026-01-01 00:00:00', new DateTimeZone( 'UTC' ) );
		\WP_Mock::userFunction( 'current_datetime', [ 'return' => $datetime ] );
		$this->assertSame( $datetime, current_datetime() );
	}

	public function test__is_utf8_charset__mockable_handler(): void {
		if ( $wp_ver = wp_version_compare( '< 6.6.0' ) ) {
			$this->markTestSkipped( "is_utf8_charset() unavailable on WP $wp_ver" );
		}

		\WP_Mock::userFunction( 'is_utf8_charset' )->once()->with( 'UTF-8' )->andReturn( false );
		$this->assertFalse( is_utf8_charset( 'UTF-8' ) );
	}

	public function test__wp_timezone_string__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_timezone_string' )->once()->andReturn( 'Asia/Tokyo' );
		$this->assertSame( 'Asia/Tokyo', wp_timezone()->getName() );
	}

	public function test__wp_timezone_override_offset(): void {
		$this->assertSame( 0.0, wp_timezone_override_offset() );
	}

	public function test__wp_timezone_override_offset__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_timezone_override_offset' )->once()->andReturn( 4.5 );
		$this->assertSame( 4.5, wp_timezone_override_offset() );
	}

	public function test__wp_is_serving_rest_request(): void {
		$this->assertFalse( wp_is_serving_rest_request() );
	}

	public function test__wp_is_serving_rest_request__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_is_serving_rest_request' )->once()->andReturn( true );
		$this->assertTrue( wp_is_serving_rest_request() );
	}

	public function test__is_php_version_compatible(): void {
		$this->assertTrue( is_php_version_compatible( PHP_VERSION ) );
		$this->assertFalse( is_php_version_compatible( '999.0' ) );
	}

	public function test__is_php_version_compatible__mockable_handler(): void {
		\WP_Mock::userFunction( 'is_php_version_compatible' )->once()->with( '1.0' )->andReturn( false );
		$this->assertFalse( is_php_version_compatible( '1.0' ) );
	}

	public function test__is_wp_version_compatible(): void {
		$this->assertTrue( is_wp_version_compatible( '1.0' ) );
		$this->assertFalse( is_wp_version_compatible( '999.0' ) );
	}

	public function test__is_wp_version_compatible__mockable_handler(): void {
		\WP_Mock::userFunction( 'is_wp_version_compatible' )->once()->with( '1.0' )->andReturn( false );
		$this->assertFalse( is_wp_version_compatible( '1.0' ) );
	}

	public function test__wp_suspend_cache_addition(): void {
		$previous = wp_suspend_cache_addition();
		try {
			wp_suspend_cache_addition( true );
			$this->assertTrue( wp_suspend_cache_addition() );
			wp_suspend_cache_addition( false );
			$this->assertFalse( wp_suspend_cache_addition() );
		} finally {
			wp_suspend_cache_addition( $previous );
		}
	}

	public function test__wp_suspend_cache_addition__mockable_handler(): void {
		\WP_Mock::userFunction( 'wp_suspend_cache_addition' )->once()->andReturn( true );
		$this->assertTrue( wp_suspend_cache_addition() );
	}

	public function test__force_ssl_admin__mockable_handler(): void {
		\WP_Mock::userFunction( 'force_ssl_admin' )->once()->andReturn( false );
		$this->assertFalse( force_ssl_admin() );
	}

	public function test__current_time__mockable_handler(): void {
		\WP_Mock::userFunction( 'current_time' )->once()->with( 'timestamp', true )->andReturn( 123 );
		$this->assertSame( 123, current_time( 'timestamp', true ) );
	}

	public function test___deprecated_function(): void {
		$before = did_action( 'deprecated_function_run' );
		$suppress = static fn() => false;
		add_filter( 'deprecated_function_trigger_error', $suppress );
		try {
			_deprecated_function( 'old_fn', '1.0', 'new_fn' );
			$this->assertSame( $before + 1, did_action( 'deprecated_function_run' ) );
		} finally {
			remove_filter( 'deprecated_function_trigger_error', $suppress );
		}
	}

	public function test___deprecated_function__mockable_handler(): void {
		$before = did_action( 'deprecated_function_run' );
		\WP_Mock::userFunction( '_deprecated_function' )->once()->with( 'old_fn', '1.0', 'new_fn' );
		_deprecated_function( 'old_fn', '1.0', 'new_fn' );
		$this->assertSame( $before, did_action( 'deprecated_function_run' ) );
	}

	public function test__wp_trigger_error(): void {
		$before = did_action( 'wp_trigger_error_always_run' );
		set_error_handler( static fn() => true );
		try {
			$this->assertNull( wp_trigger_error( 'demo', 'message' ) );
			if ( wp_version_compare( '>= 7.0.0' ) ) {
				$this->assertSame( $before + 1, did_action( 'wp_trigger_error_always_run' ) );
			}
		} finally {
			restore_error_handler();
		}
	}

	public function test__wp_trigger_error__mockable_handler(): void {
		$before = did_action( 'wp_trigger_error_always_run' );
		\WP_Mock::userFunction( 'wp_trigger_error' )->once()->with( 'demo', 'message', E_USER_WARNING );
		wp_trigger_error( 'demo', 'message', E_USER_WARNING );
		$this->assertSame( $before, did_action( 'wp_trigger_error_always_run' ) );
	}
}
