<?php
// Minimal Instamojo API v1.1 client for Events Made Easy (replaces the instamojo-php SDK).
// See README.md in this directory.
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Calls the Instamojo API v1.1 and returns the decoded json (stdClass).
// $params is sent form-encoded for POST/PUT/PATCH, as query string for GET/DELETE.
// Throws an Exception on transport errors and on API errors (message = Instamojo's error message).
function eme_instamojo_request( $method, $path, $params, $api_key, $auth_token, $mode = 'production' ) {
    if ( empty( $api_key ) || empty( $auth_token ) ) {
        throw new Exception( 'Instamojo API credentials not set' );
    }
    if ( preg_match( '/sandbox/', (string) $mode ) ) {
        $base_url = 'https://test.instamojo.com/api/1.1/';
    } else {
        $base_url = 'https://www.instamojo.com/api/1.1/';
    }
    $url  = $base_url . ltrim( $path, '/' );
    $args = [
        'method'  => $method,
        'timeout' => 30,
        'headers' => [
            'X-Api-Key'    => $api_key,
            'X-Auth-Token' => $auth_token,
            'Accept'       => 'application/json',
            'User-Agent'   => 'WordPress Events Made Easy Instamojo plugin',
        ],
    ];
    if ( ! empty( $params ) ) {
        if ( in_array( $method, [ 'GET', 'DELETE' ], true ) ) {
            $url .= '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
        } else {
            $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
            $args['body']                    = http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
        }
    }
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $data = json_decode( wp_remote_retrieve_body( $response ) );
    if ( $code >= 400 || ( is_object( $data ) && isset( $data->success ) && $data->success === false ) ) {
        if ( is_object( $data ) && ! empty( $data->message ) ) {
            $msg = is_string( $data->message ) ? $data->message : wp_json_encode( $data->message );
        } else {
            $msg = "Instamojo: HTTP error $code";
        }
        throw new Exception( $msg );
    }
    if ( ! is_object( $data ) ) {
        throw new Exception( "Instamojo: invalid response (HTTP $code)" );
    }
    return $data;
}
