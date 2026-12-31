<?php
/**
 * Lokale contracttest voor de vier Astra-menuweergaven op SwS 377.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );

// Alleen de WordPress-functies die deze losse CLI-test nodig heeft.

/**
 * Vervangt de registratie van een WordPress-filter.
 *
 * @param string   $hook          Naam van de hook.
 * @param callable $callback      Geregistreerde callback.
 * @param int      $priority      Prioriteit van de callback.
 * @param int      $accepted_args Aantal doorgegeven argumenten.
 * @throws RuntimeException Als de hook met verkeerde argumenten wordt geregistreerd.
 */
function add_filter( $hook, $callback, $priority, $accepted_args ) {
    if ( 2 !== $accepted_args ) {
        throw new RuntimeException( 'De menuweergave vereist twee argumenten.' );
    }
    $GLOBALS['sfp_menu_filters'][ $hook ] = $callback;
}

/**
 * Bouwt een URL voor de testsite.
 *
 * @param string $path Pad.
 */
function home_url( $path = '' ) {
    return 'https://speakwithsteve.com' . $path;
}

/**
 * Vervangt het verwijderen van HTML-tags.
 *
 * @param string $text Te verwerken inhoud.
 */
function wp_strip_all_tags( $text ) {
    return strip_tags( $text );
}

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $text Te verwerken tekst.
 */
function esc_html( $text ) {
    return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

/** Geeft aan of de testpagina bij Speak with Steve hoort. */
function sfp_page_config_sws_pagina() {
    return $GLOBALS['sfp_menu_pagina'];
}

/**
 * Geeft de tekst voor de opgegeven sleutel.
 *
 * @param string $sleutel Op te vragen sleutel.
 */
function sfp_page_config_tekst( $sleutel ) {
    return array(
        'sws_menu_coaching' => 'Coaching',
        'sws_menu_boek'     => 'The book',
        'sws_menu_over'     => 'About Stephan',
        'sws_menu_faq'      => 'FAQ',
    )[ $sleutel ];
}

/**
 * Registreer de gevraagde attribuutwijzigingen op de bekende testlinks.
 * De verwerking van HTML zelf gebeurt in de WordPress-proef.
 */
class WP_HTML_Tag_Processor {
    /**
     * Attributen van de proefelementen.
     *
     * @var array
     */
    public static $attributen = array();
    /**
     * Adressen uit de testinhoud.
     *
     * @var array
     */
    private $urls = array();
    /**
     * Huidig adres.
     *
     * @var string
     */
    private $url;

    /**
     * Initialiseert het testobject.
     *
     * @param string $html Te verwerken inhoud.
     */
    public function __construct( $html ) {
        preg_match_all( '/href="([^"]+)"/', $html, $matches );
        $this->urls       = $matches[1];
        self::$attributen = array();
    }

    /**
     * Selecteert de volgende passende HTML-tag.
     *
     * @param string $tag Naam van de tag.
     */
    public function next_tag( $tag ) {
        $this->url = array_shift( $this->urls );
        return 'a' === $tag && null !== $this->url;
    }

    /**
     * Leest een attribuut van de geselecteerde tag.
     *
     * @param string $attribute Naam van het attribuut.
     */
    public function get_attribute( $attribute ) {
        return 'href' === $attribute ? $this->url : null;
    }

    /**
     * Past een attribuut van de geselecteerde tag aan.
     *
     * @param string $attribute Naam van het attribuut.
     * @param mixed  $value     Te verwerken waarde.
     */
    public function set_attribute( $attribute, $value ) {
        self::$attributen[ $this->url ][ $attribute ] = $value;
    }

    /** Geeft de aangepaste HTML terug. */
    public function get_updated_html() {
        return 'verwerkt';
    }
}

require dirname( __DIR__ ) . '/includes/sws-menu.php';

/**
 * Vergelijk de geregistreerde callbacks met de lokale menustructuur.
 */
function sfp_test_sws_menu() {
    $aantal = 0;
    $check  = static function ( $goed, $melding ) use ( &$aantal ) {
        if ( ! $goed ) {
            throw new RuntimeException( $melding );
        }
        ++$aantal;
    };
    $item   = static function ( $id, $url, $naam, $klassen = array() ) {
        return (object) array(
            'ID'               => $id,
            'db_id'            => $id,
            'menu_item_parent' => '0',
            'url'              => $url,
            'title'            => $naam,
            'classes'          => $klassen,
        );
    };

    $menu  = $GLOBALS['sfp_menu_filters']['wp_nav_menu_objects'];
    $namen = $GLOBALS['sfp_menu_filters']['wp_nav_menu_items'];
    $coach = home_url( '/presentation-coaching/' );
    $boek  = home_url( '/faster-method/' );
    $bel   = home_url( '/#discovery-call' );
    $ids   = array();
    $menus = array(
        array( 'primary', 'ast-hf-menu-1' ),
        array( 'mobile_menu', 'ast-hf-mobile-menu' ),
        array( 'primary', 'ast-hf-menu-1-sticky' ),
        array( 'mobile_menu', 'ast-hf-mobile-menu' ),
    );

    $GLOBALS['sfp_menu_pagina'] = 'home';
    foreach ( $menus as list( $locatie, $id ) ) {
        $mobiel = 'mobile_menu' === $locatie;
        $args   = (object) array(
            'theme_location' => $locatie,
            'menu_id'        => $id,
        );
        $bron   = array(
            $item( $mobiel ? 491 : 485, $coach, 'Presentation coaching' ),
            $item( $mobiel ? 492 : 646, $boek, 'The FASTER Method' ),
        );
        $urls   = array( $coach, '#about', $boek, '#faq' );
        $labels = array( 'Coaching', 'About Stephan', 'The book', 'FAQ' );
        if ( $mobiel ) {
            $bron[]   = $item( 527, $bel, 'Book a free call', array( 'sws-menu-knop' ) );
            $urls[]   = $bel;
            $labels[] = 'Book a free call';
        }

        $voor      = array_map(
            static function ( $bestaand ) {
                return clone $bestaand;
            },
            $bron
        );
        $uit       = $menu( $bron, $args );
        $kenmerken = static function ( $menu_item ) {
            return array( get_class( $menu_item ), get_object_vars( $menu_item ) );
        };
        $check( array_map( $kenmerken, $voor ) === array_map( $kenmerken, $bron ), $id . ' veranderde het bronmenu.' );
        $check( array_column( $uit, 'url' ) === $urls, $id . ' bestemmingen of volgorde.' );
        $check( array_column( $uit, 'title' ) === $labels, $id . ' linkteksten.' );
        $check( $uit === $menu( $uit, $args ), $id . ' herhaalde verwerking.' );
        foreach ( array( 1, 3 ) as $positie ) {
            $link = $uit[ $positie ];
            $check( in_array( 'sws-sectielink', $link->classes, true ), $id . ' mist de sectieklasse.' );
            $check( $link->ID < 0 && ! isset( $ids[ $link->ID ] ), $id . ' dubbel nummer.' );
            $ids[ $link->ID ] = true;
        }
        if ( $mobiel ) {
            $check( $bron[2]->classes === $uit[4]->classes, 'Klasse van de boekingsknop.' );
        }

        $html = '<a href="' . implode( '"></a><a href="', $urls ) . '"></a>';
        $check( 'verwerkt' === $namen( $html, $args ), $id . ' attribuutfilter.' );
        $verwacht = array(
            $coach => array( 'aria-label' => 'Coaching • Presentation coaching' ),
            $boek  => array( 'aria-label' => 'The book • The FASTER Method' ),
        );
        $check( WP_HTML_Tag_Processor::$attributen === $verwacht, $id . ' toegankelijke namen.' );
    }

    $args  = (object) array(
        'theme_location' => 'primary',
        'menu_id'        => 'ast-hf-menu-1',
    );
    $extra = array( $bron[0], $item( 8, home_url( '/#about' ), 'About' ), $bron[1], $item( 9, '#faq', 'FAQ' ) );
    $check( 4 === count( $menu( $extra, clone $args ) ), 'Handmatige sectielinks dubbel.' );
    $check( array( $bron[0] ) === $menu( array( $bron[0] ), clone $args ), 'Onvolledig menu.' );
    $bron[1]->menu_item_parent = '485';
    $check( $bron === $menu( $bron, clone $args ), 'Submenu.' );
    $bron[1]->menu_item_parent = '0';
    foreach ( array( 'footer_menu', 'primary', 'mobile_menu', 'secondary_menu' ) as $locatie ) {
        $anders                 = clone $args;
        $anders->theme_location = $locatie;
        $anders->menu_id        = 'primary' === $locatie ? 'ast-hf-menu-2' : 'ast-hf-menu-1';
        $check( $bron === $menu( $bron, $anders ), 'Ander menu geraakt.' );
    }
    foreach ( array( 'compare', '' ) as $pagina ) {
        $GLOBALS['sfp_menu_pagina'] = $pagina;
        $check( $bron === $menu( $bron, $args ), 'Andere pagina geraakt.' );
        $check( $html === $namen( $html, $args ), 'Andere links geraakt.' );
    }
    return $aantal;
}

printf( "OK: %d controles\n", sfp_test_sws_menu() );
