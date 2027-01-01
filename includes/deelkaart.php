<?php
/**
 * Vierkante samenvatting, versie 8. De vertalingen volgen het contenthandboek K04.
 * De pakketbouw haalt fonts en transparante A-logo's uit sfp-brand-source.
 * Geen verzoeken aan externe diensten om de kaart of het HTML-alternatief te tonen.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SFP_PAGE_CONFIG_SAMENVATTING_INHOUD', 7 );
define( 'SFP_PAGE_CONFIG_SAMENVATTING_ONTWERP', 8 );

/**
 * De automatische kaart volgt de publicatie, ook bij oudere blokattributen.
 *
 * @param WP_Post $post Bericht.
 */
function sfp_page_config_deelkaart_titel( $post ) {
    return html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Een nieuw ontwerp wijzigt de exportnaam. De inhoudscontrole blijft gelijk sinds v7.
 *
 * @param string $titel Titel van de kaart.
 * @param array  $punten Samenvattingspunten.
 */
function sfp_page_config_deelkaart_controle( $titel, $punten ) {
    return sfp_page_config_deelbeeld_controle( SFP_PAGE_CONFIG_SAMENVATTING_INHOUD . '|' . $titel . '|' . implode( "\n", $punten ) );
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
 * Een kaart vanaf versie 7 past bij dezelfde titel en punten. Een kaart van voor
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
 * De beelden bij een samenvatting op de voorkant: alleen wat er werkelijk is
 * en bij de inhoud past. Een kaart van voor versie 7 telt als enige beeld,
 * zonder keuze, tot het artikel nieuwe kaarten heeft.
 *
 * @param  int      $post_id Bericht.
 * @param  int      $nr      Volgnummer van het blok.
 * @param  string   $titel   Artikeltitel.
 * @param  string[] $punten  Punten van het blok.
 * @param  array    $attrs   Attributen van het blok.
 * @return array<int, array{variant: string, url: string, breedte: int, hoogte: int}> variant is donker, licht of '' voor een kaart van voor versie 7.
 */
function sfp_page_config_deelkaart_beelden( $post_id, $nr, $titel, $punten, $attrs ) {
    $bewaard = get_post_meta( $post_id, '_sfp_deelbeeld', true );
    $vorige  = sfp_page_config_deelkaart_vorige_kop( $post_id, $attrs, count( $punten ) );
    $nieuw   = sfp_page_config_deelkaart_controle( $titel, $punten );
    $uit     = array();
    foreach ( array( 'donker', 'licht' ) as $variant ) {
        $sleutel = sfp_page_config_deelkaart_sleutel( $nr, $variant );
        $slot    = is_array( $bewaard ) && isset( $bewaard[ $sleutel ] ) ? $bewaard[ $sleutel ] : null;
        if ( ! sfp_page_config_deelkaart_past( $slot, $titel, $punten, $vorige ) || empty( $slot['actueel'] ) ) {
            continue;
        }
        $url = wp_get_attachment_url( (int) $slot['id'] );
        if ( ! $url ) {
            continue;
        }
        $uit[] = array(
            'variant' => $slot['controle'] === $nieuw ? $variant : '',
            'url'     => $url,
            'breedte' => (int) $slot['breedte'],
            'hoogte'  => (int) $slot['hoogte'],
        );
    }
    return $uit;
}

/** Bron bij de release. De domeinen, fontnamen en correcties staan in branding.md. */
function sfp_page_config_deelkaart_bron() {
    static $bron = null;
    if ( null === $bron ) {
        $pad = SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/bron.json';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Leest uitsluitend de meegeleverde lokale JSON-bron.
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

/**
 * Houd bij meertalige sites de taal van de publicatie aan, los van de beheerder.
 *
 * @param int   $post_id Bericht-ID.
 * @param array $merk Gegevens van het huidige merk.
 */
function sfp_page_config_deelkaart_onderregel( $post_id, $merk ) {
    $talen = $merk['talen'] ?? array( sfp_page_config_taal() );
    // De taal van de site, tenzij een vertaalplugin de taal van het bericht kent.
    $taal = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'locale' ) : '';
    if ( '' === $taal ) {
        $taal = sfp_page_config_taal();
    }
    $taal    = strtolower( substr( apply_filters( 'sfp_page_config_deelkaart_taal', $taal, $post_id ), 0, 2 ) );
    $taal    = in_array( $taal, $talen, true ) ? $taal : $talen[0];
    $teksten = sfp_page_config_artikel_teksten();
    return (string) apply_filters( 'sfp_page_config_deelkaart_onderregel', $teksten[ $taal ]['deelkaart_onderregel'], $post_id, $taal );
}

/**
 * Dezelfde kleurvariant voor PNG en HTML. Op een lichte tint hoort het origineel.
 *
 * @param array $merk Gegevens van het huidige merk.
 * @param array $kleuren Kleurrollen van de kaart.
 */
function sfp_page_config_deelkaart_logo( $merk, $kleuren ) {
    $variant = ! empty( $kleuren['licht'] ) ? 'aa' : 'ab';
    if ( $kleuren && 0 === strcasecmp( $kleuren['achter'], $kleuren['secundair'] ) && 0 !== strcasecmp( $kleuren['achter'], $kleuren['wit'] ) ) {
        $variant = 'ac';
    }
    return $merk['logos'][ $variant ] ?? '';
}

/**
 * Verdeel een titel over hooguit twee regels en kies de grootste letter waarbij dat past.
 *
 * De titel komt nooit op drie regels en wordt nooit ingekort: past hij niet,
 * dan wordt alleen de letter kleiner. Bij gelijke lettergrootte gaat een breuk
 * na een leesteken voor, daarna de verdeling met de meest gelijke regels.
 *
 * @param  string[] $woorden Woorden van de titel, in volgorde.
 * @param  callable $breedte function ( string $tekst, float $px ): float, de breedte van een regel.
 * @param  float    $ruimte  Beschikbare breedte.
 * @param  int      $max     Grootste letter in px.
 * @param  int      $min     Kleinste letter in px.
 * @return array{breuk: int, px: int}|null breuk is het aantal woorden op de eerste regel; null als het niet past.
 */
function sfp_page_config_deelkaart_titel_verdeel( array $woorden, callable $breedte, $ruimte, $max = 58, $min = 16 ) {
    $n = count( $woorden );
    if ( ! $n || $ruimte <= 0 ) {
        return null;
    }
    $deel = static fn( $van, $aantal ) => implode( ' ', array_slice( $woorden, $van, $aantal ) );
    $keus = null;
    if ( $breedte( $deel( 0, $n ), $max ) <= $ruimte ) {
        $keus = array(
            'breuk' => $n,
            'px'    => (int) $max,
        );
    } else {
        $opties = array();
        for ( $i = 1; $i < $n; ++$i ) {
            $a  = $breedte( $deel( 0, $i ), $max );
            $b  = $breedte( $deel( $i, $n - $i ), $max );
            $px = (int) min( $max, floor( $max * $ruimte / max( $a, $b, 1 ) ) );
            // Breuk na een zinsteken weegt het zwaarst, dan na een komma of streepje.
            $slot     = $woorden[ $i - 1 ];
            $teken    = preg_match( '/[:?!.;\x{2026}]$/u', $slot ) ? 2 : ( preg_match( '/[,\-\x{2013}\x{2014}]$/u', $slot ) ? 1 : 0 );
            $opties[] = array(
                'breuk'    => $i,
                'px'       => $px,
                'teken'    => $teken,
                'verschil' => abs( $a - $b ),
            );
        }
        if ( ! $opties ) {
            // Eén woord dat breder is dan de regel: alleen de letter wordt kleiner.
            $opties[] = array(
                'breuk'    => $n,
                'px'       => (int) min( $max, floor( $max * $ruimte / max( $breedte( $deel( 0, $n ), $max ), 1 ) ) ),
                'teken'    => 0,
                'verschil' => 0,
            );
        }
        $top = max( array_column( $opties, 'px' ) );
        // Een breuk na een leesteken mag de letter hooguit 15 procent kleiner maken.
        $opties = array_values( array_filter( $opties, static fn( $o ) => $o['px'] >= $top * .85 ) );
        usort( $opties, static fn( $x, $y ) => array( $y['teken'], $x['verschil'], $y['px'] ) <=> array( $x['teken'], $y['verschil'], $x['px'] ) );
        $keus = array(
            'breuk' => $opties[0]['breuk'],
            'px'    => $opties[0]['px'],
        );
    }
    // Nameten op de gekozen grootte: letterbreedtes schalen niet exact mee.
    while ( $keus['px'] >= $min ) {
        $a = $breedte( $deel( 0, $keus['breuk'] ), $keus['px'] );
        $b = $keus['breuk'] < $n ? $breedte( $deel( $keus['breuk'], $n - $keus['breuk'] ), $keus['px'] ) : 0;
        if ( max( $a, $b ) <= $ruimte ) {
            return $keus;
        }
        --$keus['px'];
    }
    return null;
}

/**
 * De titel voor de kaart in HTML: de regels en de lettergrootte, zodat hij
 * ook zonder script op hooguit twee regels staat. Met het lettertype uit het
 * pakket wordt gemeten; zonder (geen FreeType of geen bronpakket) geschat.
 *
 * @param  string $titel Artikeltitel.
 * @param  array  $merk  Merk uit het bronpakket, of leeg.
 * @return array{regels: string[], cqi: float}
 */
function sfp_page_config_deelkaart_titel_html( $titel, $merk ) {
    $woorden = preg_split( '/\s+/u', trim( (string) $titel ), -1, PREG_SPLIT_NO_EMPTY );
    $spatie  = (float) ( $merk['spatie'] ?? 0 );
    $font    = ! empty( $merk['kop'] ) ? SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/' . $merk['kop'] : '';
    if ( '' !== $font && is_readable( $font ) && function_exists( 'imagettfbbox' ) ) {
        require_once __DIR__ . '/deelkaart-tekenen.php';
        $breedte = static fn( $tekst, $px ) => sfp_page_config_dk_regel( mb_strtoupper( $tekst, 'UTF-8' ), $font, .75 * $px, $spatie * $px )['breed'];
        // Het lettertype op de site kan een fractie afwijken van het bestand in het pakket.
        $ruimte = 940 * .96;
    } else {
        // Ruime schatting per teken, voor een onbekend of breed lettertype.
        $per     = $merk && ! $spatie ? .78 : 1.02;
        $breedte = static fn( $tekst, $px ) => $px * ( $per * mb_strlen( $tekst ) + $spatie * substr_count( $tekst, ' ' ) );
        $ruimte  = 940 * .94;
    }
    $keus = $woorden ? sfp_page_config_deelkaart_titel_verdeel( $woorden, $breedte, $ruimte, 57, 2 ) : null;
    if ( ! $keus ) {
        return array(
            'regels' => array( (string) $titel ),
            'cqi'    => 5.25,
        );
    }
    $regels = array( implode( ' ', array_slice( $woorden, 0, $keus['breuk'] ) ) );
    if ( $keus['breuk'] < count( $woorden ) ) {
        $regels[] = implode( ' ', array_slice( $woorden, $keus['breuk'] ) );
    }
    return array(
        'regels' => $regels,
        'cqi'    => round( $keus['px'] / 10.8, 3 ),
    );
}

/**
 * De achtergrond per variant van de vierkante kaart, uit de kleurrollen van de site.
 * Donker is het primair. Licht is Tint 1; een site zonder Tint 1 gebruikt het secundair.
 *
 * @return array<string, string> variant => hex; leeg als de kleurrollen niet bekend zijn.
 */
function sfp_page_config_deelkaart_varianten() {
    $basis = sfp_page_config_deelbeeld_kleuren();
    if ( ! $basis ) {
        return array();
    }
    $slots = (array) apply_filters( 'sfp_page_config_deelbeeld_slots', function_exists( 'sfp_page_config_kleurrollen_slots' ) ? (array) sfp_page_config_kleurrollen_slots() : array() );
    $tint  = isset( $slots['tint-1'] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots['tint-1'] ) : '';
    $uit   = array( 'donker' => $basis['primair'] );
    $licht = '' !== $tint ? $tint : $basis['secundair'];
    if ( 0 !== strcasecmp( $licht, $basis['primair'] ) ) {
        $uit['licht'] = $licht;
    }
    return $uit;
}

/**
 * Met welke variant het deelvenster opent: donker, of licht op een site
 * zonder Tint 1 (daar is de lichte variant de merkkleur).
 *
 * @return string
 */
function sfp_page_config_deelkaart_standaard() {
    $slots = (array) apply_filters( 'sfp_page_config_deelbeeld_slots', function_exists( 'sfp_page_config_kleurrollen_slots' ) ? (array) sfp_page_config_kleurrollen_slots() : array() );
    $tint  = isset( $slots['tint-1'] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots['tint-1'] ) : '';
    return '' === $tint && isset( sfp_page_config_deelkaart_varianten()['licht'] ) ? 'licht' : 'donker';
}

/**
 * De kleuren van een variant, in dezelfde vorm als sfp_page_config_deelbeeld_kleuren().
 *
 * @param  string $variant donker of licht.
 * @return array|null
 */
function sfp_page_config_deelkaart_kleuren( $variant ) {
    $basis     = sfp_page_config_deelbeeld_kleuren();
    $varianten = sfp_page_config_deelkaart_varianten();
    if ( ! $basis || ! isset( $varianten[ $variant ] ) ) {
        return null;
    }
    $schema = sfp_page_config_deelbeeld_schema( $basis, $varianten[ $variant ] );
    // Een zwart grondvlak kan niet donkerder. Geef alleen dan de golf een lichte tint.
    if ( ! $schema['licht'] && $schema['achter'] === $schema['baan'] ) {
        $rgb            = str_split( substr( $schema['achter'], 1 ), 2 );
        $schema['baan'] = vsprintf( '#%02x%02x%02x', array_map( static fn( $v ) => (int) round( hexdec( $v ) * .92 + 255 * .08 ), $rgb ) );
    }
    return array_merge( $basis, $schema );
}

/**
 * De sleutel van een variant in _sfp_deelbeeld. Donker staat op de sleutel van voor de varianten.
 *
 * @param int    $nr Volgnummer van de samenvatting.
 * @param string $variant Kleurvariant.
 */
function sfp_page_config_deelkaart_sleutel( $nr, $variant ) {
    return 'samenvatting-' . (int) $nr . ( 'licht' === $variant ? '-licht' : '' );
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

/**
 * Volg de kleurrol in Astra. Bij een lichte achtergrond is de primaire lijn beter zichtbaar.
 *
 * @param array $kleuren Kleurrollen van de kaart.
 */
function sfp_page_config_deelkaart_lijn( $kleuren ) {
    $slots = (array) apply_filters( 'sfp_page_config_deelbeeld_slots', sfp_page_config_kleurrollen_slots() );
    $tint  = isset( $slots['tint-1'] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots['tint-1'] ) : '';
    return ! empty( $kleuren['licht'] ) || ! $tint ? $kleuren['accent'] : $tint;
}

/**
 * Alleen de vierkante kaart gebruikt de vaste H1, originele merkbestanden en de tint van de lijn.
 *
 * @param int   $post_id Bericht-ID.
 * @param array $kleuren Kleurrollen van de kaart.
 */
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

/**
 * Terugval bij een ontbrekend beeld. De naam blijft bij het juiste auteursportret.
 *
 * @param int   $post_id Bericht-ID.
 * @param array $merk Gegevens van het huidige merk.
 * @param array $kleuren Kleurrollen van de kaart.
 */
function sfp_page_config_deelkaart_vierkante_voet( $post_id, $merk, $kleuren ) {
    $auteur     = (int) get_post_field( 'post_author', $post_id );
    $naam       = $auteur ? get_the_author_meta( 'display_name', $auteur ) : get_bloginfo( 'name' );
    $foto       = $auteur ? get_avatar( $auteur, 96, '', '', array( 'loading' => 'lazy' ) ) : '';
    $logo       = sfp_page_config_deelkaart_logo( $merk, $kleuren );
    $logohoogte = 88;
    if ( $logo ) {
        $maat = wp_getimagesize( SFP_PAGE_CONFIG_DIR . 'assets/deelkaart/' . $logo );
        if ( $maat ) {
            $logohoogte = sfp_page_config_deelkaart_logohoogte( (int) $maat[0], (int) $maat[1] );
        }
    }
    $voet  = '<span class="sfp-deelkaart__voet" style="--sfp-dk-logohoogte:' . (int) round( $logohoogte ) . '"><span class="sfp-deelkaart__foto">' . $foto . '</span>';
    $voet .= '<span class="sfp-deelkaart__auteur"><b>' . esc_html( $naam ) . '</b>' . esc_html( sfp_page_config_deelkaart_onderregel( $post_id, $merk ) ) . '</span>';
    if ( $logo ) {
        $voet .= '<img class="sfp-deelkaart__logo" src="' . esc_url( SFP_PAGE_CONFIG_URL . 'assets/deelkaart/' . $logo ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" loading="lazy">';
    }
    return $voet . '</span>';
}
