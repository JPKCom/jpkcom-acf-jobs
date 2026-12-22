<?php
/**
 * State of a job: where its page leads, whether it has expired, its texts as data
 *
 * One answer for the redirects, the structured data, the templates, the sitemaps
 * and the abilities, which each had their own.
 *
 * Loaded directly by the main file, not through jpkcom_acfjobs_locate_file():
 * the files that use these functions can be replaced one by one by a theme.
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.6.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Turn stored text into plain text for JSON
 *
 * Titles and terms come out of WordPress as HTML ("Sales &#038; Marketing"), and
 * ACF stores "&amp;" for users without unfiltered_html. JSON is no HTML: a reader
 * would show the entities. Never print the result without escaping it.
 *
 * @since 1.6.0
 *
 * @param mixed $text Stored text or HTML.
 * @return string Plain text, empty for anything that is not a scalar.
 */
function jpkcom_acf_jobs_data_text( mixed $text ): string {

    if ( ! is_scalar( value: $text ) ) {

        return '';

    }

    return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

}


/**
 * Read the address out of an ACF link value
 *
 * @since 1.6.0
 *
 * @param mixed $link Formatted value of a link field.
 * @return string The address as it was entered, or an empty string.
 */
function jpkcom_acf_jobs_link_url( mixed $link ): string {

    $url = is_array( value: $link ) ? ( $link['url'] ?? '' ) : '';

    // What users without unfiltered_html save is stored with "&amp;".
    return is_string( value: $url ) ? str_replace( search: '&amp;', replace: '&', subject: $url ) : '';

}


/**
 * Where the page of a job sends its visitors
 *
 * Null when the page is shown: no address is set, or one the browser cannot open
 * as a page (mailto:, tel:), which the page shows as a link instead.
 *
 * @since 1.6.0
 *
 * @see jpkcom_acf_jobs_contact_link()
 *
 * @param mixed $job_url Formatted value of job_url.
 * @return string|null Absolute address, or null when the page does not redirect.
 */
function jpkcom_acf_jobs_redirect_target( mixed $job_url ): ?string {

    $url = jpkcom_acf_jobs_link_url( link: $job_url );

    if ( empty( $url ) ) {

        return null;

    }

    $trimmed = trim( string: $url );

    if ( str_starts_with( haystack: $trimmed, needle: '//' ) ) {

        return strstr( haystack: home_url(), needle: '//', before_needle: true ) . $trimmed;

    }

    if ( preg_match( '~^[a-z][a-z0-9+.-]*:(//)?~i', $trimmed, $scheme ) ) {

        return isset( $scheme[1] ) ? $trimmed : null;

    }

    return home_url( $url );

}


/**
 * The mail address or phone number set as the address of a job
 *
 * @since 1.6.0
 *
 * @param mixed $job_url Formatted value of job_url.
 * @return array|null [ 'title' => string, 'url' => string ], or null when job_url is anything else.
 */
function jpkcom_acf_jobs_contact_link( mixed $job_url ): ?array {

    $url = trim( string: jpkcom_acf_jobs_link_url( link: $job_url ) );

    if ( ! preg_match( '~^(?!https?:)[a-z][a-z0-9+.-]*:(?!//)([^?]+)~i', $url, $address ) ) {

        return null;

    }

    // Empty for javascript: and every other scheme WordPress does not allow.
    $url = esc_url_raw( $url );

    if ( $url === '' ) {

        return null;

    }

    return [
        'title' => jpkcom_acf_jobs_data_text( text: $job_url['title'] ?? '' ) ?: rawurldecode( $address[1] ),
        'url'   => $url,
    ];

}


/**
 * Whether an expiry date is over
 *
 * A job is shown through its last day.
 *
 * @since 1.6.0
 *
 * @param mixed $date Value of job_expiry_date: Y-m-d, or Ymd where ACF returns the stored value.
 * @return bool True when the date is before today in the site's timezone.
 */
function jpkcom_acf_jobs_date_is_past( mixed $date ): bool {

    if ( empty( $date ) || ! is_scalar( value: $date ) ) {

        return false;

    }

    $date = (string) preg_replace( '/^(\d{4})(\d{2})(\d{2})$/', '$1-$2-$3', (string) $date );

    return $date < current_time( 'Y-m-d' );

}


/**
 * The meta query clause "this job has not expired"
 *
 * Part of the visibility rule in jpkcom_acf_jobs_build_job_query_args(), and all of
 * the rule for a sitemap: a job without a job_featured row is in no list, but its
 * page works.
 *
 * DO NOT SIMPLIFY IT. Two plausible cleanups each shrink the result set with no
 * error and no log line:
 *
 * 1. The NOT EXISTS clause looks redundant next to the empty-string clause. It is
 *    not: WP_Meta_Query rewrites every INNER JOIN to LEFT JOIN as soon as one NOT
 *    EXISTS clause is present. Remove it and every job that has no job_expiry_date
 *    row at all disappears from the list.
 * 2. The comparison looks like it could move to PHP. It cannot: ACF stores dates as
 *    Ymd, and the SQL side compares the raw column through type => 'DATE'. Measured
 *    on WP 7.0.2, CAST('20251130' AS DATE) yields '2025-11-30', so this comparison
 *    is correct as written; a PHP string comparison against the raw value would not
 *    be.
 *
 * @since 1.6.0
 *
 * @return array Meta query clause.
 */
function jpkcom_acf_jobs_not_expired_clause(): array {

    return [
        'relation' => 'OR',
        [
            'key'     => 'job_expiry_date',
            // Site timezone, not UTC: WordPress sets the PHP timezone to UTC
            // (wp-settings.php), so date() would keep an expired job listing
            // visible for the length of the UTC offset after local midnight.
            'value'   => current_time( 'Y-m-d' ),
            'compare' => '>=',
            'type'    => 'DATE',
        ],
        [
            'key'     => 'job_expiry_date',
            'compare' => 'NOT EXISTS',
        ],
        [
            'key'     => 'job_expiry_date',
            'value'   => '',
            'compare' => '=',
        ],
    ];

}


/**
 * The same condition as SQL, for queries that take no meta query
 *
 * A subquery instead of a join, so it adds no rows and needs no second filter. It
 * contains no percent sign: Rank Math and Yoast pass it through $wpdb->prepare().
 *
 * @since 1.6.0
 *
 * @param string $id_column Column with the post ID in the outer query, never user input.
 * @return string Condition with a leading AND.
 */
function jpkcom_acf_jobs_not_expired_sql( string $id_column ): string {

    global $wpdb;

    return $wpdb->prepare(
        " AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS jpkcom_expiry"
        . " WHERE jpkcom_expiry.post_id = {$id_column} AND jpkcom_expiry.meta_key = 'job_expiry_date'"
        . " AND jpkcom_expiry.meta_value NOT IN ( '', '0' ) AND CAST( jpkcom_expiry.meta_value AS DATE ) < %s )",
        current_time( 'Y-m-d' )
    );

}


/**
 * Leave expired jobs out of WordPress' own sitemap
 *
 * Their pages redirect to the archive.
 *
 * @since 1.6.0
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type of this sitemap.
 * @return array Arguments with the expiry condition for jobs.
 */
function jpkcom_acf_jobs_sitemap_query_args( array $args, string $post_type ): array {

    if ( $post_type === 'job' ) {

        $args['meta_query'] = array_filter( [
            'relation' => 'AND',
            $args['meta_query'] ?? [],
            jpkcom_acf_jobs_not_expired_clause(),
        ] );

    }

    return $args;

}
add_filter( 'wp_sitemaps_posts_query_args', 'jpkcom_acf_jobs_sitemap_query_args', 10, 2 );


/**
 * Leave expired jobs out of the sitemaps of Rank Math and Yoast SEO
 *
 * Both replace WordPress' own sitemap and build their queries as SQL, one for the
 * entries and one for the number of pages.
 *
 * @since 1.6.0
 *
 * @param mixed $where     SQL conditions. Yoast starts with false.
 * @param mixed $post_type Post type of this sitemap.
 * @return mixed Conditions with the expiry condition for jobs.
 */
function jpkcom_acf_jobs_seo_sitemap_where( mixed $where, mixed $post_type = '' ): mixed {

    if ( $post_type !== 'job' ) {

        return $where;

    }

    // Rank Math names the table p, Yoast does not rename it.
    $table = str_starts_with( haystack: (string) current_filter(), needle: 'rank_math/' ) ? 'p' : $GLOBALS['wpdb']->posts;

    return (string) $where . jpkcom_acf_jobs_not_expired_sql( id_column: "{$table}.ID" );

}
add_filter( 'rank_math/sitemap/get_posts/where', 'jpkcom_acf_jobs_seo_sitemap_where', 10, 2 );
add_filter( 'rank_math/sitemap/post_count/where', 'jpkcom_acf_jobs_seo_sitemap_where', 10, 2 );
add_filter( 'rank_math/html_sitemap/get_posts/where', 'jpkcom_acf_jobs_seo_sitemap_where', 10, 2 );
add_filter( 'wpseo_posts_where', 'jpkcom_acf_jobs_seo_sitemap_where', 10, 2 );
add_filter( 'wpseo_typecount_where', 'jpkcom_acf_jobs_seo_sitemap_where', 10, 2 );


/**
 * Renew Rank Math's stored sitemap of the jobs once a day
 *
 * Rank Math keeps a sitemap until a job is saved. A job expires without being
 * saved. Rank Math asks this filter before it reads the stored file.
 *
 * @since 1.6.0
 *
 * @param mixed $enabled Whether Rank Math stores its sitemaps.
 * @return mixed The given value.
 */
function jpkcom_acf_jobs_renew_rank_math_sitemap( mixed $enabled ): mixed {

    $today = current_time( 'Y-m-d' );

    if ( $enabled && is_callable( [ 'RankMath\Sitemap\Cache', 'invalidate_storage' ] ) && get_option( 'jpkcom_acf_jobs_sitemap_day' ) !== $today ) {

        update_option( 'jpkcom_acf_jobs_sitemap_day', $today, false );

        \RankMath\Sitemap\Cache::invalidate_storage( 'job' );

    }

    return $enabled;

}
add_filter( 'rank_math/sitemap/enable_caching', 'jpkcom_acf_jobs_renew_rank_math_sitemap' );


/**
 * Leave expired jobs out of the site search
 *
 * A click on such a result only led to the job archive. Only the main query of the
 * website: wp-admin and the REST API keep finding them, because editors work with
 * both. The archive and the lists have their own rule.
 *
 * @since 1.6.0
 *
 * @param string   $where SQL conditions.
 * @param WP_Query $query The query.
 * @return string SQL conditions.
 */
function jpkcom_acf_jobs_search_where( string $where, WP_Query $query ): string {

    global $wpdb;

    if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {

        return $where;

    }

    // Other post types in the same result may have a field of the same name.
    $not_expired = substr( string: jpkcom_acf_jobs_not_expired_sql( id_column: "{$wpdb->posts}.ID" ), offset: strlen( string: ' AND ' ) );

    return $where . " AND ( {$wpdb->posts}.post_type <> 'job' OR {$not_expired} )";

}
add_filter( 'posts_where', 'jpkcom_acf_jobs_search_where', 10, 2 );


/**
 * Skip expired jobs in the links to the previous and the next job
 *
 * Works in the query of get_previous_post() and get_next_post(), so a theme's own
 * job page gets the right neighbours too.
 *
 * @since 1.6.0
 *
 * @param string $where          The WHERE clause.
 * @param mixed  $in_same_term   Unused.
 * @param mixed  $excluded_terms Unused.
 * @param mixed  $taxonomy       Unused.
 * @param mixed  $post           The post whose neighbour is wanted.
 * @return string The WHERE clause with the expiry condition for jobs.
 */
function jpkcom_acf_jobs_adjacent_job_where( string $where, mixed $in_same_term = false, mixed $excluded_terms = '', mixed $taxonomy = '', mixed $post = null ): string {

    return get_post_type( $post ) === 'job' ? $where . jpkcom_acf_jobs_not_expired_sql( id_column: 'p.ID' ) : $where;

}
add_filter( 'get_previous_post_where', 'jpkcom_acf_jobs_adjacent_job_where', 10, 5 );
add_filter( 'get_next_post_where', 'jpkcom_acf_jobs_adjacent_job_where', 10, 5 );
