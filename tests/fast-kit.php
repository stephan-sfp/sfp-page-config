<?php
/**
 * Tests voor 3.55.0, FAST-kit: filter deelzin (PHP en JS gelijk), de nieuwe
 * velden suggesties, zin, aanbevolen_label en aanbevolen_als blijven bewaard
 * na het opschonen, en volledig scherm staat standaard aan bij een kaart.
 *
 * Draaien: php tests/fast-kit.php (node nodig voor de vergelijking met JS).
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
    return 'sureforms' === $s;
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

/** Geeft de taal van de testsite. */
function sfp_page_config_taal() {
    return 'nl';
}
require_once SFP_PAGE_CONFIG_DIR . 'includes/artikel-teksten.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/tool-beschrijving.php';
require_once SFP_PAGE_CONFIG_DIR . 'includes/generator.php';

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

/**
 * Bereidt de testgegevens voor op verwerking in JavaScript.
 *
 * @param array $b Gegevens van het hulpmiddel.
 */
function sfp_page_config_tool_voor_browser_test( array $b ) {
    $b = json_decode( json_encode( $b ), true );
    unset( $b['mail'], $b['genegeerd'] );
    return $b['stappen'][2]['velden'][0]['opties'][0]['aanbevolen_als'] ?? null;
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

/* ---------- 1. Filter deelzin ---------- */
$gevallen = array(
    'They approve the pilot.'        => 'they approve the pilot',
    'they approve the pilot'         => 'they approve the pilot',
    'Wat werkt er beter?!  '         => 'wat werkt er beter',
    'KPI-rapport wordt goedgekeurd.' => 'KPI-rapport wordt goedgekeurd',
    'Ótima ideia...'                 => 'ótima ideia',
    'I sign up.'                     => 'I sign up',
    'In the end they agree.'         => 'in the end they agree',
    ''                               => '',
    '...'                            => '',
);
foreach ( $gevallen as $in => $uit ) {
    ok( sfp_page_config_generator_deelzin( $in ) === $uit, "deelzin PHP: '$in' wordt '$uit', kreeg '" . sfp_page_config_generator_deelzin( $in ) . "'" );
}
// JS gelijk aan PHP: generator-bouw.js in node met een kleine motor-stub.
$js = sys_get_temp_dir() . '/sfp-fast-kit-' . getmypid() . '.js';
file_put_contents( $js, 'global.window={sfpToolMotor:{t:function(s){return s;},el:function(){},alineas:function(){return [];}}};global.document={};require(' . json_encode( SFP_PAGE_CONFIG_DIR . 'assets/tool/generator-bouw.js' ) . ');var D=window.sfpToolMotor.generatorDelen;var g=' . json_encode( array_keys( $gevallen ) ) . ';console.log(JSON.stringify(g.map(D.deelzin)));' );
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- Voert de lokale Node-controle met afgeschermde argumenten uit.
$uit_js = json_decode( (string) shell_exec( 'node ' . escapeshellarg( $js ) . ' 2>&1' ), true );
unlink( $js );
ok( is_array( $uit_js ), 'JS deelzin draait in node' );
if ( is_array( $uit_js ) ) {
    ok( array_values( $gevallen ) === $uit_js, 'deelzin JS gelijk aan PHP: ' . json_encode( $uit_js ) );
}

/* ---------- 2. Nieuwe velden blijven bewaard ---------- */
$b    = sfp_page_config_tool_normaliseer(
    array(
        'soort'         => 'generator',
        'resultaat_kop' => '{verb} so that {res}.',
        'weergave'      => array(
            'modus'   => 'kaart',
            'groepen' => array(
                array(
                    'letter'  => 'F',
                    'naam'    => 'Doel',
                    'stappen' => 3,
                ),
            ),
        ),
        'stappen'       => array(
            array(
                'titel'  => 'A',
                'velden' => array(
                    array(
                        'id'        => 'verb',
                        'type'      => 'keuze',
                        'verplicht' => true,
                        'opties'    => array(
                            array(
                                'waarde' => 'Inform',
                                'tekst'  => 'Inform',
                            ),
                            array(
                                'waarde' => 'Persuade',
                                'tekst'  => 'Persuade',
                            ),
                        ),
                    ),
                ),
            ),
            array(
                'titel'  => 'B',
                'velden' => array(
                    array(
                        'id'         => 'res',
                        'type'       => 'kort',
                        'zin'        => true,
                        'suggesties' => array(
                            'een',
                            array(
                                'tekst' => 'twee',
                                'als'   => array(
                                    'veld' => 'verb',
                                    'is'   => 'Inform',
                                ),
                            ),
                            array( 'geen tekst' => 1 ),
                            '',
                        ),
                    ),
                ),
            ),
            array(
                'titel'  => 'C',
                'velden' => array(
                    array(
                        'id'               => 'estr',
                        'type'             => 'keuze',
                        'aanbevolen_label' => 'Advised for {verb|bank:praat}',
                        'opties'           => array(
                            array(
                                'waarde'         => 'wsn',
                                'tekst'          => 'What',
                                'aanbevolen_als' => array(
                                    'veld' => 'verb',
                                    'in'   => array( 'Inform' ),
                                ),
                            ),
                            array(
                                'waarde' => 'p',
                                'tekst'  => 'Problem',
                            ),
                        ),
                    ),
                ),
            ),
        ),
    )
);
$res  = $b['stappen'][1]['velden'][0];
$estr = $b['stappen'][2]['velden'][0];
ok( true === ( $res['zin'] ?? null ), 'zin true blijft' );
ok(
    array(
        array( 'tekst' => 'een' ),
        array(
            'tekst' => 'twee',
            'als'   => array(
                'veld' => 'verb',
                'is'   => 'Inform',
            ),
        ),
    ) === ( $res['suggesties'] ?? null ),
    'suggesties: tekst en voorwaarde, lege en ongeldige weg'
);
ok( 'Advised for {verb|bank:praat}' === ( $estr['aanbevolen_label'] ?? null ), 'aanbevolen_label blijft' );
ok(
    array(
        'veld' => 'verb',
        'in'   => array( 'Inform' ),
    ) === ( $estr['opties'][0]['aanbevolen_als'] ?? null ),
    'aanbevolen_als op de optie blijft'
);
ok( ! isset( $estr['opties'][1]['aanbevolen_als'] ), 'zonder aanbevolen_als geen sleutel' );
ok( true === ( $b['weergave']['volledig'] ?? null ), 'volledig scherm standaard aan' );
$uit = sfp_page_config_tool_normaliseer(
    array(
        'soort'    => 'generator',
        'weergave' => array(
            'modus'    => 'kaart',
            'volledig' => false,
        ),
        'stappen'  => array(
            array(
                'titel'  => 'A',
                'velden' => array(
                    array(
                        'id'   => 'x',
                        'type' => 'kort',
                    ),
                ),
            ),
        ),
    )
);
ok( false === ( $uit['weergave']['volledig'] ?? null ), 'volledig scherm uit te zetten' );

/* ---------- 3. Filter in een sjabloon ---------- */
ok(
    'Inform so that they approve the pilot.' === sfp_page_config_generator_vul(
        '{verb} so that {res|deelzin}.',
        $b,
        array(
            'verb' => 'Inform',
            'res'  => 'They approve the pilot.',
        )
    ),
    'filter deelzin in vul'
);

/* ---------- 4. Voorwaarde als formule in tekst (3.83.1) ---------- */
$b4   = sfp_page_config_tool_normaliseer(
    array(
        'soort'   => 'generator',
        'stappen' => array(
            array(
                'titel'  => 'A',
                'velden' => array(
                    array(
                        'id'     => 'verb',
                        'type'   => 'keuze',
                        'opties' => array(
                            array(
                                'waarde' => 'Persuade',
                                'tekst'  => 'Persuade',
                            ),
                            array(
                                'waarde' => 'Instruct',
                                'tekst'  => 'Instruct',
                            ),
                            array(
                                'waarde' => 'Activate',
                                'tekst'  => 'Activate',
                            ),
                            array(
                                'waarde' => 'Inform',
                                'tekst'  => 'Inform',
                            ),
                        ),
                    ),
                ),
            ),
            array(
                'titel'  => 'B',
                'velden' => array(
                    array(
                        'id'         => 'tema',
                        'type'       => 'kort',
                        'suggesties' => array(
                            array(
                                'tekst' => 'P',
                                'als'   => 'verb = "Persuade"',
                            ),
                            array(
                                'tekst' => 'leeg',
                                'als'   => '   ',
                            ),
                            array(
                                'tekst' => 'object',
                                'als'   => array(
                                    'veld' => 'verb',
                                    'is'   => 'Inform',
                                ),
                            ),
                        ),
                    ),
                ),
            ),
            array(
                'titel'  => 'C',
                'velden' => array(
                    array(
                        'id'               => 'estr',
                        'type'             => 'keuze',
                        'aanbevolen_label' => 'Fits your goal',
                        'opties'           => array(
                            array(
                                'waarde'         => 'problem',
                                'tekst'          => 'Problem, analysis, solution',
                                'aanbevolen_als' => 'verb = "Persuade"',
                            ),
                            array(
                                'waarde'         => 'wsn',
                                'tekst'          => 'What, so what, now what',
                                'aanbevolen_als' => ' verb = "Instruct" of verb = "Activate" ',
                            ),
                            array(
                                'waarde'         => 'x',
                                'tekst'          => 'X',
                                'aanbevolen_als' => 12,
                            ),
                        ),
                    ),
                ),
            ),
        ),
    )
);
$sug4 = $b4['stappen'][1]['velden'][0]['suggesties'];
$opt4 = $b4['stappen'][2]['velden'][0]['opties'];
ok( array( 'formule' => 'verb = "Persuade"' ) === ( $opt4[0]['aanbevolen_als'] ?? null ), 'aanbevolen_als in tekst wordt formule' );
ok( array( 'formule' => 'verb = "Instruct" of verb = "Activate"' ) === ( $opt4[1]['aanbevolen_als'] ?? null ), 'aanbevolen_als met of, spaties weg' );
ok( ! isset( $opt4[2]['aanbevolen_als'] ), 'aanbevolen_als als getal: geen sleutel' );
ok( array( 'formule' => 'verb = "Persuade"' ) === ( $sug4[0]['als'] ?? null ), 'als op suggestie in tekst wordt formule' );
ok( ! isset( $sug4[1]['als'] ), 'lege als op suggestie: geen sleutel' );
ok(
    array(
        'veld' => 'verb',
        'is'   => 'Inform',
    ) === ( $sug4[2]['als'] ?? null ),
    'als als object blijft'
);
ok( array( 'formule' => 'verb = "Persuade"' ) === sfp_page_config_tool_voor_browser_test( $b4 ), 'naar de browser blijft de formule staan' );
$gevallen4 = array(
    'Persuade' => array( true, false ),
    'Instruct' => array( false, true ),
    'Activate' => array( false, true ),
    'Inform'   => array( false, false ),
);
foreach ( $gevallen4 as $doel => $verwacht ) {
    $a4 = array( 'verb' => $doel );
    ok( sfp_page_config_generator_klopt( $b4, $a4, $opt4[0]['aanbevolen_als'] ) === $verwacht[0], "PHP: problem bij $doel" );
    ok( sfp_page_config_generator_klopt( $b4, $a4, $opt4[1]['aanbevolen_als'] ) === $verwacht[1], "PHP: wsn bij $doel" );
}
$js4 = sys_get_temp_dir() . '/sfp-fast-kit4-' . getmypid() . '.js';
file_put_contents( $js4, 'global.window={sfpToolMotor:{t:function(s){return s;},el:function(){},alineas:function(){return [];}}};global.document={};require(' . json_encode( SFP_PAGE_CONFIG_DIR . 'assets/tool/generator-bouw.js' ) . ');var D=window.sfpToolMotor.generatorDelen;var b=' . wp_json_encode( $b4 ) . ';var o=b.stappen[2].velden[0].opties;var uit={};["Persuade","Instruct","Activate","Inform"].forEach(function(d){uit[d]=[D.klopt(b,{verb:d},o[0].aanbevolen_als,null),D.klopt(b,{verb:d},o[1].aanbevolen_als,null)];});console.log(JSON.stringify(uit));' );
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- Voert de lokale Node-controle met afgeschermde argumenten uit.
$uit_js4 = json_decode( (string) shell_exec( 'node ' . escapeshellarg( $js4 ) . ' 2>&1' ), true );
unlink( $js4 );
ok( $gevallen4 === $uit_js4, 'JS klopt gelijk aan verwachting: ' . json_encode( $uit_js4 ) );

echo "$aantal controles, $fouten fouten\n";
exit( $fouten ? 1 : 0 );
