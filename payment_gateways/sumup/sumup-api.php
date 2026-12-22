<?php
// Minimal SumUp API client for Events Made Easy (replaces the sumup-php SDK).
// See README.md in this directory.
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Calls the SumUp API and returns the decoded json (stdClass or array for list endpoints).
// $params is sent as JSON body for POST/PUT/PATCH, as query string for GET/DELETE.
// Throws an Exception on transport errors and on API errors (message = SumUp's error message).
function eme_sumup_request( $method, $path, $params, $api_key ) {
    if ( empty( $api_key ) ) {
        throw new Exception( 'SumUp API key not set' );
    }
    $url  = 'https://api.sumup.com/' . ltrim( $path, '/' );
    $args = [
        'method'  => $method,
        'timeout' => 30,
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Accept'        => 'application/problem+json, application/json',
            'User-Agent'    => 'WordPress Events Made Easy SumUp plugin',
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
    if ( $code >= 400 ) {
        if ( is_object( $data ) && ! empty( $data->message ) ) {
            $msg = $data->message;
        } elseif ( is_object( $data ) && ! empty( $data->error ) ) {
            $msg = is_string( $data->error ) ? $data->error : ( $data->error->message ?? wp_json_encode( $data->error ) );
        } else {
            $msg = "SumUp: HTTP error $code";
        }
        throw new Exception( $msg );
    }
    if ( ! is_object( $data ) && ! is_array( $data ) ) {
        throw new Exception( "SumUp: invalid response (HTTP $code)" );
    }
    return $data;
}
