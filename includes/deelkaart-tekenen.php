<?php
/**
 * Vierkante samenvatting v8, in de bestaande 1080px-export op dubbele resolutie.
 * GD-coördinaten zijn pixels op het werkvlak. Alle tekst blijft letterlijk staan.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Rechtervlak van B111 uit sfp-brand-source/branding.md, sectie Vierkante samenvattingen.
 * Benader de kubische Bézier op het dubbele tekenvlak, inclusief de auteursvoet.
 *
 * @param GdImage $im    Tekenoppervlak.
 * @param int     $f     Schaalfactor.
 * @param int     $kleur Kleur van het rechtervlak.
 */
function sfp_page_config_dk_golf( $im, $f, $kleur ) {
    $vlak = array();
    for ( $i = 0; $i <= 128; ++$i ) {
        $t      = $i / 128;
        $u      = 1 - $t;
        $vlak[] = (int) round( $f * ( 804 * $u ** 3 + 3 * 910 * $u ** 2 * $t + 3 * 409 * $u * $t ** 2 + 453.09 * $t ** 3 ) );
        $vlak[] = (int) round( $f * ( 3 * 439 * $u ** 2 * $t + 3 * 626 * $u * $t ** 2 + 1080 * $t ** 3 ) );
    }
    array_push( $vlak, 1080 * $f, 1080 * $f, 1080 * $f, 0 );
    if ( PHP_VERSION_ID < 80100 ) {
        imagefilledpolygon( $im, $vlak, intdiv( count( $vlak ), 2 ), $kleur );
    } else {
        imagefilledpolygon( $im, $vlak, $kleur );
    }
}

/**
 * Kies voor een kernpunt het kleinste aantal regels en dan de beste verdeling.
 * De eerste doorgang bepaalt per regel het laatst haalbare woord. Reken vanaf
 * het slot terug en bewaar per beginwoord alleen de beste passende voortzetting.
 *
 * @param string[] $woorden Woorden in de oorspronkelijke volgorde.
 * @param int[]    $grens   Uiterste beginpositie van elke regel.
 * @param float    $breed   Beschikbare kolombreedte.
 * @param callable $meet    Werkelijke breedte bij de gekozen letter en maat.
 * @return string[]|null
 */
function sfp_page_config_dk_puntregels( $woorden, $grens, $breed, $meet ) {
    $n     = count( $woorden );
    $beste = array( $n => array( 0, array() ) );
    foreach ( array_reverse( $grens ) as $limiet ) {
        $nieuw = array();
        foreach ( $beste as $eind => list( $rest, $regels ) ) {
            for ( $start = min( $limiet, $eind - 1 ); $start >= 0; --$start ) {
                $regel = implode( ' ', array_slice( $woorden, $start, $eind - $start ) );
                $maat  = $meet( $regel );
                if ( $maat > $breed ) {
                    break;
                }
                // Een groot verschil in regellengte weegt zwaarder dan een leesteken.
                $score = $rest + ( 1 - $maat / $breed ) ** 2;
                if ( $eind === $n ) {
                    $score += 1 === $eind - $start ? .40 : 0;
                } elseif ( preg_match( '/[.!?…][”’»")]*$/u', $regel ) ) {
                    $score -= .08;
                } elseif ( preg_match( '/[,;:][”’»")]*$/u', $regel ) ) {
                    $score -= .04;
                } elseif ( preg_match( '/^(de|het|een|je|jij|mijn|zijn|haar|uw|en|of|op|van|te|met|voor|in|a|an|the|your|our|to|and|or|for|with|o|os|as|um|uma|do|da|dos|das|e|ou|em|com|para)$/iu', $woorden[ $eind - 1 ] ) ) {
                    $score += .06;
                }
                if ( ! isset( $nieuw[ $start ] ) || $score < $nieuw[ $start ][0] ) {
                    $nieuw[ $start ] = array( $score, array_merge( array( $regel ), $regels ) );
                }
            }
        }
        $beste = $nieuw;
    }
    return $beste[0][1] ?? null;
}

/**
 * Meet de volledige regel, inclusief leestekens. Corrigeer alleen de spaties van de displayletter.
 *
 * @param string $tekst Te zetten tekst.
 * @param string $font Pad naar het lettertype.
 * @param float  $pt Lettergrootte in punten.
 * @param float  $spatie Extra letterafstand in pixels.
 */
function sfp_page_config_dk_regel( $tekst, $font, $pt, $spatie ) {
    $x     = 0;
    $delen = array();
    $boven = 0;
    $onder = 0;
    $los   = $spatie ? explode( ' ', $tekst ) : array( $tekst );
    $wit   = $spatie ? imagettfbbox( $pt, 0, $font, ' ' )[2] + $spatie : 0;
    foreach ( $los as $woord ) {
        $b       = imagettfbbox( $pt, 0, $font, $woord );
        $delen[] = array( $woord, $x - $b[0] );
        $x      += $b[2] - $b[0] + $wit;
        $boven   = max( $boven, -$b[7] );
        $onder   = max( $onder, $b[1] );
    }
    return array(
        'delen' => $delen,
        'breed' => $x - $wit,
        'boven' => $boven,
        'onder' => $onder,
    );
}

/**
 * Zet een tekstblok zonder afkappen. Geef null terug als een woord of regel niet past.
 *
 * @param string $tekst Te zetten tekst.
 * @param string $font Pad naar het lettertype.
 * @param float  $px Lettergrootte in pixels.
 * @param float  $breed Beschikbare breedte.
 * @param float  $interlinie Relatieve regelhoogte.
 * @param int    $max Maximaal aantal regels.
 * @param float  $spatie Relatieve letterafstand.
 * @param bool   $kernpunt Verdeel de regels van een genummerd punt.
 */
function sfp_page_config_dk_blok( $tekst, $font, $px, $breed, $interlinie, $max, $spatie = 0, $kernpunt = false ) {
    $pt      = 0.75 * $px;
    $regels  = array();
    $zin     = '';
    $regel   = null;
    $woorden = preg_split( '/\s+/u', trim( $tekst ), -1, PREG_SPLIT_NO_EMPTY );
    $grens   = array( 0 );
    foreach ( $woorden as $index => $woord ) {
        $proef = '' === $zin ? $woord : $zin . ' ' . $woord;
        $met   = sfp_page_config_dk_regel( $proef, $font, $pt, $spatie * $px );
        if ( $met['breed'] > $breed ) {
            if ( ! $regel || count( $regels ) + 1 >= $max ) {
                return null;
            }
            $grens[]  = $index;
            $regels[] = $regel;
            $proef    = $woord;
            $met      = sfp_page_config_dk_regel( $woord, $font, $pt, $spatie * $px );
            if ( $met['breed'] > $breed ) {
                return null;
            }
        }
        $regel = $met;
        $zin   = $proef;
    }
    if ( ! $regel ) {
        return null;
    }
    $regels[] = $regel;
    if ( $kernpunt && count( $regels ) > 1 ) {
        $zet  = static fn( $zin ) => sfp_page_config_dk_regel( $zin, $font, $pt, $spatie * $px );
        $keus = sfp_page_config_dk_puntregels( $woorden, $grens, $breed, static fn( $zin ) => $zet( $zin )['breed'] );
        if ( $keus ) {
            $regels = array_map( $zet, $keus );
            $regel  = end( $regels );
        }
    }
    // Vermijd een losse staart in kop of auteursregel. Volgorde en leestekens blijven intact.
    $i = count( $regels ) - 1;
    if ( $i && $interlinie < 1.3 && $regel['breed'] < .45 * $breed ) {
        $vorige  = explode( ' ', implode( ' ', array_column( $regels[ $i - 1 ]['delen'], 0 ) ) );
        $laatste = implode( ' ', array_column( $regel['delen'], 0 ) );
        while ( isset( $vorige[1] ) ) {
            $laatste = array_pop( $vorige ) . ' ' . $laatste;
            $a       = sfp_page_config_dk_regel( implode( ' ', $vorige ), $font, $pt, $spatie * $px );
            $b       = sfp_page_config_dk_regel( $laatste, $font, $pt, $spatie * $px );
            if ( $b['breed'] > $breed || abs( $b['breed'] - $a['breed'] ) >= abs( $regels[ $i - 1 ]['breed'] - $regel['breed'] ) ) {
                break;
            }
            $regels[ $i - 1 ] = $a;
            $regels[ $i ]     = $b;
            $regel            = $b;
        }
    }
    $stap   = round( $px * $interlinie );
    $hoogte = $regels[0]['boven'] + ( count( $regels ) - 1 ) * $stap + $regel['onder'];
    return compact( 'regels', 'stap', 'hoogte', 'font', 'pt' );
}

/**
 * Links uitlijnen op de zichtbare letters, niet op de marge van het lettertype.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param array   $blok Opgemaakte regels.
 * @param float   $x Horizontale positie.
 * @param float   $y Verticale positie.
 * @param int     $kleur GD-kleur.
 */
function sfp_page_config_dk_schrijf( $im, $blok, $x, $y, $kleur ) {
    $y += $blok['regels'][0]['boven'];
    foreach ( $blok['regels'] as $regel ) {
        foreach ( $regel['delen'] as list( $tekst, $dx ) ) {
            imagettftext( $im, $blok['pt'], 0, (int) round( $x + $dx ), (int) round( $y ), $kleur, $blok['font'], $tekst );
        }
        $y += $blok['stap'];
    }
}

/**
 * Verdeel de resterende ruimte op basis van de gemeten hoogte van alle punten.
 *
 * @param array $s Tekst en opmaak van de kaart.
 * @param int   $f Schaalfactor.
 */
function sfp_page_config_dk_indeling( $s, $f ) {
    $breed = 940 * $f;
    $n     = count( $s['punten'] );
    if ( ! $n || $n > 12 || mb_strlen( $s['titel'] ) > 600 ) {
        return null;
    }
    // De titel staat op hooguit twee regels; past hij niet, dan wordt alleen de letter kleiner.
    $woorden = preg_split( '/\s+/u', trim( mb_strtoupper( $s['titel'], 'UTF-8' ) ), -1, PREG_SPLIT_NO_EMPTY );
    $font    = $s['fonts']['kop'];
    $spatie  = (float) $s['spatie'];
    $keus    = sfp_page_config_deelkaart_titel_verdeel(
        $woorden,
        static fn( $tekst, $px ) => sfp_page_config_dk_regel( $tekst, $font, .75 * $px * $f, $spatie * $px * $f )['breed'],
        $breed
    );
    if ( ! $keus ) {
        return null;
    }
    $regels = array( sfp_page_config_dk_regel( implode( ' ', array_slice( $woorden, 0, $keus['breuk'] ) ), $font, .75 * $keus['px'] * $f, $spatie * $keus['px'] * $f ) );
    if ( $keus['breuk'] < count( $woorden ) ) {
        $regels[] = sfp_page_config_dk_regel( implode( ' ', array_slice( $woorden, $keus['breuk'] ) ), $font, .75 * $keus['px'] * $f, $spatie * $keus['px'] * $f );
    }
    $stap   = round( $keus['px'] * $f * 1.14 );
    $kop    = array(
        'regels' => $regels,
        'stap'   => $stap,
        'hoogte' => $regels[0]['boven'] + ( count( $regels ) - 1 ) * $stap + end( $regels )['onder'],
        'font'   => $font,
        'pt'     => .75 * $keus['px'] * $f,
    );
    $boven  = 80 * $f + $kop['hoogte'];
    $ruimte = 915 * $f - $boven;
    for ( $maat = 39; $maat >= 26; --$maat ) {
        $rijen = array();
        $vrij  = $ruimte;
        $d     = (int) round( $maat * 1.34 * $f );
        foreach ( $s['punten'] as $punt ) {
            $blok = sfp_page_config_dk_blok( $punt, $s['fonts']['tekst'], $maat * $f, $breed - 76 * $f, 1.41, 6, 0, true );
            if ( ! $blok ) {
                continue 2;
            }
            $rijen[] = $blok;
            $vrij   -= max( $d, $blok['hoogte'] );
        }
        $gat = ( $vrij - 26 * $f ) / ( $n + 1 );
        if ( $gat >= 22 * $f ) {
            return compact( 'kop', 'boven', 'rijen', 'gat', 'maat', 'd' );
        }
    }
    return null; // HTML kan meegroeien, het vierkant mag geen tekst verliezen.
}

/**
 * Portret, auteursblok en logo hebben dezelfde middenlijn. Houd de vrije ruimte van type A intact.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param array   $s Tekst en opmaak van de kaart.
 * @param int     $f Schaalfactor.
 * @param int     $voor GD-kleur van de voorgrond.
 */
function sfp_page_config_dk_voet( $im, $s, $f, $voor ) {
    $logo = is_readable( $s['logo'] ) && 'image/png' === wp_get_image_mime( $s['logo'] ) ? imagecreatefrompng( $s['logo'] ) : false;
    if ( ! $logo ) {
        return false;
    }
    $links  = 70 * $f;
    $rechts = 1010 * $f;
    $midden = 1002 * $f;
    $ratio  = imagesx( $logo ) / imagesy( $logo );
    // De bron heeft rondom 12% vrije ruimte, uitgedrukt in de hoogte van het doek.
    $h = (int) round( sfp_page_config_deelkaart_logohoogte( imagesx( $logo ), imagesy( $logo ) ) / .76 * $f );
    $w = (int) round( $h * $ratio );
    $d = 88 * $f; // De portretmaat is onafhankelijk van de breedte van het merklogo.
    $x = (int) round( $rechts - $w + .12 * $h );
    imagecopyresampled( $im, $logo, $x, (int) round( $midden - $h / 2 ), 0, 0, $w, $h, imagesx( $logo ), imagesy( $logo ) );
    // Zonder foto van de auteur begint het auteursblok op de linkermarge.
    $heeft = ! empty( $s['portret'] ) && sfp_page_config_db_portret( $im, $s['portret'], $links, $midden - $d / 2, $d );
    if ( ! empty( $s['portret'] ) && ! $heeft ) {
        return false;
    }
    $start = $links + ( $heeft ? $d + 24 * $f : 0 );
    $breed = $x - $start - 16 * $f;
    for ( $maat = 29; $maat >= 20; --$maat ) {
        $naam = sfp_page_config_dk_blok( $s['naam'], $s['fonts']['vet'], $maat * $f, $breed, 1, 1 );
        $zin  = sfp_page_config_dk_blok( $s['onderregel'], $s['fonts']['tekst'], ( $maat - 3 ) * $f, $breed, 1.16, $maat > 27 ? 1 : 2 );
        if ( $naam && $zin && $naam['hoogte'] + $zin['hoogte'] <= 80 * $f ) {
            $y = $midden - ( $naam['hoogte'] + 8 * $f + $zin['hoogte'] ) / 2;
            sfp_page_config_dk_schrijf( $im, $naam, $start, $y, $voor );
            sfp_page_config_dk_schrijf( $im, $zin, $start, $y + $naam['hoogte'] + 8 * $f, $voor );
            return true;
        }
    }
    return false;
}

/**
 * Teken uitsluitend de vierkante kaart. De doorlopende lijn deelt de buitenmarges met foto, cijfers en logo.
 *
 * @param GdImage $im Tekenoppervlak.
 * @param array   $s Tekst en opmaak van de kaart.
 * @param int     $f Schaalfactor.
 * @param int     $voor GD-kleur van de voorgrond.
 * @param int     $accent GD-kleur van het accent.
 * @param int     $achter GD-kleur van de achtergrond.
 */
function sfp_page_config_dk_teken( $im, $s, $f, $voor, $accent, $achter ) {
    // Sommige servers melden FreeType maar kunnen het meegeleverde font niet meten.
    foreach ( array( 'kop', 'tekst', 'vet' ) as $rol ) {
        // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Bij een onleesbaar font de bestaande kaart behouden zonder GD-waarschuwing in de REST-uitvoer.
        $meting = @imagettfbbox( 24, 0, $s['fonts'][ $rol ], 'M' );
        if ( ! $meting || $meting[2] <= $meting[0] ) {
            return false;
        }
    }
    $plan = sfp_page_config_dk_indeling( $s, $f );
    if ( ! $plan || ! function_exists( 'imagecreatefrompng' ) || ! sfp_page_config_dk_voet( $im, $s, $f, $voor ) ) {
        return false;
    }
    $rand = 70 * $f;
    $lijn = sfp_page_config_db_kleur( $im, $s['lijn'] );
    imagefilledrectangle( $im, $rand, 915 * $f, 1010 * $f - 1, 916 * $f, $lijn );
    sfp_page_config_dk_schrijf( $im, $plan['kop'], $rand, 80 * $f, $voor );
    $y         = $plan['boven'] + $plan['gat'] + 20 * $f;
    $d         = $plan['d'];
    $randdikte = (int) round( $plan['maat'] * .09 * $f );
    $cx        = $rand + intdiv( $d, 2 );
    foreach ( $plan['rijen'] as $i => $blok ) {
        $hoogte = max( $d, $blok['hoogte'] );
        $cy     = (int) round( $y + $hoogte / 2 );
        imagefilledellipse( $im, $cx, $cy, $d, $d, $accent );
        imagefilledellipse( $im, $cx, $cy, $d - 2 * $randdikte, $d - 2 * $randdikte, $achter );
        $nr   = (string) ( $i + 1 );
        $pt   = $plan['maat'] * $f * ( $i < 9 ? .54 : .37 );
        $font = $s['fonts']['vet'];
        $b    = imagettfbbox( $pt, 0, $font, $nr );
        imagettftext( $im, $pt, 0, (int) round( $cx - ( $b[0] + $b[2] ) / 2 ), (int) round( $cy - ( $b[1] + $b[7] ) / 2 ), $voor, $font, $nr );
        sfp_page_config_dk_schrijf( $im, $blok, $rand + 76 * $f, $cy - $blok['hoogte'] / 2, $voor );
        $y += $hoogte + $plan['gat'];
    }
    return true;
}
