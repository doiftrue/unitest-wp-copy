<?php

class json_schema__Test extends \PHPUnit\Framework\TestCase {

	public function test__wp_get_json_schema_allowed_keywords() {
		if ( $wp_ver = wp_version_compare( '< 7.1.0' ) ) {
			$this->markTestSkipped( "wp_get_json_schema_allowed_keywords() not exists on WP $wp_ver" );
		}

		$keywords = wp_get_json_schema_allowed_keywords( 'rest-api' );

		$this->assertContains( 'type', $keywords );
		$this->assertContains( 'properties', $keywords );
		$this->assertNotContains( '$schema', $keywords );
	}

	public function test__wp_prepare_json_schema_for_client() {
		if ( $wp_ver = wp_version_compare( '< 7.1.0' ) ) {
			$this->markTestSkipped( "wp_prepare_json_schema_for_client() not exists on WP $wp_ver" );
		}

		$schema = [ '$ref' => '#/definitions/name', 'type' => 'string', 'sanitize_callback' => 'trim' ];
		$this->assertSame( [ '$ref' => '#/definitions/name', 'type' => 'string' ], wp_prepare_json_schema_for_client( $schema ) );
		$this->assertSame( [ 'type' => 'string' ], wp_prepare_json_schema_for_client( $schema, 'rest-api' ) );

		if ( ! wp_version_compare( '< 7.2.0' ) ) {
			$result = wp_prepare_json_schema_for_client( [ 'type' => 'object', 'default' => [] ] );
			$this->assertInstanceOf( stdClass::class, $result['default'] );
		}
	}

	public function test___wp_prepare_json_schema_for_client_with_allowed_keywords() {
		if ( $wp_ver = wp_version_compare( '< 7.1.0' ) ) {
			$this->markTestSkipped( "_wp_prepare_json_schema_for_client_with_allowed_keywords() not exists on WP $wp_ver" );
		}

		$allowed = array_fill_keys( [ 'properties', 'required', 'type', 'items', 'not', 'anyOf' ], true );
		$child = [ 'type' => 'string', 'private' => true ];
		$clean = [ 'type' => 'string' ];
		$schema = [
			'properties' => [ 'name' => $child + [ 'required' => true ], 'alias' => $child + [ 'required' => false ] ],
			'items' => [ $child ],
			'not' => $child,
			'anyOf' => [ $child ],
		];
		$result = _wp_prepare_json_schema_for_client_with_allowed_keywords( $schema, $allowed );
		$this->assertSame( [ 'name' ], $result['required'] );
		$this->assertSame( [ 'name' => $clean, 'alias' => $clean ], $result['properties'] );
		$this->assertSame( [ $clean ], $result['items'] );
		$this->assertSame( $clean, $result['not'] );
		$this->assertSame( [ $clean ], $result['anyOf'] );

		$schema['required'] = [ 'alias' ];
		$schema['items'] = $child;
		$result = _wp_prepare_json_schema_for_client_with_allowed_keywords( $schema, $allowed );
		$this->assertSame( [ 'alias' ], $result['required'] );
		$this->assertSame( $clean, $result['items'] );
	}

	public function test__wp_prepare_json_value_for_client() {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "wp_prepare_json_value_for_client() not exists on WP $wp_ver" );
		}

		$object = [ 'type' => 'object' ];
		$list = [ 'type' => 'array', 'items' => $object ];
		$this->assertSame( 'text', wp_prepare_json_value_for_client( 'text', $object ) );
		$this->assertSame( [], wp_prepare_json_value_for_client( [], [ 'anyOf' => [ $object, $list ] ] ) );
		$this->assertEquals( [ new stdClass() ], wp_prepare_json_value_for_client( [ [] ], $list ) );
		$this->assertInstanceOf( stdClass::class, wp_prepare_json_value_for_client( [], [ 'oneOf' => [ $object ] ] ) );

		$value = (object) [ 'name' => [], 'x-key' => [], 'extra' => [] ];
		$result = wp_prepare_json_value_for_client( $value, $object + [
			'properties' => [ 'name' => $object ],
			'patternProperties' => [ '^x-' => $list ],
			'additionalProperties' => $object,
		] );
		$this->assertSame( [], $value->name );
		$this->assertInstanceOf( stdClass::class, $result->name );
		$this->assertSame( [], $result->{'x-key'} );
		$this->assertInstanceOf( stdClass::class, $result->extra );
	}

	public function test___wp_json_schema_matches_type() {
		if ( $wp_ver = wp_version_compare( '< 7.2.0' ) ) {
			$this->markTestSkipped( "_wp_json_schema_matches_type() not exists on WP $wp_ver" );
		}

		$schema = [ 'type' => [ 'array', 'object' ], 'anyOf' => [ [ 'minItems' => 1 ] ] ];
		$this->assertTrue( _wp_json_schema_matches_type( [ 1 ], $schema, 'array' ) );
		$this->assertFalse( _wp_json_schema_matches_type( [], $schema, 'array' ) );
		$this->assertFalse( _wp_json_schema_matches_type( [], [], 'array' ) );
		$this->assertFalse( _wp_json_schema_matches_type( [], [ 'oneOf' => [ [ 'type' => 'object' ] ] ], 'array' ) );
	}

}
