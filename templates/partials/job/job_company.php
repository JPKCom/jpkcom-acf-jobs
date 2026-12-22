<?php
/**
 * Template Partial: job_company
 */

// Exit if accessed directly
defined( constant_name: 'ABSPATH' ) || exit;
?>

<?php if ( get_field( 'job_company' ) ) { ?>

    <h3 class="fs-4"><?php echo esc_html__( 'Company', 'jpkcom-acf-jobs' ); ?></h3>
    <?php

    $companies = get_field( 'job_company' );

    if ( $companies && is_array( value: $companies ) ) {
        
        $total = count( value: $companies );
        $i = 0;

        foreach ( $companies as $company ) {

            $job_company_url_HTML_Before = '';
            $job_company_url_HTML_After = '';
            $job_company_url_HTML_Closing = '';
            $job_company_url = '';

            if ( get_field( 'job_company_url', $company->ID ) ) {

                $job_company_url_HTML_Before = '<a class="link-light link-offset-2 link-underline-opacity-25 link-underline-opacity-100-hover" href="';
                $job_company_url_HTML_After = '">';
                $job_company_url_HTML_Closing = '</a>';
                $job_company_url_array = get_field( 'job_company_url', $company->ID );
                $job_company_url = esc_url( $job_company_url_array['url'] );

            }

            echo '<div class="row mb-3">';
            echo '<div class="col-2">';

            if ( get_field( 'job_company_logo', $company->ID ) ) {

                $job_company_logo = get_field( 'job_company_logo', $company->ID );
                $size = 'jpkcom-acf-job-logo';

                echo $job_company_url_HTML_Before . $job_company_url . $job_company_url_HTML_After;

                $job_company_logo_id = is_array( value: $job_company_logo ) ? ( $job_company_logo['ID'] ?? 0 ) : $job_company_logo;

                if ( is_numeric( value: $job_company_logo_id ) && $job_company_logo_id > 0 ) {

                    // The company as alternative text when the image has none: it can be all a link contains.
                    $job_company_logo_alt = trim( string: (string) get_post_meta( (int) $job_company_logo_id, '_wp_attachment_image_alt', true ) );

                    echo wp_get_attachment_image( (int) $job_company_logo_id, $size, false, [
                        'class' => 'img-fluid rounded shadow-sm',
                        'alt'   => $job_company_logo_alt !== '' ? $job_company_logo_alt : jpkcom_acf_jobs_data_text( text: get_the_title( $company->ID ) ),
                    ] );

                }

                echo $job_company_url_HTML_Closing;

            }

            echo '</div>';
            echo '<div class="col-10">';
            echo '<p class="fs-5"><strong>' . $job_company_url_HTML_Before . $job_company_url . $job_company_url_HTML_After . esc_html( get_the_title( $company->ID ) ) . $job_company_url_HTML_Closing . '</strong></p>';
            echo '</div>';
            echo '</div>';

        }

    }
    ?>

    <hr>

<?php } ?>
