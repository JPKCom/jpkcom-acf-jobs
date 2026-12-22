<?php
/*
Plugin Name: JPKCom ACF Jobs
Plugin URI: https://github.com/JPKCom/jpkcom-acf-jobs
Description: Job application plugin for ACF
Version: 1.5.12
Author: Jean Pierre Kolb <jpk@jpkc.com>
Author URI: https://www.jpkc.com/
Contributors: JPKCom
Tags: ACF, Fields, CPT, CTT, Taxonomy, Forms
Requires Plugins: advanced-custom-fields-pro, acf-quickedit-fields
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Network: true
Stable tag: 1.5.12
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: jpkcom-acf-jobs
Domain Path: /languages
Update URI: https://github.com/JPKCom/jpkcom-acf-jobs
*/

declare(strict_types=1);

if ( ! defined( constant_name: 'WPINC' ) ) {
    die;
}

/**
 * Plugin Constants
 *
 * @since 1.0.0
 */
if ( ! defined( 'JPKCOM_ACFJOBS_VERSION' ) ) {
	define( 'JPKCOM_ACFJOBS_VERSION', '1.5.12' );
}

if ( ! defined( 'JPKCOM_ACFJOBS_BASENAME' ) ) {
	define( 'JPKCOM_ACFJOBS_BASENAME', plugin_basename( __FILE__ ) );
}

if ( ! defined( 'JPKCOM_ACFJOBS_PLUGIN_PATH' ) ) {
	define( 'JPKCOM_ACFJOBS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'JPKCOM_ACFJOBS_PLUGIN_URL' ) ) {
	define( 'JPKCOM_ACFJOBS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'JPKCOM_ACFJOBS_ABILITIES' ) ) {
	define( 'JPKCOM_ACFJOBS_ABILITIES', true );
}


/**
 * Initialize Plugin Updater
 *
 * Loads and initializes the GitHub-based plugin updater with SHA256 checksum verification.
 *
 * @since 1.2.0
 * @return void
 */
add_action( 'init', static function (): void {
	$updater_file = JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/class-plugin-updater.php';

	if ( file_exists( $updater_file ) ) {
		require_once $updater_file;

		if ( class_exists( 'JPKComAcfJobsGitUpdate\\JPKComGitPluginUpdater' ) ) {
			new \JPKComAcfJobsGitUpdate\JPKComGitPluginUpdater(
				plugin_file: __FILE__,
				current_version: JPKCOM_ACFJOBS_VERSION,
				manifest_url: 'https://jpkcom.github.io/jpkcom-acf-jobs/plugin_jpkcom-acf-jobs.json'
			);
		}
	}
}, 5 );


/**
 * Load plugin text domain for translations
 *
 * Loads translation files from the /languages directory.
 *
 * @since 1.0.0
 * @return void
 */
function jpkcom_acfjobs_textdomain(): void {
    load_plugin_textdomain(
        'jpkcom-acf-jobs',
        false,
        dirname( path: JPKCOM_ACFJOBS_BASENAME ) . '/languages'
    );
}

add_action( 'plugins_loaded', 'jpkcom_acfjobs_textdomain' );


/**
 * Locate file with override support
 *
 * Searches for a file in multiple locations with priority:
 * 1. Child theme
 * 2. Parent theme
 * 3. MU plugin overrides
 * 4. Plugin includes directory
 *
 * @since 1.0.0
 *
 * @param string $filename The filename to locate (without path).
 * @return string|null Full path to the file if found, null otherwise.
 */
function jpkcom_acfjobs_locate_file( string $filename ): ?string {

    $paths = [
        get_stylesheet_directory() . '/jpkcom-acf-jobs/' . $filename,
        get_template_directory() . '/jpkcom-acf-jobs/' . $filename,
        WPMU_PLUGIN_DIR . '/jpkcom-acf-jobs-overrides/' . $filename,
        JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/' . $filename,
    ];

    /**
     * Filter the file search paths
     *
     * @since 1.0.0
     *
     * @param string[] $paths    Array of paths to search.
     * @param string   $filename The filename being located.
     */
    $paths = apply_filters( 'jpkcom_acfjobs_file_paths', $paths, $filename );

    foreach ( $paths as $path ) {

        if ( file_exists( filename: $path ) ) {

            return $path;

        }

    }

    return null;

}


/**
 * Load the password protection of the job fields
 *
 * Not overridable: the protection must not depend on which modules a theme replaces.
 *
 * @since 1.5.10
 */
require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/password-protection.php';


/**
 * Keep unpublished companies, locations and jobs off the website
 *
 * Not overridable, for the same reason.
 *
 * @since 1.6.0
 */
require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/unpublished-relations.php';


/**
 * Load the shared answers about a job: its address, its expiry, its texts as data
 *
 * Not overridable: files that a theme can replace one by one rely on it.
 *
 * @since 1.6.0
 */
require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/job-state.php';


/**
 * Load the notice about an outdated ACF Pro
 *
 * @since 1.6.0
 */
require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/acf-version-notice.php';


/**
 * Load media functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobMedia = jpkcom_acfjobs_locate_file( filename: 'media.php' );

if ( $jpkcomAcfJobMedia ) {

    require_once $jpkcomAcfJobMedia;

}


/**
 * Load archive functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobArchive = jpkcom_acfjobs_locate_file( filename: 'archive.php' );

if ( $jpkcomAcfJobArchive ) {

    require_once $jpkcomAcfJobArchive;

}


/**
 * Load breadcrumb functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobBreadcrumb = jpkcom_acfjobs_locate_file( filename: 'breadcrumb.php' );

if ( $jpkcomAcfJobBreadcrumb ) {

    require_once $jpkcomAcfJobBreadcrumb;

}


/**
 * Load pagination functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobPagination = jpkcom_acfjobs_locate_file( filename: 'pagination.php' );

if ( $jpkcomAcfJobPagination ) {

    require_once $jpkcomAcfJobPagination;

}


/**
 * Load redirect functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobRedirect = jpkcom_acfjobs_locate_file( filename: 'redirects.php' );

if ( $jpkcomAcfJobRedirect ) {

    require_once $jpkcomAcfJobRedirect;

}


/**
 * Load helper functions
 *
 * @since 1.0.0
 */
$jpkcomAcfJobHelpers = jpkcom_acfjobs_locate_file( filename: 'helpers.php' );

if ( $jpkcomAcfJobHelpers ) {

    require_once $jpkcomAcfJobHelpers;

}


/**
 * Register Custom Post Types & Taxonomies
 *
 * Loads and registers job, job_location, job_company post types
 * and job-attribute taxonomy.
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'init', function(): void {

    $post_types_file = jpkcom_acfjobs_locate_file( filename: 'acf-post_types.php' );

    if ( $post_types_file ) {

        require_once $post_types_file;

    }

    $taxonomies_file = jpkcom_acfjobs_locate_file( filename: 'acf-taxonomies.php' );

    if ( $taxonomies_file ) {

        require_once $taxonomies_file;

    }

}, 5 );


/**
 * Rewrite rules on activation and deactivation
 *
 * The activation hook asks the next request to flush (on `init`, priority
 * 999, once every post type and taxonomy above is registered); the
 * deactivation hook unregisters them and flushes. Not overridable like the
 * files above: this is the plugin's lifecycle, not its content.
 *
 * @since 1.5.9
 */
require_once JPKCOM_ACFJOBS_PLUGIN_PATH . 'includes/rewrite-lifecycle.php';

add_action( 'init', 'jpkcom_acfjobs_apply_rewrite_flush', 999 );
register_activation_hook( __FILE__, 'jpkcom_acfjobs_schedule_rewrite_flush' );
register_deactivation_hook( __FILE__, 'jpkcom_acfjobs_deactivate_rewrites' );


/**
 * Register ACF Field Groups
 *
 * Loads programmatically registered ACF field groups for jobs,
 * locations, and companies.
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'plugins_loaded', function(): void {

    $field_groups_file = jpkcom_acfjobs_locate_file( filename: 'acf-field_groups.php' );

    if ( $field_groups_file ) {

        require_once $field_groups_file;

    }

});


/**
 * Load template loader
 *
 * Handles template hierarchy and override system for job templates.
 *
 * @since 1.0.0
 */
$jpkcomAcfJobTemplateLoader = jpkcom_acfjobs_locate_file( filename: 'template-loader.php' );

if ( $jpkcomAcfJobTemplateLoader ) {

    require_once $jpkcomAcfJobTemplateLoader;

}


/**
 * Load WPML + ACF field keys fix
 *
 * Ensures ACF field keys are copied to WPML translations for proper field formatting.
 *
 * @since 1.2.2
 */
$jpkcomAcfJobWpmlFix = jpkcom_acfjobs_locate_file( filename: 'wpml-acf-field-keys-fix.php' );

if ( $jpkcomAcfJobWpmlFix ) {

    require_once $jpkcomAcfJobWpmlFix;

}


/**
 * Load Schema.org functions
 *
 * Generates JobPosting JSON-LD structured data.
 *
 * @since 1.0.0
 */
$jpkcomAcfJobSchema = jpkcom_acfjobs_locate_file( filename: 'schema.php' );

if ( $jpkcomAcfJobSchema ) {

    require_once $jpkcomAcfJobSchema;

}


/**
 * Load job data access
 *
 * Provides the shared visibility rule and the job reader used by the shortcode,
 * the archive query and the Abilities API.
 *
 * @since 1.4.0
 */
$jpkcomAcfJobData = jpkcom_acfjobs_locate_file( filename: 'jobs-data.php' );

if ( $jpkcomAcfJobData ) {

    require_once $jpkcomAcfJobData;

}


/**
 * Load Abilities API integration
 *
 * Registers the read-only job abilities for MCP clients, REST automation and the
 * WordPress AI client. Loaded after jobs-data.php, which it reads through.
 *
 * @since 1.4.0
 */
$jpkcomAcfJobAbilities = jpkcom_acfjobs_locate_file( filename: 'abilities.php' );

if ( $jpkcomAcfJobAbilities ) {

    require_once $jpkcomAcfJobAbilities;

}


/**
 * Load shortcode functions
 *
 * Registers [jpkcom_acf_jobs_list] and [jpkcom_acf_jobs_attributes] shortcodes.
 *
 * @since 1.0.0
 */
$jpkcomAcfJobShortcodes = jpkcom_acfjobs_locate_file( filename: 'shortcodes.php' );

if ( $jpkcomAcfJobShortcodes ) {

    require_once $jpkcomAcfJobShortcodes;

}


/**
 * Load admin pages and settings
 *
 * Registers options page for archive settings and other plugin configuration.
 *
 * @since 1.3.0
 */
$jpkcomAcfJobAdminPages = jpkcom_acfjobs_locate_file( filename: 'admin-pages.php' );

if ( $jpkcomAcfJobAdminPages ) {

    require_once $jpkcomAcfJobAdminPages;

}
