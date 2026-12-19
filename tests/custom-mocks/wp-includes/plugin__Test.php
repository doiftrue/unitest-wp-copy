<?php

use Unitest_WP_Copy\WP_Options;

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class plugin__custom_mocks__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
		WP_Options::save_state();
	}

	protected function tearDown(): void {
		WP_Options::restore_state();
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__register_uninstall_hook(): void {
		$file = WP_PLUGIN_DIR . '/demo/main.php';
		WP_Options::set( 'uninstall_plugins', [ 'other.php' => '__return_null' ] );
		register_uninstall_hook( $file, '__return_true' );
		$this->assertSame( '__return_true', get_option( 'uninstall_plugins' )['demo/main.php'] );
		register_uninstall_hook( $file, '__return_false' );
		$expected = [ 'other.php' => '__return_null', 'demo/main.php' => '__return_false' ];
		$this->assertSame( $expected, get_option( 'uninstall_plugins' ) );

		$suppress = static fn() => false;
		add_filter( 'doing_it_wrong_trigger_error', $suppress );
		try {
			$before = did_action( 'doing_it_wrong_run' );
			register_uninstall_hook( $file, [ $this, 'uninstall' ] );
			$this->assertSame( $before + 1, did_action( 'doing_it_wrong_run' ) );
			$this->assertSame( $expected, get_option( 'uninstall_plugins' ) );
		} finally {
			remove_filter( 'doing_it_wrong_trigger_error', $suppress );
		}
	}

	public function test__register_uninstall_hook__mockable_handler(): void {
		$file = WP_PLUGIN_DIR . '/demo/main.php';
		$before = get_option( 'uninstall_plugins' );
		\WP_Mock::userFunction( 'register_uninstall_hook' )->once()->with( $file, '__return_true' );
		register_uninstall_hook( $file, '__return_true' );
		$this->assertSame( $before, get_option( 'uninstall_plugins' ) );
	}
}
