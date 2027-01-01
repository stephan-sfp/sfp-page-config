<?php
/**
 * Run with: php tests/css-inline.php
 *
 * Checks the inline CSS of the front end (3.12.0): every front-end stylesheet
 * goes through sfp_page_config_css_inline(), the output is minified and keeps
 * every selector, WP Rocket Remove Unused CSS leaves the inline styles alone,
 * no front-end file enqueues a stylesheet by URL, and review photos are asked
 * at 80 pixels.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
error_reporting( E_ALL );
set_error_handler(
    function ( $severity, $message, $file, $line ) {
        throw new ErrorException( $message, 0, $severity, $file, $line );
    }
);

define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );
define( 'SFP_PAGE_CONFIG_URL', 'https://example.test/wp-content/plugins/sfp-page-config/' );
define( 'SFP_PAGE_CONFIG_VERSION', 'test' );

$GLOBALS['filters'] = array();
$GLOBALS['styles']  = array();

/**
 * Vervangt de registratie van een WordPress-filter.
 *
 * @param string   $hook Naam van de hook.
 * @param callable $cb   Geregistreerde callback.
 */
function add_filter( $hook, $cb ) {
    $GLOBALS['filters'][ $hook ][] = $cb; }

/**
 * Vervangt de registratie van een WordPress-actie.
 *
 * @param string   $hook Naam van de hook.
 * @param callable $cb   Geregistreerde callback.
 */
function add_action( $hook, $cb ) {
    add_filter( $hook, $cb ); }

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $hook  Naam van de hook.
 * @param mixed  $value Te filteren waarde.
 */
function apply_filters( $hook, $value ) {
    foreach ( $GLOBALS['filters'][ $hook ] ?? array() as $cb ) {
        $value = $cb( $value );
    }
    return $value;
}

/**
 * Bootst de controle op de status van een stijlbestand na.
 *
 * @param string $handle Naam van het stijlbestand.
 * @param string $lijst  Lijst waarin het bestand wordt gezocht.
 */
function wp_style_is( $handle, $lijst ) {
    $s = $GLOBALS['styles'][ $handle ] ?? null;
    if ( 'registered' === $lijst ) {
        return null !== $s;
    }
    return null !== $s && ! empty( $s[ $lijst ] );
}

/**
 * Vervangt de registratie van een stijlbestand.
 *
 * @param string $handle Naam van het stijlbestand.
 * @param string $src    Adres van het stijlbestand.
 */
function wp_register_style( $handle, $src ) {
    $GLOBALS['styles'][ $handle ] = array(
        'src'    => $src,
        'inline' => array(),
    );
}

/**
 * Vervangt het laden van een stijlbestand.
 *
 * @param string $handle Naam van het stijlbestand.
 */
function wp_enqueue_style( $handle ) {
    $GLOBALS['styles'][ $handle ]['enqueued'] = true; }

/**
 * Vervangt het toevoegen van inline stijlregels.
 *
 * @param string $handle Naam van het stijlbestand.
 * @param string $css    Stijlregels voor de proef.
 */
function wp_add_inline_style( $handle, $css ) {
    $GLOBALS['styles'][ $handle ]['inline'][] = $css; }

require SFP_PAGE_CONFIG_DIR . 'includes/wp-rocket.php';

$checks = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $expected Verwachte uitkomst.
 * @param mixed  $actual   Werkelijke uitkomst.
 * @param string $message  Omschrijving van de controle.
 * @throws RuntimeException Als de werkelijke waarde afwijkt van de verwachting.
 */
function same( $expected, $actual, $message ) {
    global $checks;
    ++$checks;
    if ( $expected !== $actual ) {
        throw new RuntimeException( $message . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
    }
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Roept de bestaande hook op onder de naam die de plugin verwacht.
$delay = apply_filters( 'rocket_delay_js_exclusions', array() );
same( true, in_array( 'sfpSws', $delay, true ), 'SwS logo controls need their settings before startup' );
same( true, in_array( 'sfp-page-config/assets/blokken/', $delay, true ), 'SwS script starts without delay' );

/**
 * Verzamelt de selectors uit de stijlregels.
 *
 * @param string $css Stijlregels voor de proef.
 */
function selectors( $css ) {
    $css = preg_replace( '#/\*.*?\*/#s', '', $css );
    $css = preg_replace( '/\{[^{}]*\}/', '{}', $css );
    preg_match_all( '/([.#][A-Za-z][\w-]+)/', $css, $m );
    $out = array_unique( $m[1] );
    sort( $out );
    return $out;
}

$bestanden = array(
    'sfp-reading-time'      => 'reading-time.css',
    'sfp-whatsapp'          => 'whatsapp.css',
    'sfp-reviews'           => 'reviews/reviews.css',
    'sfp-page-config-sales' => 'sales-page.css',
    'sfp-tool'              => 'tool/tool.css',
    'sfp-tool-generator'    => 'tool/tool-generator.css',
    'sfp-tool-tekstanalyse' => 'tool/tool-tekstanalyse.css',
    'sfp-tool-kaart'        => 'tool/tool-kaart.css',
    'sfp-tool-printkaarten' => 'tool/tool-printkaarten.css',
    'sfp-longread-nav'      => 'longread-nav.css',
    'sfp-zelftest'          => 'zelftest/zelftest.css',
    'sfp-calculator'        => 'calculator/calculator.css',
    'sfp-home-opening'      => 'home-opening.css',
    'sfp-home-schermen'     => 'home-schermen.css',
    'sfp-home-navigatie'    => 'home-navigatie.css',
    'sfp-home-midden'       => 'home-midden.css',
    'sfp-dienst-opening'    => 'dienst-opening.css',
    'sfp-dienst-inhoud'     => 'dienst-inhoud.css',
    'sfp-dienst-programma'  => 'dienst-programma.css',
    'sfp-dienst-pakketten'  => 'dienst-pakketten.css',
    'sfp-dienst-contact'    => 'dienst-contact.css',
    'sfp-detail-opening'    => 'detail-opening.css',
    'sfp-detail-inhoud'     => 'detail-inhoud.css',
    'sfp-detail-programma'  => 'detail-programma.css',
    'sfp-detail-begroting'  => 'detail-begroting.css',
    'sfp-home-randen'       => 'home-randen.css',
    'sfp-home-bewijs'       => 'home-bewijs.css',
    'sfp-home-beeld'        => 'home-beeld.css',
    'sfp-home-contact'      => 'home-contact.css',
    'sfp-home-pariteit'     => 'home-pariteit.css',
    'sfp-sws-home'          => 'sws-home.css',
    'sfp-sws-opening'       => 'sws-opening.css',
    'sfp-sws-ontwerp5'      => 'sws-ontwerp5.css',
    'sfp-sws-formulier'     => 'sws-formulier.css',
    'sfp-sws-compare'       => 'sws-compare.css',
    'sfp-functies-koppen'   => 'functies-koppen.css',
);

// Every handle that goes inline is known to the exclusion list, and the other way round.
$handles = sfp_page_config_css_inline_handles();
sort( $handles );
$verwacht = array_keys( $bestanden );
sort( $verwacht );
same( $verwacht, $handles, 'inline handles' );

// Remove Unused CSS leaves every inline style alone, and keeps existing exclusions.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Roept de bestaande hook op onder de naam die de plugin verwacht.
$uit = apply_filters( 'rocket_rucss_inline_atts_exclusions', array( 'iets-anders' ) );
same( 'iets-anders', $uit[0], 'existing exclusion kept' );
foreach ( $verwacht as $h ) {
    same( true, in_array( $h . '-inline-css', $uit, true ), 'RUCSS exclusion for ' . $h );
}
// No external exclusion any more: nothing loads as a file on the front end.
same( false, isset( $GLOBALS['filters']['rocket_rucss_external_exclusions'] ), 'no external exclusion' );

// Minified output keeps every selector and contains no comments or newlines.
foreach ( $bestanden as $handle => $bestand ) {
    $bron  = file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/' . $bestand );
    $klein = sfp_page_config_css_bestand( $bestand );
    same( false, strpos( $klein, '/*' ), 'no comment in ' . $bestand );
    same( false, strpos( $klein, "\n" ), 'no newline in ' . $bestand );
    same( false, strpos( $klein, '</' ), 'no closing tag in ' . $bestand );
    same( selectors( $bron ), selectors( $klein ), 'selectors kept in ' . $bestand );
    same( substr_count( preg_replace( '#/\*.*?\*/#s', '', $bron ), '{' ), substr_count( $klein, '{' ), 'rules kept in ' . $bestand );
    same( substr_count( $klein, '{' ), substr_count( $klein, '}' ), 'balanced braces in ' . $bestand );
    same( 0, preg_match( '/url\(\s*[\'"]?(?!data:|https?:|#)/', $klein ), 'no relative url() in ' . $bestand );
    printf( "  %-24s %6d bytes source, %6d bytes inline\n", $bestand, strlen( $bron ), strlen( $klein ) );
}

// The helper registers a handle without a file, enqueues it once, and allows extra inline CSS.
sfp_page_config_css_inline( 'sfp-reviews', 'reviews/reviews.css' );
sfp_page_config_css_inline( 'sfp-reviews', 'reviews/reviews.css' );
same( false, $GLOBALS['styles']['sfp-reviews']['src'], 'no file for sfp-reviews' );
same( true, $GLOBALS['styles']['sfp-reviews']['enqueued'], 'sfp-reviews enqueued' );
same( 1, count( $GLOBALS['styles']['sfp-reviews']['inline'] ), 'CSS added once' );
wp_add_inline_style( 'sfp-reviews', ':root{--x:1}' );
same( 2, count( $GLOBALS['styles']['sfp-reviews']['inline'] ), 'extra inline CSS on the same handle' );

// No front-end file enqueues a stylesheet by URL. Admin and editor files may.
$toegestaan = array( 'beheer.php', 'editor.php', 'onderdeel-tooltips.php' );
foreach ( glob( SFP_PAGE_CONFIG_DIR . 'includes/*.php' ) as $pad ) {
    if ( in_array( basename( $pad ), $toegestaan, true ) ) {
        continue;
    }
    $src = file_get_contents( $pad );
    same( 0, preg_match( '/wp_(enqueue|register)_style\s*\([^;]*(SFP_PAGE_CONFIG_URL|sfp_page_config_asset_url)/s', $src ), 'no stylesheet file in ' . basename( $pad ) );
}

// Review photos at 80 pixels.
$src   = file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/onderdeel-reviews.php' );
$start = strpos( $src, 'function sfp_page_config_reviews_foto(' );
$eind  = strpos( $src, "\n}\n", $start );
// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Laadt alleen de geteste code uit de lokale plugin zonder WordPress op te starten.
eval( substr( $src, $start, $eind - $start + 2 ) );
same( 'https://lh3.googleusercontent.com/a/X=s80-c0x00000000-cc-rp-mo-ba2', sfp_page_config_reviews_foto( 'https://lh3.googleusercontent.com/a/X=s128-c0x00000000-cc-rp-mo-ba2' ), 'photo with suffix' );
same( 'https://lh3.googleusercontent.com/a-/Y=s80', sfp_page_config_reviews_foto( 'https://lh3.googleusercontent.com/a-/Y=s128' ), 'photo without suffix' );
same( 'https://example.com/foto=s128.png', sfp_page_config_reviews_foto( 'https://example.com/foto=s128.png' ), 'other host untouched' );
same( '', sfp_page_config_reviews_foto( '' ), 'empty stays empty' );
$renderer = file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/reviews/class-sfp-reviews-renderer.php' );
same( 0, substr_count( $renderer, "esc_url( \$r['photo'] )" ), 'renderer always resizes' );

// Grens van 10 KB verkleind per voorkantbestand (projectregel). De bekende
// uitzonderingen mogen niet groeien; een nieuw bestand boven 10 KB faalt.
$grens        = 10 * 1024;
$uitzondering = array(
    'tool/tool.css'              => 21000,
    'artikel.css'                => 30000,
    'zelftest/zelftest.css'      => 26000,
    'reviews/reviews.css'        => 15000,
    // Alleen op de calculatorpagina; zelftest-opbouw (besluit 10-11-2026).
    'calculator/calculator.css'  => 16000,
    // Alleen op de pagina van de kaartmaker; indeling voor telefoon en tablet (besluit 14-12-2026).
    'tool/tool-printkaarten.css' => 14000,
);
$voorkant     = array_merge(
    array_values( $bestanden ),
    array_map(
        function ( $p ) {
            return 'blokken/' . basename( $p );
        },
        glob( SFP_PAGE_CONFIG_DIR . 'assets/blokken/*.css' )
    )
);
foreach ( $voorkant as $bestand ) {
    if ( 'blokken/editor.css' === $bestand ) {
        continue;
    }
    $max = isset( $uitzondering[ $bestand ] ) ? $uitzondering[ $bestand ] : $grens;
    $n   = strlen( sfp_page_config_css_bestand( $bestand ) );
    same( true, $n <= $max, "10 KB-grens: $bestand is $n bytes (max $max)" );
}

echo "OK: {$checks} checks\n";
