# Fix before 8.3

Code that errors, warns, or is deprecated on PHP 8.3 or earlier. Every entry also has to pass `wordpress-guardrails.md`.

- **Breaks in** is the first PHP version where the old code warns, is deprecated, or fails. Use it as the `[version]` label.
- **Replacement needs** is the lowest PHP the fix runs on. When it's above the code's `Requires PHP`, report the item in group 3 with the version it needs, and don't apply it. Otherwise it goes in group 1.
- When a fix and a modernize rule match the same code, report only the fix.

## Removed functions

### Use foreach instead of each()

- **Pattern:** `while ( list( $key, $value ) = each( $arr ) )`, or `each( $arr )` on its own
- **Search hint:** `\beach\s*\(`
- **Modern:** `foreach ( $arr as $key => $value )`; for a lone `each()`, `key()` and `current()` followed by `next()`
- **Breaks in:** 7.2 · **Replacement needs:** any
- **Why:** `each()` was deprecated in PHP 7.2 and removed in 8.0, so the call is a fatal error.
- **Use when:** the loop walks the whole array.
- **Not when / at the edges:** if the code relies on the array's internal pointer being moved, use `key()`, `current()`, and `next()` instead of `foreach`.
- **Action:** apply

### Use an anonymous function instead of create_function()

- **Pattern:** `create_function( '$a', 'return $a * 2;' )`
- **Search hint:** `create_function\s*\(`
- **Modern:**

  ```php
  function ( $a ) {
  	return $a * 2;
  }
  ```

- **Breaks in:** 7.2 · **Replacement needs:** 5.3
- **Why:** `create_function()` built a function from a string with `eval()`, which was slow and easy to inject into. It was removed in PHP 8.0.
- **Use when:** always. Turn the code string into real code with the same behavior.
- **Not when / at the edges:** inside `add_action()` or `add_filter()`, the closure can't be unhooked, but neither could the `create_function()` result, so nothing is lost. If the code string is built from variables, suggest only.
- **Action:** apply

### Use preg_match() instead of ereg()

- **Pattern:** `ereg()`, `eregi()`, `ereg_replace()`, `eregi_replace()`, `split()`, `spliti()`
- **Search hint:** `\b(ereg|eregi|ereg_replace|eregi_replace|split|spliti)\s*\(`
- **Modern:** `preg_match()`, `preg_replace()`, `preg_split()`, with delimiters added and `i` for the case-insensitive ones
- **Breaks in:** 5.3 · **Replacement needs:** any
- **Why:** the `ereg` functions were removed in PHP 7.0. The `preg_` functions match the same patterns on every current PHP.
- **Use when:** the pattern has no POSIX-only syntax.
- **Not when / at the edges:** POSIX classes like `[[:alpha:]]` work in PCRE too, but check patterns that rely on POSIX longest-match behavior. Suggest only if unsure.
- **Action:** apply

### Use call_user_func() instead of call_user_method()

- **Pattern:** `call_user_method( 'method', $obj, $arg )`
- **Search hint:** `call_user_method(_array)?\s*\(`
- **Modern:** `call_user_func( array( $obj, 'method' ), $arg )`
- **Breaks in:** 5.3 · **Replacement needs:** any
- **Why:** `call_user_method()` was removed in PHP 7.0.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Use number_format() instead of money_format()

- **Pattern:** `money_format( '%i', $amount )`
- **Search hint:** `money_format\s*\(`
- **Modern:** `number_format( $amount, 2 )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** `money_format()` was removed in PHP 8.0, and it never worked on Windows.
- **Use when:** always, with a **Watch out** line.
- **Not when / at the edges:** `number_format()` doesn't add a currency symbol or follow the locale. Say so, and add the symbol back if the old format had one. For WooCommerce stores, suggest `wc_price()` instead.
- **Action:** apply

### Use nl2br( hebrev() ) instead of hebrevc()

- **Pattern:** `hebrevc( $text )`
- **Search hint:** `hebrevc\s*\(`
- **Modern:** `nl2br( hebrev( $text ) )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** `hebrevc()` was removed in PHP 8.0. Wrapping `hebrev()` in `nl2br()` gives the same output.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Use ini_restore( 'include_path' ) instead of restore_include_path()

- **Pattern:** `restore_include_path()`
- **Search hint:** `restore_include_path\s*\(`
- **Modern:** `ini_restore( 'include_path' )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** `restore_include_path()` was removed in PHP 8.0.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Use mb_convert_encoding() instead of utf8_encode() and utf8_decode()

- **Pattern:** `utf8_encode( $text )`, `utf8_decode( $text )`
- **Search hint:** `utf8_(en|de)code\s*\(`
- **Modern:** `mb_convert_encoding( $text, 'UTF-8', 'ISO-8859-1' )`, `mb_convert_encoding( $text, 'ISO-8859-1', 'UTF-8' )`
- **Breaks in:** 8.2 · **Replacement needs:** any, with the mbstring extension
- **Why:** both are deprecated in PHP 8.2. The names suggest any encoding, but they only convert ISO-8859-1. `mb_convert_encoding()` names both encodings, so you can see what happens.
- **Use when:** the code already calls other `mb_` functions, so it relies on mbstring already.
- **Not when / at the edges:** mbstring isn't on every host, and WordPress only polyfills a few `mb_` functions. If the code doesn't already use mbstring, suggest only, and say why.
- **Action:** apply when the code already uses `mb_` functions; suggest only otherwise

### Cast the Reflection object instead of calling export()

- **Pattern:** `ReflectionClass::export( 'Foo' )`
- **Search hint:** `Reflection\w*::export\s*\(`
- **Modern:** `echo new ReflectionClass( 'Foo' );`, or `(string) new ReflectionClass( 'Foo' )` when the second argument was `true`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** the Reflection `export()` methods were removed in PHP 8.0.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Use $_SERVER and the other superglobals

- **Pattern:** `$HTTP_GET_VARS`, `$HTTP_POST_VARS`, `$HTTP_SERVER_VARS`, `$HTTP_COOKIE_VARS`
- **Search hint:** `\$HTTP_\w+_VARS`
- **Modern:** `$_GET`, `$_POST`, `$_SERVER`, `$_COOKIE`
- **Breaks in:** 5.3 · **Replacement needs:** any
- **Why:** the long `$HTTP_*_VARS` arrays were removed in PHP 5.4, so the code gets an undefined variable instead of the request data.
- **Use when:** always.
- **Not when / at the edges:** keep `wp_unslash()` and sanitizing on the new code (see the input guardrail). If the old code had none, flag it.
- **Action:** apply

### Use preg_replace_callback() instead of the /e modifier

- **Pattern:** `preg_replace( '/(\d+)/e', 'strtoupper("$1")', $text )`
- **Search hint:** `preg_replace\s*\(\s*['"][^'"]*[^a-zA-Z'"][a-zA-Z]*e[a-zA-Z]*['"]`
- **Modern:**

  ```php
  preg_replace_callback(
  	'/(\d+)/',
  	function ( $m ) {
  		return strtoupper( $m[1] );
  	},
  	$text
  );
  ```

- **Breaks in:** 5.5 · **Replacement needs:** 5.3
- **Why:** the `/e` modifier ran the replacement as PHP code, which made it easy to inject code. PHP 7.0 removed it.
- **Use when:** the replacement code is a literal string.
- **Not when / at the edges:** if the replacement is built from variables, suggest only.
- **Action:** apply

### Use addslashes() instead of FILTER_SANITIZE_MAGIC_QUOTES

- **Pattern:** `filter_var( $value, FILTER_SANITIZE_MAGIC_QUOTES )`
- **Search hint:** `FILTER_SANITIZE_MAGIC_QUOTES`
- **Modern:** `addslashes( $value )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** the filter was removed in PHP 8.0. `addslashes()` does the same escaping.
- **Use when:** always.
- **Not when / at the edges:** if the value goes into SQL, also flag it: it should use `$wpdb->prepare()`.
- **Action:** apply

### Use time() instead of mktime() with no arguments

- **Pattern:** `mktime()`
- **Search hint:** `mktime\s*\(\s*\)`
- **Modern:** `time()`
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** PHP 8.0 requires at least one argument to `mktime()`. `time()` is the function made for the current timestamp.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

## Removed or changed syntax

### Rename the constructor to __construct()

- **Pattern:** a method named after its class (`function Legacy_Widget()`), and calls to a parent's old-style constructor (`parent::WP_Widget( ... )`, `$this->WP_Widget( ... )`, `parent::Parent_Class()`)
- **Search hint:** `function\s+(\w+)\s*\(` where the name matches the class name; `(parent::|\$this->)WP_Widget\s*\(`
- **Modern:** `public function __construct()`, and `parent::__construct( ... )` for the parent call
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** a method named after its class was the PHP 4 way to write a constructor. PHP 7.0 deprecates it, and PHP 8.0 treats it as a normal method, so the object never gets set up.
- **Use when:** the class isn't namespaced and has no `__construct()`. Always fix the parent call with it. For widgets, `parent::WP_Widget()` has been deprecated in WordPress since 4.3.
- **Not when / at the edges:** if other code calls the old method by name (`$obj->Legacy_Widget()`), keep a small method with that name that calls `$this->__construct()`, and say so.
- **Action:** apply

### Use [] instead of {} for offsets

- **Pattern:** `$str{0}`, `$arr{$key}`
- **Search hint:** `\$\w+(->\w+)?\{[^}]*\}` outside a double-quoted string
- **Modern:** `$str[0]`, `$arr[ $key ]`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** curly-brace offsets were deprecated in PHP 7.4 and removed in 8.0. On 8.0, the file fails to parse, so nothing in it runs.
- **Use when:** always.
- **Not when / at the edges:** don't touch `{$var}` inside double-quoted strings. That's interpolation, not an offset.
- **Action:** apply

### Add parentheses to the nested ternary

- **Pattern:** `$a ? $b : $c ? $d : $e`
- **Search hint:** two `?` and two `:` in one expression with no parentheses
- **Modern:** `( $a ? $b : $c ) ? $d : $e`, matching how PHP has always read it
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** PHP read nested ternaries left to right, the opposite of most languages. PHP 8.0 makes the unparenthesized form an error.
- **Use when:** always. Keep the old behavior, even if it looks like a bug.
- **Not when / at the edges:** if the old behavior looks like a bug, add the parentheses that keep it, and mention it in a **Watch out** line.
- **Action:** apply

### Use {$var} in string interpolation

- **Pattern:** `"Hello ${name}"`, `"${arr['key']}"`
- **Search hint:** `\$\{`
- **Modern:** `"Hello {$name}"`, `"{$arr['key']}"`
- **Breaks in:** 8.2 · **Replacement needs:** any
- **Why:** the `${var}` form inside strings is deprecated in PHP 8.2. `{$var}` does the same thing.
- **Use when:** always.
- **Not when / at the edges:** inside SQL, change only the interpolation. Keep `$wpdb->prepare()` exactly as it is, and flag the query if it isn't prepared.
- **Action:** apply

### Use the short cast names

- **Pattern:** `(real) $x`, `(unset) $x`
- **Search hint:** `\(\s*(real|unset)\s*\)`
- **Modern:** `(float) $x`; for `(unset) $x`, `null`
- **Breaks in:** 7.2 for `(unset)`, 7.4 for `(real)` · **Replacement needs:** any
- **Why:** both casts were removed in PHP 8.0. `(unset)` always gave `null`.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Remove the & from the call

- **Pattern:** `my_function( &$value )` at the call site
- **Search hint:** `\w\s*\([^)]*&\$`, excluding function declarations
- **Modern:** `my_function( $value )`
- **Breaks in:** 5.4 · **Replacement needs:** any
- **Why:** passing `&$var` at call time was removed in PHP 5.4 and is a fatal error. If the function needs a reference, its own definition asks for one.
- **Use when:** the function's definition already takes `&$param`.
- **Not when / at the edges:** the hint also finds valid references that aren't call-time: `foreach ( $items as &$item )`, closure `use ( &$total )`, `array( &$value )`, and `&$param` in a function declaration. Skip those. If the called function's definition doesn't take a reference, the code relied on it. Suggest only, and say the function's parameter needs the `&`.
- **Action:** apply

### Remove the 0 from break or continue

- **Pattern:** `break 0;`, `continue 0;`
- **Search hint:** `\b(break|continue)\s+0\s*;`
- **Modern:** `break;`, `continue;`
- **Breaks in:** 5.4 · **Replacement needs:** any
- **Why:** PHP 5.4 stopped accepting a 0 and treats it as a fatal error.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Use return instead of break outside a loop

- **Pattern:** `break;` in a function body, outside any loop or `switch`
- **Search hint:** `\bbreak\s*;`, then check what encloses it
- **Modern:** `return;`
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** a `break` outside a loop or `switch` is a fatal error in PHP 7.0.
- **Use when:** the code meant to stop the function.
- **Not when / at the edges:** in an included file outside a function, `return;` stops the include. Check that's what's meant.
- **Action:** apply

### Fix list() for PHP 7

- **Pattern:** `list() = $arr;` with no variables, or `list( $a, $b ) = $string;`
- **Search hint:** `list\s*\(\s*\)`, and `list\s*\(` assigned from a string
- **Modern:** at least one variable in `list()`; `list( $a, $b ) = str_split( $string );`
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** an empty `list()` is a fatal error in PHP 7.0, and `list()` no longer splits a string, so every variable ends up null.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Keep one default in the switch

- **Pattern:** a `switch` with two `default:` labels
- **Search hint:** `default\s*:` twice inside one `switch`
- **Modern:** keep the last `default`, the one that ran
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** PHP 7.0 makes a second `default` a fatal error. Older PHP ran only the last one.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Wrap the variable variable in braces

- **Pattern:** `$$name['key']`, `$obj->$prop['key']`, `Foo::$name['key']()`
- **Search hint:** `\$\$\w+\[`, `->\$\w+\[`, `::\$\w+\[`
- **Modern:** `${$name['key']}`, `$obj->{$prop['key']}`, `Foo::{$name['key']}()`. These keep the PHP 5 meaning.
- **Breaks in:** 7.0 · **Replacement needs:** any
- **Why:** PHP 7.0 changed the order it reads these expressions. Braces spell out which part is the variable name, so the code means the same thing on every version.
- **Use when:** always. Keep the PHP 5 meaning.
- **Not when / at the edges:** none.
- **Action:** apply

### Rename the heredoc marker

- **Pattern:** a heredoc or nowdoc whose text has a line that starts with the closing marker word, possibly indented
- **Search hint:** `<<<\s*['"]?(\w+)`, then look for that word at the start of a line inside the text
- **Modern:** a marker the text never uses, like `HTML_END`
- **Breaks in:** 7.3 · **Replacement needs:** any
- **Why:** since PHP 7.3 the closing marker can be indented, so a line inside the text that starts with the marker ends the heredoc early.
- **Use when:** the marker appears in the text.
- **Not when / at the edges:** none.
- **Action:** apply

### Use break instead of continue in a switch

- **Pattern:** `continue;` directly inside a `switch` case, where the switch isn't in a loop meant to continue
- **Search hint:** `\bcontinue\s*;` inside a `switch`
- **Modern:** `break;`
- **Breaks in:** 7.3 · **Replacement needs:** any
- **Why:** inside a `switch`, `continue` acts like `break`. PHP 7.3 warns about it.
- **Use when:** always. `break;` keeps exactly what the code does today.
- **Not when / at the edges:** if the switch is inside a loop and the code looks like it meant to skip to the next iteration, add a **Watch out** line suggesting `continue 2;`. Don't apply that, because it changes what the code does.
- **Action:** apply

## Changed function calls

### Pass the separator to implode() first

- **Pattern:** `implode( $parts, ', ' )`, `join( $parts, ', ' )`
- **Search hint:** `\b(implode|join)\s*\(\s*\$`
- **Modern:** `implode( ', ', $parts )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** array-first was deprecated in PHP 7.4 and removed in 8.0, so the call throws an error.
- **Use when:** the first argument is the array.
- **Not when / at the edges:** `implode( $parts )` with only the array is fine and stays.
- **Action:** apply

### Use wp_parse_str() instead of parse_str() with no result

- **Pattern:** `parse_str( $query );`
- **Search hint:** `parse_str\s*\([^,)]*\)`
- **Modern:** `wp_parse_str( $query, $args );`, then read from `$args`
- **Breaks in:** 7.2 · **Replacement needs:** any
- **Why:** without a result array, `parse_str()` creates variables in the current scope, which can overwrite ones you have. PHP 8.0 requires the result. `wp_parse_str()` also runs the `wp_parse_str` filter.
- **Use when:** always. Update the code that read the created variables to read from the array.
- **Not when / at the edges:** if you can't tell which variables later code reads, suggest only.
- **Action:** apply

### Pass a real expression to assert()

- **Pattern:** `assert( '$x > 0' )`
- **Search hint:** `assert\s*\(\s*['"]`
- **Modern:** `assert( $x > 0 )`
- **Breaks in:** 7.2 · **Replacement needs:** any
- **Why:** a string passed to `assert()` used to run as code with `eval()`. That was removed in PHP 8.0.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Fix get_class() with null or no arguments

- **Pattern:** `get_class( $maybe_null )`, `get_class()`, `get_parent_class()`
- **Search hint:** `get_(parent_)?class\s*\(\s*(\$\w+)?\s*\)`
- **Modern:** `null !== $obj ? get_class( $obj ) : ''`; inside a class, `self::class` for `get_class()` and `parent::class` for `get_parent_class()`
- **Breaks in:** 7.2 for null, 8.3 for no arguments · **Replacement needs:** any for the null check; 5.5 for `self::class`
- **Why:** null throws a `TypeError` in PHP 8.0, and calling with no arguments is deprecated in 8.3.
- **Use when:** the value can be null, or there are no arguments.
- **Not when / at the edges:** don't add a null check where the value can't be null. On PHP before 7.2, `get_class( null )` inside a class returned that class's name. If the code relied on that, use `self::class` for the null case instead of `''`, and add a **Watch out** line.
- **Action:** apply

### Use property_exists() on objects

- **Pattern:** `array_key_exists( 'prop', $object )`
- **Search hint:** `array_key_exists\s*\(`, where the second argument is an object
- **Modern:** `property_exists( $object, 'prop' )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** `array_key_exists()` on an object was deprecated in PHP 7.4 and removed in 8.0.
- **Use when:** the second argument is clearly an object, such as a `WP_Post` or the result of `json_decode()` without `true`.
- **Not when / at the edges:** if it could be an array or an object, suggest only.
- **Action:** apply

### Pass -1 as the preg_split() limit

- **Pattern:** `preg_split( $pattern, $text, null, $flags )`
- **Search hint:** `preg_split\s*\([^)]*,\s*null\s*,`
- **Modern:** `preg_split( $pattern, $text, -1, $flags )`
- **Breaks in:** 8.1 · **Replacement needs:** any
- **Why:** passing null to a built-in that expects an int is deprecated in PHP 8.1. `-1` means no limit, which is what null was doing.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Move the encoding to the fourth argument of mb_strrpos()

- **Pattern:** `mb_strrpos( $haystack, $needle, 'UTF-8' )`
- **Search hint:** `mb_strrpos\s*\([^,]+,[^,]+,\s*['"]`
- **Modern:** `mb_strrpos( $haystack, $needle, 0, 'UTF-8' )`
- **Breaks in:** 7.4 · **Replacement needs:** any
- **Why:** the encoding as the third argument was removed in PHP 8.0. The offset goes third and the encoding fourth.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

### Make constants case-sensitive

- **Pattern:** `define( 'MY_CONST', 1, true );`, and constants used with a different case than they were defined with
- **Search hint:** `define\s*\([^)]*,\s*true\s*\)`
- **Modern:** `define( 'MY_CONST', 1 );`, with every use matching that case
- **Breaks in:** 7.3 · **Replacement needs:** any
- **Why:** case-insensitive constants were deprecated in PHP 7.3 and removed in 8.0.
- **Use when:** always. Fix the uses in this codebase to match.
- **Not when / at the edges:** other plugins may use the constant in another case. Mention it in a **Watch out** line.
- **Action:** apply

### Pass the needle as a string

- **Pattern:** `strpos( $haystack, 5 )`, or a needle that holds an int
- **Search hint:** `(strpos|stripos|strrpos|strstr|strchr|stristr)\s*\([^,]+,\s*\d+`
- **Modern:** `strpos( $haystack, '5' )`, or `(string) $needle`
- **Breaks in:** 7.3 · **Replacement needs:** any
- **Why:** before PHP 8.0, a number needle was treated as a character code, so `5` searched for a different character. PHP 8.0 searches for the digits. Casting it to a string means the same thing on every version.
- **Use when:** the needle is a number and the code means the digits.
- **Not when / at the edges:** if it clearly meant a character code, use `chr( $code )` instead.
- **Action:** apply

### Put the port in the LDAP URI

- **Pattern:** `ldap_connect( $host, $port )`
- **Search hint:** `ldap_connect\s*\([^,)]+,`
- **Modern:** `ldap_connect( "ldap://{$host}:{$port}" )`
- **Breaks in:** 8.3 · **Replacement needs:** any
- **Why:** a separate host and port is deprecated in PHP 8.3. A single URI does the same thing.
- **Use when:** always. Keep `ldaps://` if the old code used it.
- **Not when / at the edges:** none.
- **Action:** apply

### Use a standard version_compare() operator

- **Pattern:** `version_compare( $a, $b, 'gte' )`
- **Search hint:** `version_compare\s*\(`, with a third argument
- **Modern:** one of `<`, `lt`, `<=`, `le`, `>`, `gt`, `>=`, `ge`, `==`, `eq`, `!=`, `<>`, `ne`
- **Breaks in:** 8.1 · **Replacement needs:** any
- **Why:** PHP 8.1 throws an error for any other operator, where older versions returned null.
- **Use when:** the operator isn't in that list.
- **Not when / at the edges:** check what the old code did with the null it got back. It may have always been false.
- **Action:** apply

### Remove extra arguments to built-in functions

- **Pattern:** a built-in function called with more arguments than it accepts
- **Search hint:** none; check calls while reading the code
- **Modern:** the same call without the extra arguments
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** built-in functions throw an `ArgumentCountError` for extra arguments since PHP 8.0. They were ignored before.
- **Use when:** the function is a PHP built-in and the signature is certain.
- **Not when / at the edges:** WordPress functions and user functions accept extra arguments through `func_get_args()`. Leave those alone.
- **Action:** apply

### Add FilesystemIterator::SKIP_DOTS

- **Pattern:** `new FilesystemIterator( $dir, $flags )` without `SKIP_DOTS`
- **Search hint:** `new\s+FilesystemIterator\s*\(`
- **Modern:** `new FilesystemIterator( $dir, $flags | FilesystemIterator::SKIP_DOTS )`
- **Breaks in:** 8.2 · **Replacement needs:** any
- **Why:** before PHP 8.2, `FilesystemIterator` always skipped `.` and `..`. Now it only does with `SKIP_DOTS`.
- **Use when:** a flags argument is passed. With no flags, `SKIP_DOTS` is already the default.
- **Not when / at the edges:** none.
- **Action:** apply

### Use a number in the math

- **Pattern:** arithmetic on a string literal that isn't fully numeric, like `'5 apples' + 1`, or `'' * 2`
- **Search hint:** none; check while reading the code
- **Modern:** the number it stood for, or `(int)` / `(float)` on a variable
- **Breaks in:** 7.1 · **Replacement needs:** any
- **Why:** math on a non-numeric string warns since PHP 7.1 and throws a `TypeError` in some cases since 8.0.
- **Use when:** the value is a literal, or the code clearly expects a number.
- **Not when / at the edges:** for values from requests or the database, suggest an explicit cast or `absint()` instead of rewriting.
- **Action:** apply

### Start with an array, not a string

- **Pattern:** `$list = ''; $list[] = $item;`
- **Search hint:** `=\s*''\s*;`, then `[] =` on the same variable
- **Modern:** `$list = array();`
- **Breaks in:** 7.1 · **Replacement needs:** any
- **Why:** using `[] =` on a string is a fatal error since PHP 7.1. Older PHP turned the empty string into an array.
- **Use when:** the variable starts as an empty string and is only used as an array.
- **Not when / at the edges:** none.
- **Action:** apply

### Escape the - in the regex

- **Pattern:** a `-` in a character class that could be read as a range, like `[\w-.]`
- **Search hint:** `\[[^\]]*\\[wdsWDS]-[^\]]*\]` in `preg_` patterns
- **Modern:** `[\w\-.]`, or move the `-` to the end: `[\w.-]`
- **Breaks in:** 7.3 · **Replacement needs:** any
- **Why:** PHP 7.3 moved to a stricter regex engine, and an ambiguous `-` now makes the pattern fail.
- **Use when:** always.
- **Not when / at the edges:** none.
- **Action:** apply

## Class and signature rules

### Put optional parameters after required ones

- **Pattern:** `function save( $args = array(), $id )`
- **Search hint:** `function\s+\w*\s*\([^)]*=[^,)]*,\s*\$\w+\s*[,)]`
- **Modern:** `function save( $args = array(), $id = null )`
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** a default before a required parameter can never be used, and PHP 8.0 deprecates that order. Giving the later parameter a default too clears it without changing any call.
- **Use when:** always. Don't reorder the parameters, since that breaks callers.
- **Not when / at the edges:** for a method that overrides a core class's method, match core's signature instead.
- **Action:** apply

### Remove the parent:: call with no parent

- **Pattern:** `parent::__construct()` or `parent::method()` in a class that doesn't extend anything
- **Search hint:** `parent::`, then check the class declaration
- **Modern:** remove the call
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** there's no parent method to call, and PHP 8.0 makes it an error.
- **Use when:** the class has no `extends`.
- **Not when / at the edges:** `parent::` written inside a trait is fine, because it refers to the parent of whichever class uses the trait. Leave those alone.
- **Action:** apply

### Match the parent method's signature

- **Pattern:** a child method whose parameters don't match the method it overrides, as in `function widget( $args )` in a `WP_Widget` child
- **Search hint:** classes with `extends`, then compare overridden methods to the parent
- **Modern:** the parent's parameters exactly
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** PHP 8.0 makes incompatible signatures a fatal error.
- **Use when:** the parent is a core class or a class in this codebase. Change the child, never the parent.
- **Not when / at the edges:** see the core parent classes guardrail. For a parent in another plugin you can't see, suggest only.
- **Action:** apply

### Drop final from the private method

- **Pattern:** `final private function helper()`
- **Search hint:** `final\s+private\s+function`
- **Modern:** `private function helper()`
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** child classes can't see a private method, so `final` doesn't stop anything. PHP 8.0 warns about it.
- **Use when:** always. Leave `final private function __construct()` alone, since that one still means something.
- **Not when / at the edges:** none.
- **Action:** apply

### Make __set_state() static

- **Pattern:** `public function __set_state( $props )`
- **Search hint:** `function\s+__set_state`
- **Modern:** `public static function __set_state( $props )`
- **Breaks in:** 8.0 · **Replacement needs:** any
- **Why:** PHP calls `__set_state()` on the class, not on an object, and PHP 8.0 requires it to be static.
- **Use when:** always.
- **Not when / at the edges:** if the body uses `$this`, suggest only.
- **Action:** apply

### Type the exception handler with Throwable

- **Pattern:** `set_exception_handler( function ( Exception $e ) { ... } )`, or a named handler typed `Exception`
- **Search hint:** `set_exception_handler\s*\(`
- **Modern:** `function ( Throwable $e )` when `Requires PHP` is 7.0 or higher; `function ( $e )` below 7.0
- **Breaks in:** 7.0 · **Replacement needs:** 7.0 for `Throwable`; any for dropping the type
- **Why:** since PHP 7.0, the handler also gets `Error` objects, which aren't `Exception`s. Typing it `Exception` makes the handler itself fail on the errors it's meant to catch.
- **Use when:** always. At 7.0 or higher, type it `Throwable`. Below 7.0, the handler is already broken on any PHP 7+ host, so drop the type in group 1, and list `Throwable` in group 3 as the change to make when the minimum reaches 7.0.
- **Not when / at the edges:** dropping the type is only safe when the handler body calls methods that both `Exception` and `Error` have (`getMessage()`, `getCode()`, `getFile()`, `getLine()`, `getTrace()`, `getTraceAsString()`, `getPrevious()`). If it calls anything else, or passes `$e` to code that expects an `Exception`, suggest only.
- **Action:** apply
