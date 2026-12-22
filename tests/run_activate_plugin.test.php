<?php
// Checks run_activate_plugin() without a WordPress install: php tests/run_activate_plugin.test.php
// Composer installs this package into mu-plugins, so refuse to run from the web.
if ( 'cli' !== PHP_SAPI ) {
    exit;
}

$plugin_dir = sys_get_temp_dir() . '/run-activate-plugin-test-' . getmypid();
@mkdir( $plugin_dir . '/needed', 0777, true );
touch( $plugin_dir . '/needed/needed.php' );
define( 'WP_PLUGIN_DIR', $plugin_dir );
define( 'ABSPATH', __DIR__ . '/' );

$log = $plugin_dir . '/error.log';
ini_set( 'log_errors', '1' );
ini_set( 'error_log', $log );

class WP_Error {
    public function get_error_message() {
        return 'simulated failure';
    }
}

$GLOBALS['active']       = [];
$GLOBALS['network']      = [];
$GLOBALS['calls']        = [];
$GLOBALS['activate_err'] = false;

function get_option( $name ) {
    return 'active_plugins' === $name ? $GLOBALS['active'] : false;
}
function plugin_basename( $file ) {
    return $file;
}
function is_plugin_active( $plugin ) {
    return in_array( $plugin, (array) $GLOBALS['active'], true ) || in_array( $plugin, $GLOBALS['network'], true );
}
function is_wp_error( $thing ) {
    return $thing instanceof WP_Error;
}
function activate_plugin( ...$args ) {
    $GLOBALS['calls'][] = $args;
    return $GLOBALS['activate_err'] ? new WP_Error() : null;
}

function check( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( $message );
    }
}
function attempt( $active, $plugin = 'needed/needed.php' ) {
    $GLOBALS['active'] = $active;
    $GLOBALS['calls']  = [];
    run_activate_plugin( $plugin );
    return $GLOBALS['calls'];
}

require __DIR__ . '/../run_activate_plugin.php';

check( [ [ 'needed/needed.php', '', false, true ] ] === attempt( [ 'other/other.php' ] ), 'Activate a missing plugin through core, silently.' );
check( [] === attempt( [ 'other/other.php', 'needed/needed.php' ] ), 'Leave an active plugin alone.' );
check( [] === attempt( [] ), 'Do nothing when the list reads as empty, as under WP-CLI --skip-plugins.' );
check( [] === attempt( false ), 'Do nothing when the option is missing.' );
check( [] === attempt( 'not-a-list' ), 'Do nothing when the option is not a list.' );
check( [] === attempt( [ 'other/other.php' ], 'missing/missing.php' ), 'Skip a plugin whose file is missing.' );
$GLOBALS['network'] = [ 'needed/needed.php' ];
check( [] === attempt( [ 'other/other.php' ] ), 'Leave a network-active plugin alone.' );
$GLOBALS['network'] = [];

$GLOBALS['activate_err'] = true;
attempt( [ 'other/other.php' ] );
check( false !== strpos( (string) @file_get_contents( $log ), 'could not activate needed/needed.php: simulated failure' ), 'Log a failed activation.' );
$GLOBALS['activate_err'] = false;

define( 'WP_CLI', true );
check( [] === attempt( [ 'other/other.php' ] ), 'Do nothing under WP-CLI.' );

@unlink( $log );
unlink( $plugin_dir . '/needed/needed.php' );
rmdir( $plugin_dir . '/needed' );
rmdir( $plugin_dir );

echo "run_activate_plugin checks passed.\n";
