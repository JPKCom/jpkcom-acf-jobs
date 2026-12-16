<?php
/**
 * A theme's own single-job.php with its own markup and none of the plugin's partials.
 * Used by tests/test-password-protection.php.
 */

get_header();
the_post();

the_title( '<h1>', '</h1>' );
echo '<p>' . get_field( 'job_short_description' ) . '</p>';
echo '<p>' . implode( ', ', array_column( get_field( 'job_type' ), 'label' ) ) . '</p>';

get_footer();
