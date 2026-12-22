<?php
// Minimal Braintree API client for Events Made Easy (replaces the braintree/braintree_php package).
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function eme_braintree_base_url( $environment ) {
    return 'sandbox' === $environment
        ? 'https://api.sandbox.braintreegateway.com'
        : 'https://api.braintreegateway.com';
}

function eme_braintree_xml( $root, $values ) {
    $xml = '<' . $root . '>';
    foreach ( $values as $key => $value ) {
        if ( is_array( $value ) ) {
            $xml .= eme_braintree_xml( $key, $value );
        } elseif ( $value !== null && $value !== '' ) {
            $xml .= '<' . $key . '>' . esc_xml( (string) $value ) . '</' . $key . '>';
        }
    }
    return $xml . '</' . $root . '>';
}

function eme_braintree_xml_to_array( $xml ) {
    if ( ! function_exists( 'simplexml_load_string' ) ) {
        throw new Exception( 'SimpleXML is required for Braintree responses' );
    }
    $element = @simplexml_load_string( $xml );
    if ( false === $element ) {
        throw new Exception( 'Braintree: invalid XML response' );
    }
    $convert = static function ( $node ) use ( &$convert ) {
        $children = $node->children();
        if ( count( $children ) === 0 ) {
            return (string) $node;
        }
        $result = [];
        foreach ( $children as $child ) {
            $name  = $child->getName();
            $value = $convert( $child );
            if ( array_key_exists( $name, $result ) ) {
                if ( ! is_array( $result[$name] ) || ! array_key_exists( 0, $result[$name] ) ) {
                    $result[$name] = [ $result[$name] ];
                }
                $result[$name][] = $value;
            } else {
                $result[$name] = $value;
            }
        }
        return $result;
    };
    return $convert( $element );
}

function eme_braintree_request( $method, $environment, $merchant_id, $public_key, $private_key, $path, $xml = null ) {
    if ( empty( $merchant_id ) || empty( $public_key ) || empty( $private_key ) ) {
        throw new Exception( 'Braintree credentials not set' );
    }
    $args = [
        'method'  => $method,
        'timeout' => 60,
        'headers' => [
            'Authorization' => 'Basic ' . base64_encode( $public_key . ':' . $private_key ),
            'Accept'        => 'application/xml',
            'Content-Type'  => 'application/xml',
            'X-ApiVersion'  => '6',
            'User-Agent'    => 'WordPress Events Made Easy Braintree plugin',
        ],
    ];
    if ( $xml !== null ) {
        $args['body'] = $xml;
    }
    $url      = eme_braintree_base_url( $environment ) . '/merchants/' . rawurlencode( $merchant_id ) . '/' . ltrim( $path, '/' );
    $response = wp_remote_request( $url, $args );
    if ( is_wp_error( $response ) ) {
        throw new Exception( $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $data = [];
    if ( $body !== '' ) {
        $data = eme_braintree_xml_to_array( $body );
    }
    if ( $code >= 400 ) {
        $message = $data['api-error-response']['message'] ?? $data['message'] ?? "Braintree: HTTP error $code";
        throw new Exception( is_string( $message ) ? $message : wp_json_encode( $message ) );
    }
    return $data;
}

function eme_braintree_client_token( $environment, $merchant_id, $public_key, $private_key ) {
    $data = eme_braintree_request(
        'POST',
        $environment,
        $merchant_id,
        $public_key,
        $private_key,
        'client_token',
        eme_braintree_xml( 'client-token', [ 'version' => 2 ] )
    );
    $token = $data['client-token']['value'] ?? null;
    if ( empty( $token ) ) {
        throw new Exception( 'Braintree: client token missing from response' );
    }
    return $token;
}

function eme_braintree_sale( $environment, $merchant_id, $public_key, $private_key, $params ) {
    $data = eme_braintree_request(
        'POST',
        $environment,
        $merchant_id,
        $public_key,
        $private_key,
        'transactions',
        eme_braintree_xml(
            'transaction',
            [
                'type'                 => 'sale',
                'amount'               => $params['amount'],
                'payment-method-nonce' => $params['paymentMethodNonce'],
                'order-id'             => $params['orderId'],
                'options'              => [ 'submit-for-settlement' => 'true' ],
            ]
        )
    );
    $transaction = $data['transaction'] ?? null;
    if ( is_array( $transaction ) ) {
        $result = (object) [
            'success'     => true,
            'transaction' => (object) $transaction,
        ];
        return $result;
    }
    $message = $data['api-error-response']['message'] ?? 'transaction failed';
    return (object) [ 'success' => false, 'message' => is_string( $message ) ? $message : wp_json_encode( $message ) ];
}

function eme_braintree_find( $environment, $merchant_id, $public_key, $private_key, $transaction_id ) {
    $data = eme_braintree_request(
        'GET',
        $environment,
        $merchant_id,
        $public_key,
        $private_key,
        'transactions/' . rawurlencode( $transaction_id )
    );
    if ( empty( $data['transaction'] ) ) {
        throw new Exception( 'Braintree transaction not found' );
    }
    return (object) $data['transaction'];
}

function eme_braintree_void( $environment, $merchant_id, $public_key, $private_key, $transaction_id ) {
    $data = eme_braintree_request(
        'PUT',
        $environment,
        $merchant_id,
        $public_key,
        $private_key,
        'transactions/' . rawurlencode( $transaction_id ) . '/void'
    );
    return ! empty( $data['transaction'] );
}

function eme_braintree_refund( $environment, $merchant_id, $public_key, $private_key, $transaction_id, $amount = null ) {
    $transaction = [];
    if ( $amount !== null ) {
        $transaction['amount'] = $amount;
    }
    $data = eme_braintree_request(
        'POST',
        $environment,
        $merchant_id,
        $public_key,
        $private_key,
        'transactions/' . rawurlencode( $transaction_id ) . '/refund',
        empty( $transaction ) ? null : eme_braintree_xml( 'transaction', $transaction )
    );
    return ! empty( $data['transaction'] );
}
