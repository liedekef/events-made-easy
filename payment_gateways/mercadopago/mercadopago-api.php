<?php
// Minimal MercadoPago API client for Events Made Easy (replaces the mercadopago/dx-php SDK).
// See README.md in this directory.
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Returns the configured MercadoPago access token (sandbox or live).
function eme_mercadopago_access_token() {
    if ( get_option( 'eme_mercadopago_demo' ) == 1 ) {
        return get_option( 'eme_mercadopago_sandbox_token' );
    }
    return get_option( 'eme_mercadopago_live_token' );
}

// Calls the MercadoPago API and returns the decoded json (stdClass).
// $params is sent as JSON body for POST/PUT/PATCH, as query string for GET/DELETE.
// Throws an Exception on transport errors and on API errors (message = MercadoPago's error message).
function eme_mercadopago_request( $method, $path, $params, $access_token ) {
    if ( empty( $access_token ) ) {
        throw new Exception( 'MercadoPago access token not set' );
    }
    $url  = 'https://api.mercadopago.com/' . ltrim( $path, '/' );
    $args = [
        'method'  => $method,
        'timeout' => 30,
        'headers' => [
            'Authorization' => 'Bearer ' . $access_token,
            'Accept'        => 'application/json',
            'User-Agent'    => 'WordPress Events Made Easy MercadoPago plugin',
        ],
    ];
    if ( in_array( $method, [ 'GET', 'DELETE' ], true ) ) {
        if ( ! empty( $params ) ) {
            $url .= '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
        }
    } else {
        // always send a JSON body (an empty object for e.g. a full refund)
        $args['headers']['Content-Type'] = 'application/json';
        $args['body']                    = empty( $params ) ? '{}' : wp_json_encode( $params );
        if ( $method === 'POST' ) {
            // the old SDK did this too
            $args['headers']['X-Idempotency-Key'] = wp_generate_uuid4();
        }
    }
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $data = json_decode( wp_remote_retrieve_body( $response ) );
    if ( $code >= 400 || ( is_object( $data ) && isset( $data->error ) ) ) {
        if ( is_object( $data ) && ! empty( $data->message ) ) {
            $msg = $data->message;
        } elseif ( is_object( $data ) && isset( $data->error ) ) {
            $msg = is_string( $data->error ) ? $data->error : ( $data->error->message ?? wp_json_encode( $data->error ) );
        } else {
            $msg = "MercadoPago: HTTP error $code";
        }
        throw new Exception( $msg );
    }
    if ( ! is_object( $data ) ) {
        throw new Exception( "MercadoPago: invalid response (HTTP $code)" );
    }
    return $data;
}
