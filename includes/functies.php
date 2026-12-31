<?php
/**
 * SFP Beheer op de hoofdsite bepaalt de keuze per merk.
 * Alleen openbare opmaakfuncties registreren. Geen rechten, sleutels of code.
 * Een site leest tijdens een paginabezoek alleen zijn eigen opgeslagen stand.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/** De vaste adressen uit de merkbron. De bewerkbare logolijst is geen toegangscontrole. */
function sfp_page_config_functies_sites() {
    return array(
        'sfp' => 'schoolforprofessionals.com',
        'dps' => 'depresenteerschool.nl',
        'dga' => 'degespreksacademie.nl',
        'cvd' => 'centrumvoordidactiek.nl',
        'dst' => 'deschrijftrainers.nl',
        'slb' => 'stephanborggreve.com',
        'sws' => 'speakwithsteve.com',
        'fl'  => 'falaliberada.com.br',
    );
}

/**
 * Bepaal de sitecode op basis van het huidige domein.
 */
function sfp_page_config_functies_site() {
    $host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
    return array_search( preg_replace( '/^www\./', '', $host ), sfp_page_config_functies_sites(), true );
}

/** De centrale lijst met de weergavekeuzes per merk. */
function sfp_page_config_functies_register() {
    return array(
        'koppen'     => array(
            'naam'   => 'Koppen over de volle breedte',
            'uitleg' => 'Koppen gebruiken de ruimte in hun kolom. De tekst loopt vanzelf door naar de volgende regel.',
            'deels'  => array( 'sws' => 'Alleen de homepage' ),
        ),
        'portretten' => array(
            'naam'   => 'Portretten bij het aantal deelnemers',
            'uitleg' => 'Toon drie gegenereerde portretten bij de deelnemersregel, ook zonder initialen. De foto’s zijn illustratief en staan los van Google-reviews.',
        ),
    );
}

/**
 * Deelnemersregels krijgen standaard drie portretten. Null behoudt de gedeeltelijke toepassing.
 *
 * @param string $functie Sleutel van de functie.
 * @param string $site Code van de website.
 */
function sfp_page_config_functies_begin( $functie, $site ) {
    if ( 'portretten' === $functie ) {
        return isset( sfp_page_config_functies_sites()[ $site ] );
    }
    return isset( sfp_page_config_functies_register()[ $functie ]['deels'][ $site ] ) ? null : false;
}

/**
 * De huidige keuze voor één bekende website, zonder beheerinformatie.
 *
 * @param array  $stand Opgeslagen functiekeuzes.
 * @param string $site Code van de website.
 */
function sfp_page_config_functies_selectie( $stand, $site ) {
    $keuzes = array();
    foreach ( sfp_page_config_functies_register() as $id => $functie ) {
        $keuze         = $stand['keuzes'][ $id ][ $site ] ?? null;
        $keuzes[ $id ] = is_bool( $keuze ) ? $keuze : sfp_page_config_functies_begin( $id, $site );
    }
    return array(
        'schema' => 1,
        'site'   => $site,
        'versie' => (int) ( $stand['versie'] ?? 0 ),
        'keuzes' => $keuzes,
    );
}

/**
 * Op de bronsite is de actuele keuze direct bekend. Elders geldt de laatste geldige kopie.
 *
 * @param string $functie Sleutel van de functie.
 */
function sfp_page_config_functie_actief( $functie ) {
    $site = sfp_page_config_functies_site();
    if ( ! $site || ! isset( sfp_page_config_functies_register()[ $functie ] ) ) {
        return false;
    }
    if ( 'sfp' === $site ) {
        $stand = sfp_page_config_functies_selectie( get_option( 'sfp_page_config_functies', array() ), $site );
    } else {
        $stand = get_option( 'sfp_page_config_functies_kopie', array() );
    }
    if ( ( $stand['site'] ?? '' ) === $site && is_bool( $stand['keuzes'][ $functie ] ?? null ) ) {
        return $stand['keuzes'][ $functie ];
    }
    // Een kopie van vóór de uitgave kent de nieuwe keuze nog niet.
    $begin = sfp_page_config_functies_begin( $functie, $site );
    if ( is_bool( $begin ) ) {
        return $begin;
    }
    return 'koppen' === $functie && 'sws' === $site && ! is_admin() && is_front_page() && is_page( 377 );
}

/**
 * Geef de keuzes per website terug voor het beheer.
 *
 * @param array $stand Opgeslagen functiekeuzes.
 */
function sfp_page_config_functies_beheer( $stand ) {
    $sites    = sfp_page_config_functies_sites();
    $functies = sfp_page_config_functies_register();
    foreach ( $sites as $site => $domein ) {
        foreach ( sfp_page_config_functies_selectie( $stand, $site )['keuzes'] as $id => $keuze ) {
            $functies[ $id ]['keuzes'][ $site ] = $keuze;
        }
    }
    return array(
        'versie'   => (int) ( $stand['versie'] ?? 0 ),
        'sites'    => $sites,
        'functies' => $functies,
    );
}

/**
 * Meld dat de opgeslagen keuzes intussen zijn gewijzigd.
 */
function sfp_page_config_functies_conflict() {
    return new WP_Error( 'sfp_functies_conflict', 'De keuzes zijn intussen gewijzigd. Laad de bestaande keuzes opnieuw.', array( 'status' => 409 ) );
}

/**
 * Alleen gewijzigde vinkjes verwerken. Verwerp het hele verzoek bij één onbekende of ongeldige keuze.
 *
 * @param array $oud Huidige functiekeuzes.
 * @param array $data Aangeleverde wijzigingen en versie.
 */
function sfp_page_config_functies_wijzig( $oud, $data ) {
    $fout = new WP_Error( 'sfp_functies_invoer', 'Controleer de website, de functie en de gekozen stand.', array( 'status' => 400 ) );
    if ( ! is_array( $data ) || array_diff( array_keys( $data ), array( 'versie', 'wijzigingen' ) )
        || ! is_int( $data['versie'] ?? null ) || $data['versie'] < 0
        || empty( $data['wijzigingen'] ) || ! is_array( $data['wijzigingen'] ) ) {
        return $fout;
    }
    if ( ( $oud['versie'] ?? 0 ) !== $data['versie'] ) {
        return sfp_page_config_functies_conflict();
    }
    $nieuw    = $oud;
    $sites    = sfp_page_config_functies_sites();
    $functies = sfp_page_config_functies_register();
    foreach ( $data['wijzigingen'] as $id => $rij ) {
        if ( ! isset( $functies[ $id ] ) || ! is_array( $rij ) || ! $rij ) {
            return $fout;
        }
        foreach ( $rij as $site => $aan ) {
            if ( ! isset( $sites[ $site ] ) || ( ! is_bool( $aan ) && ! ( null === $aan && isset( $functies[ $id ]['deels'][ $site ] ) ) ) ) {
                return $fout;
            }
            if ( sfp_page_config_functies_selectie( $oud, $site )['keuzes'][ $id ] !== $aan ) {
                $nieuw['keuzes'][ $id ][ $site ] = $aan;
            }
        }
    }
    if ( $nieuw !== $oud ) {
        $nieuw['versie'] = $data['versie'] + 1;
    }
    return $nieuw;
}

/**
 * Vergelijk ook bij het schrijven. Een tweede beheerder of een vertraagde
 * ophaaltaak kan zo geen nieuwere keuzes overschrijven. Niet automatisch laden.
 *
 * @param string      $optie Naam van de WordPress-optie.
 * @param array|false $oud Verwachte vorige waarde.
 * @param array       $nieuw Nieuwe waarde.
 */
function sfp_page_config_functies_bewaar( $optie, $oud, $nieuw ) {
    global $wpdb;
    if ( $oud === $nieuw ) {
        return true;
    }
    if ( false === $oud ) {
        // Ook de allereerste bewerking mag geen gelijktijdige keuze vervangen.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomaire voorwaarde voorkomt overschrijven van gelijktijdige wijzigingen.
        $aantal = $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
                $optie,
                maybe_serialize( $nieuw )
            )
        );
        wp_cache_delete( 'notoptions', 'options' );
        wp_cache_delete( $optie, 'options' );
        return 1 === $aantal;
    }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomaire voorwaarde voorkomt overschrijven van gelijktijdige wijzigingen.
    $aantal = $wpdb->update(
        $wpdb->options,
        array( 'option_value' => maybe_serialize( $nieuw ) ),
        array(
            'option_name'  => $optie,
            'option_value' => maybe_serialize( $oud ),
        ),
        array( '%s' ),
        array( '%s', '%s' )
    );
    wp_cache_delete( $optie, 'options' );
    return 1 === $aantal;
}

/**
 * Verwerk het beheer van de functiekeuzes via REST.
 *
 * @param WP_REST_Request $request Beheerverzoek.
 */
function sfp_page_config_functies_rest_beheer( $request ) {
    $optie = 'sfp_page_config_functies';
    $oud   = get_option( $optie, false );
    if ( 'POST' === $request->get_method() ) {
        $nieuw = sfp_page_config_functies_wijzig( $oud ? $oud : array(), $request->get_json_params() );
        if ( is_wp_error( $nieuw ) ) {
            return $nieuw;
        }
        if ( $nieuw && ! sfp_page_config_functies_bewaar( $optie, $oud, $nieuw ) ) {
            return sfp_page_config_functies_conflict();
        }
        $oud = $nieuw;
    }
    $antwoord = rest_ensure_response( sfp_page_config_functies_beheer( $oud ) );
    $antwoord->header( 'Cache-Control', 'private, no-store' );
    return $antwoord;
}

/**
 * Registreer de REST-routes voor functiekeuzes.
 */
function sfp_page_config_functies_rest() {
    register_rest_route(
        'sfp/v1',
        '/beheer/functies',
        array(
            'methods'             => array( 'GET', 'POST' ),
            'permission_callback' => function () {
                return 'sfp' === sfp_page_config_functies_site() && current_user_can( 'manage_options' );
            },
            'callback'            => 'sfp_page_config_functies_rest_beheer',
        )
    );
    $site = sfp_page_config_functies_site();
    if ( ! $site ) {
        return;
    }
    if ( 'sfp' !== $site ) {
        // Een beheerder kan de geplande taak vervroegen. Alleen de vaste bron bepaalt de stand.
        register_rest_route(
            'sfp/v1',
            '/beheer/functies/ververs',
            array(
                'methods'             => 'POST',
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
                'callback'            => function () use ( $site ) {
                    if ( true !== sfp_page_config_functies_ophalen() ) {
                        return new WP_Error( 'sfp_functies_sync', 'Ophalen mislukt. De vorige stand blijft gelden.', array( 'status' => 502 ) );
                    }
                    $kopie = get_option( 'sfp_page_config_functies_kopie', array() );
                    if ( ( $kopie['site'] ?? '' ) !== $site ) {
                        return sfp_page_config_functies_conflict();
                    }
                    $antwoord = rest_ensure_response( $kopie );
                    $antwoord->header( 'Cache-Control', 'private, no-store' );
                    return $antwoord;
                },
            )
        );
        return;
    }
    // Alleen de openbare weergavekeuze, per merk. Geen publieke schrijfroutes.
    register_rest_route(
        'sfp/v1',
        '/functies/(?P<site>[a-z]+)',
        array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => function ( $request ) {
                $site = $request->get_url_params()['site'];
                if ( ! isset( sfp_page_config_functies_sites()[ $site ] ) ) {
                    return new WP_Error( 'sfp_onbekende_site', 'Onbekende website.', array( 'status' => 404 ) );
                }
                $antwoord = rest_ensure_response( sfp_page_config_functies_selectie( get_option( 'sfp_page_config_functies', array() ), $site ) );
                $antwoord->header( 'Cache-Control', 'no-store' );
                return $antwoord;
            },
        )
    );
}
add_action( 'rest_api_init', 'sfp_page_config_functies_rest' );

/** Lees alleen bekende sleutels, zodat versies naast elkaar kunnen bestaan. */
function sfp_page_config_functies_ophalen() {
    $site = sfp_page_config_functies_site();
    if ( ! $site || 'sfp' === $site ) {
        return false;
    }
    $bron = 'https://' . sfp_page_config_functies_sites()['sfp'] . '/wp-json/sfp/v1/functies/' . $site;
    $res  = wp_safe_remote_get(
        $bron,
        array(
            'timeout'             => 6,
            'redirection'         => 0,
            'limit_response_size' => 8192,
            'headers'             => array( 'Cache-Control' => 'no-cache' ),
        )
    );
    if ( is_wp_error( $res ) ) {
        return $res;
    }
    $data  = json_decode( wp_remote_retrieve_body( $res ), true );
    $fout  = new WP_Error( 'sfp_functies_bron', 'Geen geldige nieuwe keuze ontvangen. De vorige stand blijft gelden.' );
    $optie = 'sfp_page_config_functies_kopie';
    $oud   = get_option( $optie, false );
    if ( 200 !== wp_remote_retrieve_response_code( $res ) || 1 !== ( $data['schema'] ?? null ) || ( $data['site'] ?? null ) !== $site
        || ! is_int( $data['versie'] ?? null ) || $data['versie'] < 0 || ! is_array( $data['keuzes'] ?? null )
        || ( ( $oud['site'] ?? '' ) === $site && $data['versie'] < $oud['versie'] ) ) {
        return $fout;
    }
    $nieuw = array(
        'site'   => $site,
        'versie' => $data['versie'],
        'keuzes' => array(),
    );
    foreach ( sfp_page_config_functies_register() as $id => $functie ) {
        if ( ! array_key_exists( $id, $data['keuzes'] ) ) {
            return $fout;
        }
        $aan = $data['keuzes'][ $id ];
        if ( ! is_bool( $aan ) && ! ( null === $aan && isset( $functie['deels'][ $site ] ) ) ) {
            return $fout;
        }
        $nieuw['keuzes'][ $id ] = $aan;
    }
    if ( ( $oud['site'] ?? '' ) === $site && $nieuw['versie'] === $oud['versie']
        && array_intersect_key( $oud['keuzes'], $nieuw['keuzes'] ) !== array_intersect_key( $nieuw['keuzes'], $oud['keuzes'] ) ) {
        return $fout;
    }
    if ( ! sfp_page_config_functies_bewaar( $optie, $oud, $nieuw ) ) {
        return $fout;
    }
    return true;
}

add_filter(
    'cron_schedules',
    function ( $schema ) {
        $schema['sfp_functies_kwartier'] = array(
            'interval' => 15 * MINUTE_IN_SECONDS,
            'display'  => 'Elk kwartier voor SFP-functies',
        );
        return $schema;
    }
);
add_action(
    'init',
    function () {
        $site = sfp_page_config_functies_site();
        if ( $site && 'sfp' !== $site && ! wp_next_scheduled( 'sfp_functies_ophalen' ) ) {
            wp_schedule_event( time() + MINUTE_IN_SECONDS, 'sfp_functies_kwartier', 'sfp_functies_ophalen' );
        }
    }
);
add_action( 'sfp_functies_ophalen', 'sfp_page_config_functies_ophalen' );
