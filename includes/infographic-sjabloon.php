<?php
/**
 * SFP Page Config - Sjabloon voor het archief en de pagina van een infographic
 *
 * Geladen via template_include (includes/infographic.php). Header, navigatie
 * en footer zijn die van het thema; de inhoud bouwt
 * includes/infographic-weergave.php.
 *
 * @package SFP_Page_Config
 * @since   3.89.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>
<div id="primary" class="content-area primary sfp-ig-primary">
    <main id="main" class="site-main">
        <?php
        if ( 'archief' === sfp_page_config_infographic_weergave() ) {
            $sfp_ig_taal  = sfp_page_config_infographic_archief_taal();
            $sfp_ig_items = array();
            while ( have_posts() ) {
                the_post();
                $sfp_ig_items[] = sfp_page_config_infographic_gegevens( get_post() );
            }
            echo sfp_page_config_infographic_render_archief( $sfp_ig_items, $sfp_ig_taal ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- opgebouwd en ontsnapt in includes/infographic-weergave.php.
        } else {
            while ( have_posts() ) {
                the_post();
                echo sfp_page_config_infographic_render_pagina( sfp_page_config_infographic_gegevens( get_post() ), function_exists( 'sfp_page_config_infographic_download_uitkomst' ) ? sfp_page_config_infographic_download_uitkomst() : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- opgebouwd en ontsnapt in includes/infographic-weergave.php.
            }
        }
        ?>
    </main>
</div>
<?php
get_footer();
