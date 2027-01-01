<?php
/**
 * Tussenkoppen bij de herkenbare situaties op de dienstenpagina’s.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'render_block_sfp/uitklap', 'sfp_page_config_dienst_situaties', 10, 2 );

/**
 * Geef de titel van elke situatie een core/heading. De oorspronkelijke
 * samenvatting blijft bruikbaar als uitklapper op een smal scherm.
 *
 * @param string $html Uitvoer van het blok.
 * @param array  $blok Gelezen blok.
 * @return string
 */
function sfp_page_config_dienst_situaties( $html, $blok ) {
    if ( ! sfp_page_config_dienst_type() || 'groot' !== ( $blok['attrs']['variant'] ?? 'groot' )
        || ! str_contains( $html, 'sfp-uitklap--groot' ) ) {
        return $html;
    }

    return preg_replace_callback(
        '~<summary>(.*?)</summary>~s',
        static function ( $regel ) {
            $titel = wp_kses( $regel[1], sfp_page_config_blok_titel_kses() );
            $kop   = '<h3 class="wp-block-heading">' . $titel . '</h3>';
            return '<summary>' . render_block(
                array(
                    'blockName'    => 'core/heading',
                    'attrs'        => array( 'level' => 3 ),
                    'innerBlocks'  => array(),
                    'innerHTML'    => $kop,
                    'innerContent' => array( $kop ),
                )
            ) . '</summary>';
        },
        $html
    ) ?? $html;
}
