<?php

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

class meta__custom_mocks__Test extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\WP_Mock::setUp();
	}

	protected function tearDown(): void {
		\WP_Mock::tearDown();
		parent::tearDown();
	}

	public function test__get_object_subtype(): void {
		$this->assertSame( '', get_object_subtype( 'post', 7 ) );
		$subtype = static fn( $type, $id ) => 7 === $id ? 'book' : $type;
		add_filter( 'get_object_subtype_post', $subtype, 10, 2 );
		try {
			$this->assertSame( 'book', get_object_subtype( 'post', '7' ) );
			$this->assertSame( '', get_object_subtype( 'term', 7 ) );
		} finally {
			remove_filter( 'get_object_subtype_post', $subtype );
		}
	}

	public function test__get_object_subtype__mockable_handler(): void {
		\WP_Mock::userFunction( 'get_object_subtype' )->once()->with( 'post', 7 )->andReturn( 'book' );
		$this->assertSame( 'book', get_object_subtype( 'post', 7 ) );
	}
}
