<?php
// Minimal Fondy API v1 client for Events Made Easy (replaces the cloudipsp/php-sdk-v2 package).
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function eme_fondy_signature( $params, $secret_key ) {
    $params = array_filter(
        $params,
        static function ( $value ) {
            return $value !== '' && $value !== null;
        }
    );
    ksort( $params );
    $sign = $secret_key;
    foreach ( $params as $value ) {
        $sign .= '|' . ( is_array( $value ) ? wp_json_encode( $value ) : $value );
    }
    return sha1( $sign );
}

function eme_fondy_request( $path, $merchant_id, $secret_key, $params = [] ) {
    if ( empty( $merchant_id ) || empty( $secret_key ) ) {
        throw new Exception( 'Fondy credentials not set' );
    }
    if ( ! isset( $params['merchant_id'] ) ) {
        $params['merchant_id'] = $merchant_id;
    }
    if ( isset( $params['merchant_data'] ) && is_array( $params['merchant_data'] ) ) {
        $params['merchant_data'] = wp_json_encode( $params['merchant_data'] );
    }
    $params['signature'] = eme_fondy_signature( $params, $secret_key );
    $response = wp_remote_post(
        'https://api.fondy.eu/api' . '/' . ltrim( $path, '/' ),
        [
            'timeout' => 60,
            'headers' => [
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent'   => 'WordPress Events Made Easy Fondy plugin',
            ],
            'body' => wp_json_encode( [ 'request' => $params ] ),
        ]
    );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( $code !== 200 || ! is_array( $body ) ) {
        throw new Exception( "Fondy: HTTP error $code" );
    }
    $data = $body['response'] ?? null;
    if ( ! is_array( $data ) ) {
        throw new Exception( 'Fondy: invalid response' );
    }
    if ( ( $data['response_status'] ?? '' ) === 'failure' || isset( $data['error_code'] ) ) {
        throw new Exception( $data['error_message'] ?? $data['error_description'] ?? 'Fondy request failed' );
    }
    return $data;
}

function eme_fondy_checkout( $merchant_id, $secret_key, $params ) {
    $response = eme_fondy_request( 'checkout/url/', $merchant_id, $secret_key, $params );
    return $response;
}

function eme_fondy_status( $merchant_id, $secret_key, $order_id ) {
    return eme_fondy_request( 'status/order_id/', $merchant_id, $secret_key, [ 'order_id' => $order_id ] );
}

function eme_fondy_reverse( $merchant_id, $secret_key, $order_id, $amount, $currency ) {
    return eme_fondy_request(
        'reverse/order_id/',
        $merchant_id,
        $secret_key,
        [
            'order_id' => $order_id,
            'amount'   => $amount,
            'currency' => $currency,
        ]
    );
}

function eme_fondy_callback_data( $secret_key ) {
    $raw = file_get_contents( 'php://input' );
    $data = $_POST;
    if ( empty( $data ) && ! empty( $raw ) ) {
        $decoded = json_decode( $raw, true );
        $data    = is_array( $decoded ) ? ( $decoded['response'] ?? $decoded ) : [];
    }
    if ( empty( $data ) ) {
        throw new Exception( 'Fondy callback data missing' );
    }
    if ( ! isset( $data['signature'] ) ) {
        throw new Exception( 'Fondy callback signature missing' );
    }
    $received_signature = (string) $data['signature'];
    $signable           = $data;
    unset( $signable['signature'], $signable['response_signature_string'] );
    $signature = eme_fondy_signature( $signable, $secret_key );
    if ( ! hash_equals( $received_signature, $signature ) ) {
        throw new Exception( 'Fondy callback signature invalid' );
    }
    unset( $data['signature'], $data['response_signature_string'] );
    return $data;
}
