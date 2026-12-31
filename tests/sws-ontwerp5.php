<?php
/**
 * Bereik van ontwerp 5. Draai los met php tests/sws-ontwerp5.php.
 */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_URL', 'https://example.test/wp-content/plugins/sfp-page-config/' );
define( 'SFP_PAGE_CONFIG_VERSION', 'test' );

function is_admin() {
    return $GLOBALS['beheer'];
}
function is_front_page() {
    return $GLOBALS['start'];
}
function is_page( $pagina = null ) {
    return null === $pagina ? false !== $GLOBALS['pagina'] : $pagina === $GLOBALS['pagina'];
}
function home_url() {
    return 'https://' . $GLOBALS['domein'];
}
function wp_parse_url( $url, $deel ) {
    return parse_url( $url, $deel );
}
function add_action( $naam, $functie ) {
    $GLOBALS['acties'][ $naam ][] = $functie;
}
function add_filter( $naam, $functie ) {}
function sfp_page_config_css_inline( $naam, $bestand ) {
    $GLOBALS['stijlen'][] = $naam;
}
function wp_enqueue_script( $naam, $url ) {
    $GLOBALS['scripts'][] = $naam;
}
function wp_localize_script( $naam, $object, $data ) {
    $GLOBALS['teksten'][ $object ] = $data;
}
function sfp_page_config_tekst( $sleutel ) {
    return 'proef-' . $sleutel;
}

require dirname( __DIR__ ) . '/includes/sws-home.php';

$sws    = 'speakwithsteve.com';
$rijen  = array(
    // Domein, pagina, voorpagina, beheer, verwachte weergave.
    array( $sws, 377, true, false, 'home' ),
    array( 'www.' . $sws, 377, true, false, 'home' ),
    array( 'depresenteerschool.nl', 377, true, false, '' ),
    array( $sws . '.example.test', 377, true, false, '' ),
    array( $sws, 378, true, false, '' ),
    array( $sws, 377, false, false, '' ),
    array( $sws, false, true, false, '' ),
    array( $sws, 377, true, true, '' ),
    array( $sws, 'presentation-coaching', false, false, 'compare' ),
);
$aantal = 0;
foreach ( $rijen as list( $domein, $pagina, $start, $beheer, $soort ) ) {
    $stijlen = array();
    $scripts = array();
    $teksten = array();
    foreach ( $acties['wp_enqueue_scripts'] ?? array() as $actie ) {
        $actie();
    }
    $home = 'home' === $soort;
    $css  = $soort ? array( 'sfp-sws-' . $soort ) : array();
    $js   = $soort ? array( 'sfp-sws' ) : array();
    if ( $home ) {
        $css[] = 'sfp-sws-opening';
        $css[] = 'sfp-sws-ontwerp5';
        $css[] = 'sfp-sws-formulier';
        $js[]  = 'sfp-sws-ontwerp5';
    }
    $controles = array(
        'pagina'      => $soort === sfp_page_config_sws_pagina(),
        'inline CSS'  => $css === $stijlen,
        'scripts'     => $js === $scripts,
        'sfpSws'      => $home === isset( $teksten['sfpSws'] ),
        'lees minder' => ( $home ? 'proef-verhaal_minder' : null ) === ( $teksten['sfpSws']['readLess'] ?? null ),
    );
    foreach ( $controles as $naam => $geslaagd ) {
        if ( ! $geslaagd ) {
            throw new RuntimeException( $naam . ' mislukt bij ' . json_encode( array( $domein, $pagina, $start, $beheer ) ) );
        }
        ++$aantal;
    }
}
echo "OK: $aantal checks\n";
