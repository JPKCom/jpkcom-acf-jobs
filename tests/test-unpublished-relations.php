<?php
/**
 * Companies, locations and jobs that are not published stay off the website.
 *
 * The field groups and the callbacks are the real ones; get_field() is a small
 * model of ACF: the stored value runs through acf/format_value, where ACF itself
 * turns IDs into posts of any status at priority 10.
 *
 * Red against 1.5.12: includes/unpublished-relations.php does not exist, and a
 * draft, private or trashed company comes back like a published one.
 *
 * Run with:
 *     php tests/test-unpublished-relations.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.6.0
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );
define( 'WPINC', 'wp-includes' );

$root = dirname( __DIR__ );
$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

// --- WordPress and ACF ---------------------------------------------------------

$GLOBALS['hooks']   = [];
$GLOBALS['groups']  = [];
$GLOBALS['request'] = [];
$GLOBALS['status']  = [ 11 => 'publish', 12 => 'draft', 13 => 'private', 14 => 'pending', 15 => 'future', 16 => 'trash', 17 => 'publish', 18 => 'auto-draft' ];

class WP_Post {
	public function __construct( public int $ID ) {}
}
function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][ $priority ][] = [ $cb, $args ];
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb, $priority, $args );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	$callbacks = $GLOBALS['hooks'][ $hook ] ?? [];
	ksort( $callbacks );
	foreach ( $callbacks as $group ) {
		foreach ( $group as [ $cb, $args ] ) {
			$value = $cb( ...array_slice( [ $value, ...$more ], 0, $args ) );
		}
	}
	return $value;
}
function __( string $text, string $domain = '' ): string {
	return $text;
}
function is_admin(): bool {
	return $GLOBALS['request']['admin'] ?? false;
}
function wp_doing_ajax(): bool {
	return $GLOBALS['request']['ajax'] ?? false;
}
function current_user_can( mixed ...$args ): bool {
	return $GLOBALS['request']['editor'] ?? false;
}
function get_post_status( mixed $id = null ): string|false {
	return $id === 0 ? 'publish' : ( $GLOBALS['status'][ $id ] ?? false ); // 0 is the current post.
}
function _prime_post_caches( array $ids, bool $terms = true, bool $meta = true ): void {}
function acf_idval( mixed $value ): int {
	if ( is_object( $value ) ) {
		return (int) ( $value->ID ?? 0 );
	}
	return is_numeric( $value ) ? (int) $value : 0;
}
function acf_add_local_field_group( array $group ): void {
	$GLOBALS['groups'][] = $group;
}

// As class-acf-field-post_object.php, format_value().
add_filter( 'acf/format_value', static function ( mixed $value, mixed $post_id, array $field ): mixed {
	if ( ! in_array( $field['type'], [ 'post_object', 'relationship' ], true ) ) {
		return $value;
	}
	if ( empty( $value ) ) {
		return false;
	}
	$posts = array_values( array_filter( array_map( 'intval', (array) $value ), static fn( int $id ): bool => isset( $GLOBALS['status'][ $id ] ) ) );
	if ( $field['return_format'] === 'object' ) {
		$posts = array_map( static fn( int $id ): WP_Post => new WP_Post( $id ), $posts );
	}
	return empty( $field['multiple'] ) ? current( $posts ) : $posts;
}, 10, 3 );

if ( is_file( "{$root}/includes/unpublished-relations.php" ) ) {
	require_once "{$root}/includes/unpublished-relations.php";
}

require_once "{$root}/includes/acf-field_groups.php";
apply_filters( 'acf/include_fields', '' );
apply_filters( 'acf/init', '' );

/** All fields of the plugin, sub fields included. */
function all_fields( array $fields ): array {
	$out = [];
	foreach ( $fields as $field ) {
		$out[] = $field;
		$out   = array_merge( $out, all_fields( $field['sub_fields'] ?? [] ) );
	}
	return $out;
}
$fields = array_values( array_filter(
	all_fields( array_merge( ...array_column( $GLOBALS['groups'], 'fields' ) ) ),
	static fn( array $field ): bool => in_array( $field['type'], [ 'post_object', 'relationship' ], true )
) );

function formatted( mixed $value, array $field, array $request = [] ): mixed {
	$GLOBALS['request'] = $request;
	$GLOBALS['pagenow'] = $request['pagenow'] ?? 'index.php';
	return apply_filters( 'acf/format_value', $value, 1, $field );
}
function ids( mixed $value ): mixed {
	return is_array( $value ) ? array_map( static fn( mixed $p ): mixed => is_object( $p ) ? ( $p->ID ) : $p, $value ) : $value;
}

// --- Checks --------------------------------------------------------------------

$all = [ '12', '11', '13', '14', '15', '16', '18', '17', '999' ];

chk( 'the field groups have link fields on both sides', count( $fields ) === 4, json_encode( array_column( $fields, 'name' ) ) );

foreach ( $fields as $field ) {
	chk( "{$field['name']}: only published posts, as a list from 0", ids( formatted( $all, $field ) ) === [ 11, 17 ], json_encode( ids( formatted( $all, $field ) ) ) );
}

$field = $fields[0];

foreach ( [ 'draft' => '12', 'private' => '13', 'pending' => '14', 'scheduled' => '15', 'trashed' => '16', 'auto-draft' => '18', 'deleted' => '999' ] as $state => $id ) {
	chk( "nothing but a {$state} post: an empty list", formatted( [ $id ], $field ) === [], json_encode( formatted( [ $id ], $field ) ) );
}
chk( 'an empty field is an empty list too', formatted( '', $field ) === [] );
chk( 'the return format stays: posts', formatted( [ '11' ], $field )[0] instanceof WP_Post );
chk( 'the return format stays: IDs', formatted( $all, [ 'return_format' => 'id' ] + $field ) === [ 11, 17 ] );

$single = [ 'multiple' => 0 ] + $field;
chk( 'a field with one value returns the post itself', ( formatted( '11', $single )->ID ?? 0 ) === 11 );
chk( 'and false, as ACF does for an empty one, when it is unpublished', formatted( '12', $single ) === false );
chk( 'a broken stored value does not turn into the current post', formatted( [ '', '0', 'x' ], $field ) === [] );

chk( 'an editor sees the same', ids( formatted( $all, $field, [ 'editor' => true ] ) ) === [ 11, 17 ] );
chk( 'so does an AJAX request', ids( formatted( $all, $field, [ 'admin' => true, 'ajax' => true, 'pagenow' => 'admin-ajax.php' ] ) ) === [ 11, 17 ] );
chk( 'and admin-post.php', ids( formatted( $all, $field, [ 'admin' => true, 'pagenow' => 'admin-post.php' ] ) ) === [ 11, 17 ] );
chk( 'the screens of wp-admin show what is stored', ids( formatted( $all, $field, [ 'admin' => true, 'pagenow' => 'edit.php' ] ) ) === [ 12, 11, 13, 14, 15, 16, 18, 17 ] );

chk( 'a clone of the field is covered', ids( formatted( $all, [ 'key' => 'field_clone_' . $field['key'], '__key' => $field['key'] ] + $field ) ) === [ 11, 17 ] );
chk( 'link fields of other plugins are left alone', ids( formatted( [ '12' ], [ 'key' => 'field_other' ] + $field ) ) === [ 12 ] );
chk( 'an empty one of them too', formatted( '', [ 'key' => 'field_other' ] + $field ) === false );
chk( 'other field types are left alone', formatted( '12', [ 'key' => 'field_other', 'name' => 'x', 'type' => 'text' ] ) === '12' );

$saving = array_filter( array_keys( $GLOBALS['hooks'] ), static fn( string $hook ): bool => (bool) preg_match( '#^acf/(pre_)?(load|update)_#', $hook ) );
chk( 'nothing is hooked where ACF loads or saves a value', $saving === [], implode( ', ', $saving ) );

chk(
	'the main file loads the rule without the override lookup',
	str_contains( (string) file_get_contents( "{$root}/jpkcom-acf-jobs.php" ), "require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/unpublished-relations.php';" )
);

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
