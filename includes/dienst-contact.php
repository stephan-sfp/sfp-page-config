<?php
/**
 * Formulieren op de twaalf hoofddiensten. De blokken en de opgeslagen formulieren blijven intact.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/home-contact.php';

add_filter( 'render_block_sfp/sectie', 'sfp_page_config_dienst_contact', 40, 2 );

/**
 * Bescherm de automatische mobiele knop tegen overschrijven door het boekkaartscript.
 *
 * @param array  $config Knop met de bestaande tekst en ankers.
 * @param string $type   Soort pagina uit de pagina-instellingen.
 * @param array  $eigen  Opgeslagen instellingen voor deze paginasoort.
 * @return array
 */
function sfp_page_config_dienst_knop( $config, $type, $eigen ) {
    if ( sfp_page_config_dienst_type() !== $type ) {
        return $config;
    }
    if ( 'incompany' === $type && 'calculator' === ( $config['ankers'][0] ?? '' ) ) {
        // De berekening staat vóór de boekkaart. Behoud ook de bestaande terugvalankers.
        $config['vast'] = true;
    } elseif ( 'training' === $type && 'cvd' === sfp_page_config_dienst_merk()
        && in_array( $eigen['doel'] ?? '', array( '', 'form' ), true )
        && empty( $eigen['anchor'] ) && empty( $eigen['href'] ) && empty( $eigen['link'] )
        && array( 'inschrijven', 'aanvragen' ) === $config['ankers']
        && sfp_page_config_tekst_standaard( 'knop_training' ) === $config['text'] ) {
        // Het kennismakingsgesprek is het tweede tabblad van de inschrijfsectie.
        $config['ankers'] = array( 'orientatiegesprek' );
        $config['vast']   = true;
    }
    return $config;
}

/**
 * Houd de bestaande formulierkeuze, de groepgegevens en de afhandeling bij SureForms.
 *
 * @param string $html Gerenderde sectie.
 * @param array  $blok Geparseerd blok.
 * @return string
 */
function sfp_page_config_dienst_contact( $html, $blok ) {
    $soort = sfp_page_config_dienst_type();
    if ( ! $soort || wp_is_json_request() ) {
        return $html;
    }
    if ( 'training' === $soort && 'cvd' === sfp_page_config_dienst_merk() && str_contains( $html, 'id="srfm-form-23807"' ) ) {
        return sfp_page_config_dienst_veldlabels( $html );
    }
    $anker = $blok['attrs']['anker'] ?? '';
    if ( ! in_array( $anker, array( 'inschrijven', 'proefsessie', 'aanvragen' ), true ) || ! str_contains( $html, 'sfp-boekkaart' )
        || 2 !== substr_count( $html, 'class="sfp-tabpaneel" role="tabpanel"' ) ) {
        return $html;
    }

    // De bestaande formulierwissel en kernzin gebruiken dezelfde cursusdata. Volle groepen houden hun eigen route.
    if ( 'inschrijven' === $anker && 'training' === $soort && sfp_page_config_wachtlijst_stand( get_queried_object_id() ) ) {
        $teksten = array(
            '~(<p class="is-style-sfp-label\b[^"]*">)[^<]*(</p>)~' => 'kv_training_titel',
            '~(<h2\b[^>]*>)[^<]*(</h2>)~' => 'dienst_wachtlijst_titel',
            '~(<div class="sfp-tablijst" role="tablist" aria-label=")[^"]*(")~' => 'dienst_wachtlijst_tabs',
            '~(<button\b[^>]* role="tab"[^>]*>)[^<]*(</button>)~' => 'groep_wachtlijst_status',
        );
        foreach ( $teksten as $patroon => $sleutel ) {
            $html = preg_replace_callback(
                $patroon,
                static function ( $delen ) use ( $sleutel ) {
                    return $delen[1] . esc_html( sfp_page_config_tekst( $sleutel ) ) . $delen[2];
                },
                $html,
                1
            ) ?? $html;
        }
    }

    $html = sfp_page_config_dienst_veldlabels( $html );
    return sfp_page_config_dienst_contactregel( $html );
}

/**
 * Hergebruik de inschrijflabels. Het keuzemenu heeft alleen vóór het vullen nog zijn eigen datumtekst.
 *
 * @param string $html Sectie met één formulier.
 * @return string
 */
function sfp_page_config_dienst_veldlabels( $html ) {
    if ( ! preg_match( '~\sid="srfm-form-([0-9]+)"~', $html, $formulier ) ) {
        return $html;
    }
    $html = sfp_page_config_home_veldlabels( $html );
    // SureForms gebruikt klassen voor de algemene foutregels, maar nog vaste ID's voor de verzendknop en afzender.
    $html = preg_replace(
        '~(<p )id="srfm-error-message"( class="srfm-common-error-message srfm-error-message srfm-(head|footer)-error")~',
        '${1}id="srfm-error-message-' . $formulier[1] . '-${3}"${2}',
        $html
    ) ?? $html;

    $id = 'sfp-groep-' . $formulier[1];
    return preg_replace_callback(
        '~(<div class="srfm-block-wrap srfm-dropdown-common-wrap">\s*)<select\b(?![^>]*\sid=)([^>]*>\s*<option\b[^>]*class="srfm-dropdown-placeholder"[^>]*>)([^<]+)~',
        static function ( $delen ) use ( $id ) {
            $naam = html_entity_decode( trim( $delen[3] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            return '<label class="sfp-home-veldnaam" for="' . esc_attr( $id ) . '">' . esc_html( $naam ) . '</label>'
                . $delen[1] . '<select id="' . esc_attr( $id ) . '"' . $delen[2] . $delen[3];
        },
        $html,
        1
    ) ?? $html;
}

/**
 * Verplaats de gegenereerde contactregel tot na beide panelen. Verwijder een tweede
 * kleine bel- en mailregel uitsluitend als die dezelfde twee bestemmingen heeft.
 *
 * @param string $html Gerenderde contactsectie.
 * @return string
 */
function sfp_page_config_dienst_contactregel( $html ) {
    if ( 1 !== preg_match_all( '~<p class="sfp-form-fallback">[^<]*(?:<a [^>]+>[^<]+</a>[^<]*)+</p>~', $html, $regels )
        || ! preg_match( '~(?:\s*</div>){4}\s*</section>\s*$~', $html, $einde ) ) {
        return $html;
    }
    $regel = $regels[0][0];
    $html  = str_replace( $regel, '', $html );
    if ( preg_match( '~<p class="is-style-sfp-klein\b[^"]*">[^<]*(?:<a [^>]+>[^<]+</a>[^<]*){2}</p>~', $html, $extra ) ) {
        $patroon = '~href="((?:tel|mailto):[^"]+)"~';
        if ( 2 === preg_match_all( $patroon, html_entity_decode( $regel, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $links )
            && 2 === preg_match_all( $patroon, html_entity_decode( $extra[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $overig )
            && $links[1] === $overig[1] ) {
            $html = str_replace( $extra[0], '', $html );
        }
    }
    return substr( $html, 0, -strlen( $einde[0] ) ) . $regel . $einde[0];
}
