<?php
/**
 * Redirect and access control functions
 *
 * Handles four types of redirects:
 * 1. Expired job redirects (redirect to archive if job expired), before all others
 * 2. Job URL redirects (external job application URLs)
 * 3. Location/Company access control (non-editors can't view directly)
 * 4. Job archive redirects (redirect archive to custom URL if disabled)
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.0.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Redirect job posts to external URL if configured
 *
 * Checks for job_url ACF field and redirects to external application URL.
 * An expired job never gets here, except for its editors.
 * Skips redirect for administrators and when WP_DEBUG is enabled.
 * Uses 307 (Temporary Redirect) to preserve the request method.
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'template_redirect', function(): void {

    if ( is_admin() ) {

        return;

    }

    if ( is_singular( 'job' ) && function_exists( function: 'get_field' ) ) {

        global $post;

        if ( ! $post ) {

            return;

        }

        // A capability, not a role name: current_user_can() happens to accept a
        // role because the role is a key in the capability array, but that path
        // bypasses map_meta_cap and misses any differently named role that holds
        // admin rights. The sibling handlers in this file already check caps.
        if ( current_user_can( 'manage_options' ) ) {

            return;

        }

        // Null also for a mail address or phone number: the page shows it as a link.
        $redirect_url = jpkcom_acf_jobs_redirect_target( job_url: get_field( 'job_url', $post->ID ) );

        if ( $redirect_url === null || ( defined( constant_name: 'WP_DEBUG' ) && WP_DEBUG ) ) {

            return;

        }

        wp_redirect( $redirect_url, 307 );

        exit;

    }

});


/**
 * Restrict direct access to job_location and job_company posts
 *
 * Redirects non-editors from directly viewing location/company posts
 * to the main job archive. Uses 302 (Found) status code.
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'template_redirect', function(): void {

    if ( is_singular( [ 'job_location', 'job_company' ] ) ) {

        global $post;

        if ( ! $post ) {

            return;

        }

        if ( ! current_user_can( 'edit_post', $post->ID ) ) {

            wp_safe_redirect( get_post_type_archive_link( 'job' ), 302 );

            exit;

        }

    }

});


/**
 * Redirect expired jobs to archive
 *
 * Checks job_expiry_date ACF field and redirects to job archive if expired.
 * Editors can still view expired jobs. Uses 307 (Temporary Redirect) status.
 * Priority 9: the job is over, so nobody is sent to its external address any more.
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'template_redirect', function(): void {

    if ( is_singular( 'job' ) && function_exists( function: 'get_field' ) ) {

        global $post;

        if ( ! $post ) {

            return;

        }

        if ( current_user_can( 'edit_post', $post->ID ) ) {

            return;

        }

        if ( jpkcom_acf_jobs_date_is_past( date: get_field( 'job_expiry_date', $post->ID ) ) ) {

            wp_safe_redirect( get_post_type_archive_link( 'job' ), 307 );

            exit;

        }

    }

}, 9 );


/**
 * Redirect job archive if disabled
 *
 * Redirects all access to the job archive page when disabled in plugin options.
 * Redirects to custom URL or homepage. Uses 307 (Temporary Redirect) status.
 *
 * @since 1.3.0
 * @return void
 */
add_action( 'template_redirect', function(): void {

    // Only proceed if we're on the job archive page
    if ( ! is_post_type_archive( 'job' ) ) {
        return;
    }

    // Check if archive is disabled
    $disable_archive = get_option( 'jpkcom_acf_job_disable_archive', false );
    if ( ! $disable_archive ) {
        return;
    }

    // Get custom redirect URL (a path like /careers/ too) or use homepage
    $redirect_url = jpkcom_acf_jobs_redirect_target( job_url: [ 'url' => get_option( 'jpkcom_acf_job_archive_redirect_url', '' ) ] )
        ?? home_url( '/' );

    // Validate URL before redirecting
    $redirect_url = esc_url_raw( $redirect_url );
    if ( ! empty( $redirect_url ) ) {
        wp_redirect( $redirect_url, 307 );
        exit;
    }

}, 10 );
