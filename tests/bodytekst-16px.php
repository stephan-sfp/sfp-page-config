<?php
/**
 * Run with: php tests/bodytekst-16px.php
 *
 * Bodytekst is overal 16 px (3.86.0, besluit Stephan 12-12-2026, branding.md
 * Typografie). Controleert de regels die daarvoor zijn aangepast en dat de
 * reviews in een tab hun eigen maat houden.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
$test_map = dirname( __DIR__ ) . '/assets/';
$goed     = 0;
$fout     = 0;

/**
 * Leest de stijlregels voor de controle.
 *
 * @param string $bestand Bestandspad.
 */
function bt_css( $bestand ) {
    global $test_map;
    return preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $test_map . $bestand ) );
}

/**
 * Leest de maat bij een CSS-selector.
 *
 * @param string $css      Stijlregels voor de proef.
 * @param string $selector Te onderzoeken selector.
 */
function bt_maat( $css, $selector ) {
    if ( preg_match( '~(?:^|\})\s*' . preg_quote( $selector, '~' ) . '\{([^}]*)\}~', $css, $m ) && preg_match( '~font-size:([^;}]+)~', $m[1], $f ) ) {
        return trim( $f[1] );
    }
    return null;
}

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $ok   Te toetsen voorwaarde.
 * @param string $naam Omschrijving van de controle.
 */
function bt_check( $ok, $naam ) {
    global $goed, $fout;
    if ( $ok ) {
        ++$goed;
    } else {
        ++$fout;
        echo "FOUT: $naam\n";
    }
}
$regels = array(
    array( 'blokken/basis.css', ':root .sfp-sectie' ),
    array( 'artikel.css', '.sfp-artikel__kolom' ),
    array( 'blokken/nlvorm-inhoud.css', ':root .sfp-uitkomsten>.sfp-stap p' ),
    array( 'blokken/nlvorm-held.css', ':root:has(.sfp-held--wit) .sfp-sectie__binnen>h2+p:not([class*="is-style-"])' ),
    array( 'blokken/kolommen.css', ':root .sfp-kolommen.sfp-kolommen--boeking>.sfp-kolom:first-child>p:not([class*="is-style-"])' ),
    array( 'blokken/nlvorm-coach.css', ':root .sfp-kolommen--pakketten .sfp-lijst--vink li' ),
    array( 'blokken/uitklap.css', ':root .sfp-uitklap--kaart .sfp-uitklap__inhoud>p' ),
    array( 'artikel.css', ':root .sfp-art-promo p' ),
    array( 'blokken/uitklap.css', ':root .sfp-uitklap--groot .sfp-uitklap__inhoud' ),
    array( 'blokken/tabs.css', ':root .sfp-tabpaneel p' ),
    array( 'blokken/lijst.css', ':root .sfp-lijst--letters li' ),
);
foreach ( $regels as $r ) {
    bt_check( '16px' === bt_maat( bt_css( $r[0] ), $r[1] ), $r[1] . ' is 16 px' );
}
$inhoud = bt_css( 'blokken/nlvorm-inhoud.css' );
bt_check( (bool) preg_match( '~:root \.sfp-lijst--rij li\{[^}]*padding:14px 14px 14px 42px;font-size:15px~', $inhoud ), 'lijst op een rij blijft 15 px (3.86.1, anders breken de vakjes)' );
bt_check( '16px' === bt_maat( bt_css( 'blokken/nlvorm-over.css' ), ':root .sfp-tabs--kaart .sfp-tabpaneel p' ), 'tabs als kaart is 16 px' );
bt_check( false !== strpos( (string) file_get_contents( dirname( __DIR__ ) . '/includes/formulierregel.php' ), 'margin:24px 0 0;font-size:16px;' ), 'regel onder formulieren is 16 px' );
$held = bt_css( 'blokken/nlvorm-held.css' );
bt_check( false !== strpos( $held, '.sfp-sectie__binnen>h2+p:not([class*="is-style-"]){margin-top:18px;font-size:16px}' ), 'alinea onder de sectiekop: marge en 16 px, zonder maximumbreedte, in het deel van de witte held (3.91.2)' );
bt_check( false !== strpos( $held, '.sfp-sectie__binnen>.is-style-sfp-label+h2{margin-top:18px}' ), 'labelregel staat in het deel van de witte held (3.86.2)' );
bt_check( false === strpos( $held, '62ch' ), 'geen 62ch meer in nlvorm-held (3.91.2)' );
bt_check( false === strpos( $inhoud, '.sfp-sectie__binnen>h2+p:not(' ), 'alinearegel staat niet meer in nlvorm-inhoud (3.86.2)' );
bt_check( false === strpos( bt_css( 'blokken/merkwaarden.css' ), 'zin{margin:0;font-weight:700;font-size:18px;line-height:1.4;color:var(--sfp-b-primair);text-wrap:balance' ) && 3 === preg_match_all( '~sfp-mw__(kernzin|vraag|slotzin)\{[^}]*text-wrap:pretty~', bt_css( 'blokken/merkwaarden.css' ) ), 'kernzin, kaartvraag en slotzin van de merkwaarden breken gewoon af (3.86.2)' );
bt_check( (bool) preg_match( '~\.sfp-calc-intro\{[^}]*text-wrap:pretty~', bt_css( 'calculator/calculator.css' ) ), 'intro van de calculator breekt gewoon af (3.86.2)' );
bt_check( '18px' === bt_maat( bt_css( 'blokken/tabs.css' ), ':root .sfp-tabpaneel .sfp-review-kaart__tekst p' ), 'review in een tab blijft 18 px' );
bt_check( false !== strpos( bt_css( 'blokken/review-kaart.css' ), 'font-size:21px' ), 'reviewkaart blijft 21 px' );
echo "bodytekst-16px: $goed goed, $fout fout\n";
exit( $fout ? 1 : 0 );
