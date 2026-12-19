<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class load__custom_mocks__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__get_current_network_id(): void {
		$this->assertSame( 1, get_current_network_id() );

		\WP_Mock::userFunction( 'is_multisite' )->andReturn( true );
		\WP_Mock::userFunction( 'get_current_site' )->andReturn( null, (object) [ 'id' => '42' ] );
		$this->assertSame( 1, get_current_network_id() );
		$this->assertSame( 42, get_current_network_id() );
	}

	public function test__get_current_network_id__mockable_handler(): void {
		\WP_Mock::userFunction( 'get_current_network_id' )->andReturn( 88 );
		$this->assertSame( 88, get_current_network_id() );
	}

	public function test__wp_load_translations_early() {
		$this->assertNull( wp_load_translations_early() );
	}
}
