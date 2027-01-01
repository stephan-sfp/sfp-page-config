<?php
/**
 * Test de uitvoer van de contactkaart en de status op basis van de echte cursusdatafunctie.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/instellingen.php';
require dirname( __DIR__ ) . '/includes/body-class.php';
require dirname( __DIR__ ) . '/includes/teksten.php';
require dirname( __DIR__ ) . '/includes/wachtlijst.php';
require dirname( __DIR__ ) . '/includes/dienst-contact.php';

/** Registreer niets in WordPress. */
function add_filter() {}

/** Registreer niets in WordPress. */
function add_action() {}

/** Geef de taal van de vier dienstenmerken. */
function get_locale() {
    return 'nl_NL';
}

/** Lever de instellingen voor het gekozen scenario. */
function get_option() {
    return ( $GLOBALS['sfp_test_opties'] ?? array() ) + array( 'onderdelen' => array( 'cursusdata' => '1' ) );
}

/** Gebruik een lokale website voor de linkcontrole. */
function home_url() {
    return 'https://test.example.org';
}

/** Geef de bestemming van een handmatige paginakeuze. */
function get_permalink() {
    return home_url() . '/eigen/';
}

/** De handmatig gekozen pagina is gepubliceerd. */
function get_post_status() {
    return 'publish';
}

/** Gebruik de juiste dienst van dit scenario. */
function sfp_page_config_dienst_type() {
    return $GLOBALS['sfp_test_dienst'];
}

/** Gebruik standaard het merk met de extra stappenplansectie. */
function sfp_page_config_dienst_merk() {
    return $GLOBALS['sfp_test_merk'] ?? 'cvd';
}

/**
 * Gebruik de geteste groepsplanning voor de wachtlijstknop.
 *
 * @param int $id Testpagina.
 */
function sfp_page_config_nlvorm_alleen_wachtlijst( $id ) {
    return sfp_page_config_wachtlijst_stand( $id );
}

/** Lever de dag van de eerste bijeenkomst. */
function wp_date() {
    return '2027-01-21';
}

/** Houd cursusdata per testpagina gescheiden. */
function get_queried_object_id() {
    return $GLOBALS['sfp_test_id'];
}

/** Test ook het overslaan van de uitvoerfilter in de editor. */
function wp_is_json_request() {
    return $GLOBALS['sfp_test_json'];
}

/**
 * Geef de groepsplanning van deze pagina.
 *
 * @param int    $id  Testpagina.
 * @param string $key Veld.
 */
function get_post_meta( $id, $key ) {
    if ( 'sfp_page_type' === $key ) {
        return sfp_page_config_dienst_type();
    }
    if ( 'sfp_cursusdata' === $key ) {
        return array(
            1 => '[]',
            2 => '[{"data":["2027-01-21"]}]',
            3 => '[{"data":["2027-01-20","2027-01-22"]}]',
            4 => '[{"data":["2027-01-22"]}]',
        )[ $id ];
    }
    return $GLOBALS['sfp_test_meta'][ $key ] ?? '';
}

/**
 * Simuleer een HTML-tekst.
 *
 * @param string $waarde Tekst.
 */
function esc_html( $waarde ) {
    return htmlspecialchars( $waarde, ENT_QUOTES, 'UTF-8' );
}

/**
 * Simuleer een HTML-attribuut.
 *
 * @param string $waarde Waarde.
 */
function esc_attr( $waarde ) {
    return esc_html( $waarde );
}

/**
 * Stop zodra de uitvoer afwijkt.
 *
 * @param bool   $gelukt Geslaagd.
 * @param string $uitleg Melding.
 * @throws RuntimeException Wanneer de uitvoer afwijkt.
 */
function sfp_test_contact( $gelukt, $uitleg ) {
    if ( ! $gelukt ) {
        throw new RuntimeException( $uitleg );
    }
}

$sfp_test_json   = false;
$sfp_test_dienst = 'training';
$blok            = array( 'attrs' => array( 'anker' => 'inschrijven' ) );
$veld            = '<div class="srfm-block-wrap"><input class="srfm-input-common" id="srfm-naam" placeholder="Naam &amp; voorletters" required></div>';
$keuze           = '<div class="srfm-block-wrap srfm-dropdown-common-wrap"><select name="groep"><option class="srfm-dropdown-placeholder" value="" selected disabled>Datum</option></select></div>';
$regel           = '<p class="sfp-form-fallback">Bel <a href="tel:+31123456789">Nummer</a> of <a href="mailto:test&#64;example.org">mail</a></p>';
$extra           = '<p class="is-style-sfp-klein wp-block-paragraph"><a href="tel:+31123456789">Bel</a> of <a href="mailto:test@example.org">mail</a></p>';
$einde           = '</div></div></div></div></section>';
$kaart           = '<section><div><div class="sfp-boekkaart"><p class="is-style-sfp-label wp-block-paragraph">Inschrijven</p><h2>Schrijf je in</h2>'
    . '<div><div class="sfp-tabs"><div class="sfp-tablijst" role="tablist" aria-label="Inschrijven of gesprek">'
    . '<button type="button" role="tab" aria-selected="true">Inschrijven</button><button type="button" role="tab" aria-selected="false">Gesprek</button></div>'
    . '<div class="sfp-tabpaneel" role="tabpanel"><form id="srfm-form-10">'
    . '<p id="srfm-error-message" class="srfm-common-error-message srfm-error-message srfm-head-error" hidden></p>'
    . $veld . $keuze . '<button id="srfm-submit-btn">Verzenden</button>'
    . '<p id="srfm-error-message" class="srfm-common-error-message srfm-error-message srfm-footer-error" hidden></p>'
    . '</form>' . $regel . $extra . '</div><div class="sfp-tabpaneel" role="tabpanel" hidden>[latepoint_book_form]</div>' . $einde;

foreach ( array( 1, 2, 3, 4 ) as $sfp_test_id ) {
    $uit    = sfp_page_config_dienst_contact( $kaart, $blok );
    $wacht  = in_array( $sfp_test_id, array( 1, 3 ), true );
    $tabkop = $wacht ? 'Wachtlijst' : 'Inschrijven';
    sfp_test_contact( str_contains( $uit, 'aria-selected="true">' . $tabkop . '</button>' ), 'Status eerste tab' );
    sfp_test_contact( str_contains( $uit, 'Wachtlijst voor de volgende groep' ) === $wacht, 'Wachtlijstkop' );
    sfp_test_contact( str_contains( $uit, 'aria-label="Wachtlijst of oriëntatiegesprek"' ) === $wacht, 'Toegankelijke naam' );
    sfp_test_contact( str_contains( $uit, 'aria-selected="false">Gesprek' ) && str_contains( $uit, '[latepoint_book_form]' ), 'Gesprek behouden' );
    sfp_test_contact( str_ends_with( $uit, $regel . $einde ) && 1 === substr_count( $uit, 'tel:' ), 'Eén gedeelde contactregel' );
    sfp_test_contact( str_contains( $uit, 'for="srfm-naam">Naam &amp; voorletters</label>' ) && str_contains( $uit, 'id="srfm-naam" required' ), 'Vast label en verplicht veld' );
    sfp_test_contact( str_contains( $uit, 'for="sfp-groep-10">Datum</label>' ) && str_contains( $uit, '<select id="sfp-groep-10" name="groep">' ), 'Bestaand keuzemenu' );
    sfp_test_contact( str_contains( $uit, 'id="srfm-error-message-10-head"' ) && str_contains( $uit, 'id="srfm-error-message-10-footer"' ), 'Unieke foutregels' );
    sfp_test_contact( sfp_page_config_dienst_contact( $uit, $blok ) === $uit, 'Herhaald renderen' );
}

$stappen = '<section><form id="srfm-form-23807">' . $veld . '</form></section>';
sfp_test_contact( str_contains( sfp_page_config_dienst_contact( $stappen, array() ), 'for="srfm-naam"' ), 'Stappenplan' );
$anders = str_replace( $extra, str_replace( 'test@', 'ander@', $extra ), $kaart );
sfp_test_contact( str_contains( sfp_page_config_dienst_contact( $anders, $blok ), 'ander@' ), 'Afwijkende bestemming behouden' );
sfp_test_contact( sfp_page_config_dienst_contact( $kaart, array() ) === $kaart, 'Andere sectie' );
$sfp_test_json = true;
sfp_test_contact( sfp_page_config_dienst_contact( $kaart, $blok ) === $kaart, 'Editor' );
$sfp_test_json   = false;
$sfp_test_dienst = '';
sfp_test_contact( sfp_page_config_dienst_contact( $kaart, $blok ) === $kaart, 'Andere pagina' );
echo "Dienstencontact en status bij vier planningen geslaagd.\n";

// Zowel een eerder opgeslagen anker als een expliciete keuze voor #calculator moet behouden blijven.
$sfp_test_dienst = 'incompany';
$sfp_test_id     = 4;
foreach ( array( 'cvd', 'dps', 'dga', 'dst' ) as $sfp_test_merk ) {
    foreach ( array( 'anchor', 'link', 'pagina' ) as $bron ) {
        $instelling = array( 'text' => 'Maak je begroting' );
        if ( 'pagina' === $bron ) {
            $sfp_test_meta = array( 'sfp_cta_href' => '#calculator' );
        } else {
            $sfp_test_meta       = array();
            $instelling[ $bron ] = '#calculator';
        }
        $sfp_test_opties = array( 'sticky_cta' => array( 'incompany' => $instelling ) );
        $knop            = sfp_page_config_knop_voor_pagina( 4, 'incompany' );
        sfp_test_contact( ! empty( $knop['vast'] ) && 'form' === $knop['doel'] && 'Maak je begroting' === $knop['text'], 'Vaste knop ' . $sfp_test_merk . ' ' . $bron );
        sfp_test_contact( array( 'calculator', 'aanvragen', 'inschrijven' ) === $knop['ankers'], 'Begroting en terugvalankers' );
    }
}
$sfp_test_meta   = array();
$sfp_test_opties = array();
sfp_test_contact( ! isset( sfp_page_config_knop_voor_pagina( 4, 'incompany' )['vast'] ), 'Zonder calculator blijft de bestaande route' );
$sfp_test_dienst = 'training';
$sfp_test_merk   = 'cvd';
$knop            = sfp_page_config_knop_voor_pagina( 4, 'training' );
sfp_test_contact( ! empty( $knop['vast'] ) && 'Plan een kennismaking in' === $knop['text'] && array( 'orientatiegesprek' ) === $knop['ankers'], 'CVD naar gespreksvenster' );
sfp_test_contact( ! isset( sfp_page_config_knop_voor_pagina( 2, 'training' )['vast'] ), 'Niet voor een andere pagina' );
$sfp_test_merk = 'dps';
sfp_test_contact( ! isset( sfp_page_config_knop_voor_pagina( 4, 'training' )['vast'] ), 'Niet voor training van andere merken' );
$sfp_test_merk = 'cvd';
foreach ( array(
    array( 'sfp_cta_text' => 'Direct inschrijven' ),
    array( 'sfp_cta_href' => '#inschrijven' ),
    array( 'sfp_cta_href' => 'https://test.example.org/eigen/' ),
    array( 'sfp_cta_pagina' => 9 ),
) as $sfp_test_meta ) {
    $knop = sfp_page_config_knop_voor_pagina( 4, 'training' );
    sfp_test_contact( ! isset( $knop['vast'] ) && 'inschrijven' === $knop['ankers'][0], 'Handmatige keuze bij de pagina' );
}
$sfp_test_meta   = array();
$sfp_test_opties = array( 'sticky_cta' => array( 'training' => array( 'link' => '#inschrijven' ) ) );
sfp_test_contact( ! isset( sfp_page_config_knop_voor_pagina( 4, 'training' )['vast'] ), 'Eigen anker voor dit paginatype' );
$sfp_test_opties = array( 'knop_wachtlijst_anker' => 'wachtgesprek' );
$sfp_test_id     = 1;
$knop            = sfp_page_config_knop_voor_pagina( 1, 'training' );
sfp_test_contact( ! empty( $knop['vast'] ) && array( 'wachtgesprek' ) === $knop['ankers'], 'Wachtlijstroute ongewijzigd' );
echo "Mobiele knop naar de calculator en het kennismakingsgesprek geslaagd.\n";
