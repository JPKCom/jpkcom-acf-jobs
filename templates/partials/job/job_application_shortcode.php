<?php
/**
 * Template Partial: job_application_shortcode
 */

// Exit if accessed directly
defined( constant_name: 'ABSPATH' ) || exit;
?>

<?php if ( get_field( 'job_application_show_shortcode' ) ) { ?>
    <?php if ( get_field( 'job_application_shortcode' ) ) { ?>

        <?php
            $job_application_shortcode = (string) get_field( 'job_application_shortcode' );

            // Filtered before the shortcodes run, or the form itself would be stripped.
            // Without a tag there is nothing to filter, and wp_kses_post() would turn
            // every & in an attribute into &amp;.
            if ( str_contains( haystack: $job_application_shortcode, needle: '<' ) ) {

                $job_application_shortcode = wp_kses_post( $job_application_shortcode );

            }

            echo do_shortcode( $job_application_shortcode );
        ?>

    <?php } ?>
<?php } ?>
