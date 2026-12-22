<?php
/**
 * Shortcode registration and template functions
 *
 * Registers and handles the following shortcodes:
 * - [jpkcom_acf_jobs_list] - Filtered job listings
 * - [jpkcom_acf_jobs_attributes] - Job attributes taxonomy display
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.0.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Locate shortcode template file with override support
 *
 * Searches for template files in this order:
 * 1. Child theme: /wp-content/themes/child/jpkcom-acf-jobs/
 * 2. Parent theme: /wp-content/themes/parent/jpkcom-acf-jobs/
 * 3. MU plugin overrides: /wp-content/mu-plugins/jpkcom-acf-jobs-overrides/templates/
 * 4. Plugin templates: /wp-content/plugins/jpkcom-acf-jobs/templates/
 *
 * @since 1.0.0
 *
 * @param string $template_name Template filename (e.g., 'shortcodes/list.php').
 * @return string|false Full path to template file if found, false otherwise.
 */
if ( ! function_exists( function: 'jpkcom_acf_jobs_locate_template' ) ) {

    function jpkcom_acf_jobs_locate_template( string $template_name ): string|false {

        $search_paths = [
            trailingslashit( get_stylesheet_directory() ) . 'jpkcom-acf-jobs/' . $template_name,
            trailingslashit( get_template_directory() ) . 'jpkcom-acf-jobs/' . $template_name,
            trailingslashit( WPMU_PLUGIN_DIR ) . 'jpkcom-acf-jobs-overrides/templates/' . $template_name,
            trailingslashit( JPKCOM_ACFJOBS_PLUGIN_PATH ) . 'templates/' . $template_name,
        ];

        foreach ( $search_paths as $path ) {

            if ( file_exists( filename: $path ) ) {

                return $path;

            }

        }

        return false;

    }

}

/**
 * Register shortcodes on WordPress init
 *
 * @since 1.0.0
 * @return void
 */
add_action( 'init', function(): void {

    /**
     * Shortcode: [jpkcom_acf_jobs_list]
     *
     * Displays a filtered list of job postings with optional filtering and sorting.
     *
     * Attributes:
     * - type: CSV of job_type values (e.g., "FULL_TIME,PART_TIME")
     * - company: CSV of company post IDs (e.g., "12,34,56")
     * - location: CSV of location post IDs (e.g., "78,90")
     * - limit: Number of jobs to display (0 = no limit, shows all)
     * - sort: Sort order - "ASC" or "DSC" (default: "DSC")
     * - style: Inline CSS styles for the container
     * - class: CSS class(es) for the container
     * - title: Optional section headline
     *
     * Example usage:
     * [jpkcom_acf_jobs_list type="FULL_TIME" limit="5" class="my-jobs" title="Open Positions"]
     *
     * @since 1.0.0
     *
     * @param array|string $atts Shortcode attributes.
     * @return string Rendered HTML output.
     */
    add_shortcode( 'jpkcom_acf_jobs_list', function( $atts ): string {

        // Without ACF nothing about a job can be read.
        if ( ! function_exists( function: 'get_field' ) ) {

            return '';

        }

        $defaults = [
            'type'    => '',    // CSV of job_type values
            'company' => '',    // CSV of company post IDs
            'location'=> '',    // CSV of location post IDs
            'limit'   => 0,     // 0 => no limit (we'll set -1 by default)
            'sort'    => 'DSC', // ASC or DSC
            'style'   => '',
            'class'   => '',
            'title'   => '',
        ];

        $atts = shortcode_atts( $defaults, (array) $atts, 'jpkcom_acf_jobs_list' );

        // Sanitize inputs
        $type_csv     = trim( string: (string) $atts['type'] );
        $company_csv  = trim( string: (string) $atts['company'] );
        $location_csv = trim( string: (string) $atts['location'] );
        $limit        = intval( value: $atts['limit'] );
        $sort         = strtoupper( string: $atts['sort'] ) === 'ASC' ? 'ASC' : 'DESC';
        $style        = trim( string: (string) $atts['style'] );
        $class        = trim( string: (string) $atts['class'] );
        $title        = trim( string: (string) $atts['title'] );

        // The visibility rule and the three filters now live in
        // includes/jobs-data.php, shared with the archive query and the Abilities
        // API. Everything the shortcode passes here reproduces its previous
        // behaviour exactly, including the unbounded default: the builder itself
        // refuses to default to -1 so that an API caller cannot reach it.
        $query_args = jpkcom_acf_jobs_build_job_query_args( [
            'post_status'    => 'publish',
            'posts_per_page' => $limit > 0 ? $limit : -1,
            'order'          => $sort,
            'job_type'       => $type_csv !== '' ? array_map( 'trim', explode( separator: ',', string: $type_csv ) ) : [],
            'company'        => $company_csv !== '' ? explode( separator: ',', string: $company_csv ) : [],
            'location'       => $location_csv !== '' ? explode( separator: ',', string: $location_csv ) : [],
        ] );

        /**
         * Filter job listing query arguments before execution
         *
         * @since 1.0.0
         *
         * @param array $query_args WP_Query arguments array.
         * @param array $atts       Shortcode attributes.
         */
        $query_args = apply_filters( 'jpkcom_acf_jobs_list_query_args', $query_args, $atts );

        $q = new WP_Query( $query_args );

        // Prepare args for template
        $tpl_args = [
            'posts' => $q->posts,
            'query' => $q,
            'atts'  => $atts,
            'style' => $style,
            'class' => $class,
            'title' => $title,
        ];

        // Render template via buffer. Use your loader to find the template.
        $template_name = 'shortcodes/list.php';
        $path = jpkcom_acf_jobs_locate_template( template_name: $template_name );

        ob_start();
        if ( $path ) {

            // Make variables available inside template
            extract( array: $tpl_args, flags: EXTR_SKIP );
            include $path;

        } else {

            // Only without the plugin's own templates/shortcodes/list.php.
            echo '<p class="text-muted">' . esc_html__( 'No jobs to display.', 'jpkcom-acf-jobs' ) . '</p>';

        }

        return (string) ob_get_clean();

    } );

    /**
     * Shortcode: [jpkcom_acf_jobs_attributes]
     *
     * Displays job attributes (taxonomy terms) as expandable <details> elements.
     * Shows term name as summary and term description as content.
     *
     * Attributes:
     * - id: CSV of term IDs to display (optional, shows all if omitted)
     * - style: Inline CSS styles for the container
     * - class: CSS class(es) for the container
     * - title: Optional section headline
     *
     * Example usage:
     * [jpkcom_acf_jobs_attributes id="1,2,3" class="benefits" title="Employee Benefits"]
     *
     * @since 1.0.0
     *
     * @param array|string $atts Shortcode attributes.
     * @return string Rendered HTML output.
     */
    add_shortcode( 'jpkcom_acf_jobs_attributes', function( $atts ): string {

        $defaults = [
            'id'    => '', // CSV of term IDs (optional)
            'style' => '',
            'class' => '',
            'title' => '',
        ];

        $atts = shortcode_atts( $defaults, (array) $atts, 'jpkcom_acf_jobs_attributes' );

        $ids_csv = trim( string: (string) $atts['id'] );
        $style   = trim( string: (string) $atts['style'] );
        $class   = trim( string: (string) $atts['class'] );
        $title   = trim( string: (string) $atts['title'] );

        $args = [
            'taxonomy'   => 'job-attribute',
            'hide_empty' => false,
        ];

        if ( $ids_csv !== '' ) {

            $ids = array_filter( array: array_map( callback: 'absint', array: explode( separator: ',', string: $ids_csv ) ) );

            if ( ! empty( $ids ) ) {

                $args['include'] = $ids;

            }

        }

        $terms = get_terms( $args );

        // Template name
        $template_name = 'shortcodes/attributes.php';
        $path = jpkcom_acf_jobs_locate_template( template_name: $template_name );

        ob_start();

        if ( $path ) {

            $tpl_args = [
                'terms' => $terms,
                'atts'  => $atts,
                'style' => $style,
                'class' => $class,
                'title' => $title,
            ];

            extract( array: $tpl_args, flags: EXTR_SKIP );
            include $path;

        } else {

            // Fallback output:
            if ( $title ) {

                echo '<h2>' . esc_html( $title ) . '</h2>';

            }

            if ( empty( $terms ) ) {

                echo '<p class="text-muted">' . esc_html__( 'No attributes found.', 'jpkcom-acf-jobs' ) . '</p>';

            } else {

                echo '<div class="jpkcom-acf-jobs--attribute';

                if ( ! empty( $class ) ) {
                    echo ' ' . esc_attr( $class );
                }

                echo '"';

                if ( ! empty( $style ) ) {

                    echo ' style="' . esc_attr( $style ) . '"';

                }

                echo '>';

                if ( ! empty( $title ) ) {

                    echo '<h3 class="mb-3">' . esc_html( $title ) . '</h3>';

                }

                foreach ( $terms as $term ) {

                    $summary = esc_html( $term->name );
                    $desc = wp_kses_post( term_description( $term->term_id, $term->taxonomy ) );
                    echo '<details name="jpkcom-acf-jobs-attribute" class="border rounded p-3 mb-3">';
                    echo '<summary class="px-3 fs-5"><h4 class="d-inline fs-5">' . $summary . '</h4></summary>';
                    echo '<div class="p-3">' . ( $desc ?: '<p class="text-muted">' . esc_html__( 'No description.', 'jpkcom-acf-jobs' ) . '</p>' ) . '</div>';
                    echo '</details>';

                }

                echo '</div>';

            }

        }

        return (string) ob_get_clean();

    } );

} );
