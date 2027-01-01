<?php
/**
 * Witte opening van de geselecteerde incompanyopleidingen.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'render_block_sfp/held', 'sfp_page_config_detail_opening', 35 );
add_filter( 'get_custom_logo', 'sfp_page_config_detail_logo', 20 );

/**
 * Houd naam en soort in één bestaande kop en behoud de opgeslagen tekst.
 *
 * @param string $html Gerenderde opening.
 * @return string
 */
function sfp_page_config_detail_opening( $html ) {
    if ( ! str_contains( $html, 'sfp-held--wit' ) || str_contains( $html, 'class="sfp-type"' ) ) {
        return $html;
    }
    $html = preg_replace_callback(
        '~(<h1\b[^>]*>)(?:Incompany)?(cursus|training)\s+(<mark class="sfp-accent">)([^<]+)(</mark>\s*</h1>)~iu',
        static function ( $kop ) {
            $type = ucfirst( strtolower( $kop[2] ) );
            $naam = str_replace(
                array( 'Adviesvaardigheden', 'de Camera' ),
                array( 'Advies&shy;vaardigheden', '<span class="sfp-laatste">de Camera</span>' ),
                $kop[4]
            );
            return $kop[1] . '<span class="sfp-type">' . esc_html( $type ) . '</span> ' . $kop[3] . $naam . $kop[5];
        },
        $html,
        1
    ) ?? $html;
    return str_replace(
        'overheid en bedrijfsleven</span>',
        '<span class="sfp-bij-elkaar">overheid en bedrijfsleven</span></span>',
        $html
    );
}

/**
 * Kies op de donkere merkbalk het bijbehorende lichte partnerlogo uit dezelfde map.
 * Een nieuw of afwijkend logo blijft altijd intact.
 *
 * @param string $html Logo van de huidige site.
 * @return string
 */
function sfp_page_config_detail_logo( $html ) {
    $paren = array(
        'dga' => array( 'DC-De-Gespreksacademie-partnerlogo-alternatief-2-opt.svg', 'DB-De-Gespreksacademie-partnerlogo-alternatief-1-opt.svg' ),
        'dst' => array( 'DA-De-Schrijftrainers-partnerlogo-origineel-opt.svg', 'DB-De-Schrijftrainers-partnerlogo-alternatief-1-opt.svg' ),
    );
    $merk  = sfp_page_config_functies_site();
    if ( ! isset( $paren[ $merk ] ) || ! $html ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( ! $tags->next_tag(
        array(
            'tag_name'   => 'IMG',
            'class_name' => 'custom-logo',
        )
    ) ) {
        return $html;
    }
    $bron                = $tags->get_attribute( 'src' );
    list( $oud, $nieuw ) = $paren[ $merk ];
    if ( ! is_string( $bron ) || ! str_ends_with( $bron, '/' . $oud ) ) {
        return $html;
    }
    $tags->set_attribute( 'src', substr( $bron, 0, -strlen( $oud ) ) . $nieuw );
    $tags->remove_attribute( 'srcset' );
    $tags->remove_attribute( 'sizes' );
    return $tags->get_updated_html();
}
