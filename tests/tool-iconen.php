<?php
/**
 * Run with: php tests/tool-iconen.php
 *
 * Het eerste toolscherm (3.22.1) tekent dezelfde pictogrammen als de motor:
 * de lijst komt uit assets/tool/generator-bouw.js, met alleen SVG-vormen.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );
$GLOBALS['kses'] = null;

/**
 * Vervangt de controle op toegestane HTML.
 *
 * @param string $s          Te verwerken inhoud.
 * @param array  $toegestaan Toegestane HTML-elementen.
 */
function wp_kses( $s, $toegestaan ) {
    $GLOBALS['kses'] = $toegestaan;
    return strip_tags( $s, '<' . implode( '><', array_keys( $toegestaan ) ) . '>' );
}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}
$src   = file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/tool-eerste-scherm.php' );
$start = strpos( $src, 'function sfp_page_config_tool_iconen(' );
// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Laadt alleen de geteste code uit de lokale plugin zonder WordPress op te starten.
eval( substr( $src, $start, strpos( $src, "\n}\n", $start ) - $start + 2 ) );

$checks = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $e Verwachte uitkomst.
 * @param mixed  $a Werkelijke uitkomst.
 * @param string $m Omschrijving van de controle.
 * @throws RuntimeException Als de werkelijke waarde afwijkt van de verwachting.
 */
function same( $e, $a, $m ) {
    global $checks;
    ++$checks;
    if ( $e !== $a ) {
        throw new RuntimeException( $m . ': expected ' . var_export( $e, true ) . ', got ' . var_export( $a, true ) );
    }
}

$js = file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/generator-bouw.js' );
preg_match( '/var ICONEN = \{(.*?)\n\s*\};/s', $js, $blok );
preg_match_all( '/^\s*([a-z]+):/m', $blok[1], $m );
$iconen = sfp_page_config_tool_iconen();
same( $m[1], array_keys( $iconen ), 'zelfde namen als de motor' );
same( true, count( $iconen ) >= 10, 'minstens tien pictogrammen' );
foreach ( $iconen as $naam => $svg ) {
    same( 1, preg_match( '/^(<(path|circle)\b[^<>]*\/>)+$/', $svg ), 'alleen vormen in ' . $naam );
}
same( array( 'path', 'circle' ), array_keys( $GLOBALS['kses'] ), 'alleen path en circle toegestaan' );
same( true, false !== strpos( $src, '$iconen[ $o[\'icoon\'] ]' ), 'tegel gebruikt de lijst' );

echo "OK: {$checks} checks\n";
