<?php
/**
 * Behoud de opgeslagen inhoud van de witte dienstenheld en de actuele groepsgegevens.
 * Het dienstenbestand laadt deze filter uitsluitend op de geselecteerde hoofdpagina's.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'render_block_sfp/held', 'sfp_page_config_dienst_opening', 30 );

/**
 * Plaats de bestaande beoordeling ook voor toetsenbordgebruikers vóór de acties.
 *
 * @param string $html Gerenderde held, inclusief eventuele blokstijlen.
 * @return string
 */
function sfp_page_config_dienst_opening( $html ) {
    if ( ! preg_match( '/<section\b[^>]*\bclass="[^"]*\bsfp-held--wit\b/', $html ) || ! str_contains( $html, '<div class="sfp-held__tekst">' ) ) {
        return $html;
    }

    // Hier mag de kop bij tekstvergroting afbreken in plaats van tot 16 px te krimpen.
    remove_action( 'wp_footer', 'sfp_page_config_nlvorm_kap_script', 21 );

    $knoppen = strpos( $html, '<div class="wp-block-buttons ' );
    if ( false !== $knoppen && preg_match( '~<p class="sfp-held__bewijs">.*?</p>~s', $html, $bewijs, PREG_OFFSET_CAPTURE ) && $bewijs[0][1] > $knoppen ) {
        $html = substr_replace( $html, '', $bewijs[0][1], strlen( $bewijs[0][0] ) );
        $html = substr_replace( $html, $bewijs[0][0], $knoppen, 0 );
    }

    // Houd bestaande markering en links intact. Alleen een onopgemaakte openingszin krijgt nadruk.
    $html = preg_replace(
        '~(<p\b[^>]*class="[^"]*\bis-style-sfp-kernzin\b[^"]*"[^>]*>)([^<]+?[.!?])(?=\s|</p>)~u',
        '$1<strong>$2</strong>',
        $html,
        1
    ) ?? $html;

    // Ook het wachtlijstlabel krijgt dezelfde korte variant als een geplande groep.
    return str_replace(
        array( '>Volgende start</span>', '>Adviesgesprek</span>' ),
        array( '><span class="sfp-lang">Volgende </span>start</span>', '>Advies&shy;gesprek</span>' ),
        $html
    );
}
