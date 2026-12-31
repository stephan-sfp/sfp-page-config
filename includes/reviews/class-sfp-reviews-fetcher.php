<?php
/**
 * Reviews ophalen bij Google, een dag bewaard.
 *
 * Overgenomen uit SFP Google Reviews 2.1.9. De naam van de class, de
 * constructor, get() en de naam van de transient zijn een afspraak: het
 * snippet "LatePoint: boekkaart in merkrollen" en de code [sfp_reviews]
 * lezen ze.
 *
 * Anders dan in 2.1.9: de taal waarin Google de reviews teruggeeft volgt de
 * taal van de site (was altijd Nederlands).
 *
 * @package SFP_Page_Config
 * @since   3.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Haal reviews en scores van Google op.
 */
class SFP_Reviews_Fetcher {

    /**
     * Toegang tot de Places API.
     *
     * @var string
     */
    private string $api_key;

    /**
     * Bewaartijd van de reviews in seconden.
     *
     * @var int
     */
    private int $ttl;

    /**
     * Stel de toegang en bewaartijd in.
     *
     * @param string $api_key API-sleutel.
     * @param int    $ttl Bewaartijd in seconden.
     */
    public function __construct( string $api_key, int $ttl = DAY_IN_SECONDS ) {
        $this->api_key = $api_key;
        $this->ttl     = $ttl;
    }

    /**
     * Haal reviews en het cijfer op voor een Place ID, bewaard in een transient.
     * Met $vers (3.22.0, de dagelijkse taak) zonder de bewaarde gegevens te
     * lezen; mislukt het, dan blijven de bewaarde gegevens staan.
     *
     * @param string $place_id Google Place ID.
     * @param bool   $vers Haal de gegevens opnieuw op.
     * @return array{reviews: array, meta: array}|WP_Error
     */
    public function get( string $place_id, bool $vers = false ): array|WP_Error {
        $cache_key = 'sfp_reviews_' . md5( $place_id );
        $cached    = $vers ? false : get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }
        // Sinds 3.41.2: een update van de plugin leegt de objectcache en
        // daarmee de transient. Dan eerst de bewaarde kopie, zonder te wachten op Google.
        if ( ! $vers && function_exists( 'sfp_page_config_reviews_gegevens' ) ) {
            $kopie = sfp_page_config_reviews_gegevens( $place_id );
            if ( is_array( $kopie ) ) {
                return $kopie;
            }
        }

        // Na een mislukte aanvraag tien minuten niet opnieuw proberen: anders
        // wacht elke pagina met reviews op een antwoord dat niet komt.
        $fout = $vers ? '' : get_transient( $cache_key . '_fout' );
        if ( is_string( $fout ) && '' !== $fout ) {
            return new WP_Error( 'sfp_reviews_geen_gegevens', $fout );
        }

        $talen = array(
            'nl' => 'nl',
            'en' => 'en',
            'pt' => 'pt-BR',
        );
        $taal  = function_exists( 'sfp_page_config_taal' ) ? sfp_page_config_taal() : 'nl';

        $url = add_query_arg(
            array(
                'place_id' => rawurlencode( $place_id ),
                'fields'   => 'name,rating,user_ratings_total,reviews',
                'key'      => $this->api_key,
                'language' => isset( $talen[ $taal ] ) ? $talen[ $taal ] : 'en',
            ),
            'https://maps.googleapis.com/maps/api/place/details/json'
        );

        $response = wp_remote_get( $url, array( 'timeout' => 10 ) );

        if ( is_wp_error( $response ) ) {
            set_transient( $cache_key . '_fout', $response->get_error_message(), 10 * MINUTE_IN_SECONDS );
            return $response;
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $result = is_array( $body ) && isset( $body['result'] ) && is_array( $body['result'] ) ? $body['result'] : array();

        // Een antwoord zonder gegevens (verkeerde sleutel, storing bij Google)
        // wordt niet een dag bewaard: de volgende aanvraag probeert het opnieuw.
        if ( ! $result ) {
            $status  = is_array( $body ) && isset( $body['status'] ) ? (string) $body['status'] : 'geen antwoord';
            $melding = 'Google gaf geen gegevens terug (' . $status . ').';
            set_transient( $cache_key . '_fout', $melding, 10 * MINUTE_IN_SECONDS );
            return new WP_Error( 'sfp_reviews_geen_gegevens', $melding );
        }

        $meta = array(
            'rating' => (float) ( $result['rating'] ?? 0 ),
            'total'  => (int) ( $result['user_ratings_total'] ?? 0 ),
        );

        $reviews = array();
        foreach ( $result['reviews'] ?? array() as $r ) {
            $reviews[] = array(
                'author' => $r['author_name'] ?? '',
                'photo'  => function_exists( 'sfp_page_config_reviews_foto' ) ? sfp_page_config_reviews_foto( $r['profile_photo_url'] ?? '' ) : ( $r['profile_photo_url'] ?? '' ),
                'rating' => (int) ( $r['rating'] ?? 0 ),
                'text'   => $r['text'] ?? '',
                'time'   => $r['relative_time_description'] ?? '',
                // Sinds 3.38.0: het moment van de review, voor maand en jaar bij de bron.
                'stamp'  => (int) ( $r['time'] ?? 0 ),
            );
        }

        $data = array(
            'reviews' => $reviews,
            'meta'    => $meta,
        );
        // Vers opgehaald door de dagelijkse taak (3.22.0): een dag langer
        // bewaren dan het interval, zodat een pagina nooit zelf hoeft te wachten.
        set_transient( $cache_key, $data, $vers ? $this->ttl + DAY_IN_SECONDS : $this->ttl );
        delete_transient( $cache_key . '_fout' );
        // Sinds 3.41.2: ook een vaste kopie in de database (niet automatisch
        // geladen), die een geleegde objectcache overleeft.
        update_option(
            'sfp_reviews_laatste',
            array(
                'place' => md5( $place_id ),
                'data'  => $data,
            ),
            false
        );

        return $data;
    }

    /**
     * Verwijder de bewaarde gegevens van een Place ID.
     *
     * @param string $place_id Google Place ID.
     */
    public function flush( string $place_id ): void {
        delete_transient( 'sfp_reviews_' . md5( $place_id ) );
        delete_transient( 'sfp_reviews_' . md5( $place_id ) . '_fout' );
        delete_option( 'sfp_reviews_laatste' );
    }
}
