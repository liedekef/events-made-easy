<?php
// Minimal Braintree API client for Events Made Easy (replaces the braintree/braintree_php library).
// Uses the Braintree XML REST API (version 6), the same one the PHP SDK uses.
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// version of the Braintree JS SDK (client + hosted-fields) loaded in the browser
if ( ! defined( 'EME_BRAINTREE_JS_VERSION' ) ) {
    define( 'EME_BRAINTREE_JS_VERSION', '3.147.0' );
}

// the card fields that can be shown in the Hosted Fields form (key = Braintree field name)
function eme_braintree_hostedfields_available() {
    return [
        'cardholderName' => __( 'Cardholder name', 'events-made-easy' ),
        'number'         => __( 'Card number', 'events-made-easy' ),
        'expirationDate' => __( 'Expiration date', 'events-made-easy' ),
        'cvv'            => __( 'CVV', 'events-made-easy' ),
        'postalCode'     => __( 'Postal code', 'events-made-easy' ),
    ];
}

// the fields to show: the card number and expiration date are always there, default is number, expirationDate and cvv
function eme_braintree_hostedfields_selected() {
    $selected = get_option( 'eme_braintree_hostedfields' );
    if ( ! is_array( $selected ) || empty( $selected ) ) {
        $selected = [ 'cvv' ];
    }
    $selected = array_merge( $selected, [ 'number', 'expirationDate' ] );
    // keep the order of the available list
    return array_values( array_intersect( array_keys( eme_braintree_hostedfields_available() ), $selected ) );
}

// Reads the gateway settings, returns false if the gateway is not configured
function eme_braintree_config() {
    $cfg = [
        'env'         => get_option( 'eme_braintree_env' ),
        'merchant_id' => get_option( 'eme_braintree_merchant_id' ),
        'public_key'  => get_option( 'eme_braintree_public_key' ),
        'private_key' => get_option( 'eme_braintree_private_key' ),
    ];
    if ( empty( $cfg['merchant_id'] ) || empty( $cfg['public_key'] ) || empty( $cfg['private_key'] ) ) {
        return false;
    }
    return $cfg;
}

// array to xml, keys must already be dash-case (e.g. 'payment-method-nonce')
function eme_braintree_xml( $name, $value ) {
    if ( is_array( $value ) ) {
        $inner = '';
        foreach ( $value as $k => $v ) {
            $inner .= eme_braintree_xml( $k, $v );
        }
        return "<$name>$inner</$name>";
    }
    if ( is_bool( $value ) ) {
        return "<$name type=\"boolean\">" . ( $value ? 'true' : 'false' ) . "</$name>";
    }
    if ( is_int( $value ) ) {
        return "<$name type=\"integer\">$value</$name>";
    }
    return "<$name>" . htmlspecialchars( (string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</$name>";
}

// xml to array: dashes in element names become underscores, nil elements become null, type="array" becomes a list
function eme_braintree_xml_node( SimpleXMLElement $node ) {
    if ( count( $node->children() ) === 0 ) {
        return ( (string) $node['nil'] === 'true' ) ? null : (string) $node;
    }
    $is_list = ( (string) $node['type'] === 'array' );
    $out     = [];
    foreach ( $node->children() as $child ) {
        $val = eme_braintree_xml_node( $child );
        if ( $is_list ) {
            $out[] = $val;
        } else {
            $out[ str_replace( '-', '_', $child->getName() ) ] = $val;
        }
    }
    return $out;
}

function eme_braintree_parse_xml( $body ) {
    $prev = libxml_use_internal_errors( true );
    $xml  = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET );
    libxml_clear_errors();
    libxml_use_internal_errors( $prev );
    if ( $xml === false ) {
        return null;
    }
    return [ str_replace( '-', '_', $xml->getName() ) => eme_braintree_xml_node( $xml ) ];
}

// Calls the Braintree API ($path is relative to the merchant, e.g. '/transactions').
// $xml_root/$params: optional request body, e.g. 'transaction', [ 'type' => 'sale', ... ]
// Returns the parsed response as array, e.g. [ 'transaction' => [...] ] or [ 'api_error_response' => [...] ].
// Like the SDK: HTTP 200/201/400/422 are returned (they carry a result or an api_error_response),
// everything else, and connection problems, throw an Exception.
function eme_braintree_request( $method, $path, $cfg, $xml_root = null, $params = null ) {
    switch ( $cfg['env'] ?? '' ) {
        case 'production':
            $host = 'api.braintreegateway.com';
            break;
        case 'sandbox':
            $host = 'api.sandbox.braintreegateway.com';
            break;
        default:
            throw new Exception( 'Braintree: unknown environment' );
    }
    $args = [
        'method'      => $method,
        'timeout'     => 60,
        'httpversion' => '1.1', // WordPress defaults to HTTP/1.0
        'headers' => [
            'Accept'         => 'application/xml',
            'Content-Type'   => 'application/xml',
            // note: a User-Agent containing "WordPress" makes the Braintree gateway answer with a 500
            'User-Agent'     => 'EventsMadeEasy/' . ( defined( 'EME_VERSION' ) ? EME_VERSION : '1' ),
            'X-ApiVersion'   => '6',
            'Authorization'  => 'Basic ' . base64_encode( $cfg['public_key'] . ':' . $cfg['private_key'] ),
        ],
    ];
    if ( $xml_root !== null ) {
        $args['body'] = '<?xml version="1.0" encoding="UTF-8"?>' . eme_braintree_xml( $xml_root, $params ?? [] );
    }
    $url      = "https://$host/merchants/" . rawurlencode( $cfg['merchant_id'] ) . $path;
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    if ( in_array( $code, [ 200, 201, 400, 422 ], true ) ) {
        $data = eme_braintree_parse_xml( wp_remote_retrieve_body( $response ) );
        if ( ! is_array( $data ) ) {
            throw new Exception( "Braintree: invalid response (HTTP $code)" );
        }
        return $data;
    }
    $reasons = [
        401 => 'authentication failed',
        403 => 'authorization failed',
        404 => 'not found',
        408 => 'request timeout',
        426 => 'upgrade required',
        429 => 'too many requests',
        500 => 'server error',
        504 => 'gateway timeout',
    ];
    $detail = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( wp_remote_retrieve_body( $response ) ) ) );
    throw new Exception( 'Braintree: ' . ( $reasons[ $code ] ?? "unexpected HTTP status $code" ) . " (HTTP $code" . ( $detail !== '' ? ': ' . substr( $detail, 0, 300 ) : '' ) . ')' );
}

// error message of a failed result, or '' if the result has none
function eme_braintree_error_message( $result ) {
    return $result['api_error_response']['message'] ?? '';
}

// Voids a transaction that is not settled yet, or refunds a settled one.
// Returns true on success, false otherwise (also when the transaction is in a state that can't be voided or refunded).
function eme_braintree_refund( $transaction_id, $cfg ) {
    $path = '/transactions/' . rawurlencode( $transaction_id );
    try {
        $found  = eme_braintree_request( 'GET', $path, $cfg );
        $status = $found['transaction']['status'] ?? '';
        if ( in_array( $status, [ 'authorized', 'submitted_for_settlement' ], true ) ) {
            $result = eme_braintree_request( 'PUT', $path . '/void', $cfg );
        } elseif ( 'settled' === $status ) {
            $result = eme_braintree_request( 'POST', $path . '/refund', $cfg );
        } else {
            return false;
        }
    } catch ( Exception $e ) {
        error_log( 'Braintree refund API error: ' . $e->getMessage() );
        return false;
    }
    return isset( $result['transaction'] );
}
