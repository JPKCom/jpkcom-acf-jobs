<?php
/**
 * jpkcom_render_acf_fields() with every kind of value ACF returns.
 *
 * Red against 1.5.12: a taxonomy, post object or user field ends in "Object of
 * class WP_Term could not be converted to string", and nested objects are printed
 * with all their properties, the password hash of a user included.
 *
 * Run with:
 *     php tests/test-helpers.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.6.0
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

class WP_Term {
	public function __construct( public int $term_id, public string $name, public string $slug = 'SECRET-slug' ) {}
}
class WP_Post {
	public string $post_password = 'SECRET-password';
	public string $post_type     = 'job';
	public function __construct( public int $ID, public string $post_title ) {}
}
class WP_User {
	public object $data;
	public function __construct( public int $ID, public string $display_name ) {
		$this->data = (object) [ 'user_pass' => 'SECRET-hash' ];
	}
}
class Unknown {
	public string $token = 'SECRET-token';
}

foreach ( [ 'esc_html', 'esc_attr', 'esc_url', 'wp_kses_post', '__', 'esc_html__', 'do_shortcode' ] as $name ) {
	eval( "function {$name}( string \$text, string \$domain = '' ): string { return \$text; }" );
}
function esc_html_e( string $text, string $domain = '' ): void {
	echo $text;
}
function is_wp_error( mixed $thing ): bool {
	return false;
}
function get_term( mixed $id ): ?WP_Term {
	return $id === 7 ? new WP_Term( 7, 'Term seven' ) : null;
}
function wp_json_encode( mixed $data, int $flags = 0 ): string|false {
	return json_encode( $data, $flags );
}
function get_post( mixed $post = null ): WP_Post {
	return $GLOBALS['post'];
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/?p=' . $post;
}
function get_the_ID(): int {
	return 1;
}
function get_post_type( mixed $post = null ): string {
	return 'job';
}
function post_password_required( mixed $post = null ): bool {
	return $GLOBALS['locked'];
}
function get_fields( mixed $post_id = false ): array {
	return [ 'field' => $GLOBALS['value'] ];
}
function get_field_object( string $name, mixed ...$args ): array {
	return [ 'name' => 'field', 'label' => 'Label', 'type' => $GLOBALS['type'], 'key' => 'field_x' ];
}
function acf_get_field_groups( mixed ...$args ): array {
	return [];
}
function acf_get_field( mixed ...$args ): false {
	return false;
}

$GLOBALS['post']   = new WP_Post( 1, 'Job' );
$GLOBALS['locked'] = false;

require_once dirname( __DIR__ ) . '/includes/helpers.php';

function render( string $type, mixed $value ): string {
	$GLOBALS['type']  = $type;
	$GLOBALS['value'] = $value;
	ob_start();
	try {
		jpkcom_render_acf_fields();
	} catch ( Throwable $e ) {
		echo ' THROWN: ' . $e->getMessage();
	}
	return (string) ob_get_clean();
}

$term = new WP_Term( 3, 'Full time' );
$post = new WP_Post( 5, 'ACME' );
$user = new WP_User( 9, 'Jane' );

$cases = [
	'taxonomy, one term object'       => [ 'taxonomy', $term, 'Full time' ],
	'taxonomy, several'               => [ 'taxonomy', [ $term, new WP_Term( 4, 'Part time' ) ], 'Part time' ],
	'post object, several'            => [ 'post_object', [ $post ], 'ACME' ],
	'post object, one'                => [ 'post_object', $post, 'ACME' ],
	'relationship'                    => [ 'relationship', [ $post ], 'ACME' ],
	'user object'                     => [ 'user', $user, 'Jane' ],
	'user, several'                   => [ 'user', [ $user ], 'Jane' ],
	'user as an array'                => [ 'user', [ 'ID' => 9, 'display_name' => 'Jane' ], 'Jane' ],
	'object of an unknown class'      => [ 'other', new Unknown(), '' ],
	'list of them'                    => [ 'other', [ new Unknown() ], '' ],
	'group with objects'              => [ 'group', [ 'a' => $term, 'b' => [ $post ], 'c' => $user ], 'ACME' ],
	'group in a group'                => [ 'group', [ 'a' => [ 'b' => [ 'c' => 'deep' ] ] ], 'deep' ],
	'group with a number and a switch' => [ 'group', [ 'a' => 12, 'b' => true ], '12' ],
	'repeater with objects'           => [ 'repeater', [ [ 'a' => $term, 'b' => [ $post, 'x' ], 'c' => 3, 'd' => null ] ], 'ACME, x' ],
	'objects deeper in an array'      => [ 'other', [ [ 'a' => [ 'b' => $user, 'c' => $post ] ] ], 'Jane' ],
	'text'                            => [ 'text', 'plain', 'plain' ],
	'number'                          => [ 'number', 5, '5' ],
];

foreach ( $cases as $label => [ $type, $value, $expected ] ) {
	$html = render( $type, $value );
	chk(
		$label,
		! str_contains( $html, 'THROWN' ) && ! str_contains( $html, 'SECRET' ) && ( $expected === '' || str_contains( $html, $expected ) ),
		trim( preg_replace( '/\s+/', ' ', $html ) )
	);
}

$GLOBALS['locked'] = true;
chk( 'nothing is printed for a post behind a password', render( 'text', 'plain' ) === '' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
