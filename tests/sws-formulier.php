<?php
/** Lokale controles voor de uitvoer van het SureForms-blok op SwS 377. */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
function add_filter( $hook, $callback, $priority, $args ) {
    if ( 'render_block_srfm/form' !== $hook || 2 !== $args || $priority < 20 ) {
        throw new RuntimeException( 'Onverwachte blokhook.' );
    }
    $GLOBALS['sfp_test_filter'] = $callback;
}
function wp_is_json_request() {
    return $GLOBALS['sfp_test_json'];
}
function sfp_page_config_sws_pagina() {
    return $GLOBALS['sfp_test_pagina'];
}
function sfp_page_config_tekst( $key ) {
    return array( 'sws_telefoon' => 'Phone number (optional)', 'sws_verzend' => 'Send message' )[ $key ];
}
function esc_attr( $input ) {
    return htmlspecialchars( $input, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $input ) {
    return esc_attr( $input );
}
function sfp_test_eis( $ok, $bericht ) {
    if ( ! $ok ) {
        throw new RuntimeException( $bericht );
    }
}
require dirname( __DIR__ ) . '/includes/sws-formulier.php';
$sfp_test_json   = false;
$sfp_test_pagina = 'home';
$blok            = array( 'attrs' => array( 'id' => 441 ) );
$bron            = '<form id="srfm-form-441"><input type="hidden" name="test" value="blijft">';
$velden          = array(
    'voornaam'   => 'First name *',
    'achternaam' => 'Last name *',
    'email'      => 'Email address *',
    'telefoon'   => 'Phone number',
    'bericht'    => 'Message *',
);
foreach ( $velden as $slug => $tekst ) {
    $type  = 'bericht' === $slug ? 'textarea' : 'input';
    $extra = 'telefoon' === $slug ? ' type="tel" data-required="false" data-default-country="nl"' : '';
    $bron .= '<div class="srfm-block-wrap"><' . $type . ' class="srfm-input-common test" name="srfm-code-' . $slug . '" id="srfm-' . $slug . '-2389" placeholder="' . $tekst . '"' . $extra . '>';
    $bron .= 'textarea' === $type ? '</textarea></div>' : '</div>';
}
$bron .= '<button id="srfm-submit-btn"><div class="srfm-submit-wrap"> Old text <div class="srfm-loader"></div></div></button><span class="srfm-error-content">error</span></form>';
$bron .= '<p class="sfp-form-fallback">Call <a href="tel:+31850601355">085 060 1355</a> or email <a href="mailto:test@example.org">test@example.org</a></p>';
$na    = $sfp_test_filter( $bron, $blok );
sfp_test_eis( 5 === substr_count( $na, '<label ' ), 'Aantal labels' );
$velden['telefoon'] = 'Phone number (optional)';
foreach ( $velden as $slug => $tekst ) {
    sfp_test_eis( str_contains( $na, 'for="srfm-' . $slug . '-2389">' . $tekst . '</label>' ), $slug );
}
foreach ( array( 'Send message<div class="srfm-loader">', 'srfm-error-content', 'name="test" value="blijft"', 'data-default-country="nl"', 'tel:+31850601355">+31 85 060 1355', 'mailto:test@example.org' ) as $onderdeel ) {
    sfp_test_eis( str_contains( $na, $onderdeel ), $onderdeel );
}
sfp_test_eis( $na === $sfp_test_filter( $na, $blok ), 'Herhaalde weergave' );
sfp_test_eis( $bron === $sfp_test_filter( $bron, array() ), 'Ander blok' );
sfp_test_eis( $bron === $sfp_test_filter( $bron, array( 'attrs' => array( 'id' => 442 ) ) ), 'Ander formulier' );
$sfp_test_pagina = 'compare';
sfp_test_eis( $bron === $sfp_test_filter( $bron, $blok ), 'Andere pagina' );
$sfp_test_pagina = 'home';
$sfp_test_json   = true;
sfp_test_eis( $bron === $sfp_test_filter( $bron, $blok ), 'REST' );
echo "OK: vijf gekoppelde veldnamen, knop, telefoon, afbakening en behoud van SureForms\n";
