<?php
/**
 * Tests voor de banner (3.17.0); stubs gelijk aan tests/wachtlijst.php.
 * Oorspronkelijk: tests voor de wachtlijst (3.17.0): toekomstige groepen, [cursus_datum] met
 * wachtlijsttekst en intro, [cursus_tijd] met dezelfde nummering, het wisselen
 * van het formulier en de klassen sfp-met-data en sfp-zonder-data. Met kleine
 * WordPress-stubs. Elk scenario gebruikt een eigen post_id, want de code
 * onthoudt per post_id wat hij al las.
 *
 * Draaien: php tests/banner.php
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

/* ---------- Stubs ---------- */

$GLOBALS['options']     = array( 'sfp_settings' => array() );
$GLOBALS['meta']        = array();
$GLOBALS['types']       = array(
    501 => 'sureforms_form',
    502 => 'sureforms_form',
    503 => 'page',
);
$GLOBALS['test_status'] = array(
    501 => 'publish',
    502 => 'publish',
    503 => 'publish',
);
$GLOBALS['vandaag']     = '2026-10-28';
$GLOBALS['pagina']      = 0;
$GLOBALS['admin']       = false;

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $d Waarde bij een ontbrekende optie.
 */
function get_option( $k, $d = false ) {
    return $GLOBALS['options'][ $k ] ?? $d;
}

/**
 * Bewaart een optie in de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $v Nieuwe waarde.
 */
function update_option( $k, $v ) {
    $GLOBALS['options'][ $k ] = $v;
    return true;
}

/**
 * Leest een tijdelijke testwaarde.
 *
 * @param string $k Op te vragen sleutel.
 */
function get_transient( $k = '' ) {
    return 'sfp_dashboard_pages_training' === $k ? ( $GLOBALS['training_ids'] ?? false ) : false;
}

/** Bewaart een tijdelijke waarde voor de test. */
function set_transient() {
    return true;
}

/** Verwijdert de tijdelijke testwaarde. */
function delete_transient() {
    return true;
}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}

/** Vervangt de registratie van een shortcode. */
function add_shortcode() {}

/** Bootst de controle op een geregistreerde shortcode na. */
function shortcode_exists() {
    return false;
}

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $hook  Naam van de hook.
 * @param mixed  $value Te filteren waarde.
 */
function apply_filters( $hook, $value ) {
    return $value;
}

/** Geeft aan of de proef in de beheeromgeving draait. */
function is_admin() {
    return $GLOBALS['admin'];
}

/** Geeft aan of de proef een enkel bericht betreft. */
function is_singular() {
    return (bool) $GLOBALS['pagina'];
}

/** Geeft het ID van het huidige testobject. */
function get_queried_object_id() {
    return $GLOBALS['pagina'];
}

/** Geeft het ID van het huidige testobject. */
function get_the_id() {
    return $GLOBALS['pagina'];
}

/** Geeft de taalcode van de testomgeving. */
function get_locale() {
    return 'nl_NL';
}

/**
 * Vervangt de opschoning van een tekstveld.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_text_field( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/**
 * Vervangt de opschoning van een tekst met regeleinden.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_textarea_field( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/**
 * Vervangt de opschoning van een e-mailadres.
 *
 * @param string $s Te controleren e-mailadres.
 */
function sanitize_email( $s ) {
    return (string) $s;
}

/**
 * Vervangt de opschoning van een sleutel.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_key( $s ) {
    return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) );
}

/**
 * Zet een testwaarde om in een geheel getal zonder teken.
 *
 * @param mixed $n Te verwerken getal.
 */
function absint( $n ) {
    return abs( (int) $n );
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
 * Vervangt de escaping van een HTML-attribuut in de test.
 *
 * @param string $s Te verwerken tekst.
 */
function esc_attr( $s ) {
    return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

/**
 * Formatteert een datum in de testomgeving.
 *
 * @param string $format Gewenste datumnotatie.
 * @param int    $ts     Unix-tijdstempel.
 */
function wp_date( $format, $ts = null ) {
    return 'Y-m-d' === $format && null === $ts ? $GLOBALS['vandaag'] : gmdate( $format, null === $ts ? time() : $ts );
}

/**
 * Formatteert een datum in de testomgeving.
 *
 * @param string $format Gewenste datumnotatie.
 * @param int    $ts     Unix-tijdstempel.
 */
function date_i18n( $format, $ts = false ) {
    return gmdate( $format, $ts ? $ts : time() );
}

/**
 * Geeft het berichttype uit de testgegevens.
 *
 * @param int $id ID van het testobject.
 */
function get_post_type( $id ) {
    return $GLOBALS['types'][ $id ] ?? false;
}

/**
 * Geeft de status van een testbericht.
 *
 * @param int $id ID van het testobject.
 */
function get_post_status( $id ) {
    return $GLOBALS['test_status'][ $id ] ?? false;
}

/**
 * Vervangt het opvragen van berichtmetadata.
 *
 * @param int    $id     ID van het testobject.
 * @param string $key    Op te vragen sleutel.
 * @param bool   $single Of één waarde wordt opgevraagd.
 */
function get_post_meta( $id, $key = '', $single = false ) {
    return $GLOBALS['meta'][ $id ][ $key ] ?? '';
}

/**
 * Codeert de testgegevens als JSON.
 *
 * @param mixed $v     Te coderen waarde.
 * @param int   $flags Opties voor de codering.
 */
function wp_json_encode( $v, $flags = 0 ) {
    return json_encode( $v, $flags );
}

/**
 * Geeft het adres van een testbericht.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_permalink( $id ) {
    return 'https://voorbeeld.test/pagina-' . (int) $id . '/';
}

/**
 * Combineert opgegeven en standaardattributen voor de test.
 *
 * @param array $pairs Standaardwaarden voor de attributen.
 * @param mixed $atts  Opgegeven attributen.
 */
function shortcode_atts( $pairs, $atts ) {
    $atts = (array) $atts;
    $out  = array();
    foreach ( $pairs as $name => $default ) {
        $out[ $name ] = array_key_exists( $name, $atts ) ? $atts[ $name ] : $default;
    }
    return $out;
}

/** Geeft de berichttypen uit de testinstellingen. */
function sfp_page_config_post_types() {
    return array( 'page' );
}

/**
 * Vervangt de opschoning van een anker.
 *
 * @param string $a Anker van de testpagina.
 */
function sfp_page_config_anker_schoon( $a ) {
    return sanitize_key( ltrim( (string) $a, '#' ) );
}

/**
 * Formatteert een testdatum voor de Nederlandse weergave.
 *
 * @param mixed  $date   Te verwerken datum.
 * @param string $format Gewenste datumnotatie.
 */
function sfp_page_config_format_date_nl( $date, $format = 'short' ) {
    return (string) $date;
}

/**
 * Vervangt de opschoning van een tijdstip.
 *
 * @param string $t Te controleren tijd.
 */
function sfp_page_config_sanitize_time( $t ) {
    return preg_match( '/^\d{2}:\d{2}$/', (string) $t ) ? (string) $t : '';
}

$fouten = 0;
$tests  = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $verwacht Verwachte uitkomst.
 * @param mixed  $echt     Werkelijke uitkomst.
 * @param string $wat      Omschrijving van de controle.
 */
function same( $verwacht, $echt, $wat ) {
    global $fouten, $tests;
    ++$tests;
    if ( $verwacht !== $echt ) {
        ++$fouten;
        echo "FOUT: $wat\n  verwacht: " . var_export( $verwacht, true ) . "\n  kreeg:    " . var_export( $echt, true ) . "\n";
    }
}

/**
 * Controleert of een tekstfragment voorkomt.
 *
 * @param string $naald Gezocht fragment.
 * @param string $hooi  Te doorzoeken tekst.
 * @param string $wat   Melding bij een afwijking.
 */
function bevat( $naald, $hooi, $wat ) {
    same( true, str_contains( (string) $hooi, $naald ), $wat );
}

/**
 * Controleert of een tekstfragment ontbreekt.
 *
 * @param string $naald Gezocht fragment.
 * @param string $hooi  Te doorzoeken tekst.
 * @param string $wat   Melding bij een afwijking.
 */
function bevat_niet( $naald, $hooi, $wat ) {
    same( false, str_contains( (string) $hooi, $naald ), $wat );
}


$GLOBALS['front']  = false;
$GLOBALS['titels'] = array();

/**
 * Geeft de titel van het testbericht.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_the_title( $id ) {
    return $GLOBALS['titels'][ $id ] ?? ( 'Pagina ' . $id );
}

/**
 * Vervangt de escaping van een URL in de test.
 *
 * @param string $u Webadres.
 */
function esc_url( $u ) {
    return (string) $u;
}

/**
 * Vervangt de opschoning van een URL in de test.
 *
 * @param string $u Webadres.
 */
function esc_url_raw( $u ) {
    return filter_var( (string) $u, FILTER_VALIDATE_URL ) ? (string) $u : '';
}

/**
 * Vervangt het verwijderen van HTML-tags.
 *
 * @param string $s Te verwerken inhoud.
 */
function wp_strip_all_tags( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/** Geeft aan of de proef de voorpagina betreft. */
function is_front_page() {
    return $GLOBALS['front'];
}

/** Bootst de selectie van berichten na. */
function get_posts() {
    return array();
}

require dirname( __DIR__ ) . '/includes/instellingen.php';
require dirname( __DIR__ ) . '/includes/teksten.php';
require dirname( __DIR__ ) . '/includes/wachtlijst.php';
require dirname( __DIR__ ) . '/includes/banner.php';

/**
 * Maakt een training met de opgegeven testgegevens.
 *
 * @param int    $id    ID van het testobject.
 * @param mixed  $dagen Lesdagen van de training.
 * @param string $titel Titel voor de proef.
 */
function training( $id, $dagen, $titel ) {
    $GLOBALS['types'][ $id ]       = 'page';
    $GLOBALS['test_status'][ $id ] = 'publish';
    $GLOBALS['titels'][ $id ]      = $titel;
    $GLOBALS['meta'][ $id ]        = array(
        'sfp_page_type'  => 'training',
        'sfp_cursusdata' => json_encode(
            array_map(
                function ( $d ) {
                    return array( 'data' => $d ); },
                $dagen
            )
        ),
    );
    return $id;
}

/**
 * Stelt de context voor de paginaproef in.
 *
 * @param mixed  $pagina Te simuleren pagina.
 * @param bool   $front  Of de pagina voorpagina is.
 * @param string $inhoud Te verwerken inhoud.
 */
function ctx( $pagina = 0, $front = false, $inhoud = false ) {
    return array(
        'pagina' => $pagina,
        'front'  => $front,
        'inhoud' => $inhoud,
    );
}

/**
 * Past de testinstellingen aan.
 *
 * @param array $w Gewijzigde instellingen.
 */
function instel( $w ) {
    sfp_page_config_instellingen_bewaar( $w );
}

instel( array( 'onderdelen' => array( 'cursusdata' => '1' ) ) );
training( 22577, array( array( '2026-11-26', '2026-12-03' ) ), 'Presentatietraining' );
training( 22603, array( array( '2026-10-20' ), array( '2027-01-14' ) ), 'Spreekangsttraining' );
// sfp_page_config_banner_cursussen leest de lijst trainingen uit de transient.
$GLOBALS['training_ids'] = array( 22577, 22603 );

/* ---------- Schoonmaken ---------- */

$test_s = sfp_page_config_banner_schoon(
    array(
        'kleur'  => 'paars',
        'cursus' => array(
            'aan'  => '0',
            'waar' => 'raar',
            'niet' => '5, 6 ,x',
        ),
        'aanbod' => array(
            array(
                'titel'  => '',
                'pagina' => 3,
            ),
            array(
                'titel'  => 'Boek',
                'pagina' => 0,
                'link'   => 'geen adres',
            ),
            array(
                'titel'  => '<b>De FASTER-methode</b>',
                'pagina' => 31375,
                'van'    => '2026-13-45',
                'tot'    => '2026-11-30',
            ),
        ),
    )
);
same( '', $test_s['kleur'], 'Onbekende kleurrol valt weg' );
same( '0', $test_s['cursus']['aan'], 'Cursusbanner uit bewaard' );
same( 'overal', $test_s['cursus']['waar'], 'Onbekende plaatsing wordt overal' );
same( array( 5, 6 ), $test_s['cursus']['niet'], 'Uitzonderingen als lijst getallen' );
same( 1, count( $test_s['aanbod'] ), 'Aanbod zonder titel of bestemming valt weg' );
same( 'De FASTER-methode', $test_s['aanbod'][0]['titel'], 'HTML uit de titel' );
same( '', $test_s['aanbod'][0]['van'], 'Ongeldige datum leeg' );
same( '1', sfp_page_config_banner_schoon( array() )['cursus']['aan'], 'Cursusbanner staat standaard aan' );

/* ---------- Cursusbanner ---------- */

$k = sfp_page_config_banner_kandidaten( ctx( 1 ), '2026-10-29' );
same( 2, count( $k ), 'Twee toekomstige groepen (Spreekangst 20-10 is verlopen)' );
bevat( 'Nog plekken vrij: <strong>Presentatietraining</strong>, start 2026-11-26.', $k[0]['html'], 'Tekst met naam en datum' );
bevat( 'href="https://voorbeeld.test/pagina-22577/#inschrijven"', $k[0]['html'], 'Link naar het formulier op de trainingspagina' );
same( '2026-11-26', $k[0]['tot'], 'Tot en met de eerste lesdag' );
same( 0, sfp_page_config_banner_keuze( $k, '2026-11-26' ), 'Op de eerste lesdag nog de eerste groep' );
same( 1, sfp_page_config_banner_keuze( $k, '2026-11-27' ), 'Daarna de volgende groep' );
same( -1, sfp_page_config_banner_keuze( $k, '2027-01-15' ), 'Alles voorbij: geen banner' );

$k = sfp_page_config_banner_kandidaten( ctx( 22577 ), '2026-10-29' );
same( 'c22603-20270114', $k[0]['id'], 'Op de trainingspagina zelf de andere training' );

/* ---------- Aanbod met voorrang ---------- */

$GLOBALS['types'][31375]       = 'page';
$GLOBALS['test_status'][31375] = 'publish';
$GLOBALS['types'][31382]       = 'page';
$GLOBALS['test_status'][31382] = 'publish';
instel(
    array(
        'banner' => array(
            'aanbod' => array(
                array(
                    'label'     => 'Nieuw boek',
                    'titel'     => 'De FASTER-methode',
                    'extra'     => 'Presale begint 1 december.',
                    'linktekst' => 'Zet jezelf op de wachtlijst',
                    'pagina'    => 31375,
                    'tot'       => '2026-11-30',
                    'niet'      => array( 31382 ),
                ),
                array(
                    'label'     => 'Nieuw boek',
                    'titel'     => 'De FASTER-methode',
                    'linktekst' => 'Bestel nu',
                    'pagina'    => 31375,
                    'van'       => '2026-12-01',
                    'waar'      => 'inhoud',
                    'ook'       => array( 381 ),
                ),
            ),
        ),
    )
);
$k = sfp_page_config_banner_kandidaten( ctx( 1, false, false ), '2026-10-29' );
same( 'aanbod', $k[0]['soort'], 'Aanbod gaat voor de cursus' );
same( 0, sfp_page_config_banner_keuze( $k, '2026-10-29' ), 'Presale-banner nu' );
bevat( 'Nieuw boek: <strong>De FASTER-methode</strong>.', $k[0]['html'], 'Soort en titel' );
bevat( 'sfp-banner__extra', $k[0]['html'], 'Extra tekst los, voor de telefoon' );
same( 'cursus', $k[ sfp_page_config_banner_keuze( $k, '2026-12-01' ) ]['soort'], 'Op een gewone pagina na 30 november de cursus (bestelbanner alleen op inhoud)' );
$k = sfp_page_config_banner_kandidaten( ctx( 0, true, false ), '2026-10-29' );
bevat( '>Bestel nu</a>', $k[ sfp_page_config_banner_keuze( $k, '2026-12-01' ) ]['html'], 'Op de homepage vanaf 1 december de bestelbanner' );
$k = sfp_page_config_banner_kandidaten( ctx( 381, false, false ), '2026-12-02' );
same( 'aanbod', $k[ sfp_page_config_banner_keuze( $k, '2026-12-02' ) ]['soort'], 'Ook op een gekozen pagina' );
$k = sfp_page_config_banner_kandidaten( ctx( 31382 ), '2026-10-29' );
same( 'cursus', $k[ sfp_page_config_banner_keuze( $k, '2026-10-29' ) ]['soort'], 'Uitgezonderde pagina: geen boekbanner' );
$k = sfp_page_config_banner_kandidaten( ctx( 31375 ), '2026-10-29' );
same( 'cursus', $k[0]['soort'], 'Op de boekpagina zelf geen boekbanner' );
$k = sfp_page_config_banner_kandidaten( ctx( 1 ), '2026-12-05' );
same( 'cursus', $k[0]['soort'], 'Verlopen aanbod staat er niet meer in' );

/* ---------- Cursus uit ---------- */

instel( array( 'banner' => array( 'cursus' => array( 'aan' => '0' ) ) ) );
same( array(), sfp_page_config_banner_kandidaten( ctx( 1 ), '2026-10-29' ), 'Cursusbanner uit en geen aanbod: niets' );
instel(
    array(
        'banner'     => array(),
        'onderdelen' => array( 'cursusdata' => '0' ),
    )
);
same( array(), sfp_page_config_banner_kandidaten( ctx( 1 ), '2026-10-29' ), 'Cursusdata uit: geen cursusbanner' );

/* ---------- Norm en teksten ---------- */

same( 'links', sfp_page_config_norm()['banner.kleur']['norm'], 'Norm kleur' );
foreach ( array( 'nl', 'en', 'pt' ) as $taal ) {
    $t = sfp_page_config_tekst_standaard( 'banner_cursus', $taal );
    same( true, false !== strpos( $t, '%1$s' ) && false !== strpos( $t, '%2$s' ), "Cursustekst $taal met naam en datum" );
}

echo "$tests tests, $fouten fouten\n";
exit( $fouten ? 1 : 0 );
