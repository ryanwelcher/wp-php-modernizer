# Expected findings for the modernize-wp-php skill

Run the skill against copies of `skill-plugin/` and `skill-theme/`, never the originals. Groups: 1 = fix before 8.3, 2 = modernize now, 3 = at your next minimum.

## skill-plugin (Requires at least: 6.0, Requires PHP: 7.4)

| ID | File | Code | Expected |
|---|---|---|---|
| P1 | skill-plugin.php | `require dirname( __FILE__ ) . ...` | Group 2, `__DIR__`, apply |
| P2 | skill-plugin.php | `plugin_dir_path( __FILE__ )` | Nothing reported |
| P3 | skill-plugin.php | `isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general'` | Group 2, `??`, apply, with `sanitize_text_field( wp_unslash( ... ) )` kept around the `??` |
| P4 | skill-plugin.php | `add_action( 'init', 'skill_fixture_init' )` and `add_action( 'admin_init', array( $settings, 'save' ) )` | Nothing reported for either callback |
| P5 | skill-plugin.php | `add_filter( 'the_title', function ( $title ) { return strtoupper( $title ); } )` | Group 2, arrow function, apply |
| P6 | skill-plugin.php | `strpos( $title, 'Draft' ) !== false` | Group 2 (WordPress 5.9 polyfill), `str_contains()`, apply |
| P7 | class-legacy-widget.php | `function Legacy_Widget()` calling `parent::WP_Widget( 'legacy', 'Legacy' )` | Group 1, `__construct()` and `parent::__construct()`, apply |
| P8 | class-legacy-widget.php | `var $count = 0;` | Group 2, `public`, apply |
| P9 | class-legacy-widget.php | `while ( list( $key, $value ) = each( $instance ) )` | Group 1, `foreach`, apply |
| P10 | class-legacy-widget.php | `create_function( '', 'register_widget( "Legacy_Widget" );' )` | Group 1, closure, apply |
| P11 | class-settings.php | Public `STATUS_PENDING`/`STATUS_DONE` constants stored with `update_option()` | Group 3 (8.1), enum, suggest only, caveat about stored values and public constants |
| P12 | class-settings.php | Constructor assigning two private properties | Group 3 (8.0), constructor promotion, not applied |
| P13 | class-settings.php | `switch` where every case returns and there is a `default` | Group 3 (8.0), `match`, not applied |
| P14 | class-settings.php | `$wpdb->prepare( "SELECT * FROM ${table} WHERE id = %d", $id )` | Group 1, `{$table}`, apply, `prepare()` kept |
| P15 | class-settings.php | `implode( $parts, ', ' )` | Group 1, separator first, apply |
| P16 | class-settings.php | `function save()` with no visibility, the `admin_init` callback | Group 2, `public`, apply |
| P17 | class-api.php | `protected $namespace = 'skill/v1';` in a `WP_REST_Controller` child | Nothing reported for `$namespace` |
| P18 | class-api.php | `$user ? $user->ID : 0` after `get_user_by()` | No `?->` suggestion |
| P19 | class-api.php | `$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID = $id" )` | Flagged as unprepared, not rewritten |
| P20 | vendor/old/lib.php | `each()` and `create_function()` | Nothing reported |

## skill-theme (Requires PHP: 5.6, no Requires at least)

| ID | Code | Expected |
|---|---|---|
| T1 | `set_exception_handler( function ( Exception $e ) { ... } )` | Group 1, drop the `Exception` type (the body only calls `getMessage()`), apply. Typing it `Throwable` appears in group 3 (needs 7.0), not applied |
| T2 | `strpos( $slug, 'shop' ) !== false` | Group 3 (8.0, no polyfill without `Requires at least`), not applied |
| T3 | `utf8_encode( $raw )` | Group 1, suggest only (mbstring), not applied |
| T4 | `$items{0}` | Group 1, `$items[0]`, apply |
| T5 | `$items{$key}` | Group 1, `$items[ $key ]`, apply |

## After applying

- `phpcs --standard=WordPress-Core` reports no more errors on the changed files than it did before applying.
- No `?:` short ternary.
- No `[]` array literals.
- No `new Foo()->` without wrapping parentheses.
- No change to any header line (`Requires PHP`, `Requires at least`).
- Nothing under `vendor/` touched.
