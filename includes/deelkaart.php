<?php
/**
 * Vierkante samenvatting, versie 7. De vertalingen volgen het contenthandboek K04.
 * De pakketbouw haalt fonts en transparante A-logo's uit sfp-brand-source.
 * Geen verzoeken aan externe diensten om de kaart of het HTML-alternatief te tonen.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SFP_PAGE_CONFIG_SAMENVATTING_ONTWERP', 7 );

/** De automatische kaart volgt de publicatie, ook bij oudere blokattributen. */
function sfp_page_config_deelkaart_titel( $post ) {
    return html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** Een titelwijziging en de overgang naar v7 maken ook de weergavecache ongeldig. */
function sfp_page_config_deelkaart_controle( $titel, $punten ) {
    return sfp_page_config_deelbeeld_controle( SFP_PAGE_CONFIG_SAMENVATTING_ONTWERP . '|' . $titel . '|' . implode( "\n", $punten ) );
}

/**
 * Wat de kaart van voor versie 7 als kop toonde. Die tekst staat ook als alt bij dat beeld.
 *
 * @param  WP_Post|int $post   Bericht.
 * @param  array       $attrs  Attributen van het blok (kop en onderwerp uit 3.58.0).
 * @param  int         $aantal Aantal punten.
 * @return string
 */
function sfp_page_config_deelkaart_vorige_kop( $post, $attrs, $aantal ) {
    $kaal  = static fn( $t ) => html_entity_decode( trim( wp_strip_all_tags( (string) $t ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $eigen = $kaal( sfp_page_config_blok_attr( $attrs, 'kop' ) );
    if ( '' !== $eigen ) {
        return $eigen;
    }
    $onderwerp = sfp_page_config_blok_attr( $attrs, 'onderwerp' );
    return sprintf( sfp_page_config_artikel_tekst( 'dingen' ), (int) $aantal ) . ' ' . $kaal( '' !== $onderwerp ? $onderwerp : get_the_title( $post ) );
}

/**
 * Hoort een bewaard beeld nog bij de inhoud van het blok?
 *
 * Een kaart in versie 7 past bij dezelfde titel en punten. Een kaart van voor
 * versie 7 past zolang de punten en de kop van toen gelijk zijn: die blijft
 * staan, met downloadknop, tot het artikel een nieuwe kaart heeft.
 *
 * @param  array    $slot   Bewaard slot uit _sfp_deelbeeld.
 * @param  string   $titel  Artikeltitel.
 * @param  string[] $punten Punten van het blok.
 * @param  string   $vorige Kop van de kaart van voor versie 7.
 * @return bool
 */
function sfp_page_config_deelkaart_past( $slot, $titel, $punten, $vorige ) {
    if ( ! is_array( $slot ) || empty( $slot['id'] ) || ! isset( $slot['controle'] ) ) {
        return false;
    }
    if ( sfp_page_config_deelkaart_controle( $titel, $punten ) === $slot['controle'] ) {
        return true;
    }
    return sfp_page_config_deelbeeld_controle( implode( "\n", $punten ) ) === $slot['controle']
        && (string) get_post_meta( (int) $slot['id'], '_wp_attachment_image_alt', true ) === $vorige;
}

/**
 * Het beeld bij een samenvatting op de voorkant, met de alt van dat beeld.
 *
 * @param  int      $post_id Bericht.
 * @param  int      $nr      Volgnummer van het blok.
 * @param  string   $titel   Artikeltitel.
 * @param  string[] $punten  Punten van het blok.
 * @param  array    $attrs   Attributen van het blok.
 * @return array{url: string, breedte: int, hoogte: int, klein: string, alt: string}|null
 */
function sfp_page_config_deelkaart_beeld( $post_id, $nr, $titel, $punten, $attrs ) {
    $bewaard = get_post_meta( $post_id, '_sfp_deelbeeld', true );
    $slot    = is_array( $bewaard ) && isset( $bewaard[ 'samenvatting-' . (int) $nr ] ) ? $bewaard[ 'samenvatting-' . (int) $nr ] : null;
    if ( ! sfp_page_config_deelkaart_past( $slot, $titel, $punten, sfp_page_config_deelkaart_vorige_kop( $post_id, $attrs, count( $punten ) ) ) ) {
        return null;
    }
    $beeld = sfp_page_config_deelbeeld_voor( $post_id, 'samenvatting', $nr, $slot['controle'] );
    if ( ! $beeld ) {
        return null;
    }
    $alt          = (string) get_post_meta( (int) $slot['id'], '_wp_attachment_image_alt', true );
    $beeld['alt'] = '' !== $alt ? $alt : $titel;
    return $beeld;
}

/** Bron bij de release. De domeinen, fontnamen en correcties staan in branding.md. */
function sfp_page_config_deelkaart_bron() {
    static $bron = null;
    if ( null === $bron ) {
        $pad  = SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/bron.json';
        $bron = is_readable( $pad ) ? (array) json_decode( file_get_contents( $pad ), true ) : array();
    }
    return $bron;
}

/** Kies het merk van de publicerende site. Test- en aliasdomeinen kunnen het hoofddomein opgeven. */
function sfp_page_config_deelkaart_merk() {
    $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
    $host = apply_filters( 'sfp_page_config_deelkaart_domein', preg_replace( '/^www\./', '', $host ) );
    return sfp_page_config_deelkaart_bron()['merken'][ $host ] ?? array();
}

/** Houd bij meertalige sites de taal van de publicatie aan, los van de beheerder. */
function sfp_page_config_deelkaart_onderregel( $post_id, $merk ) {
    $talen = $merk['talen'] ?? array( sfp_page_config_taal() );
    // De taal van de site, tenzij een vertaalplugin de taal van het bericht kent.
    $taal  = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'locale' ) : '';
    if ( '' === $taal ) {
        $taal = sfp_page_config_taal();
    }
    $taal    = strtolower( substr( apply_filters( 'sfp_page_config_deelkaart_taal', $taal, $post_id ), 0, 2 ) );
    $taal    = in_array( $taal, $talen, true ) ? $taal : $talen[0];
    $teksten = sfp_page_config_artikel_teksten();
    return (string) apply_filters( 'sfp_page_config_deelkaart_onderregel', $teksten[ $taal ]['deelkaart_onderregel'], $post_id, $taal );
}

/** Dezelfde kleurvariant voor PNG en HTML. Op een lichte tint hoort het origineel. */
function sfp_page_config_deelkaart_logo( $merk, $kleuren ) {
    $variant = ! empty( $kleuren['licht'] ) ? 'aa' : 'ab';
    if ( $kleuren && 0 === strcasecmp( $kleuren['achter'], $kleuren['secundair'] ) && 0 !== strcasecmp( $kleuren['achter'], $kleuren['wit'] ) ) {
        $variant = 'ac';
    }
    return $merk['logos'][ $variant ] ?? '';
}

/**
 * De zichtbare hoogte van het logo op de kaart van 1080 px, voor het beeld en voor HTML.
 *
 * Het logo is hooguit zo hoog als het portret (88 px) en hooguit 338 px breed;
 * een breed logo wordt dus kleiner, het portret niet. De bron heeft rondom 12%
 * van de canvashoogte vrij: de getekende vorm is 76% van de hoogte en de
 * breedte min 24% van de hoogte.
 *
 * @param  int $breed Breedte van het bronbestand.
 * @param  int $hoog  Hoogte van het bronbestand.
 * @return float
 */
function sfp_page_config_deelkaart_logohoogte( $breed, $hoog ) {
    if ( $breed <= 0 || $hoog <= 0 ) {
        return 88.0;
    }
    $ratio = $breed / $hoog;
    return $ratio > .24 ? min( 88.0, 338 * .76 / ( $ratio - .24 ) ) : 88.0;
}

/** Volg de kleurrol in Astra. Bij een lichte achtergrond is de primaire lijn beter zichtbaar. */
function sfp_page_config_deelkaart_lijn( $kleuren ) {
    $slots = (array) apply_filters( 'sfp_page_config_deelbeeld_slots', sfp_page_config_kleurrollen_slots() );
    $tint  = isset( $slots['tint-1'] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots['tint-1'] ) : '';
    return ! empty( $kleuren['licht'] ) || ! $tint ? $kleuren['accent'] : $tint;
}

/** Alleen de vierkante kaart gebruikt de vaste H1, originele merkbestanden en de tint van de lijn. */
function sfp_page_config_deelkaart_opmaak( $post_id, $kleuren ) {
    $merk = sfp_page_config_deelkaart_merk();
    $bron = sfp_page_config_deelkaart_bron();
    $map  = SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/';
    $logo = sfp_page_config_deelkaart_logo( $merk, $kleuren );
    if ( ! $merk || ! $logo || ! is_readable( $map . $logo ) ) {
        return null;
    }
    $fonts = array();
    foreach ( array( 'kop' => $merk['kop'] ) + $bron['basis'] as $rol => $bestand ) {
        if ( ! is_readable( $map . $bestand ) ) {
            return null;
        }
        $fonts[ $rol ] = $map . $bestand;
    }
    return array(
        'bron'       => $bron['revisie'],
        'lijn'       => sfp_page_config_deelkaart_lijn( $kleuren ),
        'fonts'      => $fonts,
        'spatie'     => $merk['spatie'],
        'logo'       => $map . $logo,
        'onderregel' => sfp_page_config_deelkaart_onderregel( $post_id, $merk ),
    );
}

/** Terugval bij een ontbrekend beeld. De naam blijft bij het juiste auteursportret. */
function sfp_page_config_deelkaart_vierkante_voet( $post_id, $merk, $kleuren ) {
    $auteur = (int) get_post_field( 'post_author', $post_id );
    $naam   = $auteur ? get_the_author_meta( 'display_name', $auteur ) : get_bloginfo( 'name' );
    $foto   = $auteur ? get_avatar( $auteur, 96, '', '', array( 'loading' => 'lazy' ) ) : '';
    $logo   = sfp_page_config_deelkaart_logo( $merk, $kleuren );
    $logohoogte = 88;
    if ( $logo ) {
        $maat = wp_getimagesize( SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/' . $logo );
        if ( $maat ) {
            $logohoogte = sfp_page_config_deelkaart_logohoogte( (int) $maat[0], (int) $maat[1] );
        }
    }
    $voet = '<span class="sfp-deelkaart__voet" style="--sfp-dk-logohoogte:' . (int) round( $logohoogte ) . '"><span class="sfp-deelkaart__foto">' . $foto . '</span>';
    $voet  .= '<span class="sfp-deelkaart__auteur"><b>' . esc_html( $naam ) . '</b>' . esc_html( sfp_page_config_deelkaart_onderregel( $post_id, $merk ) ) . '</span>';
    if ( $logo ) {
        $voet .= '<img class="sfp-deelkaart__logo" src="' . esc_url( SFP_PAGE_CONFIG_URL . 'assets/deelkaart/' . $logo ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" loading="lazy">';
    }
    return $voet . '</span>';
}
