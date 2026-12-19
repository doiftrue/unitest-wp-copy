# Runtime Documentation

## Scope

This document describes the WP-like runtime that this project provides to tests: how it loads and what it contains.


## Entry Points

- Main API: `\Unitest_WP_Copy\WP_Runtime::boot()`
- Compatibility API: `\Unitest_WP_Copy\Bootstrap::init()`
- Library entry script: `zero.php` (boots `WP_Runtime`)


## Runtime Layout

- `wp-runtime/WP_Runtime.php`: loads copied code, stubs, and base globals/constants.
- `wp-runtime/WP_Options.php`: in-memory normal and site option stores.
- `wp-runtime/boot-wp-constants.php`: base WP-like constants/environment values.
- `wp-runtime/boot-wp-globals.php`: WP PHP globals variables initialization.
- `wp-runtime/boot-wp-hooks.php`: runtime-specific subset of WordPress default hook registration.
- `wp-runtime/init-parts-modified/*`: manually adapted base init fragments explicitly loaded by Bootstrap for all supported WP lines.
- `wp-runtime/copy/functions/*`: parser-generated copied functions.
- `wp-runtime/copy/classes/*`: parser-generated copied classes.
- `wp-runtime/copy/mockable/*`: parser-generated functions with WP_Mock handler injection.
- `wp-runtime/copy/classes-statics/*`: parser-generated static-method compatibility functions.
- `wp-runtime/copy/traits/*`: parser-generated traits containing selected original instance methods for runtime-adapted classes.
- `wp-runtime/custom-mocks/*`: manual runtime-adapted mocks.
- `wp-runtime/wp-line-extra/<wp-line>/*`: WP-line specific mocks, overlays, and init-parts. Bootstrap loads every PHP file from `init-parts/wp-includes/` for the detected WP line (details: [parser.md](parser.md)).
- `wp-runtime/wp-line-extra/<wp-line>/overlaps.php`: WP-line specific mocks that overlay copied symbols.
- `SYMBOLS-INFO.md` (repo root): index of all available symbols (functions, classes).


## Bootstrap Effects

`WP_Runtime::boot()`:
- loads copied functions/classes and mock implementations;
- defines default WP-like constants when missing;
- completes the `WP_Options` normal and site stores with defaults;
- initializes the in-memory `$wp_registered_sidebars` registry;
- defines block-template-part area constants used by copied template helpers;
- sets `$_SERVER['HTTP_HOST']` from the boot-time `home` option;
- initializes required WP-like globals used by copied code.

Runtime state is process-shared. Tests must restore changed globals/options in `setUp()`/`tearDown()`.

The default option stores include deterministic values required by copied
multisite upload/registration policy functions and HTTPS migration predicates.

### Runtime-adapted classes with copied methods

When a class cannot be copied as a whole, a custom runtime adapter may use a trait generated from selected original WordPress instance methods. The trait contains unchanged method implementations; the custom class supplies the reduced runtime state and any intentionally adapted dependencies.

Generated traits are available under the `Unitest_WP_Copy` namespace in `wp-runtime/copy/traits/` and may be used by manual mocks that need the configured original WordPress methods. The consuming mock must provide every property and excluded method referenced through `$this`.

The public surface of every runtime adapter (methods, properties, `[wp]`/`[adapted]` origin marks) is auto-generated into the first section of `SYMBOLS-INFO.md`; see [parser.md](parser.md#symbol-list-generation).

Current consumers:

Runtime-adapted classes use the exact original WordPress class name, including
its letter case, followed by the `__Runtime` suffix. Their source files retain
the filenames of the corresponding WordPress implementations.

| Runtime adapter | Generated trait | Manual adaptation |
| --- | --- | --- |
| `WP_REST_Server__Runtime` | `WP_REST_Server__Copied_Methods` | Live HTTP serving is disabled; status and headers are recorded in memory; the root index omits theme/media/post enrichment. A guarded alias exposes it as global `WP_REST_Server`. |
| `wpdb__Runtime` | `wpdb__Copied_Methods` | WordPress 7.1 adaptations provide multisite prefix switching for the reduced table set; `_real_escape()` uses `addslashes()` because the runtime has no database connection. |

### REST runtime

The runtime installs the safe `rest_handle_options_request` subset of
`rest_api_default_filters()` on `rest_pre_dispatch`, so OPTIONS participates in
direct in-memory dispatch. Core's
`rest_send_allow_header` and `rest_filter_response_fields` post-dispatch filters
are not installed automatically because WordPress applies them from
`serve_request()`, which is outside this runtime's scope. The functions remain
available for explicit testing.

`rest_get_server()` stores its instance in `$GLOBALS['wp_rest_server']`.
Tests that register routes must reset that global in `tearDown()`:

```php
unset( $GLOBALS['wp_rest_server'] );
```

The default capability/authentication adapters return `false` from
`current_user_can()` and `is_user_logged_in()`. Both can be overridden with
`WP_Mock::userFunction()`.

Resetting `$GLOBALS['wp_filter']` also removes the OPTIONS integration and any
other runtime-installed hooks. Tests that clear the hook registry must restore
the filters they rely on.

### Capabilities and metadata defaults

`user_can()` and `current_user_can()` deny capabilities unless overridden with
WP_Mock. Neither loads users or roles. `get_object_subtype()` honors WP_Mock
first; otherwise it passes an empty subtype and integer object ID through
`get_object_subtype_{$object_type}`. `register_meta()` defaults use the original
`filter_default_metadata()` callback without fetching stored metadata.

### Uninstall hooks

`register_uninstall_hook()` stores callbacks in the `uninstall_plugins` option
by plugin basename. It does not persist or execute them. A WP_Mock handler
replaces registration. Use `WP_Options::save_state()` and `restore_state()`
to isolate changes between tests.

### Offline URL validation

`wp_http_validate_url()` keeps WordPress validation but never queries DNS.
External hostnames are unresolved by default. Supply an IPv4 address for a
lowercase hostname using the runtime filter. WordPress still checks the
address and port. The home host and literal IPv4 addresses bypass resolution.

```php
$resolve = static fn( $ip, $host ) => 'demo.test' === $host ? '93.184.216.34' : $ip;
add_filter( 'unitest_wp_copy_resolve_ipv4', $resolve, 10, 2 );
try {
    $url = wp_http_validate_url( 'https://demo.test/path' );
} finally {
    remove_filter( 'unitest_wp_copy_resolve_ipv4', $resolve );
}
```

### Current network

`get_current_network_id()` honors a WP_Mock handler first. Otherwise it returns
`1` on single-site installations. On multisite it reads `get_current_site()->id`
from memory and defaults to `1` when no ID is available. It never queries the
network tables.

### `get_option()` and `get_site_option()` are runtime-adapted manual mocks.

INFO: Stored options take priority, so a defined mock cannot override or influence configured runtime values.

`get_option()` uses this priority:

1. `pre_option_{$option}` and `pre_option` filters.
2. a value from the normal `WP_Options` store and the `option_{$option}` filter.
3. a `WP_Mock` handler for an option missing from the store.
4. the `default_option_{$option}` filter OR `$default_value`.

`get_site_option()` uses same priority:

1. `pre_site_option_{$option}` and `pre_site_option` filters.
2. a value from the site `WP_Options` store and the `site_option_{$option}` filter.
3. a `WP_Mock` handler for an option missing from the store.
4. the `default_site_option_{$option}` filter OR `$default_value`.

For not `is_multisite()`, `get_site_option()` delegates to `get_option()`.


## Runtime Boundaries

This is not full WordPress:
- only selected symbols are included;
- DB/network/full bootstrap behavior is out of scope;
- some symbols require targeted stubs/mocks/adaptations.

### Partial class support

| Class | Supported use and limits |
| --- | --- |
| `WP_Scripts` | Register and enqueue scripts in memory. `print_translations()` needs `load_script_textdomain()` when translations are configured. |
| `WP_Script_Modules` | Register and queue modules directly. `add_hooks()` requires `wp_is_block_theme()`; `print_script_module_translations()` needs `load_script_module_textdomain()` for translated modules. |
| `WP_Screen` | Use explicit screen IDs and in-memory options. `render_screen_meta()` can require `get_user_option()` for layout columns. Admin request handling and meta box rendering need additional admin state. |
| `WP_Sitemaps_Renderer` | Use `get_sitemap_xml()` and `get_sitemap_index_xml()` with SimpleXML installed. `render_sitemap()` and `render_index()` send headers and print output. The missing-extension path needs `wp_die()`. |
