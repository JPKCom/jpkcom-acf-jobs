<?php
/**
 * Template Partial: job_attribute
 */

// Exit if accessed directly
defined( constant_name: 'ABSPATH' ) || exit;
?>

<?php if ( get_field( 'job_attribute' ) ) {

    $job_attributes = get_field( 'job_attribute' );

    if ( $job_attributes ) {

        echo '<h3 class="fs-4">' . esc_html__( 'Attributes', 'jpkcom-acf-jobs' ) . '</h3>';

        echo '<dl>';

        foreach ( $job_attributes as $attr ) {


            if ( is_numeric( value: $attr ) ) {

                $term = get_term( $attr );

            } elseif ( is_object( value: $attr ) && $attr instanceof WP_Term ) {

                $term = $attr;

            } elseif ( is_string( value: $attr ) ) {

                // The taxonomy is registered as 'job-attribute' with a hyphen
                // (includes/acf-taxonomies.php). Passing the field name here
                // instead made get_term_by() return false for every string
                // value, silently dropping the attribute from the output.
                $term = get_term_by( 'name', $attr, 'job-attribute' );

            } else {

                continue;

            }

            if ( ! $term || is_wp_error( $term ) ) {

                continue;

            }

            echo '<dt>' . esc_html( $term->name ) . '</dt>';
            
            if ( ! empty( $term->description ) ) {

                echo '<dd>' . nl2br( string: wp_kses_post( $term->description ) ) . '</dd>';

            }

        }

        echo '</dl>';

        echo '<hr>';

    }

} ?>
