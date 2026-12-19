<?php

namespace Unitest_WP_Copy;

require_once __DIR__ . '/WP_Options.php';

class WP_Runtime {

	private string $line_extra_dir;
	private string $base_dir;

	/**
	 * Match gethostbyname()'s failure result without ever querying DNS.
	 */
	public static function resolve_ipv4( string $host ): string {
		$ip = apply_filters( 'unitest_wp_copy_resolve_ipv4', null, strtolower( $host ) );
		return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ?: $host;
	}

	public static function boot(): self {
		static $inst;
		if ( ! $inst ) {
			$inst = new self();
			$inst->load();
		}
		return $inst;
	}

	/** @deprecated Use WP_Runtime::boot(). */
	public static function init(): self {
		return self::boot();
	}

	public function __construct() {
		$this->base_dir = __DIR__;
		$this->line_extra_dir = sprintf( "$this->base_dir/wp-line-extra/%s", $this->detect_wp_line() );
	}

	private function load(): void {
		$this->load_wp_symbols();
		$this->load_wp_runtime();
	}

	/**
	 * Gets WP version of current runtime copied code.
	 *
	 * @return string Eg: 6.5
	 */
	private function detect_wp_line(): string {
		$content = file_get_contents( dirname( $this->base_dir ) . '/SYMBOLS-INFO.md', false, null, 0, 8 * 512 );
		preg_match( '~WordPress (\d+\.\d+)~m', $content, $m );
		return $m[1] ?? '';
	}

	private function load_wp_symbols(): void {
		// NOTE: Before runtime files to override copies
		if ( is_file( $file = "$this->line_extra_dir/overlaps.php" ) ) {
			include_once $file;
		}

		$this->require_files( [
			...glob( "$this->base_dir/copy/functions/*.php" ),
			...glob( "$this->base_dir/copy/functions/wp-admin/includes/*.php" ),
			...glob( "$this->base_dir/copy/functions/wp-includes/*.php" ),
			...glob( "$this->base_dir/copy/classes-statics/*.php" ),
			"$this->base_dir/copy/classes/Translations.php",
			"$this->base_dir/copy/classes/WP_HTML_Tag_Processor.php",
			...glob( "$this->base_dir/copy/classes/*.php" ),
			...glob( "$this->base_dir/copy/traits/*.php" ),
			...glob( "$this->base_dir/copy/mockable/wp-admin/includes/*.php" ),
			...glob( "$this->base_dir/copy/mockable/wp-includes/*.php" ),
			...glob( "$this->base_dir/custom-mocks/wp-includes/*.php" ),
		] );
	}

	private function load_wp_runtime(): void {
		require_once "$this->base_dir/WP_Mock_Utils.php";
		WP_Options::boot();

		require_once "$this->base_dir/boot-wp-constants.php";
		$this->setup_wp_constants();

		require_once "$this->base_dir/boot-wp-globals.php";
		$this->load_init_parts();

		require_once "$this->base_dir/boot-wp-hooks.php";
	}

	private function load_init_parts(): void {
		$this->require_files( [
			"$this->base_dir/init-parts-modified/wp-includes/plugin.php",
			...glob( "$this->line_extra_dir/init-parts/wp-includes/*.php" ),
		] );
	}

	private function setup_wp_constants(): void {
		wp_initial_constants();
		wp_plugin_directory_constants();
		wp_cookie_constants();
		wp_ssl_constants();
		wp_functionality_constants();
	}

	private function require_files( array $files ): void {
		foreach ( $files as $file ) {
			require_once $file;
		}
	}

}

if ( ! class_exists( __NAMESPACE__ . '\\Bootstrap', false ) ) {
	class_alias( WP_Runtime::class, __NAMESPACE__ . '\\Bootstrap' );
}
