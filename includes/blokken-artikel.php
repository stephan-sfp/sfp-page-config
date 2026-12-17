<?php
/**
 * SFP Page Config - Bouwstenen voor artikelen
 *
 * Zeven dynamische blokken uit de goedgekeurde artikeldummy (v35, besluit
 * Stephan 10 oktober 2026):
 *
 *   sfp/samenvatting   "Wat je moet weten": witte kaart met een lijst en een deelbeeld
 *   sfp/kader          kader met label: wist je dat, kanttekening, grondslag,
 *                      reflectievraag, checklist of vrij
 *   sfp/citaat         citaat of anekdote met foto van de auteur en bijschrift
 *   sfp/inzicht        deelbaar inzicht: beeld met kernzin en deelknoppen
 *   sfp/lees-ook       kaart naar een ander artikel
 *   sfp/vervolg        slotblok met een of twee vlakken (sfp/vervolg-vlak)
 *   sfp/warming-up     drie vragen vooraf (sfp/warming-up-vraag); toont zich
 *                      in de kopkaart van het artikel, niet in de tekst
 *
 * De definities worden door sfp_page_config_blokken() in includes/blokken.php
 * samengevoegd met de paginablokken; registratie, CSS per blok en het
 * editorscript lopen via dat bestand.
 *
 * Kleuren: alleen via de variabelen --sfp-b-*. Fonts: Astra en de
 * kopfont-variabelen. Geen merkwaarden in code.
 *
 * Terugdraaien: dit bestand uit de lijst in sfp-page-config.php halen.
 *
 * @package SFP_Page_Config
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * De soorten kader.
 *
 * @return string[]
 */
function sfp_page_config_kader_soorten() {
    return array( 'wist-je-dat', 'kanttekening', 'grondslag', 'reflectievraag', 'checklist', 'vrij' );
}

/**
 * Definities van de artikelblokken, in de vorm van sfp_page_config_blokken().
 *
 * 'zonder_basis' betekent: dit blok heeft de CSS van de paginablokken
 * (sectie, knoppen) niet nodig.
 *
 * @return array<string, array>
 */
function sfp_page_config_blokken_artikel() {
    $tekst = array(
        'type'    => 'string',
        'default' => ''
    );

    return array(
        'sfp/samenvatting'     => array(
            'title'        => 'Samenvatting',
            'description'  => 'Wat je moet weten: drie of vier punten in een kaart, met een deelbaar beeld.',
            'icon'         => 'list-view',
            'css'          => 'samenvatting',
            'css_extra'    => array( 'deelkaart' ),
            'zonder_basis' => true,
            'attributes'   => array(
                'label'     => $tekst,
                'onderwerp' => $tekst,
                // Oude attributen behouden voor terugdraaien. V7 gebruikt de artikeltitel.
                'kop'       => $tekst,
            ),
            'render'       => 'sfp_page_config_render_samenvatting',
        ),
        'sfp/kader'            => array(
            'title'        => 'Kader',
            'description'  => 'Kader met label: wist je dat, kanttekening, grondslag, reflectievraag, checklist of een eigen label.',
            'icon'         => 'info-outline',
            'css'          => 'kader',
            'zonder_basis' => true,
            'attributes'   => array(
                'soort' => array(
                    'type'    => 'string',
                    'default' => 'wist-je-dat',
                    'enum'    => sfp_page_config_kader_soorten()
                ),
                'label' => $tekst,
                'anker' => $tekst,
            ),
            'render'       => 'sfp_page_config_render_kader',
        ),
        'sfp/citaat'           => array(
            'title'        => 'Citaat',
            'description'  => 'Citaat of anekdote met de foto van de auteur en een bijschrift.',
            'icon'         => 'format-quote',
            'css'          => 'citaat',
            'zonder_basis' => true,
            'attributes'   => array(
                'bijschrift' => $tekst,
                'portret'    => array(
                    'type'    => 'boolean',
                    'default' => true
                ),
            ),
            'render'       => 'sfp_page_config_render_citaat',
        ),
        'sfp/inzicht'          => array(
            'title'        => 'Inzicht',
            'description'  => 'Deelbaar inzicht: een kernzin als beeld, met deelknoppen. De server maakt het beeld bij opslaan.',
            'icon'         => 'lightbulb',
            'css'          => 'inzicht',
            'css_extra'    => array( 'deelkaart' ),
            'zonder_basis' => true,
            'attributes'   => array(
                'tekst' => $tekst,
                'label' => $tekst,
            ),
            'render'       => 'sfp_page_config_render_inzicht',
        ),
        'sfp/lees-ook'         => array(
            'title'        => 'Lees ook',
            'description'  => 'Kaart naar een ander artikel: titel en uitgelichte afbeelding komen vanzelf.',
            'icon'         => 'admin-links',
            'css'          => 'lees-ook',
            'zonder_basis' => true,
            'attributes'   => array(
                'postId' => array(
                    'type'    => 'integer',
                    'default' => 0
                ),
                'url'    => $tekst,
                'titel'  => $tekst,
            ),
            'render'       => 'sfp_page_config_render_lees_ook',
        ),
        'sfp/vervolg'          => array(
            'title'        => 'Vervolg',
            'description'  => 'Slotblok met een of twee vlakken: wat de lezer hierna kan doen.',
            'icon'         => 'controls-forward',
            'css'          => 'vervolg',
            'zonder_basis' => true,
            'attributes'   => array(),
            'render'       => 'sfp_page_config_render_vervolg',
        ),
        'sfp/vervolg-vlak'     => array(
            'title'        => 'Vervolgvlak',
            'description'  => 'Eén vlak binnen Vervolg: label, kop, tekst en een link of knop.',
            'icon'         => 'controls-forward',
            'css'          => 'vervolg',
            'zonder_basis' => true,
            'parent'       => array( 'sfp/vervolg' ),
            'attributes'   => array(
                'label' => $tekst,
            ),
            'render'       => 'sfp_page_config_render_vervolg_vlak',
        ),
        'sfp/warming-up'       => array(
            'title'        => 'Warming-up',
            'description'  => 'Drie vragen vooraf. Verschijnt als knop in de kopkaart van het artikel, niet in de tekst.',
            'icon'         => 'editor-help',
            'css'          => '',
            'zonder_basis' => true,
            'attributes'   => array(),
            'render'       => 'sfp_page_config_render_warming_up',
        ),
        'sfp/warming-up-vraag' => array(
            'title'        => 'Warming-upvraag',
            'description'  => 'Vraag met drie antwoorden en het hoofdstuk waar het antwoord staat.',
            'icon'         => 'editor-help',
            'css'          => '',
            'zonder_basis' => true,
            'parent'       => array( 'sfp/warming-up' ),
            'attributes'   => array(
                'vraag'  => $tekst,
                'optie1' => $tekst,
                'optie2' => $tekst,
                'optie3' => $tekst,
                'anker'  => $tekst,
            ),
            'render'       => 'sfp_page_config_render_warming_up_vraag',
        ),
    );
}

/* =========================================================================
 * Hulpfuncties
 * ====================================================================== */

/**
 * Volgnummer van een bloksoort binnen het bericht dat nu getoond wordt.
 * Nodig om het juiste deelbeeld bij het juiste blok te vinden.
 *
 * @param  string $soort inzicht of samenvatting.
 * @return int           1 voor het eerste blok, 2 voor het tweede, enzovoort.
 */
function sfp_page_config_blok_volgnummer( $soort ) {
    static $tellers = array();
    $post_id        = (int) get_the_ID();
    if ( ! isset( $tellers[ $post_id ][ $soort ] ) ) {
        $tellers[ $post_id ][ $soort ] = 0;
    }
    return ++$tellers[ $post_id ][ $soort ];
}

/**
 * De deelknoppen onder een beeld: LinkedIn, WhatsApp, X en downloaden.
 *
 * @param  string $url      URL van het artikel.
 * @param  string $titel    Titel voor de deeltekst.
 * @param  string $download URL van het beeld, of '' als er geen beeld is.
 * @return string
 */
function sfp_page_config_deelknoppen( $url, $titel, $download = '' ) {
    $html = '';
    foreach ( sfp_page_config_artikel_deelkanalen( $url, $titel ) as $kanaal ) {
        if ( 'facebook' === $kanaal[0] ) {
            continue;
        }
        $html .= '<a href="' . esc_url( $kanaal[2] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( sprintf( sfp_page_config_artikel_tekst( 'deel_op' ), $kanaal[1] ) ) . '">' . sfp_page_config_artikel_icoon( $kanaal[0] ) . '</a>';
    }
    if ( '' !== $download ) {
        $html .= '<a href="' . esc_url( $download ) . '" download aria-label="' . esc_attr( sfp_page_config_artikel_tekst( 'download' ) ) . '">' . sfp_page_config_artikel_icoon( 'download' ) . '</a>';
    }
    return '<span class="sfp-deelknoppen">' . $html . '</span>';
}

/**
 * Het deel van het deelvenster voor de afbeelding: de keuze voor de achtergrond
 * (alleen bij meer dan één kaart), de voorvertoning en de acties Delen en
 * Downloaden. Voorvertoning, delen en downloaden gebruiken hetzelfde bestand.
 *
 * @param  string $id      Id van het paneel, voor unieke namen per samenvatting.
 * @param  int    $post_id Bericht.
 * @param  string $titel   Artikeltitel.
 * @param  array  $beelden Uit sfp_page_config_deelkaart_beelden().
 * @return string
 */
function sfp_page_config_deelkaart_venster( $id, $post_id, $titel, array $beelden ) {
    $t         = 'sfp_page_config_artikel_tekst';
    $varianten = sfp_page_config_deelkaart_varianten();
    $standaard = sfp_page_config_deelkaart_standaard();
    $slug      = get_post_field( 'post_name', $post_id );
    $slug      = '' !== (string) $slug ? (string) $slug : 'artikel-' . (int) $post_id;
    $gekozen   = 0;
    foreach ( $beelden as $i => $beeld ) {
        $label                     = '' !== $beeld['variant'] ? $t( 'deelkaart_' . $beeld['variant'] ) : '';
        $beelden[ $i ]['label']    = $label;
        $beelden[ $i ]['alt']      = sprintf( $t( 'deelbeeld_alt' ), $titel ) . ( '' !== $label ? ' (' . $label . ')' : '' );
        $beelden[ $i ]['bestand']  = sanitize_file_name( $slug . ( '' !== $label ? '-' . sanitize_title( $label ) : '' ) . '.jpg' );
        if ( $beeld['variant'] === $standaard ) {
            $gekozen = $i;
        }
    }
    $nu    = $beelden[ $gekozen ];
    $keuze = '';
    if ( count( $beelden ) > 1 ) {
        foreach ( $beelden as $i => $beeld ) {
            $staal  = isset( $varianten[ $beeld['variant'] ] ) ? $varianten[ $beeld['variant'] ] : '';
            $keuze .= '<label class="sfp-deelbeeld__optie sfp-deelbeeld__optie--' . esc_attr( $beeld['variant'] ) . '"><input type="radio" name="' . esc_attr( $id . '-achtergrond' ) . '" value="' . esc_url( $beeld['url'] ) . '" data-alt="' . esc_attr( $beeld['alt'] ) . '" data-bestand="' . esc_attr( $beeld['bestand'] ) . '"' . checked( $i, $gekozen, false ) . '>'
                . '<span class="sfp-deelbeeld__vak"><b aria-hidden="true"' . ( '' !== $staal ? ' style="background:' . esc_attr( $staal ) . '"' : '' ) . '>' . sfp_page_config_artikel_icoon( 'vink' ) . '</b>' . esc_html( $beeld['label'] ) . '</span></label>';
        }
        $keuze = '<div class="sfp-deelbeeld__keuze" role="radiogroup" aria-label="' . esc_attr( $t( 'deelkaart_achtergrond' ) ) . '">' . $keuze . '</div>';
    }
    return '<div class="sfp-deelbeeld" data-sfp-deelbeeld data-terugval="' . esc_attr( $t( 'deelkaart_terugval' ) ) . '">'
        . '<span class="sfp-deelbeeld__kop">' . esc_html( $t( 'deelkaart_kop' ) ) . '</span>' . $keuze
        // data-no-lazy: WP Rocket mag dit beeld niet zelf lui laden; dat zou een gekozen variant terugzetten.
        . '<img class="sfp-samenvatting__beeld" src="' . esc_url( $nu['url'] ) . '" width="' . (int) $nu['breedte'] . '" height="' . (int) $nu['hoogte'] . '" loading="lazy" decoding="async" data-no-lazy="1" alt="' . esc_attr( $nu['alt'] ) . '">'
        . '<div class="sfp-deelbeeld__acties">'
        . '<button type="button" class="sfp-deelbeeld__actie" data-sfp-deelbeeld-deel hidden>' . sfp_page_config_artikel_icoon( 'delen' ) . '<span>' . esc_html( $t( 'delen' ) ) . '</span></button>'
        . '<a class="sfp-deelbeeld__actie" data-sfp-deelbeeld-download href="' . esc_url( $nu['url'] ) . '" download="' . esc_attr( $nu['bestand'] ) . '">' . sfp_page_config_artikel_icoon( 'download' ) . '<span>' . esc_html( $t( 'deelkaart_download' ) ) . '</span></a>'
        . '</div><p class="sfp-deelbeeld__melding" role="status"></p>'
        . '<p class="sfp-deelbeeld__formaat">' . esc_html( $t( 'deelkaart_formaat' ) ) . '</p></div>';
}

/**
 * De voet van een deelkaart in HTML: foto, naam en domein. Alleen gebruikt
 * als de server (nog) geen beeld heeft gemaakt.
 *
 * @return string
 */
function sfp_page_config_deelkaart_voet() {
    $auteur = (int) get_post_field( 'post_author', get_the_ID() );
    $naam   = $auteur ? get_the_author_meta( 'display_name', $auteur ) : get_bloginfo( 'name' );
    $domein = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
    $foto   = $auteur ? get_avatar( $auteur, 32, '', '', array( 'loading' => 'lazy' ) ) : '';
    return '<span class="sfp-deelkaart__voet">' . $foto . '<span><b>' . esc_html( $naam ) . '</b>' . esc_html( $domein ) . '</span></span>';
}

/**
 * Sta in een kernzin alleen nadruk toe; <em> markeert het accentwoord.
 *
 * @param  string $tekst Ruwe tekst uit het blok.
 * @return string
 */
function sfp_page_config_inzicht_kses( $tekst ) {
    return trim( wp_kses( (string) $tekst, array( 'em' => array() ) ) );
}

/* =========================================================================
 * Weergave per blok
 * ====================================================================== */

/**
 * sfp/samenvatting.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Binnenblokken (een lijst).
 * @return string
 */
function sfp_page_config_render_samenvatting( $attrs, $content ) {
    $label = sfp_page_config_blok_attr( $attrs, 'label' );
    if ( '' === $label ) {
        $label = sfp_page_config_artikel_tekst( 'samenvatting' );
    }
    $id  = wp_unique_id( 'sfp-samenvatting-' );
    $nr  = sfp_page_config_blok_volgnummer( 'samenvatting' );
    $uit = '<aside ' . sfp_page_config_blok_omhulling( array( 'sfp-samenvatting' ) ) . ' aria-labelledby="' . esc_attr( $id ) . '-kop">';

    // Het deelpaneel alleen op het artikel zelf, niet in overzichten of feeds.
    $paneel = '';
    if ( is_singular() && ! is_feed() ) {
        $post_id   = (int) get_the_ID();
        $kopalt  = sfp_page_config_deelkaart_titel( $post_id );
        $punten  = sfp_page_config_deelbeeld_punten( $content );
        // Alleen kaarten die er werkelijk zijn; een passende kaart van voor versie 7 blijft staan.
        $beelden = sfp_page_config_deelkaart_beelden( $post_id, $nr, $kopalt, $punten, $attrs );

        if ( $beelden ) {
            $kaart = sfp_page_config_deelkaart_venster( $id, $post_id, $kopalt, $beelden );
        } else {
            $lijst = '';
            foreach ( $punten as $punt ) {
                $lijst .= '<li>' . esc_html( $punt ) . '</li>';
            }
            $merk     = sfp_page_config_deelkaart_merk();
            $variant  = sfp_page_config_deelkaart_standaard();
            $kleuren  = sfp_page_config_deelkaart_kleuren( $variant );
            $kleuren  = $kleuren ? $kleuren : sfp_page_config_deelbeeld_kleuren();
            $stijl    = sfp_page_config_deelkaart_stijl( $kleuren ) . ';--sfp-dk-woord:' . (float) ( $merk['spatie'] ?? 0 ) . 'em';
            if ( $kleuren ) {
                $stijl .= ';--sfp-dk-lijn:' . sfp_page_config_deelkaart_lijn( $kleuren );
            }
            // De titel staat op hooguit twee vaste regels; de letter is daarop berekend.
            $titel  = sfp_page_config_deelkaart_titel_html( $kopalt, $merk );
            $regels = '';
            foreach ( $titel['regels'] as $regel ) {
                $regels .= '<span>' . esc_html( $regel ) . '</span>';
            }
            $kaart = '<div class="sfp-deelkaart sfp-deelkaart--vierkant" style="' . esc_attr( $stijl ) . '">'
                . '<span class="sfp-deelkaart__titel" style="font-size:' . esc_attr( $titel['cqi'] ) . 'cqi">' . $regels . '</span><ol>' . $lijst . '</ol>'
                . sfp_page_config_deelkaart_vierkante_voet( $post_id, $merk, $kleuren ) . '</div>';
        }
        // Het artikel delen staat apart van de afbeelding.
        $paneel = '<div class="sfp-samenvatting__paneel" id="' . esc_attr( $id ) . '" hidden>' . $kaart
            . '<div class="sfp-samenvatting__knoppen"><span>' . esc_html( sfp_page_config_artikel_tekst( $beelden ? 'deel_artikel' : 'deel_samenvatting' ) ) . '</span>'
            . sfp_page_config_deelknoppen( get_permalink( $post_id ), get_the_title( $post_id ) ) . '</div></div>';
        if ( function_exists( 'sfp_page_config_artikel_js_nodig' ) ) {
            sfp_page_config_artikel_js_nodig( true );
        }
    }

    $knop = '' === $paneel ? '' : '<button type="button" class="sfp-samenvatting__deel" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-sfp-paneel>' . sfp_page_config_artikel_icoon( 'delen' ) . '<span>' . esc_html( sfp_page_config_artikel_tekst( 'delen' ) ) . '</span></button>';

    return sfp_page_config_blokken_css_vangnet( 'sfp/samenvatting' )
        . $uit . '<div class="sfp-samenvatting__kop"><span class="sfp-blok-label" id="' . esc_attr( $id ) . '-kop">' . esc_html( $label ) . '</span>' . $knop . '</div>'
        . $content . $paneel . '</aside>';
}

/**
 * sfp/kader.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Binnenblokken.
 * @return string
 */
function sfp_page_config_render_kader( $attrs, $content ) {
    $soort = sfp_page_config_blok_kies( sfp_page_config_blok_attr( $attrs, 'soort', 'wist-je-dat' ), sfp_page_config_kader_soorten() );
    $label = sfp_page_config_blok_attr( $attrs, 'label' );
    if ( '' === $label && 'vrij' !== $soort ) {
        $label = sfp_page_config_artikel_tekst( 'kader_' . $soort );
    }
    $id  = wp_unique_id( 'sfp-kader-' );
    $kop = '' === $label ? '' : '<span class="sfp-blok-label" id="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</span>';
    return sfp_page_config_blokken_css_vangnet( 'sfp/kader' )
        . '<aside ' . sfp_page_config_blok_omhulling( array( 'sfp-kader', 'sfp-kader--' . $soort ), sfp_page_config_blok_attr( $attrs, 'anker' ) ) . ( '' === $kop ? '' : ' aria-labelledby="' . esc_attr( $id ) . '"' ) . '>' . $kop . $content . '</aside>';
}

/**
 * sfp/citaat.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Binnenblokken (de alinea's van het citaat).
 * @return string
 */
function sfp_page_config_render_citaat( $attrs, $content ) {
    $bijschrift = wp_kses( sfp_page_config_blok_attr( $attrs, 'bijschrift' ), sfp_page_config_blok_titel_kses() );
    $voet       = '';
    if ( '' !== $bijschrift ) {
        $foto = '';
        if ( ! isset( $attrs['portret'] ) || $attrs['portret'] ) {
            $auteur = (int) get_post_field( 'post_author', get_the_ID() );
            $foto   = $auteur ? get_avatar( $auteur, 36, '', '', array( 'loading' => 'lazy' ) ) : '';
        }
        $voet = '<footer>' . $foto . '<span>' . $bijschrift . '</span></footer>';
    }
    return sfp_page_config_blokken_css_vangnet( 'sfp/citaat' )
        . '<div ' . sfp_page_config_blok_omhulling( array( 'sfp-citaat' ) ) . '>' . sfp_page_config_citaat_icoon() . '<blockquote>' . $content . '</blockquote>' . $voet . '</div>';
}

/**
 * Het vierkante icoontje met aanhalingstekens boven een citaat (3.29.0).
 *
 * @return string
 */
function sfp_page_config_citaat_icoon() {
    return '<span class="sfp-citaat__icoon" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M4.5 16.5c0-3.6 1.9-6.3 5.3-7.9l.8 1.3c-2 1-3.1 2.3-3.4 3.8.3-.1.6-.1.9-.1 1.6 0 2.8 1.2 2.8 2.8S9.7 19.2 8 19.2c-2.1 0-3.5-1.1-3.5-2.7zm9.2 0c0-3.6 1.9-6.3 5.3-7.9l.8 1.3c-2 1-3.1 2.3-3.4 3.8.3-.1.6-.1.9-.1 1.6 0 2.8 1.2 2.8 2.8s-1.2 2.8-2.9 2.8c-2.1 0-3.5-1.1-3.5-2.7z"/></svg></span>';
}

/**
 * sfp/inzicht.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Niet gebruikt.
 * @return string
 */
function sfp_page_config_render_inzicht( $attrs, $content ) {
    $tekst = sfp_page_config_inzicht_kses( sfp_page_config_blok_attr( $attrs, 'tekst' ) );
    if ( '' === $tekst ) {
        return '';
    }
    $label = sfp_page_config_blok_attr( $attrs, 'label' );
    if ( '' === $label ) {
        $label = sfp_page_config_artikel_tekst( 'inzicht' );
    }
    $nr      = sfp_page_config_blok_volgnummer( 'inzicht' );
    $post_id = (int) get_the_ID();
    $kaal    = wp_strip_all_tags( $tekst );
    // Alleen het beeld dat bij deze zin hoort; anders de kaart in HTML.
    $beeld = function_exists( 'sfp_page_config_deelbeeld_voor' ) ? sfp_page_config_deelbeeld_voor( $post_id, 'inzicht', $nr, sfp_page_config_deelbeeld_controle( $kaal ) ) : null;

    if ( $beeld ) {
        // In het artikel de lichtere versie waar die past; het JPG op volle maat blijft voor delen en downloaden.
        $srcset = ! empty( $beeld['klein'] ) ? ' srcset="' . esc_url( $beeld['klein'] ) . ' 800w, ' . esc_url( $beeld['url'] ) . ' ' . (int) $beeld['breedte'] . 'w" sizes="(max-width: 740px) calc(100vw - 32px), 680px"' : '';
        $kaart  = '<img class="sfp-inzicht__beeld" src="' . esc_url( $beeld['url'] ) . '"' . $srcset . ' width="' . (int) $beeld['breedte'] . '" height="' . (int) $beeld['hoogte'] . '" loading="lazy" decoding="async" alt="' . esc_attr( $label . ': ' . $kaal ) . '">';
    } else {
        $stijl = function_exists( 'sfp_page_config_deelkaart_stijl' ) ? sfp_page_config_deelkaart_stijl() : '';
        $kaart = '<div class="sfp-deelkaart sfp-deelkaart--liggend"' . ( '' !== $stijl ? ' style="' . esc_attr( $stijl ) . '"' : '' ) . ' role="img" aria-label="' . esc_attr( $label . ': ' . $kaal ) . '"><span class="sfp-deelkaart__label">' . esc_html( $label ) . '</span><p class="sfp-deelkaart__tekst">' . $tekst . '</p>' . sfp_page_config_deelkaart_voet() . '</div>';
    }
    // Sinds 3.1.0: de deelknoppen achter een knop Delen, zoals bij de
    // samenvatting. Het beeld zelf blijft rustig; wie wil delen, klikt.
    $id = wp_unique_id( 'sfp-inzicht-' );
    if ( function_exists( 'sfp_page_config_artikel_js_nodig' ) ) {
        sfp_page_config_artikel_js_nodig( true );
    }
    return sfp_page_config_blokken_css_vangnet( 'sfp/inzicht' )
        . '<figure ' . sfp_page_config_blok_omhulling( array( 'sfp-inzicht' ) ) . '>' . $kaart
        . '<figcaption class="sfp-inzicht__deel">'
        . '<button type="button" class="sfp-inzicht__knop" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-sfp-paneel>' . sfp_page_config_artikel_icoon( 'delen' ) . '<span>' . esc_html( sfp_page_config_artikel_tekst( 'delen' ) ) . '</span></button>'
        . '<span class="sfp-inzicht__paneel" id="' . esc_attr( $id ) . '" hidden><span>' . esc_html( sfp_page_config_artikel_tekst( 'deel_inzicht' ) ) . '</span>'
        . sfp_page_config_deelknoppen( get_permalink( $post_id ), $kaal, $beeld ? $beeld['url'] : '' ) . '</span></figcaption></figure>';
}

/**
 * sfp/lees-ook.
 *
 * Met een gekozen bericht komen titel, link en uitgelichte afbeelding uit
 * dat bericht; is het niet (meer) gepubliceerd, dan toont het blok niets.
 * Zonder bericht gelden de velden url en titel.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Niet gebruikt.
 * @return string
 */
function sfp_page_config_render_lees_ook( $attrs, $content ) {
    $post_id  = isset( $attrs['postId'] ) ? (int) $attrs['postId'] : 0;
    $titel    = sfp_page_config_blok_attr( $attrs, 'titel' );
    $url      = esc_url( sfp_page_config_blok_attr( $attrs, 'url' ) );
    $beeld    = '';
    $label    = sfp_page_config_artikel_tekst( 'lees_ook' );
    $leestijd = '';

    if ( $post_id ) {
        $doel = get_post( $post_id );
        if ( ! $doel || 'publish' !== $doel->post_status ) {
            return '';
        }
        if ( '' === $titel ) {
            $titel = get_the_title( $doel );
        }
        $url   = get_permalink( $doel );
        $beeld = get_the_post_thumbnail(
            $doel,
            'medium',
            array(
                'loading' => 'lazy',
                'alt'     => ''
            )
        );
        // Op een pijler: een artikel van deze pijler krijgt Go deeper en de leestijd.
        $hier = get_post();
        if ( $hier && function_exists( 'sfp_page_config_vorm' ) && 'pijler' === sfp_page_config_vorm( $hier ) ) {
            $term = sfp_page_config_gids_term( $hier );
            if ( $term ) {
                $kinderen = get_term_children( $term->term_id, 'category' );
                $termen   = array_merge( array( (int) $term->term_id ), is_array( $kinderen ) ? array_map( 'intval', $kinderen ) : array() );
                if ( has_term( $termen, 'category', $doel ) ) {
                    $label    = sfp_page_config_artikel_tekst( 'verder_lezen' );
                    $leestijd = sprintf( sfp_page_config_artikel_tekst( 'leestijd' ), sfp_page_config_artikel_leestijd( $doel->post_content ) );
                }
            }
        }
    }
    if ( '' === $titel || ! $url ) {
        return '';
    }
    return sfp_page_config_blokken_css_vangnet( 'sfp/lees-ook' )
        . '<a ' . sfp_page_config_blok_omhulling( array( 'sfp-lees-ook' ) ) . ' href="' . esc_url( $url ) . '"><span class="sfp-lees-ook__beeld' . ( '' === $beeld ? ' sfp-lees-ook__beeld--leeg' : '' ) . '" aria-hidden="true">' . $beeld . '</span>'
        . '<span class="sfp-lees-ook__tekst"><small class="sfp-blok-label">' . esc_html( $label ) . '</small><b>' . esc_html( $titel ) . '</b>' . ( '' !== $leestijd ? '<em>' . esc_html( $leestijd ) . '</em>' : '' ) . '</span>'
        . '<span class="sfp-lees-ook__pijl" aria-hidden="true">&rarr;</span></a>';
}

/**
 * sfp/vervolg.
 *
 * @param  array    $attrs   Attributen.
 * @param  string   $content Binnenblokken (de vlakken).
 * @param  WP_Block $block   Blokinstantie.
 * @return string
 */
function sfp_page_config_render_vervolg( $attrs, $content, $block = null ) {
    // 3.93.0: het script van de bouwstenen houdt de knoptekst op één regel.
    if ( function_exists( 'sfp_page_config_blokken_js_nodig' ) ) {
        sfp_page_config_blokken_js_nodig( true );
    }
    $aantal = $block instanceof WP_Block ? count( $block->inner_blocks ) : substr_count( (string) $content, 'sfp-vervolg__vlak' );
    return sfp_page_config_blokken_css_vangnet( 'sfp/vervolg' )
        . '<section ' . sfp_page_config_blok_omhulling( array( 'sfp-vervolg', $aantal > 1 ? 'sfp-vervolg--twee' : '' ) ) . ' aria-label="' . esc_attr( sfp_page_config_artikel_tekst( 'vervolg' ) ) . '">' . $content . '</section>';
}

/**
 * sfp/vervolg-vlak.
 *
 * @param  array  $attrs   Attributen.
 * @param  string $content Binnenblokken.
 * @return string
 */
function sfp_page_config_render_vervolg_vlak( $attrs, $content ) {
    $label = wp_kses( sfp_page_config_blok_attr( $attrs, 'label' ), sfp_page_config_blok_titel_kses() );
    return '<div ' . sfp_page_config_blok_omhulling( array( 'sfp-vervolg__vlak' ) ) . '>' . ( '' === $label ? '' : '<span class="sfp-blok-label">' . $label . '</span>' ) . $content . '</div>';
}

/* =========================================================================
 * Warming-up: de vragen worden verzameld en in de kopkaart getoond
 * ====================================================================== */

/**
 * Verzamel de warming-upvragen van het bericht dat nu getoond wordt.
 *
 * @param  array|null $vraag Vraag om toe te voegen, of null om te lezen.
 * @return array
 */
function sfp_page_config_warming_up_verzamel( $vraag = null ) {
    static $vragen = array();
    if ( null !== $vraag ) {
        $vragen[] = $vraag;
    }
    return $vragen;
}

/**
 * sfp/warming-up. Toont niets in de tekst; de kopkaart toont de vragen.
 *
 * @return string
 */
function sfp_page_config_render_warming_up() {
    return '';
}

/**
 * sfp/warming-up-vraag.
 *
 * @param  array $attrs Attributen.
 * @return string
 */
function sfp_page_config_render_warming_up_vraag( $attrs ) {
    $vraag  = trim( wp_strip_all_tags( sfp_page_config_blok_attr( $attrs, 'vraag' ) ) );
    $opties = array();
    foreach ( array( 'optie1', 'optie2', 'optie3' ) as $sleutel ) {
        $optie = trim( wp_strip_all_tags( sfp_page_config_blok_attr( $attrs, $sleutel ) ) );
        if ( '' !== $optie ) {
            $opties[] = $optie;
        }
    }
    if ( '' !== $vraag && count( $opties ) >= 2 && ! is_admin() ) {
        sfp_page_config_warming_up_verzamel(
            array(
                'vraag'  => $vraag,
                'opties' => $opties,
                'anker'  => sanitize_title( sfp_page_config_blok_attr( $attrs, 'anker' ) ),
            )
        );
    }
    return '';
}

/* =========================================================================
 * Patroon: niet en wel
 * ====================================================================== */

add_action( 'init', 'sfp_page_config_blokken_artikel_patronen', 20 );

/**
 * Registreer het patroon "Niet en wel": twee kolommen met een kruislijst
 * en een vinklijst. Vervangt de shortcode [ux_niet_wel].
 */
function sfp_page_config_blokken_artikel_patronen() {
    if ( ! function_exists( 'register_block_pattern' ) ) {
        return;
    }
    if ( function_exists( 'register_block_pattern_category' ) ) {
        register_block_pattern_category( 'sfp', array( 'label' => 'SFP bouwstenen' ) );
    }
    $niet = esc_html( sfp_page_config_artikel_tekst( 'niet' ) );
    $wel  = esc_html( sfp_page_config_artikel_tekst( 'wel' ) );
    register_block_pattern(
        'sfp/niet-wel',
        array(
            'title'      => 'Niet en wel',
            'categories' => array( 'sfp' ),
            'content'    => '<!-- wp:sfp/kolommen {"indeling":"twee"} -->'
                . '<!-- wp:sfp/kolom --><!-- wp:paragraph {"className":"is-style-sfp-bovenschrift sfp-niet"} --><p class="is-style-sfp-bovenschrift sfp-niet">' . $niet . '</p><!-- /wp:paragraph -->'
                . '<!-- wp:sfp/lijst {"stijl":"kruis"} --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li></li><!-- /wp:list-item --></ul><!-- /wp:list --><!-- /wp:sfp/lijst --><!-- /wp:sfp/kolom -->'
                . '<!-- wp:sfp/kolom --><!-- wp:paragraph {"className":"is-style-sfp-bovenschrift sfp-wel"} --><p class="is-style-sfp-bovenschrift sfp-wel">' . $wel . '</p><!-- /wp:paragraph -->'
                . '<!-- wp:sfp/lijst {"stijl":"vink"} --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li></li><!-- /wp:list-item --></ul><!-- /wp:list --><!-- /wp:sfp/lijst --><!-- /wp:sfp/kolom -->'
                . '<!-- /wp:sfp/kolommen -->',
        )
    );
}
