<?php
/**
 * SFP Page Config - Tools: printkaarten (variant van de generator)
 *
 * Een generator met "variant": "printkaarten" heeft geen stappen en geen
 * uitvoer: de bezoeker vult kaartjes in (titel, steekwoorden, regie) en
 * downloadt een pdf met vier kaarten van A7 liggend per A4. Het scherm en
 * het zetwerk staan in assets/tool/printkaarten.js en
 * assets/tool/printkaarten-motor.js; de maten liggen daar vast.
 *
 * De beschrijving:
 *
 *   { "versie": 1, "soort": "generator", "variant": "printkaarten",
 *     "printkaarten": {
 *       "max": 40,
 *       "pdf_kop": "Presentatiekaartjes",
 *       "start": "Vervang de twee voorbeelden door je eigen tekst.",
 *       "voorbeelden": [ { "titel": "", "steekwoorden": "", "regie": "" } ]
 *     },
 *     "acties": { "pdf_bestandsnaam": "presentatiekaartjes-a7" },
 *     "teksten": { } }
 *
 * De invoer van de bezoeker verlaat de browser niet. Daarom staan mail,
 * deellink, kopieer, Word, duimpjes en het formulier bij deze variant
 * altijd uit, wat de beschrijving ook zegt.
 *
 * @package SFP_Page_Config
 * @since   3.87.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * De varianten van de generator met een eigen scherm.
 *
 * @return string[]
 */
function sfp_page_config_generator_varianten() {
    return array( 'printkaarten' );
}

/**
 * Is dit een beschrijving van de variant printkaarten?
 *
 * @param  array|null $b Beschrijving (ruw of genormaliseerd).
 * @return bool
 */
function sfp_page_config_printkaarten_is( $b ) {
    return is_array( $b ) && isset( $b['variant'] ) && 'printkaarten' === $b['variant'];
}

/**
 * Het hoogste aantal kaarten in één pdf (tien vellen).
 *
 * @return int
 */
function sfp_page_config_printkaarten_max() {
    return 40;
}

/**
 * De velden van een kaart met hun grootste lengte in tekens.
 *
 * @return array<string, int>
 */
function sfp_page_config_printkaarten_velden() {
    return array(
        'titel'        => 240,
        'steekwoorden' => 1500,
        'regie'        => 300,
    );
}

/**
 * Een tekst uit de beschrijving: platte tekst, zonder besturingstekens
 * (een regeleinde mag), tot een grootste lengte.
 *
 * @param  mixed $w        Waarde.
 * @param  int   $max      Grootste lengte in tekens.
 * @param  bool  $regels   Of de tekst regeleinden mag houden.
 * @return string
 */
function sfp_page_config_printkaarten_tekst( $w, $max, $regels = false ) {
    if ( ! is_scalar( $w ) ) {
        return '';
    }
    $s = str_replace( array( "\r\n", "\r" ), "\n", (string) $w );
    $s = wp_strip_all_tags( $s );
    $s = (string) preg_replace( $regels ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $s );
    return mb_substr( trim( $s ), 0, (int) $max );
}

/**
 * Normaliseer de beschrijving van de variant. Vult een genormaliseerde
 * generator aan: zonder stappen en uitvoer, met alleen de pdf als actie.
 *
 * @param  array $uit Genormaliseerde generator (sfp_page_config_generator_normaliseer).
 * @param  array $b   Ruwe beschrijving.
 * @return array
 */
function sfp_page_config_printkaarten_normaliseer( array $uit, array $b ) {
    $genegeerd = isset( $uit['genegeerd'] ) ? (array) $uit['genegeerd'] : array();
    $ruw       = isset( $b['printkaarten'] ) && is_array( $b['printkaarten'] ) ? $b['printkaarten'] : array();
    $grens     = sfp_page_config_printkaarten_max();
    $max       = isset( $ruw['max'] ) && is_numeric( $ruw['max'] ) ? (int) $ruw['max'] : $grens;
    if ( $max < 1 || $max > $grens ) {
        $genegeerd[] = 'Printkaarten: max ligt tussen 1 en ' . $grens . '; de waarde is aangepast.';
        $max         = max( 1, min( $grens, $max ) );
    }
    $voorbeelden = array();
    foreach ( isset( $ruw['voorbeelden'] ) && is_array( $ruw['voorbeelden'] ) ? array_values( $ruw['voorbeelden'] ) : array() as $v ) {
        if ( ! is_array( $v ) ) {
            continue;
        }
        $kaart = array();
        foreach ( sfp_page_config_printkaarten_velden() as $veld => $lengte ) {
            $kaart[ $veld ] = sfp_page_config_printkaarten_tekst( isset( $v[ $veld ] ) ? $v[ $veld ] : '', $lengte, 'titel' !== $veld );
        }
        $voorbeelden[] = $kaart;
    }
    foreach ( array_keys( $ruw ) as $sleutel ) {
        if ( ! in_array( $sleutel, array( 'max', 'pdf_kop', 'start', 'voorbeelden' ), true ) ) {
            $genegeerd[] = 'Printkaarten: de sleutel "' . $sleutel . '" is onbekend en wordt genegeerd.';
        }
    }
    if ( $uit['stappen'] || $uit['uitvoer'] ) {
        $genegeerd[] = 'Printkaarten: stappen en uitvoer horen niet bij deze variant en worden genegeerd.';
    }

    $uit['variant']      = 'printkaarten';
    $uit['printkaarten'] = array(
        'max'         => $max,
        'pdf_kop'     => sfp_page_config_printkaarten_tekst( isset( $ruw['pdf_kop'] ) ? $ruw['pdf_kop'] : '', 60 ),
        'start'       => sfp_page_config_printkaarten_tekst( isset( $ruw['start'] ) ? $ruw['start'] : '', 300 ),
        'voorbeelden' => $voorbeelden,
    );
    // Geen stappen, rekenregels of resultaat: de variant heeft een eigen scherm.
    $uit['stappen']         = array();
    $uit['uitvoer']         = array();
    $uit['reken']           = array();
    $uit['controles']       = array();
    $uit['meldingen']       = array();
    $uit['oordeel']         = null;
    $uit['live']            = false;
    $uit['bewerkbaar']      = false;
    $uit['resultaat_kop']   = '';
    $uit['resultaat_intro'] = '';
    $uit['resultaat_slot']  = '';
    // De invoer blijft in de browser: alleen de pdf.
    $naam = strtolower( (string) preg_replace( '/\.pdf$/i', '', (string) $uit['acties']['pdf_bestandsnaam'] ) );
    $naam = trim( (string) preg_replace( '/[^a-z0-9_-]+/', '-', $naam ), '-' );
    foreach ( array( 'word', 'kopieer', 'deellink', 'mail', 'duimpjes', 'kopieer_kaal' ) as $actie ) {
        if ( isset( $b['acties'][ $actie ] ) && ! empty( $b['acties'][ $actie ] ) ) {
            $genegeerd[] = 'Printkaarten: de actie "' . $actie . '" staat bij deze variant altijd uit.';
        }
    }
    if ( ! empty( $uit['acties']['formulier'] ) ) {
        $genegeerd[] = 'Printkaarten: een formulier hoort niet bij deze variant en wordt genegeerd.';
    }
    $uit['acties']    = array(
        'pdf_bestandsnaam' => mb_substr( $naam, 0, 80 ),
        'pdf'              => true,
        'word'             => false,
        'kopieer'          => false,
        'deellink'         => false,
        'mail'             => false,
        'duimpjes'         => false,
        'formulier'        => 0,
        'kopieer_kaal'     => false,
        'formulier_velden' => new stdClass(),
    );
    $uit['genegeerd'] = $genegeerd;
    return $uit;
}

/**
 * Controleer een genormaliseerde beschrijving van de variant. Of een tekst
 * op de kaart past, meet de browser in het font van de pdf; hier alleen
 * wat zonder font te zien is.
 *
 * @param  array $b Beschrijving.
 * @return array{fouten: string[], let_op: string[]}
 */
function sfp_page_config_printkaarten_controleer( array $b ) {
    $fouten = array();
    $let_op = isset( $b['genegeerd'] ) ? (array) $b['genegeerd'] : array();
    $pk     = isset( $b['printkaarten'] ) && is_array( $b['printkaarten'] ) ? $b['printkaarten'] : array();
    $voorb  = isset( $pk['voorbeelden'] ) && is_array( $pk['voorbeelden'] ) ? $pk['voorbeelden'] : array();
    $max    = isset( $pk['max'] ) ? (int) $pk['max'] : sfp_page_config_printkaarten_max();
    if ( count( $voorb ) > $max ) {
        $fouten[] = 'Printkaarten: ' . count( $voorb ) . ' voorbeelden, er passen er ' . $max . '.';
    }
    foreach ( $voorb as $i => $kaart ) {
        if ( '' === trim( (string) $kaart['steekwoorden'] ) ) {
            $fouten[] = 'Printkaarten: voorbeeld ' . ( $i + 1 ) . ' heeft geen steekwoorden.';
        }
        // De kaart heeft vier regels steekwoorden en twee voor de regie; meer eigen regels passen nooit.
        if ( substr_count( (string) $kaart['steekwoorden'], "\n" ) > 3 ) {
            $fouten[] = 'Printkaarten: voorbeeld ' . ( $i + 1 ) . ' heeft meer dan vier regels steekwoorden.';
        }
        if ( substr_count( (string) $kaart['regie'], "\n" ) > 1 ) {
            $fouten[] = 'Printkaarten: voorbeeld ' . ( $i + 1 ) . ' heeft meer dan twee regels regie.';
        }
    }
    if ( ! $voorb ) {
        $let_op[] = 'Printkaarten: geen voorbeelden; de bezoeker begint met een lege kaart.';
    }
    if ( '' === $b['acties']['pdf_bestandsnaam'] ) {
        $let_op[] = 'Printkaarten: geen pdf_bestandsnaam bij acties; de pdf krijgt de slug van de tool als naam.';
    }
    return compact( 'fouten', 'let_op' );
}

/**
 * De vaste teksten van de kaartmaker, in de taal van de site.
 *
 * @return array<string, string>
 */
function sfp_page_config_printkaarten_teksten() {
    $alle  = function_exists( 'sfp_page_config_artikel_teksten' ) ? sfp_page_config_artikel_teksten() : array();
    $taal  = function_exists( 'sfp_page_config_taal' ) ? sfp_page_config_taal() : 'en';
    $basis = isset( $alle['en'] ) ? $alle['en'] : array();
    $eigen = isset( $alle[ $taal ] ) ? $alle[ $taal ] : array();
    $uit   = array();
    foreach ( $basis as $sleutel => $waarde ) {
        if ( 0 === strpos( $sleutel, 'tool_pk_' ) ) {
            $uit[ $sleutel ] = isset( $eigen[ $sleutel ] ) ? $eigen[ $sleutel ] : $waarde;
        }
    }
    return $uit;
}

/**
 * De adressen van de drie fonts van de site als TTF (kop, tekst, vet): de
 * bestanden die het deelbeeld al in uploads bewaart. De browser zet er de
 * pdf mee en meet er de tekst mee. Zonder die bestanden valt de kaartmaker
 * terug op de fonts van de gewone pdf.
 *
 * @return array{kop: string, tekst: string, vet: string}|array{}
 */
function sfp_page_config_printkaarten_fonts() {
    if ( ! function_exists( 'sfp_page_config_deelbeeld_fonts' ) ) {
        return array();
    }
    $fonts = sfp_page_config_deelbeeld_fonts( false );
    if ( ! $fonts ) {
        return array();
    }
    $uploads = wp_upload_dir( null, false );
    if ( ! empty( $uploads['error'] ) ) {
        return array();
    }
    $map = wp_normalize_path( trailingslashit( $uploads['basedir'] ) );
    $uit = array();
    foreach ( $fonts as $rol => $pad ) {
        $pad = wp_normalize_path( (string) $pad );
        if ( 0 !== strpos( $pad, $map ) ) {
            return array();
        }
        // De wijzigingstijd erbij: een vervangen font komt dan langs de cache.
        $uit[ $rol ] = esc_url_raw( set_url_scheme( trailingslashit( $uploads['baseurl'] ) . substr( $pad, strlen( $map ) ) ) . '?v=' . (int) @filemtime( $pad ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- een ontbrekend bestand geeft 0.
    }
    return $uit;
}

/**
 * De zijkolom op de eigen pagina van een tool met deze variant: leeg in de
 * HTML, het script zet er op een breed scherm het voorbeeld van de kaart
 * in, dat dan bij het scrollen in beeld blijft (zoals de inhoudsopgave
 * naast een artikel). Zonder de variant een lege tekst.
 *
 * @since  3.87.1
 * @param  WP_Post $post Bericht van het type tool.
 * @return string
 */
function sfp_page_config_printkaarten_zijkolom( $post ) {
    if ( ! function_exists( 'sfp_page_config_tool_beschrijving' ) || ! function_exists( 'sfp_page_config_artikel_tekst' ) ) {
        return '';
    }
    $b = sfp_page_config_tool_beschrijving( (int) $post->ID );
    if ( ! sfp_page_config_printkaarten_is( $b ) ) {
        return '';
    }
    return '<aside class="sfp-artikel__zij sfp-artikel__zij--pk" data-sfp-pk-zij="' . (int) $post->ID . '" aria-label="' . esc_attr( sfp_page_config_artikel_tekst( 'tool_pk_voorbeeld_kop' ) ) . '"></aside>';
}

/**
 * De instellingen voor het script van de kaartmaker.
 *
 * @return array
 */
function sfp_page_config_printkaarten_config() {
    return array(
        'teksten' => sfp_page_config_printkaarten_teksten(),
        'fonts'   => (object) sfp_page_config_printkaarten_fonts(),
    );
}

/**
 * Bij het opslaan van een beschrijving met deze variant de fonts van de
 * site als TTF klaarzetten als ze er nog niet zijn (dezelfde bestanden en
 * dezelfde route als het deelbeeld), zodat een bezoek er nooit op wacht.
 * Aangeroepen vanuit includes/tool.php bij een opslag van het metaveld.
 *
 * @param string $tekst De beschrijving zoals opgeslagen.
 */
function sfp_page_config_printkaarten_fonts_klaar( $tekst ) {
    if ( ! function_exists( 'sfp_page_config_deelbeeld_fonts' ) || false === strpos( (string) $tekst, 'printkaarten' ) ) {
        return;
    }
    $data = json_decode( (string) $tekst, true );
    if ( sfp_page_config_printkaarten_is( $data ) ) {
        sfp_page_config_deelbeeld_fonts( true );
    }
}
