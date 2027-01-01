<?php
/**
 * Tests voor de wachtlijst (3.17.0): toekomstige groepen, [cursus_datum] met
 * wachtlijsttekst en intro, [cursus_tijd] met dezelfde nummering, het wisselen
 * van het formulier en de klassen sfp-met-data en sfp-zonder-data. Met kleine
 * WordPress-stubs. Elk scenario gebruikt een eigen post_id, want de code
 * onthoudt per post_id wat hij al las.
 *
 * Draaien: php tests/wachtlijst.php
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

/** Leest een tijdelijke testwaarde. */
function get_transient() {
    return false;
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
 * Vervangt de controle op toegestane HTML.
 *
 * @param string $s Te verwerken inhoud.
 */
function wp_kses( $s ) {
    return strip_tags( (string) $s );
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
 * Geeft een veld van het testbericht.
 *
 * @param string $field Veldnaam.
 * @param int    $id    ID van het testobject.
 */
function get_post_field( $field, $id ) {
    return 'post_content' === $field ? ( $GLOBALS['inhoud'][ $id ] ?? '' ) : '';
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

require dirname( __DIR__ ) . '/includes/instellingen.php';
require dirname( __DIR__ ) . '/includes/teksten.php';
require dirname( __DIR__ ) . '/includes/wachtlijst.php';
require dirname( __DIR__ ) . '/includes/shortcodes.php';
require dirname( __DIR__ ) . '/includes/nlvorm.php';

/**
 * Maakt een training met de opgegeven testgegevens.
 *
 * @param int   $id      ID van het testobject.
 * @param array $groepen Groepen van de training.
 * @param mixed $extra   Aanvullende instellingen.
 */
function training( $id, $groepen, $extra = array() ) {
    $GLOBALS['types'][ $id ]       = 'page';
    $GLOBALS['test_status'][ $id ] = 'publish';
    $GLOBALS['meta'][ $id ]        = array_merge(
        array(
            'sfp_page_type'  => 'training',
            'sfp_cursusdata' => null === $groepen ? '' : json_encode( $groepen ),
        ),
        $extra
    );
    return $id;
}

/**
 * Past de testinstellingen aan.
 *
 * @param array $wijzigingen Gewijzigde instellingen.
 */
function instel( $wijzigingen ) {
    sfp_page_config_instellingen_bewaar( $wijzigingen );
}

instel( array( 'onderdelen' => array( 'cursusdata' => '1' ) ) );

/* ---------- Toekomstige groepen ---------- */

$p = training(
    10,
    array(
        array( 'data' => array( '2026-10-01', '2026-10-15' ) ),
        array(
            'data'  => array( '2026-11-03', '2026-11-17' ),
            'start' => '09:00',
            'eind'  => '17:00',
        ),
        array( 'data' => array( '2026-10-28' ) ),
    )
);
$t = sfp_page_config_cursusdata_toekomst( $p );
same( 2, count( $t ), 'Verlopen groep valt weg, groep van vandaag telt mee' );
same( '2026-10-28', $t[0]['data'][0], 'Volgorde op eerste dag' );
same( '09:00', $t[1]['start'], 'Lestijd blijft bewaard' );

$p = training( 11, array( array( 'data' => array( '2026-10-20', '2026-11-10' ) ) ) );
same( array(), sfp_page_config_cursusdata_toekomst( $p ), 'Begonnen groep (eerste dag voorbij) telt niet' );

$p = training( 12, null, array( 'startdatum' => '2026-12-01' ) );
same( 1, count( sfp_page_config_cursusdata_toekomst( $p ) ), 'Oud veld startdatum in de toekomst telt' );
$p = training( 13, null, array( 'startdatum' => '2026-01-01' ) );
same( array(), sfp_page_config_cursusdata_toekomst( $p ), 'Oud veld startdatum verlopen telt niet' );
$p                                     = training( 14, 'kapot' );
$GLOBALS['meta'][14]['sfp_cursusdata'] = '{kapot';
same( array(), sfp_page_config_cursusdata_toekomst( $p ), 'Kapotte JSON geeft geen groepen' );

/* ---------- Stand ---------- */

same( true, sfp_page_config_wachtlijst_stand( 11 ), 'Training zonder toekomstige groep: wachtlijst' );
same( false, sfp_page_config_wachtlijst_stand( 10 ), 'Training met toekomstige groep: geen wachtlijst' );
$GLOBALS['meta'][15] = array( 'sfp_page_type' => 'coaching' );
same( false, sfp_page_config_wachtlijst_stand( 15 ), 'Geen training: geen wachtlijst' );
instel( array( 'onderdelen' => array( 'cursusdata' => '0' ) ) );
same( false, sfp_page_config_wachtlijst_stand( 11 ), 'Onderdeel Cursusdata uit: geen wachtlijst' );
instel( array( 'onderdelen' => array( 'cursusdata' => '1' ) ) );

/* ---------- [cursus_datum] ---------- */

$GLOBALS['pagina'] = 10;
$uit               = sfp_page_config_shortcode_cursus_datum( array( 'intro' => 'De volgende groepen starten op:' ) );
bevat( 'De volgende groepen starten op:', $uit, 'Intro met data' );
bevat( 'Groep 1:', $uit, 'Nummering vanaf 1 over toekomstige groepen' );
bevat( 'Groep 2:', $uit, 'Tweede toekomstige groep' );
bevat_niet( 'Groep 3:', $uit, 'Verlopen groep niet getoond' );
same( '', sfp_page_config_shortcode_cursus_datum( array( 'groep' => '3' ) ), 'Niet bestaande groep met wel data: leeg' );

$GLOBALS['pagina'] = 11;
$uit               = sfp_page_config_shortcode_cursus_datum( array( 'intro' => 'De volgende groepen starten op:' ) );
bevat_niet( 'De volgende groepen', $uit, 'Geen intro zonder data' );
bevat( 'Neem contact op', $uit, 'Zonder wachtlijstformulier: oude tekst geen startmomenten' );

instel(
    array(
        'inschrijf_formulier'  => '501',
        'wachtlijst_formulier' => '502',
    )
);
same( 501, sfp_page_config_wachtlijst_formulier_id( 'inschrijf_formulier' ), 'Inschrijfformulier bewaard' );
same( 502, sfp_page_config_wachtlijst_formulier_id( 'wachtlijst_formulier' ), 'Wachtlijstformulier bewaard' );
instel( array( 'wachtlijst_formulier' => '503' ) );
same( '', $GLOBALS['options']['sfp_settings']['wachtlijst_formulier'], 'Geen SureForms-formulier: niet bewaard' );
instel( array( 'wachtlijst_formulier' => '502' ) );

$uit = sfp_page_config_shortcode_cursus_datum( array() );
bevat( 'Er staat nog geen nieuwe groep gepland.', $uit, 'Wachtlijsttekst' );
bevat( '<a href="#inschrijven">Zet jezelf op de wachtlijst</a>', $uit, 'Link naar het formulieranker' );
bevat( 'van start gaat!', $uit, 'Tekst na de link' );

instel( array( 'sticky_cta' => array( 'training' => array( 'anchor' => '#aanmelden' ) ) ) );
if ( isset( $GLOBALS['options']['sfp_settings']['sticky_cta']['training']['anchor'] ) ) {
    bevat( 'href="#aanmelden"', sfp_page_config_wachtlijst_html(), 'Anker volgt de instelling van de knop onderaan' );
}

$GLOBALS['pagina'] = 15;
same( '', sfp_page_config_shortcode_cursus_datum( array() ), 'Geen training zonder data: leeg zoals voorheen' );

/* ---------- [cursus_tijd] ---------- */

$GLOBALS['pagina'] = 10;
bevat( '09:00', sfp_page_config_shortcode_cursus_tijd( array( 'groep' => '2' ) ), 'Lestijd van de tweede toekomstige groep' );

/* ---------- Formulier wisselen ---------- */

$GLOBALS['pagina'] = 11;
$blok              = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 501 ),
    )
);
same( 502, $blok['attrs']['id'], 'Zonder toekomstige groep: wachtlijstformulier' );
$blok = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 777 ),
    )
);
same( 777, $blok['attrs']['id'], 'Ander formulier blijft' );
$GLOBALS['pagina'] = 10;
$blok              = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 501 ),
    )
);
same( 501, $blok['attrs']['id'], 'Met toekomstige groep: inschrijfformulier blijft' );
$GLOBALS['pagina'] = 11;
$GLOBALS['admin']  = true;
$blok              = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 501 ),
    )
);
same( 501, $blok['attrs']['id'], 'In het beheer: niets wisselen' );
$GLOBALS['admin']            = false;
$GLOBALS['test_status'][502] = 'draft';
$blok                        = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 501 ),
    )
);
same( 501, $blok['attrs']['id'], 'Wachtlijstformulier niet gepubliceerd: niets wisselen' );
$GLOBALS['test_status'][502] = 'publish';

/* ---------- Groepskaarten zonder groep (3.32.0) ---------- */

$GLOBALS['pagina']     = 11;
$GLOBALS['inhoud'][11] = '<!-- wp:sfp/groepskaarten /--><!-- wp:srfm/form {"id":501} /-->';
$blok                  = sfp_page_config_wachtlijst_formulier_wissel(
    array(
        'blockName' => 'srfm/form',
        'attrs'     => array( 'id' => 501 ),
    )
);
same( 502, $blok['attrs']['id'], 'Groepskaarten zonder groep: toch het wachtlijstformulier' );
same( true, sfp_page_config_wachtlijst_wisselt( 11 ), 'Groepskaarten zonder groep: wisselt' );
$knop = '<form><div class="srfm-submit-wrap">Inschrijven<div class="srfm-loader"></div></div></form>';
same(
    $knop,
    sfp_page_config_nlvorm_wachtlijstknop(
        $knop,
        array(
            'blockName' => 'srfm/form',
            'attrs'     => array( 'id' => 502 ),
        )
    ),
    'Met wisselen: knop van het wachtlijstformulier blijft'
);
same(
    $knop,
    sfp_page_config_nlvorm_wachtlijstknop(
        $knop,
        array(
            'blockName' => 'srfm/form',
            'attrs'     => array( 'id' => 777 ),
        )
    ),
    'Met wisselen: knop van de leadmagnet blijft'
);
$GLOBALS['test_status'][502] = 'draft';
same( false, sfp_page_config_wachtlijst_wisselt( 11 ), 'Zonder wachtlijstformulier: geen wissel' );
bevat(
    'Zet mij op de wachtlijst',
    sfp_page_config_nlvorm_wachtlijstknop(
        $knop,
        array(
            'blockName' => 'srfm/form',
            'attrs'     => array( 'id' => 501 ),
        )
    ),
    'Zonder wachtlijstformulier: knop van het inschrijfformulier wordt de wachtlijstknop'
);
same(
    $knop,
    sfp_page_config_nlvorm_wachtlijstknop(
        $knop,
        array(
            'blockName' => 'srfm/form',
            'attrs'     => array( 'id' => 777 ),
        )
    ),
    'Zonder wachtlijstformulier: knop van de leadmagnet blijft'
);
$GLOBALS['test_status'][502] = 'publish';
$GLOBALS['pagina']           = 10;
$GLOBALS['inhoud'][10]       = $GLOBALS['inhoud'][11];
same( false, sfp_page_config_wachtlijst_wisselt( 10 ), 'Met toekomstige groep: geen wissel' );
same(
    $knop,
    sfp_page_config_nlvorm_wachtlijstknop(
        $knop,
        array(
            'blockName' => 'srfm/form',
            'attrs'     => array( 'id' => 501 ),
        )
    ),
    'Met toekomstige groep: knop blijft'
);

/* ---------- Klassen ---------- */

$met               = array( 'attrs' => array( 'className' => 'iets sfp-met-data' ) );
$zonder            = array( 'attrs' => array( 'className' => 'sfp-zonder-data' ) );
$GLOBALS['pagina'] = 11;
same( '', sfp_page_config_wachtlijst_blokken( '<p>a</p>', $met ), 'Zonder data: sfp-met-data weg' );
same( '<p>b</p>', sfp_page_config_wachtlijst_blokken( '<p>b</p>', $zonder ), 'Zonder data: sfp-zonder-data staat er' );
$GLOBALS['pagina'] = 10;
same( '<p>a</p>', sfp_page_config_wachtlijst_blokken( '<p>a</p>', $met ), 'Met data: sfp-met-data staat er' );
same( '', sfp_page_config_wachtlijst_blokken( '<p>b</p>', $zonder ), 'Met data: sfp-zonder-data weg' );
$GLOBALS['pagina'] = 15;
same( '<p>b</p>', sfp_page_config_wachtlijst_blokken( '<p>b</p>', $zonder ), 'Geen training: klassen doen niets' );
same( '<p>c</p>', sfp_page_config_wachtlijst_blokken( '<p>c</p>', array( 'attrs' => array( 'className' => 'sfp-met-data-x' ) ) ), 'Alleen de exacte klasse telt' );

/* ---------- Paginaadres in verborgen velden ---------- */

$GLOBALS['pagina'] = 10;
$vorm              = '<input name="x-lead-source-url" value="{embed_post_url}" type="hidden"><input name="y" value="{embed_post_permalink}" type="hidden">';
$uit               = sfp_page_config_formulier_paginaadres( $vorm, array( 'blockName' => 'srfm/form' ) );
same( 2, substr_count( $uit, 'value="https://voorbeeld.test/pagina-10/"' ), 'Paginaadres in beide codewoorden' );
same( $vorm, sfp_page_config_formulier_paginaadres( $vorm, array( 'blockName' => 'core/paragraph' ) ), 'Ander blok blijft' );

/* ---------- Teksten ---------- */

foreach ( array( 'nl', 'en', 'pt' ) as $taal ) {
    same( 1, substr_count( sfp_page_config_tekst_standaard( 'wachtlijst_tekst', $taal ), '%s' ), "Wachtlijsttekst $taal heeft een plek voor de link" );
}

/* ---------- Datum bij inschrijven ---------- */

/** Bestaande actie ontbreekt in deze test. */
function has_action() {
    return false;
}

/** Bepaal het merk voor deze inschrijving. */
function sfp_page_config_functies_site() {
    return $GLOBALS['sfp_test_merk'];
}

/**
 * Geneste groepskaart voor de datumcontrole.
 *
 * @param string $inhoud Testpagina.
 */
function parse_blocks( $inhoud ) {
    if ( ! str_contains( $inhoud, '<!-- wp:sfp/groepskaarten' ) ) {
        return array();
    }
    $kaart = array(
        'blockName'   => 'sfp/groepskaarten',
        'attrs'       => array( 'wachtlijst' => ! str_contains( $inhoud, '"wachtlijst":false' ) ),
        'innerBlocks' => array(),
    );
    return array(
        array(
            'blockName'   => 'sfp/sectie',
            'innerBlocks' => array( $kaart ),
        ),
    );
}

require dirname( __DIR__ ) . '/includes/date-injector.php';

instel(
    array(
        'inschrijf_formulier'  => 501,
        'wachtlijst_formulier' => 502,
    )
);
$veld       = 'srfm-dropdown-2-ca26bf0f-lbl-RGF0dW0-datum';
$leeg       = array( 'form-id' => '501' );
$melding    = sfp_page_config_tekst( 'datum_verplicht' );
$wacht      = $leeg + array( $veld => 'wachtlijst' );
$apart      = array( 'form-id' => 502 );
$kaart      = '<!-- wp:sfp/groepskaarten /-->';
$vol        = array(
    'data'   => array( '2027-03-01' ),
    'status' => 'vol',
);
$vrij       = array( 'data' => array( '2027-03-09' ) );
$voorbij    = array( 'data' => array( '2026-01-03' ) );
$verzending = 'sfp_page_config_datum_controleren';
foreach ( array(
    'dps' => 22577,
    'cvd' => 23123,
    'dga' => 23131,
    'dst' => 23270,
) as $merk => $pagina ) {
    $GLOBALS['sfp_test_merk']     = $merk;
    $GLOBALS['inhoud'][ $pagina ] = $kaart;
    if ( 'dga' === $merk ) {
        training( $pagina, array( $voorbij ) );
        same( 0, sfp_page_config_datumformulier( $pagina ), 'Los wachtlijstformulier zonder cursusdatum' );
        same( $apart, $verzending( $apart ), 'Geen datum nodig na wissel' );
        instel( array( 'wachtlijst_formulier' => 0 ) );
        same( $melding, $verzending( $leeg )['error'], 'Alleen de wachtlijst in het inschrijfformulier' );
        same( $wacht, $verzending( $wacht ), 'Alleen wachtlijst toegestaan' );
        $GLOBALS['inhoud'][ $pagina ] = '';
        same( $leeg, $verzending( $leeg ), 'Geen groepen of wachtlijst, verborgen veld blijft vrij' );
        instel( array( 'wachtlijst_formulier' => 502 ) );
        continue;
    }
    if ( 'cvd' === $merk ) {
        training( $pagina, array( $vol ) );
        same( $melding, $verzending( $leeg )['error'], 'Alles vol en wachtlijst beschikbaar' );
        same( $wacht, $verzending( $wacht ), 'Alles vol, wachtlijst toegestaan' );
        $GLOBALS['inhoud'][ $pagina ] = '<!-- wp:sfp/groepskaarten {"wachtlijst":false} /-->';
        same( $leeg, $verzending( $leeg ), 'Alles vol zonder wachtlijst' );
        continue;
    }
    training( $pagina, array( $voorbij, $vol, $vrij ) );
    same( 501, sfp_page_config_datumformulier( $pagina ), "Formulier op $merk" );
    same( 0, sfp_page_config_datumformulier( 999 ), "Andere pagina op $merk" );
    same( $leeg + array( 'error' => $melding ), $verzending( $leeg ), 'Geen sleutel' );
    foreach ( array( '', ' ', 'groep-1', 'groep-3', 'groep-2,groep-1', array( 'groep-2' ) ) as $ongeldig ) {
        same( $melding, $verzending( $leeg + array( $veld => $ongeldig ) )['error'], 'Onbeschikbaar of ongeldig' );
    }
    $juist = $leeg + array( $veld => 'groep-2' );
    same( $juist, $verzending( $juist ), 'Volle groep blijft meetellen in de nummering' );
    same( $wacht, $verzending( $wacht ), 'Wachtlijst toegestaan' );
    same( $apart, $verzending( $apart ), 'Los wachtlijstformulier' );
    $GLOBALS['inhoud'][ $pagina ] = '<!-- wp:sfp/groepskaarten {"wachtlijst":false} /-->';
    same( $melding, $verzending( $wacht )['error'], 'Wachtlijst uitgeschakeld' );
    same( $juist, $verzending( $juist ), 'Groep blijft beschikbaar' );
}
$GLOBALS['sfp_test_merk'] = 'sfp';
same( $leeg, $verzending( $leeg ), 'Buiten de vier websites' );
$GLOBALS['sfp_test_merk'] = 'dst';
same( 'al fout', $verzending( $leeg + array( 'error' => 'al fout' ) )['error'], 'Behoud eerdere melding' );
instel( array( 'onderdelen' => array( 'cursusdata' => '0' ) ) );
same( $leeg, $verzending( $leeg ), 'Cursusdata uit' );

echo "$tests tests, $fouten fouten\n";
exit( $fouten ? 1 : 0 );
