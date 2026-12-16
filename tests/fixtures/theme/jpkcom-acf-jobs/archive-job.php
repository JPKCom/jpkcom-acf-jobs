<?php
/**
 * A theme's own copy of archive-job.php, made before the plugin checked passwords.
 * It shows the image of every job. Used by tests/test-password-protection.php.
 */

get_header();

while ( have_posts() ) {
	the_post();
	the_title( '<h2>', '</h2>' );
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'jpkcom-acf-job-16x9' );
	}
	echo '<p>' . get_field( 'job_short_description' ) . '</p>';
}

get_footer();
