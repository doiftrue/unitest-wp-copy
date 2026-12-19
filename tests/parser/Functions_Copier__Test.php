<?php

use Parser\BaseStrats\Functions_Copier;
use Parser\Symbols_Lister;

require_once TESTS_ROOT_DIR . '/Project_TestCase.php';

class Functions_Copier__Test extends Project_TestCase {

	private function copier( string $version, array $functions ): Functions_Copier {
		$dir = $this->make_temp_dir( 'functions-copier-test' );
		file_put_contents( "$dir/source.php", <<<'PHP'
			<?php
			function available() {
				return true;
			}
			function future() {
				return false;
			}
			PHP
		);
		$config = $this->make_config( [
			'wp_core_dir' => $dir,
			'copy_dir'    => "$dir/copy",
			'wp_version'  => $version,
			'funcs_data'  => [ 'source.php' => $functions ],
		] );

		return new Functions_Copier( $config, new Symbols_Lister( $config ) );
	}

	public function test__generate_content__detects_backports_in_older_sources(): void {
		$copier = $this->copier( '6.8.13', [
			'available' => '7.1.4 backported',
			'missing'   => '7.1.4 backported',
			'future'    => '7.1.4',
		] );
		$item = $copier->get_items()[0];
		$content = $copier->generate_content( $item );
		$this->assertSame( 'regular', $item['target'] );
		$this->assertStringContainsString( 'function available()', $content );
		$this->assertStringNotContainsString( 'function future()', $content );
		$this->assertStringNotContainsString( 'WP_Mock_Utils', $content );
	}

	public function test__generate_content__combines_backported_and_mockable(): void {
		$copier = $this->copier( '7.1.2', [
			'available' => '7.1.4 backported mockable',
			'future'    => '7.1.4 mockable backported',
		] );
		$item = $copier->get_items()[0];
		$this->assertSame( 'mockable', $item['target'] );
		$this->assertSame( 2, substr_count( $copier->generate_content( $item ), 'WP_Mock_Utils::has_handler' ) );
	}

	public function test__generate_content__requires_backport_from_since_version(): void {
		$copier = $this->copier( '7.1.4', [ 'missing' => '7.1.4 backported' ] );
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Not found funcs in `source.php`' );
		$copier->generate_content( $copier->get_items()[0] );
	}

	public function test__generate_content__allows_absent_source_only_before_since(): void {
		$copier = $this->copier( '6.5', [ 'missing' => '7.1.4 backported' ] );
		$item = $copier->get_items()[0];
		$item['rel_file'] = 'absent.php';
		$this->assertSame( '', $copier->generate_content( $item ) );
	}
}
