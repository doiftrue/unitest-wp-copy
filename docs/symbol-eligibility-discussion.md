Symbol Eligibility Discussion
=======

Function review — WordPress 7.2
------

- `wp_strip_inline_note_markers()` (`comment.php`): unlike mention extraction,
  this mutates token spans through an anonymous `WP_HTML_Tag_Processor`
  subclass. Check nested marks, malformed markup and preservation of inner
  content against the copied HTML API before enabling it.
- `wp_connectors_sanitize_application_password_credentials()` (`connectors.php`):
  the option name is supplied by the caller or derived from `current_filter()`.
  Arbitrary connector options cannot be guaranteed in the runtime store.
  Revisit only with an explicit option provisioning contract.
- `wp_get_viewport_media_queries()` (`global-styles-and-settings.php`):
  copying the public `WP_Theme_JSON` method alone is insufficient. It calls
  `sanitize_viewport_settings()`, which uses `DEFAULT_VIEWPORT_BREAKPOINTS`
  and `get_viewport_breakpoint_value_in_pixels()`. Evaluate a reduced adapter
  without loading theme data.

Block Rendering and Theme JSON Boundary
------
### Requires a reduced block-rendering adapter

- `WP_Block` — `wp-includes/class-wp-block.php`
- `WP_Block_List` — `wp-includes/class-wp-block-list.php`

`WP_Block_List` is only useful with `WP_Block`. The `WP_Block` constructor and
context propagation are mostly in-memory, but `render()` crosses registered
render callbacks, block bindings/supports, Interactivity API processing, script
and style queues, and script modules. Add these only after defining a
runtime-adapted `WP_Block` whose supported rendering contract and omitted
enqueue/interactivity behavior are explicit.

### Requires a block-support initialization contract

- `WP_Block_Supports` — `wp-includes/class-wp-block-supports.php`

The registry itself is in-memory, but useful behavior depends on the complete set
of support callbacks normally installed during WordPress bootstrap. Adding only
the class would expose an empty registry and incomplete public behavior. To add
it, select the supported block-support modules, include their callback dependency
chains, and initialize them deterministically in the runtime.

### Requires file/path policy or an in-memory-only adapter

- `WP_Block_Metadata_Registry` — `wp-includes/class-wp-block-metadata-registry.php`
- `WP_Block_Patterns_Registry` — `wp-includes/class-wp-block-patterns-registry.php`

The metadata registry is centered on manifest discovery, WordPress root
constants, theme/plugin paths, and filesystem reads. The patterns registry can
store inline content, but its public retrieval path also loads PHP/HTML files and
applies block hooks. Add either only after defining allowed roots and file loading,
or provide an adapter that accepts preloaded metadata/content and clearly omits
WordPress discovery semantics.

### Requires the complete Theme JSON subsystem

- `WP_Theme_JSON` — `wp-includes/class-wp-theme-json.php`
- `WP_Theme_JSON_Data` — `wp-includes/class-wp-theme-json-data.php`
- `WP_Theme_JSON_Resolver` — `wp-includes/class-wp-theme-json-resolver.php`
- `WP_Theme_JSON_Schema` — `wp-includes/class-wp-theme-json-schema.php`
- `WP_Duotone` — `wp-includes/class-wp-duotone.php`

`WP_Theme_JSON_Schema` is a deterministic array migrator, but its public default
references `WP_Theme_JSON::LATEST_SCHEMA`, so copying it alone leaves a fatal
default path. `WP_Theme_JSON_Data` also directly requires the full class.
`WP_Theme_JSON`, the resolver, and duotone rendering depend on block metadata,
style-engine helpers, theme files, global styles/options, upload URLs, and enqueue
state. Add this group only as a deliberately supported Theme JSON subsystem, or
extract a narrowly scoped schema adapter with its own schema-version constant.

### Requires an uploads URL provider

- `WP_URL_Pattern_Prefixer` — `wp-includes/class-wp-url-pattern-prefixer.php`

Caller-provided contexts make prefixing pure, and most default URL providers are
already available. The default constructor still calls `wp_upload_dir()`, whose
WordPress implementation is intentionally excluded because it includes upload
path, option, and filesystem behavior. Add the class only after introducing a
runtime-adapted uploads URL provider or changing the adapter contract to require
explicit contexts.


Font Resolution Boundary
------
### Requires Theme JSON providers

- `WP_Font_Face_Resolver` — `wp-includes/fonts/class-wp-font-face-resolver.php`

Its conversion helpers are deterministic, but both public entry points depend on
unavailable Theme JSON state: `wp_get_global_settings()` and
`WP_Theme_JSON_Resolver::get_style_variations()`. Add it with the complete Theme
JSON subsystem, or provide an adapter that accepts settings/style variations as
arguments while retaining the original conversion logic.

Interactivity Runtime Boundary
------
### Requires a processing-only adapter

- `WP_Interactivity_API` — `wp-includes/interactivity-api/class-wp-interactivity-api.php`

The copied directives processor is deterministic, but the full API also owns
process-global state, derived-state callbacks, script-module filters,
client-navigation attributes, request URL resolution, router styles, footer
output, and direct markup output. Do not copy the full class unchanged.

If stateful server-side directive rendering is needed, add a reduced adapter
limited to `state()`, `config()`, `process_directives()`, and processing-time
context/element access. Router markup, style enqueueing, footer hooks, and
script-module registration should remain unsupported unless the project adopts
those lifecycle boundaries explicitly.

See also [open sitemap decisions](symbol-eligibility-discussion-sitemap.md).
