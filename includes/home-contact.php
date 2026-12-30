<?php
/**
 * Afsluitende contactkaart van de vernieuwde homepages.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik de veldtekst en de werkelijke ID van SureForms, ook bij een textarea.
 * Laat de telefoonmodule, vereiste velden en bestaande labels intact.
 *
 * @param string $paneel Berichtpaneel van de contactkaart.
 * @return string
 */
function sfp_page_config_home_veldlabels( $paneel ) {
    preg_match_all( '~<label\b[^>]*\sfor="([^"]+)"~i', $paneel, $labels );
    return preg_replace_callback(
        '~(<div\s+class="srfm-block-wrap"\s*>\s*)(<(?:input|textarea)\b[^>]*>)~i',
        static function ( $delen ) use ( $labels ) {
            $veld = $delen[2];
            if ( ! preg_match( '/\sid="(srfm-[a-zA-Z0-9_=-]+)"/', $veld, $id )
                || in_array( $id[1], $labels[1], true )
                || ! preg_match( '/\sclass="[^"]*\bsrfm-input-common\b/', $veld )
                || ! preg_match( '/\splaceholder="([^"]+)"/', $veld, $naam ) ) {
                return $delen[0];
            }
            $tekst = trim( html_entity_decode( $naam[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            if ( '' === $tekst ) {
                return $delen[0];
            }
            return '<label class="sfp-home-veldnaam" for="' . esc_attr( $id[1] ) . '">' . esc_html( $tekst ) . '</label>'
                . $delen[1] . str_replace( $naam[0], '', $veld );
        },
        $paneel
    ) ?? $paneel;
}

/**
 * Plaats de bestaande bel- en maillink eenmalig na beide tabpanelen.
 * Dit gebeurt na de tweede render door het tabsblok. De agenda kan nog
 * een shortcode zijn. SwS heeft hiervoor al een eigen uitvoerfilter.
 *
 * @param string $html Gerenderde sectie.
 * @param array  $blok Geparseerd blok.
 * @return string
 */
function sfp_page_config_home_contact( $html, $blok ) {
    $anker = $blok['attrs']['anker'] ?? '';
    if ( ! in_array( $anker, array( 'kennismaken', 'call' ), true ) || wp_is_json_request() ) {
        return $html;
    }

    $merk   = sfp_page_config_home_merk();
    $form   = array(
        'dps' => 1801,
        'dga' => 23142,
        'cvd' => 23158,
        'dst' => 23075,
        'slb' => 283,
    );
    $paneel = '<div class="sfp-tabpaneel" role="tabpanel"';
    $tabs   = explode( $paneel, $html );
    if ( ! isset( $form[ $merk ] ) || ( 'slb' === $merk ? 'call' : 'kennismaken' ) !== $anker
        || 3 !== count( $tabs ) || ! str_contains( $tabs[0], 'sfp-boekkaart' )
        || ( ! str_contains( $tabs[1], 'latepoint' ) && ! str_contains( $tabs[1], 'sfp-lp-laat' ) )
        || ( ! str_contains( $tabs[2], 'id="srfm-form-' . $form[ $merk ] . '"' )
            && ! str_contains( $tabs[2], 'id="srfm-success-message-page-' . $form[ $merk ] . '"' ) ) ) {
        return $html;
    }

    $tabs[2] = sfp_page_config_home_veldlabels( $tabs[2] );

    // Controleer de sluitingen van paneel, tabs, kolom, boekkaart en sectie.
    $einde = '~(?<regel><p class="sfp-form-fallback">[^<]*(?:<a [^>]+>[^<]+</a>[^<]*)+</p>)?'
        . '(?<paneel>\s*</div>)(?<slot>(?:\s*</div>){4}\s*</section>\s*)$~';
    if ( ! preg_match( $einde, $tabs[2], $delen ) || substr_count( $html, '<p class="sfp-form-fallback">' ) !== (int) ( '' !== $delen['regel'] ) ) {
        return implode( $paneel, $tabs );
    }
    if ( '' === $delen['regel'] ) {
        // Respecteer de instelling, de formulierselectie en een actieve eigen snippet.
        return implode( $paneel, $tabs );
    }
    $regel = $delen['regel'];
    $regel = preg_replace(
        '~(<a href="tel:\+31(\d{2})(\d{3})(\d{4})">)[^<]*(</a>)~',
        '${1}+31 $2 $3 $4$5',
        $regel,
        1
    ) ?? $regel;

    $tabs[2] = substr( $tabs[2], 0, -strlen( $delen[0] ) ) . $delen['paneel'] . $regel . $delen['slot'];
    return implode( $paneel, $tabs );
}
add_filter( 'render_block_sfp/sectie', 'sfp_page_config_home_contact', 40, 2 );
