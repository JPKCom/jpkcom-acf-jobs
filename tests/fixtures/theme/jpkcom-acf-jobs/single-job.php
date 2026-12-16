<?php
/**
 * A theme's own copy of single-job.php, made before the plugin checked passwords.
 *
 * It knows nothing about a password, prints the image and reads one field directly. Used by
 * tests/test-password-protection.php.
 */

get_header();
the_post();

the_post_thumbnail( 'jpkcom-acf-job-header' );

jpkcom_acf_jobs_get_template_part( slug: 'partials/job/job_closed' );
jpkcom_acf_jobs_get_template_part( slug: 'partials/job/job_short_description' );
jpkcom_acf_jobs_get_template_part( slug: 'partials/job/job_type' );
jpkcom_acf_jobs_get_template_part( slug: 'partials/job/job_company' );
jpkcom_acf_jobs_get_template_part( slug: 'partials/job/job_location' );

echo '<p class="direct">' . get_field( 'job_short_description' ) . '</p>';
echo jpkcom_acf_jobs_get_schema_job_posting( post_id: get_the_ID() );

get_footer();
