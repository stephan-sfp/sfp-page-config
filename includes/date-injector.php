<?php
/**
 * SFP Page Config - Date Injector
 *
 * Injects window.sfpCourseData on training pages: all startmomenten with
 * formatted dates for the current page (for SureForms dropdown population).
 * window.sfpCoursePromo (for Convert Pro) is gone since 3.22.0: Convert Pro
 * runs on none of the eight sites and no snippet reads it (31-10-2026).
 *
 * Also enqueues a small script that fills the dropdown with the startmomenten
 * from window.sfpCourseData. Since 3.0.0 the script finds the dropdown itself;
 * the class `sfp-startmoment-select` on the form field still works but is no
 * longer needed.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/*
 * Inject data in wp_footer
 */

// Only register if ASE snippet hasn't already hooked a similar function.
if ( ! has_action( 'wp_footer', 'sfp_page_config_inject_course_data' ) && ! has_action( 'wp_footer', 'sfp_inject_course_data' ) ) {
    add_action( 'wp_footer', 'sfp_page_config_inject_course_data', 5 );
}

/**
 * Output <script> tags with course data on training pages.
 */
function sfp_page_config_inject_course_data() {

    // Only inject on training pages.
    if ( ! is_singular( sfp_page_config_post_types() ) || ! sfp_page_config_onderdeel_aan( 'cursusdata' ) ) {
        return;
    }

    $post_id = get_queried_object_id();
    $type    = get_post_meta( $post_id, 'sfp_page_type', true );

    if ( 'training' !== $type ) {
        return;
    }

    /*
     * 1. sfpCourseData: all startmomenten for THIS page.
     *    Used by the dropdown populator script.
     */

    $startmomenten = sfp_page_config_datumgroepen( $post_id );

    if ( ! empty( $startmomenten ) ) {
        printf(
            '<script>window.sfpCourseData=%s;</script>',
            wp_json_encode( $startmomenten, JSON_HEX_TAG | JSON_HEX_AMP )
        );
    }

    // Sinds 3.31.0: Groepskaarten zonder geplande groep, alleen de wachtlijst.
    // Sinds 3.32.0 niet als het formulier naar het wachtlijstformulier wisselt.
    if ( empty( $startmomenten ) && ! sfp_page_config_wachtlijst_wisselt( $post_id )
        && ( sfp_page_config_nlvorm_alleen_wachtlijst( $post_id )
            || ( sfp_page_config_datumformulier( $post_id ) && sfp_page_config_datum_wachtlijst( $post_id ) ) ) ) {
        echo '<script>window.sfpAlleenWachtlijst=true;</script>';
    }
}

/**
 * Dezelfde vrije groepen voor het menu en voor de controle bij verzending.
 *
 * @param int $post_id Trainingspagina.
 * @return array
 */
function sfp_page_config_datumgroepen( $post_id ) {
    // Alleen groepen waarvan de eerste dag vandaag of later is, genummerd
    // zoals [cursus_datum] ze toont (includes/wachtlijst.php).
    $data = sfp_page_config_cursusdata_toekomst( $post_id );

    $startmomenten = array();
    $varianten     = function_exists( 'sfp_page_config_cursus_varianten_aan' ) && function_exists( 'sfp_page_config_variant_naam' ) && sfp_page_config_cursus_varianten_aan( $post_id );

    if ( ! empty( $data ) && is_array( $data ) ) {
        foreach ( $data as $index => $sm ) {
            if ( empty( $sm['data'] ) || ! is_array( $sm['data'] ) ) {
                continue;
            }

            $dates_formatted = array();
            foreach ( $sm['data'] as $d ) {
                $f = sfp_page_config_format_datum( $d, 'short' );
                if ( $f ) {
                    $dates_formatted[] = $f;
                }
            }

            if ( ! empty( $dates_formatted ) ) {
                // De lestijd van dit startmoment, als die is ingevuld. De
                // standaardtijd van de site komt hier niet: die staat al op de pagina.
                $tijd  = sfp_page_config_format_lestijd(
                    isset( $sm['start'] ) ? $sm['start'] : '',
                    isset( $sm['eind'] ) ? $sm['eind'] : ''
                );
                $label = sfp_page_config_tekst_f( 'groep', $index + 1 ) . ': ' . implode( ' • ', $dates_formatted );
                // Sinds 3.43.0, met cursusvarianten: de variant voorop, zodat
                // het CRM hem via de groep krijgt ("3 dagen • 3, 10 en 17 maart").
                if ( $varianten ) {
                    $label = sfp_page_config_variant_naam( count( $sm['data'] ) ) . ' • ' . sfp_page_config_variant_data_tekst( $sm['data'] );
                }
                $startmomenten[] = array(
                    // Sinds 3.30.0: een volle groep staat niet in het keuzemenu.
                    'vol'   => isset( $sm['status'] ) && 'vol' === $sm['status'],
                    'index' => $index + 1,
                    'label' => $label . ( '' !== $tijd ? ' (' . $tijd . ')' : '' ),
                    'value' => 'groep-' . ( $index + 1 ),
                    'dates' => $dates_formatted,
                );
            }
        }
    }

    // Sinds 3.30.0 niet in het keuzemenu: een volle groep.
    return array_values(
        array_filter(
            $startmomenten,
            function ( $sm ) {
                return empty( $sm['vol'] );
            }
        )
    );
}

/**
 * Gebruik alleen de bestaande inschrijfformulieren op de vier trainingspagina's.
 * Een los wachtlijstformulier heeft geen datumkeuze.
 *
 * @param int $post_id Trainingspagina.
 * @return int
 */
function sfp_page_config_datumformulier( $post_id ) {
    $pagina = sfp_page_config_datumpagina();
    if ( ! $pagina || $pagina !== $post_id || ! sfp_page_config_onderdeel_aan( 'cursusdata' )
        || 'training' !== get_post_meta( $pagina, 'sfp_page_type', true ) || sfp_page_config_wachtlijst_wisselt( $pagina ) ) {
        return 0;
    }
    return sfp_page_config_wachtlijst_formulier_id( 'inschrijf_formulier' );
}

/**
 * Bepaal de trainingspagina aan de hand van de website, ook bij een REST-verzoek.
 *
 * @return int
 */
function sfp_page_config_datumpagina() {
    $paginas = array(
        'dps' => 22577,
        'cvd' => 23123,
        'dga' => 23131,
        'dst' => 23270,
    );
    return $paginas[ sfp_page_config_functies_site() ] ?? 0;
}

/**
 * Zonder groepen toont Groepskaarten één wachtlijstkaart. Bij geplande
 * groepen, ook volle, bepaalt de blokinstelling of er een wachtlijstlink is.
 *
 * @param int $post_id Trainingspagina.
 * @return bool
 */
function sfp_page_config_datum_wachtlijst( $post_id ) {
    if ( ! sfp_page_config_tekst( 'groep_wachtlijst_optie' ) ) {
        return false;
    }
    $blokken = parse_blocks( (string) get_post_field( 'post_content', $post_id ) );
    while ( $blokken ) {
        $blok = array_pop( $blokken );
        if ( 'sfp/groepskaarten' === $blok['blockName'] &&
            ( ( $blok['attrs']['wachtlijst'] ?? true ) || sfp_page_config_nlvorm_alleen_wachtlijst( $post_id ) ) ) {
            return true;
        }
        foreach ( $blok['innerBlocks'] as $kind ) {
            $blokken[] = $kind;
        }
    }
    return false;
}

add_filter( 'srfm_form_submit_data', 'sfp_page_config_datum_controleren', 1 );

/**
 * Controleer vóór opslag en mail ook directe inschrijvingen zonder veld.
 * Laat de gekozen waarde voor SureForms en het CRM intact.
 *
 * @param mixed $data Inzending van SureForms.
 * @return mixed
 */
function sfp_page_config_datum_controleren( $data ) {
    if ( ! is_array( $data ) || isset( $data['error'] ) || empty( $data['form-id'] )
        || (int) sfp_page_config_get_setting( 'inschrijf_formulier', 0 ) !== (int) $data['form-id'] ) {
        return $data;
    }
    $pagina = sfp_page_config_datumpagina();
    if ( ! sfp_page_config_datumformulier( $pagina ) ) {
        return $data;
    }
    $opties = array_column( sfp_page_config_datumgroepen( $pagina ), 'value' );
    if ( sfp_page_config_datum_wachtlijst( $pagina ) ) {
        $opties[] = 'wachtlijst';
    }
    if ( ! $opties ) {
        return $data;
    }
    $keuzes = preg_grep( '/^srfm-dropdown-(?:[0-9]+-)?[a-zA-Z0-9_]+-lbl-[a-zA-Z0-9_=+-]+-datum$/D', array_keys( $data ) );
    if ( 1 !== count( $keuzes ) || ! in_array( $data[ reset( $keuzes ) ], $opties, true ) ) {
        $data['error'] = sfp_page_config_tekst( 'datum_verplicht' );
    }
    return $data;
}

/*
 * Enqueue the dropdown populator script on training pages
 */

add_action( 'wp_enqueue_scripts', 'sfp_page_config_enqueue_dropdown_script' );

/**
 * Enqueue the startmoment dropdown populator on training pages.
 */
function sfp_page_config_enqueue_dropdown_script() {

    if ( ! is_singular( sfp_page_config_post_types() ) ) {
        return;
    }

    $type = get_post_meta( get_queried_object_id(), 'sfp_page_type', true );
    // Sinds 3.31.0 ook op een coachpagina met Pakketten: de link op een
    // pakketkaart kiest het pakket in het aanvraagformulier.
    $pakketten = 'coaching' === $type && false !== strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), '"indeling":"pakketten"' );
    if ( ! $pakketten && ( 'training' !== $type || ! sfp_page_config_onderdeel_aan( 'cursusdata' ) ) ) {
        return;
    }

    wp_enqueue_script(
        'sfp-page-config-dropdown',
        sfp_page_config_asset_url( 'dropdown.js' ),
        array(),
        SFP_PAGE_CONFIG_VERSION,
        true
    );

    // Pass brand colour to JS for the no-data fallback message.
    $brand = sfp_page_config_get_brand();
    wp_localize_script(
        'sfp-page-config-dropdown',
        'sfpDropdownConfig',
        array(
            'datumFormulier' => $pakketten ? 0 : sfp_page_config_datumformulier( get_queried_object_id() ),
            'datumFout'      => sfp_page_config_tekst( 'datum_verplicht' ),
            'ctaColor'       => $brand['cta_bg'],
            // Teksten in de taal van de site (includes/teksten.php).
            'kiesGroep'      => sfp_page_config_tekst( 'kies_groep' ),
            'geenData'       => sfp_page_config_tekst( 'geen_data' ),
            'groep'          => sfp_page_config_tekst( 'groep' ),
            // Sinds 3.30.0: de laatste keuze naast de groepen (alleen met Groepskaarten op de pagina).
            'wachtlijst'     => sfp_page_config_tekst( 'groep_wachtlijst_optie' ),
        )
    );
}

/**
 * De data van een groep als leesbare reeks (3.43.0): "3, 10 en 17 maart",
 * over maanden heen "24 februari, 3 en 10 maart". Voor de optietekst van het
 * keuzemenu met cursusvarianten.
 *
 * @param  string[] $data Data JJJJ-MM-DD.
 * @return string
 */
function sfp_page_config_variant_data_tekst( array $data ) {
    $en      = ' ' . sfp_page_config_tekst( 'lijst_en' ) . ' ';
    $maanden = array();
    foreach ( $data as $d ) {
        $deel = function_exists( 'sfp_page_config_nlvorm_datum' ) ? sfp_page_config_nlvorm_datum( (string) $d ) : array(
            'nr'    => '',
            'maand' => '',
        );
        if ( '' === $deel['nr'] ) {
            continue;
        }
        $sleutel = substr( (string) $d, 0, 7 );
        if ( ! isset( $maanden[ $sleutel ] ) ) {
            $maanden[ $sleutel ] = array(
                'maand' => $deel['maand'],
                'dagen' => array(),
            );
        }
        $maanden[ $sleutel ]['dagen'][] = $deel['nr'];
    }
    $delen = array();
    foreach ( $maanden as $m ) {
        $dagen   = $m['dagen'];
        $laatste = array_pop( $dagen );
        $delen[] = ( $dagen ? implode( ', ', $dagen ) . $en : '' ) . $laatste . ' ' . $m['maand'];
    }
    return implode( ', ', $delen );
}
