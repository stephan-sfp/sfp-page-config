<?php
/**
 * SFP Page Config - Infographics: downloadbestanden alleen per e-mail (3.89.0)
 *
 * Besluit Stephan 14-12-2026 (aanvulling "Infographics downloaden"): de
 * downloadbestanden van een infographic (de klikbare pdf en de eventuele
 * A4-printversie) krijgt een bezoeker alleen na opgave van zijn
 * e-mailadres. Bekijken, vergroten, lezen, delen en insluiten blijven vrij.
 *
 *   - De knop Pdf opent een formulier met één veld. Eén aanvraag geldt voor
 *     alle bestanden van die infographic.
 *   - De bezoeker krijgt één functionele mail met tijdelijke links, in de
 *     taal van de publicatie en op het eigen domein. De bevestiging op de
 *     site bevat geen link.
 *   - Een verlopen link stuurt terug naar de pagina, met het formulier open
 *     en de melding dat hij opnieuw kan aanvragen.
 *
 * Los van nieuwsbrief en opvolging: de plugin schrijft niemand in, geeft het
 * adres niet door aan het CRM en bewaart het niet. Er blijft alleen een
 * teller achter voor de limiet per adres (een onomkeerbare sleutel, hooguit
 * een dag) en de sleutel van de tijdelijke link (zonder adres).
 *
 * De bestanden staan in een kluis buiten de mediabibliotheek, onder een
 * willekeurige naam. Ze hebben geen openbaar adres: alleen deze route
 * levert ze, met een geldige tijdelijke sleutel. De verwijzing staat in een
 * afgeschermd veld (_sfp_ig_dl) dat de openbare REST-API niet toont.
 *
 * Aan per site met het onderdeel "Infographics: downloads per e-mail"
 * (standaard uit). Uit betekent: geen knop Pdf, geen formulier, geen mail en
 * geen downloadroute.
 *
 * @package SFP_Page_Config
 * @since   3.89.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
=========================================================================
 * Aan of uit, en de vaste maten
 * ====================================================================== */

/**
 * Staan de downloads per e-mail aan op deze site?
 *
 * @return bool
 */
function sfp_page_config_infographic_download_aan() {
    return function_exists( 'sfp_page_config_infographic_aan' ) && sfp_page_config_infographic_aan()
        && function_exists( 'sfp_page_config_onderdeel_aan' ) && sfp_page_config_onderdeel_aan( 'infographic_downloads' );
}

/**
 * De soorten downloadbestanden, met de sleutel van hun naam in de teksten.
 *
 * @return array<string, string>
 */
function sfp_page_config_infographic_download_soorten() {
    return array(
        'klikbaar' => 'pdf_klikbaar',
        'print'    => 'pdf_print',
    );
}

/**
 * Hoelang een downloadlink werkt, in uren.
 *
 * @return int
 */
function sfp_page_config_infographic_download_uren() {
    return max( 1, (int) apply_filters( 'sfp_page_config_infographic_download_uren', 24 ) );
}

/**
 * Grootste bestand dat de redactie kan plaatsen, in bytes.
 *
 * @return int
 */
function sfp_page_config_infographic_download_max() {
    return 40 * 1024 * 1024;
}

/*
=========================================================================
 * De kluis: bestanden zonder openbaar adres
 * ====================================================================== */

/**
 * De map van de kluis. Bij voorkeur buiten de webmap (naast de map van
 * WordPress); kan dat niet, dan een map met een willekeurige naam onder
 * uploads, dichtgezet met .htaccess. De keuze wordt één keer gemaakt en
 * bewaard, zodat bestanden vindbaar blijven.
 *
 * @param  bool $maak True om de map aan te maken als hij ontbreekt.
 * @return string     Pad met een schuine streep aan het eind, of '' als er geen kluis is.
 */
function sfp_page_config_infographic_kluis( $maak = false ) {
    $bewaard = get_option( 'sfp_ig_kluis', array() );
    $pad     = is_array( $bewaard ) && ! empty( $bewaard['pad'] ) ? (string) $bewaard['pad'] : '';
    if ( '' !== $pad && is_dir( $pad ) ) {
        return trailingslashit( $pad );
    }
    if ( ! $maak ) {
        return '';
    }
    $naam      = 'sfp-kluis-' . strtolower( wp_generate_password( 20, false, false ) );
    $buiten    = trailingslashit( dirname( untrailingslashit( ABSPATH ) ) ) . $naam;
    $uploads   = wp_upload_dir( null, false );
    $binnen    = trailingslashit( $uploads['basedir'] ) . $naam;
    $kandidaat = array(
        array( $buiten, true ),
        array( $binnen, false ),
    );
    foreach ( $kandidaat as $keuze ) {
        list( $map, $is_buiten ) = $keuze;
        if ( ! wp_mkdir_p( $map ) || ! wp_is_writable( $map ) ) {
            continue;
        }
        // Ook buiten de webmap: dicht voor het geval de map toch bereikbaar is.
        // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- twee kleine vaste bestanden in de eigen map.
        file_put_contents( trailingslashit( $map ) . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" );
        file_put_contents( trailingslashit( $map ) . 'index.php', "<?php\n// Stilte.\n" );
        // phpcs:enable
        update_option(
            'sfp_ig_kluis',
            array(
                'pad'    => $map,
                'buiten' => $is_buiten,
            ),
            false
        );
        return trailingslashit( $map );
    }
    return '';
}

/**
 * Staat de kluis buiten de webmap?
 *
 * @return bool
 */
function sfp_page_config_infographic_kluis_buiten() {
    $bewaard = get_option( 'sfp_ig_kluis', array() );
    return is_array( $bewaard ) && ! empty( $bewaard['buiten'] );
}

/**
 * De downloadbestanden van een publicatie: per soort de naam in de kluis,
 * de oorspronkelijke bestandsnaam en de grootte. Alleen bestanden die er
 * nog staan.
 *
 * @param  int $post_id Publicatie.
 * @return array<string, array{bestand: string, naam: string, grootte: int}>
 */
function sfp_page_config_infographic_download_bestanden( $post_id ) {
    $ruw   = get_post_meta( (int) $post_id, '_sfp_ig_dl', true );
    $kluis = sfp_page_config_infographic_kluis();
    $uit   = array();
    if ( ! is_array( $ruw ) || '' === $kluis ) {
        return $uit;
    }
    foreach ( array_keys( sfp_page_config_infographic_download_soorten() ) as $soort ) {
        if ( empty( $ruw[ $soort ]['bestand'] ) ) {
            continue;
        }
        $bestand = (string) $ruw[ $soort ]['bestand'];
        // Alleen een eigen bestandsnaam uit de kluis: geen pad en geen andere map.
        if ( ! preg_match( '/^[a-z0-9]{32}\.sfpdl$/', $bestand ) || ! is_readable( $kluis . $bestand ) ) {
            continue;
        }
        $uit[ $soort ] = array(
            'bestand' => $bestand,
            'naam'    => isset( $ruw[ $soort ]['naam'] ) ? sanitize_file_name( (string) $ruw[ $soort ]['naam'] ) : $soort . '.pdf',
            'grootte' => isset( $ruw[ $soort ]['grootte'] ) ? (int) $ruw[ $soort ]['grootte'] : 0,
        );
    }
    return $uit;
}

/**
 * Zijn de downloads van deze publicatie vrijgegeven voor bezoekers (3.90.0)?
 *
 * Standaard niet: een publicatie met downloadbestanden staat in de testmodus
 * tot een beheerder ze bij die publicatie bewust vrijgeeft. In de testmodus
 * ziet een bezoeker geen knop Pdf en geen formulier, en weigert de site elke
 * aanvraag. Alleen de proefmail van een beheerder werkt dan.
 *
 * @param  int $post_id Publicatie.
 * @return bool
 */
function sfp_page_config_infographic_download_vrij( $post_id ) {
    return '1' === (string) get_post_meta( (int) $post_id, '_sfp_ig_dl_vrij', true );
}

/**
 * Welke downloads biedt deze publicatie aan bezoekers aan? Zonder het
 * onderdeel of zonder vrijgave: geen.
 *
 * @param  int $post_id Publicatie.
 * @return string[]     Soorten, bijvoorbeeld array( 'klikbaar', 'print' ).
 */
function sfp_page_config_infographic_download_aanbod( $post_id ) {
    if ( ! sfp_page_config_infographic_download_aan() || ! sfp_page_config_infographic_download_vrij( $post_id ) ) {
        return array();
    }
    return array_keys( sfp_page_config_infographic_download_bestanden( $post_id ) );
}

/**
 * Zet een geplaatst pdf-bestand in de kluis.
 *
 * @param  array $upload Eén ingang uit $_FILES.
 * @return array|WP_Error array( bestand, naam, grootte ) of een fout in gewone taal.
 */
function sfp_page_config_infographic_download_plaats( array $upload ) {
    if ( empty( $upload['tmp_name'] ) || ! empty( $upload['error'] ) || ! is_uploaded_file( $upload['tmp_name'] ) ) {
        return new WP_Error( 'sfp_ig_upload', 'Het bestand kwam niet aan. Probeer het opnieuw.' );
    }
    $grootte = (int) filesize( $upload['tmp_name'] );
    if ( $grootte <= 0 || $grootte > sfp_page_config_infographic_download_max() ) {
        return new WP_Error( 'sfp_ig_grootte', 'Het bestand is leeg of groter dan 40 MB.' );
    }
    // Alleen een echte pdf: de extensie en de eerste tekens van het bestand.
    $naam  = sanitize_file_name( isset( $upload['name'] ) ? (string) $upload['name'] : 'download.pdf' );
    $begin = (string) file_get_contents( $upload['tmp_name'], false, null, 0, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- de eerste vijf tekens van het geplaatste bestand.
    if ( 'pdf' !== strtolower( pathinfo( $naam, PATHINFO_EXTENSION ) ) || '%PDF-' !== $begin ) {
        return new WP_Error( 'sfp_ig_soort', 'Dit is geen pdf-bestand.' );
    }
    $kluis = sfp_page_config_infographic_kluis( true );
    if ( '' === $kluis ) {
        return new WP_Error( 'sfp_ig_kluis', 'De map voor downloadbestanden kon niet worden aangemaakt.' );
    }
    $bestand = strtolower( wp_generate_password( 32, false, false ) ) . '.sfpdl';
    if ( ! move_uploaded_file( $upload['tmp_name'], $kluis . $bestand ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- naar de eigen kluis, buiten de mediabibliotheek.
        return new WP_Error( 'sfp_ig_verplaats', 'Het bestand kon niet worden bewaard.' );
    }
    return array(
        'bestand' => $bestand,
        'naam'    => $naam,
        'grootte' => $grootte,
    );
}

/**
 * Haal een bestand uit de kluis weg.
 *
 * @param string $bestand Naam in de kluis.
 */
function sfp_page_config_infographic_download_wis( $bestand ) {
    $kluis = sfp_page_config_infographic_kluis();
    if ( '' !== $kluis && preg_match( '/^[a-z0-9]{32}\.sfpdl$/', (string) $bestand ) && is_file( $kluis . $bestand ) ) {
        wp_delete_file( $kluis . $bestand );
    }
}

add_action( 'before_delete_post', 'sfp_page_config_infographic_download_opruimen' );

/**
 * Wordt een publicatie definitief verwijderd, dan gaan haar bestanden mee.
 *
 * @param int $post_id Publicatie.
 */
function sfp_page_config_infographic_download_opruimen( $post_id ) {
    if ( 'infographic' !== get_post_type( $post_id ) ) {
        return;
    }
    $ruw = get_post_meta( $post_id, '_sfp_ig_dl', true );
    if ( is_array( $ruw ) ) {
        foreach ( $ruw as $regel ) {
            if ( ! empty( $regel['bestand'] ) ) {
                sfp_page_config_infographic_download_wis( $regel['bestand'] );
            }
        }
    }
}

/*
=========================================================================
 * De redactie: bestanden plaatsen in het vak Infographic
 * ====================================================================== */

add_action( 'post_edit_form_tag', 'sfp_page_config_infographic_download_formtag' );

/**
 * Het bewerkformulier moet bestanden kunnen versturen.
 *
 * @param WP_Post $post Bericht.
 */
function sfp_page_config_infographic_download_formtag( $post ) {
    if ( $post && 'infographic' === $post->post_type ) {
        echo ' enctype="multipart/form-data"';
    }
}

/**
 * De velden voor de downloadbestanden, in het vak Infographic.
 *
 * @param WP_Post $post Publicatie.
 */
function sfp_page_config_infographic_download_velden( $post ) {
    echo '<div id="sfp-ig-dl-vak" data-id="' . (int) $post->ID . '" data-route="' . esc_url( rest_url( 'sfp/v1/infographic/vak' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '">';
    sfp_page_config_infographic_download_velden_binnen( $post );
    echo '</div>';
    sfp_page_config_infographic_download_vak_script();
}

/**
 * De inhoud van het deel Downloadbestanden. Los opvraagbaar, zodat het vak na
 * opslaan in de blokeditor ververst zonder de pagina te herladen (3.91.4).
 *
 * @param WP_Post $post Publicatie.
 */
function sfp_page_config_infographic_download_velden_binnen( $post ) {
    $bestanden = sfp_page_config_infographic_download_bestanden( $post->ID );
    $namen     = array(
        'klikbaar' => 'Klikbare pdf',
        'print'    => 'Printversie (A4)',
    );
    echo '<h3>Downloadbestanden (alleen per e-mail)</h3>';
    echo '<p>Een bezoeker krijgt deze bestanden alleen via een tijdelijke link in een mail, na het invullen van zijn e-mailadres. Ze komen niet in de mediabibliotheek en hebben geen openbaar adres. Zet ze dus ook niet zelf in de mediabibliotheek.</p>';
    if ( ! sfp_page_config_infographic_download_aan() ) {
        echo '<div class="notice notice-info inline"><p>Het onderdeel <strong>Infographics: downloads per e-mail</strong> staat uit (SFP Beheer, Onderdelen). Bezoekers zien geen knop Pdf en er gaat geen mail uit. Je kunt de bestanden wel alvast klaarzetten.</p></div>';
    }
    $kluis = sfp_page_config_infographic_kluis();
    if ( '' !== $kluis && ! sfp_page_config_infographic_kluis_buiten() ) {
        echo '<div class="notice notice-warning inline"><p>De map voor downloadbestanden staat binnen de map van de website, onder een willekeurige naam en dichtgezet. Buiten de webmap lukte niet op deze server.</p></div>';
    }
    $fout = get_transient( 'sfp_ig_dl_fout_' . $post->ID );
    if ( is_array( $fout ) && $fout ) {
        delete_transient( 'sfp_ig_dl_fout_' . $post->ID );
        echo '<div class="notice notice-error inline"><p>' . esc_html( implode( ' ', $fout ) ) . '</p></div>';
    }
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach ( $namen as $soort => $label ) {
        $id = 'sfp_ig_dl_' . $soort;
        echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
        if ( isset( $bestanden[ $soort ] ) ) {
            echo '<p><code>' . esc_html( $bestanden[ $soort ]['naam'] ) . '</code> (' . esc_html( size_format( $bestanden[ $soort ]['grootte'] ) ) . ') '
                . '<label><input type="checkbox" name="' . esc_attr( $id . '_weg' ) . '" value="1"> Weghalen</label></p>';
        }
        echo '<input type="file" accept="application/pdf,.pdf" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">'
            . '<p class="description">' . esc_html( isset( $bestanden[ $soort ] ) ? 'Kies een bestand om het huidige te vervangen.' : ( 'print' === $soort ? 'Alleen als de tekst op één A4 te klein wordt.' : 'De pdf met de klikbare artikelverwijzing.' ) ) . '</p>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';

    // Testmodus, proefmail en vrijgeven (3.90.0).
    $vrij     = sfp_page_config_infographic_download_vrij( $post->ID );
    $aan      = sfp_page_config_infographic_download_aan();
    $openbaar = 'publish' === $post->post_status;
    echo '<h3>Testmodus en vrijgeven</h3>';
    if ( ! $bestanden ) {
        echo '<p>Sla eerst een downloadbestand op. Daarna kun je jezelf een proefmail sturen en de downloads vrijgeven.</p>';
        return;
    }
    echo '<p><strong>' . esc_html( $vrij ? 'Vrijgegeven.' : 'Testmodus.' ) . '</strong> '
        . esc_html(
            $vrij
                ? ( $aan ? 'Bezoekers zien de knop Pdf en kunnen de bestanden per e-mail aanvragen.' : 'Bezoekers zien nog niets, omdat het onderdeel op deze site uitstaat.' )
                : 'Bezoekers zien geen knop Pdf en kunnen niets aanvragen. Alleen de proefmail hieronder werkt.'
        ) . '</p>';
    echo '<p><button type="button" class="button" id="sfp-ig-proefmail" data-id="' . (int) $post->ID . '" data-route="' . esc_url( rest_url( 'sfp/v1/infographic/proefmail' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '"' . ( $aan && $openbaar ? '' : ' disabled' ) . '>Stuur mij een proefmail</button> '
        . '<span id="sfp-ig-proefmail-uit" role="status" aria-live="polite"></span></p>';
    echo '<p class="description">' . esc_html(
        ! $aan
            ? 'Zet eerst het onderdeel Infographics: downloads per e-mail aan (SFP Beheer, Onderdelen). In de testmodus verandert dat niets voor bezoekers.'
            : ( ! $openbaar
                ? 'Publiceer de infographic eerst: de links uit de mail openen alleen bij een gepubliceerde infographic.'
                : 'Eén mail naar het adres van je eigen account, met de links naar de opgeslagen bestanden. De links werken ' . sfp_page_config_infographic_download_uren() . ' uur. Je wordt nergens voor ingeschreven.' )
    ) . '</p>';
    echo '<input type="hidden" name="sfp_ig_dl_vrij_veld" value="1">';
    echo '<p><label><input type="checkbox" name="sfp_ig_dl_vrij" value="1"' . ( $vrij ? ' checked' : '' ) . '> <strong>Downloads van deze infographic vrijgeven voor bezoekers</strong></label></p>';
    echo '<p class="description">Vink aan en sla de infographic op. Vrijgeven geldt alleen voor deze infographic en kan niet in dezelfde stap als het opslaan van een nieuw bestand: test eerst met de proefmail. Vink uit om terug te gaan naar de testmodus.</p>';
}

/**
 * Het script van het deel Downloadbestanden: de proefmailknop (via de pagina,
 * zodat hij ook na verversen werkt) en verversen na opslaan in de blokeditor.
 * De blokeditor slaat het vak op zonder het opnieuw te tonen; zonder verversen
 * bleef de oude stand staan en hield het bestandsveld het gekozen bestand vast.
 */
function sfp_page_config_infographic_download_vak_script() {
    ?>
    <script>
    ( function () {
        if ( window.sfpIgDlVak ) { return; }
        window.sfpIgDlVak = true;
        document.addEventListener( 'click', function ( e ) {
            var knop = e.target && e.target.closest ? e.target.closest( '#sfp-ig-proefmail' ) : null;
            var uit = document.getElementById( 'sfp-ig-proefmail-uit' );
            if ( ! knop || ! uit ) { return; }
            knop.disabled = true;
            uit.textContent = 'Bezig...';
            window.fetch( knop.getAttribute( 'data-route' ), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': knop.getAttribute( 'data-nonce' ) },
                body: JSON.stringify( { infographic: parseInt( knop.getAttribute( 'data-id' ), 10 ) } )
            } ).then( function ( r ) { return r.json(); } ).then( function ( d ) {
                uit.textContent = d && d.message ? d.message : 'Er ging iets mis.';
                knop.disabled = false;
            } ).catch( function () {
                uit.textContent = 'Er ging iets mis. Probeer het opnieuw.';
                knop.disabled = false;
            } );
        } );
        function ververs() {
            var vak = document.getElementById( 'sfp-ig-dl-vak' );
            if ( ! vak ) { return; }
            var url = vak.getAttribute( 'data-route' );
            url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + 'infographic=' + parseInt( vak.getAttribute( 'data-id' ), 10 );
            window.fetch( url, {
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': vak.getAttribute( 'data-nonce' ) }
            } ).then( function ( r ) { return r.ok ? r.json() : null; } ).then( function ( d ) {
                if ( d && 'string' === typeof d.html ) { vak.innerHTML = d.html; }
            } ).catch( function () {} );
        }
        function volg() {
            if ( ! window.wp || ! wp.data || ! wp.data.select || ! wp.data.select( 'core/edit-post' ) ) { return; }
            var bezig = false;
            wp.data.subscribe( function () {
                var nu = !! wp.data.select( 'core/edit-post' ).isSavingMetaBoxes();
                if ( bezig && ! nu ) { ververs(); }
                bezig = nu;
            } );
        }
        if ( 'loading' === document.readyState ) {
            document.addEventListener( 'DOMContentLoaded', volg );
        } else {
            volg();
        }
    }() );
    </script>
    <?php
}

/**
 * De verse inhoud van het deel Downloadbestanden, voor de blokeditor (3.91.4).
 *
 * @param  WP_REST_Request $verzoek Verzoek.
 * @return WP_REST_Response
 */
function sfp_page_config_infographic_download_vak_rest( WP_REST_Request $verzoek ) {
    $post = get_post( (int) $verzoek->get_param( 'infographic' ) );
    if ( ! $post || 'infographic' !== $post->post_type ) {
        return new WP_REST_Response( array( 'html' => '' ), 404 );
    }
    ob_start();
    sfp_page_config_infographic_download_velden_binnen( $post );
    return new WP_REST_Response( array( 'html' => (string) ob_get_clean() ), 200 );
}

/**
 * De bestandsnaam voor de downloadkop: een gewone naam voor oude browsers en
 * de echte naam in UTF-8 volgens RFC 6266, zodat een teken als het bolletje
 * niet als losse tekens aankomt (3.91.4).
 *
 * @param  string $naam Opgeslagen naam.
 * @return string       Waarde voor Content-Disposition.
 */
function sfp_page_config_infographic_download_kop( $naam ) {
    $naam   = str_replace( array( '"', '\\', "\r", "\n" ), '', (string) $naam );
    $gewoon = str_replace( array( "\u{2022}", "\u{2013}", "\u{2014}" ), '-', $naam );
    $gewoon = remove_accents( $gewoon );
    $gewoon = preg_replace( '/[^\x20-\x7E]/', '', $gewoon );
    $gewoon = preg_replace( '/-{2,}/', '-', (string) $gewoon );
    if ( '' === trim( (string) $gewoon, ' .-' ) ) {
        $gewoon = 'download.pdf';
    }
    return 'attachment; filename="' . $gewoon . '"; filename*=UTF-8\'\'' . rawurlencode( $naam );
}

add_action( 'save_post_infographic', 'sfp_page_config_infographic_download_bewaar', 20 );

/**
 * Bewaar geplaatste en weggehaalde downloadbestanden.
 *
 * @param int $post_id Publicatie.
 */
function sfp_page_config_infographic_download_bewaar( $post_id ) {
    if ( ! isset( $_POST['sfp_infographic_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sfp_infographic_nonce'] ) ), 'sfp_infographic_' . $post_id ) ) {
        return;
    }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'upload_files' ) ) {
        return;
    }
    $ruw           = get_post_meta( $post_id, '_sfp_ig_dl', true );
    $ruw           = is_array( $ruw ) ? $ruw : array();
    $fouten        = array();
    $anders        = false;
    $nieuw_bestand = false;
    foreach ( array_keys( sfp_page_config_infographic_download_soorten() ) as $soort ) {
        $veld = 'sfp_ig_dl_' . $soort;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- een bestand; gecontroleerd in sfp_page_config_infographic_download_plaats().
        $upload = isset( $_FILES[ $veld ] ) && is_array( $_FILES[ $veld ] ) ? $_FILES[ $veld ] : null;
        if ( $upload && ! empty( $upload['name'] ) ) {
            $nieuw = sfp_page_config_infographic_download_plaats( $upload );
            if ( is_wp_error( $nieuw ) ) {
                $fouten[] = $nieuw->get_error_message();
                continue;
            }
            if ( ! empty( $ruw[ $soort ]['bestand'] ) ) {
                sfp_page_config_infographic_download_wis( $ruw[ $soort ]['bestand'] );
            }
            $ruw[ $soort ] = $nieuw;
            $anders        = true;
            $nieuw_bestand = true;
        } elseif ( ! empty( $_POST[ $veld . '_weg' ] ) && ! empty( $ruw[ $soort ]['bestand'] ) ) {
            sfp_page_config_infographic_download_wis( $ruw[ $soort ]['bestand'] );
            unset( $ruw[ $soort ] );
            $anders = true;
        }
    }
    if ( $anders ) {
        if ( $ruw ) {
            update_post_meta( $post_id, '_sfp_ig_dl', $ruw );
        } else {
            delete_post_meta( $post_id, '_sfp_ig_dl' );
        }
    }
    // Vrijgeven of terug naar de testmodus (3.90.0): een eigen vinkje per publicatie.
    // Niet in dezelfde stap als een nieuw bestand, en nooit zonder bestand.
    if ( ! $ruw ) {
        delete_post_meta( $post_id, '_sfp_ig_dl_vrij' );
    } elseif ( ! empty( $_POST['sfp_ig_dl_vrij_veld'] ) ) {
        if ( empty( $_POST['sfp_ig_dl_vrij'] ) ) {
            delete_post_meta( $post_id, '_sfp_ig_dl_vrij' );
        } elseif ( ! sfp_page_config_infographic_download_vrij( $post_id ) ) {
            if ( $nieuw_bestand ) {
                $fouten[] = 'De downloads zijn niet vrijgegeven: er is in dezelfde stap een nieuw bestand opgeslagen. Test eerst met de proefmail en geef daarna vrij.';
            } else {
                update_post_meta( $post_id, '_sfp_ig_dl_vrij', '1' );
            }
        }
    }
    if ( $fouten ) {
        set_transient( 'sfp_ig_dl_fout_' . $post_id, $fouten, 5 * MINUTE_IN_SECONDS );
    }
}

/*
=========================================================================
 * De tijdelijke sleutel
 * ====================================================================== */

/**
 * De naam waaronder een sleutel bewaard staat. De sleutel zelf staat nergens.
 *
 * @param  string $sleutel Sleutel uit de link.
 * @return string
 */
function sfp_page_config_infographic_download_opslagnaam( $sleutel ) {
    return 'sfp_ig_dl_' . substr( hash( 'sha256', $sleutel . '|' . wp_salt( 'auth' ) ), 0, 40 );
}

/**
 * De klok voor de geldigheid van downloadlinks. Alleen de tests zetten hem
 * via het filter vooruit.
 *
 * @return int Unix-tijd.
 */
function sfp_page_config_infographic_download_nu() {
    return (int) apply_filters( 'sfp_page_config_infographic_download_nu', time() );
}

/**
 * Maak een sleutel voor de bestanden van één publicatie. Zonder e-mailadres.
 *
 * Sinds 3.91.5 staat de sleutel als optie in de database (niet automatisch
 * geladen) en niet meer als transient. Met een blijvende objectcache, zoals
 * Memcached bij SiteGround, staat een transient alleen in die cache; het
 * legen ervan (alles legen, een update) maakte elke openstaande link
 * ongeldig, ruim binnen de beloofde geldigheid.
 *
 * @param  int $post_id Publicatie.
 * @return string       De sleutel voor in de link.
 */
function sfp_page_config_infographic_download_sleutel( $post_id ) {
    sfp_page_config_infographic_download_opruimen_sleutels();
    $sleutel = strtolower( wp_generate_password( 40, false, false ) );
    add_option(
        sfp_page_config_infographic_download_opslagnaam( $sleutel ),
        array(
            'id'  => (int) $post_id,
            'tot' => sfp_page_config_infographic_download_nu() + sfp_page_config_infographic_download_uren() * HOUR_IN_SECONDS,
        ),
        '',
        false
    );
    return $sleutel;
}

/**
 * Haal een sleutel weg (een mail die niet verstuurd kon worden).
 *
 * @param string $sleutel Sleutel uit de link.
 */
function sfp_page_config_infographic_download_sleutel_weg( $sleutel ) {
    $naam = sfp_page_config_infographic_download_opslagnaam( $sleutel );
    delete_option( $naam );
    delete_transient( $naam );
}

/**
 * Ruim verlopen sleutels op, hooguit vijftig per keer.
 */
function sfp_page_config_infographic_download_opruimen_sleutels() {
    global $wpdb;
    $rijen = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->prepare(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s AND CHAR_LENGTH(option_name) = 50 LIMIT 50",
            $wpdb->esc_like( 'sfp_ig_dl_' ) . '%'
        )
    );
    $nu    = sfp_page_config_infographic_download_nu();
    foreach ( (array) $rijen as $rij ) {
        $stand = maybe_unserialize( $rij->option_value );
        if ( ! is_array( $stand ) || ! isset( $stand['tot'] ) || (int) $stand['tot'] <= $nu ) {
            delete_option( $rij->option_name );
        }
    }
}

/**
 * Geldt deze sleutel nog voor deze publicatie? Een link telt niet af per
 * klik: binnen de geldigheid werkt hij zo vaak als nodig.
 *
 * @param  string $sleutel Sleutel uit de link.
 * @param  int    $post_id Publicatie.
 * @return bool
 */
function sfp_page_config_infographic_download_geldig( $sleutel, $post_id ) {
    $sleutel = (string) $sleutel;
    if ( ! preg_match( '/^[a-z0-9]{40}$/', $sleutel ) ) {
        return false;
    }
    $naam  = sfp_page_config_infographic_download_opslagnaam( $sleutel );
    $stand = get_option( $naam, null );
    if ( ! is_array( $stand ) ) {
        // Een link van voor 3.91.5, zolang die transient er nog is.
        $stand = get_transient( $naam );
    }
    return is_array( $stand ) && isset( $stand['id'], $stand['tot'] ) && (int) $stand['id'] === (int) $post_id && (int) $stand['tot'] > sfp_page_config_infographic_download_nu();
}

/**
 * De downloadlink van één bestand. Op het eigen domein; zonder e-mailadres.
 *
 * @param  WP_Post $post    Publicatie.
 * @param  string  $soort   klikbaar of print.
 * @param  string  $sleutel Sleutel.
 * @return string
 */
function sfp_page_config_infographic_download_link( $post, $soort, $sleutel ) {
    // Sinds 3.92.1 één parameter (soort-sleutel): een &-teken in een link wordt
    // door formulieren en mailprogramma's soms als &amp; bewaard en breekt dan.
    return add_query_arg(
        'd',
        $soort . '-' . $sleutel,
        home_url( user_trailingslashit( sfp_page_config_infographic_slug() . '/' . $post->post_name . '/download' ) )
    );
}

/*
=========================================================================
 * De aanvraag
 * ====================================================================== */

/**
 * De mail met de tijdelijke links: platte tekst, in de taal van de
 * publicatie, alleen teksten van de site.
 *
 * @param  WP_Post $post    Publicatie.
 * @param  string  $sleutel Sleutel.
 * @param  array   $soorten Beschikbare soorten.
 * @param  bool    $proef   Een proefmail van een beheerder uit de testmodus (3.90.0).
 * @return array{onderwerp: string, tekst: string}
 */
function sfp_page_config_infographic_download_mail( $post, $sleutel, array $soorten, $proef = false ) {
    $taal   = sfp_page_config_infographic_taal( $post->ID );
    $t      = function ( $naam ) use ( $taal ) {
        return sfp_page_config_infographic_tekst( $naam, $taal );
    };
    $titel  = trim( wp_specialchars_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES ) );
    $merk   = trim( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
    $labels = sfp_page_config_infographic_download_soorten();
    $tekst  = ( $proef ? $t( 'mail_proef' ) . "\n\n" : '' ) . sprintf( $t( 'mail_intro' ), $titel ) . "\n\n";
    foreach ( $soorten as $soort ) {
        if ( isset( $labels[ $soort ] ) ) {
            $tekst .= $t( $labels[ $soort ] ) . ":\n" . sfp_page_config_infographic_download_link( $post, $soort, $sleutel ) . "\n\n";
        }
    }
    $tekst .= sprintf( $t( 'mail_geldig' ), sfp_page_config_infographic_download_uren(), get_permalink( $post ) ) . "\n\n"
        . sprintf( $t( 'mail_slot' ), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . "\n\n"
        . $merk . "\n";
    return array(
        'onderwerp' => sanitize_text_field( $proef ? sprintf( $t( 'mail_proef_onderwerp' ), sprintf( $t( 'mail_onderwerp' ), $titel ) ) : sprintf( $t( 'mail_onderwerp' ), $titel ) ),
        'tekst'     => wp_strip_all_tags( wp_check_invalid_utf8( $tekst, true ) ),
    );
}

/**
 * Verwerk één aanvraag. Geeft een uitkomst die de site kan tonen: nooit een
 * downloadlink.
 *
 * Volgorde: eerst de goedkope grenzen (lokveld, limiet per IP), dan de
 * publicatie en het adres, dan de limieten per adres en per site, dan pas
 * de sleutel en de mail.
 *
 * @param  int    $post_id Publicatie.
 * @param  string $email   Ingevuld adres.
 * @param  string $lokveld Inhoud van het verborgen veld (leeg bij een mens).
 * @return array{ok: bool, code: string, status: int}
 */
function sfp_page_config_infographic_download_aanvraag( $post_id, $email, $lokveld = '' ) {
    $uit = function ( $ok, $code, $status ) {
        return array(
            'ok'     => $ok,
            'code'   => $code,
            'status' => $status,
        );
    };
    if ( '' !== trim( (string) $lokveld ) ) {
        // Een robot: doen alsof het lukte, zonder mail.
        return $uit( true, 'ok', 200 );
    }
    if ( ! sfp_page_config_infographic_download_aan() ) {
        return $uit( false, 'uit', 404 );
    }
    if ( ! sfp_page_config_tool_limiet( 'ig-dl-ip-' . sfp_page_config_bezoeker_ip(), 10, HOUR_IN_SECONDS ) ) {
        return $uit( false, 'teveel', 429 );
    }
    $post = get_post( (int) $post_id );
    if ( ! sfp_page_config_infographic_openbaar( $post ) ) {
        return $uit( false, 'onbekend', 404 );
    }
    $soorten = sfp_page_config_infographic_download_aanbod( $post->ID );
    if ( ! $soorten ) {
        return $uit( false, 'onbekend', 404 );
    }
    $email = sanitize_email( (string) $email );
    if ( '' === $email || ! is_email( $email ) || strlen( $email ) > 190 ) {
        return $uit( false, 'ongeldig', 400 );
    }
    if ( ! sfp_page_config_tool_limiet( 'ig-dl-adres-' . sfp_page_config_tool_adres_sleutel( $email ), 5, DAY_IN_SECONDS )
        || ! sfp_page_config_tool_limiet( 'ig-dl-site', 60, HOUR_IN_SECONDS )
        || ! sfp_page_config_tool_limiet( 'ig-dl-site-dag', 300, DAY_IN_SECONDS ) ) {
        return $uit( false, 'teveel', 429 );
    }
    $sleutel = sfp_page_config_infographic_download_sleutel( $post->ID );
    $mail    = sfp_page_config_infographic_download_mail( $post, $sleutel, $soorten );
    $gelukt  = wp_mail( $email, $mail['onderwerp'], $mail['tekst'], array( 'Content-Type: text/plain; charset=UTF-8' ) );
    if ( ! $gelukt ) {
        sfp_page_config_infographic_download_sleutel_weg( $sleutel );
        return $uit( false, 'fout', 500 );
    }
    return $uit( true, 'ok', 200 );
}

/**
 * De proefmail van een beheerder (3.90.0): één mail met de tijdelijke links
 * naar de opgeslagen bestanden, ook in de testmodus. Het adres is altijd dat
 * van het eigen account; een ander adres kan niet worden opgegeven. Niemand
 * wordt ingeschreven en er start geen opvolging.
 *
 * @param  int    $post_id   Publicatie.
 * @param  string $email     Adres van het account van de beheerder.
 * @param  int    $gebruiker Gebruiker, voor de limiet.
 * @return array{ok: bool, code: string, status: int}
 */
function sfp_page_config_infographic_download_proefmail( $post_id, $email, $gebruiker ) {
    $uit = function ( $ok, $code, $status ) {
        return array(
            'ok'     => $ok,
            'code'   => $code,
            'status' => $status,
        );
    };
    if ( ! sfp_page_config_infographic_download_aan() ) {
        return $uit( false, 'uit', 409 );
    }
    $post = get_post( (int) $post_id );
    if ( ! $post || 'infographic' !== $post->post_type ) {
        return $uit( false, 'onbekend', 404 );
    }
    if ( ! sfp_page_config_infographic_openbaar( $post ) ) {
        return $uit( false, 'concept', 409 );
    }
    $soorten = array_keys( sfp_page_config_infographic_download_bestanden( $post->ID ) );
    if ( ! $soorten ) {
        return $uit( false, 'leeg', 409 );
    }
    $email = sanitize_email( (string) $email );
    if ( '' === $email || ! is_email( $email ) ) {
        return $uit( false, 'ongeldig', 400 );
    }
    if ( ! sfp_page_config_tool_limiet( 'ig-dl-proef-' . (int) $gebruiker, 5, HOUR_IN_SECONDS ) ) {
        return $uit( false, 'teveel', 429 );
    }
    $sleutel = sfp_page_config_infographic_download_sleutel( $post->ID );
    $mail    = sfp_page_config_infographic_download_mail( $post, $sleutel, $soorten, true );
    $gelukt  = wp_mail( $email, $mail['onderwerp'], $mail['tekst'], array( 'Content-Type: text/plain; charset=UTF-8' ) );
    if ( ! $gelukt ) {
        sfp_page_config_infographic_download_sleutel_weg( $sleutel );
        return $uit( false, 'fout', 500 );
    }
    return $uit( true, 'ok', 200 );
}

/**
 * De melding in het beheer bij een uitkomst van de proefmail.
 *
 * @param  string $code   Uitkomst.
 * @param  int    $aantal Aantal bestanden in de mail.
 * @return string
 */
function sfp_page_config_infographic_download_proefmelding( $code, $aantal = 0 ) {
    $meldingen = array(
        'ok'       => 1 === $aantal ? 'Verstuurd naar het adres van je account, met één link.' : 'Verstuurd naar het adres van je account, met ' . (int) $aantal . ' links.',
        'uit'      => 'Niet verstuurd: het onderdeel Infographics: downloads per e-mail staat uit.',
        'concept'  => 'Niet verstuurd: publiceer de infographic eerst.',
        'leeg'     => 'Niet verstuurd: er is geen downloadbestand opgeslagen.',
        'ongeldig' => 'Niet verstuurd: je account heeft geen geldig e-mailadres.',
        'teveel'   => 'Niet verstuurd: je hebt dit uur al vijf proefmails aangevraagd.',
        'fout'     => 'Niet verstuurd: de site kon de mail niet versturen.',
        'onbekend' => 'Niet verstuurd: deze infographic bestaat niet.',
    );
    return isset( $meldingen[ $code ] ) ? $meldingen[ $code ] : $meldingen['fout'];
}

/**
 * De proefmail via REST: alleen voor wie deze infographic mag bewerken. Het
 * antwoord bevat de uitkomst en een melding, nooit een link en nooit het adres.
 *
 * @param  WP_REST_Request $verzoek Verzoek.
 * @return WP_REST_Response
 */
function sfp_page_config_infographic_download_proefmail_rest( WP_REST_Request $verzoek ) {
    $post_id   = (int) $verzoek->get_param( 'infographic' );
    $gebruiker = wp_get_current_user();
    $uit       = sfp_page_config_infographic_download_proefmail( $post_id, $gebruiker ? (string) $gebruiker->user_email : '', $gebruiker ? (int) $gebruiker->ID : 0 );
    $antwoord  = new WP_REST_Response(
        array(
            'ok'      => $uit['ok'],
            'code'    => $uit['code'],
            'message' => sfp_page_config_infographic_download_proefmelding( $uit['code'], count( sfp_page_config_infographic_download_bestanden( $post_id ) ) ),
        ),
        $uit['status']
    );
    $antwoord->header( 'Cache-Control', 'no-store, private, max-age=0' );
    return $antwoord;
}

/**
 * De melding bij een uitkomst, in de taal van de publicatie.
 *
 * @param  string $code Uitkomst: ok, ongeldig, teveel, fout, verlopen, onbekend, uit.
 * @param  string $taal nl, en of pt.
 * @return string
 */
function sfp_page_config_infographic_download_melding( $code, $taal = '' ) {
    switch ( $code ) {
        case 'ok':
            return sprintf( sfp_page_config_infographic_tekst( 'pdf_ok', $taal ), sfp_page_config_infographic_download_uren() );
        case 'ongeldig':
            return sfp_page_config_infographic_tekst( 'pdf_ongeldig', $taal );
        case 'teveel':
            return sfp_page_config_infographic_tekst( 'pdf_teveel', $taal );
        case 'verlopen':
            return sfp_page_config_infographic_tekst( 'pdf_verlopen', $taal );
        default:
            return sfp_page_config_infographic_tekst( 'pdf_fout', $taal );
    }
}

add_action( 'rest_api_init', 'sfp_page_config_infographic_download_route' );

/**
 * De route voor het formulier (met script).
 */
function sfp_page_config_infographic_download_route() {
    register_rest_route(
        'sfp/v1',
        '/infographic/download',
        array(
            'methods'             => 'POST',
            'callback'            => 'sfp_page_config_infographic_download_rest',
            // Openbaar formulier: beschermd met een lokveld en limieten per IP, per adres en per site.
            'permission_callback' => '__return_true',
            'args'                => array(
                'infographic' => array(
                    'type'     => 'integer',
                    'required' => true,
                ),
                'email'       => array(
                    'type'     => 'string',
                    'required' => true,
                ),
            ),
        )
    );
    // De verse inhoud van het deel Downloadbestanden na opslaan (3.91.4).
    register_rest_route(
        'sfp/v1',
        '/infographic/vak',
        array(
            'methods'             => 'GET',
            'callback'            => 'sfp_page_config_infographic_download_vak_rest',
            'permission_callback' => function ( WP_REST_Request $verzoek ) {
                $id = (int) $verzoek->get_param( 'infographic' );
                return $id > 0 && current_user_can( 'edit_post', $id );
            },
            'args'                => array(
                'infographic' => array(
                    'type'     => 'integer',
                    'required' => true,
                ),
            ),
        )
    );
    // De proefmail uit de testmodus (3.90.0): alleen ingelogd, alleen wie de infographic mag bewerken.
    register_rest_route(
        'sfp/v1',
        '/infographic/proefmail',
        array(
            'methods'             => 'POST',
            'callback'            => 'sfp_page_config_infographic_download_proefmail_rest',
            'permission_callback' => function ( WP_REST_Request $verzoek ) {
                $id = (int) $verzoek->get_param( 'infographic' );
                return $id > 0 && current_user_can( 'edit_post', $id );
            },
            'args'                => array(
                'infographic' => array(
                    'type'     => 'integer',
                    'required' => true,
                ),
            ),
        )
    );
}

/**
 * De aanvraag via REST. Het antwoord bevat de uitkomst en de melding, nooit
 * een link en nooit het adres.
 *
 * @param  WP_REST_Request $verzoek Verzoek.
 * @return WP_REST_Response
 */
function sfp_page_config_infographic_download_rest( WP_REST_Request $verzoek ) {
    if ( strlen( (string) $verzoek->get_body() ) > 2048 ) {
        return new WP_REST_Response(
            array(
                'ok'   => false,
                'code' => 'fout',
            ),
            413
        );
    }
    $post_id  = (int) $verzoek->get_param( 'infographic' );
    $uit      = sfp_page_config_infographic_download_aanvraag( $post_id, (string) $verzoek->get_param( 'email' ), (string) $verzoek->get_param( 'website' ) );
    $taal     = get_post( $post_id ) ? sfp_page_config_infographic_taal( $post_id ) : '';
    $antwoord = new WP_REST_Response(
        array(
            'ok'      => $uit['ok'],
            'code'    => $uit['code'],
            'message' => sfp_page_config_infographic_download_melding( $uit['code'], $taal ),
        ),
        $uit['status']
    );
    $antwoord->header( 'Cache-Control', 'no-store, private, max-age=0' );
    return $antwoord;
}

add_action( 'template_redirect', 'sfp_page_config_infographic_download_zonder_script', 1 );

/**
 * Het formulier zonder script: de pagina ontvangt de aanvraag zelf en stuurt
 * door naar zichzelf met de uitkomst (nooit het adres) in het adres.
 */
function sfp_page_config_infographic_download_zonder_script() {
    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['sfp_ig_download'] ) || ! is_singular( 'infographic' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- openbaar formulier op een gecachete pagina: geen nonce, wel lokveld en limieten.
        return;
    }
    $post = get_queried_object();
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- zie hierboven.
    $email   = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
    $lokveld = isset( $_POST['website'] ) ? sanitize_text_field( wp_unslash( $_POST['website'] ) ) : '';
    // phpcs:enable
    $uit = sfp_page_config_infographic_download_aanvraag( $post ? (int) $post->ID : 0, $email, $lokveld );
    nocache_headers();
    wp_safe_redirect( add_query_arg( 'pdf', rawurlencode( $uit['code'] ), get_permalink( $post ) ) . '#sfp-ig-pdf', 303, 'SFP Page Config' );
    exit;
}

/*
=========================================================================
 * De downloadroute
 * ====================================================================== */

add_action( 'init', 'sfp_page_config_infographic_download_adres', 13 );

/**
 * /infographics/<naam>/download/ : alleen met een geldige sleutel.
 */
function sfp_page_config_infographic_download_adres() {
    if ( ! sfp_page_config_infographic_aan() ) {
        return;
    }
    add_rewrite_rule( '^' . preg_quote( sfp_page_config_infographic_slug(), '#' ) . '/([^/]+)/download/?$', 'index.php?infographic=$matches[1]&sfp_ig_download=1', 'top' );
}

add_filter( 'query_vars', 'sfp_page_config_infographic_download_query_vars' );

/**
 * De adresvariabele van de downloadroute.
 *
 * @param  string[] $vars Variabelen.
 * @return string[]
 */
function sfp_page_config_infographic_download_query_vars( $vars ) {
    $vars[] = 'sfp_ig_download';
    return $vars;
}

add_action( 'template_redirect', 'sfp_page_config_infographic_download_lever', 0 );

/**
 * Lever een bestand, of stuur terug naar de pagina om opnieuw aan te vragen.
 * Altijd zonder cache en zonder index.
 */
function sfp_page_config_infographic_download_lever() {
    if ( ! get_query_var( 'sfp_ig_download' ) ) {
        return;
    }
    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- afspraak van WP Rocket.
    }
    nocache_headers();
    header( 'Cache-Control: no-store, private, max-age=0' );
    header( 'X-Robots-Tag: noindex, nofollow' );

    $post = get_queried_object();
    if ( ! sfp_page_config_infographic_openbaar( $post ) ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        return;
    }
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- een link uit een mail: de sleutel is de toegang.
    $soort   = isset( $_GET['b'] ) ? sanitize_key( wp_unslash( $_GET['b'] ) ) : '';
    $sleutel = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : '';
    // Sinds 3.92.1: d=<soort>-<sleutel>. De vorm met b en t blijft werken voor links van eerder.
    if ( isset( $_GET['d'] ) && preg_match( '/^([a-z]+)-([a-z0-9]{40})$/', sanitize_key( wp_unslash( $_GET['d'] ) ), $delen ) ) {
        $soort   = $delen[1];
        $sleutel = $delen[2];
    }
    // phpcs:enable
    $bestanden = sfp_page_config_infographic_download_aan() ? sfp_page_config_infographic_download_bestanden( $post->ID ) : array();
    if ( ! isset( $bestanden[ $soort ] ) || ! sfp_page_config_infographic_download_geldig( $sleutel, $post->ID ) ) {
        // Verlopen of ongeldig: terug naar de pagina, waar de bezoeker opnieuw kan aanvragen.
        wp_safe_redirect( add_query_arg( 'pdf', 'verlopen', get_permalink( $post ) ) . '#sfp-ig-pdf', 302, 'SFP Page Config' );
        exit;
    }
    $pad = sfp_page_config_infographic_kluis() . $bestanden[ $soort ]['bestand'];
    while ( ob_get_level() ) {
        ob_end_clean();
    }
    header( 'Content-Type: application/pdf' );
    header( 'Content-Length: ' . (int) filesize( $pad ) );
    header( 'Content-Disposition: ' . sfp_page_config_infographic_download_kop( $bestanden[ $soort ]['naam'] ) );
    header( 'X-Content-Type-Options: nosniff' );
    readfile( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- het bestand uit de eigen kluis, na de sleutelcontrole.
    exit;
}

/*
=========================================================================
 * Het formulier op de pagina
 * ====================================================================== */

/**
 * De uitkomst die het adres van de pagina meldt (?pdf=...), als die geldig is.
 *
 * @return string
 */
function sfp_page_config_infographic_download_uitkomst() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen een vaste code om een melding te tonen.
    $code = isset( $_GET['pdf'] ) ? sanitize_key( wp_unslash( $_GET['pdf'] ) ) : '';
    return in_array( $code, array( 'ok', 'ongeldig', 'teveel', 'fout', 'verlopen' ), true ) ? $code : '';
}

/**
 * Het formulier achter de knop Pdf: één veld, wat de bezoeker ontvangt en
 * waarvoor het adres wordt gebruikt. Werkt ook zonder script.
 *
 * @param  array  $ig       Gegevens van de publicatie.
 * @param  string $uitkomst Uitkomst van een eerdere aanvraag, of ''.
 * @return string
 */
function sfp_page_config_infographic_download_formulier( array $ig, $uitkomst = '' ) {
    if ( empty( $ig['pdf'] ) ) {
        return '';
    }
    $t      = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $labels = sfp_page_config_infographic_download_soorten();
    $lijst  = '';
    foreach ( $ig['pdf'] as $soort ) {
        if ( isset( $labels[ $soort ] ) ) {
            $lijst .= '<li>' . esc_html( $t( $labels[ $soort ] ) ) . '</li>';
        }
    }
    $melding = '' !== $uitkomst ? sfp_page_config_infographic_download_melding( $uitkomst, $ig['taal'] ) : '';
    $soort   = 'ok' === $uitkomst ? 'goed' : ( '' !== $uitkomst ? 'fout' : '' );

    return '<dialog class="sfp-ig-deel sfp-ig-pdf" id="sfp-ig-pdf" aria-labelledby="sfp-ig-pdf-titel"'
        . ' data-route="' . esc_url( rest_url( 'sfp/v1/infographic/download' ) ) . '" data-fout="' . esc_attr( $t( 'pdf_fout' ) ) . '" data-ongeldig="' . esc_attr( $t( 'pdf_ongeldig' ) ) . '">'
        . '<div class="sfp-ig-deel__kop"><h2 id="sfp-ig-pdf-titel">' . esc_html( $t( 'pdf_titel' ) ) . '</h2>'
        . '<button type="button" class="sfp-ig-deel__sluit" data-sluit aria-label="' . esc_attr( $t( 'sluiten' ) ) . '">' . sfp_page_config_infographic_icoon( 'sluit' ) . '</button></div>'
        . '<p class="sfp-ig-deel__titel">' . esc_html( $ig['titel'] ) . '</p>'
        . '<form class="sfp-ig-pdf__form" method="post" action="' . esc_url( $ig['url'] ) . '" novalidate>'
        . '<p class="sfp-ig-pdf__uitleg">' . esc_html( $t( 'pdf_uitleg' ) ) . '</p>'
        . '<ul class="sfp-ig-pdf__lijst">' . $lijst . '</ul>'
        . '<input type="hidden" name="sfp_ig_download" value="1"><input type="hidden" name="infographic" value="' . (int) $ig['id'] . '">'
        // Lokveld voor robots: onzichtbaar, niet te bereiken met de tabtoets, niet voorgelezen.
        . '<p class="sfp-ig-pdf__lok" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>'
        . '<p class="sfp-ig-pdf__veld"><label for="sfp-ig-pdf-email">' . esc_html( $t( 'pdf_veld' ) ) . '</label>'
        . '<input type="email" id="sfp-ig-pdf-email" name="email" required autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" aria-describedby="sfp-ig-pdf-doel sfp-ig-pdf-melding"></p>'
        . '<p class="sfp-ig-pdf__doel" id="sfp-ig-pdf-doel">' . esc_html( $t( 'pdf_doel' ) ) . '</p>'
        . '<button type="submit" class="sfp-ig-knop sfp-ig-pdf__verstuur">' . sfp_page_config_infographic_icoon( 'mail' ) . '<span>' . esc_html( $t( 'pdf_knop' ) ) . '</span></button>'
        . '</form>'
        . '<p class="sfp-ig-deel__melding' . ( '' !== $soort ? ' is-' . $soort : '' ) . '" id="sfp-ig-pdf-melding" role="status" aria-live="polite">' . esc_html( $melding ) . '</p>'
        . '</dialog>';
}
