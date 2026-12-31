<?php
/**
 * Ruimte tussen de blokken in een sectie (sinds 3.95.0, besluit Stephan 17-12-2026):
 * elk kindblok zonder eigen afstand staat 24 px onder het vorige (specificiteit 0,
 * afstandblokken uitgezonderd), en een pijllink in een groep met een eigen
 * blokafstand houdt de afstand van die groep.
 *
 * Gebruik: php tests/sectie-tussenruimte.php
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
function st_check( $v, $wat ) {
    global $ok, $fout;
    if ( $v ) {
        ++$ok;
    } else {
        ++$fout;
        echo "FOUT: $wat\n";
    }
}
$css = preg_replace( '#/\*.*?\*/#s', '', file_get_contents( $root . '/assets/blokken/ruimte.css' ) );
$ct  = '[class*="wp-container-core-group-is-layout-"]:is(.is-layout-flow,.is-layout-constrained)';

st_check( false !== strpos( $css, ':where(.sfp-sectie__binnen>:not(.wp-block-spacer)+:not(.wp-block-spacer)){margin-block-start:24px}' ), '24 px tussen kindblokken, specificiteit 0, zonder afstandblokken' );
st_check( false !== strpos( $css, ':root :is(.sfp-sectie,.sfp-held) p:not(:where(' . $ct . '>.is-style-sfp-pijl)){margin:0}' ), 'alinea-reset slaat de pijllink in een groep over' );
st_check( false !== strpos( $css, ':root :is(.sfp-sectie,.sfp-held) :where(' . $ct . ')>p.is-style-sfp-pijl{margin-inline:0;margin-block-end:0}' ), 'pijllink in een groep: alleen zij- en ondermarge op 0' );
st_check( false !== strpos( $css, ':root :is(.sfp-sectie,.sfp-held) p+p:not(:where(' . $ct . '>.is-style-sfp-pijl)){margin-top:12px}' ), 'p+p 12 px slaat de pijllink in een groep over' );
$basis = file_get_contents( $root . '/assets/blokken/basis.css' );
st_check( false === strpos( $basis, ':root :is(.sfp-sectie,.sfp-held) p{margin:0}' ), 'oude alinea-reset zonder uitzondering is weg uit basis.css' );
st_check( false === strpos( $basis, ':root :is(.sfp-sectie,.sfp-held) p+p{margin-top:12px}' ), 'oude p+p zonder uitzondering is weg uit basis.css' );
$php = file_get_contents( $root . '/includes/blokken.php' );
st_check( false !== strpos( $php, "array_unshift( \$bestanden, 'ruimte', 'basis', 'wie' );" ), 'ruimte laadt altijd direct voor basis' );
st_check( false !== strpos( $php, "return array( 'ruimte', 'basis', 'wie'," ), 'ruimte ook in de editor, voor basis' );

echo "sectie-tussenruimte: $ok goed, $fout fout\n";
exit( $fout ? 1 : 0 );
