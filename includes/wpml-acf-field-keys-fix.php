<?php
/**
 * WPML + ACF Field Keys Fix
 *
 * Ensures ACF field keys (_field_name) are copied to WPML translations.
 * This is required for ACF to properly format field values in translations.
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.2.2
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'WPINC' ) ) {
	die;
}

// Only load if WPML is active
if ( ! class_exists( 'SitePress' ) ) {
	return;
}

/**
 * Copy the ACF field keys a translation does not have yet
 *
 * ACF stores the key of a field next to its value: "_job_type" => "field_…".
 * Without that key it cannot format the value (e.g. it returns IDs instead of
 * post objects). Nothing else is copied: other hidden meta (SEO texts, settings
 * of other plugins) belongs to its own plugin, and get_post_meta() returns arrays
 * serialized here, so a copy of them would be broken.
 *
 * Not limited to the post types of this plugin, because sites rely on it for
 * their other ACF fields too.
 *
 * @since 1.6.0
 *
 * @param int $original_id    Post ID of the original.
 * @param int $translation_id Post ID of the translation.
 * @return void
 */
function jpkcom_acf_jobs_copy_acf_field_keys( int $original_id, int $translation_id ): void {

	if ( $original_id < 1 || $translation_id < 1 ) {
		return;
	}

	foreach ( (array) get_post_meta( $original_id ) as $meta_key => $meta_values ) {

		$meta_value = $meta_values[0] ?? null;

		if (
			! str_starts_with( (string) $meta_key, '_' )
			|| ! is_string( $meta_value )
			|| 1 !== preg_match( '/^field_[A-Za-z0-9_]+$/D', $meta_value )
			|| ! empty( get_post_meta( $translation_id, $meta_key, true ) )
		) {
			continue;
		}

		update_post_meta( $translation_id, $meta_key, $meta_value );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( "WPML ACF Fix: Copied $meta_key = $meta_value to post $translation_id" );
		}
	}
}

/**
 * Copy the field keys when WPML has finished or saved a translation
 *
 * wpml_translation_job_saved runs earlier in the translation process and might
 * be more reliable for some WPML versions.
 *
 * @since 1.6.0 One callback for both hooks.
 *
 * @param mixed $new_post_id Post ID of the translation.
 * @param mixed $fields      The fields being saved.
 * @param mixed $job         The WPML translation job object.
 * @return void
 */
function jpkcom_acf_jobs_wpml_translation_saved( mixed $new_post_id, mixed $fields = null, mixed $job = null ): void {

	jpkcom_acf_jobs_copy_acf_field_keys( (int) ( $job->original_doc_id ?? 0 ), (int) $new_post_id );

}
add_action( 'wpml_pro_translation_completed', 'jpkcom_acf_jobs_wpml_translation_saved', 10, 3 );
add_action( 'wpml_translation_job_saved', 'jpkcom_acf_jobs_wpml_translation_saved', 10, 3 );
