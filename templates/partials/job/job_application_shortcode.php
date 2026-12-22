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
            // Without a tag there is nothing to filter, and wp_kses() would turn
            // every & in an attribute into &amp;.
            if ( str_contains( haystack: $job_application_shortcode, needle: '<' ) ) {

                // Some sites have the <iframe> of an applicant system here. It cannot
                // reach this page; srcdoc and event attributes could, so they are not listed.
                $job_application_allowed = wp_kses_allowed_html( 'post' );

                $job_application_allowed['iframe'] = array_fill_keys(
                    [ 'src', 'width', 'height', 'title', 'name', 'id', 'class', 'style', 'loading', 'allow', 'allowfullscreen', 'sandbox', 'referrerpolicy', 'frameborder', 'scrolling' ],
                    true
                );

                $job_application_shortcode = wp_kses( $job_application_shortcode, $job_application_allowed );

            }

            echo do_shortcode( $job_application_shortcode );
        ?>

    <?php } ?>
<?php } ?>
