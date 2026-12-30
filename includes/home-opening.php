<?php
/**
 * Presentatie van de goedgekeurde homepageheld. Behoud de gerenderde binnenblokken.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hoofdvorm 01 licht met de goedgekeurde kleine afronding en een losse onderrand.
 * Alleen de geometrie is vast. De kleurrollen komen uit dezelfde site als de foto.
 *
 * @param string $id        Uniek voor deze afbeelding.
 * @param bool   $doorlopen Geef de golf op brede schermen een linkerkant.
 * @return string
 */
function sfp_page_config_home_golf( $id, $doorlopen = false ) {
    $id      = esc_attr( $id );
    $verloop = '';
    $breed   = '';
    if ( $doorlopen ) {
        // Behoud de kleurverdeling van de bestaande 735 eenheden onder de foto.
        foreach ( array( 'basis', 'glans', 'rug' ) as $laag ) {
            $verloop .= '<linearGradient id="' . $id . '-breed-' . $laag . '" href="#' . $id . '-' . $laag . '" gradientTransform="translate(.4895833333 0) scale(.5104166667 1)"/>';
        }
        $breed = '<g class="sfp-golf-breed" display="none">'
            . '<path fill="url(#' . $id . '-breed-basis)" d="M0 201 C222 224 470 189.02 705 177 C920 166 1200 52 1440 26 L1440 245 H0 Z"/>'
            . '<g transform="translate(0 15)">'
            . '<path fill="url(#' . $id . '-breed-glans)" d="M0 186 C218 221 490 181.32 705 177 C954 172 1215 57 1440 39 V245 H0 Z"/>'
            . '<path fill="url(#' . $id . '-breed-rug)" d="M0 186 C208 236 520 175.53 705 191 C1016 217 1132 94 1440 97 V245 H0 Z"/></g></g>';
    }
    return '<svg class="sfp-opening__golf" aria-hidden="true" focusable="false" viewBox="0 0 1440 240" preserveAspectRatio="none">'
        . '<defs><clipPath id="' . $id . '-boog" clipPathUnits="objectBoundingBox">'
        . '<path d="M1 0 H.34 C.047 .202 .08 .455 .034 .776 C.022 .870 .011 .936 .007 .977 Q.005 1 .028 1 H1Z"/></clipPath>'
        . '<linearGradient id="' . $id . '-basis"><stop offset=".67" stop-color="var(--sfp-b-primair)"/><stop offset="1" stop-color="var(--sfp-golf-licht)"/></linearGradient>'
        . '<linearGradient id="' . $id . '-glans" x1="0" y1=".65" x2="1" y2=".1" stop-color="var(--sfp-b-wit)">'
        . '<stop offset="0" stop-opacity=".04"/><stop offset=".63" stop-opacity=".19"/><stop offset="1" stop-opacity=".04"/></linearGradient>'
        . '<linearGradient id="' . $id . '-rug" x1="0" y1="0" x2=".95" y2=".85">'
        . '<stop offset=".13" stop-color="var(--sfp-golf-licht)"/><stop offset=".72" stop-color="var(--sfp-b-primair)"/><stop offset="1" stop-color="var(--sfp-golf-donker)"/></linearGradient>'
        . '<linearGradient id="' . $id . '-zijde" x1="0" y1=".7" x2=".9" y2=".2">'
        . '<stop offset="0" stop-color="var(--sfp-b-primair)"/><stop offset="1" stop-color="var(--sfp-golf-licht)"/></linearGradient>'
        . $verloop . '</defs>' . $breed
        . ( $doorlopen ? '<g class="sfp-golf-smal">' : '' )
        . '<path fill="url(#' . $id . '-basis)" d="M705 177 C920 166 1200 52 1440 26 L1440 245 H705 Z"/>'
        . '<g transform="translate(0 15)">'
        . '<path fill="url(#' . $id . '-glans)" d="M705 177 C954 172 1215 57 1440 39 V245 H705 Z"/>'
        . '<path fill="url(#' . $id . '-rug)" d="M705 191 C1016 217 1132 94 1440 97 V245 H705 Z"/>'
        . ( $doorlopen ? '</g></g><g transform="translate(0 15)">' : '' )
        . '<path fill="url(#' . $id . '-zijde)" d="M928 245 C1128 179 1282 175 1440 131 V245 Z"/>'
        . '<path fill="var(--sfp-b-secundair)" d="M812 192 C1034 186 1147 99 1368 99 C1152 121 1056 198 812 192 Z"/></g></svg>';
}

/**
 * Geef uitsluitend de nieuwe combinatie van bestaande kernblokken de nieuwe opmaak.
 * Los het beeld uit de tekstkolom van variant breed, zoals bij foto en gesplitst.
 * Geen extra renderpass, ook niet voor links, recensies, picture of srcset.
 *
 * @param string $html  Uitvoer van sfp/held.
 * @param array  $block Geparset blok.
 * @return string
 */
function sfp_page_config_home_opening( $html, $block ) {
    if ( ! sfp_page_config_home_merk() || empty( $block['innerBlocks'] ) || 1 !== substr_count( $html, '</figure>' ) ) {
        return $html;
    }

    $types = array_column( $block['innerBlocks'], 'blockName' );
    sort( $types );
    if ( array( 'core/buttons', 'core/heading', 'core/image', 'core/list', 'core/paragraph' ) !== $types
        || ! str_contains( $html, '<h1' ) || ! str_contains( $html, '<ul' ) ) {
        return $html;
    }

    $tags = new WP_HTML_Tag_Processor( $html );
    if ( ! $tags->next_tag( array( 'class_name' => 'sfp-held' ) ) || 'SECTION' !== $tags->get_tag() ) {
        return $html;
    }
    // De oude scripts verkleinen woorden en knoppen. Deze versie mag bij vergroting doorlopen.
    $tags->remove_class( 'sfp-held' );
    $tags->remove_class( 'sfp-held--breed' );
    $tags->add_class( 'sfp-opening' );
    $attrs = $block['attrs'] ?? array();
    $style = (string) $tags->get_attribute( 'style' );
    foreach ( array(
        'focus'       => '--sfp-held-focus',
        'focusMobiel' => '--sfp-held-focus-m',
    ) as $key => $property ) {
        if ( isset( $attrs[ $key ] ) && is_string( $attrs[ $key ] ) && ! str_contains( $style, $property . ':' ) ) {
            $style .= ';' . $property . ':' . sfp_page_config_nlvorm_focus( $attrs[ $key ] );
        }
    }
    if ( '' !== $style ) {
        $tags->set_attribute( 'style', ltrim( $style, ';' ) );
    }

    $id    = wp_unique_id( 'sfp-golf-' );
    $copy  = false;
    $image = false;
    while ( $tags->next_tag() ) {
        if ( $tags->has_class( 'sfp-held__binnen' ) ) {
            $tags->remove_class( 'sfp-held__binnen' );
            $tags->add_class( 'sfp-opening__tekst' );
            $copy = true;
        } elseif ( 'FIGURE' === $tags->get_tag() && $tags->has_class( 'wp-block-image' ) ) {
            $tags->remove_class( 'sfp-held__achter' );
            $tags->add_class( 'sfp-opening__beeld' );
            $style = (string) $tags->get_attribute( 'style' );
            $tags->set_attribute( 'style', ltrim( $style . ';--sfp-boog:url(#' . $id . '-boog)', ';' ) );
        } elseif ( 'IMG' === $tags->get_tag() && ! $image ) {
            $tags->remove_attribute( 'loading' );
            $tags->set_attribute( 'fetchpriority', 'high' );
            $image = true;
        }
    }
    $opening = $tags->get_updated_html();
    if ( ! $copy || ! $image || ! str_contains( $opening, 'sfp-opening__beeld' )
        || ! preg_match( '/<figure\b[^>]*>.*?<\/figure>/is', $opening, $match )
        || 1 !== substr_count( $opening, '</section>' ) ) {
        return $html;
    }

    $doorlopen = 'dga' === sfp_page_config_home_merk();
    $figure    = $match[0];
    if ( $doorlopen ) {
        $begin  = strpos( $figure, '>' ) + 1;
        $figure = substr_replace( $figure, '<span class="sfp-fotokader">', $begin, 0 );
        $figure = str_replace( '</figure>', '</span></figure>', $figure );
    }
    $figure  = str_replace( '</figure>', sfp_page_config_home_golf( $id, $doorlopen ) . '</figure>', $figure );
    $opening = str_replace( $match[0], '', $opening );
    return str_replace( '</section>', $figure . '</section>', $opening );
}

/**
 * FL heeft in Astra één donker logo. Gebruik boven op het donkere vlak de bestaande
 * lichte variant uit de eigen footer, met behoud van de Astra-link en alt-tekst.
 *
 * @param string $html Het logo van het thema.
 * @return string
 */
function sfp_page_config_home_logo( $html ) {
    if ( 'fl' !== sfp_page_config_home_merk() || ! $html ) {
        return $html;
    }
    $widgets = get_option( 'widget_media_image', array() );
    $id      = absint( $widgets[2]['attachment_id'] ?? 0 );
    if ( 2997 !== $id || ! wp_attachment_is_image( $id ) ) {
        return $html;
    }
    $src   = wp_get_attachment_image_src( $id, 'medium' );
    $tags  = new WP_HTML_Tag_Processor( $html );
    $query = array(
        'tag_name'   => 'IMG',
        'class_name' => 'custom-logo',
    );
    if ( ! $src || ! $tags->next_tag( $query ) ) {
        return $html;
    }
    $tags->set_attribute( 'src', $src[0] );
    $tags->set_attribute( 'width', $src[1] );
    $tags->set_attribute( 'height', $src[2] );
    $tags->remove_attribute( 'srcset' );
    $tags->remove_attribute( 'sizes' );
    return $tags->get_updated_html();
}
