<?php
/**
 * Lokale controles voor de uitvoer van het SureForms-blok op SwS 377.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );

/**
 * Vervangt de registratie van een WordPress-filter.
 *
 * @param string   $hook     Naam van de hook.
 * @param callable $callback Geregistreerde callback.
 * @param int      $priority Prioriteit van de callback.
 * @param int      $args     Aantal doorgegeven argumenten.
 * @throws RuntimeException Als de hook met verkeerde argumenten wordt geregistreerd.
 */
function add_filter( $hook, $callback, $priority, $args ) {
    if ( ! in_array( $hook, array( 'render_block_srfm/form', 'render_block_sfp/sectie' ), true ) || 2 !== $args || $priority < 20 ) {
        throw new RuntimeException( 'Onverwachte blokhook.' );
    }
    $GLOBALS['sfp_test_filters'][ $hook ] = $callback;
}

/** Geeft aan of de proef een JSON-verzoek simuleert. */
function wp_is_json_request() {
    return $GLOBALS['sfp_test_json'];
}

/** Geeft aan of de testpagina bij Speak with Steve hoort. */
function sfp_page_config_sws_pagina() {
    return $GLOBALS['sfp_test_pagina'];
}

/**
 * Geeft de tekst voor de opgegeven sleutel.
 *
 * @param string $key Op te vragen sleutel.
 */
function sfp_page_config_tekst( $key ) {
    return array(
        'sws_telefoon' => 'Phone number (optional)',
        'sws_verzend'  => 'Send message',
    )[ $key ];
}

/**
 * Vervangt de escaping van een HTML-attribuut in de test.
 *
 * @param string $input Te verwerken tekst.
 */
function esc_attr( $input ) {
    return htmlspecialchars( $input, ENT_QUOTES, 'UTF-8' );
}

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $input Te verwerken tekst.
 */
function esc_html( $input ) {
    return esc_attr( $input );
}

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $ok      Te toetsen voorwaarde.
 * @param string $bericht Omschrijving van de controle.
 * @throws RuntimeException Als de controle mislukt.
 */
function sfp_test_eis( $ok, $bericht ) {
    if ( ! $ok ) {
        throw new RuntimeException( $bericht );
    }
}
require dirname( __DIR__ ) . '/includes/sws-formulier.php';
$sfp_test_filter = $sfp_test_filters['render_block_srfm/form'];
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
    $test_type = 'bericht' === $slug ? 'textarea' : 'input';
    $extra     = 'telefoon' === $slug ? ' type="tel" data-required="false" data-default-country="nl"' : '';
    $bron     .= '<div class="srfm-block-wrap"><' . $test_type . ' class="srfm-input-common test" name="srfm-code-' . $slug . '" id="srfm-' . $slug . '-2389" placeholder="' . $tekst . '"' . $extra . '>';
    $bron     .= 'textarea' === $test_type ? '</textarea></div>' : '</div>';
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

/**
 * Controleer de echte volgorde van de geneste blokken, inclusief de tweede render.
 *
 * @param callable $filter    Uitvoerfilter van de sectie.
 * @param string   $formulier SureForms na toepassing van het formulierfilter.
 */
function sfp_test_sws_contactregel( $filter, $formulier ) {
    $blok     = array( 'attrs' => array( 'anker' => 'discovery-call' ) );
    $begin    = '<section class="sfp-sectie" id="discovery-call"><div class="sfp-sectie__binnen">'
        . '<div class="sfp-kolommen sfp-kolommen--boeking"><div class="sfp-kolom">Foto</div><div class="sfp-kolom">'
        . '<div class="sfp-tabs wp-block-sfp-tabs"><div class="sfp-tablijst" role="tablist">Keuze</div>'
        . '<div class="sfp-tabpaneel" role="tabpanel" id="sfp-tab-4">[latepoint_book_form selected_service="1"]</div>'
        . '<div class="sfp-tabpaneel" role="tabpanel" id="sfp-tab-5" hidden>';
    $einde    = "\n</div></div>\n</div>\n</div>\n";
    $los      = '<p class="is-style-sfp-mailregel wp-block-paragraph">Prefer email? Write to <a href="mailto:test@example.org">test@example.org</a>.</p>';
    $slot     = "\n</div></section>";
    $inhoud   = str_replace( 'mailto:test@example.org', 'mailto:test&#064;example.org', $formulier );
    $regel    = substr( $inhoud, strpos( $inhoud, '<p class="sfp-form-fallback">' ) );
    $bron     = $begin . $inhoud . $einde . $los . $slot;
    $verwacht = $begin . str_replace( $regel, '', $inhoud ) . "\n</div>" . $regel . "</div>\n</div>\n</div>\n" . $slot;
    $uit      = $filter( $bron, $blok );
    sfp_test_eis( $verwacht === $uit, 'De gedeelde regel hoort direct na het tweede paneel.' );
    sfp_test_eis( $uit === $filter( $uit, $blok ), 'Al verplaatste regel of gecachte HTML.' );
    sfp_test_eis( $uit === $filter( $bron, $blok ), 'Tweede render van de sectie.' );
    sfp_test_eis( $uit === $filter( str_replace( $los, '', $bron ), $blok ), 'Geen losse mailregel.' );
    sfp_test_eis( $bron === $filter( $bron, array() ), 'Ander sectieanker.' );

    $agenda = str_replace( '[latepoint_book_form selected_service="1"]', '<div class="latepoint-w"></div>', $bron );
    sfp_test_eis( str_contains( $filter( $agenda, $blok ), '</div>' . $regel . '</div>' ), 'Al gerenderde agenda.' );
    $ander = str_replace( 'mailto:test@example.org', 'mailto:ander@example.org', $bron );
    sfp_test_eis( str_contains( $filter( $ander, $blok ), 'mailto:ander@example.org' ), 'Ander mailadres behouden.' );

    $gevallen = array(
        str_replace( $regel, '', $bron ),
        str_replace( $regel, $regel . $regel, $bron ),
        str_replace( 'tel:+31', 'tel:0', $bron ),
        str_replace( 'id="srfm-form-441"', 'id="srfm-form-442"', $bron ),
        str_replace( 'latepoint', 'anders', $bron ),
        str_replace( 'id="discovery-call"', 'id="anders"', $bron ),
        str_replace( $einde, '</div></div>', $bron ),
    );
    foreach ( $gevallen as $afwijkend ) {
        sfp_test_eis( $afwijkend === $filter( $afwijkend, $blok ), 'Onvolledige kaart of afwijkende uitvoer.' );
    }

    $GLOBALS['sfp_test_json'] = true;
    sfp_test_eis( $bron === $filter( $bron, $blok ), 'Sectie bij REST.' );
    $GLOBALS['sfp_test_json']   = false;
    $GLOBALS['sfp_test_pagina'] = 'compare';
    sfp_test_eis( $bron === $filter( $bron, $blok ), 'Sectie op andere pagina.' );
}

$sfp_test_json = false;
sfp_test_sws_contactregel( $sfp_test_filters['render_block_sfp/sectie'], $na );
echo "OK: SureForms-velden en knop, gedeelde contactregel na beide panelen, afbakening en herhaling\n";
