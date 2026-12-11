# Modernize

Newer ways to write code that already works. Put each one in group 2 when its **PHP** version (or polyfill) is at or below the code's minimums, otherwise in group 3. Every entry also has to pass `wordpress-guardrails.md`.

## Use public instead of var

- **Pattern:** `var $count = 0;`
- **Search hint:** `^\s*var\s+\$`
- **Modern:** `public $count = 0;`
- **PHP:** 5.2
- **Why:** `var` is the PHP 4 way to declare a property and means the same as `public`. Writing `public` matches every other property in modern code.
- **Use when:** any `var` property.
- **Not when / at the edges:** don't add a type at the same time. That's a separate change and can break child classes.
- **Action:** apply

## Declare the method public

- **Pattern:** `function save() {` inside a class, with no visibility keyword
- **Search hint:** `^\s+(static\s+)?function\s+\w+\s*\(` inside a class body
- **Modern:** `public function save() {`
- **PHP:** 5.3
- **Why:** a method with no visibility keyword is already public. Writing it out says so, and the WordPress Coding Standards ask for it.
- **Use when:** any class method without `public`, `protected`, or `private`.
- **Not when / at the edges:** always `public`, never anything stricter. The method may be a hook callback or called from outside the class.
- **Action:** apply

## Use __DIR__

- **Pattern:** `dirname( __FILE__ )`
- **Search hint:** `dirname\(\s*__FILE__\s*\)`
- **Modern:** `__DIR__`
- **PHP:** 5.3
- **Why:** `__DIR__` is the folder of the current file, the same value as `dirname( __FILE__ )`, filled in at compile time with no function call.
- **Use when:** exactly `dirname( __FILE__ )`.
- **Not when / at the edges:** never replace `plugin_dir_path( __FILE__ )`, `plugin_dir_url( __FILE__ )`, or `plugin_basename( __FILE__ )`. They return different values (a trailing slash, a URL, a relative path).
- **Action:** apply

## Use self::class or static::class

- **Pattern:** `__CLASS__`, or `get_called_class()`
- **Search hint:** `__CLASS__|get_called_class\(\s*\)`
- **Modern:** `self::class` for `__CLASS__`; `static::class` for `get_called_class()`
- **PHP:** 5.5
- **Why:** `self::class` and `static::class` give the same names with the same `::class` syntax used for every other class name, and tools that rename classes can follow them.
- **Use when:** inside a class.
- **Not when / at the edges:** outside a class, `__CLASS__` is an empty string and `self::class` is an error, so only change it inside a class or trait.
- **Action:** apply

## Use Foo::class instead of a class name string

- **Pattern:** `register_widget( 'My_Widget' )`, `new ReflectionClass( 'My\Thing' )`
- **Search hint:** a string matching a class this codebase declares, passed where a class name is expected
- **Modern:** `register_widget( My_Widget::class )`
- **PHP:** 5.5
- **Why:** `Foo::class` gives the full class name. Your editor and static analysis can follow it to the class and flag a name that doesn't exist, which they can't do with a string.
- **Use when:** the class is declared in this codebase.
- **Not when / at the edges:** in a namespaced file, a global class needs a leading backslash (`\My_Widget::class`). Leave strings alone in `class_exists()` checks for other plugins' classes, and in hook names.
- **Action:** apply

## Use the ?? operator

- **Pattern:** `isset( $x ) ? $x : $default`
- **Search hint:** `isset\(` and `\?` on the same line
- **Modern:** `$x ?? $default`
- **PHP:** 7.0
- **Why:** `??` returns the left side if it's set and not null, and the right side otherwise. You write the variable once, and it never raises an undefined index notice.
- **Use when:** the ternary checks `isset()` on the same expression it returns.
- **Not when / at the edges:** when the true branch wraps the value, as in `isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general'`, move the `??` inside the wrapping: `sanitize_text_field( wp_unslash( $_GET['tab'] ?? 'general' ) )`. The default then also runs through the sanitizing, so only do this when that leaves the default unchanged.
- **Action:** apply

## Use the <=> operator

- **Pattern:** a sort callback that returns -1, 0, or 1 from `if`/`else` or nested ternaries
- **Search hint:** `usort\(|uasort\(|uksort\(`, then read the callback
- **Modern:** `return $a['order'] <=> $b['order'];`
- **PHP:** 7.0
- **Why:** `<=>` compares two values and returns -1, 0, or 1, the value a sort callback has to return, so the if/else chain becomes one line.
- **Use when:** the callback compares one pair of values.
- **Not when / at the edges:** when the old code compares strings with `strcmp()` or `strnatcmp()`, keep it. `<=>` compares differently.
- **Action:** apply

## Catch several exceptions in one block

- **Pattern:** two or more `catch` blocks with identical bodies
- **Search hint:** `catch\s*\(`
- **Modern:** `catch ( First_Exception | Second_Exception $e ) {`
- **PHP:** 7.1
- **Why:** one `catch` can list several types, so the handling code is written once instead of copied.
- **Use when:** the bodies are the same.
- **Not when / at the edges:** keep separate blocks when the bodies differ, even slightly.
- **Action:** apply

## Use array_key_first() or array_key_last()

- **Pattern:** `reset( $arr ); $key = key( $arr );`, `end( $arr ); $key = key( $arr );`, `array_keys( $arr )[0]`
- **Search hint:** `key\(|array_keys\(.*\)\[0\]`
- **Modern:** `array_key_first( $arr )`, `array_key_last( $arr )`
- **PHP:** 7.3, or any PHP with `Requires at least` 5.9 or higher (WordPress polyfill)
- **Why:** these read one key directly, without moving the array's internal pointer or building the whole key list.
- **Use when:** the old code only wants the key.
- **Not when / at the edges:** if later code relies on the pointer that `reset()` or `end()` moved, keep that call.
- **Action:** apply

## Use the ??= operator

- **Pattern:** `if ( ! isset( $x ) ) { $x = $default; }`, or `$x = $x ?? $default;`
- **Search hint:** `if\s*\(\s*!\s*isset\(`
- **Modern:** `$x ??= $default;`
- **PHP:** 7.4
- **Why:** it sets the value only when it's missing or null, and you write the variable once, which matters for long array keys.
- **Use when:** the block does nothing but the assignment.
- **Not when / at the edges:** not on request superglobals (`$_GET`, `$_POST`). Writing to them hides where the value came from.
- **Action:** apply

## Use an arrow function

- **Pattern:** a closure whose body is a single `return` of an expression
- **Search hint:** `function\s*\(` followed by a one-line `return`
- **Modern:** `fn ( $title ) => strtoupper( $title )`
- **PHP:** 7.4
- **Why:** an arrow function is a one-expression closure that reads outside variables without a `use` list, so short callbacks read as one line.
- **Use when:** the closure has one `return` and nothing else. This includes closures already passed to `add_action()` or `add_filter()`.
- **Not when / at the edges:** never turn a named or array callback into an arrow function (see the hooks guardrail). Skip closures that change a `use ( &$var )` reference, since arrow functions capture by value.
- **Action:** apply

## Use str_contains(), str_starts_with(), or str_ends_with()

- **Pattern:** `false !== strpos( $h, $n )`, `strpos( $h, $n ) !== false`, `0 === strpos( $h, $n )`, `substr( $h, -strlen( $n ) ) === $n`
- **Search hint:** `strpos\(|stripos\(|substr\(.*strlen\(`
- **Modern:** `str_contains( $h, $n )`, `str_starts_with( $h, $n )`, `str_ends_with( $h, $n )`
- **PHP:** 8.0, or any PHP with `Requires at least` 5.9 or higher (WordPress polyfill)
- **Why:** these return true or false, so you skip the `!== false` check that's easy to get wrong when the match is at position 0.
- **Use when:** the result is only compared to `false` or `0`.
- **Not when / at the edges:** keep `stripos()` (case-insensitive) as is, since these three are case-sensitive. Keep `strpos()` when the position itself is used.
- **Action:** apply

## Replace switch with match

- **Pattern:** a `switch` where every case returns a value or assigns to the same variable
- **Search hint:** `switch\s*\(`
- **Modern:** `return match ( $status ) { 'a' => ..., default => ..., };`
- **PHP:** 8.0
- **Why:** `match` compares with `===`, returns a value, and has no `break` to forget.
- **Use when:** every case returns or assigns one variable, and there's a `default`.
- **Not when / at the edges:** without a `default`, an unmatched value throws an error and can take the page down, so skip it. Skip cases that fall through on purpose or run several statements. `===` also means `'1'` no longer matches `1`, so check where the value comes from.
- **Action:** apply

## Use constructor property promotion

- **Pattern:** a constructor that only assigns its parameters to properties of the same name
- **Search hint:** `function __construct\(`, then read the body
- **Modern:** `public function __construct( private $option_name, private $per_page ) {}`
- **PHP:** 8.0
- **Why:** you write each property's name once instead of three times, so the declaration and the assignment can't drift apart.
- **Use when:** the property is declared in this class and only set from the parameter.
- **Not when / at the edges:** skip properties a core parent class declares (see the core parent classes guardrail). Skip a property whose declaration has a default other than the parameter's.
- **Action:** apply

## Use the nullsafe operator ?->

- **Pattern:** `$x ? $x->prop : null`, `null !== $x ? $x->method() : null`
- **Search hint:** `\?\s*\$\w+->`
- **Modern:** `$x?->prop`
- **PHP:** 8.0
- **Why:** `?->` reads the property or calls the method only when the object isn't null, and gives null otherwise.
- **Use when:** the value is an object or `null`, and the fallback is `null`.
- **Not when / at the edges:** see the return values guardrail. Never for `false` or `WP_Error` returns, and never when the fallback is something other than `null` (`$user ? $user->ID : 0`).
- **Action:** apply

## Use first-class callable syntax

- **Pattern:** `'strtoupper'` or `array( $this, 'format' )` passed to a function that calls it once
- **Search hint:** `array_map\(|array_filter\(|usort\(|array_walk\(|call_user_func`
- **Modern:** `array_map( strtoupper(...), $names )`
- **PHP:** 8.1
- **Why:** `foo(...)` passes the function itself instead of its name in a string. Your editor can follow it, and a typo fails right away.
- **Use when:** the callback goes to a plain PHP function like `array_map()` or `usort()`.
- **Not when / at the edges:** never with `add_action()`, `add_filter()`, `add_shortcode()`, `register_*_hook()`, or anything else that can be unhooked (see the hooks guardrail).
- **Action:** apply

## Make the property readonly

- **Pattern:** a private property, or any property of a final class, set once in the constructor and never written again
- **Search hint:** read classes with a constructor
- **Modern:** `private readonly string $option_name;`
- **PHP:** 8.1
- **Why:** a readonly property can only be set once. PHP enforces it, so you can trust the value stays what the constructor set.
- **Use when:** private (or in a final class), set only in the constructor, and you can give it a type.
- **Not when / at the edges:** never on public properties, since other code may write to them. Protected properties in a class that isn't final are suggest only: on PHP 8.1 to 8.3, a child class can't set a readonly property its parent declares, and adding the type breaks any child that redeclares it. Never on properties a core parent class declares. Readonly needs a type, so only when the type is certain.
- **Action:** apply

## Use an enum

- **Pattern:** a group of related constants (`STATUS_PENDING`, `STATUS_DONE`), or the same magic strings repeated across files (`'pending'` in several places)
- **Search hint:** `const\s+[A-Z]+_` groups with a shared prefix; string literals that repeat across files
- **Modern:**

  ```php
  enum Status: string {
  	case Pending = 'pending';
  	case Done    = 'done';
  }
  ```

- **PHP:** 8.1
- **Why:** an enum lists every allowed value in one place, so a typo or an unknown value becomes an error instead of a silent bug.
- **Use when:** the values stay inside the plugin's own logic, like comparisons, `match`, and parameter types.
- **Not when / at the edges:** where values go into options, post meta, hooks, or REST responses, convert at the edge: `Status::Pending->value` going out, `Status::tryFrom( $raw )` coming back in. Public constants may be used by other plugins, so suggest only. The enum goes in its own file; see **Creating files** in `SKILL.md`.
- **Action:** apply when every value stays internal; suggest only when the constants are public or the values are stored or shared

## Add types to class constants

- **Pattern:** `const PER_PAGE = 10;` in a class or interface
- **Search hint:** `^\s*((final|abstract)\s+)?((public|protected|private)\s+)?const\s+[A-Za-z_][A-Za-z0-9_]*\s*=` (already-typed constants don't match)
- **Modern:** `const int PER_PAGE = 10;`
- **PHP:** 8.3
- **Why:** a typed constant keeps its type in every child class and interface that overrides it.
- **Use when:** private constants, or constants in a final class.
- **Not when / at the edges:** a public or protected constant that a child class or add-on might override with another type. Suggest only there.
- **Action:** apply for private constants and final classes; suggest only otherwise
