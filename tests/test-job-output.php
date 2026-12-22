<?php
/**
 * What a visitor and a search engine get from a job: redirects, structured data,
 * the partials that print stored values, the list shortcode, sitemaps and neighbours.
 *
 * Runs the real files against a small model of WordPress. The escaping functions
 * change what they get, so a value that is printed raw is visible here.
 *
 * Run with:
 *     php tests/test-job-output.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.6.0
 */

declare(strict_types=1);

$root = dirname( __DIR__ );

define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', false );
define( 'JPKCOM_ACFJOBS_PLUGIN_PATH', $root . '/' );
define( 'WPMU_PLUGIN_DIR', $root . '/tests/fixtures/none' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, mixed $got = null ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $got === null ? '' : '        got: ' . var_export( $got, true ) . "\n" );
}

// A warning is a failure: customer sites log them on every page view.
set_error_handler( static function ( int $no, string $message, string $file, int $line ): bool {
	chk( "no PHP notice: {$message} in " . basename( $file ) . ":{$line}", false );
	return true;
} );

// --- WordPress -----------------------------------------------------------------

$GLOBALS['hooks'] = [];
$GLOBALS['stack'] = [];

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
	$GLOBALS['stack'][] = $hook;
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
function current_filter(): string|false {
	return end( $GLOBALS['stack'] );
}
class WP_Post {
	public string $post_status   = 'publish';
	public string $post_password = '';
	public string $post_content  = '';
	public function __construct( public int $ID, public string $post_type, public string $post_title ) {}
}
class WP_Term {
	public function __construct( public int $term_id, public string $name, public string $slug, public string $taxonomy ) {}
}
function get_post( mixed $post = null ): ?WP_Post {
	return $post instanceof WP_Post ? $post : ( $post ? ( $GLOBALS['posts'][ (int) $post ] ?? null ) : $GLOBALS['post'] );
}
function get_the_ID(): int|false {
	return $GLOBALS['post']->ID ?? false;
}
function get_post_type( mixed $post = null ): string|false {
	return get_post( $post )->post_type ?? false;
}
// wptexturize() and convert_chars() run on every title.
function get_the_title( mixed $post = 0 ): string {
	return str_replace( [ ' & ', ' - ' ], [ ' &#038; ', ' &#8211; ' ], get_post( $post )->post_title ?? '' );
}
function post_password_required( mixed $post = null ): bool {
	return ( get_post( $post )->post_password ?? '' ) !== '';
}
function is_singular( mixed $type = '' ): bool {
	return in_array( get_post_type(), (array) $type, true ) && ! $GLOBALS['archive'];
}
function is_post_type_archive( mixed $type = '' ): bool {
	return $type === 'job' && $GLOBALS['archive'];
}
function get_post_type_archive_link( string $type ): string {
	return 'https://site.example/jobs/';
}
function get_permalink( mixed $post = 0 ): string {
	return 'https://site.example/job/' . get_post( $post )->ID . '/';
}
function home_url( string $path = '' ): string {
	return 'https://site.example' . ( $path !== '' ? '/' . ltrim( $path, '/' ) : '' );
}
function is_admin(): bool {
	return false;
}
function current_user_can( string $capability, mixed ...$args ): bool {
	return in_array( $capability, $GLOBALS['can'], true );
}
function current_time( string $type ): string {
	return $type === 'Ymd' ? '20260115' : '2026-01-15';
}
function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['options'][ $name ] ?? $default;
}
function update_option( string $name, mixed $value, mixed $autoload = null ): bool {
	$GLOBALS['options'][ $name ] = $value;
	return true;
}
function get_bloginfo( string $show = '' ): string {
	return 'Site &amp; Co';
}
function get_the_date( string $format = '', mixed $post = null ): string {
	return '2026-01-01';
}
function get_the_content( mixed ...$args ): string {
	return get_post( $args[2] ?? null )->post_content ?? '';
}
function get_term( mixed $id ): ?WP_Term {
	return $GLOBALS['terms'][ $id ] ?? null;
}
function get_term_link( mixed $term ): string {
	return 'https://site.example/t/';
}
function is_wp_error( mixed $thing ): bool {
	return false;
}
function wp_json_encode( mixed $data, int $flags = 0 ): string|false {
	return json_encode( $data, $flags );
}
function absint( mixed $value ): int {
	return abs( (int) $value );
}
function wp_strip_all_tags( string $text ): string {
	return trim( strip_tags( (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text ) ) );
}
function esc_html( mixed $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
}
function esc_attr( mixed $text ): string {
	return esc_html( $text );
}
function __( string $text, string $domain = '' ): string {
	return $text;
}
function esc_html__( string $text, string $domain = '' ): string {
	return esc_html( $text );
}
function esc_html_e( string $text, string $domain = '' ): void {
	echo esc_html( $text );
}
function esc_url_raw( string $url ): string {
	return preg_match( '~^(https?:|mailto:|tel:|/|#)~i', $url ) ? $url : '';
}
function esc_url( string $url ): string {
	return str_replace( '&', '&#038;', esc_url_raw( $url ) );
}
// Removes the script tag but keeps its text, and normalises every ampersand, like core.
function wp_kses_post( string $html ): string {
	$html = (string) preg_replace( '~</?(script|form|input|iframe)\b[^>]*>~i', '', $html );
	return (string) preg_replace( '~&(?!#?\w+;)~', '&amp;', $html );
}
function wp_kses_allowed_html( string $context = '' ): array {
	return [ 'p' => [ 'class' => true ], 'a' => [ 'href' => true ] ];
}
// Drops every tag and attribute that is not in the list, like core.
function wp_kses( string $html, array $allowed ): string {
	$html = (string) preg_replace_callback(
		'~<(/?)(\w+)([^>]*)>~',
		static function ( array $m ) use ( $allowed ): string {
			$tag = strtolower( $m[2] );
			if ( ! isset( $allowed[ $tag ] ) ) {
				return '';
			}
			preg_match_all( '~([\w-]+)(?:="([^"]*)")?~', $m[3], $attributes, PREG_SET_ORDER );
			$kept = '';
			foreach ( $attributes as $attribute ) {
				if ( isset( $allowed[ $tag ][ strtolower( $attribute[1] ) ] ) && ! str_starts_with( $attribute[2] ?? '', 'javascript:' ) ) {
					$kept .= ' ' . $attribute[0];
				}
			}
			return "<{$m[1]}{$tag}{$kept}>";
		},
		$html
	);
	return (string) preg_replace( '~&(?!#?\w+;)~', '&amp;', $html );
}
function wpautop( string $text ): string {
	return implode( "\n", array_map( static fn( string $p ): string => "<p>{$p}</p>", array_filter( preg_split( '~\n\s*\n~', trim( $text ) ) ) ) );
}
$GLOBALS['shortcodes'] = [];
function add_shortcode( string $tag, callable $cb ): void {
	$GLOBALS['shortcodes'][ $tag ] = $cb;
}
function do_shortcode( string $text ): string {
	return (string) preg_replace_callback( '~\[form x="([^"]*)"\]~', static fn( array $m ): string => '<form data-x="' . esc_attr( $m[1] ) . '"></form>', $text );
}
function strip_shortcodes( string $text ): string {
	return (string) preg_replace( '~\[(members)[^\]]*\].*?\[/\1\]|\[form[^\]]*\]~s', '', $text );
}
function shortcode_atts( array $defaults, array $atts ): array {
	return array_merge( $defaults, $atts );
}
function get_stylesheet_directory(): string {
	return $GLOBALS['root'] . '/tests/fixtures/none';
}
function get_template_directory(): string {
	return get_stylesheet_directory();
}
function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}
function setup_postdata( mixed $post ): bool {
	return true;
}
function wp_reset_postdata(): void {}
function wp_get_attachment_image_src( int $id, string $size = '' ): array {
	return [ 'https://site.example/logo.png?a=1&b=2', 10, 10 ];
}
function wp_get_attachment_image( int $id, mixed $size = '', bool $icon = false, array $attr = [] ): string {
	return '<img alt="' . esc_attr( $attr['alt'] ?? get_post_meta( $id, '_wp_attachment_image_alt', true ) ) . '">';
}
function get_post_meta( int $id, string $key, bool $single = false ): mixed {
	return $GLOBALS['alt'] ?? '';
}
class Redirected extends Exception {}
function wp_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
function wp_safe_redirect( string $url, int $status = 302 ): never {
	throw new Redirected( $url );
}
class WP_Query {
	public array $posts;
	public function is_main_query(): bool {
		return $this->args['main'] ?? false;
	}
	public function is_search(): bool {
		return $this->args['search'] ?? false;
	}
	public function __construct( public array $args = [] ) {
		$GLOBALS['query'] = $args;
		$this->posts      = $GLOBALS['found'];
	}
	public function have_posts(): bool {
		return $this->posts !== [];
	}
}
$GLOBALS['wpdb'] = new class() {
	public string $posts    = 'wp_posts';
	public string $postmeta = 'wp_postmeta';
	public function prepare( string $sql, mixed ...$args ): string {
		return vsprintf( str_replace( '%s', "'%s'", $sql ), $args );
	}
};

// --- ACF -------------------------------------------------------------------------

function get_field( string $name, mixed $post_id = false, bool $format = true ): mixed {
	$value = $GLOBALS['fields'][ $post_id === false ? get_the_ID() : (int) $post_id ][ $name ] ?? null;
	// The formatted value of a text field runs shortcodes.
	return $format && is_string( $value ) && $name === 'job_short_description' ? do_shortcode( $value ) : $value;
}
function have_rows( string $name, mixed $post_id = false ): bool {
	$id = $post_id === false ? get_the_ID() : (int) $post_id;
	$GLOBALS['row'] ??= -1;
	if ( isset( $GLOBALS['fields'][ $id ][ $name ][ $GLOBALS['row'] + 1 ] ) ) {
		$GLOBALS['rows'] = $GLOBALS['fields'][ $id ][ $name ];
		return true;
	}
	$GLOBALS['row'] = -1;
	return false;
}
function the_row(): array {
	return $GLOBALS['rows'][ ++$GLOBALS['row'] ];
}
function get_sub_field( string $name, bool $format = true ): mixed {
	$value = $GLOBALS['rows'][ $GLOBALS['row'] ][ $name ] ?? null;
	return $format && is_string( $value ) ? do_shortcode( $value ) : $value;
}

foreach ( [ 'job-state', 'helpers', 'redirects', 'template-loader', 'schema', 'jobs-data', 'shortcodes' ] as $file ) {
	if ( is_file( "{$root}/includes/{$file}.php" ) ) {
		require_once "{$root}/includes/{$file}.php";
	}
}
apply_filters( 'init', null );

// --- Helpers -----------------------------------------------------------------------

/** One published job (ID 1) with these fields, company 3 and location 4. */
function job( array $fields, array $location = [ 'job_location_place' => 'Ulm', 'job_location_country' => 'DE' ] ): void {
	$GLOBALS['posts'] = [
		1 => new WP_Post( 1, 'job', 'Sales & Marketing - Lead' ),
		3 => new WP_Post( 3, 'job_company', 'Smith & Co' ),
		4 => new WP_Post( 4, 'job_location', 'Ulm' ),
	];
	$GLOBALS['fields']  = [
		1 => $fields + [ 'job_short_description' => 'Teaser', 'job_company' => [ $GLOBALS['posts'][3] ], 'job_location' => [ $GLOBALS['posts'][4] ] ],
		3 => [ 'job_company_logo' => [ 'ID' => 9 ] ],
		4 => $location,
	];
	$GLOBALS['terms']   = [ 7 => new WP_Term( 7, 'Food &amp; Drink', 'food', 'job-attribute' ) ];
	$GLOBALS['post']    = $GLOBALS['posts'][1];
	$GLOBALS['can']     = [];
	$GLOBALS['options'] = [];
	$GLOBALS['archive'] = false;
	$GLOBALS['alt']     = '';
	$GLOBALS['row']     = -1;
}

/** Where a visitor ends up: an address, or 'page'. */
function visit(): string {
	try {
		apply_filters( 'template_redirect', null );
		return 'page';
	} catch ( Redirected $e ) {
		return $e->getMessage();
	} catch ( Throwable $e ) {
		return get_class( $e ) . ': ' . $e->getMessage();
	}
}
function link_to( string $url, string $title = '' ): array {
	return [ 'url' => $url, 'title' => $title, 'target' => '' ];
}
function schema(): array {
	return (array) json_decode( jpkcom_acf_jobs_get_schema_job_posting( post_id: 1 ), true );
}
function partial( string $name ): string {
	ob_start();
	try {
		jpkcom_acf_jobs_get_template_part( slug: "partials/{$name}" );
	} catch ( Throwable $e ) {
		echo get_class( $e ) . ': ' . $e->getMessage();
	}
	return (string) ob_get_clean();
}

// --- Redirects ----------------------------------------------------------------------

echo "\nRedirects\n";

foreach ( [
	'an external address'                    => [ 'https://ext.example/a?x=1&y=2', 'https://ext.example/a?x=1&y=2' ],
	'an address saved without unfiltered_html' => [ 'https://ext.example/a?x=1&amp;y=2', 'https://ext.example/a?x=1&y=2' ],
	'an address without a scheme'            => [ '//ext.example/a', 'https://ext.example/a' ],
	'a path'                                 => [ '/apply/', 'https://site.example/apply/' ],
	'a path with an address in its query'    => [ '/go?to=https://x.example', 'https://site.example/go?to=https://x.example' ],
	'a mail address'                         => [ 'mailto:jobs@example.com', 'page' ],
	'a phone number'                         => [ 'tel:+4971112345', 'page' ],
	'a script'                               => [ 'javascript:alert(1)', 'page' ],
	'no address'                             => [ '', 'page' ],
] as $label => [ $url, $expected ] ) {
	job( [ 'job_url' => link_to( $url ) ] );
	$got = visit();
	chk( "{$label}: {$expected}", $got === $expected, $got );
}

job( [ 'job_url' => [ 'url' => [ 'https://ext.example/' ] ] ] );
chk( 'an address that is no string shows the page', visit() === 'page', visit() );

job( [ 'job_url' => link_to( 'https://ext.example/' ), 'job_expiry_date' => '2026-01-14' ] );
chk( 'an expired job goes to the archive, not to its external address', visit() === 'https://site.example/jobs/', visit() );

job( [ 'job_url' => link_to( 'https://ext.example/' ), 'job_expiry_date' => '2026-01-15' ] );
chk( 'on its last day it still goes to the external address', visit() === 'https://ext.example/', visit() );

foreach ( [ '20260114' => 'https://site.example/jobs/', '20260115' => 'page', '2026-01-14' => 'https://site.example/jobs/', '' => 'page', '0' => 'page' ] as $date => $expected ) {
	job( [ 'job_expiry_date' => (string) $date ] );
	chk( "expiry date \"{$date}\": {$expected}", visit() === $expected, visit() );
}

job( [ 'job_expiry_date' => '2026-01-14' ] );
$GLOBALS['can'] = [ 'edit_post' ];
chk( 'an editor still sees an expired job', visit() === 'page', visit() );

foreach ( [ '/careers/' => 'https://site.example/careers/', 'https://ext.example/' => 'https://ext.example/', '' => 'https://site.example/' ] as $target => $expected ) {
	job( [] );
	$GLOBALS['archive'] = true;
	$GLOBALS['options'] = [ 'jpkcom_acf_job_archive_redirect_url' => $target, 'jpkcom_acf_job_disable_archive' => '1' ];
	chk( "disabled archive with the target \"{$target}\": {$expected}", visit() === $expected, visit() );
}

// --- Structured data -------------------------------------------------------------------

echo "\nStructured data\n";

job( [ 'job_attribute' => [ 7 ] ] );
$data = schema();
chk( 'title, company and terms are plain text', ( $data['title'] ?? '' ) === 'Sales & Marketing – Lead' && ( $data['hiringOrganization']['name'] ?? '' ) === 'Smith & Co' && str_contains( (string) json_encode( $data['jobBenefits'] ?? '', JSON_UNESCAPED_SLASHES ), 'Food & Drink' ), $data );
chk( 'the logo address is not HTML-escaped', ( $data['hiringOrganization']['logo'] ?? '' ) === 'https://site.example/logo.png?a=1&b=2', $data['hiringOrganization'] ?? null );
chk( 'a job on site has its place and no remote claim', isset( $data['jobLocation'] ) && ! isset( $data['jobLocationType'] ) );

chk( 'the site name is plain text', ( $data['identifier']['name'] ?? '' ) === 'Site & Co', $data['identifier'] ?? null );

job( [ 'job_closed' => true ] );
chk( 'a filled job has no JobPosting', schema() === [], schema() );

$button = [ 'job_application_button' => link_to( 'https://ats.example/?a=1&b=2', 'Apply' ) ];
job( $button + [ 'job_application_show_button' => false ] );
chk( 'the address of a hidden button stays hidden', ! str_contains( (string) json_encode( schema(), JSON_UNESCAPED_SLASHES ), 'ats.example' ), schema() );
job( $button + [ 'job_application_show_button' => true ] );
chk( 'the address of a shown button is there, as an address', ( schema()['applicationContact']['url'] ?? '' ) === 'https://ats.example/?a=1&b=2', schema()['applicationContact'] ?? null );
chk( 'no directApply', ! array_key_exists( 'directApply', schema() ) );

job( [ 'job_work_type' => [ 'value' => 'homeoffice' ] ] );
chk( 'home office with a country', ( schema()['jobLocationType'] ?? '' ) === 'TELECOMMUTE' && ( schema()['applicantLocationRequirements'][0]['name'] ?? '' ) === 'DE', schema() );
job( [ 'job_work_type' => [ 'value' => 'homeoffice' ], 'job_location' => null ] );
chk( 'home office without a location claims nothing', schema() !== [] && ! isset( schema()['jobLocationType'] ) && ! isset( schema()['applicantLocationRequirements'] ), schema() );
job( [ 'job_work_type' => [ 'value' => 'homeoffice' ] ], [ 'job_location_place' => 'Ulm' ] );
chk( 'home office without a country claims nothing', schema() !== [] && ! isset( schema()['jobLocationType'] ), schema() );

job( [ 'job_layout_content' => [
	[ 'acf_fc_layout' => 'layout_2_col_text_text', 'text_left' => '<ul><li>LEFT</li></ul>', 'text_right' => 'RIGHT [form x="1"]' ],
	[ 'acf_fc_layout' => 'layout_wysiwyg_full', 'wysiwyg_full' => "FULL\n\nSECOND [members]INTERNAL[/members]<script>x</script>" ],
	[ 'acf_fc_layout' => 'layout_2_col_text_img', 'text_left' => '', 'img_right' => 9 ],
] ] );
$description = schema()['description'] ?? '';
chk( 'the description has the teaser and every text of the page in order', (bool) preg_match( '~Teaser.*LEFT.*RIGHT.*FULL.*SECOND~s', $description ), $description );
chk( 'no shortcode, nothing a shortcode encloses, no script', ! preg_match( '~\[|INTERNAL|<form|<script~', $description ), $description );
chk( 'paragraphs stay paragraphs', str_contains( $description, '<p>FULL</p>' ), $description );
chk( 'reading the rows leaves the next loop intact', have_rows( 'job_layout_content', 1 ) );

job( [ 'job_short_description' => '' ] );
$GLOBALS['posts'][1]->post_content = 'Old content';
chk( 'without any field the post content is the description', ( schema()['description'] ?? '' ) === 'Old content', schema()['description'] ?? null );

// --- Partials ------------------------------------------------------------------------

echo "\nTemplates\n";

$evil = '<script>alert(1)</script>';
foreach ( [ 'a plain value' => $evil, 'value and label' => [ 'value' => 'x', 'label' => $evil ] ] as $label => $value ) {
	job( [ 'job_base_salary_group' => [ 'job_salary' => 3000, 'job_salary_currency' => $value, 'job_salary_period' => $value ] ] );
	$html = partial( 'job/job_base_salary_group' );
	chk( "salary, {$label}: currency and period are escaped", str_contains( $html, '3.000,00' ) && ! str_contains( $html, '<script' ) && substr_count( $html, '&lt;script' ) === 2, $html );
}
job( [ 'job_base_salary_group' => [ 'job_salary' => 3000, 'job_salary_currency' => [ 'value' => 'EUR', 'label' => 'EUR (€)' ], 'job_salary_period' => [ 'value' => 'YEAR', 'label' => 'per year' ] ] ] );
chk( 'an ordinary salary reads as before', str_contains( partial( 'job/job_base_salary_group' ), '<p>3.000,00 EUR (€) per year</p>' ), partial( 'job/job_base_salary_group' ) );

job( [ 'job_application_show_shortcode' => true, 'job_application_shortcode' => $evil . '[form x="a=1&b=2"]' ] );
$html = partial( 'job/job_application_shortcode' );
chk( 'application shortcode: a script around it is removed, the form is not', ! str_contains( $html, '<script' ) && str_contains( $html, '<form' ), $html );
job( [ 'job_application_show_shortcode' => true, 'job_application_shortcode' => '[form x="a=1&b=2"]' ] );
chk( 'an ordinary shortcode gets its attributes as before', str_contains( partial( 'job/job_application_shortcode' ), 'data-x="a=1&amp;b=2"' ), partial( 'job/job_application_shortcode' ) );
job( [ 'job_application_show_shortcode' => true, 'job_application_shortcode' => '<iframe src="https://ats.example/embed" height="600" srcdoc="x" onload="evil()"></iframe>' ] );
$html = partial( 'job/job_application_shortcode' );
chk( 'the iframe of an applicant system stays, without srcdoc and events', str_contains( $html, '<iframe src="https://ats.example/embed" height="600"></iframe>' ), $html );
job( [ 'job_application_show_shortcode' => true, 'job_application_shortcode' => 12 ] );
chk( 'a number in the shortcode field does not stop the page', str_contains( partial( 'job/job_application_shortcode' ), '12' ), partial( 'job/job_application_shortcode' ) );

job( [ 'job_url' => link_to( 'mailto:jobs@example.com?subject=Job' ) ] );
$html = partial( 'job/job_application_button' );
chk( 'a mail address is a link on the page', str_contains( $html, 'href="mailto:jobs@example.com?subject=Job"' ) && str_contains( $html, '>jobs@example.com</a>' ), $html );
job( [ 'job_url' => link_to( 'tel:+4971112345', 'Call "us" & more' ) ] );
$html = partial( 'job/job_application_button' );
chk( 'a phone number is a link with its own text', str_contains( $html, 'href="tel:+4971112345"' ) && str_contains( $html, '>Call &quot;us&quot; &amp; more</a>' ), $html );
foreach ( [ 'javascript:alert(1)', 'https://ext.example/', '/apply/' ] as $url ) {
	job( [ 'job_url' => link_to( $url, 'X' ) ] );
	chk( "no such link for {$url}", ! str_contains( partial( 'job/job_application_button' ), '<a ' ), partial( 'job/job_application_button' ) );
}
job( [ 'job_url' => link_to( 'mailto:jobs@example.com' ), 'job_application_show_button' => true, 'job_application_button' => link_to( 'mailto:jobs@example.com', 'Apply' ) ] );
chk( 'the same address as in the button appears once', substr_count( partial( 'job/job_application_button' ), '<a ' ) === 1, partial( 'job/job_application_button' ) );

foreach ( [ 'ID' => 9, 'array' => [ 'ID' => 9 ] ] as $label => $logo ) {
	job( [] );
	$GLOBALS['fields'][3]['job_company_logo'] = $logo;
	chk( "logo as {$label}, no alternative text: the company", str_contains( partial( 'job/job_company' ), 'alt="Smith &amp; Co"' ), partial( 'job/job_company' ) );
	$GLOBALS['alt'] = 'Own text';
	chk( "logo as {$label}, own alternative text", str_contains( partial( 'job/job_company' ), 'alt="Own text"' ), partial( 'job/job_company' ) );
}

job( [ 'job_closed' => true ] );
$GLOBALS['can'] = [ 'manage_options' ];
chk( 'the debug panel says why a filled job has no structured data', str_contains( partial( 'debug/schema-job' ), 'already filled' ), partial( 'debug/schema-job' ) );
job( [] );
$GLOBALS['posts'][1]->post_password = 'x';
$GLOBALS['can'] = [ 'manage_options' ];
chk( 'and why a protected one has none', str_contains( partial( 'debug/schema-job' ), 'password' ), partial( 'debug/schema-job' ) );

// --- List shortcode ---------------------------------------------------------------------

echo "\nList shortcode\n";

job( [] );
$GLOBALS['found'] = [];
$html = $GLOBALS['shortcodes']['jpkcom_acf_jobs_list']( [ 'title' => 'Open <b>jobs</b>', 'class' => 'mine' ] );
chk( 'asks for published jobs only, whoever looks', ( $GLOBALS['query']['post_status'] ?? null ) === 'publish' && ( $GLOBALS['query']['post_type'] ?? null ) === 'job', $GLOBALS['query'] );
chk( 'an empty list says so and keeps its title', str_contains( $html, 'No jobs found.' ) && str_contains( $html, 'Open &lt;b&gt;' ) && str_contains( $html, 'mine' ) && ! str_contains( $html, '<ul' ), $html );

// --- Sitemaps and neighbours ---------------------------------------------------------------

echo "\nSitemaps and neighbours\n";

$own  = [ 'meta_query' => [ [ 'key' => 'other', 'compare' => 'EXISTS' ] ], 'orderby' => 'ID' ];
$args = apply_filters( 'wp_sitemaps_posts_query_args', $own, 'job' );
$json = (string) json_encode( $args );
chk( "WordPress' sitemap: expiry condition beside the condition of another plugin", str_contains( $json, 'job_expiry_date' ) && str_contains( $json, 'other' ) && ( $args['meta_query']['relation'] ?? '' ) === 'AND' && $args['orderby'] === 'ID', $args );
chk( 'and nothing about job_featured: such a job has a page', ! str_contains( $json, 'job_featured' ) );
chk( 'other post types are unchanged', apply_filters( 'wp_sitemaps_posts_query_args', $own, 'post' ) === $own );

foreach ( [ 'rank_math/sitemap/get_posts/where' => 'p.ID', 'rank_math/sitemap/post_count/where' => 'p.ID', 'rank_math/html_sitemap/get_posts/where' => 'p.ID', 'wpseo_posts_where' => 'wp_posts.ID', 'wpseo_typecount_where' => 'wp_posts.ID' ] as $hook => $column ) {
	$sql = apply_filters( $hook, false, 'job' );
	chk( "{$hook}: expired jobs excluded by {$column}", is_string( $sql ) && str_starts_with( ltrim( $sql ), 'AND NOT EXISTS' ) && str_contains( $sql, "= {$column} " ) && str_contains( $sql, "'2026-01-15'" ), $sql );
	chk( "{$hook}: no percent sign, the SQL is prepared again", is_string( $sql ) && ! str_contains( $sql, '%' ) );
	chk( "{$hook}: other post types are unchanged", apply_filters( $hook, false, 'post' ) === false );
}

foreach ( [ 'get_previous_post_where', 'get_next_post_where' ] as $hook ) {
	$sql = apply_filters( $hook, 'WHERE 1', false, '', 'category', $GLOBALS['posts'][1] );
	chk( "{$hook}: expired jobs are skipped", str_starts_with( $sql, 'WHERE 1 AND NOT EXISTS' ) && str_contains( $sql, '= p.ID ' ), $sql );
	chk( "{$hook}: only between jobs", apply_filters( $hook, 'WHERE 1', false, '', 'category', $GLOBALS['posts'][3] ) === 'WHERE 1' );
}

eval( 'namespace RankMath\Sitemap; class Cache { public static array $calls = []; public static function invalidate_storage( ?string $type = null ): void { self::$calls[] = $type; } }' );
apply_filters( 'rank_math/sitemap/enable_caching', false );
chk( 'Rank Math stores nothing: nothing to renew', RankMath\Sitemap\Cache::$calls === [] );
chk( 'Rank Math keeps its setting', apply_filters( 'rank_math/sitemap/enable_caching', true ) === true );
apply_filters( 'rank_math/sitemap/enable_caching', true );
chk( 'the stored sitemap of the jobs is renewed once a day', RankMath\Sitemap\Cache::$calls === [ 'job' ], RankMath\Sitemap\Cache::$calls );
$GLOBALS['options']['jpkcom_acf_jobs_sitemap_day'] = '2026-01-14';
apply_filters( 'rank_math/sitemap/enable_caching', true );
chk( 'and again the next day', RankMath\Sitemap\Cache::$calls === [ 'job', 'job' ], RankMath\Sitemap\Cache::$calls );

// --- Site search ----------------------------------------------------------------------------

echo "\nSite search\n";

$sql = apply_filters( 'posts_where', ' AND 1', new WP_Query( [ 'main' => true, 'search' => true ] ) );
chk( 'expired jobs are left out, other post types stay', str_starts_with( $sql, " AND 1 AND ( wp_posts.post_type <> 'job' OR NOT EXISTS (" ) && str_contains( $sql, "'2026-01-15'" ) && substr_count( $sql, '(' ) === substr_count( $sql, ')' ), $sql );
chk( 'other pages of the website: unchanged', apply_filters( 'posts_where', ' AND 1', new WP_Query( [ 'main' => true ] ) ) === ' AND 1' );
chk( 'search of another query, for example REST: unchanged', apply_filters( 'posts_where', ' AND 1', new WP_Query( [ 'search' => true ] ) ) === ' AND 1' );

echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail === 0 ? 0 : 1 );
