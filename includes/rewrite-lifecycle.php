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
 * On multisite the activation hook runs for one site only, however many sites
 * the network activation covers. The other sites notice that their own rule is
 * missing and flush themselves, at most once a day.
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

if ( ! defined( 'JPKCOM_ACFJOBS_FLUSH_ATTEMPT_OPTION' ) ) {
	/**
	 * Option with the time a site of a multisite last tried to get its missing rule
	 *
	 * @since 1.6.0
	 */
	define( 'JPKCOM_ACFJOBS_FLUSH_ATTEMPT_OPTION', 'jpkcom_acfjobs_flush_attempt' );
}

if ( ! defined( 'JPKCOM_ACFJOBS_ACTIVATED_OPTION' ) ) {
	/**
	 * Network option with the time of the last activation on a multisite
	 *
	 * An activation allows every site a new attempt: its rules may have been
	 * rebuilt without the plugin in the meantime.
	 *
	 * @since 1.6.0
	 */
	define( 'JPKCOM_ACFJOBS_ACTIVATED_OPTION', 'jpkcom_acfjobs_activated' );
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

		if ( is_multisite() ) {
			update_site_option( JPKCOM_ACFJOBS_ACTIVATED_OPTION, time() );
		}
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_rewrite_rule_missing' ) ) {
	/**
	 * Whether the stored rules lack the rule for this site's single jobs
	 *
	 * Core builds the rule here, so it has the front of this site's own permalink
	 * structure: the rules of a new site can contain `blog/job/…` of the main
	 * site while its own URLs start with `job/`.
	 *
	 * @since 1.6.0
	 * @return bool False when permalinks are off, or no rules are stored: then
	 *              WordPress builds them itself.
	 */
	function jpkcom_acfjobs_rewrite_rule_missing(): bool {
		global $wp_rewrite;

		$rules  = get_option( 'rewrite_rules' );
		$struct = $wp_rewrite->extra_permastructs['job'] ?? null;

		if ( ! $wp_rewrite->using_permalinks() || ! is_array( $rules ) || [] === $rules || ! is_array( $struct ) ) {
			return false;
		}

		// preg_index(): `$matches[1]` while core rebuilds the rules, `$1` here.
		$own = array_search(
			'index.php?job=' . $wp_rewrite->preg_index( 1 ) . '&page=' . $wp_rewrite->preg_index( 2 ),
			$wp_rewrite->generate_rewrite_rules( $struct['struct'], $struct['ep_mask'], $struct['paged'], $struct['feed'], $struct['forcomments'], $struct['walk_dirs'], $struct['endpoints'] ),
			true
		);

		return is_string( $own ) && ! isset( $rules[ $own ] );
	}
}

if ( ! function_exists( 'jpkcom_acfjobs_may_repair_rewrites' ) ) {
	/**
	 * Whether this site of a multisite has to flush because its rule is missing
	 *
	 * At most once a day, so a site whose own code removes the rule does not flush
	 * on every request, and once more after each activation. Not in WP-CLI, where
	 * --skip-plugins and --skip-themes would leave out the rules of others.
	 *
	 * @since 1.6.0
	 * @return bool
	 */
	function jpkcom_acfjobs_may_repair_rewrites(): bool {
		if ( ! is_multisite() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! jpkcom_acfjobs_rewrite_rule_missing() ) {
			return false;
		}

		// Out of the same query as the rules. get_option() asks the database again
		// for an option that was missing then, and would find the attempt a parallel
		// request has just stored, while this request still has the old rules.
		$attempt = (int) ( wp_load_alloptions()[ JPKCOM_ACFJOBS_FLUSH_ATTEMPT_OPTION ] ?? 0 );
		$elapsed = time() - $attempt;

		// Negative: the clock was set back since.
		return $elapsed < 0 || $elapsed >= DAY_IN_SECONDS || $attempt <= (int) get_site_option( JPKCOM_ACFJOBS_ACTIVATED_OPTION, 0 );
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
	 * On multisite a site whose rule is missing asks for the flush itself.
	 *
	 * @since 1.5.9
	 * @return void
	 */
	function jpkcom_acfjobs_apply_rewrite_flush(): void {
		$flag = get_option( JPKCOM_ACFJOBS_FLUSH_OPTION, null );

		if ( null === $flag ) {
			add_option( JPKCOM_ACFJOBS_FLUSH_OPTION, '0', '', true );
		}

		// Through the flag, so that parallel requests flush too until the rules
		// are written. The flag first: a request that saw only the time of the
		// attempt would neither flush nor have the rules.
		if ( '1' !== $flag && jpkcom_acfjobs_may_repair_rewrites() ) {
			update_option( JPKCOM_ACFJOBS_FLUSH_OPTION, '1', true );
			update_option( JPKCOM_ACFJOBS_FLUSH_ATTEMPT_OPTION, time(), true );
			$flag = '1';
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
