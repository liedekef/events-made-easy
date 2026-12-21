<?php
// Minimal Stripe API client for Events Made Easy (replaces the stripe-php SDK).
// See README.md in this directory.
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! defined( 'EME_STRIPE_API_VERSION' ) ) {
    define( 'EME_STRIPE_API_VERSION', '2026-12-16.endive' );
}

// Stripe wants form-encoded bodies with bracket notation, and booleans as "true"/"false"
function eme_stripe_build_query( $params ) {
    $conv = function ( $v ) use ( &$conv ) {
        if ( is_bool( $v ) ) {
            return $v ? 'true' : 'false';
        }
        return is_array( $v ) ? array_map( $conv, $v ) : $v;
    };
    return http_build_query( $conv( $params ), '', '&', PHP_QUERY_RFC3986 );
}

// Calls the Stripe API and returns the decoded json (stdClass).
// Throws an Exception on transport errors and on API errors (message = Stripe's error message).
function eme_stripe_request( $method, $path, $params, $api_key ) {
    if ( empty( $api_key ) ) {
        throw new Exception( 'Stripe API key not set' );
    }
    $url  = 'https://api.stripe.com/v1/' . ltrim( $path, '/' );
    $args = [
        'method'  => $method,
        'timeout' => 30,
        'headers' => [
            'Authorization'  => 'Bearer ' . $api_key,
            'Stripe-Version' => EME_STRIPE_API_VERSION,
            'User-Agent'     => 'WordPress Events Made Easy Stripe plugin',
        ],
    ];
    if ( ! empty( $params ) ) {
        if ( in_array( $method, [ 'GET', 'DELETE' ], true ) ) {
            $url .= '?' . eme_stripe_build_query( $params );
        } else {
            $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
            $args['body']                    = eme_stripe_build_query( $params );
        }
    }
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $data = json_decode( wp_remote_retrieve_body( $response ) );
    if ( ! is_object( $data ) ) {
        throw new Exception( "Stripe: invalid response (HTTP $code)" );
    }
    if ( $code >= 400 || isset( $data->error ) ) {
        throw new Exception( $data->error->message ?? "Stripe: HTTP error $code" );
    }
    return $data;
}

// Verifies the Stripe-Signature header of a webhook call: HMAC-SHA256 over "<timestamp>.<payload>"
function eme_stripe_verify_signature( $payload, $sig_header, $secret, $tolerance = 300 ) {
    if ( empty( $secret ) || empty( $sig_header ) ) {
        return false;
    }
    $timestamp  = 0;
    $signatures = [];
    foreach ( explode( ',', $sig_header ) as $item ) {
        $parts = explode( '=', trim( $item ), 2 );
        if ( count( $parts ) !== 2 ) {
            continue;
        }
        if ( $parts[0] === 't' ) {
            $timestamp = intval( $parts[1] );
        } elseif ( $parts[0] === 'v1' ) {
            $signatures[] = $parts[1];
        }
    }
    if ( ! $timestamp || empty( $signatures ) || abs( time() - $timestamp ) > $tolerance ) {
        return false;
    }
    $expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
    foreach ( $signatures as $sig ) {
        if ( hash_equals( $expected, $sig ) ) {
            return true;
        }
    }
    return false;
}
