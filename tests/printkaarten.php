<?php
/**
 * Tests voor de printkaarten, een variant van de generator (3.87.0).
 *
 *   Gebruik: php tests/printkaarten.php
 *
 * Controleert het normaliseren en controleren van de beschrijving, dat een
 * gewone generator er niet door verandert, dat de teksten in nl, en en pt
 * dezelfde plaatshouders hebben, dat de scripts de invoer nergens bewaren
 * of versturen, en draait tests/printkaarten.js (de kaartmotor, node nodig).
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

/**
 * Bootst de controle op een geregistreerde shortcode na.
 *
 * @param string $s Naam van de shortcode.
 */
function shortcode_exists( $s ) {
    return false;
}

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $s Te verwerken tekst.
 */
function esc_html( $s ) {
    return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

/**
 * Vervangt de escaping van een URL in de test.
 *
 * @param string $s Webadres.
 */
function esc_url( $s ) {
    return $s;
}

/** Geeft een sitegegeven uit de testomgeving. */
function get_bloginfo() {
    return 'nl-NL';
}

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $h Naam van de hook.
 * @param mixed  $v Te filteren waarde.
 */
function apply_filters( $h, $v ) {
    return $v;
}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Geeft de taalcode van de testomgeving. */
function get_locale() {
    return 'nl_NL';
}

/**
 * Codeert de testgegevens als JSON.
 *
 * @param mixed $a Te coderen waarde.
 * @param int   $f Opties voor de codering.
 */
function wp_json_encode( $a, $f = 0 ) {
    return json_encode( $a, $f );
}

/**
 * Vervangt het verwijderen van HTML-tags.
 *
 * @param string $s Te verwerken inhoud.
 */
function wp_strip_all_tags( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/** Geeft de taal van de testsite. */
function sfp_page_config_taal() {
    return 'nl';
}
require_once SFP_PAGE_CONFIG_DIR . 'includes/artikel-teksten.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/tool-beschrijving.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/generator.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/tool-printkaarten.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/tool-eerste-scherm.php';

/** Levert de soorten hulpmiddelen voor de test. */
function sfp_page_config_tool_soorten() {
    return array(
        'test'         => 'tool_test',
        'generator'    => 'tool_generator',
        'rekenaar'     => 'tool_rekenaar',
        'checklist'    => 'tool_checklist',
        'tekstanalyse' => 'tool_tekstanalyse',
    );
}

$fouten = 0;
$aantal = 0;

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $cond Te toetsen voorwaarde.
 * @param string $naam Omschrijving van de controle.
 */
function ok( $cond, $naam ) {
    global $fouten, $aantal;
    ++$aantal;
    if ( ! $cond ) {
        ++$fouten;
        echo "FOUT: $naam\n";
    }
}

/* ---------- 1. De beschrijving ---------- */

$ruw = array(
    'versie'       => 1,
    'soort'        => 'generator',
    'variant'      => 'printkaarten',
    'printkaarten' => array(
        'max'         => 40,
        'pdf_kop'     => 'Presentatiekaartjes',
        'start'       => 'Vervang de twee voorbeelden.',
        'voorbeelden' => array(
            array(
                'titel'        => 'De eerste test',
                'steekwoorden' => "gebroken prototype\nbarst bij belasting",
                'regie'        => 'Pauze.',
            ),
            array(
                'titel'        => '<b>Vet</b>',
                'steekwoorden' => "sterker\r\nmateriaal",
                'regie'        => '',
            ),
        ),
    ),
    'acties'       => array(
        'pdf_bestandsnaam' => 'Presentatiekaartjes A7.pdf',
        'mail'             => true,
        'deellink'         => true,
        'duimpjes'         => true,
        'formulier'        => 12,
    ),
);
$b   = sfp_page_config_tool_normaliseer( $ruw );
$c   = sfp_page_config_tool_controleer( $b );
ok( 'printkaarten' === $b['variant'] && 'generator' === $b['soort'], 'variant blijft staan' );
ok( array() === $c['fouten'], 'de beschrijving klopt: ' . implode( ' ', $c['fouten'] ) );
ok( array() === $b['stappen'] && array() === $b['uitvoer'], 'geen stappen en geen uitvoer' );
ok( 2 === count( $b['printkaarten']['voorbeelden'] ) && 40 === $b['printkaarten']['max'], 'voorbeelden en max' );
ok( 'Vet' === $b['printkaarten']['voorbeelden'][1]['titel'], 'geen HTML in een voorbeeld' );
ok( "sterker\nmateriaal" === $b['printkaarten']['voorbeelden'][1]['steekwoorden'], 'regeleinden blijven, als \\n' );
ok( 'presentatiekaartjes-a7' === $b['acties']['pdf_bestandsnaam'], 'bestandsnaam zonder .pdf, spaties en hoofdletters' );
ok( true === $b['acties']['pdf'], 'pdf aan' );
foreach ( array( 'word', 'kopieer', 'deellink', 'mail', 'duimpjes', 'kopieer_kaal' ) as $actie ) {
    ok( false === $b['acties'][ $actie ], 'actie ' . $actie . ' staat altijd uit' );
}
ok( 0 === $b['acties']['formulier'], 'geen formulier' );
ok( count( $c['let_op'] ) >= 4, 'genegeerde acties en het formulier staan bij let op' );
$sv = sfp_page_config_tool_samenvatting( $b );
ok( 'printkaarten' === $sv['variant'] && 2 === $sv['voorbeelden'] && 40 === $sv['max'], 'samenvatting noemt de variant' );
ok( in_array( 'pdf', $sv['acties'], true ) && array() === array_intersect( $sv['acties'], array( 'word', 'kopieer', 'deellink', 'mail', 'duimpjes', 'formulier' ) ), 'samenvatting: alleen de pdf als actie' );
ok( '' === sfp_page_config_tool_eerste_scherm( $b, 1, 'Titel' ), 'geen eerste scherm uit de HTML' );

// Grenzen.
$te_veel                                = $ruw;
$te_veel['printkaarten']['max']         = 99;
$te_veel['printkaarten']['voorbeelden'] = array_fill( 0, 41, array( 'steekwoorden' => 'x' ) );
$bt                                     = sfp_page_config_tool_normaliseer( $te_veel );
ok( 40 === $bt['printkaarten']['max'], 'max hoogstens 40' );
ok( (bool) sfp_page_config_tool_controleer( $bt )['fouten'], 'meer voorbeelden dan max is een fout' );
$leeg                                = $ruw;
$leeg['printkaarten']['voorbeelden'] = array(
    array(
        'titel'        => 'x',
        'steekwoorden' => '  ',
    ),
);
ok( (bool) sfp_page_config_tool_controleer( sfp_page_config_tool_normaliseer( $leeg ) )['fouten'], 'een voorbeeld zonder steekwoorden is een fout' );
$regels                                = $ruw;
$regels['printkaarten']['voorbeelden'] = array( array( 'steekwoorden' => "a\nb\nc\nd\ne" ) );
ok( (bool) sfp_page_config_tool_controleer( sfp_page_config_tool_normaliseer( $regels ) )['fouten'], 'vijf regels steekwoorden is een fout' );
$zonder = $ruw;
unset( $zonder['printkaarten'] );
$bz = sfp_page_config_tool_normaliseer( $zonder );
ok( array() === sfp_page_config_tool_controleer( $bz )['fouten'] && array() === $bz['printkaarten']['voorbeelden'], 'zonder voorbeelden: geen fout, een lege kaart' );
$onbekend = sfp_page_config_tool_controleer(
    sfp_page_config_tool_normaliseer(
        array(
            'soort'   => 'generator',
            'variant' => 'iets',
        )
    )
);
ok( 1 === count( $onbekend['fouten'] ) && false !== strpos( $onbekend['fouten'][0], 'Onbekende variant' ), 'een onbekende variant wordt geweigerd' );
$rekenaar = sfp_page_config_tool_controleer(
    sfp_page_config_tool_normaliseer(
        array(
            'soort'   => 'rekenaar',
            'variant' => 'printkaarten',
        )
    )
);
ok( (bool) $rekenaar['fouten'], 'de variant hoort alleen bij de generator' );
$tekst = sfp_page_config_tool_controleer_tekst( json_encode( $ruw ) );
ok( array() === $tekst['fouten'], 'de beschrijving als JSON-tekst klopt (zoals bij opslaan via REST)' );

// De meegeleverde beschrijving (DPS, Presentatiekaartjes printen op A7).
$voorbeeld = sfp_page_config_tool_controleer_tekst( (string) file_get_contents( __DIR__ . '/printkaarten-voorbeeld.json' ) );
ok( array() === $voorbeeld['fouten'] && array() === $voorbeeld['let_op'], 'tests/printkaarten-voorbeeld.json klopt zonder fouten of let-op-punten' );
$bv = sfp_page_config_tool_normaliseer( json_decode( (string) file_get_contents( __DIR__ . '/printkaarten-voorbeeld.json' ), true ) );
ok( 'presentatiekaartjes-a7' === $bv['acties']['pdf_bestandsnaam'] && 2 === count( $bv['printkaarten']['voorbeelden'] ), 'voorbeeld: bestandsnaam en twee kaarten' );

// De zijkolom voor het voorbeeld (3.87.1): alleen bij de variant.

/**
 * Vervangt de escaping van een HTML-attribuut in de test.
 *
 * @param string $s Te verwerken tekst.
 */
function esc_attr( $s ) {
    return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}
$GLOBALS['sfp_test_beschrijving'] = $b;

/**
 * Levert de omschrijving van het testhulpmiddel.
 *
 * @param int $id ID van het testobject.
 */
function sfp_page_config_tool_beschrijving( $id ) {
    return $GLOBALS['sfp_test_beschrijving'];
}
$zij = sfp_page_config_printkaarten_zijkolom( (object) array( 'ID' => 12 ) );
ok( false !== strpos( $zij, 'class="sfp-artikel__zij sfp-artikel__zij--pk"' ) && false !== strpos( $zij, 'data-sfp-pk-zij="12"' ) && false !== strpos( $zij, 'aria-label="Zo wordt je kaart"' ), 'zijkolom voor het voorbeeld bij de variant' );
$GLOBALS['sfp_test_beschrijving'] = sfp_page_config_tool_normaliseer(
    array(
        'soort'   => 'generator',
        'stappen' => array(),
        'uitvoer' => array(),
    )
);
ok( '' === sfp_page_config_printkaarten_zijkolom( (object) array( 'ID' => 12 ) ), 'geen zijkolom bij een gewone generator' );
// Regel 'Gebaseerd op' alleen bij een zelftest: alleen daar bestaat het uitlegblok waar hij naartoe wijst.
$pk_vorm = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/tool-vorm.php' );
$pk_weer = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/tool-weergave.php' );
ok( false !== strpos( $pk_vorm, 'if ( $b && \'test\' === ( $b[\'soort\'] ?? \'\' ) ) {' ), 'makerskaart: regel Gebaseerd op alleen bij soort test' );
ok( false !== strpos( $pk_weer, 'if ( \'test\' === $b[\'soort\'] ) {' ) && false !== strpos( $pk_weer, '-hoe"><summary>' ), 'uitlegblok bestaat alleen bij soort test' );
ok( 1 === substr_count( $pk_vorm, '-hoe">\'' ), 'makerskaart: de verwijzing staat er nog, een keer' );
// 3.89.0: de titel past in de kolom en de printstappen staan gelijk als ze naast elkaar staan.
$pk_css389 = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool-printkaarten.css' );
$pk_js389  = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten.js' );
ok( false !== strpos( $pk_css389, '.sfp-artikel--pk-zij .sfp-art-titel{overflow-wrap:break-word}' ), 'titel van de kaartmaker loopt nooit de kolom uit' );
ok( false !== strpos( $pk_js389, 'function titelPast(' ) && false !== strpos( $pk_js389, "'.sfp-artikel--pk-zij .sfp-art-titel'" ), 'het script verkleint de titel alleen op de pagina van de kaartmaker' );
ok( false !== strpos( $pk_css389, '@media (min-width:981px){:root .sfp-artikel--pk-zij .sfp-art-inhoud .sfp-stappen>.sfp-stap{margin-top:0}}' ), 'printstappen naast elkaar: gelijke bovenkant, alleen bij de kaartmaker' );
// Auteurskaart van een tool (3.91.3): geen rol onder de naam, zoals bij artikelen; de feitenregel valt
// met zijn eerste bolletje links buiten de kaart, dus de regel moet sterker zijn dan :root .sfp-art-auteur p.
$tv  = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/tool-vorm.php' );
$tcs = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool.css' );
ok( false === strpos( $tv, "'sfp_rol'" ) && false === strpos( $tv, 'esc_html( $rol )' ), 'auteurskaart tool: geen rol onder de naam' );
ok( false !== strpos( $tcs, ':root .sfp-tool-maker .sfp-tool-maker__feiten{' ) && false !== strpos( $tcs, '-22px' ), 'auteurskaart tool: feitenregel wint van de alinearegel van de auteurskaart' );
ok( false === strpos( $tcs, 'sfp-tool-maker h3 small' ), 'auteurskaart tool: geen opmaak meer voor de rol' );
// De indeling (3.88.0): één beslissing in het script, geen breedteregel in de opmaak die meebeslist.
$pk_js  = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten.js' );
$pk_css = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool-printkaarten.css' );
ok( false !== strpos( $pk_js, 'var OMSLAG = 881;' ) && 1 === substr_count( $pk_js, '>= OMSLAG' ), 'de omslag tussen breed en smal staat op een plek' );
ok( false === strpos( $pk_css, '760px' ) && false === strpos( $pk_css, '1025px' ) && false === strpos( $pk_css, '1024px' ), 'geen losse breedteregels van 760 of 1025 px meer' );
ok( false !== strpos( $pk_css, '.sfp-pk--smal' ) && false !== strpos( $pk_css, '.sfp-pk--typen' ) && false !== strpos( $pk_css, '.sfp-pk--breed' ), 'opmaak kent breed, smal en typen' );
foreach ( array( 'tool_pk_veld_kies', 'tool_pk_teller', 'tool_pk_meer', 'tool_pk_klaar_knop', 'tool_pk_laatst', 'tool_pk_plaats' ) as $pk_sleutel ) {
    ok( false !== strpos( $pk_js, "'" . $pk_sleutel . "'" ), 'script gebruikt ' . $pk_sleutel );
}
$css = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool-printkaarten.css' );
ok( false !== strpos( $css, '.sfp-artikel--pk-zij .sfp-artikel__raster' ) && false !== strpos( (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten.js' ), '[data-sfp-pk-zij]' ), 'opmaak en script kennen de zijkolom' );

/* ---------- 2. Een gewone generator verandert niet ---------- */

$gewoon = array(
    'soort'   => 'generator',
    'stappen' => array(
        array(
            'titel'  => 'Een',
            'velden' => array(
                array(
                    'id'    => 'naam',
                    'type'  => 'kort',
                    'label' => 'Naam',
                ),
            ),
        ),
    ),
    'uitvoer' => array(
        array(
            'type'  => 'tekst',
            'kop'   => 'Kop',
            'tekst' => '{naam}',
        ),
    ),
);
$bg     = sfp_page_config_tool_normaliseer( $gewoon );
ok( ! array_key_exists( 'variant', $bg ) && ! array_key_exists( 'printkaarten', $bg ), 'een gewone generator krijgt geen variant' );
ok( array() === sfp_page_config_tool_controleer( $bg )['fouten'], 'een gewone generator klopt nog' );
ok( ! array_key_exists( 'variant', sfp_page_config_tool_samenvatting( $bg ) ), 'samenvatting van een gewone generator ongewijzigd' );
$n_voorbeelden = 0;
foreach ( glob( __DIR__ . '/tool-voorbeelden/*/*.json' ) as $pad ) {
    $data = json_decode( (string) file_get_contents( $pad ), true );
    if ( is_array( $data ) && isset( $data['soort'] ) && in_array( $data['soort'], array( 'generator', 'rekenaar', 'checklist' ), true ) ) {
        ++$n_voorbeelden;
        $bn = sfp_page_config_tool_normaliseer( $data );
        ok( ! array_key_exists( 'variant', $bn ), 'geen variant in ' . basename( $pad ) );
    }
}
ok( $n_voorbeelden > 0, 'bestaande generatoren nagelopen: ' . $n_voorbeelden );

/* ---------- 3. Teksten ---------- */

$alle = sfp_page_config_artikel_teksten();
$pk   = array();
foreach ( array( 'nl', 'en', 'pt' ) as $taal ) {
    $pk[ $taal ] = array();
    foreach ( $alle[ $taal ] as $sleutel => $waarde ) {
        if ( 0 === strpos( $sleutel, 'tool_pk_' ) ) {
            $pk[ $taal ][ $sleutel ] = $waarde;
        }
    }
}
ok( count( $pk['nl'] ) > 50 && array_keys( $pk['nl'] ) === array_keys( $pk['en'] ) && array_keys( $pk['nl'] ) === array_keys( $pk['pt'] ), 'dezelfde sleutels in nl, en en pt' );
foreach ( $pk['nl'] as $sleutel => $waarde ) {
    $plaats = function ( $s ) {
        preg_match_all( '/%(?:\d+\$)?[sd]/', $s, $m );
        sort( $m[0] );
        return $m[0];
    };
    ok( $plaats( $waarde ) === $plaats( $pk['en'][ $sleutel ] ) && $plaats( $waarde ) === $plaats( $pk['pt'][ $sleutel ] ), 'plaatshouders gelijk: ' . $sleutel );
    ok( false === strpos( $waarde . $pk['en'][ $sleutel ] . $pk['pt'][ $sleutel ], "\xE2\x80\x94" ), 'geen em dash: ' . $sleutel );
}
$script = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten.js' ) . (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten-motor.js' );
preg_match_all( "/'(tool_pk_[a-z0-9_]+)'/", $script, $m );
foreach ( array_unique( $m[1] ) as $sleutel ) {
    ok( isset( $pk['nl'][ $sleutel ] ), 'tekst bestaat: ' . $sleutel );
}
foreach ( array( 'titel', 'steekwoorden', 'regie' ) as $veld ) {
    ok( isset( $pk['nl'][ 'tool_pk_' . $veld ], $pk['nl'][ 'tool_pk_' . $veld . '_hulp' ] ), 'opschrift en hulptekst: ' . $veld );
}

/* ---------- 4. De invoer blijft in het tabblad ---------- */

$ui    = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten.js' );
$motor = (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/printkaarten-motor.js' );
$code  = (string) preg_replace( '#/\*.*?\*/#s', '', $ui . $motor );
foreach ( array( 'localStorage', 'sessionStorage', 'indexedDB', 'document.cookie', 'XMLHttpRequest', 'sendBeacon', 'fetch(', 'dataLayer', 'console.', 'tool.bewaar', 'tool.deel', 'tool.mail', 'location.', 'history.', 'navigator.clipboard' ) as $verboden ) {
    ok( false === strpos( $code, $verboden ), 'geen ' . $verboden . ' in de kaartmaker' );
}
ok( 1 === substr_count( $ui, "tool.meet( 'download_pdf' )" ), 'download_pdf op precies één plek, na een gelukte export' );
ok( false === strpos( $ui, "tool.meet( 'start'" ) && false === strpos( $ui, 'tool.afgerond' ) && false === strpos( $ui, 'tool.stap(' ), 'start komt van de motor; geen andere metingen' );
ok( false !== strpos( $ui, "M.soort( 'generator:printkaarten', fabriek )" ), 'meldt zich als variant bij de motor' );
ok( false !== strpos( (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/motor.js' ), "SOORTEN[ this.b.soort + ':' + this.b.variant ]" ), 'de motor kiest de fabriek van de variant' );
ok( ! preg_match( '/#[0-9a-fA-F]{6}\b/', (string) preg_replace( '/#(1E8B45|A4262C)\b/i', '', (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool-printkaarten.css' ) . $code ) ), 'geen merkkleur als hexcode (alleen de functionele kleuren)' );
ok( ! preg_match( '/Nunito|Roboto|Rubik|Archivo/i', $code . (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'assets/tool/tool-printkaarten.css' ) . (string) file_get_contents( SFP_PAGE_CONFIG_DIR . 'includes/tool-printkaarten.php' ) ), 'geen fontnaam in de code' );

/* ---------- 5. De kaartmotor (node) ---------- */

// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- Zoekt Node voor de lokale vergelijking.
$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
if ( '' === $node ) {
    echo "Let op: node ontbreekt, tests/printkaarten.js is niet gedraaid.\n";
} else {
    $uit  = array();
    $code = 0;
    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Voert de lokale Node-controle met afgeschermde argumenten uit.
    exec( escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . '/printkaarten.js' ) . ' 2>&1', $uit, $code );
    ok( 0 === $code, 'tests/printkaarten.js: ' . implode( ' ', array_slice( $uit, -3 ) ) );
}

echo "\n$aantal controles, $fouten fouten\n";
exit( $fouten ? 1 : 0 );
