<?php
/**
 * A password-protected job shows nothing but its title until the password is entered.
 *
 * ACF's get_field() does not know post passwords, so every template, the JSON-LD
 * and the shortcode printed all fields of a protected job. This file renders the
 * real templates against a small model of WordPress and ACF: hooks that run, a
 * password cookie, and get_field() with ACF's short-circuit filter and its
 * value store (acf-value-functions.php, acf_get_value() and acf_format_value()).
 *
 * One process per mode, because WP_DEBUG, WP_CLI and XMLRPC_REQUEST are constants: the plugin's
 * templates, the debug templates, a theme that overrides templates with older
 * copies, a theme with its own markup, WP-CLI and XML-RPC.
 *
 * Run with:
 *     php tests/test-password-protection.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.5.10
 */

declare(strict_types=1);

$mode = $argv[1] ?? '';

if ( $mode === '' ) {
	$failed = 0;
	foreach ( [ 'plugin', 'debug', 'theme', 'markup', 'cli', 'xmlrpc' ] as $child ) {
		echo "\n=== {$child} ===\n";
		passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $child, $code );
		$failed += $code === 0 ? 0 : 1;
	}
	echo $failed === 0 ? "\npassword protection: all modes passed\n" : "\npassword protection: {$failed} mode(s) FAILED\n";
	exit( $failed === 0 ? 0 : 1 );
}

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', $mode === 'debug' );

if ( $mode === 'cli' ) {
	define( 'WP_CLI', true );
}
if ( $mode === 'xmlrpc' ) {
	define( 'XMLRPC_REQUEST', true );
}
define( 'JPKCOM_ACFJOBS_PLUGIN_PATH', $root . '/' );
define( 'WPMU_PLUGIN_DIR', $root . '/tests/fixtures/none' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

// --- Hooks -----------------------------------------------------------------

$GLOBALS['hooks'] = [];
$GLOBALS['stack'] = [];
$GLOBALS['filtered'] = [];

function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][ $priority ][] = [ $cb, $args ];
	return true;
}
function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	return add_filter( $hook, $cb, $priority, $args );
}
function apply_filters( string $hook, mixed $value, mixed ...$more ): mixed {
	$GLOBALS['stack'][]           = $hook;
	$GLOBALS['filtered'][ $hook ] = ( $GLOBALS['filtered'][ $hook ] ?? 0 ) + 1;
	$callbacks          = $GLOBALS['hooks'][ $hook ] ?? [];
	ksort( $callbacks );
	try {
		foreach ( $callbacks as $group ) {
			foreach ( $group as [ $cb, $args ] ) {
				$value = $cb( ...array_slice( [ $value, ...$more ], 0, $args ) );
			}
		}
	} finally {
		array_pop( $GLOBALS['stack'] );
	}
	return $value;
}
function do_action( string $hook ): void {
	apply_filters( $hook, '' );
}
function did_filter( string $hook ): int {
	return $GLOBALS['filtered'][ $hook ] ?? 0;
}
function doing_filter( ?string $hook = null ): bool {
	return in_array( $hook, $GLOBALS['stack'], true );
}
function doing_action( ?string $hook = null ): bool {
	return doing_filter( $hook );
}

// --- Posts, request, password ------------------------------------------------

class WP_Post {
	public string $post_status  = 'publish';
	public string $post_content = '';
	public function __construct( public int $ID, public string $post_type, public string $post_title, public string $post_password = '' ) {}
}
class WP_Term {}

$GLOBALS['posts'] = [
	1 => new WP_Post( 1, 'job', 'Open job' ),
	2 => new WP_Post( 2, 'job', 'Locked job', 'right' ),
	3 => new WP_Post( 3, 'job_company', 'SECRET-company' ),
	4 => new WP_Post( 4, 'job_location', 'SECRET-location' ),
	5 => new WP_Post( 5, 'job_company', 'Locked company', 'right' ),
	6 => new WP_Post( 6, 'page', 'Locked page', 'right' ),
	7 => new WP_Post( 7, 'job_location', 'Locked location', 'right' ),
	8 => new WP_Post( 8, 'revision', 'Locked job' ), // Of job 2. Core copies no password to a revision.
	9 => new WP_Post( 9, 'revision', 'Open job' ),   // Of job 1.
	10 => new WP_Post( 10, 'job_company', 'Other company', 'other' ),
	11 => new WP_Post( 11, 'job_location', 'Other location', 'other' ),
];

$GLOBALS['post']    = null;
$GLOBALS['loop']    = [];
$GLOBALS['cookie']  = '';   // The password this visitor has entered.
$GLOBALS['request'] = [ 'admin' => false, 'ajax' => false, 'rest' => false, 'cron' => false, 'editor' => false, 'single' => 0 ];

function get_post( mixed $post = null ): ?WP_Post {
	if ( $post instanceof WP_Post ) {
		return $post;
	}
	return $post === null || $post === 0 ? $GLOBALS['post'] : ( $GLOBALS['posts'][ (int) $post ] ?? null );
}
function post_password_required( mixed $post = null ): bool {
	$post = get_post( $post );
	return $post !== null && $post->post_password !== '' && $post->post_password !== $GLOBALS['cookie'];
}
function wp_is_post_revision( int $post_id ): int|false {
	return [ 8 => 2, 9 => 1 ][ $post_id ] ?? false;
}
function get_the_password_form( mixed $post = 0 ): string {
	return apply_filters( 'the_password_form', '<form class="post-password-form"><input name="post_password"></form>', get_post( $post ), '' );
}
function the_post(): void {
	$GLOBALS['post'] = array_shift( $GLOBALS['loop'] );
}
function have_posts(): bool {
	return $GLOBALS['loop'] !== [];
}
function setup_postdata( mixed $post ): bool {
	return true;
}
function get_the_ID(): int|false {
	return $GLOBALS['post']->ID ?? false;
}
function the_ID(): void {
	echo get_the_ID();
}
function get_post_type( mixed $post = null ): string|false {
	return get_post( $post )->post_type ?? false;
}
// As in core: the prefix stays after the password was entered, only wp-admin has none.
function get_the_title( mixed $post = 0 ): string {
	$post = get_post( $post );
	return ( $post !== null && $post->post_password !== '' && ! is_admin() ? 'Protected: ' : '' ) . ( $post->post_title ?? '' );
}
function the_title( string $before = '', string $after = '' ): void {
	echo $before . get_the_title() . $after;
}
function the_content(): void {
	echo post_password_required() ? get_the_password_form() : 'SECRET-content';
}
// Every post has image 99. In core the template functions, REST and oEmbed all ask here.
function get_post_thumbnail_id( mixed $post = null ): int|false {
	$post = get_post( $post );
	return $post === null ? false : (int) apply_filters( 'post_thumbnail_id', 99, $post );
}
function has_post_thumbnail( mixed $post = null ): bool {
	return (bool) get_post_thumbnail_id( $post );
}
function the_post_thumbnail( mixed $size = '', mixed $attr = '' ): void {
	echo has_post_thumbnail() ? '<img src="SECRET-image.jpg">' : '';
}
function is_admin(): bool {
	return $GLOBALS['request']['admin'] || $GLOBALS['request']['ajax'];
}
function wp_doing_ajax(): bool {
	return $GLOBALS['request']['ajax'];
}
function wp_doing_cron(): bool {
	return $GLOBALS['request']['cron'];
}
function wp_is_serving_rest_request(): bool {
	return $GLOBALS['request']['rest'];
}
function current_user_can( string $capability, mixed ...$args ): bool {
	return $capability === 'edit_post' && $GLOBALS['request']['editor'];
}
function is_singular( mixed $types = '' ): bool {
	$id = $GLOBALS['request']['single'];
	return $id > 0 && ( $types === '' || in_array( get_post_type( $id ), (array) $types, true ) );
}
function is_post_type_archive( mixed $types = '' ): bool {
	return false;
}
function get_queried_object_id(): int {
	return $GLOBALS['request']['single'];
}

// --- ACF ---------------------------------------------------------------------

$fields = [
	'job_short_description'            => 'SECRET-summary',
	'job_type'                         => [ [ 'value' => 'SECRET-TYPE', 'label' => 'SECRET-type' ] ],
	'job_company'                      => [ $GLOBALS['posts'][3] ],
	'job_location'                     => [ $GLOBALS['posts'][4] ],
	'job_closed'                       => true,
	'job_featured'                     => true,
	'job_expiry_date'                  => '2099-01-01',
	'job_url'                          => [ 'url' => 'https://SECRET-target.example/' ],
	'job_base_salary_group'            => [ 'job_salary' => 77777, 'job_salary_currency' => 'EUR', 'job_salary_period' => 'YEAR' ],
	'job_application_show_description' => true,
	'job_application_description'      => 'SECRET-application',
];
$GLOBALS['meta']  = [
	1 => $fields,
	2 => $fields,
	3 => [ 'job_company_url' => [ 'url' => 'https://SECRET-company.example/' ] ],
	5 => [ 'job_company_url' => [ 'url' => 'https://SECRET-company.example/' ] ],
	6 => [ 'other' => 'other plugin' ],
	7 => [ 'job_location_street' => 'SECRET-street' ],
	8 => $fields,
	9 => $fields,
	10 => [ 'job_company_url' => [ 'url' => 'https://SECRET-company.example/' ] ],
	11 => [ 'job_location_street' => 'SECRET-street' ],
];
$GLOBALS['store'] = [];

function get_field( string $name, mixed $post_id = false, bool $format = true ): mixed {
	$post_id = $post_id === false ? get_the_ID() : $post_id;
	$field   = get_field_object( $name );

	$value = apply_filters( 'acf/pre_load_value', null, $post_id, $field );
	$value = $value ?? $GLOBALS['meta'][ acf_decode_post_id( $post_id )['id'] ][ $name ] ?? null;

	if ( ! $format ) {
		return $value;
	}

	$check = apply_filters( 'acf/pre_format_value', null, $value, $post_id, $field, false );
	if ( $check !== null ) {
		return $check;
	}
	return $GLOBALS['store'][ "{$post_id}:{$name}" ] ??= $value;
}
function acf_decode_post_id( mixed $post_id ): array {
	if ( is_numeric( $post_id ) ) {
		return [ 'type' => 'post', 'id' => $post_id ];
	}
	return preg_match( '/^(post|term)_(\d+)$/', (string) $post_id, $m ) ? [ 'type' => $m[1], 'id' => (int) $m[2] ] : [ 'type' => 'option', 'id' => $post_id ];
}
function get_fields( int $post_id ): array|false {
	$out = [];
	foreach ( array_keys( $GLOBALS['meta'][ $post_id ] ?? [] ) as $name ) {
		$out[ $name ] = get_field( $name, $post_id );
	}
	return $out ?: false;
}
function get_field_object( string $name ): array {
	$types = [
		'job_company'           => 'post_object',
		'job_location'          => 'post_object',
		'job_base_salary_group' => 'group',
		'job_type'              => 'checkbox',
		'job_url'               => 'link',
		'job_company_url'       => 'link',
		'job_closed'            => 'true_false',
		'job_featured'          => 'true_false',
	];
	return [ 'name' => $name, 'label' => $name, 'type' => $types[ $name ] ?? 'text', 'key' => 'field_' . $name ];
}
function have_rows( string $name ): bool {
	return false;
}

// --- The rest of WordPress the templates touch ---------------------------------

foreach ( [ 'esc_html', 'esc_attr', 'esc_url', 'wp_kses_post', '__', 'esc_html__', 'do_shortcode', 'wp_strip_all_tags' ] as $name ) {
	eval( "function {$name}( mixed \$text, string \$domain = '' ): string { return (string) \$text; }" );
}
foreach ( [ 'get_header', 'get_footer', 'jpkcom_acf_jobs_breadcrumb', 'jpkcom_acf_jobs_pagination', 'wp_reset_postdata', 'the_permalink', 'post_class', 'edit_post_link' ] as $name ) {
	eval( "function {$name}( mixed ...\$args ): void {}" );
}
function esc_html_e( string $text, string $domain = '' ): void {
	echo $text;
}
function get_stylesheet_directory(): string {
	return __DIR__ . match ( $GLOBALS['mode'] ) {
		'theme'  => '/fixtures/theme',
		'markup' => '/fixtures/markup',
		default  => '/fixtures/none',
	};
}
function get_template_directory(): string {
	return __DIR__ . '/fixtures/none';
}
function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}
function current_time( string $type ): string {
	return in_array( $type, [ 'timestamp', 'U' ], true ) ? '1768435200' : '2026-01-15';
}
function absint( mixed $value ): int {
	return abs( (int) $value );
}
function get_previous_post(): string {
	return '';
}
function get_next_post(): string {
	return '';
}
function get_bloginfo( string $show = '' ): string {
	return 'Site';
}
function get_the_date( string $format = '', mixed $post = null ): string|int {
	return $format === 'U' ? 1767225600 : '2026-01-01';
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/?p=' . ( get_post( $post )->ID ?? 0 );
}
function get_post_type_archive_link( string $type ): string {
	return 'https://site.example/jobs/';
}
function home_url( string $path = '' ): string {
	return 'https://site.example' . $path;
}
function get_term( mixed $id ): null {
	return null;
}
function is_wp_error( mixed $thing ): bool {
	return false;
}
function get_the_content( mixed ...$args ): string {
	return '';
}
function wp_json_encode( mixed $data, int $flags = 0 ): string|false {
	return json_encode( $data, $flags );
}
function shortcode_atts( array $defaults, array $atts ): array {
	return array_merge( $defaults, $atts );
}
$GLOBALS['shortcodes'] = [];
function add_shortcode( string $tag, callable $cb ): void {
	$GLOBALS['shortcodes'][ $tag ] = $cb;
}
class WP_Query {
	public array $posts;
	public function __construct( array $args = [] ) {
		$this->posts = [ $GLOBALS['posts'][1], $GLOBALS['posts'][2] ];
	}
	public function have_posts(): bool {
		return true;
	}
}
class Redirected extends Exception {}
function wp_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
function wp_safe_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}

// --- Load the plugin files ------------------------------------------------------

foreach ( [ 'password-protection', 'job-state', 'helpers', 'redirects', 'template-loader', 'schema', 'jobs-data', 'shortcodes' ] as $file ) {
	if ( is_file( "{$root}/includes/{$file}.php" ) ) {
		require_once "{$root}/includes/{$file}.php";
	}
}
do_action( 'init' );

// --- Helpers of this file ---------------------------------------------------------

/** Start a new request: no hook counted, no value stored, no password entered. */
function request( array $flags = [], string $password = '' ): void {
	$GLOBALS['request'] = $flags + [ 'admin' => false, 'ajax' => false, 'rest' => false, 'cron' => false, 'editor' => false, 'single' => 0 ];
	$GLOBALS['filtered'] = [];
	$GLOBALS['store']   = [];
	$GLOBALS['cookie']  = $password;
	$GLOBALS['post']    = null;
}

/** Render a template the way WordPress does: redirects first, then the template. */
function page( string $template, array $ids, string $password = '', array $flags = [] ): string {
	request( $flags + [ 'single' => str_starts_with( $template, 'single' ) ? $ids[0] : 0 ], $password );
	$GLOBALS['loop'] = array_map( static fn( int $id ): WP_Post => $GLOBALS['posts'][ $id ], $ids );
	$GLOBALS['post'] = $GLOBALS['loop'][0];

	$target                                   = $GLOBALS['meta'];
	$GLOBALS['meta'][ $ids[0] ]['job_url'] = null; // The redirect has its own checks below.
	do_action( 'template_redirect' );
	$GLOBALS['meta'] = $target;

	ob_start();
	include jpkcom_acf_jobs_locate_template( template_name: $template );
	do_action( 'wp_footer' );
	return (string) ob_get_clean();
}

/** Everything in the output that a visitor without the password must not see. */
function leaks( string $html ): string {
	preg_match_all( '/SECRET-[\w]+|77[.]?777|already filled|item-featured|item-closed|2099-01-01/', $html, $m );
	return implode( ', ', array_unique( $m[0] ) );
}

if ( $mode === 'cli' ) {
	request();
	chk( 'WP-CLI reads the fields of a locked job', get_field( 'job_short_description', 2 ) === 'SECRET-summary' );
	chk(
		'the main file loads the protection without the override lookup',
		str_contains( (string) file_get_contents( "{$root}/jpkcom-acf-jobs.php" ), "require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/password-protection.php';" )
	);
	printf( "\n  %d passed, %d failed\n", $pass, $fail );
	exit( $fail > 0 ? 1 : 0 );
}

if ( $mode === 'xmlrpc' ) {
	request( [ 'editor' => true ] );
	chk(
		'XML-RPC: someone who can edit the job reads the fields and the image',
		get_field( 'job_short_description', 2 ) === 'SECRET-summary' && get_post_thumbnail_id( 2 ) === 99,
		'A client that reads no image and saves the job deletes the stored one.'
	);
	request();
	chk( 'XML-RPC: anyone else does not', ! get_field( 'job_short_description', 2 ) && get_post_thumbnail_id( 2 ) === 0 );
	printf( "\n  %d passed, %d failed\n", $pass, $fail );
	exit( $fail > 0 ? 1 : 0 );
}

// --- Single page --------------------------------------------------------------------

echo "\nSingle page\n";

$html = page( 'single-job.php', [ 2 ] );
chk( 'a locked job shows no field, no image and no structured data', leaks( $html ) === '' && ! str_contains( $html, 'JobPosting' ), 'shown: ' . leaks( $html ) );
chk( 'a locked job shows the password form exactly once', substr_count( $html, 'name="post_password"' ) === 1, 'forms: ' . substr_count( $html, 'name="post_password"' ) );
$html = page( 'single-job.php', [ 2 ] );
chk( 'the next request shows the form again', substr_count( $html, 'name="post_password"' ) === 1 );
if ( $mode !== 'theme' ) {
	chk( 'the title stays, as WordPress itself shows it', str_contains( $html, 'Locked job' ) );
}

if ( $mode === 'theme' ) {
	chk( 'in a theme template with partials the form stands in their place, not in the footer', strpos( $html, 'post_password' ) < strpos( $html, 'class="direct"' ) );
	chk( 'and no partial leaves an empty label behind', ! str_contains( $html, 'class="lead"' ) );
}

$html = page( 'single-job.php', [ 2 ], 'wrong' );
chk( 'a wrong password shows nothing either', leaks( $html ) === '', 'shown: ' . leaks( $html ) );

$html = page( 'single-job.php', [ 2 ], '', [ 'editor' => true ] );
chk( 'on the front end an editor needs the password too, as for post content', leaks( $html ) === '', 'shown: ' . leaks( $html ) );

$open     = page( 'single-job.php', [ 1 ] );
$unlocked = page( 'single-job.php', [ 2 ], 'right' );
chk( 'an open job shows its fields and no form', str_contains( $open, 'SECRET-summary' ) && ! str_contains( $open, 'post_password' ) );
if ( $mode !== 'markup' ) { // That theme prints no image.
	chk( 'an open job shows its image', str_contains( $open, 'SECRET-image' ) );
}
chk(
	'the right password shows exactly what an open job shows',
	str_replace( [ 'Protected: Locked job', 'job-2"', '"value": "2"' ], [ 'Open job', 'job-1"', '"value": "1"' ], $unlocked ) === $open
);

// --- Companies and locations with a password of their own ---------------------------------

// WordPress keeps one password per visitor. So a company or location with another
// password than its job is never shown together with the job, and an open job has
// no form for it. README.md tells site owners to use the same password.
if ( $mode === 'plugin' || $mode === 'theme' ) { // The other two modes print no partials.
	echo "\nJob and company or location, each with its own password\n";

	$saved = $GLOBALS['meta'];
	$cases = [
		// label => [ job, company, location, password entered, details shown, forms ]
		'open job, same-password records, nothing entered'   => [ 1, 5, 7, '', false, 0 ],
		'open job, the records\' password entered elsewhere' => [ 1, 5, 7, 'right', true, 0 ],
		'locked job, same password, nothing entered'         => [ 2, 5, 7, '', false, 1 ],
		'locked job, same password, entered'                 => [ 2, 5, 7, 'right', true, 0 ],
		'locked job, other password, job\'s entered'         => [ 2, 10, 11, 'right', false, 0 ],
		'locked job, other password, records\' entered'      => [ 2, 10, 11, 'other', false, 1 ],
	];
	foreach ( $cases as $label => [ $job, $company, $location, $password, $details, $forms ] ) {
		$GLOBALS['meta'][ $job ]['job_company']  = [ $GLOBALS['posts'][ $company ] ];
		$GLOBALS['meta'][ $job ]['job_location'] = [ $GLOBALS['posts'][ $location ] ];

		$html  = page( 'single-job.php', [ $job ], $password );
		$shown = [ str_contains( $html, 'SECRET-company' ), str_contains( $html, 'SECRET-street' ) ];
		chk( "{$label}: " . ( $details ? 'details shown' : 'details hidden' ), $shown === [ $details, $details ] );
		chk( "{$label}: {$forms} form(s)", substr_count( $html, 'name="post_password"' ) === $forms );
		chk( "{$label}: names only together with the job", str_contains( $html, $GLOBALS['posts'][ $company ]->post_title ) === ( $forms === 0 ) );

		$GLOBALS['meta'] = $saved;
	}
}

// --- Archive ---------------------------------------------------------------------------

echo "\nArchive\n";

$html = page( 'archive-job.php', [ 2 ] );
chk( 'a locked job is listed with its title only', leaks( $html ) === '' && str_contains( $html, 'Locked job' ), 'shown: ' . leaks( $html ) );
chk( 'the archive shows no password form', ! str_contains( $html, 'post_password' ) );
$html = page( 'archive-job.php', [ 2, 1 ] );
chk( 'an open job next to it keeps its fields', str_contains( $html, 'SECRET-summary' ) );
$html = page( 'archive-job.php', [ 2 ], 'right' );
chk( 'the right password shows the fields in the archive', str_contains( $html, 'SECRET-summary' ) );

// --- Shortcode ----------------------------------------------------------------------------

echo "\nShortcode\n";

$list = $GLOBALS['shortcodes']['jpkcom_acf_jobs_list'];
$rows = static function () use ( $list ): array {
	return explode( '</li>', $list( [] ) );
};

foreach ( [ 'a page' => [], 'a REST response' => [ 'rest' => true ], 'an AJAX response' => [ 'ajax' => true ] ] as $where => $flags ) {
	request( $flags );
	if ( $flags === [] ) {
		do_action( 'template_redirect' );
	}
	[ $first, $second ] = $rows();
	chk( "{$where}: the locked job has its title only", leaks( $second ) === '' && str_contains( $second, 'Locked job' ), 'shown: ' . leaks( $second ) );
	chk( "{$where}: the open job keeps its fields", str_contains( $first, 'SECRET-company' ) );
}

// --- Structured data, helpers -----------------------------------------------------------------

echo "\nStructured data and field helper\n";

request();
$saved = $GLOBALS['meta'];

// A filled job has no structured data either way.
$GLOBALS['meta'][1]['job_closed'] = $GLOBALS['meta'][2]['job_closed'] = false;

chk( 'no structured data for a locked job, whoever asks', jpkcom_acf_jobs_get_schema_job_posting( post_id: 2 ) === '' );
chk( 'structured data for an open job', str_contains( jpkcom_acf_jobs_get_schema_job_posting( post_id: 1 ), 'JobPosting' ) );

$schema = static function ( int $company, int $location, array $fields = [] ): array {
	$GLOBALS['store']   = [];
	$GLOBALS['meta'][1] = $fields + [ 'job_company' => [ $GLOBALS['posts'][ $company ] ], 'job_location' => [ $GLOBALS['posts'][ $location ] ] ] + $GLOBALS['meta'][1];
	return (array) json_decode( jpkcom_acf_jobs_get_schema_job_posting( post_id: 1 ), true );
};

$data = $schema( 5, 7 );
chk( 'a locked company has its plain name in the structured data', ( $data['hiringOrganization']['name'] ?? '' ) === 'Locked company', json_encode( $data['hiringOrganization'] ?? null ) );
chk( 'a locked location gives no empty address', ! array_key_exists( 'jobLocation', $data ), json_encode( $data['jobLocation'] ?? null ) );
chk( 'the salary is a number, not a formatted text', in_array( $data['baseSalary']['value']['value'] ?? null, [ 77777, 77777.0 ], true ), json_encode( $data['baseSalary'] ?? null ) );

$home = [ 'job_work_type' => [ 'value' => 'homeoffice', 'label' => 'Home office' ] ];
$data = $schema( 5, 7, $home );
chk( 'home office with a locked location gives no remote job without a country', $data !== [] && ! array_key_exists( 'jobLocationType', $data ) && ! array_key_exists( 'applicantLocationRequirements', $data ) );

$GLOBALS['meta'][4] = [ 'job_location_place' => 'Stuttgart', 'job_location_country' => 'DE' ];
$data = $schema( 3, 4, $home );
chk(
	'an open location has its address without empty parts, and its country',
	( $data['jobLocationType'] ?? '' ) === 'TELECOMMUTE' && ( $data['jobLocation'] ?? null ) === [ [ '@type' => 'Place', 'address' => [ '@type' => 'PostalAddress', 'addressLocality' => 'Stuttgart', 'addressCountry' => 'DE' ] ] ]
		&& ( $data['applicantLocationRequirements'] ?? null ) === [ [ '@type' => 'Country', 'name' => 'DE' ] ],
	json_encode( $data )
);

$GLOBALS['meta'][1]['job_location']          = [ $GLOBALS['posts'][7], $GLOBALS['posts'][4] ];
$GLOBALS['meta'][1]['job_base_salary_group'] = [ 'job_salary' => '17.5', 'job_salary_currency' => 'EUR', 'job_salary_period' => 'HOUR' ];
$GLOBALS['store']                            = [];
$data                                        = (array) json_decode( jpkcom_acf_jobs_get_schema_job_posting( post_id: 1 ), true );
chk( 'an open location next to a locked one stays, as a list', array_is_list( $data['jobLocation'] ?? [ 'x' => 0 ] ) && count( $data['jobLocation'] ) === 1 );
chk( 'a salary with cents keeps its decimal point', ( $data['baseSalary']['value']['value'] ?? null ) === 17.5 );
$GLOBALS['meta'] = $saved;

request();
$GLOBALS['post'] = $GLOBALS['posts'][2];
ob_start();
jpkcom_render_acf_fields();
chk( 'jpkcom_render_acf_fields() prints nothing for a locked job', ob_get_clean() === '' );

// --- Redirect to job_url -------------------------------------------------------------------------

if ( $mode !== 'debug' ) { // With WP_DEBUG the plugin never redirects to job_url.
	echo "\nRedirect\n";

	$redirect = static function ( int $id, string $password = '' ): string {
		request( [ 'single' => $id ], $password );
		$GLOBALS['post'] = $GLOBALS['posts'][ $id ];
		try {
			do_action( 'template_redirect' );
		} catch ( Redirected $e ) {
			return $e->getMessage();
		}
		return '';
	};

	chk( 'a locked job does not redirect to its external address', $redirect( 2 ) === '', $redirect( 2 ) );
	chk( 'the right password redirects', $redirect( 2, 'right' ) === 'https://SECRET-target.example/' );
	chk( 'an open job redirects', $redirect( 1 ) === 'https://SECRET-target.example/' );

	$GLOBALS['meta'][2]['job_expiry_date'] = '2020-01-01';
	chk( 'an expired locked job still goes to the archive', $redirect( 2 ) === 'https://site.example/jobs/' );
	$GLOBALS['meta'][2]['job_expiry_date'] = '2099-01-01';
}

// --- Reading a field directly ------------------------------------------------------------------------

echo "\nDirect field access\n";

request();
$GLOBALS['store']['2:job_short_description'] = 'SECRET-summary';
chk( 'a value ACF stored earlier in the request does not come back', ! get_field( 'job_short_description', 2 ) );
chk( 'the ID form "post_2" is hidden too', ! get_field( 'job_short_description', 'post_2' ) );
chk( 'a revision of a locked job is hidden too', ! get_field( 'job_short_description', 8 ) );
chk( 'a revision of an open job is not', get_field( 'job_short_description', 9 ) === 'SECRET-summary' );
chk( 'a locked company hides its fields', ! get_field( 'job_company_url', 5 ) );
chk( 'a locked location hides its fields', ! get_field( 'job_location_street', 7 ) );
chk( 'fields of other post types are left alone', get_field( 'other', 6 ) === 'other plugin' );
chk( 'a term with the ID of a locked job is left alone', apply_filters( 'acf/pre_format_value', null, 'x', 'term_2', [ 'name' => 'x', 'type' => 'text' ] ) === null );
chk( 'an options page is left alone', apply_filters( 'acf/pre_format_value', null, 'x', 'options', [ 'name' => 'x', 'type' => 'text' ] ) === null );
chk( 'a hidden list field is an empty list, so array functions keep working', get_field( 'job_type', 2 ) === [] );
chk( 'a hidden text field is an empty string', get_field( 'job_short_description', 2 ) === '' );
chk( 'a hidden switch is off', get_field( 'job_closed', 2 ) === false );

// The stored value is what ACF reads while it saves: the old rows in add_row(),
// the other side of a two-way relation, the inputs of acf_form(). Hidden there,
// the next save would delete it.
chk(
	'the unformatted value stays readable, because ACF writes it back',
	get_field( 'job_short_description', 2, false ) === 'SECRET-summary',
	'Hiding it loses data: add_row(), acf_form() and two-way relations save what they read.'
);

request();
chk( 'the image of a locked job is hidden, by ID and by object', get_post_thumbnail_id( 2 ) === 0 && get_post_thumbnail_id( $GLOBALS['posts'][2] ) === 0 );
chk( 'so is the image of a locked company', get_post_thumbnail_id( 5 ) === 0 );
chk( 'an open job and other post types keep their image', get_post_thumbnail_id( 1 ) === 99 && get_post_thumbnail_id( 6 ) === 99 );
chk( 'a filter call without a post changes nothing', apply_filters( 'post_thumbnail_id', 99 ) === 99 && apply_filters( 'post_thumbnail_id', false, null ) === false );
request( [], 'right' );
chk( 'the right password shows the image', get_post_thumbnail_id( 2 ) === 99 );

$read = static fn(): mixed => get_field( 'job_short_description', 2 );

foreach ( [ 'admin' => 'wp-admin', 'ajax' => 'AJAX', 'rest' => 'REST' ] as $flag => $where ) {
	request( [ $flag => true, 'editor' => true ] );
	chk( "{$where}: someone who can edit the job reads the fields and the image", $read() === 'SECRET-summary' && get_post_thumbnail_id( 2 ) === 99 );
	request( [ $flag => true ] );
	chk( "{$where}: anyone else does not", ! $read() && get_post_thumbnail_id( 2 ) === 0 );
}
request( [ 'cron' => true ] );
chk( 'cron reads the fields', $read() === 'SECRET-summary' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
