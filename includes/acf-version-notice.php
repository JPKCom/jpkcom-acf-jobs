<?php
/**
 * Notice in the admin area when ACF Pro is too old
 *
 * Up to 6.8.10 ACF did not check on saving whether a user may edit the posts on
 * the other side of a two-way relation, and up to 6.8.13 it damages links in text
 * editor fields on WordPress 7.2. The plugin keeps working either way.
 *
 * jpkcom-acf-jobs and jpkcom-acf-references contain the same function under the
 * same name. WordPress runs a callback once per hook, so the notice appears once
 * when both are active.
 *
 * @package   JPKCom_ACF_Jobs
 * @since     1.6.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


if ( ! function_exists( function: 'jpkcom_acf_version_notice' ) ) {

    /**
     * Ask for an ACF Pro update on the plugins and the updates screen
     *
     * Only for users who can update plugins. It cannot be dismissed and goes away
     * with the update.
     *
     * @since 1.6.0
     *
     * @return void
     */
    function jpkcom_acf_version_notice(): void {

        $screen = get_current_screen();

        if (
            ! $screen
            || ! in_array( needle: $screen->id, haystack: [ 'plugins', 'plugins-network', 'update-core', 'update-core-network' ], strict: true )
            || ! current_user_can( 'update_plugins' )
            || ! function_exists( function: 'acf_get_setting' )
        ) {

            return;

        }

        $installed = (string) acf_get_setting( 'version' );
        $on_wp_72  = is_wp_version_compatible( '7.2' );
        $required  = $on_wp_72 ? '6.8.13.1' : '6.8.11';

        if ( $installed === '' || version_compare( $installed, $required, '>=' ) ) {

            return;

        }

        /* translators: 1: required version, 2: installed version of ACF Pro. */
        $text = sprintf( __( 'The JPKCom plugins for ACF need Advanced Custom Fields Pro %1$s or newer. Version %2$s is installed. Please update it.', 'jpkcom-acf-jobs' ), $required, $installed );

        if ( version_compare( $installed, '6.8.11', '<' ) ) {

            $text .= ' ' . __( 'Older versions let users link their own entries to entries they are not allowed to edit.', 'jpkcom-acf-jobs' );

        }

        if ( $on_wp_72 ) {

            $text .= ' ' . __( 'On WordPress 7.2, older versions permanently damage links in text fields when an entry is saved.', 'jpkcom-acf-jobs' );

        }

        echo '<div class="notice notice-warning"><p>' . esc_html( $text ) . '</p></div>';

    }

}
add_action( 'admin_notices', 'jpkcom_acf_version_notice' );
add_action( 'network_admin_notices', 'jpkcom_acf_version_notice' );
