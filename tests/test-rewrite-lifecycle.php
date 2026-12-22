<?php
/**
 * Rewrite rules on activation and deactivation (1.5.9).
 *
 * Up to 1.5.8 nothing flushed the rewrite rules: activated after permalinks
 * were flushed, `/jobs/` answered 404 until they were saved by hand
 * (measured on WordPress 7.2-RC6, WP-CLI 3.0.1 and 2.12). Red against 1.5.8:
 * includes/rewrite-lifecycle.php does not exist and no hook is registered.
 *
 * Run with:
 *     php tests/test-rewrite-lifecycle.php
 *
 * Since 1.6.0 also the repair of the other sites of a multisite.
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.5.9
 */

declare(strict_types=1);

define( 'WPINC', 'wp-includes' );

$root = dirname( __DIR__ );
$pass = 0;
$fail = 0;

function check( string $label, bool $ok, string $detail = '' ): void {
	global $pass, $fail;
	if ( $ok ) {
		++$pass;
		echo "  PASS  {$label}\n";
	} else {
		++$fail;
		echo "  FAIL  {$label}" . ( '' !== $detail ? " - {$detail}" : '' ) . "\n";
	}
}

function chk_flush( string $label, bool $expected, bool $flushed ): void {
	check( $label, $expected === $flushed );
}

// --- WordPress stand-ins -----------------------------------------------------

$GLOBALS['opts']       = [];
$GLOBALS['autoload']   = [];
$GLOBALS['calls']      = [];
$GLOBALS['post_types'] = [];
$GLOBALS['taxonomies'] = [];
$GLOBALS['multisite']  = false;
$GLOBALS['network']    = [];

define( 'DAY_IN_SECONDS', 86400 );

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $name ] : $default;
}
// The autoloaded options, read in one query at the start of the request.
function wp_load_alloptions( $force = false ) {
	return $GLOBALS['alloptions'] ?? $GLOBALS['opts'];
}
function add_option( $name, $value = '', $deprecated = '', $autoload = null ) {
	if ( array_key_exists( $name, $GLOBALS['opts'] ) ) {
		return false;
	}
	$GLOBALS['opts'][ $name ]     = $value;
	$GLOBALS['autoload'][ $name ] = $autoload;
	$GLOBALS['calls'][]           = "add_option:{$name}={$value}";
	return true;
}
function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['opts'][ $name ]     = $value;
	$GLOBALS['autoload'][ $name ] = $autoload;
	$GLOBALS['calls'][]           = "update_option:{$name}={$value}";
	return true;
}
function is_multisite() {
	return $GLOBALS['multisite'];
}
function get_site_option( $name, $default = false ) {
	return $GLOBALS['network'][ $name ] ?? $default;
}
function update_site_option( $name, $value ) {
	$GLOBALS['network'][ $name ] = $value;
	return true;
}
function flush_rewrite_rules( $hard = true ) {
	$GLOBALS['calls'][] = 'flush:' . ( $hard ? 'hard' : 'soft' );
}
function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['calls'][] = "add_action:{$hook}:" . ( is_string( $cb ) ? $cb : 'closure' ) . ":{$prio}";
	return true;
}
function wp_cache_delete( $key, $group = '' ) {
	$GLOBALS['calls'][] = "wp_cache_delete:{$group}:{$key}";
	return true;
}
function post_type_exists( $pt ) { return isset( $GLOBALS['post_types'][ $pt ] ); }
function taxonomy_exists( $t ) { return isset( $GLOBALS['taxonomies'][ $t ] ); }
function unregister_post_type( $pt ) {
	unset( $GLOBALS['post_types'][ $pt ] );
	$GLOBALS['calls'][] = "unregister_post_type:{$pt}";
	return true;
}
function unregister_taxonomy( $t ) {
	unset( $GLOBALS['taxonomies'][ $t ] );
	$GLOBALS['calls'][] = "unregister_taxonomy:{$t}";
	return true;
}

$file = $root . '/includes/rewrite-lifecycle.php';
check( 'includes/rewrite-lifecycle.php exists', is_file( $file ) );

$fn = static fn( string $suffix ): string => 'jpkcom_acfjobs_' . $suffix;

if ( is_file( $file ) ) {
	require_once $file;
}

if ( function_exists( $fn( 'rewrite_objects' ) ) ) {
	$opt     = 'jpkcom_acfjobs_flush_rewrite';
	$objects = ( $fn( 'rewrite_objects' ) )();

	// The list must match what the registration files register.
	preg_match_all( "/register_post_type\\(\\s*'([^']+)'/", (string) file_get_contents( $root . '/includes/acf-post_types.php' ), $m_pt );
	preg_match_all( "/register_taxonomy\\(\\s*'([^']+)'/", (string) file_get_contents( $root . '/includes/acf-taxonomies.php' ), $m_tax );
	$sorted = static function ( array $a ): array { sort( $a ); return $a; };
	check( 'post type list matches includes/acf-post_types.php', $sorted( $objects['post_types'] ) === $sorted( $m_pt[1] ), json_encode( $m_pt[1] ) );
	check( 'taxonomy list matches includes/acf-taxonomies.php', $sorted( $objects['taxonomies'] ) === $sorted( $m_tax[1] ), json_encode( $m_tax[1] ) );

	// Activation.
	( $fn( 'schedule_rewrite_flush' ) )();
	check( 'activation: flag set to 1, autoloaded', '1' === $GLOBALS['opts'][ $opt ] && true === $GLOBALS['autoload'][ $opt ] );
	check( 'activation: no flush in the activation request', ! in_array( 'flush:soft', $GLOBALS['calls'], true ) && ! in_array( 'flush:hard', $GLOBALS['calls'], true ) );

	// Next request.
	// flush_rewrite_rules() during `init` only schedules the rebuild for
	// `wp_loaded`. Clearing the flag before that let every request started in
	// between see '0' and the old rules (measured on 7.2-RC6: 31 of 40 parallel
	// requests right after the activation answered 404).
	$GLOBALS['calls'] = [];
	( $fn( 'apply_rewrite_flush' ) )();
	check(
		'next init: one soft flush, the flag cleared only on wp_loaded at PHP_INT_MAX (after the rules are written)',
		[ 'flush:soft', 'add_action:wp_loaded:' . $fn( 'clear_rewrite_flush' ) . ':' . PHP_INT_MAX ] === $GLOBALS['calls'],
		json_encode( $GLOBALS['calls'] )
	);
	check( 'next init: the flag is still 1 until then, so a parallel request flushes too', '1' === $GLOBALS['opts'][ $opt ] );
	$GLOBALS['calls'] = [];
	( $fn( 'apply_rewrite_flush' ) )();
	check( 'a parallel request in that window flushes as well', 'flush:soft' === ( $GLOBALS['calls'][0] ?? '' ), json_encode( $GLOBALS['calls'] ) );
	if ( function_exists( $fn( 'clear_rewrite_flush' ) ) ) {
		// This request wrote the rules: its option cache holds them, nothing to reload.
		$GLOBALS['wp_rewrite']              = new stdClass();
		$GLOBALS['wp_rewrite']->rules       = [ 'job/([^/]+)/?$' => 'index.php?job=$matches[1]' ];
		$GLOBALS['opts']['rewrite_rules']   = $GLOBALS['wp_rewrite']->rules;
		$GLOBALS['calls'] = [];
		( $fn( 'clear_rewrite_flush' ) )();
		check( 'wp_loaded: flag reset to 0, autoloaded', [ "update_option:{$opt}=0" ] === $GLOBALS['calls'] && true === $GLOBALS['autoload'][ $opt ], json_encode( $GLOBALS['calls'] ) );

		// A parallel request wrote the same rules first: core's update_option()
		// found no changed row and left this request's option cache on the old
		// rules, which WP::parse_request() reads back (measured on 7.2-RC6: 3 of
		// 4 parallel requests 404 although each had built the new rules).
		$GLOBALS['opts']['rewrite_rules'] = [ '([^/]+)/?$' => 'index.php?attachment=$matches[1]' ];
		$GLOBALS['opts'][ $opt ]          = '1';
		$GLOBALS['calls'] = [];
		( $fn( 'clear_rewrite_flush' ) )();
		check(
			'wp_loaded: a stale option cache is dropped (reloaded from the database), before the flag reset',
			[ 'wp_cache_delete:options:alloptions', 'wp_cache_delete:options:rewrite_rules', "update_option:{$opt}=0" ] === $GLOBALS['calls'],
			json_encode( $GLOBALS['calls'] )
		);
		unset( $GLOBALS['wp_rewrite'], $GLOBALS['opts']['rewrite_rules'] );
	} else {
		check( $fn( 'clear_rewrite_flush' ) . '() exists', false );
	}
	$GLOBALS['calls'] = [];
	( $fn( 'apply_rewrite_flush' ) )();
	check( 'later requests: nothing', [] === $GLOBALS['calls'], json_encode( $GLOBALS['calls'] ) );

	// Updated installation, never activated with this version: no option yet.
	unset( $GLOBALS['opts'][ $opt ] );
	$GLOBALS['calls'] = [];
	( $fn( 'apply_rewrite_flush' ) )();
	check( 'missing flag: created as 0, autoloaded, no flush', [ "add_option:{$opt}=0" ] === $GLOBALS['calls'] && true === $GLOBALS['autoload'][ $opt ], json_encode( $GLOBALS['calls'] ) );

	// Multisite: a network activation runs the hook for one site only. The other
	// sites notice that their rule is missing. Red against 1.5.12: they stored '0'
	// and answered 404 until somebody saved the permalinks there by hand.
	$GLOBALS['wp_rewrite'] = new class() {
		public string $front              = '';
		public bool $permalinks           = true;
		public array $rules               = [];
		public array $extra_permastructs  = [];
		public function using_permalinks(): bool {
			return $this->permalinks;
		}
		// Core writes `$1` for as long as it does not rebuild the stored rules.
		public function preg_index( $number ): string {
			return '$' . $number;
		}
		// Two of the rules core builds, the one that is looked for included.
		public function generate_rewrite_rules( $struct, ...$rest ): array {
			$base = str_replace( '%job%', '', ltrim( $struct, '/' ) );
			return [
				$base . '([^/]+)/embed/?$'           => 'index.php?job=$1&embed=true',
				$base . '([^/]+)(?:/([0-9]+))?/?$'   => 'index.php?job=$1&page=$2',
			];
		}
	};
	$own     = 'job/([^/]+)(?:/([0-9]+))?/?$';
	$attempt = 'jpkcom_acfjobs_flush_attempt';
	$site    = static function ( array $opts, string $front = '/' ) use ( $fn ): array {
		$GLOBALS['opts']                           = $opts;
		$GLOBALS['autoload']                       = [];
		$GLOBALS['calls']                          = [];
		$GLOBALS['wp_rewrite']->extra_permastructs = [ 'job' => [ 'struct' => $front . 'job/%job%', 'ep_mask' => 1, 'paged' => true, 'feed' => true, 'forcomments' => false, 'walk_dirs' => true, 'endpoints' => true ] ];
		( $fn( 'apply_rewrite_flush' ) )();
		return $GLOBALS['calls'];
	};
	$flushed = static fn( array $calls ): bool => in_array( 'flush:soft', $calls, true );
	$without = [ 'rewrite_rules' => [ '([^/]+)/?$' => 'index.php?name=$matches[1]' ] ];
	$with    = [ 'rewrite_rules' => [ $own => 'index.php?job=$matches[1]&page=$matches[2]' ] ];

	chk_flush( 'single site: a missing rule changes nothing', false, $flushed( $site( $without + [ $opt => '0' ] ) ) );

	$GLOBALS['multisite'] = true;
	chk_flush( 'multisite: a site without any flag flushes', true, $flushed( $site( $without ) ) );
	chk_flush( 'multisite: a site that already stored 0 flushes', true, $flushed( $site( $without + [ $opt => '0' ] ) ) );
	check( 'multisite: through the flag, so a parallel request flushes too', '1' === $GLOBALS['opts'][ $opt ] );
	$writes = array_values( array_filter( $GLOBALS['calls'], static fn( $c ) => str_starts_with( $c, 'update_option:' ) ) );
	check( 'multisite: the flag is written before the time of the attempt, no request in between is left out', "update_option:{$opt}=1" === ( $writes[0] ?? '' ) && str_starts_with( $writes[1] ?? '', "update_option:{$attempt}=" ), json_encode( $writes ) );
	check( 'multisite: the time of the attempt is stored, autoloaded', time() - ( $GLOBALS['opts'][ $attempt ] ?? 0 ) < 5 && true === ( $GLOBALS['autoload'][ $attempt ] ?? null ) );
	chk_flush( 'multisite: a site that has its rule does not flush', false, $flushed( $site( $with + [ $opt => '0' ] ) ) );
	chk_flush( 'multisite: the rule with the prefix of another site does not count', true, $flushed( $site( [ 'rewrite_rules' => [ 'blog/' . $own => 'index.php?job=$matches[1]&page=$matches[2]' ], $opt => '0' ] ) ) );
	chk_flush( 'multisite: the main site has its rule with that prefix', false, $flushed( $site( [ 'rewrite_rules' => [ 'blog/' . $own => 'index.php?job=$matches[1]&page=$matches[2]' ], $opt => '0' ], '/blog/' ) ) );

	chk_flush( 'multisite: not twice within a day', false, $flushed( $site( $without + [ $opt => '0', $attempt => time() - 86000 ] ) ) );
	chk_flush( 'multisite: again after a day', true, $flushed( $site( $without + [ $opt => '0', $attempt => time() - 86401 ] ) ) );
	$GLOBALS['alloptions'] = $without + [ $opt => '0' ];
	chk_flush( 'multisite: an attempt a parallel request stored meanwhile does not count', true, $flushed( $site( $without + [ $opt => '0', $attempt => time() ] ) ) );
	unset( $GLOBALS['alloptions'] );
	chk_flush( 'multisite: a time in the future does not block', true, $flushed( $site( $without + [ $opt => '0', $attempt => time() + 999 ] ) ) );

	$GLOBALS['opts'] = [];
	( $fn( 'schedule_rewrite_flush' ) )();
	chk_flush( 'multisite: an activation allows a new attempt on the same day', true, $flushed( $site( $without + [ $opt => '0', $attempt => time() - 60 ] ) ) );
	$GLOBALS['network'] = [];

	chk_flush( 'multisite: no rules stored, WordPress builds them itself', false, $flushed( $site( [ 'rewrite_rules' => '', $opt => '0' ] ) ) );
	$GLOBALS['wp_rewrite']->permalinks = false;
	chk_flush( 'multisite: plain permalinks need no rule', false, $flushed( $site( $without + [ $opt => '0' ] ) ) );
	$GLOBALS['multisite'] = false;
	unset( $GLOBALS['wp_rewrite'] );

	// Deactivation.
	foreach ( $objects['post_types'] as $pt ) {
		$GLOBALS['post_types'][ $pt ] = true;
	}
	foreach ( $objects['taxonomies'] as $t ) {
		$GLOBALS['taxonomies'][ $t ] = true;
	}
	$GLOBALS['post_types']['post']          = true;
	$GLOBALS['taxonomies']['category']      = true;
	$GLOBALS['taxonomies']['other_plugin']  = true;
	$GLOBALS['calls']                       = [];
	( $fn( 'deactivate_rewrites' ) )();
	$last = end( $GLOBALS['calls'] );
	check( 'deactivation: flushes once, soft, after unregistering', 'flush:soft' === $last && 1 === count( array_filter( $GLOBALS['calls'], static fn( $c ) => str_starts_with( $c, 'flush:' ) ) ) );
	check( 'deactivation: every own post type and taxonomy unregistered', [] === array_intersect( array_keys( $GLOBALS['post_types'] + $GLOBALS['taxonomies'] ), array_merge( $objects['post_types'], $objects['taxonomies'] ) ) );
	check( 'deactivation: core and foreign objects stay', isset( $GLOBALS['post_types']['post'], $GLOBALS['taxonomies']['category'], $GLOBALS['taxonomies']['other_plugin'] ) );
	$GLOBALS['calls'] = [];
	( $fn( 'deactivate_rewrites' ) )();
	check( 'deactivation: objects already gone are skipped', [ 'flush:soft' ] === $GLOBALS['calls'], json_encode( $GLOBALS['calls'] ) );
} else {
	check( 'lifecycle functions exist', false );
}

// --- The main file wires them up ----------------------------------------------

$main = (string) file_get_contents( $root . '/jpkcom-acf-jobs.php' );
check( 'main file loads includes/rewrite-lifecycle.php', str_contains( $main, "'includes/rewrite-lifecycle.php'" ) );
check( 'activation hook schedules the flush', 1 === preg_match( "/register_activation_hook\\(\\s*__FILE__,\\s*'jpkcom_acfjobs_schedule_rewrite_flush'\\s*\\)/", $main ) );
check( 'deactivation hook removes the rewrites', 1 === preg_match( "/register_deactivation_hook\\(\\s*__FILE__,\\s*'jpkcom_acfjobs_deactivate_rewrites'\\s*\\)/", $main ) );
check( 'flush runs on init at priority 999', 1 === preg_match( "/add_action\\(\\s*'init',\\s*'jpkcom_acfjobs_apply_rewrite_flush',\\s*999\\s*\\)/", $main ) );

printf( "\n  %d passed, %d failed\n", $pass, $fail );
exit( $fail > 0 ? 1 : 0 );
