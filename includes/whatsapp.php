<?php
/**
 * SFP Page Config - WhatsApp Floating Button
 *
 * Renders a floating WhatsApp chat button in the footer when enabled
 * per page via the `sfp_whatsapp` post meta (checkbox in the metabox).
 *
 * The button is hidden by default. Only pages/posts where the checkbox
 * is checked will show it.
 *
 * Features:
 *  - Appears after 200px scroll (slide-up animation)
 *  - Auto-hides for SureForms and, on SwS only, LatePoint
 *  - Respects longread pages (hidden there via longread-nav.php CSS)
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Toont deze pagina de WhatsApp-knop? Het onderdeel staat aan en de knop is
 * bij de pagina aangezet.
 *
 * @return bool
 */
function sfp_page_config_whatsapp_op_pagina() {
    if ( ! is_singular( sfp_page_config_post_types() ) || ! sfp_page_config_onderdeel_aan( 'whatsapp' ) ) {
        return false;
    }
    // De testpagina van de zelftest heeft geen WhatsApp-knop: alleen het kruisje leidt weg.
    if ( function_exists( 'sfp_zelftest_pagina_test' ) && '' !== sfp_zelftest_pagina_test() ) {
        return false;
    }
    return '1' === get_post_meta( get_queried_object_id(), 'sfp_whatsapp', true );
}

add_action( 'wp_enqueue_scripts', 'sfp_page_config_whatsapp_enqueue' );

/**
 * Enqueue the WhatsApp button stylesheet when enabled for the current page.
 */
function sfp_page_config_whatsapp_enqueue() {

    if ( ! sfp_page_config_whatsapp_op_pagina() ) {
        return;
    }

    sfp_page_config_css_inline( 'sfp-whatsapp', 'whatsapp.css' );
    // De kaartbewaking start vóór de eerste klik. De bestaande SwS-versie werkt ook zonder het nieuwe homepageblok.
    if ( 'home' === sfp_page_config_sws_pagina() || in_array( sfp_page_config_home_merk(), array( 'dps', 'dga', 'dst' ), true ) ) {
        wp_enqueue_script( 'sfp-home-whatsapp', sfp_page_config_asset_url( 'home-whatsapp.js' ), array(), SFP_PAGE_CONFIG_VERSION, true );
    }
}

add_action( 'wp_footer', 'sfp_page_config_whatsapp_button', 30 );

/**
 * Render the WhatsApp floating button when enabled for the current page.
 */
function sfp_page_config_whatsapp_button() {

    if ( ! sfp_page_config_whatsapp_op_pagina() ) {
        return;
    }

    // Nummer uit de instellingen, anders het nummer van het netwerk. Het
    // eerste bericht volgt de taal van de site (includes/teksten.php).
    $whatsapp_number  = sfp_page_config_get_setting( 'whatsapp_number', sfp_page_config_whatsapp_norm() );
    $whatsapp_message = sfp_page_config_tekst( 'whatsapp_bericht' );

    // Only digits in the phone number for the URL.
    $whatsapp_number = preg_replace( '/[^0-9]/', '', $whatsapp_number );

    $whatsapp_href = add_query_arg(
        array(
            'phone'      => $whatsapp_number,
            'text'       => $whatsapp_message,
            'type'       => 'phone_number',
            'app_absent' => '0',
        ),
        'https://api.whatsapp.com/send/'
    );

    ?>
<a href="<?php echo esc_url( $whatsapp_href ); ?>"
    class="whatsapp-float" id="waButton" target="_blank" rel="noopener noreferrer"
    aria-label="WhatsApp"
    <?php
    if ( 'sws' === sfp_page_config_functies_site() || ( function_exists( 'sfp_page_config_home_merk' ) && in_array( sfp_page_config_home_merk(), array( 'dps', 'cvd', 'dga', 'dst', 'slb' ), true ) ) ) {
        echo ' data-sfp-latepoint'; }
    ?>
    >
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" focusable="false">
        <path fill="#ffffff" d="M26.6 5.4C23.8 2.6 20 1 16 1 7.7 1 1 7.7 1 16c0 2.6.7 5.2 2 7.5L1 31l7.7-2c2.2 1.2 4.7 1.9 7.3 1.9 8.3 0 15-6.7 15-15 0-4-1.6-7.8-4.4-10.5zM16 28.4c-2.3 0-4.6-.6-6.6-1.8l-.5-.3-4.6 1.2 1.2-4.5-.3-.5C4 20.4 3.3 18.2 3.3 16c0-7 5.7-12.7 12.7-12.7 3.4 0 6.6 1.3 9 3.7 2.4 2.4 3.7 5.6 3.7 9C28.7 22.7 23 28.4 16 28.4zm7-9.5c-.4-.2-2.3-1.1-2.6-1.2-.3-.1-.6-.2-.9.2-.3.4-1 1.2-1.3 1.5-.2.2-.5.3-.8.1-.4-.2-1.7-.6-3.2-2-1.2-1.1-2-2.4-2.2-2.8-.2-.4 0-.6.2-.8.2-.2.4-.4.6-.7.2-.2.2-.4.3-.6.1-.2 0-.5 0-.7-.1-.2-.9-2.1-1.2-2.9-.3-.8-.6-.7-.9-.7h-.7c-.2 0-.6.1-1 .5s-1.3 1.3-1.3 3.2 1.3 3.7 1.5 3.9c.2.2 2.6 3.9 6.2 5.5.9.4 1.5.6 2.1.8.9.3 1.7.2 2.3.1.7-.1 2.3-.9 2.6-1.8.3-.9.3-1.7.2-1.8 0-.2-.3-.3-.7-.5z"/>
    </svg>
</a>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var waButton = document.getElementById('waButton');
    if (!waButton) return;

    // LatePoint changes the class of its wrapper on load and replaces the steps inside it.
    var latepoint = waButton.hasAttribute('data-sfp-latepoint');
    var forms = document.querySelectorAll(latepoint
        ? '.srfm-form-container, .sfp-lp-laat, .latepoint-book-form-wrapper'
        : '.srfm-form-container');

    /* Scroll: show after 200px */
    window.addEventListener('scroll', function () {
        if (window.scrollY > 200) {
            waButton.classList.add('is-active');
        } else {
            waButton.classList.remove('is-active');
        }
    }, { passive: true });

    /* SwS observes from the first visible edge. Keep the existing threshold elsewhere. */
    if (forms.length > 0) {
        var visibleForms = new Set();
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    visibleForms.add(entry.target);
                } else {
                    visibleForms.delete(entry.target);
                }
            });
            if (visibleForms.size > 0) {
                waButton.classList.add('is-hidden-by-form');
            } else {
                waButton.classList.remove('is-hidden-by-form');
            }
        }, { threshold: latepoint ? 0 : 0.05 });

        forms.forEach(function (form) { observer.observe(form); });
    }
});
</script>
    <?php
}
