<?php
/**
 * Password protection for the fields of jobs, companies and locations
 *
 * WordPress protects the content and the excerpt of a post with a password.
 * Everything else this plugin shows is an ACF field or the featured image, and
 * neither get_field() nor the thumbnail functions know post passwords. So the
 * password is checked here, where ACF formats a value for display and where
 * core looks up the image: that covers the plugin's templates, the copies of
 * them in themes, the shortcode and the redirect to job_url alike.
 *
 * Loaded directly by the main file, not through jpkcom_acfjobs_locate_file():
 * the protection must not depend on which modules a theme replaces.
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.5.10
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Whether the fields of a post are hidden in the current request
 *
 * True for a job, company or location whose password the visitor has not
 * entered. As for the post content, editors need the password on the website
 * too; in wp-admin, AJAX, REST and XML-RPC everybody who can edit the post reads
 * its fields without it. Cron and WP-CLI always do.
 *
 * @since 1.5.10
 *
 * @param int $post_id Post ID.
 * @return bool True when the fields must not be shown.
 */
function jpkcom_acf_jobs_fields_hidden( int $post_id ): bool {

    // A revision has fields of its own but no password: its job decides.
    $post_id = wp_is_post_revision( $post_id ) ?: $post_id;

    if ( ! in_array( needle: get_post_type( $post_id ), haystack: [ 'job', 'job_company', 'job_location' ], strict: true ) ) {

        return false;

    }

    if ( ! post_password_required( $post_id ) || wp_doing_cron() || ( defined( constant_name: 'WP_CLI' ) && WP_CLI ) ) {

        return false;

    }

    // is_admin() is also true for admin-ajax.php and admin-post.php, which
    // answer visitors who are not logged in.
    if ( is_admin() || wp_is_serving_rest_request() || ( defined( constant_name: 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {

        return ! current_user_can( 'edit_post', $post_id );

    }

    return true;

}


/**
 * Hide a field value when ACF formats it for display
 *
 * Only here, never in acf/pre_load_value: ACF reads the unformatted value when
 * it saves (the old rows in add_row(), the other side of a two-way relation,
 * the inputs of acf_form()), and what is hidden from it there it deletes.
 *
 * @since 1.5.10
 *
 * @param mixed $check   Null, or the value another callback returned.
 * @param mixed $value   The loaded value.
 * @param mixed $post_id ACF post ID: 5 or "post_5" for posts, "term_5" or "options" otherwise.
 * @param array $field   The field.
 * @return mixed An empty value of the field's type for a hidden field, $check otherwise.
 */
function jpkcom_acf_jobs_hide_field_value( mixed $check, mixed $value, mixed $post_id, array $field ): mixed {

    $object = acf_decode_post_id( $post_id );

    if ( $object['type'] !== 'post' || ! jpkcom_acf_jobs_fields_hidden( post_id: (int) $object['id'] ) ) {

        return $check;

    }

    // redirects.php sends visitors of an expired job to the archive, also
    // without the password.
    if ( ( $field['name'] ?? '' ) === 'job_expiry_date' && doing_action( 'template_redirect' ) ) {

        return $check;

    }

    // An empty value of the same kind: templates pass a required list straight
    // to array functions.
    return match ( $field['type'] ?? '' ) {
        'checkbox', 'post_object', 'relationship', 'taxonomy', 'user', 'gallery', 'group', 'repeater', 'flexible_content', 'link' => [],
        'true_false', 'image', 'file' => false,
        default => '',
    };

}
add_filter( 'acf/pre_format_value', 'jpkcom_acf_jobs_hide_field_value', 10, 4 );


/**
 * Hide the featured image of a locked job, company or location
 *
 * It is no ACF field, so the filter above does not reach it. Filtering the ID
 * covers the template functions, also in a theme's own templates, and the image
 * in core's REST and oEmbed answers. Whoever can edit the post must still
 * get the ID in wp-admin, REST and XML-RPC: a client that reads no image and
 * saves the post deletes the stored one.
 *
 * @since 1.5.12
 *
 * @param mixed $thumbnail_id Attachment ID, or false.
 * @param mixed $post         Post object, post ID or null.
 * @return mixed 0 for a hidden image, the given value otherwise.
 */
function jpkcom_acf_jobs_hide_thumbnail_id( mixed $thumbnail_id, mixed $post = null ): mixed {

    $post = get_post( $post );

    return $post instanceof WP_Post && jpkcom_acf_jobs_fields_hidden( post_id: $post->ID ) ? 0 : $thumbnail_id;

}
add_filter( 'post_thumbnail_id', 'jpkcom_acf_jobs_hide_thumbnail_id', 10, 2 );


/**
 * Print the password form on a locked single job that has not shown it yet
 *
 * For themes with their own single-job.php, which does not know about the form:
 * jpkcom_acf_jobs_get_template_part() calls this in place of the first partial.
 * A template without any of the plugin's partials gets the form in the footer,
 * because without it nobody could enter the password.
 *
 * @since 1.5.10
 *
 * @return void
 */
function jpkcom_acf_jobs_password_form_fallback(): void {

    $post_id = (int) get_queried_object_id();

    if ( is_singular( 'job' ) && post_password_required( $post_id ) && ! did_filter( 'the_password_form' ) ) {

        echo get_the_password_form( $post_id );

    }

}
add_action( 'wp_footer', 'jpkcom_acf_jobs_password_form_fallback' );
