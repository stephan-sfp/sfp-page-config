<?php
/**
 * Held, stappen en verwante kaarten (sinds 3.96.0, besluit Stephan 19-12-2026):
 * - het langste woord van de H1 past in elke held en op elke breedte: de kolom
 *   wordt vanaf 1251 px niet meer smaller en het script laat de H1 krimpen;
 * - meer dan een alinea in de held staat onder elkaar;
 * - onder 981 px geen lijn boven de eerste stap (besluit 17-11-2026);
 * - de verwante kaarten volgen de breedte van het blok en breken lange woorden af.
 *
 * Gebruik: php tests/held-lang-woord.php
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

$root = dirname( __DIR__ );
$ok   = 0;
$fout = 0;

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $v   Te toetsen voorwaarde.
 * @param string $wat Omschrijving van de controle.
 */
function hl_check( $v, $wat ) {
    global $ok, $fout;
    if ( $v ) {
        ++$ok;
    } else {
        ++$fout;
        echo "FOUT: $wat\n";
    }
}
$lees = function ( $pad ) use ( $root ) {
    return preg_replace( '#/\*.*?\*/#s', '', file_get_contents( $root . '/' . $pad ) );
};

// Kolom: vast 516 px vanaf 1251 px, geen breedte meer die met het venster krimpt.
$held = $lees( 'assets/blokken/held.css' );
hl_check( false !== strpos( $held, ':root .sfp-held__binnen>:is(h1,p,.wp-block-buttons){max-width:516px}' ), 'kolom 516 px vanaf 1251 px' );
hl_check( false === strpos( $held, 'max-width:calc(46vw' ), 'geen kolom meer die smaller wordt bij een breder venster' );

// Alinea's onder elkaar: elk raster met "intro" heeft de rijen intro2 tot en met intro6.
foreach ( array( 'assets/blokken/held.css', 'assets/blokken/held-gesplitst.css', 'assets/blokken/nlvorm-home.css' ) as $pad ) {
    preg_match_all( '/grid-template-areas:([^;}]+)/', $lees( $pad ), $m );
    foreach ( $m[1] as $areas ) {
        if ( false === strpos( $areas, '"intro"' ) ) {
            continue;
        }
        $plat = str_replace( ' ', '', $areas );
        hl_check( false !== strpos( $plat, '"intro""intro2""intro3""intro4""intro5""intro6"' ), $pad . ': raster zonder extra alinearijen: ' . $areas );
    }
}
foreach ( array( 2, 3, 4, 5 ) as $n ) {
    hl_check( false !== strpos( $held, '>p:not([class*="sfp-held__"]):nth-of-type(' . $n . '){grid-area:intro' . $n . '}' ), 'alinea ' . $n . ' heeft een eigen rij' );
}
hl_check( false !== strpos( $held, ':nth-of-type(n+6){grid-area:intro6}' ), 'alinea 6 en verder in de laatste rij' );
hl_check( false !== strpos( $held, ':nth-of-type(n+2){margin-top:12px}' ), '12 px tussen de alinea\'s' );

// Script: elke held, elke breedte, afbreekregel uit, ondergrens 16 px.
$php = file_get_contents( $root . '/includes/nlvorm.php' );
hl_check( false !== strpos( $php, 'function p(){document.querySelectorAll(".sfp-held h1")' ), 'script geldt voor elke held' );
hl_check( false === strpos( $php, 'if(innerWidth>700)return;' ), 'script niet meer alleen tot 700 px' );
hl_check( false !== strpos( $php, 'h.style.setProperty("overflow-wrap","normal","important")' ), 'woord breekt niet meer af' );
hl_check( false !== strpos( $php, 'while(b()&&f>16)' ), 'ondergrens 16 px' );
$blokken = file_get_contents( $root . '/includes/blokken.php' );
$start   = strpos( $blokken, 'function sfp_page_config_render_held(' );
$foto    = strpos( $blokken, "if ( 'foto' === \$variant", $start );
$merk    = strpos( $blokken, 'sfp_page_config_nlvorm_kap_nodig( true );', $start );
hl_check( false !== $merk && $merk < $foto, 'elke heldvariant markeert het script, voor de eerste return' );

// Stappen.
$stap = $lees( 'assets/blokken/stappen.css' );
hl_check( false !== strpos( $stap, '@media (max-width:980px){:root .sfp-stappen:not(.sfp-uitkomsten)>.sfp-stap:first-child{border-top:0;padding-top:0}}' ), 'geen lijn boven stap 1 onder 981 px, uitkomsten uitgezonderd' );

// Verwante kaarten.
$art = $lees( 'assets/artikel.css' );
hl_check( false !== strpos( $art, '.sfp-verwant{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:12px}' ), 'kolommen volgen de blokbreedte' );
hl_check( false === strpos( $art, '.sfp-verwant{display:grid;grid-template-columns:repeat(3,' ), 'geen vaste drie kolommen meer' );
hl_check( false !== strpos( $art, '.sfp-verwant__item :is(b,span,small){min-width:0;overflow-wrap:break-word}' ), 'lange woorden breken binnen de kaart' );

echo ( $fout ? "$fout fout, " : '' ) . "$ok goed\n";
exit( $fout ? 1 : 0 );
