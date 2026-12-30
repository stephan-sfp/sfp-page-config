<?php
/**
 * Eén portret bij de formulieren. De opgeslagen Gutenberg-inhoud blijft intact.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * De lokale foto's van Stephan (nieuw en oud) per mediabibliotheek.
 * Op SFP is alleen een vierkante uitsnede beschikbaar.
 *
 * @param string $merk Merkcode.
 * @return array
 */
function sfp_page_config_formulierportret_foto( $merk ) {
    $trui  = '2026/09/Stephan-Borggreve-oprichter-v2.jpg';
    $fotos = array(
        'dps' => array( 30055, 33037, $trui ),
        'cvd' => array( 31409, 31145, '2026/11/stephan-borggreve-oprichter-hero.webp' ),
        'dga' => array( 29828, 30985, $trui ),
        'dst' => array( 30486, 31662, $trui ),
        'slb' => array( 927, 280, '2026/11/stephan-borggreve-founder-hero.webp' ),
        'sws' => array( 1352, 362, '2026/11/stephan-borggreve-founder-white-sweater-hero.webp' ),
        'sfp' => array( 0, 30609, '' ),
    );
    return $fotos[ $merk ] ?? array();
}

/**
 * Herken een ingebed formulier, ook in een tab. Een link naar een formulier telt niet.
 *
 * @param array $blokken Kindblokken van deze kaart.
 * @return bool
 */
function sfp_page_config_formulierportret_heeft_formulier( $blokken ) {
    foreach ( $blokken as $blok ) {
        $naam = $blok['blockName'] ?? '';
        if ( in_array( $naam, array( 'srfm/form', 'latepoint/book-form' ), true ) ) {
            return true;
        }
        if ( 'core/shortcode' === $naam && preg_match( '/^\s*\[(?:latepoint_book_form|sureforms)(?=\s|\])/', $blok['innerHTML'] ?? '' ) ) {
            return true;
        }
        if ( 'sfp/kolommen' !== $naam && ! empty( $blok['innerBlocks'] ) && sfp_page_config_formulierportret_heeft_formulier( $blok['innerBlocks'] ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Alleen bestaande, bekende formulierportretten aanpassen bij het renderen.
 *
 * @param array $blok Geparseerd blok.
 * @return array
 */
function sfp_page_config_formulierportret_blok( $blok ) {
    if ( 'sfp/kolommen' !== ( $blok['blockName'] ?? '' )
        || ! in_array( $blok['attrs']['indeling'] ?? '', array( 'boeking', 'inschrijven' ), true )
        || ! sfp_page_config_formulierportret_heeft_formulier( $blok['innerBlocks'] ?? array() ) ) {
        return $blok;
    }

    $foto = sfp_page_config_formulierportret_foto( sfp_page_config_functies_site() );
    if ( ! $foto ) {
        return $blok;
    }

    list( $nieuw, $vorig, $pad ) = $foto;
    foreach ( $blok['innerBlocks'] as $i => $kolom ) {
        if ( 'sfp/kolom' !== ( $kolom['blockName'] ?? '' ) ) {
            continue;
        }
        foreach ( $kolom['innerBlocks'] ?? array() as $j => $kind ) {
            if ( 'sfp/founder' !== ( $kind['blockName'] ?? '' ) ) {
                continue;
            }
            $attrs = $kind['attrs'] ?? array();
            $id    = (int) ( $attrs['fotoId'] ?? 0 );
            if ( ! $id || ( $id !== $nieuw && $id !== $vorig ) || 'Stephan Borggreve' !== ( $attrs['naam'] ?? 'Stephan Borggreve' ) ) {
                continue;
            }
            if ( ! is_string( $attrs['className'] ?? '' ) || in_array( 'sfp-founder--formulier', explode( ' ', $attrs['className'] ?? '' ), true ) ) {
                continue;
            }
            $attrs['fotoId']    = $nieuw;
            $attrs['fotoUrl']   = $nieuw ? home_url( '/wp-content/uploads/' . $pad ) : SFP_PAGE_CONFIG_URL . 'assets/formulierportret.jpg';
            $attrs['fotoAlt']   = sfp_page_config_tekst( 'formulierportret_alt' );
            $attrs['focus']     = '67% 0%';
            $attrs['citaat']    = sfp_page_config_tekst( 'formulierportret_citaat' );
            $attrs['rol']       = sfp_page_config_tekst( 'formulierportret_rol' );
            $attrs['className'] = trim( ( $attrs['className'] ?? '' ) . ' sfp-founder--formulier' );
            $blok['innerBlocks'][ $i ]['innerBlocks'][ $j ]['attrs'] = $attrs;
        }
    }
    return $blok;
}
add_filter( 'render_block_data', 'sfp_page_config_formulierportret_blok' );
