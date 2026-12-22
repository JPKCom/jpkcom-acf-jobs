<?php
/**
 * The notice about an outdated ACF Pro: who sees it, where, and for which version.
 *
 * Red against 1.5.12: includes/acf-version-notice.php does not exist.
 *
 * Run with:
 *     php tests/test-acf-version-notice.php
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.6.0
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

$root = dirname( __DIR__ );
$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  PASS  ' : '  FAIL  ' ) . $label . "\n" . ( $ok || $why === '' ? '' : "        {$why}\n" );
}

$GLOBALS['hooks'] = [];
$GLOBALS['state'] = [];

function add_action( string $hook, callable $cb, int $priority = 10, int $args = 1 ): bool {
	$GLOBALS['hooks'][ $hook ][] = $cb;
	return true;
}
function __( string $text, string $domain = '' ): string {
	return $text;
}
function esc_html( string $text ): string {
	return htmlspecialchars( $text );
}
function get_current_screen(): ?object {
	return $GLOBALS['state']['screen'] === null ? null : (object) [ 'id' => $GLOBALS['state']['screen'] ];
}
function current_user_can( string $capability ): bool {
	return $capability === 'update_plugins' && $GLOBALS['state']['can'];
}
function is_wp_version_compatible( string $required ): bool {
	return version_compare( $GLOBALS['state']['wp'], $required, '>=' );
}

$file = "{$root}/includes/acf-version-notice.php";

if ( ! is_file( $file ) ) {
	chk( 'includes/acf-version-notice.php exists', false );
	exit( 1 );
}

/** The notice for one situation. */
function notice( string $acf, string $wp, ?string $screen = 'plugins', bool $can = true ): string {
	$GLOBALS['state'] = [ 'acf' => $acf, 'wp' => $wp, 'screen' => $screen, 'can' => $can ];
	ob_start();
	jpkcom_acf_version_notice();
	return (string) ob_get_clean();
}

require $file;
chk( 'without ACF there is no notice and no error', notice( '1.0', '7.2' ) === '' );

eval( 'function acf_get_setting( string $name ): mixed { return $name === "version" ? $GLOBALS["state"]["acf"] : null; }' );

$cases = [
	// ACF, WordPress, notice expected, required version
	[ '6.8.13.1', '7.2', '' ],
	[ '6.8.14', '7.2', '' ],
	[ '6.10.0', '7.3', '' ],
	[ '6.8.13', '7.2', '6.8.13.1' ],
	[ '6.8.11', '7.2', '6.8.13.1' ],
	[ '6.8.11', '7.1.3', '' ],
	[ '6.8.13', '7.0', '' ],
	[ '6.8.10', '7.1.3', '6.8.11' ],
	[ '6.0', '7.0', '6.8.11' ],
	[ '6.8.10', '7.2', '6.8.13.1' ],
];
foreach ( $cases as [ $acf, $wp, $required ] ) {
	$html = notice( $acf, $wp );
	chk(
		"ACF {$acf} on WordPress {$wp}: " . ( $required === '' ? 'no notice' : "asks for {$required}" ),
		$required === '' ? $html === '' : str_contains( $html, "Pro {$required} or newer" ) && str_contains( $html, "Version {$acf} is installed" ),
		$html
	);
}

chk( 'the text damage is named on WordPress 7.2 only', str_contains( notice( '6.8.10', '7.2' ), 'damage links' ) && ! str_contains( notice( '6.8.10', '7.1' ), 'damage links' ) );
chk( 'the missing permission check up to ACF 6.8.10 only', str_contains( notice( '6.8.10', '7.2' ), 'not allowed to edit' ) && ! str_contains( notice( '6.8.13', '7.2' ), 'not allowed to edit' ) );

foreach ( [ 'plugins', 'plugins-network', 'update-core', 'update-core-network' ] as $screen ) {
	chk( "shown on the screen {$screen}", notice( '6.0', '7.2', $screen ) !== '' );
}
foreach ( [ 'dashboard', 'edit-job', 'job', null ] as $screen ) {
	chk( 'not shown on ' . ( $screen ?? 'a page without a screen' ), notice( '6.0', '7.2', $screen ) === '' );
}
chk( 'not shown to users who cannot update plugins', notice( '6.0', '7.2', 'plugins', false ) === '' );

// The other plugin loads its own copy: same function name, same hook entry.
require $file;
chk(
	'the copy in the other plugin adds the same callback, which WordPress runs once',
	array_unique( $GLOBALS['hooks']['admin_notices'] ) === [ 'jpkcom_acf_version_notice' ]
		&& array_unique( $GLOBALS['hooks']['network_admin_notices'] ) === [ 'jpkcom_acf_version_notice' ]
);

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
