<?php

return [
	'functions' => [
		'_print_scripts' => [
			'moved_in' => '7.2',
			'from'    => 'wp-includes/script-loader.php',
			'to'      => 'wp-includes/deprecated.php',
		],
		'_truncate_post_slug' => [
			'moved_in' => '7.2',
			'from'    => 'wp-includes/post.php',
			'to'      => 'wp-includes/deprecated.php',
		],
		'absint' => [
			'moved_in' => '6.7',
			'from'    => 'wp-includes/functions.php',
			'to'      => 'wp-includes/load.php',
		],
		'addslashes_gpc' => [
			'moved_in' => '7.0',
			'from'    => 'wp-includes/formatting.php',
			'to'      => 'wp-includes/deprecated.php',
		],
		'register_block_pattern_category' => [
			'moved_in' => '7.0',
			'from'    => 'wp-includes/class-wp-block-pattern-categories-registry.php',
			'to'      => 'wp-includes/block-patterns.php',
		],
		'unregister_block_pattern_category' => [
			'moved_in' => '7.0',
			'from'    => 'wp-includes/class-wp-block-pattern-categories-registry.php',
			'to'      => 'wp-includes/block-patterns.php',
		],
		'wp_kses_html_error' => [
			'moved_in' => '7.2',
			'from'    => 'wp-includes/kses.php',
			'to'      => 'wp-includes/deprecated.php',
		],
		'wp_sanitize_script_attributes' => [
			'moved_in' => '7.0',
			'from'    => 'wp-includes/script-loader.php',
			'to'      => 'wp-includes/deprecated.php',
		],
	],
];
