<?php
/**
 * Afgeschermd op de gekozen voorpagina via sfp_page_config_home_start().
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geen lege kolommen of een los samenvattingsblok bij ontbrekende recensies.
 *
 * @param string $html  Uitvoer van het blok.
 * @param array  $blok  Ingelezen Gutenberg-blok.
 * @return string
 */
function sfp_page_config_home_recensies( $html, $blok ) {
    if ( ! in_array( sfp_page_config_home_merk(), array( 'dps', 'cvd', 'dst', 'slb' ), true ) ) {
        return $html;
    }
    foreach ( $blok['innerBlocks'] ?? array() as $kind ) {
        $kolom = 'sfp/review' === $kind['blockName'] && 'sfp/kolom' === $blok['blockName'] && 1 === count( $blok['innerBlocks'] );
        $rij   = 'sfp/kolommen' === $kind['blockName'] && ( 'reviews' === ( $kind['attrs']['indeling'] ?? '' )
            || ( 'slb' === sfp_page_config_home_merk() && in_array( 'sfp/review', array_column( $kind['innerBlocks'] ?? array(), 'blockName' ), true ) ) );
        if ( $kolom || $rij ) {
            // Inline CSS kan de klassenaam ook vermelden als er geen kaarten zijn.
            $tags = new WP_HTML_Tag_Processor( $html );
            return $tags->next_tag( array( 'class_name' => 'sfp-review-kaart' ) ) ? $html : '';
        }
    }
    return $html;
}
add_filter( 'render_block_sfp/kolom', 'sfp_page_config_home_recensies', 20, 2 );
add_filter( 'render_block_sfp/sectie', 'sfp_page_config_home_recensies', 20, 2 );

/**
 * Alleen een eigen mediabestand van de gekoppelde auteur, geen vervangend gezicht.
 *
 * @param int $auteur Auteur van het bericht.
 * @return string
 */
function sfp_page_config_home_avatar( $auteur ) {
    $foto = (int) get_user_meta( $auteur, 'sfp_auteur_foto', true );
    if ( ! $foto ) {
        // De vier auteurspagina’s gebruiken Gravatar. Alleen de gecontroleerde
        // koppeling met het eigen portret in het teamblok mag dat vervangen.
        $team = array(
            'dps' => array( 7, 33216 ),
            'cvd' => array( 2, 31199 ),
            'dga' => array( 2, 31021 ),
            'dst' => array( 1, 31715 ),
        );
        $paar = $team[ sfp_page_config_home_merk() ] ?? null;
        if ( ! $paar || $auteur !== $paar[0] || 'stephanborggreve' !== get_the_author_meta( 'user_nicename', $auteur ) ) {
            return '';
        }
        $foto = $paar[1];
    }
    if ( ! wp_attachment_is_image( $foto ) ) {
        return '';
    }
    $url = wp_get_attachment_image_url( $foto, 'thumbnail' );
    if ( ! $url || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
        return '';
    }
    return '<img class="sfp-home-avatar" src="' . esc_url( $url ) . '" width="36" height="36" loading="lazy" decoding="async" alt="">';
}
