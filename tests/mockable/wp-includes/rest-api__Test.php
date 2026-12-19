<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class rest_api__mockable__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__rest_handle_doing_it_wrong__mockable_handler(): void {
		\WP_Mock::userFunction( 'rest_handle_doing_it_wrong' )->once()->with( 'demo', 'Wrong usage', '1.0' );
		$this->assertNull( rest_handle_doing_it_wrong( 'demo', 'Wrong usage', '1.0' ) );
	}

	public function test__rest_handle_deprecated_function__mockable_handler(): void {
		\WP_Mock::userFunction( 'rest_handle_deprecated_function' )->once()->with( 'old_fn', 'new_fn', '1.0' );
		$this->assertNull( rest_handle_deprecated_function( 'old_fn', 'new_fn', '1.0' ) );
	}

	public function test__rest_handle_deprecated_argument__mockable_handler(): void {
		\WP_Mock::userFunction( 'rest_handle_deprecated_argument' )->once()->with( 'demo', 'Old argument', '1.0' );
		$this->assertNull( rest_handle_deprecated_argument( 'demo', 'Old argument', '1.0' ) );
	}
}
