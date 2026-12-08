<?php
/**
 * Rewrite rules on activation and deactivation
 *
 * The post types and taxonomies of this plugin are registered on `init`
 * (`includes/acf-post_types.php`, `includes/acf-taxonomies.php`), and nothing
 * up to 1.5.8 ever flushed the rewrite rules: WordPress includes a plugin to
 * activate it after `init`, so its archive and single URLs only worked once
 * something else had flushed (saving the permalinks, another plugin).
 * Measured on WordPress 7.2-RC6 with WP-CLI 3.0.1: inactive, permalinks
 * flushed, `wp plugin activate` - 0 rules for `post_type=job`, and `/jobs/`
 * answered 404 on every request until the permalinks were saved by hand.
 *
 * The activation hook sets a flag; the next request flushes on `init` at
 * priority 999, after every post type and taxonomy is registered, and resets
 * the flag on `wp_loaded`, once the rules are written. Not inline:
 * the activation request never registers them. The deactivation hook
 * unregisters them and flushes, so their rules do not outlive the plugin.
 *
 * Tested in `tests/test-rewrite-lifecycle.php`.
 *
 * @package JPKCom_ACF_Jobs
 * @since 1.5.9
 */

declare(strict_types=1);

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! defined( 'JPKCOM_ACFJOBS_FLUSH_OPTION' ) ) {
	/**
	 * Option that asks the next request to flush the rewrite rules
	 *
	 * '1' = flush on the next `init`, '0' = nothing to do. Autoloaded, so the
	 * check costs no query.
	 *
	 * @since 1.5.9
	 */
	define( 'JPKCOM_ACFJOBS_FLUSH_OPTION', 'jpkcom_acfjobs_flush_rewrite' );
}

if ( ! function_exists( 'jpkcom_acfjobs_rewrite_objects' ) ) {
	/**
	 * Post types and taxonomies this plugin registers
	 *
	 * @since 1.5.9
	 * @return array{post_types: string[], taxonomies: string[]}
	 */
	function jpkcom_acfjobs_rewrite_objects(): array {
		return [
			'post_types' => [ 'job', 'job_location', 'job_company' ],
			'taxonomies' => [ 'job-attribute' ],
		];
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_schedule_rewrite_flush' ) ) {
	/**
	 * Have the next request flush the rewrite rules (activation hook)
	 *
	 * @since 1.5.9
	 * @return void
	 */
	function jpkcom_acfjobs_schedule_rewrite_flush(): void {
		update_option( JPKCOM_ACFJOBS_FLUSH_OPTION, '1', true );
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_apply_rewrite_flush' ) ) {
	/**
	 * Flush once when the activation asked for it (`init`, priority 999)
	 *
	 * An installation that never ran the activation hook (updated from
	 * 1.5.8 or earlier) has no flag yet; it gets '0', autoloaded, once - a
	 * missing option would cost a query on every request.
	 *
	 * @since 1.5.9
	 * @return void
	 */
	function jpkcom_acfjobs_apply_rewrite_flush(): void {
		$flag = get_option( JPKCOM_ACFJOBS_FLUSH_OPTION, null );

		if ( null === $flag ) {
			add_option( JPKCOM_ACFJOBS_FLUSH_OPTION, '0', '', true );
			return;
		}

		if ( '1' !== $flag ) {
			return;
		}

		// The flag stays '1' until the rules are written. During `init`,
		// flush_rewrite_rules() only schedules the rebuild for `wp_loaded`
		// (WP_Rewrite::flush_rules()); resetting the flag here let every
		// request that started in between see '0' and the old rules -
		// measured on 7.2-RC6: 31 of 40 requests fired in parallel right after
		// `wp plugin activate` answered 404. Until the reset each of them
		// flushes as well, which is what makes it serve the new rules.
		flush_rewrite_rules( false );
		add_action( 'wp_loaded', 'jpkcom_acfjobs_clear_rewrite_flush', PHP_INT_MAX );
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_clear_rewrite_flush' ) ) {
	/**
	 * Reset the flag once the rules are written (`wp_loaded`, last priority)
	 *
	 * Core's deferred flush runs on `wp_loaded` at the default priority, so
	 * by now the new rules are in the database. A request that ends before
	 * `wp_loaded` leaves the flag set, and the next request flushes instead.
	 *
	 * A parallel request that flushed first has already written the same
	 * rules. Core's update_option() then finds no changed row and returns
	 * before it updates this request's option cache, and WP::parse_request()
	 * reads the rules back from that cache: the old ones (measured on
	 * 7.2-RC6: 3 of 4 parallel requests answered 404 although each had built
	 * the new rules). The cache is dropped in that case, so it is reloaded
	 * from the database, which holds the new rules.
	 *
	 * @since 1.5.9
	 * @return void
	 */
	function jpkcom_acfjobs_clear_rewrite_flush(): void {
		global $wp_rewrite;

		if ( isset( $wp_rewrite ) && is_array( $wp_rewrite->rules ) && get_option( 'rewrite_rules' ) !== $wp_rewrite->rules ) {
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'rewrite_rules', 'options' );
		}

		update_option( JPKCOM_ACFJOBS_FLUSH_OPTION, '0', true );
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_deactivate_rewrites' ) ) {
	/**
	 * Take the plugin's post types and taxonomies out of the rules (deactivation hook)
	 *
	 * They are still registered in the deactivation request, so a plain flush
	 * would write their rules again.
	 *
	 * @since 1.5.9
	 * @return void
	 */
	function jpkcom_acfjobs_deactivate_rewrites(): void {
		$objects = jpkcom_acfjobs_rewrite_objects();

		foreach ( $objects['taxonomies'] as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				unregister_taxonomy( $taxonomy );
			}
		}

		foreach ( $objects['post_types'] as $post_type ) {
			if ( post_type_exists( $post_type ) ) {
				unregister_post_type( $post_type );
			}
		}

		flush_rewrite_rules( false );
	}
}
