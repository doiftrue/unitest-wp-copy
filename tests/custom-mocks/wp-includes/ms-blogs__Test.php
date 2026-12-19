<?php

// Needed only for mock tests: loads 10up/wp_mock classes.
require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class ms_blogs__custom_mocks__Test extends \PHPUnit\Framework\TestCase {

	private const BLOG_GLOBALS = [ 'blog_id', 'wpdb', 'table_prefix', 'current_blog_id', '_wp_switched_stack', 'switched' ];
	private array $previous_globals;

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();

		$this->previous_globals = array_intersect_key( $GLOBALS, array_flip( self::BLOG_GLOBALS ) );
		$GLOBALS['blog_id'] = 1;
		$GLOBALS['wpdb']    = new \Unitest_WP_Copy\wpdb__Runtime();
		unset( $GLOBALS['current_blog_id'], $GLOBALS['_wp_switched_stack'], $GLOBALS['switched'] );
	}

	protected function tearDown(): void {
		foreach ( self::BLOG_GLOBALS as $key ) {
			if ( array_key_exists( $key, $this->previous_globals ) ) {
				$GLOBALS[ $key ] = $this->previous_globals[ $key ];
			} else {
				unset( $GLOBALS[ $key ] );
			}
		}
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__switch_to_blog() {
		$result = switch_to_blog( 5 );

		$this->assertTrue( $result );
		$this->assertSame( 5, $GLOBALS['blog_id'] );
		$this->assertSame( 5, $GLOBALS['current_blog_id'] );
		$this->assertTrue( $GLOBALS['switched'] );
		$this->assertSame( [ 1 ], $GLOBALS['_wp_switched_stack'] );
	}

	public function test__switch_to_blog__mockable_handler() {
		\WP_Mock::userFunction( 'switch_to_blog', [ 'return' => false ] );

		$result = switch_to_blog( 5 );
		$this->assertFalse( $result );
		$this->assertSame( 1, $GLOBALS['blog_id'] );
		$this->assertArrayNotHasKey( 'current_blog_id', $GLOBALS );
	}

	public function test__restore_current_blog() {
		switch_to_blog( 5 );
		$result = restore_current_blog();

		$this->assertTrue( $result );
		$this->assertSame( 1, $GLOBALS['blog_id'] );
		$this->assertSame( 1, $GLOBALS['current_blog_id'] );
		$this->assertFalse( $GLOBALS['switched'] );
		$this->assertSame( [], $GLOBALS['_wp_switched_stack'] );
	}

	public function test__switch_updates_wpdb_prefix_without_changing_base_prefix(): void {
		switch_to_blog( 5 );

		$this->assertSame( 'wp_', $GLOBALS['wpdb']->base_prefix );
		$this->assertSame( 'wp_5_', $GLOBALS['wpdb']->prefix );
		$this->assertSame( 'wp_5_posts', $GLOBALS['wpdb']->posts );

		restore_current_blog();

		$this->assertSame( 'wp_', $GLOBALS['wpdb']->base_prefix );
		$this->assertSame( 'wp_', $GLOBALS['wpdb']->prefix );
		$this->assertSame( 'wp_posts', $GLOBALS['wpdb']->posts );
	}

}
