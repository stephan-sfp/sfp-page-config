<?php
/**
 * Toon de contactgegevens uit de eigen blokken naast de openingsvraag.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik bestaande links inclusief hun toegankelijke naam en attributen.
 *
 * @param string $soort Type contactgegeven.
 * @param string $link  Link uit het gerenderde blok.
 * @return string
 */
function sfp_page_config_contact_rij( $soort, $link ) {
    $iconen = array(
        'telefoon' => '<path d="M7.5 3.2 10 8.3l-2 2.2a15 15 0 0 0 5.5 5.5l2.2-2 5.1 2.5c.3.2.5.6.4 1C21 19.7 19 21 17.3 21 11 20.7 3.3 13 3 6.7 3 5 4.3 3 6.5 2.8c.4-.1.8.1 1 .4Z"/>',
        'whatsapp' => '<path d="M3.3 21 4.6 16.8a9 9 0 1 1 3.3 3L3.3 21Z"/><path d="M8.2 7.5h1.7l1 2.6-1.1 1.1a7 7 0 0 0 3 3l1-1.1 2.7 1v1.7c-.4 1.6-3.8 1.2-6.7-1.6C7 11.4 6.6 7.9 8.2 7.5Z" stroke-width="1.25"/>',
        'email'    => '<rect x="2.3" y="4.7" width="19.4" height="14.6" rx="2.2"/><path d="m3.3 6.2 8.7 6.6 8.7-6.6"/>',
    );
    return '<div class="regel"><dt class="is-style-sfp-label">' . esc_html( sfp_page_config_tekst( 'contact_' . $soort ) )
        . '</dt><dd>' . $link . '</dd><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">'
        . $iconen[ $soort ] . '</svg></div>';
}

/**
 * Maak de primaire link met de bestaande knopstijl.
 *
 * @param string $url   Bestemming.
 * @param string $naam  Knoptekst.
 * @param string $extra Eventuele tweede actie.
 * @return string
 */
function sfp_page_config_contact_actie( $url, $naam, $extra = '' ) {
    return '<div class="acties wp-block-buttons"><div class="actie wp-block-button"><a class="wp-block-button__link wp-element-button" href="'
        . esc_url( $url ) . '">' . esc_html( $naam ) . '</a></div>' . $extra . '</div>';
}

/**
 * Behoud alle modules en de originele H1. Laat afwijkende indelingen intact.
 *
 * @param string $html Inhoud na de bestaande blokken en shortcodes.
 * @param string $merk Geverifieerd merk.
 * @return string
 */
function sfp_page_config_contact_weergave( $html, $merk ) {
    if ( ! preg_match( '~<section\b[^>]*>.*?</section>~s', $html, $eerste, PREG_OFFSET_CAPTURE ) ) {
        return $html;
    }
    list( $bron, $start ) = $eerste[0];
    if ( ! preg_match( '~<h1\b[^>]*>[^<]+</h1>~', $bron, $kop, PREG_OFFSET_CAPTURE )
        || ! preg_match( '~<p\b[^>]*>(.*?)</p>~s', $bron, $intro ) || str_contains( $bron, 'sfp-contact-opening' ) ) {
        return $html;
    }
    $na    = substr( $html, $start + strlen( $bron ) );
    $tekst = $kop[0][0];
    $rest  = '';
    if ( 'slb' === $merk ) {
        if ( ! preg_match( '~(<img\b[^>]*\bwp-image-281\b[^>]*>)~', $bron, $foto )
            || ! preg_match( '~^([^<]+?\.) ([^<]+)$~u', $intro[1], $zin )
            || ! preg_match( '~href="#call"[^>]*>([^<]+)</a>~', $bron, $knop )
            || ! preg_match( '~href="/media/"[^>]*>([^<]+)</a>~', $bron, $pers ) || ! str_contains( $na, 'id="call"' ) ) {
            return $html;
        }
        $tekst .= '<p class="vraag">' . $zin[1] . '</p><p>' . $zin[2] . '</p>'
            . sfp_page_config_contact_actie( '#call', $knop[1], '<a class="pers" href="/media/">' . $pers[1] . ' →</a>' );
        $kaart  = '<figure><span class="kader">' . $foto[1] . '</span>' . sfp_page_config_home_golf( 'sfp-contact-golf', true ) . '</figure>';
    } else {
        if ( ! preg_match( '~<a\b[^>]*href="mailto:[^"]+"[^>]*>[^<]*</a>~i', $bron, $post ) ) {
            return $html;
        }
        if ( 'fl' !== $merk ) {
            if ( ! preg_match( '~<a\b[^>]*href="tel:[^"]+"[^>]*>[^<]*</a>~', $bron, $tel )
                || ! preg_match( '~<a\b[^>]*href="https://wa\.me/[^"]+"[^>]*>[^<]*</a>~', $bron, $app ) ) {
                return $html;
            }
            $regels = '<dl>' . sfp_page_config_contact_rij( 'telefoon', $tel[0] ) . sfp_page_config_contact_rij( 'whatsapp', $app[0] ) . '</dl>';
        }
        if ( 'fl' === $merk || 'sws' === $merk ) {
            if ( ! preg_match( '~(<h2\b[^>]*>[^<]+</h2>)\s*<p\b[^>]*>([^<]+)</p>~', $bron, $plaats )
                || ! preg_match( '~^([^<]+\?) (.*)$~su', $intro[1], $zin ) ) {
                return $html;
            }
            $tekst .= '<p class="vraag">' . $zin[1] . '</p>';
            $waar   = '<div class="toelichting">' . $plaats[1] . '<p>' . $plaats[2] . '</p></div>';
            if ( 'fl' === $merk ) {
                if ( ! preg_match( '~<h2\b[^>]*id="mensagem"[^>]*>([^<]+)</h2>~', $bron, $knop, PREG_OFFSET_CAPTURE ) ) {
                    return $html;
                }
                $rest   = substr( $bron, 0, $kop[0][1] ) . substr( $bron, $knop[0][1] );
                $tekst .= '<p>' . $zin[2] . '</p>' . sfp_page_config_contact_actie( '#mensagem', $knop[1][0] );
                $kaart  = $waar . '<dl>' . sfp_page_config_contact_rij( 'email', $post[0] ) . '</dl>';
            } else {
                if ( ! preg_match( '~<a href="([^"]*/presentation-coaching/#discovery-call)"~', $zin[2], $doel )
                    || ! str_contains( $na, 'id="request"' ) || ! str_contains( $zin[2], 'request form' ) ) {
                    return $html;
                }
                $delen = explode( '. For events', $zin[2], 2 );
                if ( ! isset( $delen[1] ) ) {
                    return $html;
                }
                $tekst .= '<p>' . wp_strip_all_tags( $delen[0] ) . '.</p>' . sfp_page_config_contact_actie( $doel[1], sfp_page_config_contact_zinnen( $merk )['knop'] )
                    . '<p>For events' . str_replace( 'request form', '<a href="#request">request form</a>', $delen[1] ) . '</p>';
                $kaart  = $regels . $waar;
            }
        } else {
            if ( ! preg_match( '~<dd>([^<]+), ([^<]+)<br\s*/?>(<a\b[^>]*>[^<]+)</a></dd>~', $bron, $locatie )
                || ! str_contains( $na, 'id="bericht"' ) || 2 !== preg_match_all( '~<button\b[^>]*role="tab"[^>]*id="([a-z0-9-]+)"~', $na, $tabs )
                || ! preg_match( '~<div class="sfp-tabpaneel" role="tabpanel"[^>]*>~', $na, $paneel ) ) {
                return $html;
            }
            $zinnen = sfp_page_config_contact_zinnen( $merk );
            $tekst .= $zinnen['vraag'] . sfp_page_config_contact_actie( '#' . $tabs[1][1], $zinnen['knop'] )
                . $zinnen['keuze'] . $post[0] . '.</span></p>';
            $kaart  = $regels . '<div class="toelichting"><h2 class="wp-block-heading">' . esc_html( $zinnen['locatie'] )
                . '</h2><p>' . $locatie[1] . ', <span class="sfp-contact-samen">' . $locatie[2] . '</span><br>'
                . str_replace( ' class="sfp-tekstlink"', '', $locatie[3] ) . ' →</a></p></div>';
            $na     = str_replace( $paneel[0], $paneel[0] . $zinnen['formulier'], $na );
            if ( ! str_contains( $na, 'sfp-form-fallback' ) ) {
                $regel = '<p class="sfp-form-fallback">' . sprintf( $zinnen['regel'], $tel[0], $post[0] ) . '</p>';
                $na    = preg_replace_callback(
                    '~</div>((?:\s*</div>){4}\s*</section>)~',
                    static fn( $slot ) => '</div>' . $regel . $slot[1],
                    $na,
                    1
                ) ?? $na;
            }
        }
        $kaart = '<div class="kaart">' . $kaart . '</div>';
    }
    $opening = '<section class="sfp-contact-opening"><div class="duo"><div class="tekst">' . $tekst . '</div>' . $kaart . '</div></section>';
    return substr( $html, 0, $start ) . $opening . sfp_page_config_home_veldlabels( $rest . $na );
}
