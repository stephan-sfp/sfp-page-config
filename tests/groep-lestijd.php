<?php
/**
 * Lestijd op de groepskaart en de wachtlijstkaart (3.80.0; sinds 3.82.0 achter
 * de datum in elke dagrij en op de wachtlijstkaart in de rijen Tijd en Waar).
 *
 * Gebruik: php tests/groep-lestijd.php
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

$fout = 0;
$goed = 0;
$is   = function ( $verwacht, $echt, $wat ) use ( &$fout, &$goed ) {
    if ( $verwacht === $echt ) {
        ++$goed;
    } else {
        ++$fout;
        echo "FOUT: $wat\n  verwacht: " . var_export( $verwacht, true ) . "\n  kreeg:    " . var_export( $echt, true ) . "\n"; }
};

// Stubs.
$GLOBALS['inst']    = array();
$GLOBALS['teksten'] = array(
    'tijd_teken'           => '.',
    'tijd_uur'             => 'uur',
    'groep_tijd_scheiding' => '·',
    'groep_rij_tijd'       => 'Tijd',
    'groep_rij_waar'       => 'Waar',
);

/**
 * Geeft een instelling uit de testgegevens.
 *
 * @param string $k Op te vragen sleutel.
 * @param mixed  $d Waarde bij een ontbrekende instelling.
 */
function sfp_page_config_get_setting( $k, $d = '' ) {
    return $GLOBALS['inst'][ $k ] ?? $d; }

/**
 * Geeft de tekst voor de opgegeven sleutel.
 *
 * @param string $k Op te vragen sleutel.
 */
function sfp_page_config_tekst( $k ) {
    return $GLOBALS['teksten'][ $k ] ?? ''; }

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $t Te verwerken tekst.
 */
function esc_html( $t ) {
    return htmlspecialchars( (string) $t, ENT_QUOTES ); }

/**
 * Vervangt de opschoning van een tijdstip.
 *
 * @param string $v Te controleren tijd.
 */
function sfp_page_config_sanitize_time( $v ) {
    $v = str_replace( '.', ':', trim( (string) $v ) );
    if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $v, $m ) || (int) $m[1] > 23 || (int) $m[2] > 59 ) {
        return ''; }
    return sprintf( '%02d:%02d', $m[1], $m[2] );
}

// Alleen de lestijdfuncties uit nlvorm.php laden.
$test_s = file_get_contents( dirname( __DIR__ ) . '/includes/nlvorm.php' );
$van    = strpos( $test_s, 'function sfp_page_config_lestijd_kort(' );
$tot    = strpos( $test_s, '/**', strpos( $test_s, 'function sfp_page_config_wachtlijst_rijen_html(' ) );
// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Laadt alleen de geteste code uit de lokale plugin zonder WordPress op te starten.
eval( substr( $test_s, $van, $tot - $van ) );

$is( '09.00-17.00 uur', sfp_page_config_lestijd_kort( '09:00', '17:00', '.', 'uur' ), 'nl: punt en uur' );
$is( '09:00-17:00', sfp_page_config_lestijd_kort( '09:00', '17:00', ':', '' ), 'en: dubbele punt, geen achtervoegsel' );
$is( '09:30-16:00', sfp_page_config_lestijd_kort( '9.30', '16:00', '', '' ), 'leeg teken wordt dubbele punt, 9.30 wordt 09:30' );
$is( '', sfp_page_config_lestijd_kort( '09:00', '', '.', 'uur' ), 'geen einde: niets' );
$is( '', sfp_page_config_lestijd_kort( 'x', '17:00', '.', 'uur' ), 'ongeldig begin: niets' );

$is( '09.00-17.00 uur', sfp_page_config_groep_lestijd( '09:00', '17:00' ), 'groep met lestijd' );
$is( '', sfp_page_config_groep_lestijd( '', '' ), 'geen groepstijd en geen standaard: geen tijd' );
$GLOBALS['inst'] = array(
    'cursus_tijd_default_start' => '09:00',
    'cursus_tijd_default_eind'  => '17:00',
);
$is( '09.00-17.00 uur', sfp_page_config_groep_lestijd( '', '' ), 'terugval op standaardlestijd' );
$is( '10.00-16.00 uur', sfp_page_config_groep_lestijd( '10:00', '16:00' ), 'groepstijd gaat voor standaard' );
$is( '09.00-17.00 uur', sfp_page_config_groep_lestijd( '10:00', '' ), 'halve groepstijd: standaard' );

// Dagrij (3.82.0): tijd achter de datum, zonder tijd de oude vorm.
$is( '<span>Donderdag 4 februari</span>', sfp_page_config_groep_datum_html( 'Donderdag 4 februari', '' ), 'dagrij zonder tijd ongewijzigd' );
$is( '<span class="sfp-groep__waarde"><span class="sfp-groep__regel"><span class="sfp-groep__datum">Donderdag 4 februari</span><span class="sfp-groep__tijd"><span class="sfp-groep__teken" aria-hidden="true">·</span>09.00-17.00 uur</span></span></span>', sfp_page_config_groep_datum_html( 'Donderdag 4 februari', '09.00-17.00 uur' ), 'dagrij met tijd achter de datum' );

// Wachtlijstkaart (3.82.0): rijen Tijd en Waar.
$is( '<ul class="sfp-groep__data sfp-groep__data--wachtlijst"><li><span class="sfp-groep__dag">Tijd</span><span>09.00-17.00 uur</span></li><li><span class="sfp-groep__dag">Waar</span><span>Utrecht</span></li></ul>', sfp_page_config_wachtlijst_rijen_html( '09.00-17.00 uur', 'Utrecht' ), 'wachtlijst: Tijd en Waar' );
$is( '<ul class="sfp-groep__data sfp-groep__data--wachtlijst"><li><span class="sfp-groep__dag">Waar</span><span>Utrecht</span></li></ul>', sfp_page_config_wachtlijst_rijen_html( '', 'Utrecht' ), 'wachtlijst zonder tijd: alleen Waar' );
$is( '', sfp_page_config_wachtlijst_rijen_html( '', '' ), 'wachtlijst zonder tijd en plaats: niets' );

// Plek in de render: geen losse tijdregel meer, de rijen onder de zin.
$is( 0, substr_count( $test_s, 'sfp_page_config_groep_lestijd_html' ), 'geen losse tijdregel meer' );
$is( 1, substr_count( $test_s, "sfp_page_config_groep_datum_html( trim( \$deel['dag']" ), 'groepskaart: tijd in elke dagrij' );
$is( 1, substr_count( $test_s, "groep_wachtlijst_zin' ) ) . '</p>'\n            . sfp_page_config_wachtlijst_rijen_html( sfp_page_config_groep_lestijd( '', '' ), \$info['plaats'] )" ), 'wachtlijstkaart: rijen onder de zin' );

// Groepskaart (3.83.0): plaats als rij Waar, geen losse plaatsregel.
$is( 1, substr_count( $test_s, "sfp_page_config_tekst( 'groep_rij_waar' ) ) . '</span><span>' . esc_html( \$info['plaats'] )" ), 'groepskaart: rij Waar' );
$is( 0, substr_count( $test_s, "<p class=\"sfp-groep__meta\">' . esc_html( \$info['plaats'] )" ), 'geen losse plaatsregel meer' );

// Tekst bestaat in drie talen.
$t = file_get_contents( dirname( __DIR__ ) . '/includes/teksten.php' );
foreach ( array( 'groep_tijd_scheiding', 'groep_rij_tijd', 'groep_rij_waar' ) as $k ) {
    $is( 1, preg_match( "/'$k'\\s*=> array\\([^)]*'nl'\\s*=> '[^']+',[^)]*'en'\\s*=> '[^']+',[^)]*'pt'\\s*=> '[^']+'/s", $t ), "$k in nl, en, pt" );
}
$is( 1, preg_match( "/'tijd_teken'\\s*=> array\\([^)]*'nl'\\s*=> '\\.',[^)]*'en'\\s*=> ':',[^)]*'pt'\\s*=> ':'/s", $t ), 'tijd_teken in nl, en, pt' );

echo "groep-lestijd: $goed goed, $fout fout\n";
exit( $fout ? 1 : 0 );
