<?php
/**
 * Weergave van de inhoud op de geselecteerde incompanydetailpagina's.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik dezelfde regels en bedragen als de calculator en de pdf.
 * Laat de tablet staan als de referentieopbouw niet meer van toepassing is.
 *
 * @param string $sectie Begrotingsblok.
 * @return string
 */
function sfp_page_config_detail_begroting( $sectie ) {
    if ( str_contains( $sectie, 'sfp-telefoon' ) || ! str_contains( $sectie, 'sfp-kolommen--tekst-boek' ) ) {
        return $sectie;
    }

    $tags = new WP_HTML_Tag_Processor( $sectie );
    if ( ! $tags->next_tag( array( 'class_name' => 'wp-block-button__link' ) ) ) {
        return $sectie;
    }
    $doel = $tags->get_attribute( 'href' );
    if ( ! is_string( $doel ) || ! esc_url( $doel ) || ! $tags->next_tag( 'FIGURE' ) || ! $tags->next_tag( 'A' ) || $doel !== $tags->get_attribute( 'href' ) ) {
        return $sectie;
    }

    $norm = sfp_calculator_site_norm();
    $som  = sfp_calculator_reken_voor( array( 'vorm' => '2' ), $norm, 12, false );
    if ( 2 !== $som['groepen']
        || array( 'vorm_2', 'begeleiding' ) !== array_slice( array_column( $som['regels'], 'code' ), 0, 2 )
        || $som['totaal_excl'] !== $som['regels'][0]['bedrag'] + $som['regels'][1]['bedrag'] ) {
        return $sectie;
    }

    $tekst       = sfp_page_config_detail_voorbeeldteksten();
    $labels      = sfp_calculator_teksten( 'nl' );
    $training    = sfp_calculator_bedrag( $som['regels'][0]['bedrag'], $norm['valuta'] );
    $begeleiding = $som['regels'][1]['gratis'] ? $labels['inbegrepen'] : sfp_calculator_bedrag( $som['regels'][1]['bedrag'], $norm['valuta'] );
    $totaal      = sfp_calculator_bedrag( $som['totaal_excl'], $norm['valuta'] );
    $naam        = sprintf( $tekst['open'], $training, $begeleiding, $totaal );
    $voorbeeld   = '<a class="sfp-telefoon" href="' . esc_url( $doel ) . '" aria-label="' . esc_attr( $naam ) . '">'
        . '<span class="sfp-apparaat" aria-hidden="true"><span class="sfp-rand"><span class="sfp-scherm">'
        . '<span class="sfp-rubriek">' . esc_html( $tekst['titel'] ) . '</span>'
        . '<span class="sfp-specificatie">' . esc_html( $tekst['groep'] ) . '</span>';
    foreach ( array(
        'training'    => $training,
        'begeleiding' => $begeleiding,
        'totaal'      => $totaal,
    ) as $soort => $bedrag ) {
        $voorbeeld .= '<span class="sfp-regel"><span>' . esc_html( $tekst[ $soort ] ) . '</span><span class="sfp-bedrag">' . esc_html( $bedrag ) . '</span></span>';
    }
    $voorbeeld .= '</span></span></span></a>';

    $begin = strpos( $sectie, '<div class="wp-block-buttons' );
    return false === $begin ? $sectie : substr_replace( $sectie, $voorbeeld, $begin, 0 );
}

/**
 * Op kleine schermen kan de locatie op een eigen regel zonder los bolletje.
 * Ook de driedaagse variant gebruikt de bestaande titelopmaak van het blok.
 *
 * @param string $sectie Dagprogramma.
 * @return string
 */
function sfp_page_config_detail_dagen( $sectie ) {
    $sectie = str_replace(
        '<summary><span class="sfp-uitklap__titel"><span class="is-style-sfp-label">Dag ',
        '<summary><span class="sfp-uitklap__titel"><span class="sfp-dagnummer">Dag ',
        $sectie
    );
    $sectie = preg_replace(
        '~<summary>(Dag [123]) • ([^<]+)</summary>~u',
        '<summary><span class="sfp-uitklap__titel"><span class="sfp-dagnummer">$1</span> $2</span></summary>',
        $sectie
    );

    return preg_replace_callback(
        '~(<p\b[^>]*\bis-style-sfp-kernzin\b[^>]*>)([^<•]+) • ([^<•]+) • ([^<•]+)</p>~u',
        static function ( $delen ) {
            $duur = strlen( $delen[2] ) > 10 ? '<span class="sfp-dag-duur">' . $delen[2] . '</span>' : $delen[2];
            return $delen[1] . $duur . '<span class="sfp-dag-scheiding"> •</span> <span class="sfp-dag-tijden">' . $delen[3]
                . '</span> <span class="sfp-dag-plek"><span class="sfp-dag-scheiding">• </span>' . $delen[4] . '</span></p>';
        },
        $sectie,
        1
    );
}

/**
 * Woorddelen uit de goedgekeurde proef. Laat attributen, links en teksten
 * buiten het gekozen blok ongemoeid. De browser breekt alleen af bij krapte.
 *
 * @param string $sectie Inhoud met HTML.
 * @return string
 */
function sfp_page_config_detail_woorddelen( $sectie ) {
    static $woorden = array();
    if ( ! $woorden ) {
        $lijst = 'presentatie-vaardig-heden ont-wikkelen zelf-ver-trouwen op-bouwen Over-tui-gend pre-sen-teren over-tui-ging over-tui-gings-tech-nieken doel-gericht ver-binding pro-fes-sio-neel ont-spannen bood-schap ver-schijnen waar-neming ver-zoeken auto-riteit commu-niceren hiër-ar-chische her-kennen onder-stroom ge-ac-cep-teerd gespreks-partner didac-tische zelf-ver-zekerd weer-stand groeps-ont-wik-keling be-trokken-heid be-schikken werk-vormen onder-werp leer-ren-dement her-ken-bare formu-leren be-oordelen be-hoef-ten effec-tiever over-tui-gings-modellen voor-spellen stra-tegisch posi-ti-o-neren '
            . 'presentatie-training presentatie-technieken beïnvloedings-technieken spannings-elementen spannings-technieken gevoels-vocabulaire Assertiviteits-matrix grammofoon-plaat-techniek organisatie-politiek weerstands-signalen trainings-materiaal beïnvloedings-principes voor-bereidings-kosten coach-gesprekken trainings-dagen communicatie-technieken vooraf-gaand voor-bereiding Groeps-vorming praktijk-ervaring advies-trajecten meester-proef mini-training gevoels-woorden onder-handelen Asserti-viteit '
            . 'Incompany-training Incompany-cursus incompany-training incompany-cursus Advies-vaardigheden Vaardig-heden Commu-niceren onder-delen Groeps-dynamiek terugkom-sessie ontwikkel-kosten voor-bereidings Acti-verende Werk-vormen Commer-ciële Infor-matief Stra-tegisch Afhan-kelijk afhan-kelijk bedrijfs-training advies-gesprek';
        foreach ( explode( ' ', $lijst ) as $term ) {
            $woorden[ str_replace( '-', '', $term ) ] = str_replace( '-', '&shy;', $term );
        }
    }

    $delen = wp_html_split( $sectie );
    foreach ( $delen as $index => $deel ) {
        if ( 0 === $index % 2 && strlen( $deel ) >= 8 ) {
            $deel            = preg_replace( '~€ (\d[.]\d{3})~u', '€&nbsp;$1', $deel );
            $delen[ $index ] = preg_replace_callback(
                '~\b\p{L}{8,}\b~u',
                static function ( $woord ) use ( $woorden ) {
                    return $woorden[ $woord[0] ] ?? $woord[0];
                },
                $deel
            ) ?? $deel;
        }
    }
    return implode( '', $delen );
}

/**
 * Verwerk alleen de betreffende secties uit de reeds afgebakende pagina.
 *
 * @param string $html Gerenderde blokken.
 * @return string
 */
function sfp_page_config_detail_inhoud( $html ) {
    return preg_replace_callback(
        '~<section\b[^>]*>.*?</section>~is',
        static function ( $delen ) {
            $sectie = $delen[0];
            if ( preg_match( '~<(?:script|style|textarea|template|code)\b~i', $sectie ) ) {
                return $sectie;
            }
            if ( str_contains( $sectie, 'id="calculator"' ) ) {
                return sfp_page_config_detail_begroting( $sectie );
            }
            if ( str_contains( $sectie, 'sfp-uitklap--programma' ) ) {
                $sectie = sfp_page_config_detail_dagen( $sectie );
            } elseif ( str_contains( $sectie, 'sfp-faq__vraag' ) ) {
                $sectie = str_replace( ' Effectief Presenteren</h2>', ' <span class="sfp-naam-opleiding">Effectief Presenteren</span></h2>', $sectie );
            } elseif ( str_contains( $sectie, 'id="boek"' ) && str_contains( $sectie, 'sfp-kolommen--boek ' ) ) {
                $sectie = str_replace( ' De FASTER-methode</h2>', ' <span class="sfp-boektitel">De FASTER-methode</span></h2>', $sectie );
            } elseif ( ! str_contains( $sectie, 'sfp-uitkomsten' ) ) {
                return $sectie;
            }
            return sfp_page_config_detail_woorddelen( $sectie );
        },
        $html
    ) ?? $html;
}
