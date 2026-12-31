<?php
/**
 * SFP Page Config - Deelbeeld tekenen
 *
 * Tekent de deelbare beelden van de artikelopmaak met GD en FreeType:
 * het inzicht (1200 x 627, LinkedIn-formaat) en de samenvatting
 * (1080 x 1080). De samenvatting volgt deelkaart v7.
 *
 * Zuivere functies: ze krijgen kleuren, fontbestanden en tekst en geven
 * een GD-beeld terug. Er staat hier geen merkwaarde; kleuren en fonts
 * levert includes/deelbeeld.php uit de instellingen van de site. Het beeld
 * wordt op dubbele grootte getekend en daarna verkleind, zodat randen en
 * letters glad zijn.
 *
 * @package SFP_Page_Config
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale bestanden; een kapot beeld mag het opslaan niet breken.
/**
 * Hex naar [r,g,b].
 *
 * @param string $hex Hexadecimale kleur.
 */
function sfp_page_config_db_rgb( $hex ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * Dezelfde kleur, een deel donkerder (0..1): 0.12 is 12% naar zwart. Besluit Stephan 7-11-2026 voor het rechter vlak.
 *
 * @param string $hex Hexadecimale kleur.
 * @param float  $deel Aandeel zwart.
 */
function sfp_page_config_db_donkerder( $hex, $deel ) {
    list( $r, $g, $b ) = sfp_page_config_db_rgb( $hex );
    $k                 = static function ( $v ) use ( $deel ) {
        return (int) round( $v * ( 1 - $deel ) );
    };
    return sprintf( '#%02x%02x%02x', $k( $r ), $k( $g ), $k( $b ) );
}

/**
 * Kleur met dekking 0..1.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param string  $hex Hexadecimale kleur.
 * @param float   $dekking Dekking van nul tot één.
 */
function sfp_page_config_db_kleur( $im, $hex, $dekking = 1.0 ) {
    list( $r, $g, $b ) = sfp_page_config_db_rgb( $hex );
    return imagecolorallocatealpha( $im, $r, $g, $b, (int) round( 127 * ( 1 - $dekking ) ) );
}

/**
 * Breedte van een tekst, met letterafstand en woordafstand in px.
 *
 * @param string $tekst Te zetten tekst.
 * @param string $font Pad naar het lettertype.
 * @param float  $maat Lettergrootte in punten.
 * @param float  $letter Extra letterafstand in pixels.
 * @param float  $woord Extra woordafstand in pixels.
 */
function sfp_page_config_db_breedte( $tekst, $font, $maat, $letter = 0.0, $woord = 0.0 ) {
    if ( '' === $tekst ) {
        return 0;
    }
    if ( 0.0 === (float) $letter && 0.0 === (float) $woord ) {
        $b = imagettfbbox( $maat, 0, $font, $tekst );
        return $b[2] - $b[0];
    }
    $w = 0;
    foreach ( mb_str_split( $tekst ) as $c ) {
        $b  = imagettfbbox( $maat, 0, $font, $c );
        $w += ( $b[2] - $b[0] ) + $letter + ( ' ' === $c ? $woord : 0 );
    }
    return $w - $letter;
}

/**
 * Schrijf tekst op de basislijn (x links, y basislijn).
 *
 * @param GdImage $im Tekenoppervlak.
 * @param string  $tekst Te zetten tekst.
 * @param float   $x Horizontale positie.
 * @param float   $y Verticale positie.
 * @param string  $font Pad naar het lettertype.
 * @param float   $maat Lettergrootte in punten.
 * @param int     $kleur GD-kleur.
 * @param float   $letter Extra letterafstand in pixels.
 * @param float   $woord Extra woordafstand in pixels.
 */
function sfp_page_config_db_schrijf( $im, $tekst, $x, $y, $font, $maat, $kleur, $letter = 0.0, $woord = 0.0 ) {
    if ( 0.0 === (float) $letter && 0.0 === (float) $woord ) {
        imagettftext( $im, $maat, 0, (int) round( $x ), (int) round( $y ), $kleur, $font, $tekst );
        return;
    }
    foreach ( mb_str_split( $tekst ) as $c ) {
        imagettftext( $im, $maat, 0, (int) round( $x ), (int) round( $y ), $kleur, $font, $c );
        $b  = imagettfbbox( $maat, 0, $font, $c );
        $x += ( $b[2] - $b[0] ) + $letter + ( ' ' === $c ? $woord : 0 );
    }
}

/**
 * Breek woorden in regels binnen een breedte. Een woord tussen *sterretjes*
 * krijgt de accentkleur. Geeft regels terug als lijst van [woord, accent].
 *
 * @param string $tekst Te zetten tekst.
 * @param string $font Pad naar het lettertype.
 * @param float  $maat Lettergrootte in punten.
 * @param float  $max Beschikbare regelbreedte.
 * @param float  $letter Extra letterafstand in pixels.
 * @param float  $woord Extra woordafstand in pixels.
 */
function sfp_page_config_db_regels( $tekst, $font, $maat, $max, $letter = 0.0, $woord = 0.0 ) {
    $woorden = array();
    $accent  = false;
    foreach ( preg_split( '/\s+/u', trim( $tekst ) ) as $w ) {
        $start = false;
        if ( 0 === strpos( $w, '*' ) ) {
            $accent = true;
            $w      = substr( $w, 1 );
        }
        $eind = false;
        if ( '' !== $w && false !== strpos( $w, '*' ) ) {
            $eind = true;
            $w    = str_replace( '*', '', $w );
        }
        if ( '' !== $w ) {
            $woorden[] = array( $w, $accent );
        }
        if ( $eind ) {
            $accent = false;
        }
    }
    $spatie = sfp_page_config_db_breedte( ' ', $font, $maat, $letter, $woord ) + $letter;
    $regels = array();
    $regel  = array();
    $breed  = 0;
    foreach ( $woorden as $w ) {
        $wb = sfp_page_config_db_breedte( $w[0], $font, $maat, $letter, $woord );
        if ( $regel && $breed + $spatie + $wb > $max ) {
            $regels[] = $regel;
            $regel    = array();
            $breed    = 0;
        }
        $breed  += ( $regel ? $spatie : 0 ) + $wb;
        $regel[] = array( $w[0], $w[1], $wb );
    }
    if ( $regel ) {
        $regels[] = $regel;
    }
    return array( $regels, $spatie );
}

/**
 * Schrijf gebroken regels; geeft de y na de laatste regel terug.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param array   $regels Afgebroken regels.
 * @param float   $spatie Breedte van de spatie.
 * @param float   $x Horizontale positie.
 * @param float   $y Verticale positie.
 * @param string  $font Pad naar het lettertype.
 * @param float   $maat Lettergrootte in punten.
 * @param float   $regelhoogte Hoogte van één tekstregel.
 * @param int     $kleur GD-kleur.
 * @param int     $accentkleur GD-kleur van de nadruk.
 * @param float   $letter Extra letterafstand in pixels.
 * @param float   $woord Extra woordafstand in pixels.
 */
function sfp_page_config_db_schrijf_regels( $im, $regels, $spatie, $x, $y, $font, $maat, $regelhoogte, $kleur, $accentkleur, $letter = 0.0, $woord = 0.0 ) {
    foreach ( $regels as $regel ) {
        $cx = $x;
        foreach ( $regel as $w ) {
            sfp_page_config_db_schrijf( $im, $w[0], $cx, $y, $font, $maat, $w[1] ? $accentkleur : $kleur, $letter, $woord );
            $cx += $w[2] + $spatie;
        }
        $y += $regelhoogte;
    }
    return $y;
}

/**
 * Schuine band (sinds 3.29.0 in het primair 12% donkerder, zoals het ::after-vlak in de deelkaart).
 *
 * @param GdImage $im Tekenoppervlak.
 * @param int     $canvas_breedte Breedte van het tekenoppervlak.
 * @param int     $canvas_hoogte Hoogte van het tekenoppervlak.
 * @param int     $kleur GD-kleur.
 * @param float   $rechts Relatieve afstand tot rechts.
 * @param float   $boven Relatieve afstand tot boven.
 * @param float   $breedte Relatieve breedte.
 * @param float   $hoogte Relatieve hoogte.
 */
function sfp_page_config_db_band( $im, $canvas_breedte, $canvas_hoogte, $kleur, $rechts, $boven, $breedte, $hoogte ) {
    $w  = $canvas_breedte * $breedte;
    $h  = $canvas_hoogte * $hoogte;
    $cx = $canvas_breedte - $canvas_breedte * $rechts - $w / 2;
    $cy = $canvas_hoogte * $boven + $h / 2;
    $a  = deg2rad( 18 );
    $p  = array();
    foreach ( array( array( -1, -1 ), array( 1, -1 ), array( 1, 1 ), array( -1, 1 ) ) as $hoek ) {
        $dx  = $hoek[0] * $w / 2;
        $dy  = $hoek[1] * $h / 2;
        $p[] = (int) round( $cx + $dx * cos( $a ) - $dy * sin( $a ) );
        $p[] = (int) round( $cy + $dx * sin( $a ) + $dy * cos( $a ) );
    }
    imagefilledpolygon( $im, $p, $kleur );
}

/**
 * Ronde foto op (x,y) met doorsnede d.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param string  $bestand Pad naar het portret.
 * @param float   $x Horizontale positie.
 * @param float   $y Verticale positie.
 * @param int     $d Diameter in pixels.
 */
function sfp_page_config_db_portret( $im, $bestand, $x, $y, $d ) {
    $data = @file_get_contents( $bestand );
    $bron = $data ? @imagecreatefromstring( $data ) : false;
    if ( ! $bron ) {
        return false;
    }
    $sw   = imagesx( $bron );
    $sh   = imagesy( $bron );
    $kant = min( $sw, $sh );
    $rond = imagecreatetruecolor( $d, $d );
    imagealphablending( $rond, false );
    imagesavealpha( $rond, true );
    imagefill( $rond, 0, 0, imagecolorallocatealpha( $rond, 0, 0, 0, 127 ) );
    $vier = imagecreatetruecolor( $d, $d );
    imagecopyresampled( $vier, $bron, 0, 0, (int) ( ( $sw - $kant ) / 2 ), (int) ( ( $sh - $kant ) / 2 ), $d, $d, $kant, $kant );
    $r = $d / 2;
    for ( $py = 0; $py < $d; $py++ ) {
        for ( $px = 0; $px < $d; $px++ ) {
            $af = sqrt( ( $px + .5 - $r ) ** 2 + ( $py + .5 - $r ) ** 2 );
            if ( $af <= $r ) {
                imagesetpixel( $rond, $px, $py, imagecolorat( $vier, $px, $py ) );
            }
        }
    }
    imagealphablending( $im, true );
    imagecopy( $im, $rond, (int) $x, (int) $y, 0, 0, $d, $d );
    return true;
}

/**
 * Teken een deelbeeld.
 *
 * @param array $s soort (inzicht|samenvatting), kleuren (primair, secundair, wit),
 *                 fonts (kop, tekst, vet), label, tekst of titel + punten, naam, domein, portret.
 * @return GdImage|false
 */
function sfp_page_config_deelbeeld_teken( array $s ) {
    $inzicht        = 'samenvatting' !== $s['soort'];
    $doel_breedte   = $inzicht ? 1200 : 1080;
    $doel_hoogte    = $inzicht ? 627 : 1080;
    $f              = 2; // dubbel tekenen, daarna verkleinen.
    $canvas_breedte = $doel_breedte * $f;
    $canvas_hoogte  = $doel_hoogte * $f;
    $im             = imagecreatetruecolor( $canvas_breedte, $canvas_hoogte );
    imagealphablending( $im, true );
    // 3.61.0: achtergrond, voorgrond, accent en baan uit het schema; zonder schema zoals voorheen.
    $achter = isset( $s['achter'] ) ? $s['achter'] : $s['primair'];
    $baan   = isset( $s['baan'] ) ? $s['baan'] : sfp_page_config_db_donkerder( $s['primair'], 0.12 );
    imagefill( $im, 0, 0, sfp_page_config_db_kleur( $im, $achter ) );

    $wit   = sfp_page_config_db_kleur( $im, isset( $s['voor'] ) ? $s['voor'] : $s['wit'] );
    $sec   = sfp_page_config_db_kleur( $im, isset( $s['accent'] ) ? $s['accent'] : $s['secundair'] );
    $prim  = sfp_page_config_db_kleur( $im, $achter );
    $kop   = $s['fonts']['kop'];
    $tekst = $s['fonts']['tekst'];
    $vet   = $s['fonts']['vet'];
    // px naar punten: GD rekent in punten op 96 dpi.
    $pt = static function ( $px ) use ( $f ) {
        return $px * $f * 0.75;
    };

    if ( $inzicht ) {
        sfp_page_config_db_band( $im, $canvas_breedte, $canvas_hoogte, sfp_page_config_db_kleur( $im, $baan ), -0.12, -0.30, 0.55, 1.60 );
        $rand = 64 * $f;
        // Label.
        sfp_page_config_db_schrijf( $im, mb_strtoupper( $s['label'] ), $rand, $rand + 21 * $f, $kop, $pt( 21 ), $sec, 21 * $f * .1 );
        // Voet.
        $d     = 58 * $f;
        $vy    = $canvas_hoogte - $rand - $d;
        $heeft = ! empty( $s['portret'] ) && sfp_page_config_db_portret( $im, $s['portret'], $rand, $vy, $d );
        $vx    = $rand + ( $heeft ? $d + 18 * $f : 0 );
        sfp_page_config_db_schrijf( $im, $s['naam'], $vx, $vy + 24 * $f, $vet, $pt( 23 ), $wit );
        sfp_page_config_db_schrijf( $im, $s['domein'], $vx, $vy + 52 * $f, $tekst, $pt( 23 ), $wit );
        // Tekst: zo groot als past, tussen label en voet.
        $ruimte_b = $canvas_breedte * 0.60;
        $boven    = $rand + 21 * $f + 28 * $f;
        $onder    = $vy - 28 * $f;
        foreach ( array( 62, 56, 50, 45, 40, 36, 32 ) as $maat ) {
            list( $regels, $spatie ) = sfp_page_config_db_regels( mb_strtoupper( $s['tekst'] ), $kop, $pt( $maat ), $ruimte_b );
            $rh                      = $maat * 1.2 * $f;
            if ( count( $regels ) * $rh <= $onder - $boven ) {
                break;
            }
        }
        $blok = count( $regels ) * $rh;
        $y    = $boven + ( ( $onder - $boven ) - $blok ) / 2 + $maat * $f * 0.86;
        sfp_page_config_db_schrijf_regels( $im, $regels, $spatie, $rand, $y, $kop, $pt( $maat ), $rh, $wit, $sec );
    } else {
        require_once __DIR__ . '/deelkaart-tekenen.php';
        sfp_page_config_db_band( $im, $canvas_breedte, $canvas_hoogte, sfp_page_config_db_kleur( $im, $baan ), -0.30, -0.20, 0.70, 1.40 );
        if ( ! sfp_page_config_dk_teken( $im, $s, $f, $wit, $sec, $prim ) ) {
            return false;
        }
    }

    $uit = imagecreatetruecolor( $doel_breedte, $doel_hoogte );
    imagecopyresampled( $uit, $im, 0, 0, 0, 0, $doel_breedte, $doel_hoogte, $canvas_breedte, $canvas_hoogte );
    imagedestroy( $im );
    return $uit;
}
// phpcs:enable
