<?php
/**
 * Test voor de vierkante deelkaart, versie 7 (3.90.0): de logomaat naast het
 * vaste portret, en wanneer een bewaarde kaart nog bij de inhoud past.
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );
$fout = 0;
function same( $a, $b, $m ) {
    global $fout;
    if ( $a !== $b ) {
        ++$fout;
        echo "FOUT: $m\n  verwacht: " . var_export( $a, true ) . "\n  kreeg:    " . var_export( $b, true ) . "\n";
    }
}
// Kleine vervangers voor WordPress.
$GLOBALS['meta']  = array();
$GLOBALS['titel'] = 'Een presentatie opbouwen: hoe doe je dat?';
function wp_strip_all_tags( $t ) {
    return trim( strip_tags( (string) $t ) );
}
function get_the_title( $p = 0 ) {
    return $GLOBALS['titel'];
}
function get_post_meta( $id, $sleutel, $enkel = false ) {
    return $GLOBALS['meta'][ $id ][ $sleutel ] ?? '';
}
function sfp_page_config_blok_attr( $attrs, $naam, $standaard = '' ) {
    return isset( $attrs[ $naam ] ) ? (string) $attrs[ $naam ] : $standaard;
}
function sfp_page_config_artikel_tekst( $sleutel ) {
    return '%d dingen om te weten over';
}
function sfp_page_config_deelbeeld_controle( $tekst ) {
    $tekst = html_entity_decode( (string) $tekst, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    return md5( trim( preg_replace( '/\s+/u', ' ', $tekst ) ) );
}
require SFP_PAGE_CONFIG_DIR . 'includes/deelkaart.php';

// Logomaat: het portret is altijd 88; het logo is hooguit 88 hoog en 338 breed (zichtbare vorm).
foreach ( array( array( 2000, 1136 ), array( 2000, 826 ), array( 2000, 1025 ), array( 2000, 501 ), array( 2000, 396 ) ) as $maat ) {
    $h      = sfp_page_config_deelkaart_logohoogte( $maat[0], $maat[1] );
    $ratio  = $maat[0] / $maat[1];
    $breed  = $h / .76 * ( $ratio - .24 );
    same( true, $h <= 88.0001 && $breed <= 338.0001, "Logo $maat[0]x$maat[1] past naast het portret" );
    same( true, abs( $h - 88 ) < .001 || abs( $breed - 338 ) < .001, "Logo $maat[0]x$maat[1] gebruikt de ruimte" );
}
same( true, sfp_page_config_deelkaart_logohoogte( 2000, 396 ) < 60, 'Breed logo wordt lager, het portret niet' );
same( 88.0, sfp_page_config_deelkaart_logohoogte( 0, 0 ), 'Onleesbaar bestand: geen deling door nul' );

// De kop van de kaart van voor versie 7.
same( '4 dingen om te weten over Een presentatie opbouwen: hoe doe je dat?', sfp_page_config_deelkaart_vorige_kop( 1, array(), 4 ), 'Vorige kop: label en titel' );
same( '4 dingen om te weten over kaartjes', sfp_page_config_deelkaart_vorige_kop( 1, array( 'onderwerp' => 'kaartjes' ), 4 ), 'Vorige kop: eigen onderwerp' );
same( 'Eigen kop & meer', sfp_page_config_deelkaart_vorige_kop( 1, array( 'kop' => 'Eigen kop &amp; meer', 'onderwerp' => 'x' ), 4 ), 'Vorige kop: eigen volledige kop' );

// Past een bewaarde kaart nog?
$punten = array( 'Een', 'Twee', 'Drie', 'Vier' );
$titel  = $GLOBALS['titel'];
$oud    = array( 'id' => 7, 'controle' => sfp_page_config_deelbeeld_controle( implode( "\n", $punten ) ) );
$nieuw  = array( 'id' => 7, 'controle' => sfp_page_config_deelkaart_controle( $titel, $punten ) );
$kop    = sfp_page_config_deelkaart_vorige_kop( 1, array(), 4 );
$GLOBALS['meta'][7]['_wp_attachment_image_alt'] = $kop;
same( true, sfp_page_config_deelkaart_past( $nieuw, $titel, $punten, $kop ), 'Versie 7: zelfde titel en punten' );
same( false, sfp_page_config_deelkaart_past( $nieuw, 'Andere titel', $punten, $kop ), 'Versie 7: andere titel past niet' );
same( false, sfp_page_config_deelkaart_past( $nieuw, $titel, array( 'Een', 'Twee', 'Drie', 'Anders' ), $kop ), 'Versie 7: ander punt past niet' );
same( true, sfp_page_config_deelkaart_past( $oud, $titel, $punten, $kop ), 'Voor versie 7: zelfde punten en kop blijft staan' );
same( false, sfp_page_config_deelkaart_past( $oud, $titel, array( 'Een', 'Twee', 'Drie', 'Anders' ), $kop ), 'Voor versie 7: ander punt past niet' );
same( false, sfp_page_config_deelkaart_past( $oud, 'Andere titel', $punten, '4 dingen om te weten over Andere titel' ), 'Voor versie 7: andere titel past niet' );
same( false, sfp_page_config_deelkaart_past( array( 'controle' => $oud['controle'] ), $titel, $punten, $kop ), 'Zonder beeld past niets' );
same( false, sfp_page_config_deelkaart_past( null, $titel, $punten, $kop ), 'Geen slot' );
same( false, $oud['controle'] === $nieuw['controle'], 'Controlewaarde van versie 7 verschilt van de oude' );

echo $fout ? "FOUT: $fout checks\n" : "OK deelkaart\n";
exit( $fout ? 1 : 0 );
