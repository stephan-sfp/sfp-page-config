<?php
/**
 * Run with: php tests/ajax-lean.php
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
error_reporting( E_ALL );
set_error_handler(
    function ( $severity, $message, $file, $line ) {
        throw new ErrorException( $message, 0, $severity, $file, $line );
    }
);
define( 'ABSPATH', __DIR__ . '/' );
$tmp = sys_get_temp_dir() . '/sfp-ajax-lean-' . getmypid();
define( 'WPMU_PLUGIN_DIR', $tmp . '/mu-plugins' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );
define( 'SFP_PAGE_CONFIG_VERSION', '2.10.0' );

$GLOBALS['options'] = array();
$GLOBALS['filters'] = array();

/**
 * Controleert schrijfrechten in de tijdelijke testmap.
 *
 * @param string $pad Te controleren bestandspad.
 */
function wp_is_writable( $pad ) {
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- De vervanger van wp_is_writable controleert alleen de tijdelijke testmap.
    return is_writable( $pad );
}

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $d Waarde bij een ontbrekende optie.
 */
function get_option( $k, $d = false ) {
    return $GLOBALS['options'][ $k ] ?? $d; }

/**
 * Bewaart een optie in de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $v Nieuwe waarde.
 */
function update_option( $k, $v ) {
    $GLOBALS['options'][ $k ] = $v;
    return true; }

/**
 * Verwijdert een optie uit de tijdelijke instellingen.
 *
 * @param string $k Op te vragen sleutel.
 */
function delete_option( $k ) {
    unset( $GLOBALS['options'][ $k ] );
    return true; }

/**
 * Vervangt de registratie van een WordPress-filter.
 *
 * @param string   $h  Naam van de hook.
 * @param callable $cb Geregistreerde callback.
 * @param int      $p  Prioriteit van de callback.
 * @param int      $n  Aantal doorgegeven argumenten.
 */
function add_filter( $h, $cb, $p = 10, $n = 1 ) {
    $GLOBALS['filters'][ $h ][] = $cb; }

/**
 * Vervangt de registratie van een WordPress-actie.
 *
 * @param string   $h  Naam van de hook.
 * @param callable $cb Geregistreerde callback.
 * @param int      $p  Prioriteit van de callback.
 * @param int      $n  Aantal doorgegeven argumenten.
 */
function add_action( $h, $cb, $p = 10, $n = 1 ) {
    $GLOBALS['filters'][ $h ][] = $cb; }

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $h Naam van de hook.
 * @param mixed  $v Te filteren waarde.
 */
function apply_filters( $h, $v ) {
    foreach ( $GLOBALS['filters'][ $h ] ?? array() as $cb ) {
        $v = $cb( $v );
    } return $v; }

/**
 * Sluit het pad af met een schuine streep.
 *
 * @param string $p Pad.
 */
function trailingslashit( $p ) {
    return rtrim( $p, '/' ) . '/'; }

/**
 * Maakt de tijdelijke mappen voor de test.
 *
 * @param string $d Pad.
 */
function wp_mkdir_p( $d ) {
    return is_dir( $d ) || mkdir( $d, 0777, true ); }

/**
 * Verwijdert het tijdelijke bestand uit de testomgeving.
 *
 * @param string $f Bestandspad.
 */
function wp_delete_file( $f ) {
    if ( is_file( $f ) ) {
        unlink( $f );
    }
}

/**
 * Vervangt het verwijderen van schuine strepen uit de invoer.
 *
 * @param mixed $waarde Te verwerken waarde.
 */
function wp_unslash( $waarde ) {
    return stripslashes( $waarde );
}

/**
 * Vervangt de opschoning van een tekstveld.
 *
 * @param mixed $waarde Te verwerken waarde.
 */
function sanitize_text_field( $waarde ) {
    return trim( strip_tags( $waarde ) );
}

$checks = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $expected Verwachte uitkomst.
 * @param mixed  $actual   Werkelijke uitkomst.
 * @param string $message  Omschrijving van de controle.
 * @throws RuntimeException Als de werkelijke waarde afwijkt van de verwachting.
 */
function same( $expected, $actual, $message ) {
    global $checks;
    ++$checks;
    if ( $expected !== $actual ) {
        throw new RuntimeException( $message . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
    }
}

require dirname( __DIR__ ) . '/includes/ajax-lean.php';

// Sanitize: textarea input, invalid names dropped, protected folders dropped.
same( array( 'surerank', 'wp-rocket' ), sfp_ajax_lean_sanitize_skip( "surerank\nwp-rocket, latepoint\n../evil\nsfp-page-config\nsurerank" ), 'sanitize skip list' );

// De upgradetaken staan sinds 3.22.0 in includes/upgrade.php.
same( false, function_exists( 'sfp_page_config_run_upgrades' ), 'oude upgradefunctie weg' );

// Sync: disabled means no file, enabled places it, disabling removes it.
sfp_ajax_lean_maybe_sync();
same( false, file_exists( sfp_ajax_lean_mu_target() ), 'no mu-plugin when disabled' );
$GLOBALS['options']['sfp_settings'] = array(
    'ajax_lean_enabled' => '1',
    'ajax_lean_skip'    => sfp_ajax_lean_default_skip(),
);
sfp_ajax_lean_maybe_sync();
same( true, file_exists( sfp_ajax_lean_mu_target() ), 'mu-plugin placed when enabled' );
same( SFP_AJAX_LEAN_MU_VERSION, sfp_ajax_lean_installed_version(), 'installed version matches' );
unlink( sfp_ajax_lean_mu_target() );
sfp_ajax_lean_maybe_sync();
same( true, file_exists( sfp_ajax_lean_mu_target() ), 'missing file is restored' );

// Mu-plugin: front-end LatePoint call skips listed plugins only.
$active = array( 'sfp-page-config/sfp-page-config.php', 'latepoint/latepoint.php', 'surerank/surerank.php', 'wp-rocket/wp-rocket.php', 'suretriggers/suretriggers.php', 'hello.php' );
define( 'DOING_AJAX', true );
$_REQUEST['action']      = 'latepoint_route_call';
$_SERVER['HTTP_REFERER'] = 'https://example.test/adviesgesprek-zelftest/';
require sfp_ajax_lean_mu_target();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Roept de bestaande hook op onder de naam die de plugin verwacht.
same( array( 'sfp-page-config/sfp-page-config.php', 'latepoint/latepoint.php', 'suretriggers/suretriggers.php', 'hello.php' ), apply_filters( 'option_active_plugins', $active ), 'front-end call runs lean' );
same( 2, $GLOBALS['sfp_ajax_lean_skipped'], 'skipped count' );

// Back-office LatePoint call and other actions keep everything.
$_SERVER['HTTP_REFERER'] = 'https://example.test/wp-admin/admin.php?page=latepoint';
same( false, sfp_ajax_lean_is_target_request(), 'wp-admin LatePoint call untouched' );

// Ongeldige verzoeken mogen de pluginselectie niet veranderen.
$_SERVER['HTTP_REFERER'] = 'https://example.test/adviesgesprek-zelftest/';
$_REQUEST['action']      = array( 'latepoint_route_call' );
same( false, sfp_ajax_lean_is_target_request(), 'array action rejected' );
$_REQUEST['action']      = 'latepoint_route_call';
$_SERVER['HTTP_REFERER'] = array( 'https://example.test/' );
same( false, sfp_ajax_lean_is_target_request(), 'array referer rejected' );

$_SERVER['HTTP_REFERER'] = '';
$_REQUEST['action']      = 'heartbeat';
same( false, sfp_ajax_lean_is_target_request(), 'other ajax action untouched' );

// Disabling removes the mu-plugin; deactivation removes it too.
$GLOBALS['options']['sfp_settings']['ajax_lean_enabled'] = '';
sfp_ajax_lean_maybe_sync();
same( false, file_exists( sfp_ajax_lean_mu_target() ), 'mu-plugin removed when disabled' );
$GLOBALS['options']['sfp_settings']['ajax_lean_enabled'] = '1';
sfp_ajax_lean_maybe_sync();
sfp_ajax_lean_remove();
same( false, file_exists( sfp_ajax_lean_mu_target() ), 'mu-plugin removed on deactivation' );

rmdir( WPMU_PLUGIN_DIR );
rmdir( $tmp );
echo "OK: {$checks} checks\n";
