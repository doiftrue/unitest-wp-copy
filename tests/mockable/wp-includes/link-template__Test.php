<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class link_template__mockable__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__get_home_url__mockable_handler(): void {
		$url = 'https://home.example/news';
		\WP_Mock::userFunction( 'get_home_url' )->once()->with( null, 'news', 'https' )->andReturn( $url );
		$this->assertSame( $url, home_url( 'news', 'https' ) );
	}

	public function test__get_site_url__mockable_handler(): void {
		$url = 'https://site.example/wp';
		\WP_Mock::userFunction( 'get_site_url' )->once()->with( null, 'wp', 'https' )->andReturn( $url );
		$this->assertSame( $url, site_url( 'wp', 'https' ) );
	}

	public function test__get_admin_url__mockable_handler(): void {
		$url = 'https://admin.example/edit.php';
		\WP_Mock::userFunction( 'get_admin_url' )->once()->with( null, 'edit.php', 'admin' )->andReturn( $url );
		$this->assertSame( $url, admin_url( 'edit.php' ) );
	}

	public function test__includes_url(): void {
		$this->assertStringContainsString( '/wp-includes/x.js', includes_url( 'x.js' ) );
	}

	public function test__includes_url__mockable_handler(): void {
		\WP_Mock::userFunction( 'includes_url', [ 'return' => 'https://mocked.test/includes/x.js' ] );
		$this->assertSame( 'https://mocked.test/includes/x.js', includes_url( 'x.js' ) );
	}

	public function test__content_url(): void {
		$this->assertStringContainsString( '/wp-content/a.css', content_url( 'a.css' ) );
	}

	public function test__content_url__mockable_handler(): void {
		\WP_Mock::userFunction( 'content_url', [ 'return' => 'https://mocked.test/content/a.css' ] );
		$this->assertSame( 'https://mocked.test/content/a.css', content_url( 'a.css' ) );
	}

	public function test__plugins_url(): void {
		$url = plugins_url( 'asset.js', '/path/to/wp/wp-content/plugins/my-plugin/main.php' );
		$this->assertStringContainsString( '/plugins/my-plugin/asset.js', $url );
	}

	public function test__plugins_url__mockable_handler(): void {
		\WP_Mock::userFunction( 'plugins_url', [ 'return' => 'https://mocked.test/plugins/asset.js' ] );
		$this->assertSame( 'https://mocked.test/plugins/asset.js', plugins_url( 'asset.js' ) );
	}
}
