# WordPress guardrails

These apply to every suggestion and every edit. When one of them rules a suggestion out at a spot, leave it out. When one only needs care, report it with a **Watch out** line, or mark it suggest only.

## 1. WordPress Coding Standards

Never suggest short array syntax, the short ternary `?:`, or `new` without parentheses around it. Every Before/After and every edit uses `array()`, spaces inside parentheses, and Yoda conditions.

```php
// Don't
$ids = [ 1, 2 ];
$name = $title ?: 'Untitled';

// Do
$ids  = array( 1, 2 );
$name = ! empty( $title ) ? $title : 'Untitled';
```

## 2. Hooks

A named callback (`'my_function'`) or an array callback (`array( $this, 'method' )`) can be removed with `remove_action()` or `remove_filter()`. A closure or `foo(...)` can't, because each one is a new object. Never turn a named or array callback passed to a hook into a closure or first-class callable. A closure that's already passed to a hook can become an arrow function, since it couldn't be unhooked before either. Methods used as hook callbacks stay `public`.

```php
// Don't
add_action( 'init', $this->register(...) );

// Do
add_action( 'init', array( $this, 'register' ) );
```

## 3. Request input and SQL

Keep `wp_unslash()`, sanitizing, escaping, and `$wpdb->prepare()` exactly where they are. If you see an unprepared query or unsanitized input, list it under **Flagged, not changed**. Don't rewrite it.

```php
// Don't: drops the sanitizing
$tab = $_GET['tab'] ?? 'general';

// Do
$tab = sanitize_text_field( wp_unslash( $_GET['tab'] ?? 'general' ) );
```

## 4. Core parent classes

When a class extends a core class (`WP_Widget`, `WP_REST_Controller`, `WP_List_Table`, `WP_Customize_Control`, and others), match core's method signatures exactly. Never promote, add a type to, or make readonly a property that core declares, such as `$namespace` and `$rest_base` on `WP_REST_Controller`, or `$id_base` on `WP_Widget`.

```php
// Don't
class My_Controller extends WP_REST_Controller {
	protected string $namespace = 'my/v1';
}

// Do
class My_Controller extends WP_REST_Controller {
	protected $namespace = 'my/v1';
}
```

## 5. Public surface

Other plugins and themes may use public constants, public properties, and public method signatures. Changing their names, types, or values can break that code, and nothing in this codebase would show it. Changes to them are suggest only, with a **Watch out** line saying why.

```php
// Suggest only: an add-on may read My_Plugin::STATUS_ACTIVE
class My_Plugin {
	const STATUS_ACTIVE = 'active';
}
```

## 6. Return values

Many WordPress functions return `false` or a `WP_Error` on failure, not `null`: `get_user_by()`, `get_term()`, `get_option()`, `wp_remote_get()`. Only suggest `?->` where `null` is a possible value, as with `get_post()`.

```php
// Don't: get_user_by() returns false, so ?-> doesn't help
$id = get_user_by( 'email', $email )?->ID;

// Do: get_post() returns null
$title = get_post( $id )?->post_title;
```
