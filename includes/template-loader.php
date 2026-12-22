<?php
/**
 * Template loader with override hierarchy
 *
 * Handles template loading for single and archive views with support for:
 * - Theme overrides (child/parent)
 * - MU plugin overrides
 * - Debug templates (when WP_DEBUG is enabled)
 * - Template partials loading
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.0.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}

/**
 * Locate template file with override support
 *
 * Searches for template files in this priority order:
 * 1. Child Theme: /wp-content/themes/your-child-theme/jpkcom-acf-jobs/
 * 2. Parent Theme: /wp-content/themes/your-theme/jpkcom-acf-jobs/
 * 3. MU plugin override: /wp-content/mu-plugins/jpkcom-acf-jobs-overrides/templates/
 * 4. Plugin itself, only if WP_DEBUG: /wp-content/plugins/jpkcom-acf-jobs/debug-templates/
 * 5. Plugin itself: /wp-content/plugins/jpkcom-acf-jobs/templates/
 *
 * @since 1.0.0
 *
 * @param string $template_name Template filename (e.g., 'single-job.php' or 'partials/job/company.php').
 * @return string|false Full path to template file if found, false otherwise.
 */
function jpkcom_acf_jobs_locate_template( string $template_name ): string|false {

    $search_paths = [
        trailingslashit( get_stylesheet_directory() ) . 'jpkcom-acf-jobs/' . $template_name,
        trailingslashit( get_template_directory() ) . 'jpkcom-acf-jobs/' . $template_name,
        trailingslashit( WPMU_PLUGIN_DIR ) . 'jpkcom-acf-jobs-overrides/templates/' . $template_name,
    ];

    /**
     * Filter template search paths
     *
     * Allows developers to add custom template locations.
     *
     * @since 1.0.0
     *
     * @param string[] $search_paths  Array of paths to search.
     * @param string   $template_name Template filename being searched.
     */
    $search_paths = apply_filters( 'jpkcom_acf_jobs_template_paths', $search_paths, $template_name );

    // Search in Child/Parent-Theme or MU-Plugin
    foreach ( $search_paths as $path ) {

        if ( file_exists( filename: $path ) ) {

            return $path;

        }

    }

    // Fallback: Plugin path. debug-templates/ holds only the single and archive
    // templates, so everything else comes from templates/ with WP_DEBUG too.
    $folders = ( defined( constant_name: 'WP_DEBUG' ) && WP_DEBUG ) ? [ 'debug-templates/', 'templates/' ] : [ 'templates/' ];

    foreach ( $folders as $folder ) {

        $plugin_template = trailingslashit( JPKCOM_ACFJOBS_PLUGIN_PATH ) . $folder . $template_name;

        if ( file_exists( filename: $plugin_template ) ) {

            return $plugin_template;

        }

    }

    return false;

}


/**
 * Template loader for singular and archive templates
 *
 * Intercepts WordPress template_include filter and loads custom templates
 * for job, job_company, and job_location post types (single and archive views).
 * The plugin has no archive template for companies and locations, because they have
 * no archive; a site that adds one can bring the template in its theme.
 * The embed view (/embed/) stays with WordPress, which has its own template for it.
 *
 * @since 1.0.0
 *
 * @param string $template Default template path from WordPress.
 * @return string Template path to use (plugin template or default).
 */
function jpkcom_acf_jobs_template_include( string $template ): string {

    // Without ACF the theme's own template is shown: these all read ACF fields.
    if ( is_embed() || ! function_exists( function: 'get_field' ) ) {

        return $template;

    }

    // Handle single templates for custom post types
    if ( is_singular( [ 'job', 'job_company', 'job_location' ] ) ) {

        $post_type = get_post_type();

        if ( $post_type ) {

            $single_template = jpkcom_acf_jobs_locate_template( template_name: "single-{$post_type}.php" );

            if ( $single_template ) {

                $template = $single_template;

            }

        }

    }

    // Handle archive templates
    $archive_post_types = [ 'job', 'job_company', 'job_location' ];

    foreach ( $archive_post_types as $type ) {

        if ( is_post_type_archive( $type ) ) {

            $archive_template = jpkcom_acf_jobs_locate_template( template_name: "archive-{$type}.php" );

            if ( $archive_template ) {

                $template = $archive_template;

            }

        }

    }

    /**
     * Filter final template path before returning
     *
     * Last-chance filter to modify or override the template. Runs on every page
     * except embeds, as long as ACF is active.
     *
     * @since 1.0.0
     * @since 1.6.0 Also runs for the plugin's own single and archive templates.
     *
     * @param string $template Template path to be used.
     */
    $template = apply_filters( 'jpkcom_acf_jobs_final_template', $template );

    return $template;

}
add_filter( 'template_include', 'jpkcom_acf_jobs_template_include', 20 );


if ( ! function_exists( function: 'jpkcom_acf_jobs_get_template_part' ) ) {
    /**
     * Load partial templates with full override support
     *
     * Similar to WordPress get_template_part() but uses the plugin's
     * template hierarchy system. Useful for loading reusable template partials.
     *
     * Example usage:
     *   jpkcom_acf_jobs_get_template_part('partials/job/job_company');
     *   jpkcom_acf_jobs_get_template_part('partials/job/job_company', 'detailed');
     *
     * @since 1.0.0
     *
     * @param string $slug Template slug (e.g., 'partials/job/job_company').
     * @param string $name Optional. Template name/variation (e.g., 'alternative'). Default empty.
     * @return void
     */
    function jpkcom_acf_jobs_get_template_part( string $slug, string $name = '' ): void {

        // For a theme that uses the partials in a template of its own.
        if ( ! function_exists( function: 'get_field' ) ) {

            return;

        }

        // A job behind a password: its partials would only print empty labels. In
        // their place the single page shows the password form, also in a theme's
        // own single-job.php. Not for job_closed, which sits in the page header.
        if ( str_starts_with( haystack: $slug, needle: 'partials/job/' ) && post_password_required() ) {

            if ( $slug !== 'partials/job/job_closed' ) {

                jpkcom_acf_jobs_password_form_fallback();

            }

            return;

        }

        $template_name = $slug . ( $name ? '-' . $name : '' ) . '.php';
        $template_path = jpkcom_acf_jobs_locate_template( template_name: $template_name );

        if ( $template_path && file_exists( filename: $template_path ) ) {

            include $template_path;

        } elseif ( defined( constant_name: 'WP_DEBUG' ) && WP_DEBUG ) {

            error_log( message: "[jpkcom_acf_jobs] Template not found: {$template_name}" );

        }

    }

}
