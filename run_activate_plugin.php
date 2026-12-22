<?php
/*************************************************************
*
*  Based off of http://wordpress.stackexchange.com/a/4050/7007
*
**************************************************************/

// Auto activates plugins based on this theme.
//
// Does nothing under WP-CLI, or when the active plugin list does not read as a
// non-empty array: WP-CLI's --skip-plugins makes the list read as empty while
// themes still load, and saving on top of that read switches off every other
// plugin. A missing plugin is skipped instead of causing a fatal error, and
// activation goes through core's activate_plugin(), so WordPress validates the
// plugin and handles multisite itself.
function run_activate_plugin( $plugin ) {
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        return null;
    }

    $current = get_option( 'active_plugins' );
    if ( ! is_array( $current ) || array() === $current ) {
        return null;
    }

    $plugin = plugin_basename( trim( $plugin ) );
    if ( in_array( $plugin, $current, true ) || ! file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
        return null;
    }

    if ( ! function_exists( 'activate_plugin' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    // Also covers a plugin that is network-active on multisite.
    if ( is_plugin_active( $plugin ) ) {
        return null;
    }

    $result = activate_plugin( $plugin, '', false, true );
    if ( is_wp_error( $result ) ) {
        error_log( 'run_activate_plugin: could not activate ' . $plugin . ': ' . $result->get_error_message() );
    }

    return null;
}
