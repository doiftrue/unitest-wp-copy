<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class abilities_api__mockable__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	private function require_abilities_api(): void {
		if ( $wp_ver = wp_version_compare( '< 6.9.0' ) ) {
			$this->markTestSkipped( "Abilities API unavailable on WP $wp_ver" );
		}
	}

	public function test__wp_get_abilities__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_get_abilities' )->once()->andReturn( [] );
		$this->assertSame( [], wp_get_abilities() );
	}

	public function test__wp_has_ability__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_has_ability' )->once()->with( 'unitest/run' )->andReturn( true );
		$this->assertTrue( wp_has_ability( 'unitest/run' ) );
	}

	public function test__wp_get_ability__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_get_ability' )->once()->with( 'unitest/run' )->andReturn( null );
		$this->assertNull( wp_get_ability( 'unitest/run' ) );
	}

	public function test__wp_has_ability_category__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_has_ability_category' )->once()->with( 'unitest' )->andReturn( true );
		$this->assertTrue( wp_has_ability_category( 'unitest' ) );
	}

	public function test__wp_get_ability_category__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_get_ability_category' )->once()->with( 'unitest' )->andReturn( null );
		$this->assertNull( wp_get_ability_category( 'unitest' ) );
	}

	public function test__wp_get_ability_categories__mockable_handler(): void {
		$this->require_abilities_api();
		\WP_Mock::userFunction( 'wp_get_ability_categories' )->once()->andReturn( [] );
		$this->assertSame( [], wp_get_ability_categories() );
	}
}
