<?php
/**
 * Only ACF field keys are copied to a WPML translation.
 *
 * Red against 1.5.12: one of the two hooks copied every hidden meta value the
 * translation did not have, with the SEO texts of the original among them and
 * arrays broken by a second serialization.
 *
 * Run with:
 *     php tests/test-wpml-field-keys.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.6.0
 */

declare(strict_types=1);

define( 'WPINC', 'wp-includes' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

class SitePress {}

$GLOBALS['hooks'] = [];
$GLOBALS['meta']  = [];

function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][] = [ $cb, $args ];
	return true;
}
function get_post_type( mixed $post = null ): string {
	return 'job';
}
function get_post( mixed $id = null ): object {
	return (object) [ 'ID' => $id, 'post_type' => 'job' ];
}
// As in core: all values as stored, or one value unserialized.
function get_post_meta( mixed $id, string $key = '', bool $single = false ): mixed {
	if ( $key === '' ) {
		return array_map( static fn( mixed $value ): array => [ is_array( $value ) ? serialize( $value ) : $value ], $GLOBALS['meta'][ $id ] ?? [] );
	}
	return $GLOBALS['meta'][ $id ][ $key ] ?? '';
}
function update_post_meta( mixed $id, string $key, mixed $value ): bool {
	$GLOBALS['meta'][ $id ][ $key ] = $value;
	return true;
}

require_once dirname( __DIR__ ) . '/includes/wpml-acf-field-keys-fix.php';

$original = [
	'job_type'                     => [ 'FULL_TIME' ],
	'_job_type'                    => 'field_68dcf0a1b2c3d',
	'_job_company'                 => 'field_68dcfa03be81e',
	'_group_sub'                   => 'field_abc_field_def',
	'field_like'                   => 'field_68dcf0a1b2c3d',
	'_thumbnail_id'                => '77',
	'_yoast_wpseo_title'           => 'SEO title of the original',
	'_other_array'                 => [ 'a' => 1 ],
	'_note'                        => 'field_68 and more text',
	'_line'                        => "field_68dcf0a1b2c3d\n",
	'_edit_lock'                   => '1:1',
	'_field_group'                 => 'group_68dcf0a1b2c3d',
];

foreach ( [ 'wpml_pro_translation_completed', 'wpml_translation_job_saved' ] as $hook ) {

	$GLOBALS['meta'] = [ 1 => $original, 2 => [ '_job_company' => 'field_kept' ] ];

	foreach ( $GLOBALS['hooks'][ $hook ] ?? [] as [ $cb, $args ] ) {
		$cb( ...array_slice( [ 2, [], (object) [ 'original_doc_id' => '1' ] ], 0, $args ) );
	}

	chk( "{$hook}: the missing field keys are copied, nothing else", $GLOBALS['meta'][2] == [
		'_job_company' => 'field_kept',
		'_job_type'    => 'field_68dcf0a1b2c3d',
		'_group_sub'   => 'field_abc_field_def',
	], json_encode( $GLOBALS['meta'][2] ) );

	$GLOBALS['meta'] = [ 1 => $original, 2 => [] ];
	$error           = '';
	try {
		foreach ( $GLOBALS['hooks'][ $hook ] ?? [] as [ $cb, $args ] ) {
			$cb( ...array_slice( [ 2, [], null ], 0, $args ) );
			$cb( ...array_slice( [ 2, [], (object) [] ], 0, $args ) );
		}
	} catch ( Throwable $e ) {
		$error = $e->getMessage();
	}
	chk( "{$hook}: a job without an original changes nothing", $error === '' && $GLOBALS['meta'][2] === [], $error );
}

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
