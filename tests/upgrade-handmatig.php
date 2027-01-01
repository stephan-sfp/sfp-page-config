<?php
/**
 * Controleert de eenmalige updatekeuze voor Page Config.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_VERSION', '3.99.4' );
define( 'SFP_PAGE_CONFIG_FILE', 'sfp-page-config/sfp-page-config.php' );

/** Registreert geen acties in deze losse test. */
function add_action() {}

/** Leest de vorige versie. */
function get_option() {
    return $GLOBALS['sfp_test_versie'];
}

/**
 * Bewaart de nieuwe versie.
 *
 * @throws RuntimeException Bij een andere optie.
 * @param string $naam   Optienaam.
 * @param string $versie Nieuwe versie.
 */
function update_option( $naam, $versie ) {
    if ( 'sfp_page_config_version' !== $naam ) {
        throw new RuntimeException( 'Onverwachte optie.' );
    }
    $GLOBALS['sfp_test_versie'] = $versie;
}

/** Geeft aan of de site bij de acht websites hoort. */
function sfp_page_config_functies_site() {
    return $GLOBALS['sfp_test_site'];
}

/** Simuleert een gedeelde installatie. */
function is_multisite() {
    return $GLOBALS['sfp_test_multi'];
}

/**
 * In de test is het pad al relatief.
 *
 * @param string $bestand Pluginbestand.
 */
function plugin_basename( $bestand ) {
    return $bestand;
}

/**
 * Leest alleen de automatische updates.
 *
 * @throws RuntimeException Bij een andere siteoptie.
 * @param string $naam Optienaam.
 */
function get_site_option( $naam ) {
    if ( 'auto_update_plugins' !== $naam ) {
        throw new RuntimeException( 'Onverwachte siteoptie.' );
    }
    return $GLOBALS['sfp_test_lijst'];
}

/**
 * Telt ook overbodige schrijfacties.
 *
 * @param string $naam  Optienaam.
 * @param array  $lijst Nieuwe lijst.
 */
function update_site_option( $naam, $lijst ) {
    get_site_option( $naam );
    ++$GLOBALS['sfp_test_aantal'];
    $GLOBALS['sfp_test_lijst'] = $lijst;
    return true;
}

require dirname( __DIR__ ) . '/includes/upgrade.php';

$eigen   = SFP_PAGE_CONFIG_FILE;
$andere  = array(
    0 => 'andere/sfp-page-config.php',
    3 => 'sfp-page-config/extra.php',
    5 => 'voorbeeld/voorbeeld.php',
);
$samen   = $andere + array(
    1 => $eigen,
    6 => $eigen,
);
$proeven = array(
    array( '3.99.3', true, false, $samen, $andere ),
    array( '3.99.3', true, false, array( $eigen ), array() ),
    array( '3.99.3', true, false, $andere, $andere ),
    array( '3.99.3', true, false, false, false ),
    array( '3.99.3', false, false, $samen, $samen ),
    array( '3.99.3', true, true, $samen, $samen ),
    array( '3.99.2', true, false, $samen, $samen ),
    array( '3.99.4', true, false, $samen, $samen ),
);
foreach ( $proeven as $nummer => $proef ) {
    list( $sfp_test_versie, $sfp_test_site, $sfp_test_multi, $sfp_test_lijst, $doel ) = $proef;
    $sfp_test_aantal = 0;
    $verwacht        = $sfp_test_lijst === $doel ? 0 : 1;
    sfp_page_config_upgrade();
    if ( $doel !== $sfp_test_lijst || $verwacht !== $sfp_test_aantal || SFP_PAGE_CONFIG_VERSION !== $sfp_test_versie ) {
        throw new RuntimeException( 'Onjuiste wijziging in proef ' . $nummer );
    }
    $sfp_test_lijst = $samen;
    sfp_page_config_upgrade();
    if ( $samen !== $sfp_test_lijst || $verwacht !== $sfp_test_aantal ) {
        throw new RuntimeException( 'Latere keuze overschreven.' );
    }
}
echo "OK: acht situaties en acht latere keuzes.\n";
