<?php
/**
 * Unpublished companies, locations and jobs stay off the website
 *
 * ACF resolves a post object field to posts of any status. So a company that is
 * still a draft, or was set to private to take it offline, was shown on every
 * page of a job linked to it, with its website, logo and address, and in the
 * structured data. The link fields of this plugin now only return published
 * posts, where ACF formats a value for display: that covers the plugin's
 * templates, the copies of them in themes, the shortcodes and the JSON-LD alike.
 *
 * Loaded directly by the main file, not through jpkcom_acfjobs_locate_file():
 * the rule must not depend on which modules a theme replaces.
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.6.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Whether a field value is formatted for the website
 *
 * True for the plugin's own link fields, on both sides of the relation, except on
 * the screens of wp-admin, which show an editor what is stored. AJAX and
 * admin-post.php requests also count as admin, but they answer visitors too.
 *
 * @since 1.6.0
 *
 * @param array $field The ACF field.
 * @return bool True when only published posts may be returned.
 */
function jpkcom_acf_jobs_is_public_relation( array $field ): bool {

    $keys = [
        'field_68dcfa03be81e', // job_company
        'field_68dcf29cdcfbf', // job_location
        'field_68de31fde1264', // job_company_jobs
        'field_68de308b46c75', // job_location_jobs
    ];

    // A clone field gives its copy a new key and keeps the original in __key.
    if ( ! in_array( needle: $field['__key'] ?? $field['key'] ?? '', haystack: $keys, strict: true ) ) {

        return false;

    }

    return ! is_admin() || wp_doing_ajax() || ( $GLOBALS['pagenow'] ?? '' ) === 'admin-post.php';

}


/**
 * Drop the IDs of unpublished posts before ACF turns them into posts
 *
 * On acf/format_value only, never where ACF loads or saves: what is hidden there
 * is deleted by the next save. Priority 5 is before ACF's own formatting at 10,
 * so the return format of the field and later filters keep working as they are.
 *
 * The same result for everybody, also for editors and in the preview.
 *
 * @since 1.6.0
 *
 * @param mixed $value   Stored value: a post ID, a list of them, or empty.
 * @param mixed $post_id ACF post ID.
 * @param array $field   The field.
 * @return mixed The value without unpublished posts.
 */
function jpkcom_acf_jobs_hide_unpublished_related( mixed $value, mixed $post_id, array $field ): mixed {

    if ( empty( $value ) || ! jpkcom_acf_jobs_is_public_relation( field: $field ) ) {

        return $value;

    }

    $is_published = static function ( mixed $related ): bool {

        // get_post_status( 0 ) would answer for the current post.
        $id = (int) acf_idval( $related );

        return $id > 0 && get_post_status( $id ) === 'publish';

    };

    if ( ! is_array( value: $value ) ) {

        return $is_published( $value ) ? $value : false;

    }

    // One query for the whole list instead of one per post.
    _prime_post_caches( array_map( callback: 'acf_idval', array: $value ), false, false );

    return array_values( array: array_filter( array: $value, callback: $is_published ) );

}
add_filter( 'acf/format_value', 'jpkcom_acf_jobs_hide_unpublished_related', 5, 3 );


/**
 * Return an empty list when no published post is left
 *
 * ACF formats an empty list as false. Templates pass the list to array functions.
 *
 * @since 1.6.0
 *
 * @param mixed $value   Formatted value.
 * @param mixed $post_id ACF post ID.
 * @param array $field   The field.
 * @return mixed An empty array for an empty field with several values, $value otherwise.
 */
function jpkcom_acf_jobs_empty_related_list( mixed $value, mixed $post_id, array $field ): mixed {

    return $value === false && ! empty( $field['multiple'] ) && jpkcom_acf_jobs_is_public_relation( field: $field ) ? [] : $value;

}
add_filter( 'acf/format_value', 'jpkcom_acf_jobs_empty_related_list', 20, 3 );
