<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CBDAS_SL_Google_API {

    public function __construct() {
        add_action( 'wp_ajax_cbdas_sl_get_reviews', array( $this, 'ajax_get_reviews' ) );
        add_action( 'wp_ajax_nopriv_cbdas_sl_get_reviews', array( $this, 'ajax_get_reviews' ) );
    }

    public function get_server_api_key() {
        $key = get_option( 'cbdas_sl_google_server_key', '' );
        if ( empty( $key ) ) {
            $wpsl = get_option( 'wpsl_settings', array() );
            $key  = ! empty( $wpsl['api_server_key'] ) ? $wpsl['api_server_key'] : '';
        }
        return $key;
    }

    public function get_place_reviews( $place_id ) {
        if ( empty( $place_id ) ) return null;

        $transient_key = 'cbdas_sl_reviews_' . md5( $place_id );
        $cached = get_transient( $transient_key );
        if ( $cached !== false ) {
            return $cached;
        }

        $api_key = $this->get_server_api_key();
        if ( empty( $api_key ) ) return null;

        $url = add_query_arg( array(
            'place_id' => $place_id,
            'fields'   => 'reviews,rating,user_ratings_total,opening_hours',
            'key'      => $api_key,
        ), 'https://maps.googleapis.com/maps/api/place/details/json' );

        $response = wp_remote_get( $url, array( 'timeout' => 10 ) );

        if ( is_wp_error( $response ) ) return null;

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['result'] ) ) return null;

        $data = array(
            'rating'             => isset( $body['result']['rating'] ) ? (float) $body['result']['rating'] : 0,
            'user_ratings_total' => isset( $body['result']['user_ratings_total'] ) ? (int) $body['result']['user_ratings_total'] : 0,
            'reviews'            => isset( $body['result']['reviews'] ) ? $body['result']['reviews'] : array(),
            'opening_hours'      => isset( $body['result']['opening_hours'] ) ? $body['result']['opening_hours'] : null,
        );

        set_transient( $transient_key, $data, DAY_IN_SECONDS );

        return $data;
    }

    public function ajax_get_reviews() {
        check_ajax_referer( 'cbdas_sl_nonce', 'nonce' );

        $place_id = isset( $_GET['place_id'] ) ? sanitize_text_field( $_GET['place_id'] ) : '';
        if ( empty( $place_id ) ) {
            wp_send_json_error( 'No place ID provided.' );
        }

        $reviews = $this->get_place_reviews( $place_id );
        if ( $reviews === null ) {
            wp_send_json_error( 'Could not fetch reviews.' );
        }

        wp_send_json_success( $reviews );
    }
}
