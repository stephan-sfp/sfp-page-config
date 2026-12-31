<?php
/**
 * Registreer de bestaande REST-route van de pluginupdater.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'sfp_page_config_updater_rest' );

/**
 * REST: leeg de cache van de updater en laat WordPress opnieuw kijken.
 *
 *   POST /sfp/v1/updater/ververs
 *
 * Geeft terug welke versie draait, welke versie de updater aanbiedt en op
 * welk kanaal de site staat. Installeert niets.
 */
function sfp_page_config_updater_rest() {
    register_rest_route(
        'sfp/v1',
        '/updater/ververs',
        array(
            'methods'             => 'POST',
            'permission_callback' => function () {
                return current_user_can( 'update_plugins' );
            },
            'callback'            => function () {
                SFP_Page_Config_Updater::wis_cache();
                delete_site_transient( 'update_plugins' );
                if ( ! function_exists( 'wp_update_plugins' ) ) {
                    require_once ABSPATH . 'wp-includes/update.php';
                }
                wp_update_plugins();
                $updates = get_site_transient( 'update_plugins' );
                $slug    = plugin_basename( SFP_PAGE_CONFIG_FILE );
                $aanbod  = is_object( $updates ) && isset( $updates->response[ $slug ] ) ? $updates->response[ $slug ] : null;
                return rest_ensure_response(
                    array(
                        'kanaal'        => '' === SFP_Page_Config_Updater::kanaal() ? 'gewoon' : 'proef',
                        'geinstalleerd' => SFP_PAGE_CONFIG_VERSION,
                        'aangeboden'    => $aanbod ? $aanbod->new_version : '',
                        'pakket'        => $aanbod ? $aanbod->package : '',
                    )
                );
            },
        )
    );
}
