<?php
/**
 * SFP Page Config - Infographics (3.89.0)
 *
 * Eén gedeeld berichttype Infographics voor alle acht sites, met drie
 * weergaven die uit dezelfde publicatie lezen:
 *
 *   - het archief (/infographics/): kaarten, automatisch gevuld;
 *   - de zelfstandige infographicpagina (/infographics/<naam>/): het vaste
 *     adres voor delen en bronvermelding;
 *   - het blok Infographic in een artikel: een compacte kaart die de
 *     infographic boven het artikel opent.
 *
 * Bron: briefing "Infographics op alle acht sites" en de aanvulling
 * "Infographic in een artikel" (beide 14-12-2026, ontwerp goedgekeurd door
 * Stephan). De opmaak staat in assets/infographic.css en
 * assets/blokken/infographic-kaart.css, de bediening in
 * assets/infographic.js, de weergave in includes/infographic-weergave.php.
 *
 * Aan per site met het onderdeel Infographics (standaard uit). Uit betekent:
 * geen berichttype, geen adressen, geen blok.
 *
 * Wat de redactie invult, staat op één plek: de publicatie. Titel, kaartbeeld
 * (uitgelichte afbeelding), toelichting (samenvatting) en tekstversie (de
 * inhoud) zijn de gewone velden van WordPress; de rest staat in het vak
 * Infographic onder de editor. Merk, taal, adressen en bronvermelding leidt
 * de plugin af. Kleuren via --sfp-b-*, letters via Astra en de
 * kopfontvariabelen: geen merkwaarden in code.
 *
 * @package SFP_Page_Config
 * @since   3.89.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/bestanden.php';

/* =========================================================================
 * Aan of uit, adres en taal
 * ====================================================================== */

/**
 * Staat het onderdeel Infographics aan op deze site?
 *
 * @return bool
 */
function sfp_page_config_infographic_aan() {
    return function_exists( 'sfp_page_config_onderdeel_aan' ) && sfp_page_config_onderdeel_aan( 'infographics' );
}

/**
 * De talen waarin een infographic kan verschijnen.
 *
 * @return string[]
 */
function sfp_page_config_infographic_talen() {
    return array( 'nl', 'en', 'pt' );
}

/**
 * De taal van de site, als nl, en of pt.
 *
 * @return string
 */
function sfp_page_config_infographic_sitetaal() {
    return function_exists( 'sfp_page_config_taal' ) ? sfp_page_config_taal() : 'nl';
}

/**
 * Het adres van het archief per taal. Het archief in de taal van de site
 * staat op dit adres; een tweede taal (SFP en SLB) op /<taal>/<adres>/.
 *
 * @param  string|null $taal nl, en of pt; null voor de taal van de site.
 * @return string
 */
function sfp_page_config_infographic_slug( $taal = null ) {
    $taal  = null === $taal ? sfp_page_config_infographic_sitetaal() : $taal;
    $slugs = array(
        'nl' => 'infographics',
        'en' => 'infographics',
        'pt' => 'infograficos',
    );
    return isset( $slugs[ $taal ] ) ? $slugs[ $taal ] : $slugs['nl'];
}

/**
 * Een vaste tekst in de taal van de publicatie. In de taal van de site telt
 * de eigen tekst van het scherm Teksten mee; in een andere taal geldt de
 * standaard van die taal.
 *
 * @param  string $sleutel Sleutel zonder het voorvoegsel ig_.
 * @param  string $taal    nl, en of pt; leeg voor de taal van de site.
 * @return string
 */
function sfp_page_config_infographic_tekst( $sleutel, $taal = '' ) {
    $sleutel = 'ig_' . $sleutel;
    if ( '' === $taal || sfp_page_config_infographic_sitetaal() === $taal ) {
        return function_exists( 'sfp_page_config_tekst' ) ? (string) sfp_page_config_tekst( $sleutel ) : '';
    }
    return function_exists( 'sfp_page_config_tekst_standaard' ) ? (string) sfp_page_config_tekst_standaard( $sleutel, $taal ) : '';
}

/**
 * De taal van een publicatie: het eigen veld, anders de taal van de site.
 *
 * @param  int $post_id Publicatie.
 * @return string
 */
function sfp_page_config_infographic_taal( $post_id ) {
    $taal = (string) get_post_meta( (int) $post_id, 'sfp_ig_taal', true );
    return in_array( $taal, sfp_page_config_infographic_talen(), true ) ? $taal : sfp_page_config_infographic_sitetaal();
}

/**
 * Het adres van het archief in een taal.
 *
 * @param  string $taal nl, en of pt; leeg voor de taal van de site.
 * @return string
 */
function sfp_page_config_infographic_archief_url( $taal = '' ) {
    $site = sfp_page_config_infographic_sitetaal();
    $taal = '' === $taal ? $site : $taal;
    if ( $taal === $site ) {
        return home_url( user_trailingslashit( sfp_page_config_infographic_slug( $site ) ) );
    }
    return home_url( user_trailingslashit( $taal . '/' . sfp_page_config_infographic_slug( $taal ) ) );
}

/**
 * Het stabiele beeldadres van een publicatie. Het adres blijft gelijk als de
 * redactie het beeld vervangt en stuurt door naar het actuele bestand, zodat
 * een al uitgegeven insluitcode de nieuwe versie toont.
 *
 * @param  WP_Post $post Publicatie.
 * @return string
 */
function sfp_page_config_infographic_beeld_adres( $post ) {
    return home_url( user_trailingslashit( sfp_page_config_infographic_slug() . '/' . $post->post_name . '/beeld' ) );
}

/* =========================================================================
 * Berichttype en velden
 * ====================================================================== */

/**
 * De velden van een publicatie, naast titel, samenvatting, inhoud en
 * uitgelichte afbeelding.
 *
 * @return array<string, array{soort: string, label: string, hulp: string}>
 */
function sfp_page_config_infographic_velden() {
    return array(
        'sfp_ig_uitspraak'     => array(
            'soort' => 'tekst',
            'label' => 'Uitspraak in de tekstballon',
            'hulp'  => 'Een korte zin van de spreker, met aanhalingstekens. Leeg: de kaart toont het beeld zonder ballon.',
        ),
        'sfp_ig_punt'          => array(
            'soort' => 'getal',
            'label' => 'Plek van de spreker in de illustratie (procent vanaf links)',
            'hulp'  => 'Waar het hoofd van de spreker staat: 0 is de linkerrand, 50 het midden, 100 de rechterrand. De punt van de ballon wijst daar vanzelf naartoe. Leeg: de standaardplek.',
        ),
        'sfp_ig_pijl'          => array(
            'soort' => 'tekst',
            'label' => 'Tekst van de pijllink op de kaart',
            'hulp'  => 'Een concrete actie, bijvoorbeeld: Bekijk het gesprek in drie stappen.',
        ),
        'sfp_ig_h1'            => array(
            'soort' => 'tekst',
            'label' => 'Kop op de eigen pagina',
            'hulp'  => 'Een korte vraag. Leeg: de titel.',
        ),
        'sfp_ig_intro'         => array(
            'soort' => 'lang',
            'label' => 'Introductie op de eigen pagina',
            'hulp'  => 'Eén korte alinea.',
        ),
        'sfp_ig_beeld'         => array(
            'soort' => 'beeld',
            'label' => 'Volledige infographic',
            'hulp'  => 'Het hele beeld. De alt-tekst komt uit de mediabibliotheek: zeg kort wat het beeld toont.',
        ),
        'sfp_ig_onderschrift'  => array(
            'soort' => 'tekst',
            'label' => 'Onderschrift',
            'hulp'  => 'Eén kort inzicht onder het beeld.',
        ),
        'sfp_ig_artikel'       => array(
            'soort' => 'bericht',
            'label' => 'Verdiepend artikel (nummer van het bericht)',
            'hulp'  => 'Het artikel in dezelfde taal. Alleen een gepubliceerd bericht verschijnt.',
        ),
        'sfp_ig_artikel_vraag' => array(
            'soort' => 'tekst',
            'label' => 'Vraag op de artikelkaart',
            'hulp'  => 'Bijvoorbeeld: Wanneer helpt de LSD-techniek? Leeg: de titel van het artikel.',
        ),
        'sfp_ig_taal'          => array(
            'soort' => 'taal',
            'label' => 'Taal van deze publicatie',
            'hulp'  => 'Leeg: de taal van de site. Alleen SFP en SLB publiceren in twee talen.',
        ),
    );
}

/**
 * Maak de waarde van een veld schoon.
 *
 * @param  string $sleutel Veld.
 * @param  mixed  $waarde  Ruwe waarde.
 * @return string|int
 */
function sfp_page_config_infographic_veld_schoon( $sleutel, $waarde ) {
    $velden = sfp_page_config_infographic_velden();
    $soort  = isset( $velden[ $sleutel ] ) ? $velden[ $sleutel ]['soort'] : 'tekst';
    switch ( $soort ) {
        case 'beeld':
        case 'bericht':
            return max( 0, (int) $waarde );
        case 'getal':
            $waarde = trim( (string) $waarde );
            return '' === $waarde ? '' : (string) max( 0, min( 100, (int) $waarde ) );
        case 'taal':
            $waarde = strtolower( trim( (string) $waarde ) );
            return in_array( $waarde, sfp_page_config_infographic_talen(), true ) ? $waarde : '';
        case 'lang':
            return trim( sanitize_textarea_field( (string) $waarde ) );
        default:
            return trim( sanitize_text_field( (string) $waarde ) );
    }
}

add_action( 'init', 'sfp_page_config_infographic_registreer', 12 );

/**
 * Registreer het berichttype, de velden en de adresregels.
 */
function sfp_page_config_infographic_registreer() {
    if ( ! sfp_page_config_infographic_aan() || post_type_exists( 'infographic' ) ) {
        return;
    }
    $taal  = sfp_page_config_infographic_sitetaal();
    $slug  = sfp_page_config_infographic_slug( $taal );
    $namen = array(
        'nl' => array( 'Infographics', 'Infographic' ),
        'en' => array( 'Infographics', 'Infographic' ),
        'pt' => array( 'Infográficos', 'Infográfico' ),
    );
    $naam  = isset( $namen[ $taal ] ) ? $namen[ $taal ] : $namen['nl'];
    register_post_type(
        'infographic',
        array(
            'labels'       => array(
                'name'           => $naam[0],
                'singular_name'  => $naam[1],
                'menu_name'      => $naam[0],
                'name_admin_bar' => $naam[1],
                'all_items'      => $naam[0],
                'archives'       => $naam[0],
            ),
            'public'       => true,
            'hierarchical' => false,
            'has_archive'  => $slug,
            'show_in_rest' => true,
            'rest_base'    => 'infographics',
            'menu_icon'    => 'dashicons-format-image',
            'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'custom-fields', 'revisions' ),
            'rewrite'      => array(
                'slug'       => $slug,
                'with_front' => false,
            ),
        )
    );

    foreach ( sfp_page_config_infographic_velden() as $sleutel => $veld ) {
        $heel = in_array( $veld['soort'], array( 'beeld', 'bericht' ), true );
        register_post_meta(
            'infographic',
            $sleutel,
            array(
                'type'              => $heel ? 'integer' : 'string',
                'single'            => true,
                'show_in_rest'      => true,
                'default'           => $heel ? 0 : '',
                'sanitize_callback' => function ( $waarde ) use ( $sleutel ) {
                    return sfp_page_config_infographic_veld_schoon( $sleutel, $waarde );
                },
                'auth_callback'     => function ( $toegestaan, $meta, $post_id ) {
                    return current_user_can( 'edit_post', $post_id );
                },
            )
        );
    }

    // Het stabiele beeldadres, en het archief in een tweede taal.
    add_rewrite_rule( '^' . preg_quote( $slug, '#' ) . '/([^/]+)/beeld/?$', 'index.php?infographic=$matches[1]&sfp_ig_beeld=1', 'top' );
    foreach ( sfp_page_config_infographic_talen() as $andere ) {
        if ( $andere !== $taal ) {
            add_rewrite_rule( '^' . $andere . '/' . preg_quote( sfp_page_config_infographic_slug( $andere ), '#' ) . '/?$', 'index.php?post_type=infographic&sfp_ig_taal=' . $andere, 'top' );
        }
    }

    // De adresregels één keer opnieuw opbouwen als het onderdeel aan of uit gaat
    // (zelfde mechaniek als de berichttypes in fundament.php, die op 99 vergelijkt).
    $eigen   = isset( $GLOBALS['sfp_page_config_eigen_berichttypes'] ) ? (array) $GLOBALS['sfp_page_config_eigen_berichttypes'] : array();
    $eigen[] = 'infographic:' . $slug . ':2';
    $GLOBALS['sfp_page_config_eigen_berichttypes'] = $eigen;
}

add_filter( 'query_vars', 'sfp_page_config_infographic_query_vars' );

/**
 * De eigen adresvariabelen.
 *
 * @param  string[] $vars Variabelen.
 * @return string[]
 */
function sfp_page_config_infographic_query_vars( $vars ) {
    $vars[] = 'sfp_ig_beeld';
    $vars[] = 'sfp_ig_taal';
    return $vars;
}

/* =========================================================================
 * Het archief: alleen gepubliceerd, alleen de taal van het archief
 * ====================================================================== */

/**
 * De taal van het archief dat deze aanvraag toont.
 *
 * @return string
 */
function sfp_page_config_infographic_archief_taal() {
    $taal = (string) get_query_var( 'sfp_ig_taal' );
    return in_array( $taal, sfp_page_config_infographic_talen(), true ) ? $taal : sfp_page_config_infographic_sitetaal();
}

/**
 * De voorwaarde op het taalveld voor een lijst in één taal. In de taal van
 * de site tellen ook publicaties zonder eigen taalveld mee.
 *
 * @param  string $taal nl, en of pt.
 * @return array
 */
function sfp_page_config_infographic_taal_voorwaarde( $taal ) {
    if ( sfp_page_config_infographic_sitetaal() !== $taal ) {
        return array(
            array(
                'key'   => 'sfp_ig_taal',
                'value' => $taal,
            ),
        );
    }
    return array(
        'relation' => 'OR',
        array(
            'key'     => 'sfp_ig_taal',
            'compare' => 'NOT EXISTS',
        ),
        array(
            'key'   => 'sfp_ig_taal',
            'value' => '',
        ),
        array(
            'key'   => 'sfp_ig_taal',
            'value' => $taal,
        ),
    );
}

add_action( 'pre_get_posts', 'sfp_page_config_infographic_archief_query' );

/**
 * Het archief toont alle gepubliceerde infographics van één taal op één
 * pagina, nieuwste eerst. Zes is een voorbeeld, geen limiet.
 *
 * @param WP_Query $query Query.
 */
function sfp_page_config_infographic_archief_query( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'infographic' ) ) {
        return;
    }
    $query->set( 'posts_per_page', -1 );
    $query->set( 'post_status', 'publish' );
    $query->set( 'has_password', false );
    $query->set( 'orderby', 'date' );
    $query->set( 'order', 'DESC' );
    $query->set( 'meta_query', sfp_page_config_infographic_taal_voorwaarde( sfp_page_config_infographic_archief_taal() ) );
}

/**
 * Gepubliceerde, openbare infographics in één taal, nieuwste eerst.
 *
 * @param  string $taal   nl, en of pt; leeg voor alle talen.
 * @param  int    $aantal Hoeveel; -1 voor alle.
 * @return WP_Post[]
 */
function sfp_page_config_infographic_lijst( $taal = '', $aantal = -1 ) {
    $args = array(
        'post_type'      => 'infographic',
        'post_status'    => 'publish',
        'has_password'   => false,
        'posts_per_page' => (int) $aantal,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
    if ( '' !== $taal ) {
        $args['meta_query'] = sfp_page_config_infographic_taal_voorwaarde( $taal ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- kleine lijst, alleen op het archief en in de editor.
    }
    return get_posts( $args );
}

/**
 * Is deze publicatie openbaar: gepubliceerd en zonder wachtwoord?
 *
 * @param  WP_Post|null $post Publicatie.
 * @return bool
 */
function sfp_page_config_infographic_openbaar( $post ) {
    return $post instanceof WP_Post && 'infographic' === $post->post_type && 'publish' === $post->post_status && '' === (string) $post->post_password;
}

/* =========================================================================
 * De gegevens van één publicatie, voor alle drie de weergaven
 * ====================================================================== */

/**
 * De tekstversie: de inhoud van de publicatie, als HTML. Zonder de filters
 * van the_content, zodat een blok Infographic in een artikel geen tweede
 * artikelopmaak start.
 *
 * @param  WP_Post $post Publicatie.
 * @return string
 */
function sfp_page_config_infographic_tekstversie( $post ) {
    static $bezig = array();
    if ( isset( $bezig[ $post->ID ] ) ) {
        return '';
    }
    $bezig[ $post->ID ] = true;
    $html               = (string) $post->post_content;
    if ( function_exists( 'do_blocks' ) ) {
        $html = do_blocks( $html );
    }
    if ( function_exists( 'wptexturize' ) ) {
        $html = wptexturize( $html );
    }
    unset( $bezig[ $post->ID ] );
    return trim( wp_kses_post( $html ) );
}

/**
 * Alles wat de weergaven van één publicatie nodig hebben. Ontbreekt een
 * onderdeel, dan is de waarde leeg en laat de weergave het weg: geen lege
 * knoppen en geen kapotte links.
 *
 * @param  WP_Post $post Publicatie.
 * @return array
 */
function sfp_page_config_infographic_gegevens( $post ) {
    $id    = (int) $post->ID;
    $taal  = sfp_page_config_infographic_taal( $id );
    $titel = trim( wp_strip_all_tags( get_the_title( $post ) ) );
    $meta  = function ( $sleutel ) use ( $id ) {
        return trim( (string) get_post_meta( $id, $sleutel, true ) );
    };

    // Het kaartbeeld: de uitgelichte afbeelding, klein geladen.
    $kaart_id   = (int) get_post_thumbnail_id( $id );
    $kaartbeeld = '';
    if ( $kaart_id ) {
        $kaartbeeld = (string) wp_get_attachment_image(
            $kaart_id,
            'medium_large',
            false,
            array(
                'alt'      => '',
                'loading'  => 'lazy',
                'decoding' => 'async',
                'sizes'    => '(max-width: 480px) 60vw, 235px',
            )
        );
    }

    // De volledige infographic.
    $beeld_id = (int) $meta( 'sfp_ig_beeld' );
    $beeld    = array(
        'id'      => 0,
        'url'     => '',
        'breedte' => 0,
        'hoogte'  => 0,
        'alt'     => '',
        'html'    => '',
        'vast'    => '',
    );
    if ( $beeld_id && wp_attachment_is_image( $beeld_id ) ) {
        $bron = wp_get_attachment_image_src( $beeld_id, 'full' );
        if ( is_array( $bron ) && ! empty( $bron[0] ) ) {
            $alt   = trim( (string) get_post_meta( $beeld_id, '_wp_attachment_image_alt', true ) );
            $beeld = array(
                'id'      => $beeld_id,
                'url'     => (string) $bron[0],
                'breedte' => (int) $bron[1],
                'hoogte'  => (int) $bron[2],
                'alt'     => $alt,
                'html'    => (string) wp_get_attachment_image(
                    $beeld_id,
                    'full',
                    false,
                    array(
                        'alt'           => $alt,
                        'loading'       => 'eager',
                        'decoding'      => 'async',
                        'fetchpriority' => 'high',
                        'sizes'         => '(max-width: 720px) 88vw, 547px',
                    )
                ),
                'vast'    => sfp_page_config_infographic_beeld_adres( $post ),
            );
        }
    }

    // De downloadbestanden: alleen welke er zijn. Ze hebben geen openbaar adres
    // (includes/infographic-download.php); de bezoeker vraagt ze per e-mail aan.
    $pdf = function_exists( 'sfp_page_config_infographic_download_aanbod' ) ? sfp_page_config_infographic_download_aanbod( $id ) : array();

    // Het verdiepende artikel: alleen als het gepubliceerd is.
    $artikel    = array(
        'url'   => '',
        'vraag' => '',
    );
    $artikel_id = (int) $meta( 'sfp_ig_artikel' );
    if ( $artikel_id && 'publish' === get_post_status( $artikel_id ) ) {
        $vraag   = $meta( 'sfp_ig_artikel_vraag' );
        $artikel = array(
            'url'   => (string) get_permalink( $artikel_id ),
            'vraag' => '' !== $vraag ? $vraag : trim( wp_strip_all_tags( get_the_title( $artikel_id ) ) ),
        );
    }

    $punt = $meta( 'sfp_ig_punt' );
    $h1   = $meta( 'sfp_ig_h1' );

    return array(
        'id'           => $id,
        'slug'         => (string) $post->post_name,
        'taal'         => $taal,
        'titel'        => $titel,
        'url'          => (string) get_permalink( $post ),
        'archief'      => sfp_page_config_infographic_archief_url( $taal ),
        'merk'         => trim( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ),
        'uitspraak'    => $meta( 'sfp_ig_uitspraak' ),
        'punt'         => '' === $punt ? '' : (string) max( 0, min( 100, (int) $punt ) ),
        'kaartbeeld'   => $kaartbeeld,
        'toelichting'  => trim( wp_strip_all_tags( (string) $post->post_excerpt ) ),
        'pijl'         => $meta( 'sfp_ig_pijl' ),
        'h1'           => '' !== $h1 ? $h1 : $titel,
        'intro'        => $meta( 'sfp_ig_intro' ),
        'beeld'        => $beeld,
        'onderschrift' => $meta( 'sfp_ig_onderschrift' ),
        'tekstversie'  => sfp_page_config_infographic_tekstversie( $post ),
        'pdf'          => $pdf,
        'artikel'      => $artikel,
    );
}

/**
 * Wat er nog ontbreekt aan een publicatie, in gewone taal. Voor de redactie.
 *
 * @param  array $ig Gegevens van sfp_page_config_infographic_gegevens().
 * @return string[]
 */
function sfp_page_config_infographic_ontbreekt( array $ig ) {
    $mist = array();
    if ( '' === $ig['kaartbeeld'] ) {
        $mist[] = 'Kaartbeeld (uitgelichte afbeelding): de kaart toont geen beeld.';
    }
    if ( '' === $ig['toelichting'] ) {
        $mist[] = 'Toelichting (samenvatting): de kaart toont alleen de titel.';
    }
    if ( '' === $ig['pijl'] ) {
        $mist[] = 'Tekst van de pijllink: de kaart gebruikt de standaardtekst.';
    }
    if ( '' === $ig['beeld']['url'] ) {
        $mist[] = 'Volledige infographic: de pagina toont alleen de tekstversie, en delen biedt geen insluitcode.';
    } elseif ( '' === $ig['beeld']['alt'] ) {
        $mist[] = 'Alt-tekst van de volledige infographic (mediabibliotheek).';
    }
    if ( '' === $ig['tekstversie'] ) {
        $mist[] = 'Tekstversie (de inhoud van deze publicatie): de links naar de tekst verdwijnen.';
    }
    if ( '' === $ig['onderschrift'] ) {
        $mist[] = 'Onderschrift onder het beeld.';
    }
    if ( ! function_exists( 'sfp_page_config_infographic_download_aan' ) || ! sfp_page_config_infographic_download_aan() ) {
        $mist[] = 'Downloads per e-mail staan uit op deze site: bezoekers zien geen knop Pdf.';
    } elseif ( sfp_page_config_infographic_download_bestanden( (int) $ig['id'] ) && ! sfp_page_config_infographic_download_vrij( (int) $ig['id'] ) ) {
        $mist[] = 'Downloads staan in de testmodus: bezoekers zien geen knop Pdf tot je ze bij deze infographic vrijgeeft.';
    } elseif ( ! in_array( 'klikbaar', $ig['pdf'], true ) ) {
        $mist[] = 'Klikbare pdf: ' . ( $ig['pdf'] ? 'de bezoeker ontvangt alleen de printversie.' : 'de knop Pdf verdwijnt.' );
    }
    if ( '' === $ig['artikel']['url'] ) {
        $mist[] = 'Verdiepend artikel (gepubliceerd): de artikelkaart verdwijnt.';
    }
    return $mist;
}

/* =========================================================================
 * Het stabiele beeldadres
 * ====================================================================== */

add_action( 'template_redirect', 'sfp_page_config_infographic_beeld_route', 0 );

/**
 * /infographics/<naam>/beeld/ stuurt door naar het actuele beeldbestand.
 * Tijdelijk (302) en een uur te bewaren, zodat een vervangen beeld binnen
 * een uur overal verschijnt en de server niet bij elke weergave op een
 * andere site wordt aangesproken.
 */
function sfp_page_config_infographic_beeld_route() {
    if ( ! sfp_page_config_infographic_aan() || ! get_query_var( 'sfp_ig_beeld' ) ) {
        return;
    }
    $post = get_queried_object();
    $url  = '';
    if ( sfp_page_config_infographic_openbaar( $post ) ) {
        $beeld_id = (int) get_post_meta( $post->ID, 'sfp_ig_beeld', true );
        if ( $beeld_id && wp_attachment_is_image( $beeld_id ) ) {
            $url = (string) wp_get_attachment_url( $beeld_id );
        }
    }
    if ( '' === $url ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
        return;
    }
    header( 'Cache-Control: public, max-age=3600' );
    header( 'X-Robots-Tag: noindex' );
    wp_safe_redirect( $url, 302, 'SFP Page Config' );
    exit;
}

/* =========================================================================
 * Sjabloon en Astra
 * ====================================================================== */

/**
 * Toont deze aanvraag het archief of een infographicpagina van de plugin?
 *
 * @return string 'archief', 'pagina' of ''.
 */
function sfp_page_config_infographic_weergave() {
    if ( is_admin() || ! sfp_page_config_infographic_aan() || is_feed() || is_embed() ) {
        return '';
    }
    if ( is_post_type_archive( 'infographic' ) ) {
        return 'archief';
    }
    if ( is_singular( 'infographic' ) && ! post_password_required() ) {
        return 'pagina';
    }
    return '';
}

add_filter( 'template_include', 'sfp_page_config_infographic_sjabloon', 999 );

/**
 * Het sjabloon van de plugin. Header, navigatie en footer blijven die van
 * het thema.
 *
 * @param  string $sjabloon Pad van het gekozen sjabloon.
 * @return string
 */
function sfp_page_config_infographic_sjabloon( $sjabloon ) {
    return '' !== sfp_page_config_infographic_weergave() ? SFP_PAGE_CONFIG_DIR . 'includes/infographic-sjabloon.php' : $sjabloon;
}

add_filter( 'astra_page_layout', 'sfp_page_config_infographic_astra_zijbalk', 99 );
add_filter( 'astra_get_content_layout', 'sfp_page_config_infographic_astra_indeling', 99 );
add_filter( 'astra_is_transparent_header', 'sfp_page_config_infographic_astra_header', 99 );
add_filter( 'astra_the_title_enabled', 'sfp_page_config_infographic_astra_titel', 99 );

/**
 * Geen zijbalk: het ontwerp heeft er geen.
 *
 * @param  string $layout Indeling.
 * @return string
 */
function sfp_page_config_infographic_astra_zijbalk( $layout ) {
    return '' !== sfp_page_config_infographic_weergave() ? 'no-sidebar' : $layout;
}

/**
 * Volle breedte zonder Astra-kader: de weergave bepaalt zelf de breedte.
 *
 * @param  string $layout Indeling.
 * @return string
 */
function sfp_page_config_infographic_astra_indeling( $layout ) {
    return '' !== sfp_page_config_infographic_weergave() ? 'page-builder' : $layout;
}

/**
 * Geen doorzichtige header: de titel staat op wit.
 *
 * @param  bool $aan Doorzichtige header aan.
 * @return bool
 */
function sfp_page_config_infographic_astra_header( $aan ) {
    return '' !== sfp_page_config_infographic_weergave() ? false : $aan;
}

/**
 * Geen tweede titel van het thema: de pagina heeft één zichtbare H1.
 *
 * @param  bool $aan Titel van het thema aan.
 * @return bool
 */
function sfp_page_config_infographic_astra_titel( $aan ) {
    return '' !== sfp_page_config_infographic_weergave() ? false : $aan;
}

add_filter( 'body_class', 'sfp_page_config_infographic_body_class' );

/**
 * Body-klasse voor de twee weergaven.
 *
 * @param  string[] $klassen Klassen.
 * @return string[]
 */
function sfp_page_config_infographic_body_class( $klassen ) {
    $weergave = sfp_page_config_infographic_weergave();
    if ( '' !== $weergave ) {
        $klassen[] = 'sfp-ig-' . $weergave;
    }
    return $klassen;
}

/* =========================================================================
 * CSS en script
 * ====================================================================== */

add_action( 'wp_head', 'sfp_page_config_infographic_head_css', 19 );

/**
 * De opmaak van archief en pagina, inline in de head (regel uit
 * includes/wp-rocket.php: nooit een losse stylesheet op de voorkant).
 */
function sfp_page_config_infographic_head_css() {
    $weergave = sfp_page_config_infographic_weergave();
    if ( '' === $weergave ) {
        return;
    }
    $css = '';
    if ( function_exists( 'sfp_page_config_blokken_geplaatst' ) ) {
        $geplaatst = sfp_page_config_blokken_geplaatst();
        if ( empty( $geplaatst['variabelen'] ) ) {
            $css .= sfp_page_config_blokken_css_variabelen();
            sfp_page_config_blokken_geplaatst( 'variabelen' );
        }
        // Het venster (vergroten) deelt zijn opmaak met het blok in een artikel.
        if ( 'pagina' === $weergave && empty( $geplaatst['infographic-kaart'] ) ) {
            $css .= sfp_page_config_css_lees( 'blokken/infographic-kaart.css' );
            sfp_page_config_blokken_geplaatst( 'infographic-kaart' );
        }
    }
    $css .= sfp_page_config_css_lees( 'infographic.css' );
    echo '<style id="sfp-infographic">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vaste CSS uit de plugin.
}

/**
 * Markeer dat het script nodig is (de pagina, of een blok in een artikel).
 *
 * @param  bool $zet True om te markeren.
 * @return bool
 */
function sfp_page_config_infographic_js_nodig( $zet = false ) {
    static $nodig = false;
    if ( $zet ) {
        $nodig = true;
    }
    return $nodig;
}

add_action( 'wp_footer', 'sfp_page_config_infographic_js', 20 );

/**
 * Het script: delen en kopiëren, vergroten, tekstversie, pdf-keuze. Niet
 * uitgesteld door WP Rocket (nowprocket in sfp_page_config_script_tag), zodat
 * de knoppen werken zodra de pagina er staat.
 */
function sfp_page_config_infographic_js() {
    if ( ! sfp_page_config_infographic_js_nodig() && 'pagina' !== sfp_page_config_infographic_weergave() ) {
        return;
    }
    if ( function_exists( 'sfp_page_config_script_tag' ) ) {
        sfp_page_config_script_tag( 'sfp-infographic-js', 'infographic.js' );
    }
}

/* =========================================================================
 * De redactie: het vak Infographic onder de editor
 * ====================================================================== */

add_action( 'add_meta_boxes_infographic', 'sfp_page_config_infographic_metavak' );

/**
 * Het vak met de velden van de publicatie.
 */
function sfp_page_config_infographic_metavak() {
    add_meta_box( 'sfp_infographic', 'Infographic', 'sfp_page_config_infographic_metavak_toon', 'infographic', 'normal', 'high' );
}

/**
 * Toon het vak: eerst wat er ontbreekt, dan de velden.
 *
 * @param WP_Post $post Publicatie.
 */
function sfp_page_config_infographic_metavak_toon( $post ) {
    wp_nonce_field( 'sfp_infographic_' . $post->ID, 'sfp_infographic_nonce' );
    if ( function_exists( 'wp_enqueue_media' ) ) {
        wp_enqueue_media();
    }
    $ig   = sfp_page_config_infographic_gegevens( $post );
    $mist = 'auto-draft' === $post->post_status ? array() : sfp_page_config_infographic_ontbreekt( $ig );

    echo '<p>De titel staat op de kaart en in de bronvermelding. De <strong>uitgelichte afbeelding</strong> is het kaartbeeld, de <strong>samenvatting</strong> de toelichting op de kaart, en de <strong>inhoud</strong> hierboven is de tekstversie: koppen als kop, een aangehaalde zin als citaat met de spreker eronder.</p>';
    if ( $mist ) {
        echo '<div class="notice notice-warning inline"><p><strong>Ontbreekt nog</strong></p><ul style="list-style:disc;margin-left:20px">';
        foreach ( $mist as $regel ) {
            echo '<li>' . esc_html( $regel ) . '</li>';
        }
        echo '</ul></div>';
    }
    if ( 'publish' === $post->post_status ) {
        echo '<p>Vast adres: <code>' . esc_html( $ig['url'] ) . '</code><br>Bronvermelding: <code>' . esc_html( $ig['merk'] . ' • ' . $ig['titel'] ) . '</code></p>';
    }

    echo '<table class="form-table" role="presentation"><tbody>';
    foreach ( sfp_page_config_infographic_velden() as $sleutel => $veld ) {
        $waarde = get_post_meta( $post->ID, $sleutel, true );
        $id     = 'veld_' . $sleutel;
        echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $veld['label'] ) . '</label></th><td>';
        switch ( $veld['soort'] ) {
            case 'lang':
                echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '">' . esc_textarea( (string) $waarde ) . '</textarea>';
                break;
            case 'getal':
                echo '<input type="number" min="0" max="100" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '" value="' . esc_attr( (string) $waarde ) . '">';
                break;
            case 'taal':
                echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '"><option value="">Taal van de site (' . esc_html( sfp_page_config_infographic_sitetaal() ) . ')</option>';
                foreach ( sfp_page_config_infographic_talen() as $taal ) {
                    echo '<option value="' . esc_attr( $taal ) . '"' . selected( (string) $waarde, $taal, false ) . '>' . esc_html( $taal ) . '</option>';
                }
                echo '</select>';
                break;
            case 'beeld':
                $bestand = (int) $waarde ? (string) wp_get_attachment_url( (int) $waarde ) : '';
                echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '" value="' . esc_attr( (string) (int) $waarde ) . '">'
                    . '<button type="button" class="button sfp-ig-kies" data-veld="' . esc_attr( $id ) . '" data-soort="image">Kies uit de mediabibliotheek</button> '
                    . '<button type="button" class="button-link sfp-ig-wis" data-veld="' . esc_attr( $id ) . '">Weghalen</button> '
                    . '<code class="sfp-ig-bestand" data-veld="' . esc_attr( $id ) . '">' . esc_html( '' !== $bestand ? basename( $bestand ) : 'Nog niets gekozen' ) . '</code>';
                break;
            case 'bericht':
                echo '<input type="number" min="0" step="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '" value="' . esc_attr( (int) $waarde ? (string) (int) $waarde : '' ) . '">';
                if ( (int) $waarde ) {
                    echo ' <span>' . esc_html( 'publish' === get_post_status( (int) $waarde ) ? get_the_title( (int) $waarde ) : 'Dit bericht is niet gepubliceerd: de artikelkaart blijft weg.' ) . '</span>';
                }
                break;
            default:
                echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $sleutel ) . '" value="' . esc_attr( (string) $waarde ) . '">';
        }
        echo '<p class="description">' . esc_html( $veld['hulp'] ) . '</p></td></tr>';
    }
    echo '</tbody></table>';
    if ( function_exists( 'sfp_page_config_infographic_download_velden' ) ) {
        sfp_page_config_infographic_download_velden( $post );
    }
    ?>
    <script>
    (function () {
        var vak = document.getElementById('sfp_infographic');
        if (!vak || !window.wp || !wp.media) { return; }
        vak.addEventListener('click', function (e) {
            var knop = e.target.closest('.sfp-ig-kies,.sfp-ig-wis');
            if (!knop) { return; }
            e.preventDefault();
            var veld = document.getElementById(knop.getAttribute('data-veld'));
            var naam = vak.querySelector('.sfp-ig-bestand[data-veld="' + knop.getAttribute('data-veld') + '"]');
            if (knop.classList.contains('sfp-ig-wis')) {
                veld.value = '0';
                naam.textContent = 'Nog niets gekozen';
                return;
            }
            var kiezer = wp.media({ multiple: false, library: { type: knop.getAttribute('data-soort') } });
            kiezer.on('select', function () {
                var keuze = kiezer.state().get('selection').first().toJSON();
                veld.value = keuze.id;
                naam.textContent = keuze.filename || keuze.title || ('#' + keuze.id);
            });
            kiezer.open();
        });
    })();
    </script>
    <?php
}

add_action( 'save_post_infographic', 'sfp_page_config_infographic_bewaar', 10, 2 );

/**
 * Bewaar de velden van het vak.
 *
 * @param int     $post_id Publicatie.
 * @param WP_Post $post    Publicatie.
 */
function sfp_page_config_infographic_bewaar( $post_id, $post ) {
    if ( ! isset( $_POST['sfp_infographic_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sfp_infographic_nonce'] ) ), 'sfp_infographic_' . $post_id ) ) {
        return;
    }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    foreach ( array_keys( sfp_page_config_infographic_velden() ) as $sleutel ) {
        if ( ! isset( $_POST[ $sleutel ] ) ) {
            continue;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- schoongemaakt per soort veld in sfp_page_config_infographic_veld_schoon().
        $waarde = sfp_page_config_infographic_veld_schoon( $sleutel, wp_unslash( $_POST[ $sleutel ] ) );
        if ( '' === $waarde || 0 === $waarde ) {
            delete_post_meta( $post_id, $sleutel );
        } else {
            update_post_meta( $post_id, $sleutel, $waarde );
        }
    }
}

add_filter( 'manage_infographic_posts_columns', 'sfp_page_config_infographic_kolommen' );
add_action( 'manage_infographic_posts_custom_column', 'sfp_page_config_infographic_kolom', 10, 2 );

/**
 * Twee kolommen in de lijst: taal en wat er ontbreekt.
 *
 * @param  array $kolommen Kolommen.
 * @return array
 */
function sfp_page_config_infographic_kolommen( $kolommen ) {
    $kolommen['sfp_ig_taal']  = 'Taal';
    $kolommen['sfp_ig_stand'] = 'Compleet';
    return $kolommen;
}

/**
 * De inhoud van de twee kolommen.
 *
 * @param string $kolom   Kolom.
 * @param int    $post_id Publicatie.
 */
function sfp_page_config_infographic_kolom( $kolom, $post_id ) {
    if ( 'sfp_ig_taal' === $kolom ) {
        echo esc_html( sfp_page_config_infographic_taal( $post_id ) );
    } elseif ( 'sfp_ig_stand' === $kolom ) {
        $post = get_post( $post_id );
        $mist = $post ? sfp_page_config_infographic_ontbreekt( sfp_page_config_infographic_gegevens( $post ) ) : array();
        echo esc_html( $mist ? count( $mist ) . ' ontbreekt' : 'Ja' );
    }
}
