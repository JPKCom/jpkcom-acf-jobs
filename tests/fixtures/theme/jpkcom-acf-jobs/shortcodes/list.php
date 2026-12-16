<?php
/**
 * A theme's own copy of the list template. Reads the fields directly.
 * Used by tests/test-password-protection.php.
 */

foreach ( $posts as $post_item ) {
	echo '<li>' . get_the_title( $post_item );
	foreach ( get_field( 'job_company', $post_item->ID ) ?: [] as $company ) {
		echo ' ' . get_the_title( $company->ID );
	}
	echo '</li>';
}
