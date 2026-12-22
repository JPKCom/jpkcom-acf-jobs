<?php
/**
 * Template Partial: job_application_button
 *
 * The application button, and the mail address or phone number set as the address
 * of the job (job_url): visitors cannot be redirected to it, so it is a link here.
 */

// Exit if accessed directly
defined( constant_name: 'ABSPATH' ) || exit;
?>

<?php $button_url = $button_title = ''; ?>

<?php if ( get_field( 'job_application_show_button' ) ) { ?>
    <?php if ( get_field( 'job_application_button' ) ) { ?>

        <?php
            $job_application_button = get_field('job_application_button');

            if ( $job_application_button && is_array( value: $job_application_button ) ) {

                $button_title  = $job_application_button['title'] ?? '';
                $button_url    = $job_application_button['url'] ?? '';
                $button_target = $job_application_button['target'] ?? '';

                if ( ! empty( $button_url ) && ! empty( $button_title ) ) {

                    echo '<div class="d-grid gap-2">';
                    echo '<a href="' . esc_url( $button_url ) . '" class="btn btn-primary btn-lg"';

                    if ( ! empty( $button_target ) ) {

                        echo ' target="' . esc_attr( $button_target ) . '"';

                    }

                    echo '>';
                    echo esc_html( $button_title );
                    echo '</a>';
                    echo '</div>';
                }
            }
        ?>

    <?php } ?>
<?php } ?>

<?php
    $job_contact_link = jpkcom_acf_jobs_contact_link( job_url: get_field( 'job_url' ) );

    // Once is enough when the button above already leads there.
    if ( $job_contact_link && ( empty( $button_url ) || empty( $button_title ) || $button_url !== $job_contact_link['url'] ) ) {

        echo '<div class="d-grid gap-2 mt-2">';
        echo '<a href="' . esc_url( $job_contact_link['url'] ) . '" class="btn btn-primary btn-lg">' . esc_html( $job_contact_link['title'] ) . '</a>';
        echo '</div>';

    }
?>
