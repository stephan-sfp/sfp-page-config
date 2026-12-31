<?php
/**
 * Infographics in het footermenu (sinds 3.91.1). Met de stubs van
 * tests/infographic.php; geen WordPress.
 *
 * Gebruik: php tests/infographic-menu.php
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

require __DIR__ . '/hulp/infographic-stubs.php';
$root = dirname( __DIR__ );
require $root . '/includes/teksten.php';
require $root . '/includes/infographic.php';
require $root . '/includes/infographic-menu.php';

$ok   = 0;
$fout = 0;

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $v   Te toetsen voorwaarde.
 * @param string $wat Omschrijving van de controle.
 */
function mn_check( $v, $wat ) {
    global $ok, $fout;
    if ( $v ) {
        ++$ok;
    } else {
        ++$fout;
        echo "FOUT: $wat\n";
    }
}

// Stubs die alleen deze test nodig heeft.
$GLOBALS['mn'] = array(
    'gepubliceerd' => array( 'nl' => 2 ),
    'pagina'       => '',
);
if ( ! function_exists( 'get_posts' ) ) {
    /**
     * Bootst de selectie van berichten na.
     *
     * @param array $args Selectiecriteria.
     */
    function get_posts( $args ) {
        $taal = 'nl';
        if ( ! empty( $args['meta_query'] ) ) {
            $json = wp_json_encode( $args['meta_query'] );
            foreach ( array( 'nl', 'en', 'pt' ) as $t ) {
                if ( false !== strpos( $json, '"' . $t . '"' ) ) {
                    $taal = $t;
                }
            }
        }
        $n = isset( $GLOBALS['mn']['gepubliceerd'][ $taal ] ) ? $GLOBALS['mn']['gepubliceerd'][ $taal ] : 0;
        return array_slice( array_fill( 0, $n, (object) array( 'ID' => 1 ) ), 0, max( 1, (int) $args['posts_per_page'] ) );
    }
}
if ( ! function_exists( 'wp_json_encode' ) ) {
    /**
     * Codeert de testgegevens als JSON.
     *
     * @param mixed $v Te coderen waarde.
     */
    function wp_json_encode( $v ) {
        return json_encode( $v );
    }
}
if ( ! function_exists( 'is_post_type_archive' ) ) {
    /**
     * Bootst de controle op een berichttypearchief na.
     *
     * @param mixed $t Berichttype.
     */
    function is_post_type_archive( $t = '' ) {
        return 'archief' === $GLOBALS['mn']['pagina'];
    }
}
if ( ! function_exists( 'is_singular' ) ) {
    /**
     * Geeft aan of de proef een enkel bericht betreft.
     *
     * @param mixed $t Berichttype.
     */
    function is_singular( $t = '' ) {
        return 'pagina' === $GLOBALS['mn']['pagina'];
    }
}
if ( ! function_exists( 'wp_parse_url' ) ) {
    /**
     * Vervangt het ontleden van een URL.
     *
     * @param string $url  Webadres.
     * @param int    $deel Gevraagd URL-onderdeel.
     */
    function wp_parse_url( $url, $deel = -1 ) {
        return parse_url( $url, $deel );
    }
}
$GLOBALS['ig_test']['aan']                      = true;
$GLOBALS['ig_test']['home']                     = 'https://degespreksacademie.nl';
$GLOBALS['ig_test']['opties']['page_for_posts'] = 23152;
$GLOBALS['ig_test']['posts'][23152]             = (object) array(
    'ID'        => 23152,
    'post_type' => 'page',
    'post_name' => 'blog',
);

/**
 * Maakt een menu-item voor de proef.
 *
 * @param int    $id         ID van het testobject.
 * @param string $titel      Titel voor de proef.
 * @param string $url        Webadres.
 * @param string $objecttype Type van het gekoppelde object.
 * @param int    $object_id  ID van het gekoppelde object.
 * @param int    $ouder      ID van het bovenliggende menu-item.
 */
function mn_item( $id, $titel, $url, $objecttype = 'page', $object_id = 0, $ouder = 0 ) {
    return (object) array(
        'ID'               => $id,
        'db_id'            => $id,
        'title'            => $titel,
        'url'              => $url,
        'object'           => $objecttype,
        'object_id'        => $object_id,
        'type'             => 'page' === $objecttype ? 'post_type' : 'post_type_archive',
        'menu_item_parent' => $ouder,
        'menu_order'       => 0,
        'classes'          => array( 'menu-item' ),
    );
}

/** Stelt het menu van De Gespreksacademie voor de proef samen. */
function mn_dga() {
    return array(
        mn_item( 23167, 'Blog', 'https://degespreksacademie.nl/blog/', 'page', 23152 ),
        mn_item( 23907, 'Begrippen', 'https://degespreksacademie.nl/begrippen/', 'begrippen' ),
        mn_item( 29385, 'Tools', 'https://degespreksacademie.nl/tools/', 'tool' ),
        mn_item( 23168, 'Over', 'https://degespreksacademie.nl/over/', 'page', 2 ),
        mn_item( 23169, 'Contact', 'https://degespreksacademie.nl/contact/', 'page', 3 ),
    );
}

/**
 * Verzamelt de titels van de menu-items.
 *
 * @param array $items Te verwerken items.
 */
function mn_titels( $items ) {
    return implode(
        ' · ',
        array_map(
            function ( $i ) {
                return $i->title;
            },
            $items
        )
    );
}
$footer = (object) array( 'theme_location' => 'footer_menu' );

// DGA: archief met twee infographics.
$uit = sfp_page_config_infographic_menu( mn_dga(), $footer );
mn_check( 'Blog · Infographics · Begrippen · Tools · Over · Contact' === mn_titels( $uit ), 'DGA: Infographics direct na Blog, de rest ongewijzigd' );
mn_check( 'https://degespreksacademie.nl/infographics/' === $uit[1]->url, 'DGA: link naar het eigen archief' );
mn_check(
    array( 1, 2, 3, 4, 5, 6 ) === array_map(
        function ( $i ) {
            return $i->menu_order;
        },
        $uit
    ),
    'DGA: volgorde doorgenummerd'
);
mn_check( 0 === $uit[1]->menu_item_parent && in_array( 'menu-item-object-infographic', $uit[1]->classes, true ), 'DGA: zelfde niveau als Blog, eigen klasse' );
mn_check( 23167 === $uit[0]->ID && 23169 === $uit[5]->ID, 'DGA: bestaande items houden hun nummer' );

// Andere menu's blijven ongemoeid.
mn_check( 5 === count( sfp_page_config_infographic_menu( mn_dga(), (object) array( 'theme_location' => 'primary' ) ) ), 'hoofdmenu ongemoeid' );
mn_check( 5 === count( sfp_page_config_infographic_menu( mn_dga(), (object) array( 'theme_location' => '' ) ) ), 'menu zonder locatie ongemoeid' );

// Geen dode links.
$GLOBALS['ig_test']['aan'] = false;
mn_check( 5 === count( sfp_page_config_infographic_menu( mn_dga(), $footer ) ), 'onderdeel uit: geen link (archief bestaat niet)' );
$GLOBALS['ig_test']['aan']     = true;
$GLOBALS['mn']['gepubliceerd'] = array(
    'nl' => 0,
    'en' => 3,
);
// Tel opnieuw: de stand wordt per verzoek bewaard, dus een nieuw verzoek nabootsen via een andere taal.
$GLOBALS['ig_test']['opties']['sfp_page_config_taal_test'] = 'nl';
mn_check( false === sfp_page_config_infographic_menu_gevuld( 'pt' ), 'geen infographic in de taal: niet gevuld' );

// Geen dubbele link.
$met = mn_dga();
array_splice( $met, 3, 0, array( mn_item( 99, 'Infographics', 'https://degespreksacademie.nl/infographics/', 'custom' ) ) );
mn_check( 6 === count( sfp_page_config_infographic_menu( $met, $footer ) ), 'staat het archief al in het menu: geen tweede link' );
$met   = mn_dga();
$met[] = mn_item( 98, 'Alle infographics', '/infographics', 'custom' );
mn_check( 6 === count( sfp_page_config_infographic_menu( $met, $footer ) ), 'ook een relatief adres zonder slash telt als dezelfde link' );

// Geen Blog in het menu (SLB): niets toevoegen.
$slb                        = array(
    mn_item( 1, 'Stephan', '#', 'custom' ),
    mn_item( 2, 'About', 'https://stephanborggreve.com/about/', 'page', 5 ),
    mn_item( 3, 'Contact', 'https://stephanborggreve.com/contact/', 'page', 6 ),
);
$GLOBALS['ig_test']['home'] = 'https://stephanborggreve.com';
$GLOBALS['ig_test']['opties']['page_for_posts'] = 0;
mn_check( 3 === count( sfp_page_config_infographic_menu( $slb, $footer ) ), 'zonder Blog in het footermenu: niets toegevoegd' );

// Blog als kind van een kop (SwS): Infographics onder dezelfde kop.
$GLOBALS['ig_test']['home'] = 'https://speakwithsteve.com';
$sws                        = array(
    mn_item( 10, 'Explore', '#', 'custom' ),
    mn_item( 11, 'Blog', 'https://speakwithsteve.com/blog/', 'page', 40, 10 ),
    mn_item( 12, 'Begrippen', 'https://speakwithsteve.com/glossary/', 'begrippen', 0, 10 ),
);
$lijst_bron                 = sfp_page_config_infographic_menu_plek( $sws, 'https://speakwithsteve.com/infographics/' );
mn_check( 1 === $lijst_bron, 'SwS: Blog gevonden op het adres /blog/' );
$kloon = sfp_page_config_infographic_menu_item( $sws[1], 'https://speakwithsteve.com/infographics/', 'en' );
mn_check( 10 === $kloon->menu_item_parent && 'Infographics' === $kloon->title, 'SwS: onder dezelfde kop als Blog, Engelse tekst' );
mn_check( 'Infográficos' === sfp_page_config_infographic_menu_item( $sws[1], 'x', 'pt' )->title, 'FL: Portugese tekst' );
mn_check( '' === sfp_page_config_infographic_menu_pad( 'https://ander.nl/infographics/' ) && '' === sfp_page_config_infographic_menu_pad( '#' ), 'ander domein of anker telt niet mee' );

// Actief item op het archief: Infographics, niet Blog.
$GLOBALS['ig_test']['home']                     = 'https://degespreksacademie.nl';
$GLOBALS['ig_test']['opties']['page_for_posts'] = 23152;
$GLOBALS['mn']['gepubliceerd']                  = array( 'nl' => 2 );
$GLOBALS['mn']['pagina']                        = 'archief';
$dga               = mn_dga();
$dga[0]->classes[] = 'current_page_parent';
$uit               = sfp_page_config_infographic_menu( $dga, $footer );
mn_check( in_array( 'current-menu-item', $uit[1]->classes, true ) && ! in_array( 'current_page_parent', $uit[0]->classes, true ), 'op het archief is Infographics actief en Blog niet' );

echo "infographic-menu: $ok goed, $fout fout\n";
exit( $fout ? 1 : 0 );
