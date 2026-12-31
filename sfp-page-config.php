<?php
/**
 * Plugin Name: SFP Page Config
 * Plugin URI:  https://schoolforprofessionals.com
 * Description: SFP Beheer: paginaconfiguratie, artikelopmaak, bouwstenen, tooltips, reviews, cursusdata, zelftest, incompanycalculator en de knop onderaan voor het School for Professionals netwerk.
 * Version:     3.98.7
 * Author:      School for Professionals
 * Author URI:  https://schoolforprofessionals.com
 * License:     GPL-2.0-or-later
 * Text Domain: sfp-page-config
 * Requires at least: 6.4
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
=========================================================================
 * Constants
 * ====================================================================== */

define( 'SFP_PAGE_CONFIG_VERSION', '3.98.7' );
define( 'SFP_PAGE_CONFIG_FILE', __FILE__ );
define( 'SFP_PAGE_CONFIG_DIR', plugin_dir_path( __FILE__ ) );
define( 'SFP_PAGE_CONFIG_URL', plugin_dir_url( __FILE__ ) );

/*
=========================================================================
 * Brand configuration per site
 *
 * Since v2.9.0 the plugin carries no brand values of its own. Every colour
 * and font is read from the Astra settings of the site it runs on, so a
 * change in the Customizer reaches the plugin without a release, and the
 * plugin cannot drift from the brand source.
 *
 * Source of truth for the brands themselves:
 * https://raw.githubusercontent.com/stephan-sfp/sfp-brand-source/main/branding.md
 *
 * Role mapping (brand role -> Astra setting):
 *   Links en knoppen -> button-bg-color
 *   Hover            -> button-bg-h-color
 *   Knoptekst        -> button-color
 *   Primair          -> heading-base-color, except SwS/FL: palette slot 0
 *   FL TOC text      -> palette slot 2 (secondary, approved exception)
 *   Tint 3           -> global palette slot 8 (same role on all 8 sites,
 *                       measured 2026-09-21; slots 0-6 are NOT uniform)
 *   Kopfont          -> headings-font-family / headings-font-weight
 *   Bodyfont         -> body-font-family
 *
 * Longread norm (vastgesteld 2026-09-21): the chapter bar carries the
 * button colour, the table of contents carries the primary colour.
 * FL uses its secondary colour for readable TOC text on a light background.
 * ====================================================================== */

/**
 * Read one Astra setting as a trimmed string.
 *
 * Uses astra_get_option() when the theme is loaded, so Astra's own
 * defaults apply. Falls back to the raw option for contexts where the
 * theme functions are not available (cron, CLI, a different theme).
 *
 * @param  string $key Astra option key.
 * @return string      Trimmed string/number, or '' for unsupported values.
 */
function sfp_page_config_astra_option( $key ) {
    if ( function_exists( 'astra_get_option' ) ) {
        $value = astra_get_option( $key );
    } else {
        $settings = get_option( 'astra-settings', array() );
        $value    = is_array( $settings ) && isset( $settings[ $key ] ) ? $settings[ $key ] : '';
    }
    return is_string( $value ) || is_numeric( $value ) ? trim( (string) $value ) : '';
}

/**
 * Validate a CSS colour value coming from Astra or the Instellingen tab.
 *
 * Accepts hex (3, 4, 6 or 8 digits), a single CSS custom property such as
 * var(--ast-global-color-1), rgb()/rgba()/hsl()/hsla() with numeric
 * arguments, and the keyword currentColor. Anything else returns '' so a
 * malformed value can never break out of the inline CSS.
 *
 * @param  string $value Raw colour value.
 * @return string        The value when valid, '' otherwise.
 */
function sfp_page_config_sanitize_css_color( $value ) {
    $value = trim( (string) $value );
    if ( '' === $value ) {
        return '';
    }
    if ( preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value ) ) {
        return $value;
    }
    if ( preg_match( '/^var\(\s*--[a-z0-9_-]+\s*\)$/i', $value ) ) {
        return $value;
    }
    if ( preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/deg]+\)$/i', $value ) ) {
        return $value;
    }
    if ( 0 === strcasecmp( $value, 'currentColor' ) ) {
        return 'currentColor';
    }
    return '';
}

/**
 * Validate a font-family value for use in raw inline CSS.
 *
 * wp_add_inline_style() outputs raw CSS, so esc_attr() is wrong here (it
 * turns quotes into entities). Strip everything that could leave the
 * value context instead. 'inherit' and '' fall through to the caller.
 *
 * @param  string $value Raw font-family value.
 * @return string        Safe value, or '' when empty or 'inherit'.
 */
function sfp_page_config_sanitize_font_family( $value ) {
    $value = trim( preg_replace( '/[^a-zA-Z0-9\s\'",\-]/', '', (string) $value ) );
    if ( '' === $value || 0 === strcasecmp( $value, 'inherit' ) ) {
        return '';
    }
    return $value;
}

/**
 * Return the first valid colour from a list of candidates.
 *
 * @param  string[] $candidates Colour values in order of preference.
 * @param  string   $fallback   Returned when no candidate is valid.
 * @return string
 */
function sfp_page_config_first_color( array $candidates, $fallback ) {
    foreach ( $candidates as $candidate ) {
        $clean = sfp_page_config_sanitize_css_color( $candidate );
        if ( '' !== $clean ) {
            return $clean;
        }
    }
    return $fallback;
}

/**
 * Mix a colour with transparency, for borders and muted text.
 *
 * The brand source: "Randen en lijnen komen uit de merkkleuren, of uit de
 * primaire kleur met transparantie." color-mix() accepts var() and hex.
 *
 * @param  string $color   A value that passed sfp_page_config_sanitize_css_color().
 * @param  int    $percent Share of the colour, 0-100.
 * @return string
 */
function sfp_page_config_color_alpha( $color, $percent ) {
    $percent = max( 0, min( 100, (int) $percent ) );
    return 'color-mix(in srgb, ' . $color . ' ' . $percent . '%, transparent)';
}

/**
 * Get the brand configuration for the current site.
 *
 * All values come from Astra. Since 3.0.0 there are no colour fields in the
 * plugin any more: the nine longread keys always follow Astra, and a value
 * left in sfp_settings from an older version is ignored.
 *
 * Not cached: astra_get_option() already reads a cached option.
 *
 * @return array{cta_bg: string, cta_hover: string, cta_text: string, font: string, weight: string, body_font: string, primary: string}
 */
function sfp_page_config_get_brand() {

    // Buttons. The fallback chain mirrors Astra's own: an empty button
    // colour means Astra uses the theme colour, then the link colour.
    $cta_bg    = sfp_page_config_first_color(
        array(
            sfp_page_config_astra_option( 'button-bg-color' ),
            sfp_page_config_astra_option( 'theme-color' ),
            sfp_page_config_astra_option( 'link-color' ),
        ),
        'currentColor'
    );
    $cta_hover = sfp_page_config_first_color(
        array(
            sfp_page_config_astra_option( 'button-bg-h-color' ),
            sfp_page_config_astra_option( 'link-h-color' ),
        ),
        $cta_bg
    );
    // Text links: Astra's link colour. The brand source gives DPS, DST and
    // FL a text link in the primary colour, the other brands in the button
    // colour; Astra already carries that per site.
    $link = sfp_page_config_first_color(
        array( sfp_page_config_astra_option( 'link-color' ) ),
        $cta_bg
    );
    // White is the network-wide "Wit" role, not a brand colour.
    $cta_text = sfp_page_config_first_color(
        array( sfp_page_config_astra_option( 'button-color' ) ),
        '#ffffff'
    );

    // Primary: Astra's heading colour carries the "Primair" role.
    //
    // Geen uitzondering per domein. Voert een site hier de verkeerde
    // kleur, dan staat de koppenkleur in Astra verkeerd en rendert die
    // site zijn eigen koppen ook fout: dat hoort daar gerepareerd te
    // worden, niet hier. Een paletpositie is geen alternatief, want die
    // draagt per site een andere rol en verschuift in de praktijk.
    $primary = sfp_page_config_first_color(
        array(
            sfp_page_config_astra_option( 'heading-base-color' ),
            sfp_page_config_astra_option( 'text-color' ),
        ),
        'currentColor'
    );

    // Fonts. Astra stores 'inherit' when a level follows its parent.
    $font = sfp_page_config_sanitize_font_family( sfp_page_config_astra_option( 'headings-font-family' ) );
    if ( '' === $font ) {
        $font = sfp_page_config_sanitize_font_family( sfp_page_config_astra_option( 'body-font-family' ) );
    }
    if ( '' === $font ) {
        $font = 'inherit';
    }

    $weight = sfp_page_config_astra_option( 'headings-font-weight' );
    if ( ! preg_match( '/^(?:[1-9]00|normal|bold|inherit)$/', $weight ) ) {
        $weight = 'inherit';
    }

    $body_font = sfp_page_config_sanitize_font_family( sfp_page_config_astra_option( 'body-font-family' ) );
    if ( '' === $body_font ) {
        $body_font = 'inherit';
    }

    $resolved = array(
        'cta_bg'            => $cta_bg,
        'cta_hover'         => $cta_hover,
        'cta_text'          => $cta_text,
        'link'              => $link,
        'font'              => $font,
        'weight'            => $weight,
        'body_font'         => $body_font,
        'primary'           => $primary,

        // Longread: bar = button colour, table of contents = primary,
        // and the active item = button colour so the reading position
        // stands out (besluit Stephan 25-09-2026).
        'lr_bar_bg'         => $cta_bg,
        'lr_bar_text'       => $cta_text,
        'lr_drawer_bg'      => 'var(--ast-global-color-8)',
        'lr_drawer_text'    => $primary,
        'lr_brand'          => $cta_bg,
        'lr_sidebar_text'   => $primary,
        'lr_sidebar_active' => $cta_bg,
        'lr_sidebar_muted'  => sfp_page_config_color_alpha( $primary, 30 ),
        'lr_sidebar_h3'     => sfp_page_config_color_alpha( $primary, 75 ),
    );

    return $resolved;
}

/*
=========================================================================
 * Supported post types
 * ====================================================================== */

/**
 * The post types that support page-config fields.
 *
 * @return string[]
 */
function sfp_page_config_post_types() {
    $types = array( 'page', 'post', 'begrippen' );
    // Tools alleen met het onderdeel Tools aan (3.8.0).
    if ( function_exists( 'sfp_page_config_onderdeel_aan' ) && sfp_page_config_onderdeel_aan( 'tools' ) ) {
        $types[] = 'tool';
    }
    return $types;
}

/*
=========================================================================
 * Shared utility function for Dutch date formatting
 *
 * Defined BEFORE includes so that modules (shortcodes, date-injector)
 * can call it safely during require_once.
 * ====================================================================== */

/**
 * Format a date string to Dutch.
 *
 * Supports two modes:
 *
 * 1. Keyword format:
 *    - 'short' → "di 15 apr"
 *    - 'long'  → "dinsdag 15 april 2026"
 *
 * 2. PHP date format string (e.g. 'l j F Y', 'j F', 'D j F Y'):
 *    Month names (F, M) and day names (l, D) are replaced with Dutch.
 *    All other PHP date tokens (j, d, n, m, Y, y, etc.) work as usual.
 *
 * Uses the site's timezone via wp_date() so dates rendered near
 * midnight don't drift on servers set to UTC.
 *
 * @param  string $date_string Date string in Y-m-d or other parseable format.
 * @param  string $format      'short', 'long', or a PHP date format string.
 * @return string              Formatted date or empty on failure.
 */
function sfp_page_config_format_date_nl( $date_string, $format = 'short' ) {

    $months_short = array(
        1 => 'jan',
        'feb',
        'mrt',
        'apr',
        'mei',
        'jun',
        'jul',
        'aug',
        'sep',
        'okt',
        'nov',
        'dec',
    );
    $months_long  = array(
        1 => 'januari',
        'februari',
        'maart',
        'april',
        'mei',
        'juni',
        'juli',
        'augustus',
        'september',
        'oktober',
        'november',
        'december',
    );
    $days_short   = array(
        'Monday'    => 'ma',
        'Tuesday'   => 'di',
        'Wednesday' => 'wo',
        'Thursday'  => 'do',
        'Friday'    => 'vr',
        'Saturday'  => 'za',
        'Sunday'    => 'zo',
    );
    $days_long    = array(
        'Monday'    => 'maandag',
        'Tuesday'   => 'dinsdag',
        'Wednesday' => 'woensdag',
        'Thursday'  => 'donderdag',
        'Friday'    => 'vrijdag',
        'Saturday'  => 'zaterdag',
        'Sunday'    => 'zondag',
    );

    $ts = strtotime( $date_string );
    if ( ! $ts ) {
        return '';
    }

    // Keyword shortcuts (used internally by date-injector, cron, dashboard).
    if ( 'long' === $format ) {
        $day_en  = wp_date( 'l', $ts );
        $month_n = (int) wp_date( 'n', $ts );
        return sprintf(
            '%s %s %s %s',
            $days_long[ $day_en ] ?? $day_en,
            wp_date( 'j', $ts ),
            $months_long[ $month_n ] ?? $month_n,
            wp_date( 'Y', $ts )
        );
    }
    if ( 'short' === $format ) {
        $day_en  = wp_date( 'l', $ts );
        $month_n = (int) wp_date( 'n', $ts );
        return sprintf(
            '%s %s %s',
            $days_short[ $day_en ] ?? $day_en,
            wp_date( 'j', $ts ),
            $months_short[ $month_n ] ?? $month_n
        );
    }

    // PHP date format string. Render via wp_date() to honour the site
    // timezone, then substitute English day/month names with Dutch.
    $formatted = wp_date( $format, $ts );
    if ( ! $formatted ) {
        return '';
    }

    // Replace full names first (to avoid matching inside them).
    $map = array();
    foreach ( $days_long as $en => $nl ) {
        $map[ $en ] = $nl;
    }
    // Full month names (January → januari, etc.). wp_date outputs English
    // when format uses F/M because the Dutch translation only kicks in if
    // the site locale is nl_NL. We handle both cases safely.
    $months_en_long = array(
        'January'   => 'januari',
        'February'  => 'februari',
        'March'     => 'maart',
        'April'     => 'april',
        'May'       => 'mei',
        'June'      => 'juni',
        'July'      => 'juli',
        'August'    => 'augustus',
        'September' => 'september',
        'October'   => 'oktober',
        'November'  => 'november',
        'December'  => 'december',
    );
    foreach ( $months_en_long as $en => $nl ) {
        $map[ $en ] = $nl;
    }

    // Short names after (D, M).
    foreach ( $days_short as $en => $nl ) {
        $map[ substr( $en, 0, 3 ) ] = $nl;
    }
    $months_en_short = array(
        'Jan' => 'jan',
        'Feb' => 'feb',
        'Mar' => 'mrt',
        'Apr' => 'apr',
        'May' => 'mei',
        'Jun' => 'jun',
        'Jul' => 'jul',
        'Aug' => 'aug',
        'Sep' => 'sep',
        'Oct' => 'okt',
        'Nov' => 'nov',
        'Dec' => 'dec',
    );
    foreach ( $months_en_short as $en => $nl ) {
        $map[ $en ] = $nl;
    }

    return strtr( $formatted, $map );
}

/*
=========================================================================
 * Time helpers for cursus lestijden
 *
 * Defined BEFORE includes so shortcodes.php and dashboard.php can call
 * them during require_once. Times are stored per startmoment in the
 * sfp_cursusdata JSON as 'start' and 'eind' keys (24h "HH:MM").
 * ====================================================================== */

/**
 * Sanitize a time string to a strict 24-hour "HH:MM" value.
 *
 * Accepts "9:00", "09.00", "09:00" and normalises to "09:00". Returns an
 * empty string for anything that is not a valid time, so a bad value never
 * ends up stored or rendered.
 *
 * @param  mixed $value Raw time input.
 * @return string       "HH:MM" or "" when invalid.
 */
function sfp_page_config_sanitize_time( $value ) {

    if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
        return '';
    }

    $value = trim( (string) $value );
    if ( '' === $value ) {
        return '';
    }

    // Allow a dot as separator ("09.00") next to the canonical colon.
    $value = str_replace( '.', ':', $value );

    if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $value, $m ) ) {
        return '';
    }

    $hours   = (int) $m[1];
    $minutes = (int) $m[2];

    if ( $hours > 23 || $minutes > 59 ) {
        return '';
    }

    return sprintf( '%02d:%02d', $hours, $minutes );
}

/*
=========================================================================
 * WP Rocket delay-JS exclusions
 *
 * dropdown.js must load before SureForms/Tom Select to populate options.
 * sticky-cta.js must load immediately to observe the hero section.
 * These scripts are small and timing-critical, so excluding them from
 * delay-JS has no measurable impact on page load performance.
 * ====================================================================== */

/*
=========================================================================
 * Include modules
 *
 * Each file is self-contained: it registers its own hooks on inclusion.
 * ====================================================================== */

$sfp_includes = array(
    'includes/instellingen.php',
    'includes/teksten.php',
    'includes/rest.php',
    'includes/upgrade.php',
    'includes/metabox.php',
    'includes/cursusdata.php',
    'includes/wachtlijst.php',
    'includes/banner.php',
    'includes/shortcodes.php',
    'includes/feiten-shortcodes.php',
    'includes/placeholder-guard.php',
    'includes/body-class.php',
    'includes/kopfont.php',
    'includes/fundament.php',
    'includes/paginabeheer.php',
    'includes/reviews-abilities.php',
    'includes/footer-groepen.php',
    'includes/longread.php',
    'includes/longread-nav.php',
    'includes/reading-time.php',
    'includes/cron.php',
    'includes/whatsapp.php',
    'includes/affiliate.php',
    'includes/hero-focal.php',
    'includes/date-injector.php',
    'includes/schema-fix.php',
    'includes/artikel-teksten.php',
    'includes/blokken-artikel.php',
    'includes/blokken-gegevens.php',
    'includes/blokken-bewijs.php',
    'includes/keuzehulp.php',
    'includes/blokken.php',
    'includes/sws-home.php',
    'includes/homepages.php',
    'includes/functies.php',
    'includes/functies-koppen.php',
    'includes/sws-menu.php',
    'includes/sws-formulier.php',
    'includes/bouwstenen-inhoud.php',
    'includes/deelbeeld.php',
    'includes/artikel.php',
    'includes/factcheck.php',
    'includes/voorbeeld.php',
    'includes/editor.php',
    'includes/wp-rocket.php',
    'includes/ajax-lean.php',
    'includes/vervolg.php',
    'includes/vormen.php',
    'includes/schema-vormen.php',
    'includes/begrip.php',
    'includes/tool.php',
    'includes/tool-weergave.php',
    'includes/tool-rest.php',
    'includes/tool-vorm.php',
    'includes/tool-artikel.php',
    'includes/thermometer.php',
    'includes/merkwaarden.php',
    'includes/formulierbewaking.php',
    'includes/kop-leestekens.php',
    'includes/footer-links.php',
    'includes/onderdeel-tooltips.php',
    'includes/onderdeel-reviews.php',
    'includes/latepoint-opmaak.php',
    'includes/formulierregel.php',
    'includes/beheer-paginas.php',
    'includes/zelftest.php',
    'includes/zelftest-opslag.php',
    'includes/zelftest-rest.php',
    'includes/zelftest-crm.php',
    'includes/zelftest-pdf.php',
    'includes/zelftest-link.php',
    'includes/zelftest-weergave.php',
    'includes/zelftest-pagina.php',
    'includes/zelftest-privacy.php',
    'includes/zelftest-cta.php',
    'includes/prijzen.php',
    'includes/calculator-norm.php',
    'includes/calculator.php',
    'includes/calculator-reken.php',
    'includes/calculator-opslag.php',
    'includes/calculator-rest.php',
    'includes/calculator-sureforms.php',
    'includes/calculator-crm.php',
    'includes/qr.php',
    'includes/calculator-blad.php',
    'includes/calculator-pdf.php',
    'includes/calculator-weergave.php',
    'includes/held-beeld.php',
    'includes/nlvorm.php',
    'includes/formulierportret.php',
    'includes/nlvorm-home.php',
    'includes/nlvorm-archief.php',
    'includes/incompany.php',
    'includes/infographic.php',
    'includes/infographic-weergave.php',
    'includes/infographic-download.php',
    'includes/infographic-menu.php',
    'includes/updater.php',
);

// Sinds 3.22.0 in drie lijsten. Een ontbrekend bestand is een kapotte
// release en geeft een fout, in plaats van stil overgeslagen te worden.
foreach ( $sfp_includes as $sfp_file ) {
    require_once SFP_PAGE_CONFIG_DIR . $sfp_file;
}

/**
 * Alleen in wp-admin en bij een REST-verzoek (en in WP-CLI): het beheer, de
 * autoload-analyzer, snippetbeheer en het zelftestbeheer. Op een gewone
 * pagina laden ze niet. Bij REST laden ze op rest_api_init met prioriteit 0,
 * vóór hun eigen routes (prioriteit 10).
 *
 * @return string[]
 */
function sfp_page_config_includes_beheer() {
    return array(
        'includes/autoloaded-options.php',
        'includes/beheer.php',
        'includes/onderhoud.php',
        'includes/snippets.php',
        'includes/zelftest-beheer.php',
    );
}

/**
 * Laad de beheerbestanden (één keer).
 */
function sfp_page_config_laad_beheer() {
    foreach ( sfp_page_config_includes_beheer() as $sfp_file ) {
        require_once SFP_PAGE_CONFIG_DIR . $sfp_file;
    }
}

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    sfp_page_config_laad_beheer();
} else {
    add_action( 'rest_api_init', 'sfp_page_config_laad_beheer', 0 );
}

/**
 * De toolmotor op de server (beschrijving, generator, rekentaal,
 * tekstanalyse, eerste scherm) laadt pas als een tool erom vraagt: een
 * toolpagina, het blok Tool, de REST-routes van de tools, de editor of het
 * beheer. Op andere pagina's niet.
 */
function sfp_page_config_tool_motor() {
    foreach ( array( 'includes/tool-beschrijving.php', 'includes/generator.php', 'includes/reken.php', 'includes/tekstanalyse.php', 'includes/tool-printkaarten.php', 'includes/tool-eerste-scherm.php' ) as $sfp_file ) {
        require_once SFP_PAGE_CONFIG_DIR . $sfp_file;
    }
}

/*
=========================================================================
 * GitHub auto-updater
 * ====================================================================== */

if ( class_exists( 'SFP_Page_Config_Updater' ) ) {
    new SFP_Page_Config_Updater( SFP_PAGE_CONFIG_FILE, SFP_PAGE_CONFIG_VERSION );
}

/*
=========================================================================
 * Settings link in plugin overview
 * ====================================================================== */

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sfp_page_config_action_links' );

/**
 * Add a link to SFP Beheer to the plugin row on the Plugins page.
 *
 * @param  string[] $links Existing action links.
 * @return string[]
 */
function sfp_page_config_action_links( $links ) {
    $settings_link = sprintf(
        '<a href="%s">SFP Beheer</a>',
        esc_url( admin_url( 'admin.php?page=sfp-page-config' ) )
    );
    array_unshift( $links, $settings_link );
    return $links;
}

/*
=========================================================================
 * Activation / Deactivation
 * ====================================================================== */

/**
 * Runs on plugin activation.
 */
function sfp_page_config_activate() {
    if ( function_exists( 'sfp_page_config_schedule_cron' ) ) {
        sfp_page_config_schedule_cron();
    }
}
register_activation_hook( __FILE__, 'sfp_page_config_activate' );

/**
 * Runs on plugin deactivation.
 */
function sfp_page_config_deactivate() {
    $timestamp = wp_next_scheduled( 'sfp_page_config_daily_check' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'sfp_page_config_daily_check' );
    }
    if ( function_exists( 'sfp_ajax_lean_remove' ) ) {
        sfp_ajax_lean_remove();
    }
    wp_clear_scheduled_hook( 'sfp_functies_ophalen' );
    wp_clear_scheduled_hook( 'sfp_zelftest_wachtrij' );
    wp_clear_scheduled_hook( 'sfp_zelftest_dagelijks' );
    wp_clear_scheduled_hook( 'sfp_calculator_wachtrij' );
    wp_clear_scheduled_hook( 'sfp_calculator_dagelijks' );
}
register_deactivation_hook( __FILE__, 'sfp_page_config_deactivate' );
