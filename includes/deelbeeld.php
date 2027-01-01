<?php
/**
 * SFP Page Config - Deelbeelden bij een artikel
 *
 * Bij het opslaan van een bericht maakt de server van elk blok Inzicht en
 * Samenvatting een afbeelding in de huisstijl van de site en zet die in de
 * mediabibliotheek, gekoppeld aan het bericht:
 *
 *   Inzicht        1200 x 627 (LinkedIn), ook het deelbeeld (og:image) van
 *                  het artikel als de redacteur geen eigen beeld koos
 *   Samenvatting   1080 x 1080
 *
 * Kleuren: de hexwaarden uit het Astra-palet van de site, via de rollen van
 * het snippet "Kleuren: rollen van het palet". Fonts: de families die in
 * Astra staan voor Inzicht. De samenvatting gebruikt de merkbron uit het pakket.
 * Voor Inzicht haalt de plugin het TTF-bestand één keer op bij Google Fonts
 * en bewaart het in uploads/sfp-deelbeeld/fonts. Er staat geen kleur en geen
 * fontnaam in dit bestand.
 *
 * Kan de server geen beeld maken (geen GD of FreeType, font niet op te
 * halen, kleurrollen onbekend), dan toont het blok dezelfde kaart in HTML
 * en blijft de reden staan in de stand (GET /sfp/v1/artikel/instellingen).
 *
 * Een beeld houdt zijn plek in de mediabibliotheek; verandert de tekst, dan
 * vervangt de plugin het bestand. Verdwijnt een blok, dan blijft het beeld
 * staan: de plugin verwijdert niets uit de mediabibliotheek.
 *
 * Terugdraaien: dit bestand uit de lijst in sfp-page-config.php halen. De
 * blokken tonen dan de kaart in HTML; gemaakte beelden blijven staan.
 *
 * @package SFP_Page_Config
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Versie van het inzicht. Ophogen laat inzichten opnieuw maken bij de
 * eerstvolgende keer opslaan.
 */
define( 'SFP_PAGE_CONFIG_DEELBEELD_ONTWERP', 6 );
require_once __DIR__ . '/deelkaart.php';

/*
 * Wat de server kan
 */

/**
 * Kan deze server tekenen? GD met FreeType en JPEG.
 *
 * @return bool
 */
function sfp_page_config_deelbeeld_kan() {
    return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagettftext' ) && function_exists( 'imagettfbbox' ) && function_exists( 'imagejpeg' );
}

/**
 * De werkmap in uploads, met een submap. Maakt de map als hij ontbreekt.
 *
 * @param  string $sub Submap (fonts of portret), of '' voor de werkmap zelf.
 * @return string      Pad met afsluitende slash, of '' als de map niet te maken is.
 */
function sfp_page_config_deelbeeld_map( $sub = '' ) {
    $uploads = wp_upload_dir( null, false );
    if ( ! empty( $uploads['error'] ) ) {
        return '';
    }
    $map = trailingslashit( $uploads['basedir'] ) . 'sfp-deelbeeld/' . ( '' !== $sub ? $sub . '/' : '' );
    if ( ! is_dir( $map ) && ! wp_mkdir_p( $map ) ) {
        return '';
    }
    return $map;
}

/**
 * Onthoud de laatste reden waarom een beeld niet gemaakt kon worden.
 *
 * @param  string|null $reden Reden om te bewaren, '' om te wissen, null om te lezen.
 * @return string
 */
function sfp_page_config_deelbeeld_fout( $reden = null ) {
    if ( null === $reden ) {
        $bewaard = get_option( 'sfp_deelbeeld_fout', array() );
        return is_array( $bewaard ) && ! empty( $bewaard['reden'] ) ? $bewaard['reden'] . ' (' . wp_date( 'Y-m-d H:i', (int) $bewaard['tijd'] ) . ')' : '';
    }
    if ( '' === $reden ) {
        delete_option( 'sfp_deelbeeld_fout' );
        return '';
    }
    update_option(
        'sfp_deelbeeld_fout',
        array(
            'reden' => $reden,
            'tijd'  => time(),
        ),
        false
    );
    return $reden;
}

/*
 * Fonts
 */

/**
 * De eerste familienaam uit een Astra-fontwaarde ("'Naam', sans-serif").
 *
 * @param  string $waarde Waarde uit Astra.
 * @return string         Familienaam, of '' bij inherit of een lege waarde.
 */
function sfp_page_config_deelbeeld_familie( $waarde ) {
    $eerste = trim( (string) strtok( (string) $waarde, ',' ) );
    $eerste = trim( $eerste, " '\"" );
    if ( '' === $eerste || 0 === strcasecmp( $eerste, 'inherit' ) || ! preg_match( '/^[A-Za-z0-9 ]+$/', $eerste ) ) {
        return '';
    }
    return $eerste;
}

/**
 * Pad van het TTF-bestand van een familie op een gewicht. Staat het er
 * nog niet en mag er opgehaald worden, dan haalt de plugin het één keer
 * op bij Google Fonts.
 *
 * @param  string $familie Familienaam.
 * @param  int    $gewicht Gewicht (400, 700, 900).
 * @param  bool   $ophalen Of de plugin het bestand ophalen mag.
 * @return string          Pad, of '' als het bestand er niet is.
 */
function sfp_page_config_deelbeeld_font( $familie, $gewicht, $ophalen = false ) {
    $map = sfp_page_config_deelbeeld_map( 'fonts' );
    if ( '' === $familie || '' === $map ) {
        return '';
    }
    $pad = $map . sanitize_title( $familie ) . '-' . (int) $gewicht . '.ttf';
    if ( is_readable( $pad ) && filesize( $pad ) > 1000 ) {
        return $pad;
    }
    if ( ! $ophalen ) {
        return '';
    }
    // Na een mislukte poging een uur wachten, zodat opslaan niet traag blijft.
    $rem = 'sfp_deelbeeld_font_' . md5( $pad );
    if ( get_transient( $rem ) ) {
        return '';
    }
    $ttf = sfp_page_config_deelbeeld_font_ophalen( $familie, (int) $gewicht );
    if ( '' === $ttf ) {
        set_transient( $rem, 1, HOUR_IN_SECONDS );
        return '';
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- eigen werkmap in uploads.
    if ( false === file_put_contents( $pad, $ttf ) ) {
        return '';
    }
    return $pad;
}

/**
 * Haal een TTF op bij Google Fonts. Een oude browser in de user-agent
 * laat Google TTF leveren in plaats van WOFF2; GD leest alleen TTF.
 *
 * @param  string $familie Familienaam.
 * @param  int    $gewicht Gewicht.
 * @return string          De inhoud van het bestand, of ''.
 */
function sfp_page_config_deelbeeld_font_ophalen( $familie, $gewicht ) {
    $args = array(
        'timeout'    => 15,
        'user-agent' => 'Mozilla/4.0',
    );
    // Eerst het gevraagde gewicht; kent de familie maar één gewicht (een
    // displayfont), dan de familie zonder gewicht.
    $pogingen = array(
        'https://fonts.googleapis.com/css2?family=' . rawurlencode( $familie ) . ':wght@' . $gewicht,
        'https://fonts.googleapis.com/css2?family=' . rawurlencode( $familie ),
    );
    foreach ( $pogingen as $url ) {
        $css = wp_remote_get( $url, $args );
        if ( is_wp_error( $css ) || 200 !== (int) wp_remote_retrieve_response_code( $css ) ) {
            continue;
        }
        if ( ! preg_match( '#url\((https://fonts\.gstatic\.com/[^)\s]+\.ttf)\)#', wp_remote_retrieve_body( $css ), $m ) ) {
            continue;
        }
        $ttf = wp_remote_get( $m[1], array( 'timeout' => 20 ) );
        if ( is_wp_error( $ttf ) || 200 !== (int) wp_remote_retrieve_response_code( $ttf ) ) {
            continue;
        }
        $inhoud = wp_remote_retrieve_body( $ttf );
        // Een TrueType- of OpenType-bestand begint met een van deze vier tekens.
        $kop = substr( $inhoud, 0, 4 );
        if ( strlen( $inhoud ) > 1000 && in_array( $kop, array( "\x00\x01\x00\x00", 'true', 'OTTO' ), true ) ) {
            return $inhoud;
        }
    }
    return '';
}

/**
 * De drie fonts van een deelbeeld: kop, tekst en vette tekst.
 *
 * @param  bool $ophalen Of de plugin ontbrekende bestanden ophalen mag.
 * @return array{kop: string, tekst: string, vet: string}|null Null als er een ontbreekt.
 */
function sfp_page_config_deelbeeld_fonts( $ophalen = false ) {
    $kop_fam  = sfp_page_config_deelbeeld_familie( sfp_page_config_astra_option( 'headings-font-family' ) );
    $body_fam = sfp_page_config_deelbeeld_familie( sfp_page_config_astra_option( 'body-font-family' ) );
    if ( '' === $kop_fam ) {
        $kop_fam = $body_fam;
    }
    $gewicht = (int) sfp_page_config_astra_option( 'headings-font-weight' );
    if ( $gewicht < 100 || $gewicht > 900 ) {
        $gewicht = 900;
    }
    $fonts = array(
        'kop'   => sfp_page_config_deelbeeld_font( $kop_fam, $gewicht, $ophalen ),
        'tekst' => sfp_page_config_deelbeeld_font( $body_fam, 400, $ophalen ),
        'vet'   => sfp_page_config_deelbeeld_font( $body_fam, 700, $ophalen ),
    );
    return in_array( '', $fonts, true ) ? null : $fonts;
}

/*
 * Kleuren
 */

/**
 * De hexwaarde van een Astra-paletslot.
 *
 * @param  int $slot Slot 0 tot en met 8.
 * @return string    Hex met #, of ''.
 */
function sfp_page_config_deelbeeld_slot_hex( $slot ) {
    $palet = function_exists( 'astra_get_option' ) ? astra_get_option( 'global-color-palette' ) : null;
    if ( ! is_array( $palet ) || empty( $palet['palette'] ) ) {
        $settings = get_option( 'astra-settings', array() );
        $palet    = is_array( $settings ) && isset( $settings['global-color-palette'] ) ? $settings['global-color-palette'] : array();
    }
    $kleur = isset( $palet['palette'][ $slot ] ) ? (string) $palet['palette'][ $slot ] : '';
    return preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $kleur ) ? $kleur : '';
}

/**
 * De kleuren van een deelbeeld: primair, secundair en wit, als hex.
 *
 * De rollen komen uit het snippet "Kleuren: rollen van het palet". Zonder
 * dat snippet is niet bekend welk slot de secundaire kleur draagt en maakt
 * de plugin geen beeld.
 *
 * @return array{primair: string, secundair: string, wit: string}|null
 */
function sfp_page_config_deelbeeld_kleuren() {
    $slots = function_exists( 'sfp_page_config_kleurrollen_slots' ) ? (array) sfp_page_config_kleurrollen_slots() : array();
    /**
     * De paletslots per rol voor het deelbeeld. Voor sites zonder het
     * rollensnippet.
     *
     * @param array<string, int> $slots rol => slot.
     */
    $slots   = (array) apply_filters( 'sfp_page_config_deelbeeld_slots', $slots );
    $kleuren = array();
    foreach ( array( 'primair', 'secundair', 'wit' ) as $rol ) {
        $hex = isset( $slots[ $rol ] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots[ $rol ] ) : '';
        if ( '' === $hex ) {
            return null;
        }
        $kleuren[ $rol ] = $hex;
    }
    // 3.61.0: de rol Achtergrond deelbeeld, zonder slot het primair.
    $achter = isset( $slots['deelbeeld'] ) ? sfp_page_config_deelbeeld_slot_hex( (int) $slots['deelbeeld'] ) : '';
    return array_merge( $kleuren, sfp_page_config_deelbeeld_schema( $kleuren, '' !== $achter ? $achter : $kleuren['primair'] ) );
}

/**
 * Hoe het deelbeeld kleurt bij een achtergrond (3.61.0).
 *
 * Op een donkere achtergrond: tekst en cijfers wit, accent en cirkelrand in
 * het secundair, de schuine baan 12% donkerder. Op een lichte achtergrond:
 * tekst, cijfers, accent en rand in het primair, de baan 30% lichter.
 *
 * @param  array  $kleuren primair, secundair, wit.
 * @param  string $achter  Achtergrond als hex.
 * @return array{achter: string, voor: string, accent: string, baan: string, licht: bool}
 */
function sfp_page_config_deelbeeld_schema( array $kleuren, $achter ) {
    $hex = ltrim( (string) $achter, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb   = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
    $lin   = array_map(
        static function ( $v ) {
            $v = $v / 255;
            return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
        },
        $rgb
    );
    $licht = ( 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2] ) > 0.4;
    $baan  = vsprintf(
        '#%02x%02x%02x',
        array_map(
            static function ( $v ) use ( $licht ) {
                return (int) round( $licht ? $v + ( 255 - $v ) * 0.30 : $v * 0.88 );
            },
            $rgb
        )
    );
    return array(
        'achter' => '#' . strtolower( $hex ),
        'voor'   => $licht ? $kleuren['primair'] : $kleuren['wit'],
        'accent' => $licht ? $kleuren['primair'] : $kleuren['secundair'],
        'baan'   => $baan,
        'licht'  => $licht,
    );
}

/**
 * De kleuren van de deelkaart in HTML als CSS-variabelen, gelijk aan het beeld.
 *
 * @param array|null $k Kleuren van de deelkaart.
 * @return string Inhoud voor een style-attribuut, of leeg.
 */
function sfp_page_config_deelkaart_stijl( $k = null ) {
    $k = $k ?? sfp_page_config_deelbeeld_kleuren();
    if ( null === $k ) {
        return '';
    }
    return '--sfp-dk-achter:' . $k['achter'] . ';--sfp-dk-voor:' . $k['voor'] . ';--sfp-dk-accent:' . $k['accent'] . ';--sfp-dk-baan:' . $k['baan'];
}

/*
 * Portret
 */

/**
 * De foto van de auteur als lokaal bestand. Een maand bewaard.
 *
 * @param  int  $user_id Auteur.
 * @param  bool $ophalen Of de plugin de foto ophalen mag.
 * @return string        Pad, of '' zonder foto.
 */
function sfp_page_config_deelbeeld_portret( $user_id, $ophalen = false ) {
    $url = get_avatar_url(
        $user_id,
        array(
            'size'    => 192,
            'default' => '404',
        )
    );
    $map = sfp_page_config_deelbeeld_map( 'portret' );
    if ( ! $url || '' === $map ) {
        return '';
    }
    $pad = $map . (int) $user_id . '-' . substr( md5( $url ), 0, 10 ) . '.img';
    if ( is_readable( $pad ) && filesize( $pad ) > 500 && filemtime( $pad ) > time() - MONTH_IN_SECONDS ) {
        return $pad;
    }
    if ( ! $ophalen ) {
        return is_readable( $pad ) ? $pad : '';
    }
    $antwoord = wp_remote_get( $url, array( 'timeout' => 10 ) );
    if ( is_wp_error( $antwoord ) || 200 !== (int) wp_remote_retrieve_response_code( $antwoord ) ) {
        return is_readable( $pad ) ? $pad : '';
    }
    $inhoud = wp_remote_retrieve_body( $antwoord );
    // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- een onleesbaar beeld is geen fout.
    if ( strlen( $inhoud ) < 500 || ! @getimagesizefromstring( $inhoud ) ) {
        return '';
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- eigen werkmap in uploads.
    return false === file_put_contents( $pad, $inhoud ) ? '' : $pad;
}

/*
 * De blokken van een bericht
 */

/**
 * Controlewaarde van een tekst: gelijk bij het opslaan en bij het tonen,
 * zodat een blok alleen het beeld krijgt dat bij zijn eigen tekst hoort.
 *
 * @param  string $tekst Kale tekst.
 * @return string
 */
function sfp_page_config_deelbeeld_controle( $tekst ) {
    $tekst = html_entity_decode( (string) $tekst, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    return md5( trim( preg_replace( '/\s+/u', ' ', $tekst ) ) );
}

/**
 * De punten van een samenvatting uit de HTML van de lijst.
 *
 * @param  string $html HTML met li-elementen.
 * @return string[]
 */
function sfp_page_config_deelbeeld_punten( $html ) {
    preg_match_all( '#<li[^>]*>(.*?)</li>#s', (string) $html, $m );
    return array_values( array_filter( array_map( 'wp_strip_all_tags', $m[1] ), 'strlen' ) );
}

/**
 * Zoek de blokken Inzicht en Samenvatting in een bericht, in de volgorde
 * waarin ze getoond worden. De nummering is gelijk aan die van
 * sfp_page_config_blok_volgnummer() bij het tonen.
 *
 * @param  WP_Post $post Bericht.
 * @return array<string, array> sleutel (inzicht-1, samenvatting-1) => gegevens.
 */
function sfp_page_config_deelbeeld_slots( $post ) {
    $slots  = array();
    $teller = array(
        'inzicht'      => 0,
        'samenvatting' => 0,
    );
    $loop   = function ( array $blokken ) use ( &$loop, &$slots, &$teller, $post ) {
        foreach ( $blokken as $blok ) {
            $naam  = isset( $blok['blockName'] ) ? (string) $blok['blockName'] : '';
            $attrs = isset( $blok['attrs'] ) && is_array( $blok['attrs'] ) ? $blok['attrs'] : array();
            if ( 'sfp/inzicht' === $naam ) {
                $tekst = sfp_page_config_inzicht_kses( sfp_page_config_blok_attr( $attrs, 'tekst' ) );
                if ( '' !== $tekst ) {
                    $label = sfp_page_config_blok_attr( $attrs, 'label' );
                    $kaal  = wp_strip_all_tags( $tekst );
                    $slots[ 'inzicht-' . ( ++$teller['inzicht'] ) ] = array(
                        'soort'    => 'inzicht',
                        'label'    => '' !== $label ? $label : sfp_page_config_artikel_tekst( 'inzicht' ),
                        // Het accentwoord staat tussen sterretjes voor de tekenfunctie.
                        'tekst'    => html_entity_decode( wp_strip_all_tags( preg_replace( '#<em>(.*?)</em>#s', '*$1*', str_replace( '*', '', $tekst ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
                        'alt'      => html_entity_decode( $kaal, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
                        'controle' => sfp_page_config_deelbeeld_controle( $kaal ),
                    );
                }
            } elseif ( 'sfp/samenvatting' === $naam ) {
                $nr     = ++$teller['samenvatting'];
                $punten = sfp_page_config_deelbeeld_punten( serialize_blocks( isset( $blok['innerBlocks'] ) ? $blok['innerBlocks'] : array() ) );
                if ( $punten ) {
                    $titel = sfp_page_config_deelkaart_titel( $post );
                    // Eén kaart per achtergrond; de bezoeker kiest in het deelvenster.
                    $varianten = array_keys( sfp_page_config_deelkaart_varianten() );
                    foreach ( $varianten ? $varianten : array( 'donker' ) as $variant ) {
                        $slots[ sfp_page_config_deelkaart_sleutel( $nr, $variant ) ] = array(
                            'soort'      => 'samenvatting',
                            'variant'    => $variant,
                            'label'      => '',
                            'titel'      => $titel,
                            'punten'     => array_map( static fn( $p ) => html_entity_decode( $p, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $punten ),
                            'alt'        => $titel,
                            'controle'   => sfp_page_config_deelkaart_controle( $titel, $punten ),
                            // Alleen om een kaart van voor versie 7 te herkennen; telt niet mee in het beeld.
                            'vorige'     => sfp_page_config_deelkaart_vorige_kop( $post, $attrs, count( $punten ) ),
                            'punten_ruw' => $punten,
                        );
                    }
                }
                continue; // De lijst in een samenvatting bevat geen andere deelblokken.
            }
            if ( ! empty( $blok['innerBlocks'] ) ) {
                $loop( $blok['innerBlocks'] );
            }
        }
    };
    $loop( parse_blocks( $post->post_content ) );
    return $slots;
}

/*
 * Maken
 */

/**
 * Maak of ververs de deelbeelden van een bericht.
 *
 * @param  int  $post_id Bericht.
 * @param  bool $forceer Ook opnieuw maken als de tekst niet veranderd is.
 * @param  bool $herbouw Alleen de bestaande vierkante kaarten, als één opdracht.
 * @return array|WP_Error Verslag per slot of een geweigerde herbouw.
 */
function sfp_page_config_deelbeeld_maak( $post_id, $forceer = false, $herbouw = false ) {
    $post    = get_post( $post_id );
    $verslag = array(
        'gemaakt'     => array(),
        'ongewijzigd' => array(),
        'mislukt'     => array(),
        'reden'       => '',
    );
    if ( ! $post ) {
        $verslag['reden'] = 'Bericht niet gevonden.';
        return $verslag;
    }
    $slots   = sfp_page_config_deelbeeld_slots( $post );
    $bewaard = get_post_meta( $post_id, '_sfp_deelbeeld', true );
    $bewaard = is_array( $bewaard ) ? $bewaard : array();
    if ( $herbouw ) {
        if ( 'publish' !== $post->post_status ) {
            return new WP_Error( 'sfp_kaart_status', 'Herbouw is alleen mogelijk voor een gepubliceerd artikel.', array( 'status' => 409 ) );
        }
        $slots = array_filter( $slots, static fn( $slot ) => 'samenvatting' === $slot['soort'] );
        if ( ! $slots ) {
            return $verslag;
        }
    } elseif ( ! $slots && ! $bewaard ) {
        return $verslag;
    }

    // Slots waarvan het blok weg is: het beeld blijft staan, maar hoort bij geen blok meer.
    foreach ( $bewaard as $sleutel => $slot ) {
        if ( ! $herbouw && ! isset( $slots[ $sleutel ] ) ) {
            $bewaard[ $sleutel ]['actueel'] = false;
        }
    }

    $soorten       = array_column( $slots, 'soort' );
    $inzicht_nodig = in_array( 'inzicht', $soorten, true );
    $kan           = $slots ? sfp_page_config_deelbeeld_voorwaarden( $inzicht_nodig ) : array( 'reden' => '' );
    // Per achtergrond de kleuren en de merkbestanden van de vierkante kaart.
    $vierkant = array();
    if ( ! empty( $kan['kleuren'] ) && in_array( 'samenvatting', $soorten, true ) ) {
        foreach ( array_keys( sfp_page_config_deelkaart_varianten() ) as $variant ) {
            $kleuren = sfp_page_config_deelkaart_kleuren( $variant );
            $opmaak  = $kleuren ? sfp_page_config_deelkaart_opmaak( $post_id, $kleuren ) : null;
            if ( $opmaak ) {
                $vierkant[ $variant ] = array_merge( $kleuren, $opmaak );
            }
        }
    }
    if ( $herbouw && ( '' !== $kan['reden'] || ! isset( $vierkant['licht'], $vierkant['donker'] ) ) ) {
        return new WP_Error( 'sfp_kaart_bron', 'Beide varianten en hun merkbestanden zijn nodig.', array( 'status' => 409 ) );
    }
    if ( '' !== $kan['reden'] && ! $vierkant ) {
        foreach ( $slots as $sleutel => $slot ) {
            // Het oude beeld past niet meer bij een gewijzigde tekst.
            if ( isset( $bewaard[ $sleutel ] ) && ! sfp_page_config_deelbeeld_past( $bewaard[ $sleutel ], $slot ) ) {
                $bewaard[ $sleutel ]['actueel'] = false;
            }
            $verslag['mislukt'][] = $sleutel;
        }
        $verslag['reden'] = sfp_page_config_deelbeeld_fout( $kan['reden'] );
        update_post_meta( $post_id, '_sfp_deelbeeld', $bewaard );
        return $verslag;
    }

    require_once SFP_PAGE_CONFIG_DIR . 'includes/deelbeeld-tekenen.php';

    $auteur  = (int) $post->post_author;
    $portret = $slots ? sfp_page_config_deelbeeld_portret( $auteur, ! $herbouw ) : '';
    if ( $herbouw && ( ! $portret || ! wp_getimagesize( $portret ) ) ) {
        return new WP_Error( 'sfp_kaart_portret', 'Controleer eerst het lokale auteursportret.', array( 'status' => 409 ) );
    }
    $plan  = array();
    $basis = $slots ? array_merge(
        $kan['kleuren'],
        array(
            'fonts'   => $kan['fonts'],
            'naam'    => get_the_author_meta( 'display_name', $auteur ),
            'domein'  => preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
            'portret' => $portret,
        )
    ) : array();

    foreach ( $slots as $sleutel => $slot ) {
        $samenvatting = 'samenvatting' === $slot['soort'];
        // Lukt een nieuwe kaart niet, dan blijft de bestaande staan zolang ze bij de inhoud past.
        $past = isset( $bewaard[ $sleutel ] ) && $samenvatting && sfp_page_config_deelbeeld_past( $bewaard[ $sleutel ], $slot );
        unset( $slot['vorige'], $slot['punten_ruw'] );
        $gegevens = array_merge( $basis, $slot );
        $ontwerp  = SFP_PAGE_CONFIG_DEELBEELD_ONTWERP;
        if ( $samenvatting ) {
            $ontwerp = SFP_PAGE_CONFIG_SAMENVATTING_ONTWERP;
            if ( isset( $vierkant[ $slot['variant'] ] ) ) {
                $gegevens = array_merge( $gegevens, $vierkant[ $slot['variant'] ] );
            }
        }
        $hash    = md5( wp_json_encode( array( $ontwerp, $gegevens, '' !== $portret ? filemtime( $portret ) : 0 ) ) );
        $oud     = isset( $bewaard[ $sleutel ] ) ? $bewaard[ $sleutel ] : array();
        $bestaat = ! empty( $oud['id'] ) && 'attachment' === get_post_type( (int) $oud['id'] ) && is_readable( (string) get_attached_file( (int) $oud['id'] ) );

        if ( $herbouw ) {
            $id = (int) ( $oud['id'] ?? 0 );
            if ( ! $bestaat || ! $past || empty( $oud['actueel'] ) || ! current_user_can( 'edit_post', $id )
                || (int) get_post_field( 'post_parent', $id ) !== $post_id || get_post_meta( $id, '_sfp_deelbeeld_van', true ) !== $post_id . ':' . $sleutel ) {
                return new WP_Error( 'sfp_kaart_slot', 'Controleer de bron, rechten en bijlage van ' . $sleutel . '.', array( 'status' => 409 ) );
            }
            if ( isset( $oud['hash'] ) && $oud['hash'] === $hash ) {
                $verslag['ongewijzigd'][] = $sleutel;
            } else {
                $plan[ $sleutel ] = compact( 'hash', 'gegevens' );
            }
            continue;
        }

        // Een ontbrekende bron voor één formaat blokkeert het andere formaat niet.
        if ( ( $samenvatting && ! isset( $vierkant[ $slot['variant'] ] ) ) || ( ! $samenvatting && ! $kan['fonts'] ) ) {
            $verslag['reden']     = $samenvatting ? 'Het merk of het bronpakket van de samenvatting ontbreekt.' : $kan['reden'];
            $verslag['mislukt'][] = $sleutel;
            if ( $oud ) {
                $bewaard[ $sleutel ]['actueel'] = $past && ! empty( $oud['actueel'] );
            }
            continue;
        }
        if ( ! $forceer && $bestaat && isset( $oud['hash'] ) && $oud['hash'] === $hash ) {
            $bewaard[ $sleutel ]['actueel'] = true;
            $verslag['ongewijzigd'][]       = $sleutel;
            continue;
        }

        $id = sfp_page_config_deelbeeld_schrijf( $post, $sleutel, $gegevens, $hash, $bestaat ? (int) $oud['id'] : 0 );
        if ( ! $id ) {
            if ( $oud ) {
                $bewaard[ $sleutel ]['actueel'] = $past && ! empty( $oud['actueel'] );
            }
            $verslag['mislukt'][] = $sleutel;
            continue;
        }
        $inzicht              = 'inzicht' === $slot['soort'];
        $bewaard[ $sleutel ]  = array(
            'id'       => $id,
            'hash'     => $hash,
            'controle' => $slot['controle'],
            'breedte'  => $inzicht ? 1200 : 1080,
            'hoogte'   => $inzicht ? 627 : 1080,
            'klein'    => is_file( sfp_page_config_deelbeeld_klein_pad( (string) get_attached_file( $id ) ) ),
            'actueel'  => true,
        );
        $verslag['gemaakt'][] = $sleutel;
    }

    if ( $herbouw ) {
        $gelukt = sfp_page_config_deelbeeld_herbouw( $post, $bewaard, $plan );
        if ( is_wp_error( $gelukt ) ) {
            return $gelukt;
        }
        $verslag['gemaakt'] = array_keys( $plan );
        return $verslag;
    }
    if ( $verslag['mislukt'] ) {
        $verslag['reden'] = sfp_page_config_deelbeeld_fout( $verslag['reden'] ? $verslag['reden'] : 'Het deelbeeld past niet, een beeldbron ontbreekt of het bestand kon niet worden geschreven.' );
    } elseif ( $verslag['gemaakt'] ) {
        sfp_page_config_deelbeeld_fout( '' );
    }
    update_post_meta( $post_id, '_sfp_deelbeeld', $bewaard );
    return $verslag;
}

/**
 * Maak eerst alle nieuwe JPG's naast de oude. Wissel daarna uitsluitend de
 * paden, afgeleide metadata en controles van de bestaande vierkante media.
 * Elke stap vergelijkt ook de oude waarde, inclusief bij het terugzetten.
 *
 * @param WP_Post $post Bericht met de samenvattingen.
 * @param array   $oud Bestaande verwijzingen van het bericht.
 * @param array   $plan Te vernieuwen vierkante kaarten.
 * @return true|WP_Error
 * @throws RuntimeException Alleen intern om alle eerdere stappen terug te draaien.
 */
function sfp_page_config_deelbeeld_herbouw( $post, array $oud, array $plan ) {
    if ( ! $plan ) {
        return true;
    }
    global $wpdb;
    $nieuw       = $oud;
    $bestanden   = array();
    $wijzigingen = array();
    $gedaan      = array();
    $uploads     = wp_upload_dir( null, false );
    $basis       = empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;
    try {
        foreach ( $plan as $sleutel => $kaart ) {
            $id   = (int) $oud[ $sleutel ]['id'];
            $pad  = (string) get_attached_file( $id, true );
            $map  = realpath( dirname( $pad ) );
            $rel  = get_post_meta( $id, '_wp_attached_file', true );
            $meta = get_post_meta( $id, '_wp_attachment_metadata', true );
            if ( ! $basis || ! $map || ! str_starts_with( trailingslashit( $map ), trailingslashit( $basis ) )
                || realpath( $pad ) !== trailingslashit( $map ) . basename( $pad ) || realpath( $pad ) !== trailingslashit( $basis ) . $rel
                || is_link( $pad ) || ! str_starts_with( basename( $pad ), 'deelbeeld-' ) || ! str_ends_with( $pad, '.jpg' )
                || ! $rel || _wp_relative_upload_path( $pad ) !== $rel || ( $meta['file'] ?? '' ) !== $rel
                || ! empty( $meta['sizes'] ) || 1080 !== (int) ( $meta['width'] ?? 0 ) || 1080 !== (int) ( $meta['height'] ?? 0 ) ) {
                throw new RuntimeException();
            }
            $beeld = sfp_page_config_deelbeeld_teken( $kaart['gegevens'] );
            if ( ! $beeld ) {
                throw new RuntimeException();
            }
            $slug = '' !== $post->post_name ? $post->post_name : 'artikel-' . $post->ID;
            $naam = wp_unique_filename( $map, 'deelbeeld-' . $slug . '-' . $sleutel . '-' . substr( $kaart['hash'], 0, 8 ) . '.jpg' );
            if ( basename( $naam ) !== $naam || ! str_ends_with( $naam, '.jpg' ) ) {
                throw new RuntimeException();
            }
            $doel = trailingslashit( $map ) . $naam;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusief aanmaken naast het eigen JPG, nooit overschrijven.
            $bestand = fopen( $doel, 'xb' );
            if ( ! $bestand ) {
                throw new RuntimeException();
            }
            $bestanden[] = $doel;
            try {
                imageinterlace( $beeld, true );
                $gelukt = imagejpeg( $beeld, $bestand, 88 );
            } finally {
                fclose( $bestand ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Eigen exclusieve uitvoerstroom.
            }
            $maat = wp_getimagesize( $doel );
            if ( ! $gelukt || ! $maat || IMAGETYPE_JPEG !== $maat[2] || 1080 !== $maat[0] || 1080 !== $maat[1] || ! imagecreatefromjpeg( $doel ) ) {
                throw new RuntimeException();
            }
            $nieuw_rel                     = substr( $doel, strlen( trailingslashit( $basis ) ) );
            $bijgewerkt                    = array_merge(
                $meta,
                array(
                    'file'     => $nieuw_rel,
                    'filesize' => filesize( $doel ),
                )
            );
            $wijzigingen[]                 = array( $id, '_wp_attached_file', $rel, $nieuw_rel );
            $wijzigingen[]                 = array( $id, '_wp_attachment_metadata', $meta, $bijgewerkt );
            $nieuw[ $sleutel ]['hash']     = $kaart['hash'];
            $nieuw[ $sleutel ]['controle'] = $kaart['gegevens']['controle'];
            $nieuw[ $sleutel ]['klein']    = false;
        }
        $wijzigingen[] = array( $post->ID, '_sfp_deelbeeld', $oud, $nieuw );
        // Laat een redacteur die tijdens het tekenen opslaat voorrang houden.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- De objectcache kan de oude inhoud van dit verzoek bevatten.
        $bron = $wpdb->get_row( $wpdb->prepare( "SELECT post_content, post_title, post_author, post_name, post_status, post_type FROM {$wpdb->posts} WHERE ID = %d", $post->ID ) );
        if ( ! $bron || $bron->post_status !== $post->post_status || $bron->post_type !== $post->post_type
            || $bron->post_content !== $post->post_content || $bron->post_title !== $post->post_title
            || $bron->post_name !== $post->post_name || (int) $bron->post_author !== (int) $post->post_author ) {
            throw new RuntimeException();
        }
        foreach ( $wijzigingen as $stap ) {
            list( $id, $veld, $van, $naar ) = $stap;
            if ( get_post_meta( $id, $veld, true ) !== $van ) {
                throw new RuntimeException();
            }
            $gedaan[] = $stap;
            if ( ! update_post_meta( $id, $veld, wp_slash( $naar ), $van ) || get_post_meta( $id, $veld, true ) !== $naar ) {
                throw new RuntimeException();
            }
        }
        return true;
    } catch ( Throwable $fout ) {
        $hersteld = true;
        foreach ( array_reverse( $gedaan ) as list( $id, $veld, $van, $naar ) ) {
            try {
                if ( get_post_meta( $id, $veld, true ) === $naar ) {
                    update_post_meta( $id, $veld, wp_slash( $van ), $naar );
                }
                if ( get_post_meta( $id, $veld, true ) !== $van ) {
                    $hersteld = false;
                }
            } catch ( Throwable $herstel_fout ) {
                $hersteld = false;
            }
        }
        if ( ! $hersteld ) {
            return new WP_Error( 'sfp_kaart_herstel', 'Controleer het herstel van de bijlagen vóór een nieuwe poging.', array( 'status' => 500 ) );
        }
        foreach ( $bestanden as $bestand ) {
            wp_delete_file( $bestand );
        }
        return new WP_Error( 'sfp_kaart_herbouw', 'De vierkante kaarten konden niet worden vernieuwd.', array( 'status' => 409 ) );
    }
}

/**
 * Hoort een bewaard beeld nog bij de tekst van zijn blok?
 *
 * @param  array $bewaard Bewaard slot.
 * @param  array $slot    Slot uit het bericht van nu.
 * @return bool
 */
function sfp_page_config_deelbeeld_past( $bewaard, $slot ) {
    if ( 'samenvatting' === $slot['soort'] ) {
        return sfp_page_config_deelkaart_past( $bewaard, $slot['titel'], $slot['punten_ruw'], $slot['vorige'] );
    }
    return isset( $bewaard['controle'] ) && $bewaard['controle'] === $slot['controle'];
}

/**
 * Is alles aanwezig om te tekenen? Haalt ontbrekende fonts op.
 *
 * @param bool $inzicht_nodig Of ook de bronnen voor de inzichtkaart nodig zijn.
 * @return array{reden: string, kleuren?: array, fonts?: array}
 */
function sfp_page_config_deelbeeld_voorwaarden( $inzicht_nodig = true ) {
    if ( ! sfp_page_config_deelbeeld_kan() ) {
        return array( 'reden' => 'De server mist GD met FreeType en JPEG.' );
    }
    $kleuren = sfp_page_config_deelbeeld_kleuren();
    if ( ! $kleuren ) {
        return array( 'reden' => 'De kleurrollen van deze site zijn niet bekend (snippet "Kleuren: rollen van het palet" ontbreekt of het Astra-palet is leeg).' );
    }
    $fonts = $inzicht_nodig ? sfp_page_config_deelbeeld_fonts( true ) : null;
    return array(
        'reden'   => $inzicht_nodig && ! $fonts ? 'De fonts uit Astra konden niet als TTF worden opgehaald bij Google Fonts.' : '',
        'kleuren' => $kleuren,
        'fonts'   => $fonts,
    );
}

/**
 * Pad of URL van de lichtere versie die bij een deelbeeld hoort.
 *
 * @param  string $pad Pad of URL van het JPG.
 * @return string
 */
function sfp_page_config_deelbeeld_klein_pad( $pad ) {
    return preg_replace( '/\.jpg$/', '-800.webp', (string) $pad );
}

/**
 * Teken één beeld en zet het in de mediabibliotheek. Bestaat het beeld al,
 * dan vervangt de plugin het bestand en blijft het mediabericht hetzelfde.
 *
 * @param  WP_Post $post     Bericht.
 * @param  string  $sleutel  Slot, bijvoorbeeld inzicht-1.
 * @param  array   $gegevens Invoer voor de tekenfunctie.
 * @param  string  $hash     Hash van de invoer.
 * @param  int     $bestaand ID van het bestaande mediabericht, of 0.
 * @return int               ID van het mediabericht, of 0 als het mislukte.
 */
function sfp_page_config_deelbeeld_schrijf( $post, $sleutel, array $gegevens, $hash, $bestaand = 0 ) {
    $uploads = wp_upload_dir();
    if ( ! empty( $uploads['error'] ) ) {
        return 0;
    }
    $oud_pad = $bestaand ? (string) get_attached_file( $bestaand ) : '';
    $map     = '' !== $oud_pad ? trailingslashit( dirname( $oud_pad ) ) : trailingslashit( $uploads['path'] );
    $slug    = '' !== $post->post_name ? $post->post_name : 'artikel-' . $post->ID;
    // De hash in de naam geeft een gewijzigd beeld een nieuwe URL, zodat geen cache het oude toont.
    $pad = $map . sanitize_file_name( 'deelbeeld-' . $slug . '-' . $sleutel . '-' . substr( $hash, 0, 8 ) . '.jpg' );

    $beeld = sfp_page_config_deelbeeld_teken( $gegevens );
    if ( ! $beeld ) {
        return 0;
    }
    imageinterlace( $beeld, true );
    $gelukt = imagejpeg( $beeld, $pad, 88 );
    $b      = imagesx( $beeld );
    $h      = imagesy( $beeld );
    // Voor in het artikel: een lichtere versie van het inzicht (800 px, WebP).
    // Het JPG op volle maat blijft het beeld om te delen en te downloaden.
    imagedestroy( $beeld );
    if ( $gelukt && 'inzicht' === $gegevens['soort'] ) {
        sfp_page_config_deelbeeld_maak_klein( $pad );
    }
    if ( ! $gelukt || ! is_readable( $pad ) ) {
        return 0;
    }

    $titel = sprintf( 'Deelbeeld %s: %s', str_replace( '-', ' ', $sleutel ), get_the_title( $post ) );
    if ( $bestaand ) {
        update_attached_file( $bestaand, $pad );
        wp_update_post(
            array(
                'ID'         => $bestaand,
                'post_title' => $titel,
            )
        );
        $id = $bestaand;
    } else {
        $id = wp_insert_attachment(
            array(
                'post_mime_type' => 'image/jpeg',
                'post_title'     => $titel,
                'post_content'   => '',
                'post_status'    => 'inherit',
            ),
            $pad,
            $post->ID
        );
        if ( ! $id || is_wp_error( $id ) ) {
            wp_delete_file( $pad );
            return 0;
        }
    }
    // Geen tussenmaten: het beeld wordt op zijn eigen maat gebruikt.
    wp_update_attachment_metadata(
        $id,
        array(
            'width'    => $b,
            'height'   => $h,
            'file'     => _wp_relative_upload_path( $pad ),
            'filesize' => filesize( $pad ),
            'sizes'    => array(),
        )
    );
    update_post_meta( $id, '_wp_attachment_image_alt', $gegevens['alt'] );
    update_post_meta( $id, '_sfp_deelbeeld_van', $post->ID . ':' . $sleutel );

    // Het vorige bestand van dit beeld opruimen (alleen het eigen, door de plugin gemaakte bestand).
    if ( '' !== $oud_pad && $oud_pad !== $pad && 0 === strpos( basename( $oud_pad ), 'deelbeeld-' ) && is_file( $oud_pad ) ) {
        wp_delete_file( $oud_pad );
        if ( is_file( sfp_page_config_deelbeeld_klein_pad( $oud_pad ) ) ) {
            wp_delete_file( sfp_page_config_deelbeeld_klein_pad( $oud_pad ) );
        }
    }
    return (int) $id;
}

/**
 * Maak de lichtere versie van een deelbeeld: 800 px breed, WebP. Via de
 * beeldbewerker van WordPress (GD of Imagick), dezelfde die de tussenmaten
 * van de mediabibliotheek maakt. Lukt het niet, dan gebruikt het artikel
 * het JPG op volle maat.
 *
 * @since 2.12.0
 *
 * @param  string $pad Pad van het JPG.
 * @return bool        Of het bestand er staat.
 */
function sfp_page_config_deelbeeld_maak_klein( $pad ) {
    $doel   = sfp_page_config_deelbeeld_klein_pad( $pad );
    $editor = wp_get_image_editor( $pad, array( 'output_mime_type' => 'image/webp' ) );
    if ( is_wp_error( $editor ) ) {
        update_option( 'sfp_page_config_deelbeeld_webp', 'Geen beeldbewerker met WebP: ' . $editor->get_error_message(), false );
        return false;
    }
    $editor->set_quality( 82 );
    $stap = $editor->resize( 800, null, false );
    if ( ! is_wp_error( $stap ) ) {
        $stap = $editor->save( $doel, 'image/webp' );
    }
    if ( is_wp_error( $stap ) ) {
        update_option( 'sfp_page_config_deelbeeld_webp', 'WebP maken mislukt: ' . $stap->get_error_message(), false );
        return false;
    }
    // De bewerker kan een andere naam kiezen; dan klopt de vaste naam niet meer.
    if ( is_array( $stap ) && ! empty( $stap['path'] ) && $stap['path'] !== $doel && is_file( $stap['path'] ) ) {
        rename( $stap['path'], $doel ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- binnen de uploads-map.
    }
    $gelukt = is_file( $doel );
    update_option( 'sfp_page_config_deelbeeld_webp', $gelukt ? 'ok' : 'WebP maken gaf geen bestand.', false );
    return $gelukt;
}

add_action( 'wp_after_insert_post', 'sfp_page_config_deelbeeld_bij_opslaan', 20, 2 );

/**
 * Bij het opslaan van een bericht: maak of ververs de deelbeelden.
 *
 * @param int     $post_id Bericht.
 * @param WP_Post $post    Bericht.
 */
function sfp_page_config_deelbeeld_bij_opslaan( $post_id, $post ) {
    static $bezig = false;
    if ( $bezig || ! $post instanceof WP_Post ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
        return;
    }
    $types = function_exists( 'sfp_page_config_artikel_posttypes' ) ? sfp_page_config_artikel_posttypes() : array( 'post' );
    if ( ! in_array( $post->post_type, $types, true ) || in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
        return;
    }
    $heeft = false !== strpos( $post->post_content, '<!-- wp:sfp/inzicht' ) || false !== strpos( $post->post_content, '<!-- wp:sfp/samenvatting' );
    if ( ! $heeft && ! metadata_exists( 'post', $post_id, '_sfp_deelbeeld' ) ) {
        return;
    }
    $bezig = true;
    try {
        sfp_page_config_deelbeeld_maak( $post_id );
    } catch ( Throwable $e ) {
        sfp_page_config_deelbeeld_fout( 'Fout bij het tekenen: ' . $e->getMessage() );
    } finally {
        $bezig = false;
    }
}

/*
 * Gebruiken
 */

/**
 * Het deelbeeld van een blok, als het bestaat en bij de tekst van het blok hoort.
 *
 * @param  int    $post_id  Bericht.
 * @param  string $soort    inzicht of samenvatting.
 * @param  int    $nr       Volgnummer van het blok in het bericht.
 * @param  string $controle Controlewaarde van de tekst van het blok, of '' om niet te controleren.
 * @return array{url: string, breedte: int, hoogte: int, klein: string}|null klein is de URL van de lichtere versie, of ''.
 */
function sfp_page_config_deelbeeld_voor( $post_id, $soort, $nr, $controle = '' ) {
    $bewaard = get_post_meta( $post_id, '_sfp_deelbeeld', true );
    $sleutel = $soort . '-' . (int) $nr;
    if ( ! is_array( $bewaard ) || empty( $bewaard[ $sleutel ]['id'] ) || empty( $bewaard[ $sleutel ]['actueel'] ) ) {
        return null;
    }
    $slot = $bewaard[ $sleutel ];
    if ( '' !== $controle && ( ! isset( $slot['controle'] ) || $slot['controle'] !== $controle ) ) {
        return null;
    }
    $url = wp_get_attachment_url( (int) $slot['id'] );
    if ( ! $url ) {
        return null;
    }
    return array(
        'url'     => $url,
        'breedte' => (int) $slot['breedte'],
        'hoogte'  => (int) $slot['hoogte'],
        'klein'   => ! empty( $slot['klein'] ) ? sfp_page_config_deelbeeld_klein_pad( $url ) : '',
    );
}

add_filter( 'surerank_set_meta', 'sfp_page_config_deelbeeld_og', 20 );

/**
 * Het eerste inzicht is het deelbeeld (og:image) van het artikel, tenzij
 * de redacteur in SureRank zelf een beeld koos.
 *
 * @param  array $meta Meta van SureRank.
 * @return array
 */
function sfp_page_config_deelbeeld_og( $meta ) {
    if ( ! is_array( $meta ) || ! is_singular() || ! empty( $meta['facebook_image_url'] ) ) {
        return $meta;
    }
    $beeld = sfp_page_config_deelbeeld_voor( (int) get_queried_object_id(), 'inzicht', 1 );
    if ( ! $beeld ) {
        return $meta;
    }
    $meta['facebook_image_url']    = $beeld['url'];
    $meta['facebook_image_width']  = $beeld['breedte'];
    $meta['facebook_image_height'] = $beeld['hoogte'];
    if ( empty( $meta['twitter_image_url'] ) ) {
        $meta['twitter_image_url'] = $beeld['url'];
    }
    return $meta;
}

/**
 * De stand voor beheerders: wat de server kan en wat er ontbreekt.
 *
 * @return array
 */
function sfp_page_config_deelbeeld_stand() {
    $fonts = sfp_page_config_deelbeeld_fonts( false );
    return array(
        'gd'             => function_exists( 'imagecreatetruecolor' ),
        'freetype'       => function_exists( 'imagettftext' ),
        'jpeg'           => function_exists( 'imagejpeg' ),
        'werkmap'        => '' !== sfp_page_config_deelbeeld_map(),
        'kleurrollen'    => null !== sfp_page_config_deelbeeld_kleuren(),
        'fonts_aanwezig' => null !== $fonts,
        'laatste_fout'   => sfp_page_config_deelbeeld_fout(),
        // WebP: kan GD het zelf, en welke beeldbewerker van WordPress kan het.
        'webp_gd'        => function_exists( 'imagewebp' ) && function_exists( 'gd_info' ) && ! empty( gd_info()['WebP Support'] ),
        'webp_bewerker'  => function_exists( '_wp_image_editor_choose' ) ? (string) _wp_image_editor_choose(
            array(
                'mime_type'        => 'image/jpeg',
                'output_mime_type' => 'image/webp',
            )
        ) : '',
        'webp_laatste'   => (string) get_option( 'sfp_page_config_deelbeeld_webp', '' ),
    );
}

add_action( 'rest_api_init', 'sfp_page_config_deelbeeld_rest' );

/**
 * REST: de deelbeelden van een bericht lezen of opnieuw maken.
 *
 *   GET  /sfp/v1/deelbeeld/<id>   wat er staat
 *   POST /sfp/v1/deelbeeld/<id>   opnieuw maken (ook als de tekst gelijk is)
 *   POST /sfp/v1/deelbeeld/<id>/samenvattingen   alleen bestaande vierkante kaarten
 */
function sfp_page_config_deelbeeld_rest() {
    $mag  = function ( WP_REST_Request $verzoek ) {
        return current_user_can( 'edit_post', (int) $verzoek['id'] );
    };
    $lees = function ( WP_REST_Request $verzoek, $verslag = null ) {
        $post_id = (int) $verzoek['id'];
        $bewaard = get_post_meta( $post_id, '_sfp_deelbeeld', true );
        $beelden = array();
        foreach ( is_array( $bewaard ) ? $bewaard : array() as $sleutel => $slot ) {
            if ( ! is_array( $slot ) || ! isset( $slot['id'] ) ) {
                continue;
            }
            $beelden[ $sleutel ] = array(
                'id'      => (int) $slot['id'],
                'url'     => (string) wp_get_attachment_url( (int) $slot['id'] ),
                'actueel' => ! empty( $slot['actueel'] ),
                'klein'   => ! empty( $slot['klein'] ),
            );
        }
        $uit = array(
            'beelden' => $beelden,
            'verslag' => $verslag,
            'stand'   => sfp_page_config_deelbeeld_stand(),
        );
        // Alleen de gegevens die een beheerder nodig heeft om een herbouw terug te draaien.
        if ( null === $verslag && '1' === $verzoek['herstel'] && current_user_can( 'manage_options' ) ) {
            $uit['herstel'] = array();
            foreach ( $beelden as $sleutel => $beeld ) {
                $id = $beeld['id'];
                if ( ! preg_match( '/^samenvatting-[1-9]\d*(-licht)?$/D', $sleutel ) || ! current_user_can( 'edit_post', $id )
                    || get_post_meta( $id, '_sfp_deelbeeld_van', true ) !== $post_id . ':' . $sleutel ) {
                    continue;
                }
                $uit['herstel'][ $sleutel ] = array(
                    'slot'     => $bewaard[ $sleutel ],
                    'bestand'  => get_post_meta( $id, '_wp_attached_file', true ),
                    'metadata' => get_post_meta( $id, '_wp_attachment_metadata', true ),
                );
            }
        }
        return rest_ensure_response( $uit );
    };
    register_rest_route(
        'sfp/v1',
        '/deelbeeld/(?P<id>\d+)',
        array(
            array(
                'methods'             => 'GET',
                'permission_callback' => $mag,
                'callback'            => $lees,
            ),
            array(
                'methods'             => 'POST',
                'permission_callback' => $mag,
                'callback'            => function ( WP_REST_Request $verzoek ) use ( $lees ) {
                    return $lees( $verzoek, sfp_page_config_deelbeeld_maak( (int) $verzoek['id'], true ) );
                },
            ),
        )
    );
    // Een eigen pad voorkomt dat een oudere versie per ongeluk ook Inzicht vernieuwt.
    register_rest_route(
        'sfp/v1',
        '/deelbeeld/(?P<id>[1-9]\d*)/samenvattingen',
        array(
            'methods'             => 'POST',
            'permission_callback' => static fn( $verzoek ) => current_user_can( 'manage_options' ) && $mag( $verzoek ),
            'callback'            => function ( WP_REST_Request $verzoek ) use ( $lees ) {
                $id = (int) $verzoek->get_url_params()['id'];
                if ( $id !== (int) $verzoek['id'] || ! in_array( get_post_type( $id ), sfp_page_config_artikel_posttypes(), true ) ) {
                    return new WP_Error( 'sfp_kaart_id', 'Ongeldig artikel.', array( 'status' => 400 ) );
                }
                $resultaat = sfp_page_config_deelbeeld_maak( $id, false, true );
                return is_wp_error( $resultaat ) ? $resultaat : $lees( $verzoek, $resultaat );
            },
        )
    );
}
