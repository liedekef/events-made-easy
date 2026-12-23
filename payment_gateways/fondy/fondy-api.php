<?php
// Minimal Fondy (Cloudipsp) API client for Events Made Easy (replaces the cloudipsp/php-sdk-v2 library).
// Protocol: API v1.0, JSON requests wrapped in {"request": {...}}, signed with sha1(secret|values sorted by key).
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// sha1 over the secret and all non-empty values, sorted by key and separated by '|'
function eme_fondy_signature( $params, $secret_key ) {
    $params = array_filter(
        $params,
        function ( $v ) {
            return $v !== '' && $v !== null;
        }
    );
    ksort( $params, SORT_STRING );
    $str = $secret_key;
    foreach ( $params as $v ) {
        $str .= '|' . ( is_array( $v ) ? wp_json_encode( $v ) : (string) $v );
    }
    return strtolower( sha1( $str ) );
}

// Verifies the signature of a callback or an API response (array)
function eme_fondy_verify_signature( $data, $secret_key ) {
    if ( ! is_array( $data ) || empty( $data['signature'] ) || empty( $secret_key ) ) {
        return false;
    }
    $signature = strtolower( (string) $data['signature'] );
    unset( $data['signature'], $data['response_signature_string'], $data['encodedData'] );
    return hash_equals( eme_fondy_signature( $data, $secret_key ), $signature );
}

// Calls the Fondy API and returns the "response" part as an array.
// Throws an Exception on transport errors and on API errors.
function eme_fondy_request( $path, $params, $merchant_id, $secret_key ) {
    if ( empty( $merchant_id ) || empty( $secret_key ) ) {
        throw new Exception( 'Fondy merchant id or secret key not set' );
    }
    $params['merchant_id'] = $merchant_id;
    if ( isset( $params['merchant_data'] ) && is_array( $params['merchant_data'] ) ) {
        $params['merchant_data'] = wp_json_encode( $params['merchant_data'] );
    }
    $params['signature'] = eme_fondy_signature( $params, $secret_key );

    $response = wp_remote_post(
        'https://api.fondy.eu/api/' . ltrim( $path, '/' ),
        [
            'timeout' => 30,
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( [ 'request' => $params ] ),
        ]
    );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    if ( $code != 200 ) {
        throw new Exception( "Fondy: HTTP status $code" );
    }
    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $data ) || ! isset( $data['response'] ) || ! is_array( $data['response'] ) ) {
        throw new Exception( 'Fondy: invalid response' );
    }
    $data = $data['response'];
    if ( ( $data['response_status'] ?? '' ) === 'failure' || isset( $data['error_code'] ) ) {
        throw new Exception( $data['error_message'] ?? 'Fondy: request is incorrect' );
    }
    return $data;
}

// Fully reverses an approved order (the order is looked up first, to get its amount and currency).
// Returns true on success, false otherwise.
function eme_fondy_refund( $order_id, $merchant_id, $secret_key ) {
    try {
        $order    = eme_fondy_request( 'status/order_id/', [ 'order_id' => $order_id ], $merchant_id, $secret_key );
        $response = eme_fondy_request(
            'reverse/order_id/',
            [
                'order_id' => $order_id,
                'amount'   => (int) $order['amount'], // minor units, like in the status response
                'currency' => $order['currency'],
            ],
            $merchant_id,
            $secret_key
        );
    } catch ( Exception $e ) {
        error_log( 'Fondy refund API error: ' . $e->getMessage() );
        return false;
    }
    return ( $response['reverse_status'] ?? '' ) === 'approved' && eme_fondy_verify_signature( $response, $secret_key );
}
