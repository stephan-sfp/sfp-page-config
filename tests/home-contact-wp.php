<?php
/**
 * Controleer een echte geparseerde contactsectie in een afgeschermde kopie.
 * Start vanuit de normale voorpaginacontext nadat alle plugins zijn geladen.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || exit;

/**
 * Test de contactkaart en de volledige tweede render van het tabsblok.
 *
 * @throws RuntimeException Bij ontbrekende of onjuiste uitvoer van de contactkaart.
 * @return void
 */
function sfp_test_home_contact() {
    $merk   = sfp_page_config_home_merk();
    $ankers = array(
        'dps' => 'kennismaken',
        'dga' => 'kennismaken',
        'cvd' => 'kennismaken',
        'dst' => 'kennismaken',
        'slb' => 'call',
        'sws' => 'discovery-call',
    );
    $inhoud = get_post_field( 'post_content', get_queried_object_id(), 'raw' );
    if ( ! isset( $ankers[ $merk ] ) || ! $inhoud || wp_is_json_request() ) {
        throw new RuntimeException( 'Open een van de zes proefhomepages met echte contactkaart.' );
    }
    foreach ( parse_blocks( $inhoud ) as $blok ) {
        if ( 'sfp/sectie' !== $blok['blockName'] || ( $blok['attrs']['anker'] ?? '' ) !== $ankers[ $merk ] ) {
            continue;
        }
        $html = render_block( $blok );
        if ( 2 !== substr_count( $html, 'role="tabpanel"' )
            || 1 !== substr_count( $html, '<p class="sfp-form-fallback">' )
            || ! preg_match( '~</div>\s*<p class="sfp-form-fallback">[^<]*<a href="tel:\+\d+">\+[^<]+</a>[^<]*<a href="mailto:[^"]+">[^<]+</a>[^<]*</p>\s*</div>~', $html )
            || ! str_contains( $html, 'srfm-loader' ) || ! str_contains( $html, 'srfm-success' ) ) {
            throw new RuntimeException( 'Onjuiste contactregel of onvolledige uitvoer van SureForms.' );
        }
        preg_match_all( '~<(?:input|textarea)\b[^>]*\sid="(srfm-(?:input|email|phone|textarea)-[^"]+)"~i', $html, $velden );
        if ( ( 'slb' === $merk ? 6 : 5 ) !== count( $velden[1] ) ) {
            throw new RuntimeException( 'Onverwacht aantal contactvelden.' );
        }
        foreach ( $velden[1] as $id ) {
            if ( 1 !== substr_count( $html, 'for="' . $id . '"' ) ) {
                throw new RuntimeException( 'Een gekoppelde veldnaam ontbreekt of komt meermaals voor.' );
            }
        }
        if ( sfp_page_config_home_contact( $html, $blok ) !== $html ) {
            throw new RuntimeException( 'Een tweede filtering wijzigt de uitvoer.' );
        }
        return;
    }
    throw new RuntimeException( 'Geen afsluitende contactsectie gevonden.' );
}
sfp_test_home_contact();
