<?php
// Minimal Mollie API client for Events Made Easy (replaces the mollie-api-php SDK).
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Calls the Mollie API and returns the decoded json (stdClass).
// Throws an Exception on transport errors and on API errors (message = Mollie's error message).
// $params is sent as JSON body for POST, as query string for GET/DELETE.
function eme_mollie_request( $method, $path, $params, $api_key ) {
    if ( empty( $api_key ) ) {
        throw new Exception( 'Mollie API key not set' );
    }
    $url  = 'https://api.mollie.com/v2/' . ltrim( $path, '/' );
    $args = [
        'method'  => $method,
        'timeout' => 30,
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'User-Agent'    => 'WordPress Events Made Easy Mollie plugin',
        ],
    ];
    if ( ! empty( $params ) ) {
        if ( in_array( $method, [ 'GET', 'DELETE' ], true ) ) {
            $url .= '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
        } else {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body']                    = wp_json_encode( $params );
        }
    }
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $data = json_decode( wp_remote_retrieve_body( $response ) );
    if ( ! is_object( $data ) ) {
        throw new Exception( "Mollie: invalid response (HTTP $code)" );
    }
    if ( $code >= 400 || isset( $data->error ) ) {
        $msg = isset( $data->error ) ? ( $data->error->message ?? 'Mollie API error' ) : ( $data->detail ?? "Mollie: HTTP error $code" );
        throw new Exception( $msg );
    }
    return $data;
}

// Returns true when the Mollie payment can still be refunded:
// status is paid or authorized and amountRemaining carries currency + value.
function eme_mollie_can_be_refunded( $payment ) {
    return in_array( $payment->status ?? '', [ 'paid', 'authorized' ], true )
        && isset( $payment->amountRemaining->currency )
        && isset( $payment->amountRemaining->value );
}
