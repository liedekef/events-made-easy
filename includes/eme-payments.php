<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

function eme_payment_gateways() {
    $pgs = [
        'paypal'       => __( 'Paypal', 'events-made-easy' ),
        'legacypaypal' => __( 'Legacy Paypal', 'events-made-easy' ),
        'webmoney'     => __( 'Webmoney', 'events-made-easy' ),
        'fdgg'         => __( 'First Data', 'events-made-easy' ),
        'mollie'       => __( 'Mollie', 'events-made-easy' ),
        'bancontactwero' => __( 'Bancontact Pay - Wero', 'events-made-easy' ),
        'worldpay'     => __( 'Worldpay', 'events-made-easy' ),
        'opayo'        => __( 'Opayo', 'events-made-easy' ),
        'sumup'        => __( 'SumUp', 'events-made-easy' ),
        'stripe'       => __( 'Stripe', 'events-made-easy' ),
        'braintree'    => __( 'Braintree', 'events-made-easy' ),
        'instamojo'    => __( 'Instamojo', 'events-made-easy' ),
        'mercadopago'  => __( 'Mercado Pago', 'events-made-easy' ),
        'fondy'        => __( 'Fondy', 'events-made-easy' ),
        'offline'      => __( 'Offline', 'events-made-easy' ),
    ];

    // allow people to change the sequence or add their own payment gateway
    if ( has_filter( 'eme_payment_gateways' ) ) {
        $pgs = apply_filters( 'eme_payment_gateways', $pgs );
    }
    return $pgs;
}

function eme_is_offline_pg( $pg ) {
    $pgs = [
        'offline',
    ];
    if ( has_filter( 'eme_offline_payment_gateways' ) ) {
        $pgs = apply_filters( 'eme_offline_payment_gateways', $pgs );
    }
    if ( in_array( $pg, $pgs ) ) {
        return 1;
    } else {
        return 0;
    }
}

function eme_pg_is_inline( $pg ) {
    return $pg === 'braintree';
}

function eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking, $remove_accents=false ) {
    if ( $payment['target'] == 'member' ) {
        // translators: %s is the membership name
        $description = sprintf( __( "Member signup for %s", 'events-made-easy' ), $item_name );
        $filtername  = 'eme_member_paymentform_description_filter';
    } elseif ( $payment['target'] == 'fs_event' ) {
        // translators: %s is the event submission name
        $description = sprintf( __( "Event submission %s", 'events-made-easy' ), $item_name );
        $filtername  = 'eme_fs_event_paymentform_description_filter';
    } elseif ( $multi_booking ) {
        $description = __( 'Multiple booking request', 'events-made-easy' );
        $filtername  = 'eme_rsvp_paymentform_description_filter';
    } else {
        // translators: %s is the event name
        $description = sprintf( __( "Booking for %s", 'events-made-easy' ), $item_name );
        $filtername  = 'eme_rsvp_paymentform_description_filter';
    }
    if ( has_filter( $filtername ) ) {
        $description = apply_filters( $filtername, $description, $payment, $gateway );
    }
    if ($remove_accents) {
        $description = remove_accents($description);
    }
    return $description;
}

function eme_payment_form( $payment_id, $resultcode = 0, $standalone = 0 ) {
    $ret_string = '';
    $payment    = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Nothing linked to this payment id', 'events-made-easy' ) . '</div>';
    }
    $check_allowed_to_pay = eme_payment_allowed_to_pay( $payment );
    if ( ! empty( $check_allowed_to_pay )) {
        return $check_allowed_to_pay;
    }

    $notice = '';
    if ( ! empty( $_GET['eme_pg_na'] ) ) {
        $notice = "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'The payment method you selected is no longer available, please choose another one.', 'events-made-easy' ) . '</div>';
    }
    if ( ! empty( $payment['pg_pid'] ) && (int) $payment['pg_handled'] === 0 ) {
        $notice .= "<div class='eme-message-error eme-rsvp-message-error eme-message-pending'>" . __( 'A current payment is pending or you returned here after cancelling a payment. Please verify any outstanding payments and continue with caution.', 'events-made-easy' ) . '</div>';
    }
    if ( $payment['target'] == 'member' ) {
        return $notice . eme_member_payment_form( $payment, $resultcode, $standalone );
    }
    if ( $payment['target'] == 'fs_event' ) {
        return $notice . eme_fs_event_payment_form( $payment, $resultcode, $standalone );
    }
    return $notice . eme_event_payment_form( $payment, $resultcode, $standalone );
}

function eme_event_payment_form( $payment, $resultcode = 0, $standalone = 0 ) {
    $ret_string = '';

    $payment_id = $payment['id'];
    $bookings = eme_get_bookings_by_paymentid( $payment_id );
    if ( empty( $bookings ) ) {
        return;
    }
    if ( count( $bookings ) == 1 ) {
        $is_multi = 0;
    } else {
        $is_multi = 1;
    }

    $total_price = eme_get_payment_price( $payment_id );

    // we take the currency of the first event in the series
    $booking = $bookings[0];
    $person  = eme_get_person( $booking['person_id'] );
    $event   = eme_get_event( $booking['event_id'] );

    $cur = $event['currency'];

    // if on the waiting list, it can't be paid for yet
    if ( $booking['waitinglist'] ) {
        $message = get_option( 'eme_payment_booking_on_waitinglist_format' );
        $message = eme_replace_booking_placeholders( $message, $event, $booking, $is_multi );
        return "<div class='eme-waiting'>" . $message . '</div>';
    }
    // if the booking was userpending, confirm it and set a message
    if ( $booking['status'] == EME_RSVP_STATUS_USERPENDING ) {
        // we arrive here, so: mark all the bookings as confirmed by the user and continue
        $booking_ids = [];
        foreach ( $bookings as $booking ) {
            $booking_ids[] = $booking['booking_id'];
        }
        eme_userconfirm_bookings( $booking_ids, $total_price, $is_multi );

        // reget the bookings, since the status changed
        $bookings = eme_get_bookings_by_paymentid( $payment_id );
        if ( $is_multi ) {
            $ret_string .= "<div class='eme-message-success eme-rsvp-message-success'>" . __( 'Thank you for confirming these bookings.', 'events-made-easy' ) . '</div>';
        } else {
            $ret_string .= "<div class='eme-message-success eme-rsvp-message-success'>" . __( 'Thank you for confirming this booking.', 'events-made-easy' ) . '</div>';
        }
    } elseif ( get_query_var( 'eme_rsvp_confirm' ) ) {
        // in case of confirm url and the user revisits the same page (so it is already confirmed), just show the message
        if ( $is_multi ) {
            $ret_string .= "<div class='eme-message-success eme-rsvp-message-success'>" . __( 'Thank you for confirming these bookings.', 'events-made-easy' ) . '</div>';
        } else {
            $ret_string .= "<div class='eme-message-success eme-rsvp-message-success'>" . __( 'Thank you for confirming this booking.', 'events-made-easy' ) . '</div>';
        }
    }
    // price 0? return possible message and call it a day
    if ( $total_price == 0 ) {
        return $ret_string;
    }

    // Since payment can happen minutes/hours later, check the free seats before accepting payment
    // this is only relevant for pending bookings that are considered as free (ignore_pending)
    foreach ( $bookings as $booking ) {
        $event = eme_get_event( $booking['event_id'] );
        if ( empty( $event ) ) {
            return "<div class='eme-message-error'>" . __( 'No such event', 'events-made-easy' ) . '</div>';
        }
        // only the case where ignore_pending is active is relevant: a pending booking is considered as free
        //    so we need to check before payment if still enough seats are available again
        if ( ! $event['event_properties']['ignore_pending'] || $booking['status'] != EME_RSVP_STATUS_PENDING ) {
            continue;
        }
        $total_seats = eme_get_total( $event['event_seats'] );
        $event_id    = $event['event_id'];
        if ( $total_seats == 0 ) {
            $seats_available = 1;
        } elseif ( eme_is_multi( $event['event_seats'] ) ) {
            $bookedSeats_mp = eme_convert_multi2array( $booking['booking_seats_mp'] );
            // we check for available seats, excluding waiting list, and excluding this pending booking
            $seats_available = eme_are_multiseats_available_for( $event_id, $bookedSeats_mp, 1, $booking['booking_id'] );
        } else {
            // we check for available seats, excluding waiting list, and excluding this pending booking
            $seats_available = eme_are_seats_available_for( $event_id, $booking['booking_seats'], 1, $booking['booking_id'] );
        }
        if ( ! $seats_available ) {
            return "<div class='eme-message-error'>" . __( 'Between the time of booking and the payment, all available seats have unfortunately all been taken already', 'events-made-easy' ) . '</div>';
        }
    }

    $eme_pg_submit_immediately = 0;
    $hidden_class              = '';
    $pg_in_use                 = '';
    // now: count the payment gateways active for this event
    // if only 1 and the option to immediately submit is set, hide the divs and forms and submit it
    $pg_count = eme_event_count_pgs( $event );
    if ( $pg_count == 1 && get_option( 'eme_pg_submit_immediately' ) ) {
        $eme_pg_submit_immediately = 1;
        $pg_in_use                 = eme_event_get_first_pg( $event );
        if ( ! eme_pg_is_inline( $pg_in_use ) ) { //inline payment forms replace our form, no need for submit/hidden
            $hidden_class              = 'eme-hidden';
        }
    }

    if ( $resultcode > 0 ) {
        if ( $resultcode > 1 ) {
            $ret_string .= "<div class='eme-message-error eme-rsvp-message-error'>" . esc_html( eme_payment_fail_message( $resultcode ) ) . '</div>';
        } else {
            $ret_string .= "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment failed for your booking for #_EVENTNAME, please try again.', 'events-made-easy' ) . '</div>';
        }
    }

    // if not "submit immediately" or standalone: we show the header
    if ( ! $eme_pg_submit_immediately || $standalone ) {
        if ( $is_multi ) {
            $eme_payment_form_header_format = get_option( 'eme_multipayment_form_header_format' );
        } else {
            $eme_payment_form_header_format = get_option( 'eme_payment_form_header_format' );
        }
        if ( ! eme_is_empty_string( $eme_payment_form_header_format ) ) {
            $result      = eme_replace_booking_placeholders( $eme_payment_form_header_format, $event, $booking, $is_multi );
            $ret_string .= "<div id='eme-payment-formtext-header' class='eme-payment-formtext'>";
            $ret_string .= $result;
            $ret_string .= '</div>';
        } else {
            $ret_string     .= "<div id='eme-payment-handling' class='eme-payment-handling'>" . esc_html__( 'Payment handling', 'events-made-easy' ) . '</div>';
            $localized_price = eme_localized_price( $total_price, $cur );
            // translators: %s is the localized payment amount
            $ret_string     .= "<div id='eme-payment-price-info' class='eme-payment-price-info'>" . sprintf( esc_html__( 'The amount to pay is %s', 'events-made-easy' ), esc_html( $localized_price ) ) . '</div>';
        }
    }

    // if "submit immediately": we show the button text, since the rest of the div is hidden
    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg_in_use ) ) {
        if ($pg_in_use == "braintree") {
            $above_text = "";
        } else {
            $button_above = get_option( 'eme_' . $pg_in_use . '_button_above' );
            $above_text   = eme_replace_payment_gateway_placeholders( $button_above, $pg_in_use, $total_price, $cur, $event['event_properties']['vat_pct'], 'html', $person['lang'] );
        }
        if ( ! eme_is_empty_string( $above_text ) ) {
            $ret_string .= "<div id='eme-payment-formtext-header' class='eme-message-success eme-rsvp-message-success'>";
            $ret_string .= $above_text;
            $ret_string .= '</div>';
        }
    }

    $ret_string .= "<div id='eme-payment-form' class='eme-payment-form $hidden_class'>";
    $pgs         = eme_configured_pgs_descriptions();
    foreach ( $pgs as $pg => $value ) {
        if ( isset($event['event_properties']['payment_gateways']) && in_array($pg, $event['event_properties']['payment_gateways']) ) {
            if ( eme_is_offline_pg( $pg ) ) {
                $eme_offline_format = get_option( 'eme_offline_payment' );
                $result             = eme_replace_booking_placeholders( $eme_offline_format, $event, $booking, $is_multi );
                $ret_string        .= "<div id='eme-payment-offline' class='eme-payment-offline'>";
                $ret_string        .= $result;
                $ret_string        .= '</div>';
            } else {
                $func = 'eme_payment_form_' . $pg ;
                if ( function_exists( $func ) ) {
                    $pg_form     = $func( $event['event_name'], $payment, $total_price, $cur, $is_multi );
                    $ret_string .= eme_replace_payment_gateway_placeholders( $pg_form, $pg, $total_price, $cur, $event['event_properties']['vat_pct'], 'html', $person['lang'] );
                    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg ) ) { //inline payment forms replace our form, no need for submit/hidden
                        $waitperiod  = intval( get_option( 'eme_payment_redirect_wait' ) ) * 1000;
                        // wp_add_inline_script is not working for ajax executed code
                        $ret_string .= '<script type="text/javascript">
                            setTimeout(function() {
                                const form = document.getElementById("eme_' . $pg . '_form");
                                if (form) {
                                    form.submit();
                            }
                            }, ' . (int)$waitperiod . ');
                            </script>';
                    }
                }
            }
        }
    }
    $ret_string .= '</div>';

    if ( ! $eme_pg_submit_immediately || $standalone ) {
        if ( $is_multi ) {
            $eme_payment_form_footer_format = get_option( 'eme_multipayment_form_footer_format' );
        } else {
            $eme_payment_form_footer_format = get_option( 'eme_payment_form_footer_format' );
        }
        if ( ! eme_is_empty_string( $eme_payment_form_footer_format ) ) {
            $result      = eme_replace_booking_placeholders( $eme_payment_form_footer_format, $event, $booking, $is_multi );
            $ret_string .= "<div id='eme-payment-formtext-footer' class='eme-payment-formtext'>";
            $ret_string .= $result;
            $ret_string .= '</div>';
        }
    }

    return $ret_string;
}

function eme_member_payment_form( $payment, $resultcode = 0, $standalone = 0 ) {
    if ( $resultcode > 0 ) {
        if ( $resultcode > 1 ) {
            $ret_string = "<div class='eme-message-error eme-rsvp-message-error'>" . esc_html( eme_payment_fail_message( $resultcode ) ) . '</div>';
        } else {
            $ret_string = "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment failed for your membership for #_MEMBERSHIPNAME, please try again.', 'events-made-easy' ) . '</div>';
        }
    } else {
        $ret_string = '';
    }

    $payment_id = $payment['id'];
    $member     = eme_get_member_by_paymentid( $payment_id );
    if (empty($member)) {
        // member has been deleted, but the payment id is still present
        $ret_string = "<div class='eme-message-error eme-rsvp-message-error'>" . __( "No member found linked to this payment. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' ) . '</div>';
        return $ret_string;
    }
    $person      = eme_get_person( $member['person_id'] );
    $total_price = eme_get_payment_price( $payment_id );
    $membership  = eme_get_membership( $member['membership_id'] );

    if ( $member['status'] == EME_MEMBER_STATUS_ACTIVE || $member['status'] == EME_MEMBER_STATUS_GRACE ) {
        $end_date      = eme_localized_date( $member['end_date'], EME_TIMEZONE );
        $next_end_date = eme_get_next_end_date( $membership, $member['end_date'] );
        $next_end_date = eme_localized_date( $next_end_date, EME_TIMEZONE );
        // translators: %1$s is the current membership end date, %2$s is the extended membership end date
        $ret_string   .= "<div class='eme-message-success eme-rsvp-message-success'>" . sprintf( __( 'Your membership is currently active until %1$s. If you pay the membership fee again, your membership will be extended until %2$s', 'events-made-easy' ), $end_date, $next_end_date ) . '</div>';
    } elseif ( $member['status'] == EME_MEMBER_STATUS_EXPIRED ) {
        // set the third option to eme_get_start_date to 1, to force a new startdate (only has an effect for rolling-type memberships)
        $new_start_date = eme_get_start_date( $membership, $member, 1 );
        $next_end_date  = eme_get_next_end_date( $membership, $new_start_date );
        $next_end_date  = eme_localized_date( $next_end_date, EME_TIMEZONE );
        // translators: %s is the membership reactivation end date
        $ret_string    .= "<div class='eme-message-success eme-rsvp-message-success'>" . sprintf( __( 'Your membership has expired. If you pay the membership fee again, your membership will be reactivated until %s', 'events-made-easy' ), $next_end_date ) . '</div>';
    }

    $cur = $membership['properties']['currency'];

    $eme_pg_submit_immediately = 0;
    $hidden_class              = '';
    $pg_in_use                 = '';
    // now: count the payment gateways active for this membership
    // if only 1 and the option to immediately submit is set, hide the divs and forms and submit it
    $pg_count = eme_membership_count_pgs( $membership );
    if ( $pg_count == 1 && get_option( 'eme_pg_submit_immediately' ) ) {
        $eme_pg_submit_immediately = 1;
        $pg_in_use                 = eme_membership_get_first_pg( $membership );
        if ( ! eme_pg_is_inline( $pg_in_use ) ) { //inline payment forms replace our form, no need for submit/hidden
            $hidden_class              = 'eme-hidden';
        }
    }

    // if not "submit immediately" or standalone: we show the header
    if ( ! $eme_pg_submit_immediately || $standalone ) {
        if ( ! eme_is_empty_string( $membership['properties']['payment_form_header_text'] ) ) {
            $eme_payment_form_header_format = $membership['properties']['payment_form_header_text'];
        } elseif ( ! empty( $membership['properties']['payment_form_header_tpl'] ) ) {
            $eme_payment_form_header_format = eme_get_template_format( $membership['properties']['payment_form_header_tpl'] );
        } else {
            $eme_payment_form_header_format = '';
        }
        if ( !eme_is_empty_string( $eme_payment_form_header_format ) ) {
            $result = eme_replace_member_placeholders( $eme_payment_form_header_format, $membership, $member );
            if ( ! eme_is_empty_string( $result ) ) {
                $ret_string .= "<div id='eme-payment-formtext' class='eme-payment-formtext'>";
                $ret_string .= $result;
                $ret_string .= '</div>';
            }
        } else {
            $ret_string     .= "<div id='eme-payment-handling' class='eme-payment-handling'>" . esc_html__( 'Payment handling', 'events-made-easy' ) . '</div>';
            $localized_price = eme_localized_price( $total_price, $cur );
            // translators: %s is the localized payment amount
            $ret_string     .= "<div id='eme-payment-price-info' class='eme-payment-price-info'>" . sprintf( esc_html__( 'The amount to pay is %s', 'events-made-easy' ), esc_html( $localized_price ) ) . '</div>';
        }
    }

    // if "submit immediately": we show the button text, since the rest of the div is hidden
    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg_in_use ) ) {
        // braintree shows anyway, so hide the button_above
        if ($pg_in_use == "braintree") {
            $above_text = "";
        } else {
            $button_above = get_option( 'eme_' . $pg_in_use . '_button_above' );
            $above_text   = eme_replace_payment_gateway_placeholders( $button_above, $pg_in_use, $total_price, $cur, $membership['properties']['vat_pct'], 'html', $person['lang'] );
        }
        if ( ! eme_is_empty_string( $above_text ) ) {
            $ret_string .= "<div id='eme-payment-formtext-header' class='eme-message-success eme-rsvp-message-success'>";
            $ret_string .= $above_text;
            $ret_string .= '</div>';
        }
    }
    $ret_string .= "<div id='eme-payment-form' class='eme-payment-form $hidden_class'>";
    $is_multi    = 0;
    $pgs         = eme_configured_pgs_descriptions();
    foreach ( $pgs as $pg => $value ) {
        if ( isset($membership['properties']['payment_gateways']) && in_array($pg, $membership['properties']['payment_gateways']) ) {
            if ( eme_is_offline_pg( $pg ) ) {
                if ( ! eme_is_empty_string( $membership['properties']['offline_payment_text'] ) ) {
                    $eme_offline_format = $membership['properties']['offline_payment_text'];
                } else {
                    $eme_offline_format = eme_get_template_format( $membership['properties']['offline_payment_tpl'] );
                }
                $result      = eme_replace_member_placeholders( $eme_offline_format, $membership, $member );
                $ret_string .= "<div id='eme-payment-offline' class='eme-payment-offline'>";
                $ret_string .= $result;
                $ret_string .= '</div>';
            } else {
                $func = 'eme_payment_form_' . $pg ;
                if ( function_exists( $func ) ) {
                    $pg_form     = $func( $membership['name'], $payment, $total_price, $cur, $is_multi );
                    $ret_string .= eme_replace_payment_gateway_placeholders( $pg_form, $pg, $total_price, $cur, $membership['properties']['vat_pct'], 'html', $person['lang'] );
                    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg ) ) { //inline payment forms replace our form, no need for submit/hidden
                        $waitperiod  = intval( get_option( 'eme_payment_redirect_wait' ) ) * 1000;
                        // wp_add_inline_script is not working for ajax executed code
                        $ret_string .= '<script type="text/javascript">
                                setTimeout(function() {
                                    const form = document.getElementById("eme_' . $pg . '_form");
                                    if (form) {
                                        form.submit();
                                    }
                                }, ' . (int)$waitperiod . ');
                            </script>';
                    }
                }
            }
        }
    }
    $ret_string .= '</div>';

    if ( ! $eme_pg_submit_immediately || $standalone ) {
        if ( ! eme_is_empty_string( $membership['properties']['payment_form_footer_text'] ) ) {
            $eme_payment_form_footer_format = $membership['properties']['payment_form_footer_text'];
        } elseif ( ! empty( $membership['properties']['payment_form_footer_tpl'] ) ) {
            $eme_payment_form_footer_format = eme_get_template_format( $membership['properties']['payment_form_footer_tpl'] );
        } else {
            $eme_payment_form_footer_format = '';
        }
        if ( ! eme_is_empty_string( $eme_payment_form_footer_format ) ) {
            $result      = eme_replace_member_placeholders( $eme_payment_form_footer_format, $membership, $member );
            $ret_string .= "<div id='eme-payment-formtext' class='eme-payment-formtext'>";
            $ret_string .= $result;
            $ret_string .= '</div>';
        }
    }
    return $ret_string;
}

function eme_fs_event_payment_form( $payment, $resultcode = 0, $standalone = 0 ) {
    if ( $resultcode > 0 ) {
        if ( $resultcode > 1 ) {
            $ret_string = "<div class='eme-message-error eme-rsvp-message-error'>" . esc_html( eme_payment_fail_message( $resultcode ) ) . '</div>';
        } else {
            $ret_string = "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment failed for your membership for #_MEMBERSHIPNAME, please try again.', 'events-made-easy' ) . '</div>';
        }
    } else {
        $ret_string = '';
    }

    $event   = eme_get_event( $payment['related_id'] );
    if (empty($event)) {
        // event has been deleted, but the payment id is still present
        return "<div class='eme-message-error eme-rsvp-message-error'>" . __( "No event found linked to this payment. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' ) . '</div>';
    }

    $eme_fs_options = get_option('eme_fs');
    $total_price = $eme_fs_options['price'];
    $cur = $eme_fs_options['currency'] ? $eme_fs_options['currency'] : get_option('eme_default_currency');
    $vat_pct = get_option('eme_default_vat');
    // now: count the payment gateways active for this membership
    // if only 1 and the option to immediately submit is set, hide the divs and forms and submit it
    $pg_count = eme_fs_event_count_pgs( );
    if ( $pg_count == 1 && get_option( 'eme_pg_submit_immediately' ) ) {
        $eme_pg_submit_immediately = 1;
        $pg_in_use                 = eme_fs_event_get_first_pg( );
        $hidden_class              = eme_pg_is_inline( $pg_in_use ) ? '' : 'eme-hidden';
    } else {
        $eme_pg_submit_immediately = 0;
        $hidden_class              = '';
        $pg_in_use                 = '';
    }

    // if not "submit immediately" or standalone: we show the header
    if ( ! $eme_pg_submit_immediately || $standalone ) {
        $eme_payment_form_header_format = get_option( 'eme_fs_payment_form_header_format' );
        if ( !eme_is_empty_string( $eme_payment_form_header_format ) ) {
            $result = eme_replace_event_placeholders( $eme_payment_form_header_format, $event );
            if ( ! eme_is_empty_string( $result ) ) {
                $ret_string .= "<div id='eme-payment-formtext' class='eme-payment-formtext'>";
                $ret_string .= $result;
                $ret_string .= '</div>';
            }
        } else {
            $ret_string     .= "<div id='eme-payment-handling' class='eme-payment-handling'>" . esc_html__( 'Payment handling', 'events-made-easy' ) . '</div>';
            $localized_price = eme_localized_price( $total_price, $cur );
            // translators: %s is the localized payment amount
            $ret_string     .= "<div id='eme-payment-price-info' class='eme-payment-price-info'>" . sprintf( esc_html__( 'The amount to pay is %s', 'events-made-easy' ), esc_html( $localized_price ) ) . '</div>';
        }
    }

    // if "submit immediately": we show the button text, since the rest of the div is hidden
    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg_in_use ) ) {
        $button_above = get_option( 'eme_' . $pg_in_use . '_button_above' );
        $above_text   = eme_replace_payment_gateway_placeholders( $button_above, $pg_in_use, $total_price, $cur, $vat_pct );
        if ( !eme_is_empty_string( $above_text ) ) {
            $ret_string .= "<div id='eme-payment-formtext-header' class='eme-message-success eme-rsvp-message-success'>";
            $ret_string .= $above_text;
            $ret_string .= '</div>';
        }
    }
    $ret_string .= "<div id='eme-payment-form' class='eme-payment-form $hidden_class'>";
    $is_multi    = 0;
    $pgs         = eme_configured_pgs_descriptions();
    foreach ( $pgs as $pg => $value ) {
        if ( isset($eme_fs_options['payment_gateways']) && in_array($pg, $eme_fs_options['payment_gateways']) ) {
            if ( eme_is_offline_pg( $pg ) ) {
                $eme_offline_format = get_option( 'eme_offline_payment' );
                $result      = eme_replace_event_placeholders( $eme_offline_format, $event );
                $ret_string .= "<div id='eme-payment-offline' class='eme-payment-offline'>";
                $ret_string .= $result;
                $ret_string .= '</div>';
            } else {
                $func = 'eme_payment_form_' . $pg ;
                if ( function_exists( $func ) ) {
                    $pg_form     = $func( $event['event_name'], $payment, $total_price, $cur, $is_multi );
                    $ret_string .= eme_replace_payment_gateway_placeholders( $pg_form, $pg, $total_price, $cur, $vat_pct );
                    if ( $eme_pg_submit_immediately && ! eme_pg_is_inline( $pg ) ) {
                        $waitperiod  = intval( get_option( 'eme_payment_redirect_wait' ) ) * 1000;
                        // wp_add_inline_script is not working for ajax executed code
                        $ret_string .= '<script type="text/javascript">
                                setTimeout(function() {
                                    const form = document.getElementById("eme_' . $pg . '_form");
                                    if (form) {
                                        form.submit();
                                    }
                                }, ' . (int)$waitperiod . ');
                            </script>';
                    }
                }
            }
        }
    }
    $ret_string .= '</div>';

    if ( ! $eme_pg_submit_immediately || $standalone ) {
        $eme_payment_form_footer_format = get_option( 'eme_fs_payment_form_footer_format' );
        if ( !eme_is_empty_string( $eme_payment_form_footer_format ) ) {
            $result      = eme_replace_event_placeholders( $eme_payment_form_footer_format, $event );
            $ret_string .= "<div id='eme-payment-formtext' class='eme-payment-formtext'>";
            $ret_string .= $result;
            $ret_string .= '</div>';
        }
    }
    return $ret_string;
}

function eme_payment_allowed_to_pay( $payment_info, $gateway = null ) {
    // backwards compatible: if the first arg is not an payment array, it is the payment id
    if (!is_array($payment_info)) {
        $payment = eme_get_payment($payment_info);
    } else {
        $payment = $payment_info;
    }
    // avoid that people pay again after pressing "back" and arriving on the payment form again
    if ( empty( $payment ) ) {
        return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Nothing linked to this payment id', 'events-made-easy' ) . '</div>';
    }
    $payment_id = $payment['id'];
    if ( $payment['target'] == 'member' ) {
        $member = eme_get_member_by_paymentid( $payment_id );
        if ( empty( $member ) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No member found', 'events-made-easy' ) . '</div>';
        }
        $membership = eme_get_membership( $member['membership_id'] );
        if ( empty( $membership ) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No membership found', 'events-made-easy' ) . '</div>';
        }
        if ( ! eme_membership_has_pgs_configured( $membership ) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No payment method allowed', 'events-made-easy' ) . '</div>';
        }
        if ( $gateway && ! eme_membership_has_pg_configured( $membership, $gateway) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment method not allowed', 'events-made-easy' ) . '</div>';
        }
        return eme_check_member_allowed_to_pay( $member, $membership );
    } elseif ( $payment['target'] == 'fs_event' ) {
        // events are simple :-)
        $event = eme_get_event( $payment['related_id'] );
        if ( empty( $event ) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No event found', 'events-made-easy' ) . '</div>';
        }
        if ( ! eme_fs_event_has_pgs_configured() ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No payment method allowed', 'events-made-easy' ) . '</div>';
        }
        if ( $gateway && ! eme_fs_event_has_pg_configured( $gateway) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment method not allowed', 'events-made-easy' ) . '</div>';
        }
        if (empty($payment['pg_handled']) && $event['event_status'] == EME_EVENT_STATUS_FS_DRAFT ) {
            return '';
        } else { 
            $message = get_option( 'eme_payment_booking_already_paid_format' );
            return "<div class='eme-already-paid'>" . $message . '</div>';
        }
    } else {
        // Include trashed bookings so we can distinguish "payment exists but its
        // bookings were trashed" from "no bookings at all", and so the event-status
        // check below can actually fire for trashed events.
        $bookings = eme_get_bookings_by_paymentid( $payment_id, 1 );
        if ( empty( $bookings ) ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No bookings found', 'events-made-easy' ) . '</div>';
        }

        $active_bookings = 0;
        foreach ( $bookings as $booking ) {
            // A trashed booking means the user cancelled it; it should not block
            // payment for the remaining active bookings of the same payment.
            if ( $booking['status'] == EME_RSVP_STATUS_TRASH ) {
                continue;
            }
            $active_bookings++;

            $event = eme_get_event( $booking['event_id'] );
            if ( empty( $event ) || $event['event_status'] == EME_EVENT_STATUS_TRASH ) {
                return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'The event linked to this payment has been cancelled, payment is no longer possible.', 'events-made-easy' ) . '</div>';
            }
            if ( ! eme_event_has_pgs_configured( $event ) ) {
                return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'No payment method allowed', 'events-made-easy' ) . '</div>';
            }
            if ( $gateway && ! eme_event_has_pg_configured( $event, $gateway) ) {
                return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Payment method not allowed', 'events-made-easy' ) . '</div>';
            }
            if ( ! eme_is_event_rsvp_allowed( $event ) ) {
                return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'Bookings for this event are disabled, payment is no longer possible.', 'events-made-easy' ) . '</div>';
            }
        }

        // All bookings for this payment are trashed: treat as cancelled.
        if ( $active_bookings === 0 ) {
            return "<div class='eme-message-error eme-rsvp-message-error'>" . __( 'The bookings linked to this payment have been cancelled, payment is no longer possible.', 'events-made-easy' ) . '</div>';
        }

        $payment_paid = eme_get_payment_paid( $payment );
        if ( $payment_paid ) {
            $message = get_option( 'eme_payment_booking_already_paid_format' );
            return "<div class='eme-already-paid'>" . $message . '</div>';
        }
    }
    return '';
}

function eme_payment_gateway_total( $price, $cur, $gateway ) {
    $price                          += eme_payment_gateway_extra_charge( $price, $gateway );
    $eme_zero_decimal_currencies_arr = eme_zero_decimal_currencies();
    if ( in_array( $cur, $eme_zero_decimal_currencies_arr ) ) {
        $price = intval( $price );
    } else {
        if ( $gateway == 'stripe' ) {
            $price *= 100;
        }
        if ( $gateway == 'bancontactwero' ) {
            $price *= 100;
        }
        if ( $gateway == 'fondy' ) {
            $price *= 100;
        }
    }
    if ( has_filter( 'eme_payment_gateway_change_total' ) ) {
        $price = apply_filters( 'eme_payment_gateway_change_total', $price, $gateway );
    }
    return $price;
}

function eme_payment_gateway_extra_charge( $price, $gateway ) {
    if ( empty( $gateway ) ) {
        return 0;
    }

    $extra  = get_option( 'eme_' . $gateway . '_cost' );
    $result = 0;
    if ( $extra ) {
        if ( strstr( $extra, '%' ) ) {
            $extra   = floatval(str_replace( '%', '', $extra ));
            $result += sprintf( '%01.2f', $price * $extra / 100 );
        } else {
            $result += sprintf( '%01.2f', $extra );
        }
    }
    $extra = get_option( 'eme_' . $gateway . '_cost2' );
    if ( $extra ) {
        if ( strstr( $extra, '%' ) ) {
            $extra   = floatval(str_replace( '%', '', $extra ));
            $result += sprintf( '%01.2f', $price * $extra / 100 );
        } else {
            $result += sprintf( '%01.2f', $extra );
        }
    }
    if ( has_filter( 'eme_payment_gateway_extra_cost' ) ) {
        $result += apply_filters( 'eme_payment_gateway_extra_cost', $price, $gateway );
    }
    return $result;
}

// Gateway totals use the provider's own units.
function eme_payment_amount_is_sufficient( $received, $expected ) {
    if ( ! is_numeric( $received ) || ! is_numeric( $expected ) ) {
        return false;
    }
    $received = (float) $received;
    $expected = (float) $expected;
    return is_finite( $received ) && is_finite( $expected ) &&
        $received >= 0 && $expected >= 0 &&
        $received >= $expected - 0.01;
}

function eme_payment_currency( $payment ) {
    $default_currency = get_option( 'eme_default_currency' );
    if ( empty( $payment ) || ! is_array( $payment ) ) {
        return $default_currency;
    }
    // currently payment has no currency notion
    //if ( ! empty( $payment['currency'] ) && is_string( $payment['currency'] ) ) {
    //    return $payment['currency'];
    //}

    $target     = $payment['target'] ?? '';
    $payment_id = intval( $payment['id'] ?? 0 );
    if ( $target === 'member' && $payment_id ) {
        $member = eme_get_member_by_paymentid( $payment_id );
        if ( ! empty( $member['membership_id'] ) ) {
            $membership = eme_get_membership( $member['membership_id'] );
            if ( ! empty( $membership['properties']['currency'] ) ) {
                return $membership['properties']['currency'];
            }
        }
    } elseif ( $target === 'fs_event' ) {
        $eme_fs_options = get_option( 'eme_fs' );
        if ( ! empty( $eme_fs_options['currency'] ) ) {
            return $eme_fs_options['currency'];
        }
    } elseif ( $payment_id ) {
        $booking_ids = eme_get_payment_booking_ids( $payment_id );
        if ( ! empty( $booking_ids ) ) {
            $booking = eme_get_booking( $booking_ids[0] );
            if ( ! empty( $booking['event_id'] ) ) {
                $event = eme_get_event( $booking['event_id'] );
                if ( ! empty( $event['currency'] ) ) {
                    return $event['currency'];
                }
            }
        }
    }
    return $default_currency;
}

function eme_payment_currency_matches( $received, $expected ) {
    return is_string( $received ) && is_string( $expected ) &&
        strcasecmp( $received, $expected ) === 0;
}

function eme_payment_charge_guard( $payment, $gateway ) {
    if ( empty( eme_payment_allowed_to_pay( $payment, $gateway ) ) ) {
        // empty means all is ok, ready to receive payment
        return;
    }
    $url = eme_payment_url( $payment );
    // Since we got here, the mentioned gateway got removed
    // We'll redirect back to the payment form and add an indication to the url
    //    but we'll only add the indication about the removed gatateway 
    //    if another payment method is still present (to keep the url as clean as possible)
    //    Removing this is not bad, but leave the call for UX reasons
    if ( empty( eme_payment_allowed_to_pay( $payment ) ) ) {
        $url = add_query_arg( 'eme_pg_na', 1, $url );
    }
    wp_safe_redirect( $url );
    exit;
}

function eme_payment_fail_message( $resultcode ) {
    $resultcode = intval( $resultcode );
    if ( $resultcode == 2 ) {
        return __( 'The payment provider is temporarily unavailable. Please try again later or contact the site owner.', 'events-made-easy' );
    }
    if ( $resultcode == 3 ) {
        return __( 'The payment request is invalid or has expired. Please start again.', 'events-made-easy' );
    }
    if ( $resultcode == 4 ) {
        return __( 'The payment link is no longer valid. Please start again.', 'events-made-easy' );
    }
    return __( 'Payment failed, please try again.', 'events-made-easy' );
}

function eme_payment_maybe_notify_error( $gateway, $resultcode, $log_message ) {
    $resultcode = intval( $resultcode );
    if ( ! in_array( $resultcode, [ 1, 2 ], true ) || eme_is_empty_string( $log_message ) ) {
        return;
    }
    // default interval: once every hour
    $interval = intval( apply_filters( 'eme_payment_error_mail_interval', 60 * MINUTE_IN_SECONDS ) );
    if ( $interval < 1 || get_transient( 'eme_payment_error_mail' ) ) {
        return;
    }
    $to = apply_filters( 'eme_payment_error_mail_recipient', get_option( 'admin_email' ) );
    if ( ! eme_is_email( $to ) ) {
        return;
    }
    set_transient( 'eme_payment_error_mail', time(), $interval );
    // translators: %s is the payment gateway name
    $subject = sprintf( __( 'EME payment error: %s', 'events-made-easy' ), $gateway );
    $body    = sprintf(
        /* translators: 1: site URL, 2: payment gateway name, 3: error result code, 4: error text message, 5: notification interval in minutes */
        __( "A payment error occurred on %1\$s.\n\nGateway: %2\$s\nResult code: %3\$d\nError: %4\$s\n\nSimilar errors are logged on the server; further notification emails are limited to one every %5\$d minutes.", 'events-made-easy' ),
        home_url(),
        $gateway,
        $resultcode,
        $log_message,
        max( 1, intval( ceil( $interval / MINUTE_IN_SECONDS ) ) )
    );
    eme_send_mail( $subject, esc_html( $body ), $to );
}

function eme_payment_charge_abort( $payment, $gateway, $resultcode = 1, $log_message = '' ) {
    if ( ! eme_is_empty_string( $log_message ) ) {
        error_log( "EME $gateway: $log_message" );
        eme_payment_maybe_notify_error( $gateway, $resultcode, $log_message );
    }
    if ( empty( $payment ) ) {
        $url = add_query_arg( 'eme_pmt_err', intval( $resultcode ), eme_get_events_page() );
        wp_safe_redirect( $url );
        exit;
    }
    wp_safe_redirect( eme_payment_return_url( $payment, intval( $resultcode ) ) );
    exit;
}

function eme_payment_form_webmoney( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway            = 'webmoney';
    $eme_webmoney_purse = get_option( 'eme_webmoney_purse' );
    if ( ! $eme_webmoney_purse ) {
        return;
    }

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $payment_id = $payment['id'];

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    // webmoney api does this itself
    // $button_label=htmlentities($button_label);
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_worldpay( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway             = 'worldpay';
    $worldpay_instid     = get_option( 'eme_worldpay_instid' );
    $worldpay_md5_secret = get_option( 'eme_worldpay_md5_secret' );
    if ( ! $worldpay_instid ) {
        return;
    }

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $payment_id = $payment['id'];

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_opayo( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway     = 'opayo';
    $vendor_name = get_option( 'eme_opayo_vendor_name' );
    if ( ! $vendor_name ) {
        return;
    }

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $payment_id = $payment['id'];

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

// javascript for the Braintree Hosted Fields checkout
function eme_braintree_hostedfields_js( $clientToken, $selected_fields ) {
    $fields = [];
    foreach ( $selected_fields as $field ) {
        $fields[ $field ] = [ 'container' => '#eme-bt-' . $field ];
    }
    if ( isset( $fields['cvv'] ) ) {
        $fields['cvv']['placeholder'] = '123';
    }
    if ( isset( $fields['expirationDate'] ) ) {
        $fields['expirationDate']['placeholder'] = 'MM/YY';
    }
    if ( isset( $fields['number'] ) ) {
        $fields['number']['placeholder'] = '4111 1111 1111 1111';
    }
    $js = <<<'JS'
<script type="text/javascript">
(function () {
    function load(name, callback) {
        var s = document.createElement("script");
        s.src = "https://js.braintreegateway.com/web/__VERSION__/js/" + name + ".min.js";
        s.onload = callback;
        s.onerror = function () { console.error("Failed to load Braintree " + name); };
        document.head.appendChild(s);
    }
    load("client", function () {
        load("hosted-fields", function () {
            braintree.client.create({ authorization: __TOKEN__ }, function (clientErr, client) {
                if (clientErr) { console.error(clientErr); return; }
                braintree.hostedFields.create({
                    client: client,
                    styles: {
                        'input': { 'font-size': '1rem' },
                        'input.invalid': { 'color': 'red' },
                        'input.valid': { 'color': 'green' }
                    },
                    fields: __FIELDS__
                }, function (hfErr, hostedFields) {
                    if (hfErr) { console.error(hfErr); return; }
                    var button = document.getElementById("braintree_submit_button");
                    var message = document.getElementById("eme-bt-error");
                    button.disabled = false;
                    button.addEventListener("click", function (event) {
                        event.preventDefault();
                        button.disabled = true;
                        message.textContent = "";
                        hostedFields.tokenize(function (tokenizeErr, payload) {
                            if (tokenizeErr) {
                                console.error(tokenizeErr);
                                message.textContent = __ERROR__;
                                button.disabled = false;
                                return;
                            }
                            document.getElementById("braintree_nonce").value = payload.nonce;
                            document.getElementById("eme_braintree_form").submit();
                        });
                    });
                });
            });
        });
    });
})();
</script>
JS;
    return strtr(
        $js,
        [
            '__VERSION__' => EME_BRAINTREE_JS_VERSION,
            '__TOKEN__'   => wp_json_encode( $clientToken ),
            '__FIELDS__'  => wp_json_encode( $fields ),
            '__ERROR__'   => wp_json_encode( __( 'Please check your card details and try again.', 'events-made-easy' ) ),
        ]
    );
}

function eme_payment_form_braintree( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway                   = 'braintree';
    require_once EME_PLUGIN_DIR . 'payment_gateways/braintree/braintree-api.php';
    $braintree_cfg = eme_braintree_config();
    if ( ! $braintree_cfg ) {
        return '';
    }
    try {
        // note: the root element of this request is 'client_token' (underscore), not dash-case like the others
        $token_result = eme_braintree_request( 'POST', '/client_token', $braintree_cfg, 'client_token', [ 'version' => 2 ] );
    } catch ( Exception $e ) {
        error_log( 'EME braintree client token error: ' . $e->getMessage() );
        return '';
    }
    $clientToken = $token_result['client_token']['value'] ?? '';
    if ( empty( $clientToken ) ) {
        error_log( 'EME braintree client token error: ' . eme_braintree_error_message( $token_result ) );
        return '';
    }

    $price            = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link = eme_get_events_page();
    $payment_id       = $payment['id'];

    $quantity = 1;

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    // the containers for the Hosted Fields (they need a height)
    $bt_labels          = eme_braintree_hostedfields_available();
    $bt_selected_fields = eme_braintree_hostedfields_selected();
    $bt_fields          = "";
    foreach ( $bt_selected_fields as $bt_field ) {
        $bt_fields .= "<label for='eme-bt-$bt_field'>" . esc_html( $bt_labels[ $bt_field ] ) . "</label><div id='eme-bt-$bt_field' class='eme-bt-field'></div>";
    }
    $bt_fields .= "<div id='eme-bt-error' role='alert' style='color:#d63638'></div>";

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
        $bt_fields
        <input type='hidden' name='payment_id' value='$payment_id'>
        <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
        <input type='hidden' name='eme_multibooking' value='$multi_booking'>
        <input type='hidden' name='braintree_nonce' id='braintree_nonce'>
        <input type='hidden' name='price' value='$price'>
        <input type='hidden' name='cur' value='$cur'>
    ";
    $form_html .= wp_nonce_field( "eme_braintree_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );

    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' alt='$button_label' title='$button_label' src='$button_img_url' id='braintree_submit_button' class='button-primary eme_submit_button' disabled><br>";
    } else {
        $form_html .= "<input type='button' value='$button_label' id='braintree_submit_button' class='button-primary eme_submit_button' disabled><br>";
    }
    // wp_add_inline_script is not working for ajax executed code
    $form_html .= '</form>' . eme_braintree_hostedfields_js( $clientToken, $bt_selected_fields );
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_sumup( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway                 = 'sumup';
    $eme_sumup_api_key       = get_option( 'eme_sumup_api_key' );
    $eme_sumup_merchant_code = get_option( 'eme_sumup_merchant_code' );
    if ( empty( $eme_sumup_api_key ) || empty( $eme_sumup_merchant_code ) ) {
        return;
    }

    $price             = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link  = eme_get_events_page();
    $payment_id        = $payment['id'];
    $return_link       = eme_payment_return_url( $payment, $gateway );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );
    $description = wp_strip_all_tags( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    // webmoney api does this itself
    // $button_label=htmlentities($button_label);
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    require_once EME_PLUGIN_DIR . 'payment_gateways/sumup/sumup-api.php';
    try {
        // first check if checkout doesn't exist already
        $existing = eme_sumup_request( 'GET', 'v0.1/checkouts', [ 'checkout_reference' => (string) $payment['id'] ], $eme_sumup_api_key );
        if ( is_array( $existing ) && ! empty( $existing[0] ) ) {
            $checkout = $existing[0];
            if ( ( $checkout->status ?? '' ) === 'PAID' ) {
                $message = get_option( 'eme_payment_booking_already_paid_format' );
                return "<div class='eme-already-paid'>" . $message . '</div>';
            }
        } else {
            $checkout = eme_sumup_request(
                'POST',
                'v0.1/checkouts',
                [
                    'checkout_reference' => (string) $payment['id'],
                    'amount'             => (float) $price,
                    'currency'           => $cur,
                    'merchant_code'      => $eme_sumup_merchant_code,
                    'description'        => $description,
                    'return_url'         => $notification_link,
                    'redirect_url'       => $return_link,
                ],
                $eme_sumup_api_key
            );
        }
        $checkoutId = $checkout->id ?? '';
        if ( empty( $checkoutId ) ) {
            error_log( 'EME SumUp API error: no checkout id in response' );
            return "<div class='eme-message-error eme-rsvp-message-error'>" . esc_html__( 'The SumUp payment could not be initialized.', 'events-made-easy' ) . '</div>';
        }
        //  pass the $checkoutId to the front-end to be processed
    } catch ( \Throwable $e ) {
        error_log( 'EME SumUp API error: ' . $e->getMessage() );
        return "<div class='eme-message-error eme-rsvp-message-error'>" . esc_html__( 'The SumUp payment could not be initialized.', 'events-made-easy' ) . '</div>';
    }

    eme_update_payment_pg_pid( $payment['id'], $checkoutId );

    // wp_add_inline_script is not working for ajax executed code
    $form_html  = $button_above;
    $form_html .= '
    <div id="sumup-card"></div>
    <script type="text/javascript" src="https://gateway.sumup.com/gateway/ecom/card/v2/sdk.js" ></script>
    <script type="text/javascript">
        SumUpCard.mount({
            checkoutId: "' . $checkoutId . '",
            onResponse: function (type, body) {
                if (type == "success" || type == "error") {
                    window.location.href = body.redirect_url;
                }
            },
        });
    </script>';

    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_stripe( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway               = 'stripe';
    $eme_stripe_private_key = get_option( 'eme_stripe_private_key' );
    if ( empty( $eme_stripe_private_key ) ) {
        return;
    }

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    // gateway doesn't like the single quotes
    $description = str_replace( "'", '', $description );
    $description = esc_html( $description );

    $price            = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link = eme_get_events_page();
    $payment_id       = $payment['id'];

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_fdgg( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway    = 'fdgg';
    $store_name = get_option( 'eme_fdgg_store_name' );
    if ( ! $store_name ) {
        return;
    }

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $payment_id = $payment['id'];

    // we add the next lines to be conform with the others, but fdgg ignores the description
    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );
    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_instamojo( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway              = 'instamojo';
    $instamojo_key        = get_option( 'eme_instamojo_key' );
    $instamojo_auth_token = get_option( 'eme_instamojo_auth_token' );
    if ( ! $instamojo_key || ! $instamojo_auth_token ) {
        return;
    }

    $price             = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link  = eme_get_events_page();
    $payment_id        = $payment['id'];
    $return_link       = eme_payment_return_url( $payment, $gateway );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );
    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= $button_below;
    $form_html .= '</form>';
    return $form_html;
}

function eme_payment_form_mollie( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway        = 'mollie';
    $mollie_api_key = get_option( 'eme_mollie_api_key' );
    if ( ! $mollie_api_key ) {
        return;
    }

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    // gateway doesn't like the single quotes
    $description = str_replace( "'", '', $description );
    $description = esc_html( $description );

    $price            = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link = eme_get_events_page();
    $payment_id       = $payment['id'];

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_bancontactwero( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway = 'bancontactwero';
    $api_key = get_option( 'eme_bancontactwero_api_key' );
    if ( ! $api_key ) {
        return;
    }

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking, true );

    // gateway doesn't like the single quotes
    $description = str_replace( "'", '', $description );
    $description = esc_html( $description );

    $price            = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link = eme_get_events_page();
    $payment_id       = $payment['id'];

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_bancontactwero_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_paypal( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway             = 'paypal';
    $eme_paypal_clientid = get_option( 'eme_paypal_clientid' );
    $eme_paypal_secret   = get_option( 'eme_paypal_secret' );
    if ( ! $eme_paypal_clientid || ! $eme_paypal_secret ) {
        return;
    }

    $price            = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $events_page_link = eme_get_events_page();
    $payment_id       = $payment['id'];
    // $success_link = eme_payment_return_url($payment,'paypal');
    // $fail_link = eme_payment_return_url($payment,1);
    // $notification_link = add_query_arg( ['eme_eventAction'=>'paypal_notification'],$events_page_link);

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_paypal_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_legacypaypal( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway             = 'legacypaypal';
    $eme_paypal_business = get_option( 'eme_legacypaypal_business' );
    if ( ! $eme_paypal_business ) {
        return;
    }

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );
    $payment_id = $payment['id'];

    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    $description = esc_html( $description );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_mercadopago( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway = 'mercadopago';
    require_once EME_PLUGIN_DIR . 'payment_gateways/mercadopago/mercadopago-api.php';
    if ( ! eme_mercadopago_access_token() ) {
        return;
    }

    $payment_id  = $payment['id'];
    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );
    $description = esc_html( $description );

    $price = eme_payment_gateway_total( $baseprice, $cur, $gateway );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>
   <input type='hidden' name='payment_id' value='$payment_id'>
   <input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>
   <input type='hidden' name='description' value='$description'>
   <input type='hidden' name='price' value='$price'>
   <input type='hidden' name='cur' value='$cur'>
   ";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_{$gateway}_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

function eme_payment_form_fondy( $item_name, $payment, $baseprice, $cur, $multi_booking = 0 ) {
    $gateway = 'fondy';

    $merchant_id = get_option( "eme_{$gateway}_merchant_id" );
    $secret_key  = get_option( "eme_{$gateway}_secret_key" );
    if ( ! $merchant_id || ! $secret_key ) {
        return;
    }

    $payment_id = $payment['id'];
    $description = eme_get_payment_desc( $item_name, $payment, $gateway, $multi_booking );

    // gateway doesn't like the single quotes
    $description = str_replace( "'", '', $description );
    $description = esc_html( $description );

    $price      = eme_payment_gateway_total( $baseprice, $cur, $gateway );

    $button_above = get_option( 'eme_' . $gateway . '_button_above' );
    $button_label = get_option( 'eme_' . $gateway . '_button_label' );
    if ( empty( $button_label ) ) {
        $button_label = $gateway;
    }
    $button_label   = htmlentities( $button_label );
    $button_below   = get_option( 'eme_' . $gateway . '_button_below' );
    $button_img_url = get_option( 'eme_' . $gateway . '_button_img_url' );
    if ( ! empty( $button_img_url ) ) {
        $data_logo = "data-logo='$button_img_url'";
    } else {
        $data_logo = '';
    }

    $form_html  = $button_above;
    $form_html .= "<form action='' method='post' name='eme_{$gateway}_form' id='eme_{$gateway}_form'>";
    $form_html .= "<input type='hidden' name='payment_id' value='$payment_id'>";
    $form_html .= "<input type='hidden' name='eme_eventAction' value='{$gateway}_charge'>";
    $form_html .= "<input type='hidden' name='description' value='$description'>";
    $form_html .= "<input type='hidden' name='price' value='$price'>";
    $form_html .= "<input type='hidden' name='cur' value='$cur'>";
    if ( ! empty( $button_img_url ) ) {
        $form_html .= "<input type='image' src='$button_img_url' alt='$button_label' title='$button_label' class='button-primary eme_submit_button'><br>";
    } else {
        $form_html .= "<input type='submit' value='$button_label' class='button-primary eme_submit_button'><br>";
    }
    $form_html .= wp_nonce_field( "eme_fondy_{$payment_id}_{$price}_{$cur}", "eme_{$gateway}_nonce", false, false );
    $form_html .= '</form>';
    $form_html .= $button_below;
    return $form_html;
}

// The eme_complete_transaction_* functions return 'paid', 'pending' (money on its way, final result
// arrives via the gateway notification) or 'failed'
function eme_complete_transaction_instamojo( $payment ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/instamojo/instamojo-api.php';
    $gateway              = 'instamojo';
    $instamojo_key        = get_option( 'eme_instamojo_key' );
    $instamojo_auth_token = get_option( 'eme_instamojo_auth_token' );
    $mode                 = get_option( 'eme_instamojo_env' );
    if ( empty( $instamojo_key ) || empty( $instamojo_auth_token ) ) {
        return 'failed';
    }

    $instamojo_requestid = isset( $_GET['payment_request_id'] ) && is_string( $_GET['payment_request_id'] ) ? eme_sanitize_request( $_GET['payment_request_id'] ) : '';
    $instamojo_paymentid = isset( $_GET['payment_id'] ) && is_string( $_GET['payment_id'] ) ? eme_sanitize_request( $_GET['payment_id'] ) : '';
    if ( empty( $instamojo_requestid ) || empty( $instamojo_paymentid ) ) {
        return 'failed';
    }
    // small sanity check
    if ( (string) $instamojo_requestid !== (string) $payment['pg_pid'] ) {
        return 'failed';
    }
    // now check the state
    try {
        $response          = eme_instamojo_request( 'GET', 'payment-requests/' . rawurlencode( $instamojo_requestid ) . '/' . rawurlencode( $instamojo_paymentid ) . '/', [], $instamojo_key, $instamojo_auth_token, $mode );
        $payment_request   = $response->payment_request ?? null;
        $instamojo_payment = $payment_request->payment ?? ( $response->payment ?? null );
        if ( is_object( $instamojo_payment ) && ( $instamojo_payment->status ?? '' ) === 'Credit' ) {
            $expected_cur   = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
            if ( ! empty( $instamojo_payment->currency ) && ! eme_payment_currency_matches( $instamojo_payment->currency, $expected_cur ) ) {
                error_log( 'EME complete_transaction_instamojo currency mismatch' );
                return 'failed';
            }
            $amount_paid = floatval( $instamojo_payment->amount ?? 0 );
            if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
                error_log( "EME instamojo completion price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
                return 'failed';
            }
            $paid_payment_id = $instamojo_payment->payment_id ?? ( $instamojo_payment->id ?? $instamojo_paymentid );
            if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $paid_payment_id ) ) {
                return 'failed';
            }
            return 'paid';
        }
    } catch ( \Throwable $e ) {
        error_log( 'EME Instamojo completion error: ' . $e->getMessage() );
        return 'failed';
    }
    return 'failed';
}

function eme_complete_transaction_sumup( $payment ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/sumup/sumup-api.php';
    $gateway = 'sumup';
    $api_key = get_option( 'eme_sumup_api_key' );
    if ( empty( $api_key ) ) {
        return 'failed';
    }

    $checkout_id = $payment['pg_pid'];
    try {
        $checkout = eme_sumup_request( 'GET', 'v0.1/checkouts/' . rawurlencode( $checkout_id ), [], $api_key );
    } catch ( \Throwable $e ) {
        error_log( 'EME SumUp completion error: ' . $e->getMessage() );
        return 'failed';
    }
    if ( ( $checkout->status ?? '' ) === 'PAID' ) {
            $expected_cur = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
            if ( ! eme_payment_currency_matches( $checkout->currency ?? null, $expected_cur ) ) {
                error_log( 'EME complete_transaction_sumup currency mismatch' );
                return 'failed';
            }
            $amount_paid = floatval( $checkout->amount );
            if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
                error_log( "EME sumup completion price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
                return 'failed';
            }
            if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $checkout_id ) ) {
                return 'failed';
            }
            return 'paid';
    }
    return 'failed';
}

function eme_complete_transaction_mercadopago( $payment ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/mercadopago/mercadopago-api.php';
    $gateway      = 'mercadopago';
    $access_token = eme_mercadopago_access_token();
    if ( empty( $access_token ) ) {
        return 'failed';
    }

    try {
        $search = eme_mercadopago_request(
            'GET',
            'v1/payments/search',
            [
                'external_reference' => (string) $payment['id'],
                'limit'              => 100,
            ],
            $access_token
        );
    } catch ( \Throwable $e ) {
        error_log( 'EME MercadoPago completion error: ' . $e->getMessage() );
        return 'failed';
    }

    $paid_amount           = 0;
    $mercadopago_paymentid = '';
    $pending               = false;
    $currency_ok           = true;
    $expected_cur          = eme_payment_currency( $payment );
    $expected_price        = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
    foreach ( ( $search->results ?? [] ) as $mercadopago_payment ) {
        if ( (string) ( $mercadopago_payment->external_reference ?? '' ) !== (string) $payment['id'] ) {
            continue;
        }
        $status = $mercadopago_payment->status ?? '';
        if ( $status === 'approved' ) {
            if ( ! eme_payment_currency_matches( $mercadopago_payment->currency_id ?? null, $expected_cur ) ) {
                $currency_ok = false;
                break;
            }
            $paid_amount          += floatval( $mercadopago_payment->transaction_amount ?? 0 );
            $mercadopago_paymentid = $mercadopago_payment->id ?? '';
        } elseif ( in_array( $status, [ 'pending', 'in_process', 'authorized' ], true ) ) {
            $pending = true;
        }
    }
    if ( ! $currency_ok ) {
        error_log( 'EME complete_transaction_mercadopago currency mismatch' );
        return 'failed';
    }
    if ( $paid_amount > 0 ) {
        if ( ! eme_payment_amount_is_sufficient( $paid_amount, $expected_price ) ) {
            error_log( "EME mercadopago completion price mismatch for payment {$payment['id']}: paid $paid_amount, expected $expected_price" );
            return 'failed';
        }
        if ( empty( $mercadopago_paymentid ) || ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $mercadopago_paymentid ) ) {
            return 'failed';
        }
        return 'paid';
    }
    if ( $pending ) {
        return 'pending';
    }
    return 'failed';
}

function eme_complete_transaction_stripe( $payment ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/stripe/stripe-api.php';
    $gateway = 'stripe';
    $eme_stripe_private_key = get_option( 'eme_stripe_private_key' );

    $stripe_sessionid = $payment['pg_pid'];
    try {
        $stripe_session = eme_stripe_request( 'GET', 'checkout/sessions/' . rawurlencode( $stripe_sessionid ), [], $eme_stripe_private_key );
    } catch ( Exception $e ) {
        return 'failed';
    }
    // we don't trust the payment given, we use the one in the session from stripe
    $payment_id   = $stripe_session->client_reference_id;
    $stripe_pi_id = $stripe_session->payment_intent;
    if ( $payment_id == $payment['id'] && ! empty( $stripe_pi_id ) ) {
        try {
            $stripe_pi = eme_stripe_request( 'GET', 'payment_intents/' . rawurlencode( $stripe_pi_id ), [], $eme_stripe_private_key );
        } catch ( Exception $e ) {
            return 'failed';
        }
        // delayed notification methods (e.g. SEPA debit): the checkout is done but the money is still on its way,
        // the final result arrives via checkout.session.async_payment_succeeded
        if ( $stripe_pi->status == 'processing' ) {
            return 'pending';
        }
        if ( $stripe_pi->status == 'succeeded' ) {
            $expected_cur = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
            if ( ! eme_payment_currency_matches( $stripe_session->currency ?? null, $expected_cur ) ) {
                error_log( 'EME complete_transaction_stripe currency mismatch' );
                return 'failed';
            }
            $amount_paid = $stripe_session->amount_total;
            if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
                error_log( "EME stripe completion price mismatch for payment $payment_id: paid $amount_paid, expected $expected_price" );
                return 'failed';
            }
            // we store the payment intent id, so we can refund later
            if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $stripe_pi_id ) ) {
                return 'failed';
            }
            return 'paid';
        }
    }
    return 'failed';
}

// Captures a PayPal order and marks the payment paid only when both the order
// and the capture are COMPLETED. PayPal docs note a COMPLETED order can still
// have a PENDING capture (e.g. under review or unsupported currency), so the
// capture status must also be checked before fulfilling the order.
// Returns 'paid', 'pending' (final result will arrive via the PAYMENT.CAPTURE.COMPLETED webhook) or 'failed'.
function eme_paypal_capture_payment( $payment ) {
    $gateway = 'paypal';
    if ( ! class_exists( 'EME_PayPal_Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/paypal/class_eme_paypal.php';
    }
    $client = new EME_PayPal_Client();
    if ( ! $client->is_configured() ) {
        return 'failed';
    }
    try {
        $paypal_orderid = $payment['pg_pid'];
        $response = $client->capture_order( $paypal_orderid );
        $capture = $response['purchase_units'][0]['payments']['captures'][0] ?? [];
        $capture_status = $capture['status'] ?? '';
        if ( $response['status'] !== 'COMPLETED' ) {
            return 'failed';
        }
        if ( $capture_status === 'PENDING' ) {
            return 'pending';
        }
        if ( $capture_status !== 'COMPLETED' ) {
            return 'failed';
        }
        $capture_id = $capture['id'] ?? $paypal_orderid;
        $capture_currency = $capture['amount']['currency_code'] ?? null;
        $amount_paid = $capture['amount']['value'] ?? null;
        $expected_cur = eme_payment_currency( $payment );
        $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
        if ( ! eme_payment_currency_matches( $capture_currency, $expected_cur ) ) {
            error_log( 'EME complete_transaction_paypal currency mismatch' );
            return 'failed';
        }
        if ( ! eme_payment_amount_is_sufficient( floatval( $amount_paid ), $expected_price ) ) {
            error_log( "EME paypal completion price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
            return 'failed';
        }
        if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $capture_id ) ) {
            return 'failed';
        }
        return 'paid';
    } catch ( Exception $e ) {
        error_log( 'PayPal capture error: ' . $e->getMessage() );
    }
    return 'failed';
}

function eme_complete_transaction_paypal( $payment ) {
    return eme_paypal_capture_payment( $payment );
}

function eme_notification_paypal() {
    $gateway = 'paypal';
    // require POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code( 403 );
        exit;
    }

    if ( ! class_exists( 'EME_PayPal_Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/paypal/class_eme_paypal.php';
    }
    $client = new EME_PayPal_Client();
    if ( ! $client->is_configured() ) {
        http_response_code( 403 );
        exit;
    }

    $payload = file_get_contents('php://input');
    $headers = getallheaders();

    try {
        if ( ! $client->verify_webhook_signature( $payload, $headers ) ) {
            http_response_code( 401 );
            exit;
        }
    } catch ( Exception $e ) {
        error_log( 'PayPal webhook verification error: ' . $e->getMessage() );
        http_response_code( 400 );
        exit;
    }

    $data = json_decode( $payload, true );
    if ( ! $data || empty( $data['event_type'] ) ) {
        http_response_code( 200 );
        exit;
    }

    $event_type = $data['event_type'];
    $resource   = $data['resource'] ?? [];

    $order_id         = null;
    $capture_id       = null;
    $capture_status   = null;
    $capture_currency = null;
    $amount_paid      = null;

    if ( $event_type === 'CHECKOUT.ORDER.APPROVED' ) {
        $order_id = $resource['id'] ?? null;
    } elseif ( in_array( $event_type, [ 'PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.DENIED' ], true ) ) {
        $capture_id       = $resource['id'] ?? null;
        $capture_status   = $resource['status'] ?? null;
        $capture_currency = $resource['amount']['currency_code'] ?? null;
        $amount_paid      = $resource['amount']['value'] ?? null;
        $order_id         = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
    }

    if ( ! $order_id ) {
        http_response_code( 200 );
        exit;
    }

    $payment = eme_get_payment_by_pg_pid( $order_id );
    if ( ! $payment ) {
        http_response_code( 200 );
        exit;
    }

    if ( $event_type === 'CHECKOUT.ORDER.APPROVED' ) {
        // pending capture: not an error, PAYMENT.CAPTURE.COMPLETED will follow, so don't make PayPal retry this one
        if ( eme_paypal_capture_payment( $payment ) === 'failed' ) {
            http_response_code( 402 );
            exit;
        }
    } elseif ( $event_type === 'PAYMENT.CAPTURE.COMPLETED' ) {
        if ( $capture_status === 'COMPLETED' ) {
            $expected_cur = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, 'paypal' );
            if ( ! eme_payment_currency_matches( $capture_currency, $expected_cur ) ) {
                error_log( 'EME complete_transaction_paypal currency mismatch' );
                http_response_code( 402 );
                exit;
            }
            if ( ! eme_payment_amount_is_sufficient( floatval( $amount_paid ), $expected_price ) ) {
                error_log( "EME paypal completion price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
                http_response_code( 402 );
                exit;
            }
            if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $capture_id ) ) {
                http_response_code( 402 );
                exit;
            }
        }
    } elseif ( $event_type === 'PAYMENT.CAPTURE.DENIED' ) {
        error_log( 'EME paypal capture denied for order ' . $order_id );
    }

    http_response_code( 200 );
    exit;
}

function eme_complete_transaction_fondy( $payment ) {
    $gateway = 'fondy';
    $eme_fondy_merchant_id = get_option( 'eme_fondy_merchant_id' );
    if ( ! $eme_fondy_merchant_id ) {
        return 'failed';
    }
    $eme_fondy_secret_key = get_option( 'eme_fondy_secret_key' );
    if ( ! $eme_fondy_secret_key ) {
        return 'failed';
    }

    require_once EME_PLUGIN_DIR . 'payment_gateways/fondy/fondy-api.php';

    $order_id = "ep-{$payment['id']}";
    try {
        $order = eme_fondy_request( 'status/order_id/', [ 'order_id' => $order_id ], $eme_fondy_merchant_id, $eme_fondy_secret_key );
    } catch ( Exception $e ) {
        error_log( 'EME complete_transaction_fondy API error: ' . $e->getMessage() );
        return 'failed';
    }

    if ( ( $order['order_status'] ?? '' ) == 'approved' ) {
        $expected_cur = eme_payment_currency( $payment );
        $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
        if ( ! eme_payment_currency_matches( $order['currency'] ?? null, $expected_cur ) ) {
            error_log( 'EME complete_transaction_fondy currency mismatch' );
            return 'failed';
        }
        $amount_paid = $order['amount'];
        if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
            error_log( "EME fondy completion price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
            return 'failed';
        }
        if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $order_id ) ) {
            return 'failed';
        }
        return 'paid';
    } else {
        return 'failed';
    }
}

function eme_notification_instamojo() {
    $gateway              = 'instamojo';
    $instamojo_key        = get_option( 'eme_instamojo_key' );
    $instamojo_auth_token = get_option( 'eme_instamojo_auth_token' );
    $instamojo_salt       = get_option( 'eme_instamojo_salt' );
    if ( empty( $instamojo_salt ) ) {
        http_response_code( 400 );
        return;
    }

    $instamojo_requestid = eme_sanitize_request( $_POST['payment_request_id'] ?? '' );
    $instamojo_paymentid = eme_sanitize_request( $_POST['payment_id'] ?? '' );
    if ( empty( $instamojo_requestid ) || empty( $instamojo_paymentid ) ) {
        http_response_code( 400 );
        return;
    }

    // code from https://docs.instamojo.com/docs/payments-api
    $data         = eme_sanitize_request( $_POST );
    $mac_provided = is_string( $data['mac'] ?? null ) ? $data['mac'] : '';  // Get the MAC from the POST data
    unset( $data['mac'] );  // Remove the MAC key from the data.
    ksort( $data, SORT_STRING | SORT_FLAG_CASE );
    $mac_calculated = hash_hmac( 'sha1', implode( '|', $data ), $instamojo_salt );
    if ( empty( $mac_provided ) || ! hash_equals( $mac_calculated, $mac_provided ) ) {
        http_response_code( 400 );
        return;
    }
    if ( ( $data['status'] ?? '' ) !== 'Credit' ) {
        return;
    }

    $payment = eme_get_payment_by_pg_pid( $instamojo_requestid );
    if ( empty( $payment ) ) {
        return;
    }
    $expected_cur   = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
    if ( ! empty( $data['currency'] ) && ! eme_payment_currency_matches( $data['currency'], $expected_cur ) ) {
        error_log( 'EME notification_instamojo currency mismatch' );
        return;
    }
    $instamojo_amount = floatval( $data['amount'] ?? 0 );
    if ( ! eme_payment_amount_is_sufficient( $instamojo_amount, $expected_price ) ) {
        error_log( "EME instamojo notification price mismatch for payment {$payment['id']}: paid $instamojo_amount, expected $expected_price" );
        return;
    }
    if ( ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $instamojo_paymentid ) ) {
        error_log( "EME instamojo notification could not mark payment {$payment['id']} as paid" );
    }
}

function eme_notification_mercadopago() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/mercadopago/mercadopago-api.php';
    $gateway      = 'mercadopago';
    $access_token = eme_mercadopago_access_token();
    if ( empty( $access_token ) ) {
        http_response_code( 403 );
        return;
    }

    // modern webhooks send JSON, IPN and sandbox notifications use query parameters
    $topic       = '';
    $resource_id = '';
    $payload     = @file_get_contents( 'php://input' );
    if ( is_string( $payload ) && $payload !== '' ) {
        $json = json_decode( $payload, true );
        if ( is_array( $json ) ) {
            $topic = $json['type'] ?? $json['topic'] ?? '';
            if ( isset( $json['data']['id'] ) ) {
                $resource_id = $json['data']['id'];
            } elseif ( isset( $json['data_id'] ) ) {
                $resource_id = $json['data_id'];
            } elseif ( isset( $json['id'] ) ) {
                $resource_id = $json['id'];
            }
        }
    }
    if ( empty( $topic ) ) {
        if ( isset( $_GET['topic'] ) && is_string( $_GET['topic'] ) ) {
            $topic = eme_sanitize_request( $_GET['topic'] );
        } elseif ( isset( $_GET['type'] ) && is_string( $_GET['type'] ) ) {
            $topic = eme_sanitize_request( $_GET['type'] );
        }
    } elseif ( is_string( $topic ) || is_int( $topic ) ) {
        $topic = eme_sanitize_request( (string) $topic );
    } else {
        $topic = '';
    }
    if ( empty( $resource_id ) ) {
        if ( isset( $_GET['id'] ) && is_string( $_GET['id'] ) ) {
            $resource_id = eme_sanitize_request( $_GET['id'] );
        } elseif ( isset( $_GET['data_id'] ) && is_string( $_GET['data_id'] ) ) {
            $resource_id = eme_sanitize_request( $_GET['data_id'] );
        } elseif ( isset( $_GET['data']['id'] ) && is_string( $_GET['data']['id'] ) ) {
            $resource_id = eme_sanitize_request( $_GET['data']['id'] );
        }
    } elseif ( is_string( $resource_id ) || is_int( $resource_id ) ) {
        $resource_id = eme_sanitize_request( (string) $resource_id );
    } else {
        $resource_id = '';
    }

    if ( ! in_array( $topic, [ 'payment', 'merchant_order' ], true ) ) {
        http_response_code( 200 );
        return;
    }
    if ( empty( $resource_id ) || ! ctype_digit( $resource_id ) ) {
        http_response_code( 400 );
        return;
    }

    if ( $topic === 'payment' ) {
        try {
            $mercadopago_payment = eme_mercadopago_request( 'GET', 'v1/payments/' . $resource_id, [], $access_token );
        } catch ( \Throwable $e ) {
            error_log( 'EME MercadoPago notification error: ' . $e->getMessage() );
            http_response_code( 500 );
            return;
        }
        $status = $mercadopago_payment->status ?? '';
        if ( in_array( $status, [ 'pending', 'in_process', 'authorized' ], true ) ) {
            http_response_code( 200 );
            return;
        }
        if ( $status !== 'approved' ) {
            http_response_code( 200 );
            return;
        }
        $payment_id = (string) ( $mercadopago_payment->external_reference ?? '' );
        $payment    = empty( $payment_id ) ? false : eme_get_payment( $payment_id );
        if ( ! $payment ) {
            http_response_code( 400 );
            return;
        }
        $expected_cur   = eme_payment_currency( $payment );
        $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
        if ( ! eme_payment_currency_matches( $mercadopago_payment->currency_id ?? null, $expected_cur ) ) {
            error_log( 'EME notification_mercadopago currency mismatch' );
            http_response_code( 400 );
            return;
        }
        $paid_amount = floatval( $mercadopago_payment->transaction_amount ?? 0 );
        if ( ! eme_payment_amount_is_sufficient( $paid_amount, $expected_price ) ) {
            error_log( "EME mercadopago notification price mismatch for payment {$payment['id']}: paid $paid_amount, expected $expected_price" );
            http_response_code( 400 );
            return;
        }
        if ( empty( $mercadopago_payment->id ) || ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $mercadopago_payment->id ) ) {
            http_response_code( 400 );
            return;
        }
        http_response_code( 200 );
        return;
    }

    // merchant_order notification: inspect the approved payments in the order
    try {
        $merchant_order = eme_mercadopago_request( 'GET', 'v1/merchant_orders/' . $resource_id, [], $access_token );
    } catch ( \Throwable $e ) {
        error_log( 'EME MercadoPago notification error: ' . $e->getMessage() );
        http_response_code( 500 );
        return;
    }
    $payment_id = (string) ( $merchant_order->external_reference ?? '' );
    $payment    = empty( $payment_id ) ? false : eme_get_payment( $payment_id );
    if ( ! $payment ) {
        http_response_code( 400 );
        return;
    }
    $expected_cur   = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
    $paid_amount    = 0;
    $mercadopago_paymentid = '';
    foreach ( ( $merchant_order->payments ?? [] ) as $mercadopago_payment ) {
        if ( ( $mercadopago_payment->status ?? '' ) !== 'approved' ) {
            continue;
        }
        if ( ! eme_payment_currency_matches( $mercadopago_payment->currency_id ?? null, $expected_cur ) ) {
            error_log( 'EME notification_mercadopago currency mismatch' );
            http_response_code( 400 );
            return;
        }
        $paid_amount          += floatval( $mercadopago_payment->transaction_amount ?? 0 );
        $mercadopago_paymentid = $mercadopago_payment->id ?? '';
    }
    $order_total = floatval( $merchant_order->total_amount ?? 0 );
    if ( $paid_amount <= 0 || ( $order_total > 0 && $paid_amount < $order_total ) || ! eme_payment_amount_is_sufficient( $paid_amount, $expected_price ) ) {
        http_response_code( 400 );
        return;
    }
    if ( empty( $mercadopago_paymentid ) || ! eme_mark_payment_paid( $payment['id'], 1, $gateway, $mercadopago_paymentid ) ) {
        http_response_code( 400 );
        return;
    }
    http_response_code( 200 );
}

function eme_notification_legacypaypal() {
    $gateway = 'legacypaypal';
    require_once EME_PLUGIN_DIR . 'payment_gateways/paypal_legacy/IPN.php';
    $ipn = new IPN();

    // the paypal url, or the sandbox url, or the ipn test url
    //$ipn->paypal_url = 'https://www.paypal.com/cgi-bin/webscr';
    $mode = get_option( 'eme_legacypaypal_url' );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $ipn->paypal_url = 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr';
    } else {
        $ipn->paypal_url = 'https://ipnpb.paypal.com/cgi-bin/webscr';
    }

    // your paypal email (the one that receives the payments)
    $ipn->paypal_email = get_option( 'eme_legacypaypal_business' );

    // log to file options
    $ipn->log_to_file  = false;           // write logs to file
    $ipn->log_filename = '/path/to/ipn.log';     // the log filename (should NOT be web accessible and should be writable)

    // log to email options
    $ipn->log_to_email = false;      // send logs by email
    $ipn->log_email    = '';        // where you want to receive the logs
    $ipn->log_subject  = 'IPN Log: '; // prefix for the email subject

    // array of currencies accepted or false to disable
    //$ipn->currencies = ['USD','EUR'];
    $ipn->currencies = false;

    // date format on log headers (default: dd/mm/YYYY HH:mm:ss)
    // see https://php.net/date
    $ipn->date_format = 'd/m/Y H:i:s';

    // Prefix for file and mail logs
    $ipn->pretty_ipn = "IPN Values received:\n\n";

    // configuration ended, do the actual check

    if ( $ipn->ipn_is_valid() ) {
        /*
        A valid ipn was received and passed preliminary validations
        You can now do any custom validations you wish to ensure the payment was correct
        You can access the IPN data with $ipn->ipn['value']
        The complete() method below logs the valid IPN to the places you choose
        */
        $payment_id = intval( $ipn->ipn['custom'] );
        $payment    = eme_get_payment( $payment_id );
        if ( ! $payment ) {
            $ipn->complete();
            return;
        }
        // Verify receiver email matches configured business email
        $configured_email = get_option( 'eme_legacypaypal_business' );
        $receiver_email   = strtolower( $ipn->ipn['receiver_email'] ?? '' );
        if ( strtolower( $configured_email ) !== $receiver_email ) {
            $ipn->complete();
            return;
        }
        // Verify amount meets expectation
        $expected_cur = eme_payment_currency( $payment );
        $expected_price  = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
        if ( ! eme_payment_currency_matches( $ipn->ipn['mc_currency'] ?? null, $expected_cur ) ) {
            error_log( 'EME notification_legacypaypal currency mismatch' );
            $ipn->complete();
            return;
        }
        $received_amount = floatval( $ipn->ipn['mc_gross'] );
        if ( ! eme_payment_amount_is_sufficient( $received_amount, $expected_price ) ) {
            error_log( "EME paypal notification price mismatch for payment $payment_id: paid $received_amount, expected $expected_price" );
            $ipn->complete();
            return;
        }
        eme_mark_payment_paid( $payment_id, 1, $gateway, $ipn->ipn['txn_id'] );
        $ipn->complete();
    }
}

function eme_notification_webmoney() {
    $gateway  = 'webmoney'; 
    $webmoney_purse  = get_option( 'eme_webmoney_purse' );
    $webmoney_secret = get_option( 'eme_webmoney_secret' );

    require_once EME_PLUGIN_DIR . 'payment_gateways/webmoney/webmoney.inc.php';
    $wm_notif = new WM_Notification();
    if ( $wm_notif->GetForm() != WM_RES_NOPARAM ) {
        $amount = $wm_notif->payment_amount;
        if ( $webmoney_purse != $wm_notif->payee_purse ) {
            die( 'Not the webmoney purse it should be ...' );
        }
        $payment_id = intval( $wm_notif->payment_no );
        $payment = eme_get_payment( $payment_id );
        $cur = eme_payment_currency( $payment );
        $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );
        if ( ! eme_payment_amount_is_sufficient( $amount, $expected_price ) ) {
            error_log( "EME webmoney notification price mismatch for payment $payment_id: paid $amount, expected $expected_price" );
            return;
        }
        if ( $wm_notif->CheckMD5( $webmoney_purse, $amount, $payment_id, $webmoney_secret ) == WM_RES_OK ) {
            eme_mark_payment_paid( $payment_id, 1, $gateway, $wm_notif->sys_invs_no );
        }
    }
}

function eme_notification_fdgg() {
    $gateway       = 'fdgg';
    $store_name    = get_option( 'eme_fdgg_store_name' );
    $shared_secret = get_option( 'eme_fdgg_shared_secret' );
    if ( empty( $store_name ) || empty( $shared_secret ) ) {
        return;
    }
    require_once EME_PLUGIN_DIR . 'payment_gateways/fdgg/fdgg-util_sha2.php';

    $payment_id      = intval( $_POST['invoicenumber'] ?? 0 );
    $charge_total    = eme_sanitize_request( $_POST['charge_total'] ?? '' );
    $approval_code   = eme_sanitize_request( $_POST['approval_code'] ?? '' );
    $response_hash   = eme_sanitize_request( $_POST['response_hash'] ?? '' );
    $response_status = eme_sanitize_request( $_POST['status'] ?? '' );
    if ( ! is_string( $charge_total ) || ! is_string( $approval_code ) || ! is_string( $response_hash ) || ! is_string( $response_status ) ) {
        wp_die( esc_html__( 'Hash Incorrect', 'events-made-easy' ) );
    }

    // First Data only allows USD
    $payment = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        esc_html_e( 'Incorrect payment id.', 'events-made-easy' );
        return;
    }
    // FDGG only accepts USD
    $cur       = 'USD';
    $datetime  = eme_localized_date( $payment['creation_date'], EME_TIMEZONE, 'Y:m:d-H:i:s' );
    $cur_codes = eme_currency_codes();
    $cur_code  = $cur_codes[ $cur ];
    $calc_hash = fdgg_createHash( $shared_secret . $approval_code . $charge_total . $cur_code . $datetime . $store_name );

    if ( ! hash_equals( $calc_hash, $response_hash ) ) {
        wp_die( esc_html__( 'Hash Incorrect', 'events-made-easy' ) );
    }

    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $cur, $gateway );
    if ( ! eme_payment_amount_is_sufficient( $charge_total, $expected_price ) ) {
        error_log( "EME fdgg notification price mismatch for payment $payment_id: paid $charge_total, expected $expected_price" );
        return;
    }

    if ( strtolower( $response_status ) === 'approved' ) {
        eme_mark_payment_paid( $payment['id'], 1, $gateway, $payment['id'] );
    }
}

function eme_notification_sumup() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/sumup/sumup-api.php';
    $gateway = 'sumup';
    $api_key = get_option( 'eme_sumup_api_key' );
    if ( empty( $api_key ) ) {
        return;
    }

    // SumUp posts {"event_type":"CHECKOUT_STATUS_CHANGED","id":"<checkout id>"} as JSON
    $checkout_id = '';
    if ( isset( $_POST['id'] ) && is_string( $_POST['id'] ) ) {
        $checkout_id = eme_sanitize_request( $_POST['id'] );
    } else {
        $body = json_decode( @file_get_contents( 'php://input' ), true );
        if ( is_array( $body ) && ! empty( $body['id'] ) && is_string( $body['id'] ) ) {
            $checkout_id = eme_sanitize_request( $body['id'] );
        }
    }
    if ( empty( $checkout_id ) ) {
        status_header( 400 );
        exit;
    }

    // we never trust the notification itself, we ask SumUp for the real status
    try {
        $checkout = eme_sumup_request( 'GET', 'v0.1/checkouts/' . rawurlencode( $checkout_id ), [], $api_key );
    } catch ( \Throwable $e ) {
        error_log( 'EME SumUp notification error: ' . $e->getMessage() );
        // non-2xx, so SumUp retries the notification
        status_header( 500 );
        exit;
    }
    if ( ( $checkout->status ?? '' ) === 'PAID' ) {
        $payment = eme_get_payment_by_pg_pid( $checkout_id );
        if ( ! empty( $payment ) ) {
            $expected_cur = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
            if ( ! eme_payment_currency_matches( $checkout->currency ?? null, $expected_cur ) ) {
                error_log( 'EME notification_sumup currency mismatch' );
                return;
            }
            $amount_paid = floatval( $checkout->amount );
            if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
                error_log( "EME sumup notification price mismatch for payment {$payment['id']}: paid $amount_paid, expected $expected_price" );
                return;
            }
            eme_mark_payment_paid( $payment['id'], 1, $gateway, $checkout_id );
        }
    }
}

function eme_notification_stripe() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/stripe/stripe-api.php';
    $gateway        = 'stripe';
    $webhook_secret = get_option( 'eme_stripe_webhook_secret' );

    if ( empty( $webhook_secret ) || ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' ) {
        http_response_code( 403 );
        return;
    }

    $payload    = @file_get_contents( 'php://input' );
    $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

    // verify the signature
    if ( ! eme_stripe_verify_signature( $payload, $sig_header, $webhook_secret ) ) {
        http_response_code( 400 );
        return;
    }
    $event = json_decode( $payload );
    if ( ! is_object( $event ) || empty( $event->type ) || empty( $event->data->object ) ) {
        // Invalid payload
        http_response_code( 400 );
        return;
    }

    // Handle the checkout.session.completed and checkout.session.async_payment_succeeded events
    if ( $event->type != 'checkout.session.completed' && $event->type != 'checkout.session.async_payment_succeeded' ) {
        http_response_code( 200 );
        return;
    }
    $stripe_session = $event->data->object;
    // for asynchronous payment methods, checkout.session.completed arrives with payment_status "unpaid"
    // the payment is only settled once checkout.session.async_payment_succeeded is received
    if ( $stripe_session->payment_status !== 'paid' ) {
        http_response_code( 200 );
        return;
    }
    $payment      = eme_get_payment_by_pg_pid($stripe_session->id);
    $payment_id   = $stripe_session->client_reference_id;
    $stripe_pi_id = $stripe_session->payment_intent ?? '';
    if ( ! $payment || empty( $stripe_pi_id ) || $payment['id'] !== $payment_id) {
        http_response_code( 200 );
        return;
    }
    $expected_cur = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
    if ( ! eme_payment_currency_matches( $stripe_session->currency ?? null, $expected_cur ) ) {
        error_log( 'EME notification_stripe currency mismatch' );
        return;
    }
    $amount_paid    = $stripe_session->amount_total;
    if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
        error_log( "EME stripe notification price mismatch for payment $payment_id: paid $amount_paid, expected $expected_price" );
        return;
    }
    eme_mark_payment_paid( $payment_id, 1, $gateway, $stripe_pi_id );
    http_response_code( 200 );
}

function eme_notification_fondy() {
    $gateway = 'fondy';

    $merchant_id = get_option( "eme_{$gateway}_merchant_id" );
    $secret_key  = get_option( "eme_{$gateway}_secret_key" );
    if ( ! $merchant_id || ! $secret_key ) {
        http_response_code( 500 );
        exit;
    }

    require_once EME_PLUGIN_DIR . 'payment_gateways/fondy/fondy-api.php';

    // the callback is a json post (or a form post)
    $data = ! empty( $_POST ) ? wp_unslash( $_POST ) : json_decode( (string) file_get_contents( 'php://input' ), true );
    if ( ! is_array( $data ) || ! eme_fondy_verify_signature( $data, $secret_key ) || (string) ( $data['merchant_id'] ?? '' ) !== (string) $merchant_id ) {
        http_response_code( 400 );
        return;
    }

    try {
        if ( ( $data['order_status'] ?? '' ) === 'approved' ) {
            $order_id = $data['order_id'] ?? '';
            $payment  = eme_get_payment_by_pg_pid( $order_id );
            if ( $payment ) {
                $expected_cur = eme_payment_currency( $payment );
                $fondy_amount = $data['amount'] ?? 0;
                $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment['id'] ), $expected_cur, $gateway );
                if ( ! eme_payment_currency_matches( $data['currency'] ?? null, $expected_cur ) ) {
                    error_log( 'EME notification_fondy currency mismatch' );
                    return;
                }
                if ( ! eme_payment_amount_is_sufficient( $fondy_amount, $expected_price ) ) {
                    error_log( "EME fondy notification price mismatch for payment {$payment['id']}: paid $fondy_amount, expected $expected_price" );
                    return;
                }
                eme_mark_payment_paid( $payment['id'], 1, $gateway, $order_id );
            }
        }

        http_response_code( 200 );
    } catch ( \Exception $e ) {
        error_log("EME Fondy Notification Error: {$e->getMessage()}");
        http_response_code( 400 );
    }
}

function eme_paypal_webhook() {
    if ( ! class_exists( 'EME_PayPal_Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/paypal/class_eme_paypal.php';
    }
    $client = new EME_PayPal_Client();
    if ( ! $client->is_configured() ) return 0;

    $events_page_link = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => 'paypal_notification' ], $events_page_link );

    if ( strpos( $events_page_link, 'localhost' ) !== false ) {
        update_option( 'eme_paypal_webhook_error', __( 'Webhook not created: localhost not allowed.', 'events-made-easy' ) );
        return;
    }

    try {
        $result = $client->register_webhook( $notification_link );
        update_option( 'eme_paypal_webhook_id', $result['id'] );
        update_option( 'eme_paypal_webhook_error', '' );
    } catch ( Exception $e ) {
        update_option( 'eme_paypal_webhook_error', $e->getMessage() );
    }
}

function eme_stripe_webhook() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/stripe/stripe-api.php';
    $gateway = "stripe";
    $eme_stripe_private_key = get_option( 'eme_stripe_private_key' );
    if ( empty( $eme_stripe_private_key ) ) {
        return;
    }
    // do nothing if the events page is on localhost
    $events_page_link  = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );
    if ( strstr( $events_page_link, 'localhost' ) ) {
        update_option( 'eme_stripe_webhook_error', __( 'since this is a site running on localhost, no webhook will be created', 'events-made-easy' ) );
        return;
    }

    // first check all webhooks, delete the one matching our url and recreate it, otherwise we can't get the secret
    $webhooks = null;
    try {
        $webhooks = eme_stripe_request( 'GET', 'webhook_endpoints', [ 'limit' => 100 ], $eme_stripe_private_key );
        if ( ! empty( $webhooks->data ) ) {
            foreach ( $webhooks->data as $webhook ) {
                if ( $webhook->url == $notification_link ) {
                    eme_stripe_request( 'DELETE', 'webhook_endpoints/' . rawurlencode( $webhook->id ), [], $eme_stripe_private_key );
                }
            }
        }
    } catch ( Exception $e ) {
        update_option( 'eme_stripe_webhook_error', $e->getMessage() );
        return;
    }

    update_option( 'eme_stripe_webhook_secret', '' );
    try {
        $endpoint = eme_stripe_request(
            'POST',
            'webhook_endpoints',
            [
                'url'            => $notification_link,
                'api_version'    => EME_STRIPE_API_VERSION,
                'enabled_events' => [ 'checkout.session.completed', 'checkout.session.async_payment_succeeded' ],
            ],
            $eme_stripe_private_key
        );
    } catch ( Exception $e ) {
        update_option( 'eme_stripe_webhook_error', $e->getMessage() );
        return;
    }
    update_option( 'eme_stripe_webhook_secret', $endpoint->secret );
    update_option( 'eme_stripe_webhook_error', '' );
}

function eme_charge_paypal() {
    $gateway = "paypal";
    $payment_id = intval( $_POST['payment_id'] ?? 0 );
    $price = floatval( $_POST['price'] ?? 0 );
    $cur   = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment = eme_get_payment($payment_id);
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    if ( ! class_exists( 'EME_PayPal_Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/paypal/class_eme_paypal.php';
    }
    $client = new EME_PayPal_Client();
    if ( ! $client->is_configured() ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    // Validate nonce (price+cur locked)
    if (empty($_POST["eme_{$gateway}_nonce"]) || !wp_verify_nonce($_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}")) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    $success_link = eme_payment_return_url($payment, $gateway);
    $cancel_link = eme_payment_url($payment);

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    try {
        $order = $client->create_order( $price, $cur, $description, $payment_id, $success_link, $cancel_link );
        eme_update_payment_pg_pid( $payment_id, $order['id'] );
        if ( ! empty( $order['links'] ) && is_array( $order['links'] ) ) {
            foreach ( $order['links'] as $link ) {
                if ( $link['rel'] === 'approve' ) {
                    wp_redirect( $link['href'] );
                    exit;
                }
            }
        }
        eme_payment_charge_abort( $payment, $gateway, 2, 'no approve link in create_order response' );
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'create_order error: ' . $e->getMessage() );
    }
}

function eme_charge_legacypaypal() {
    $gateway             = 'legacypaypal';
    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment     = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $eme_paypal_business = get_option( 'eme_legacypaypal_business' );
    if ( ! $eme_paypal_business ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $success_link      = eme_payment_return_url( $payment, 0 );
    $cancel_link       = eme_payment_url( $payment );
    $events_page_link  = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    require_once EME_PLUGIN_DIR . 'payment_gateways/paypal_legacy/Paypal.php';
    $p = new Paypal();

    // the paypal or paypal sandbox url
    $mode = get_option( 'eme_legacypaypal_url' );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $p->paypal_url = 'https://www.sandbox.paypal.com/cgi-bin/webscr';
    } else {
        $p->paypal_url = 'https://www.paypal.com/cgi-bin/webscr';
    }

    // the form is auto-submitted below, so no timeout and no button are needed
    $p->timeout = false;
    $p->button  = false;
    $p->form_id = 'eme_legacypaypal_paypal_form';

    // no encryption, use the new paypal for that
    $p->encrypt = false;

    // the actual button parameters
    // https://www.paypal.com/IntegrationCenter/ic_std-variable-reference.html
    $p->add_field( 'charset', 'utf-8' );
    $p->add_field( 'business', $eme_paypal_business );
    $p->add_field( 'return', $success_link );
    $p->add_field( 'cancel_return', $cancel_link );
    $p->add_field( 'notify_url', $notification_link );
    $p->add_field( 'item_name', $description );
    $p->add_field( 'item_number', $payment_id );
    $p->add_field( 'custom', $payment_id );
    $p->add_field( 'currency_code', $cur );
    $p->add_field( 'amount', $price );
    $p->add_field( 'quantity', 1 );
    $p->add_field( 'no_shipping', 1 );
    if ( get_option( 'eme_legacypaypal_no_tax' ) ) {
        $p->add_field( 'tax', 0 );
    }

    header( 'Content-Type: text/html; charset=utf-8' );
    echo $p->get_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form is built by the Paypal class
    echo '<script type="text/javascript">document.getElementById("eme_legacypaypal_paypal_form").submit();</script>';
    exit;
}

function eme_charge_webmoney() {
    $gateway            = 'webmoney';
    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment     = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $eme_webmoney_purse = get_option( 'eme_webmoney_purse' );
    if ( ! $eme_webmoney_purse ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $success_link      = eme_payment_return_url( $payment, 0 );
    $fail_link         = eme_payment_return_url( $payment, 1 );
    $events_page_link  = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    require_once EME_PLUGIN_DIR . 'payment_gateways/webmoney/webmoney.inc.php';
    $wm_request                 = new WM_Request();
    $wm_request->payment_amount = $price;
    $wm_request->payment_desc   = $description;
    $wm_request->payment_no     = $payment_id;
    $wm_request->payee_purse    = $eme_webmoney_purse;
    $wm_request->success_method = WM_POST;
    $wm_request->result_url     = $notification_link;
    $wm_request->success_url    = $success_link;
    $wm_request->fail_url       = $fail_link;
    if ( get_option( 'eme_webmoney_demo' ) ) {
        $wm_request->sim_mode = WM_ALL_SUCCESS;
    }
    $wm_request->form_id = 'eme_webmoney_gateway_form';

    header( 'Content-Type: text/html; charset=utf-8' );
    echo $wm_request->SetForm( false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form is built by WM_Request
    echo '<script type="text/javascript">document.getElementById("eme_webmoney_gateway_form").submit();</script>';
    exit;
}

function eme_charge_worldpay() {
    $gateway             = 'worldpay';
    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment     = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $worldpay_instid     = get_option( 'eme_worldpay_instid' );
    $worldpay_md5_secret = get_option( 'eme_worldpay_md5_secret' );
    if ( ! $worldpay_instid ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $events_page_link  = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    if ( get_option( 'eme_worldpay_demo' ) == 1 ) {
        $url = 'https://secure-test.worldpay.com/wcc/purchase';
    } else {
        $url = 'https://secure.worldpay.com/wcc/purchase';
    }

    $form  = "<form action='$url' method='post' name='eme_worldpay_gateway_form' id='eme_worldpay_gateway_form'>";
    $form .= "<input type='hidden' name='instId' value='$worldpay_instid'>";
    $form .= "<input type='hidden' name='cartId' value='$payment_id'>";
    $form .= "<input type='hidden' name='desc' value='" . esc_attr( $description ) . "'>";
    $form .= "<input type='hidden' name='amount' value='$price'>";
    $form .= "<input type='hidden' name='currency' value='" . esc_attr( $cur ) . "'>";
    // for worldpay notifications to work: enable dynamic payment response in your worldpay setup, using the param MC_callback
    // also: set the Payment Response password and if wanted, the MD5 secret and field combo
    $form .= "<input type='hidden' name='MC_callback' value='" . esc_url( $notification_link ) . "'>";

    if ( $worldpay_md5_secret ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/worldpay/eme-worldpay.php';
        $params_arr = explode( ':', get_option( 'eme_worldpay_md5_parameters' ) );
        $signature  = eme_generate_worldpay_signature( $worldpay_md5_secret, $params_arr, $worldpay_instid, $payment_id, $cur, $price );
        $form .= "<input type='hidden' name='signature' value='" . esc_attr( $signature ) . "'>";
    }

    if ( get_option( 'eme_worldpay_demo' ) == 1 ) {
        $form .= "<input type='hidden' name='testMode' value='100'>";
    }
    $form .= "<input type='submit' value='" . esc_attr__( 'Pay', 'events-made-easy' ) . "'>";
    $form .= '</form>';

    header( 'Content-Type: text/html; charset=utf-8' );
    echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form is built above with escaped values
    echo '<script type="text/javascript">document.getElementById("eme_worldpay_gateway_form").submit();</script>';
    exit;
}

function eme_charge_opayo() {
    $gateway     = 'opayo';
    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment     = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $vendor_name = get_option( 'eme_opayo_vendor_name' );
    if ( ! $vendor_name ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $success_link = eme_payment_return_url( $payment, 0 );
    $fail_link    = eme_payment_return_url( $payment, 1 );
    // opayo doesn't use a notification url, but sends the status along as part of the return url
    // so we add the notification info to it too, so we can process paid info as usual
    $success_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $success_link );
    $fail_link    = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $fail_link );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    // the live or sandbox url
    $opayo_demo = get_option( 'eme_opayo_demo' );
    if ( $opayo_demo == 1 ) {
        $opayo_pwd = get_option( 'eme_opayo_test_pwd' );
        $url       = 'https://test.sagepay.com/gateway/service/vspform-register.vsp';
    } else {
        $opayo_pwd = get_option( 'eme_opayo_live_pwd' );
        $url       = 'https://live.sagepay.com/gateway/service/vspform-register.vsp';
    }

    $person = [];
    if ( $payment['target'] == 'member' ) {
        $member = eme_get_member_by_paymentid( $payment_id );
        if ( $member ) {
            $person = eme_get_person( $member['person_id'] );
        }
    } elseif ( $payment['target'] == 'fs_event' ) {
        $person = eme_new_person();
    } else {
        $booking_ids = eme_get_payment_booking_ids( $payment_id );
        if ( $booking_ids ) {
            $booking = eme_get_booking( $booking_ids[0] );
            $person  = eme_get_person( $booking['person_id'] );
        }
    }
    if ( empty( $person ) ) {
        $person = eme_new_person();
    }

    $query = [
        'VendorTxCode'       => $payment_id,
        'Amount'             => number_format( $price, 2, '.', '' ),
        'Currency'           => $cur,
        'Description'        => $description,
        'SuccessURL'         => $success_link,
        'FailureURL'         => $fail_link,
        'BillingSurname'     => $person['lastname'],
        'BillingFirstnames'  => $person['firstname'],
        'BillingAddress1'    => $person['address1'],
        'BillingCity'        => $person['city'],
        'BillingPostCode'    => $person['zip'],
        'BillingState'       => $person['state_code'],
        'BillingCountry'     => $person['country_code'],
        'DeliverySurname'    => $person['lastname'],
        'DeliveryFirstnames' => $person['firstname'],
        'DeliveryAddress1'   => $person['address1'],
        'DeliveryCity'       => $person['city'],
        'DeliveryPostCode'   => $person['zip'],
        'DeliveryState'      => $person['state_code'],
        'DeliveryCountry'    => $person['country_code'],
    ];

    require_once EME_PLUGIN_DIR . 'payment_gateways/opayo/eme-opayo-util.php';
    try {
        $crypt = SagepayUtil::encryptAes( SagepayUtil::arrayToQueryString( $query ), $opayo_pwd );
    } catch ( Throwable $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'encryption error: ' . $e->getMessage() );
    }

    $form  = "<form action='$url' method='post' name='eme_opayo_gateway_form' id='eme_opayo_gateway_form'>";
    $form .= "<input type='hidden' name='VPSProtocol' value='3.00'>";
    $form .= "<input type='hidden' name='TxType' value='PAYMENT'>";
    $form .= "<input type='hidden' name='Vendor' value='" . esc_attr( $vendor_name ) . "'>";
    $form .= "<input type='hidden' name='Crypt' value='" . esc_attr( $crypt ) . "'>";
    $form .= "<input type='submit' value='" . esc_attr__( 'Pay', 'events-made-easy' ) . "'>";
    $form .= '</form>';

    header( 'Content-Type: text/html; charset=utf-8' );
    echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form is built above with escaped values
    echo '<script type="text/javascript">document.getElementById("eme_opayo_gateway_form").submit();</script>';
    exit;
}

function eme_charge_fdgg() {
    $gateway       = 'fdgg';
    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment     = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $store_name    = get_option( 'eme_fdgg_store_name' );
    $shared_secret = get_option( 'eme_fdgg_shared_secret' );
    if ( ! $store_name ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $success_link = eme_payment_return_url( $payment, 0 );
    $fail_link    = eme_payment_return_url( $payment, 1 );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    // the live or sandbox url
    $mode = get_option( 'eme_fdgg_url' );
    if ( preg_match( '/sandbox|merchanttest/', $mode ) ) {
        $url = 'https://connect.merchanttest.firstdataglobalgateway.com/IPGConnect/gateway/processing';
    } else {
        $url = 'https://connect.firstdataglobalgateway.com/IPGConnect/gateway/processing';
    }

    $datetime  = eme_localized_date( $payment['creation_date'], EME_TIMEZONE, 'Y:m:d-H:i:s' );
    $cur_codes = eme_currency_codes();
    $cur_code  = $cur_codes[ $cur ];

    require_once EME_PLUGIN_DIR . 'payment_gateways/fdgg/fdgg-util_sha2.php';
    $hash = fdgg_createHash( $store_name . $datetime . $price . $cur_code . $shared_secret );

    $form  = "<form action='$url' method='post' name='eme_fdgg_gateway_form' id='eme_fdgg_gateway_form'>";
    $form .= "<input type='hidden' name='timezone' value='EME_TIMEZONE'>";
    $form .= "<input type='hidden' name='authenticateTransaction' value='false'>";
    $form .= "<input type='hidden' name='txntype' value='sale'>";
    $form .= "<input type='hidden' name='mode' value='payonly'>";
    $form .= "<input type='hidden' name='trxOrigin' value='ECI'>";
    $form .= "<input type='hidden' name='txndatetime' value='$datetime'>";
    $form .= "<input type='hidden' name='hash_algorithm' value='SHA512'>";
    $form .= "<input type='hidden' name='hash' value='$hash'>";
    $form .= "<input type='hidden' name='storename' value='$store_name'>";
    $form .= "<input type='hidden' name='chargetotal' value='$price'>";
    $form .= "<input type='hidden' name='subtotal' value='$price'>";
    $form .= "<input type='hidden' name='invoicenumber' value='$payment_id'>";
    $form .= "<input type='hidden' name='oid' value='$payment_id'>";
    $form .= "<input type='hidden' name='responseSuccessURL' value='" . esc_url( $success_link ) . "'>";
    $form .= "<input type='hidden' name='responseFailURL' value='" . esc_url( $fail_link ) . "'>";
    $form .= "<input type='hidden' name='eme_eventAction' value='{$gateway}_notification'>";
    $form .= "<input type='submit' value='" . esc_attr__( 'Pay', 'events-made-easy' ) . "'>";
    $form .= '</form>';

    header( 'Content-Type: text/html; charset=utf-8' );
    echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form is built above with escaped values
    echo '<script type="text/javascript">document.getElementById("eme_fdgg_gateway_form").submit();</script>';
    exit;
}

function eme_charge_stripe() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/stripe/stripe-api.php';
    $gateway = "stripe";
    $events_page_link = eme_get_events_page();
    $payment_id       = intval( $_POST['payment_id'] ?? 0 );
    $price            = floatval( $_POST['price'] ?? 0 );
    $cur              = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description      = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment          = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $success_link     = eme_payment_return_url( $payment, $gateway );
    $cancel_link      = eme_payment_url( $payment );

    // no cheating (price+cur locked)
    if ( empty($_POST["eme_{$gateway}_nonce"]) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    $eme_stripe_private_key = get_option( 'eme_stripe_private_key' );
    $item_name              = esc_attr( get_option( 'blog_name' ) );
    if ( empty( $item_name ) ) {
        $item_name = $description;
    }

    $stripe_session_params = [
        'payment_intent_data'  => [ 'description' => $description ],
        'line_items'           => [
            [
                'price_data' => [
                    'currency'     => strtolower( $cur ),
                    'unit_amount'  => $price,
                    'product_data' => [
                        'name'        => $item_name,
                        'description' => $description,
                    ],
                ],
                'quantity'   => 1,
            ],
        ],
        'mode'                 => 'payment',
        'client_reference_id'  => $payment_id,
        'success_url'          => $success_link,
        'cancel_url'           => $cancel_link,
    ];

    // prefill e-mail in Stripe form if possible
    $booking_ids = eme_get_payment_booking_ids( $payment_id );
    if ( $booking_ids ) {
        $booking = eme_get_booking( $booking_ids[0] );
        $person  = eme_get_person( $booking['person_id'] );
        if (!empty($person)) {
            $stripe_session_params['customer_email'] = $person['email'];
        }
    }

    try {
        $stripe_session = eme_stripe_request( 'POST', 'checkout/sessions', $stripe_session_params, $eme_stripe_private_key );
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'session creation failed: ' . $e->getMessage() );
    }

    if ( empty( $stripe_session->url ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'session creation returned no checkout url' );
    }

    $stripe_session_id = $stripe_session->id;
    eme_update_payment_pg_pid( $payment_id, $stripe_session_id );

    wp_redirect( $stripe_session->url, 303 );
    exit;
}

function eme_charge_braintree() {
    $gateway                   = 'braintree';
    $payment_id   = intval( $_POST['payment_id'] ?? 0 );
    $price        = floatval( $_POST['price'] ?? 0 );
    $cur          = eme_sanitize_request( $_POST['cur'] ?? '' );
    // braintree ignores the description, but let's act as usual
    $description  = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment      = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    require_once EME_PLUGIN_DIR . 'payment_gateways/braintree/braintree-api.php';
    $braintree_cfg = eme_braintree_config();
    if ( ! $braintree_cfg ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $success_link = eme_payment_return_url( $payment, 0 );

    // no cheating (price+cur locked)
    if ( empty($_POST["eme_{$gateway}_nonce"]) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    if ( ! isset( $_POST['braintree_nonce'] ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }
    // braintree wants a decimal amount string, e.g. "10.50"
    $amount = in_array( $cur, eme_zero_decimal_currencies() ) ? (string) intval( $price ) : number_format( (float) $price, 2, '.', '' );
    try {
        $result = eme_braintree_request(
            'POST',
            '/transactions',
            $braintree_cfg,
            'transaction',
            [
                'type'                 => 'sale',
                'amount'               => $amount,
                'payment-method-nonce' => sanitize_text_field( wp_unslash( $_POST['braintree_nonce'] ) ),
                'order-id'             => (string) $payment_id,
                'options'              => [ 'submit-for-settlement' => true ],
            ]
        );
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API error: ' . $e->getMessage() );
    }
    if ( ! empty( $result['transaction']['id'] ) ) {
        $transaction_id = $result['transaction']['id'];
        if (!eme_mark_payment_paid( $payment_id, 1, $gateway, $transaction_id )) {
            // the customer was charged already: log for manual follow-up, but don't send them to the fail page
            error_log( "EME $gateway: charged (transaction $transaction_id) but could not mark payment $payment_id as paid" );
        }
        wp_safe_redirect($success_link);
        exit;
    } else {
        eme_payment_charge_abort( $payment, $gateway, 1, 'transaction failed: ' . ( eme_braintree_error_message( $result ) ?: 'unknown error' ) );
    }
}

function eme_charge_instamojo() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/instamojo/instamojo-api.php';
    $gateway           = 'instamojo';
    $events_page_link  = eme_get_events_page();
    $payment_id        = intval( $_POST['payment_id'] ?? 0 );
    $price             = floatval( $_POST['price'] ?? 0 );
    $cur               = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description       = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment           = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $instamojo_key        = get_option( 'eme_instamojo_key' );
    $instamojo_auth_token = get_option( 'eme_instamojo_auth_token' );
    if ( ! $instamojo_key || ! $instamojo_auth_token ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $return_link       = eme_payment_return_url( $payment, $gateway );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    $mode = get_option( 'eme_instamojo_env' );
    try {
        $instamojo_payment = eme_instamojo_request(
            'POST',
            'payment-requests/',
            [
                'purpose'      => $description,
                'amount'       => (string) $price,
                'redirect_url' => $return_link,
                'webhook'      => $notification_link,
            ],
            $instamojo_key,
            $instamojo_auth_token,
            $mode
        );
        $instamojo_request = $instamojo_payment->payment_request ?? null;
        $instamojo_requestid = $instamojo_request->id ?? '';
        $url                  = $instamojo_request->longurl ?? '';
    } catch ( \Throwable $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call failed: ' . $e->getMessage() );
    }

    if ( empty( $instamojo_requestid ) || empty( $url ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call returned no checkout url' );
    }
    // we'll store the instamojo request id already, so completion can verify the return URL before the webhook fired
    eme_update_payment_pg_pid( $payment['id'], $instamojo_requestid );
    wp_redirect( $url, 303 );
    exit;
}

function eme_charge_mercadopago() {
    require_once EME_PLUGIN_DIR . 'payment_gateways/mercadopago/mercadopago-api.php';
    $gateway      = 'mercadopago';
    $payment_id   = intval( $_POST['payment_id'] ?? 0 );
    $price        = floatval( $_POST['price'] ?? 0 );
    $cur          = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description  = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment      = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $access_token = eme_mercadopago_access_token();
    if ( empty( $access_token ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    if ( empty( $_POST["eme_{$gateway}_nonce"] ) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    $events_page_link  = eme_get_events_page();
    $return_link       = eme_payment_return_url( $payment, $gateway );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );
    $item_name         = get_option( 'blog_name' );
    if ( empty( $item_name ) ) {
        $item_name = $description;
    }

    $preference = [
        'items'              => [
            [
                'title'       => $item_name,
                'description' => $description,
                'quantity'    => 1,
                'currency_id' => $cur,
                'unit_price'  => floatval( $price ),
            ],
        ],
        'external_reference' => (string) $payment_id,
        'notification_url'   => $notification_link,
        'back_urls'          => [
            'success' => $return_link,
            'failure' => $return_link,
            'pending' => $return_link,
        ],
        'binary_mode'        => true,
    ];
    if ( strpos( $return_link, 'https://' ) === 0 ) {
        $preference['auto_return'] = 'approved';
    }

    try {
        $preference_result = eme_mercadopago_request( 'POST', 'checkout/preferences', $preference, $access_token );
    } catch ( \Throwable $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call failed: ' . $e->getMessage() );
    }

    $preference_id = $preference_result->id ?? '';
    $init_point    = $preference_result->init_point ?? '';
    if ( empty( $preference_id ) || empty( $init_point ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call returned no checkout url' );
    }
    eme_update_payment_pg_pid( $payment['id'], $preference_id );
    wp_redirect( $init_point, 303 );
    exit;
}

function eme_charge_fondy() {
    $gateway = 'fondy';

    $payment_id  = intval( $_POST['payment_id'] ?? 0 );
    $price       = floatval( $_POST['price'] ?? 0 );
    $cur         = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description = eme_sanitize_request( $_POST['description'] ?? '' );

    $payment = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $merchant_id = get_option( "eme_{$gateway}_merchant_id" );
    $secret_key  = get_option( "eme_{$gateway}_secret_key" );
    if ( ! $merchant_id || ! $secret_key ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $events_page_link  = eme_get_events_page();
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );
    $success_link      = eme_payment_return_url( $payment, 0 );

    // no cheating (price+cur locked)
    if ( empty($_POST["eme_{$gateway}_nonce"]) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    require_once EME_PLUGIN_DIR . 'payment_gateways/fondy/fondy-api.php';

    $data = [
        'order_id'            => "ep-{$payment_id}",
        'order_desc'          => $description,
        'amount'              => (int) round( $price ), // minor units, must be an integer
        'currency'            => $cur,
        'server_callback_url' => $notification_link,
        'response_url'        => $success_link,
        'merchant_data'       => [
            'payment_id' => $payment_id,
        ],
    ];

    try {
        $response = eme_fondy_request( 'checkout/url/', $data, $merchant_id, $secret_key );
        if ( ! empty( $response['checkout_url'] ) ) {
            eme_update_payment_pg_pid( $payment_id, "ep-{$payment_id}" );
            wp_redirect( $response['checkout_url'], 303 );
            exit;
        }
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call returned no checkout url' );
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API error: ' . $e->getMessage() );
    }
}

function eme_refund_booking_paypal($booking) {
    if ( ! class_exists( 'EME_PayPal_Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/paypal/class_eme_paypal.php';
    }
    $client = new EME_PayPal_Client();
    if ( ! $client->is_configured() ) return 0;

    try {
        $event = eme_get_event( $booking['event_id'] );
        $cur   = $event ? $event['currency'] : 'EUR';
        $price = eme_get_total_booking_price( $booking );
        $price = eme_payment_gateway_total( $price, $cur, $booking['pg'] );
        $client->refund_capture( $booking['pg_pid'], $price, $cur );
        return true;
    } catch ( Exception $e ) {
        error_log( 'PayPal refund error: ' . $e->getMessage() );
        return false;
    }
}

function eme_refund_booking_bancontactwero( $booking ) {
    $api_key = get_option( "eme_bancontactwero_api_key" );
    if ( ! $api_key ) {
        return false;
    }
    if ( ! class_exists( 'BancontactWero\Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/BancontactWero/src/Client.php';
    }

    $mode     = get_option( 'eme_bancontactwero_env' );
    $bancontactwero = new \BancontactWero\Client( $api_key );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $bancontactwero->setEndpointTest();
    }
    $bancontactwero_paymentid = isset( $booking['pg_pid'] ) && is_scalar( $booking['pg_pid'] ) ? (string) $booking['pg_pid'] : '';
    if ( $bancontactwero_paymentid === '' ) {
        return false;
    }
    try {
        $event            = eme_get_event( $booking['event_id'] );
        $cur              = $event ? $event['currency'] : 'EUR';
        $price            = eme_get_total_booking_price( $booking );
        $price            = eme_payment_gateway_total( $price, $cur, $booking['pg'] );
        // translators: %1$s is the event name, %2$d is the payment ID
        $description      = sprintf(__( 'Booking refunded for %1$s, payment id %2$d', 'events-made-easy' ),$event['event_name'],$booking['payment_id']);
        $result = $bancontactwero->refundPayment( $bancontactwero_paymentid, $price, $cur, $description );
        // Client::refundPayment() throws on failure (missing paymentId in response),
        // but makeRequest() can also swallow HTTP/cURL errors into ->message, so
        // double-check we got a real refund object back.
        if ( empty( $result->paymentId ) ) {
            error_log( "BancontactWero refund returned no paymentId for booking {$booking['booking_id']}: " . ( $result->message ?? 'unknown error' ) );
            return false;
        }
        return true;
    } catch ( Exception $e ) {
        error_log("BancontactWero refund API error: {$e->getMessage()}");
        return false;
    }
}

function eme_refund_booking_mercadopago( $booking ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/mercadopago/mercadopago-api.php';
    $access_token = eme_mercadopago_access_token();
    if ( empty( $access_token ) || empty( $booking['pg_pid'] ) ) {
        return false;
    }

    try {
        $response = eme_mercadopago_request( 'POST', 'v1/payments/' . rawurlencode( $booking['pg_pid'] ) . '/refunds', [], $access_token );
        return ! empty( $response->id );
    } catch ( \Throwable $e ) {
        error_log( 'EME MercadoPago refund error: ' . $e->getMessage() );
        return false;
    }
}

function eme_refund_booking_instamojo( $booking ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/instamojo/instamojo-api.php';
    $instamojo_key        = get_option( 'eme_instamojo_key' );
    $instamojo_auth_token = get_option( 'eme_instamojo_auth_token' );
    if ( empty( $instamojo_key ) || empty( $instamojo_auth_token ) || empty( $booking['pg_pid'] ) ) {
        return false;
    }

    $mode = get_option( 'eme_instamojo_env' );
    try {
        $event    = eme_get_event( $booking['event_id'] );
        $response = eme_instamojo_request(
            'POST',
            'refunds/',
            [
                'payment_id' => $booking['pg_pid'],
                'type'       => 'QFL',
                // translators: %1$s is the event name, %2$d is the payment ID
                'body'       => sprintf( __( 'Booking refunded for %1$s, payment id %2$d', 'events-made-easy' ), $event['event_name'] ?? '', $booking['payment_id'] ),
            ],
            $instamojo_key,
            $instamojo_auth_token,
            $mode
        );
        return ! empty( $response->refund->id );
    } catch ( \Throwable $e ) {
        error_log( 'EME Instamojo refund error: ' . $e->getMessage() );
        return false;
    }
}

function eme_refund_booking_fondy( $booking ) {
    $gateway = 'fondy';

    $merchant_id = get_option( "eme_{$gateway}_merchant_id" );
    $secret_key  = get_option( "eme_{$gateway}_secret_key" );
    if ( ! $merchant_id || ! $secret_key ) {
        return;
    }

    require_once EME_PLUGIN_DIR . 'payment_gateways/fondy/fondy-api.php';
    return eme_fondy_refund( $booking['pg_pid'], $merchant_id, $secret_key );
}

function eme_refund_booking_stripe( $booking ) {
    require_once EME_PLUGIN_DIR . 'payment_gateways/stripe/stripe-api.php';
    $gateway = 'stripe';

    $eme_stripe_private_key = get_option( 'eme_stripe_private_key' );
    if ( ! $eme_stripe_private_key ) {
        return;
    }

    $stripe_pi_id = $booking['pg_pid'];
    try {
        $re = eme_stripe_request( 'POST', 'refunds', [ 'payment_intent' => $stripe_pi_id ], $eme_stripe_private_key );
    } catch ( Exception $e ) {
        return false;
    }
    return isset( $re->status ) && $re->status !== 'failed';

}

function eme_refund_booking_braintree( $booking ) {
    $gateway = 'braintree';

    require_once EME_PLUGIN_DIR . 'payment_gateways/braintree/braintree-api.php';
    $braintree_cfg = eme_braintree_config();
    if ( ! $braintree_cfg ) {
        return;
    }

    return eme_braintree_refund( $booking['pg_pid'], $braintree_cfg );
}

function eme_charge_mollie() {
    $gateway = 'mollie';
    $events_page_link = eme_get_events_page();
    $payment_id       = intval( $_POST['payment_id'] ?? 0 );
    $price            = floatval( $_POST['price'] ?? 0 );
    $cur              = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description      = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment          = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }

    $api_key = get_option( 'eme_mollie_api_key' );
    if ( ! $api_key ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $return_link       = eme_payment_return_url( $payment, $gateway );
    $cancel_link       = eme_payment_url( $payment );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty($_POST["eme_{$gateway}_nonce"]) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    require_once EME_PLUGIN_DIR . 'payment_gateways/Mollie/mollie-api.php';

    try {
        $mollie_payment = eme_mollie_request(
            'POST',
            'payments',
            [
                'amount'      => [
                    'currency' => $cur,
                    'value'    => sprintf( '%01.2f', $price ),
                ],
                'description' => $description,
                'redirectUrl' => $return_link,
                'webhookUrl'  => $notification_link,
                'cancelUrl'   => $cancel_link,
                'metadata'    => [
                    'payment_id' => $payment_id,
                ],
            ],
            $api_key
        );
        $url = $mollie_payment->_links->checkout->href ?? '';
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call failed: ' . $e->getMessage() );
    }

    if ( empty( $url ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call returned no checkout url' );
    }

    // we'll store the mollie payment id already, so when people arrive to the redirecturl before the webhook fired, we can check for it
    eme_update_payment_pg_pid( $payment['id'], $mollie_payment->id );
    wp_redirect( $url );
    exit;
}

function eme_complete_transaction_mollie( $payment ) {
    return eme_notification_mollie( $payment['pg_pid'] );
}

function eme_notification_mollie( $mollie_payment_id = 0 ) {
    $gateway = 'mollie';
    $api_key = get_option( 'eme_mollie_api_key' );
    if ( ! $api_key ) {
        return 'failed';
    }
    require_once EME_PLUGIN_DIR . 'payment_gateways/Mollie/mollie-api.php';

    if ( ! $mollie_payment_id ) {
        $mollie_payment_id = eme_sanitize_request( $_POST['id'] ?? '' );
    }
    if ( empty( $mollie_payment_id ) ) {
        return 'failed';
    }
    try {
        $mollie_payment = eme_mollie_request(
            'GET',
            'payments/' . rawurlencode( $mollie_payment_id ),
            [],
            $api_key
        );
    } catch ( Exception $e ) {
        return 'failed';
    }
    $payment_id = intval( $mollie_payment->metadata->payment_id ?? 0 );
    $payment    = eme_get_payment( $payment_id );
    if ( !$payment ) {
        return 'failed'; // payment doesn't exist, let's quit
    }
    // The payment is paid and isn't refunded or charged back
    $mollie_status = $mollie_payment->status ?? '';
    if ( $mollie_status === 'paid' && empty( $mollie_payment->_links->refunds ) && empty( $mollie_payment->_links->chargebacks ) ) {
        $expected_cur = eme_payment_currency( $payment );
        $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
        if ( ! eme_payment_currency_matches( $mollie_payment->amount->currency ?? null, $expected_cur ) ) {
            error_log( 'EME notification_mollie currency mismatch' );
            return 'failed';
        }
        $amount_paid = floatval( $mollie_payment->amount->value );
        if ( ! eme_payment_amount_is_sufficient( $amount_paid, $expected_price ) ) {
            error_log( "EME mollie completion price mismatch for payment $payment_id: paid $amount_paid, expected $expected_price" );
            return 'failed';
        }
        if (!eme_mark_payment_paid( $payment_id, 1, $gateway, $mollie_payment_id )) {
            return 'failed';
        }
        return 'paid';
    }
    // e.g. SEPA direct debit: accepted but not yet settled, or authorized but not yet captured
    if ( $mollie_status === 'pending' || $mollie_status === 'authorized' ) {
        return 'pending';
    }
    return 'failed';
}

function eme_charge_bancontactwero() {
    $gateway          = 'bancontactwero';
    $events_page_link = eme_get_events_page();
    $payment_id       = intval( $_POST['payment_id'] ?? 0 );
    $price            = floatval( $_POST['price'] ?? 0 );
    $cur              = eme_sanitize_request( $_POST['cur'] ?? '' );
    $description      = eme_sanitize_request( $_POST['description'] ?? '' );
    $payment          = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        eme_payment_charge_abort( $payment, $gateway, 4, "rejected stale payment $payment_id" );
    }
    if ( $payment['target'] == 'member' ) {
        $bulkId = "members";
    } elseif ( $payment['target'] == 'fs_event' ) {
        $bulkId = "frontend event";
    } else {
        $bulkId = "bookings";
    }
    $api_key = get_option( "eme_{$gateway}_api_key" );
    if ( ! $api_key ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'payment gateway is not configured' );
    }

    $return_link       = eme_payment_return_url( $payment, $gateway );
    $notification_link = add_query_arg( [ 'eme_eventAction' => "{$gateway}_notification" ], $events_page_link );

    // no cheating (price+cur locked)
    if ( empty($_POST["eme_{$gateway}_nonce"]) || ! wp_verify_nonce( $_POST["eme_{$gateway}_nonce"], "eme_{$gateway}_{$payment_id}_{$price}_{$cur}" ) ) {
        eme_payment_charge_abort( $payment, $gateway, 3 );
    }

    // Recalculate from the current payment, never from the submitted currency.
    $cur   = eme_payment_currency( $payment );
    $price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $cur, $gateway );

    // check if payment is still possible via this gateway
    eme_payment_charge_guard( $payment, $gateway );

    if ( ! class_exists( 'BancontactWero\Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/BancontactWero/src/Client.php';
    }
    $mode     = get_option( 'eme_bancontactwero_env' );
    $bancontactwero = new \BancontactWero\Client( $api_key );
    if ( preg_match( '/sandbox/', $mode ) ) {
            $bancontactwero->setEndpointTest();
    }
    try {
        $bancontactwero_payment = $bancontactwero->createPayment( 
            amount: $price,
            currency: $cur,
            description: $description,
            reference: $payment_id,
            //bulkId: $bulkId,
            callbackUrl: $notification_link,
            returnUrl: $return_link
        );
        $url = $bancontactwero_payment->_links->checkout->href ?? '';
    } catch ( Exception $e ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call failed: ' . $e->getMessage() );
    }

    if ( empty( $url ) ) {
        eme_payment_charge_abort( $payment, $gateway, 2, 'API call returned no checkout url' );
    }
    // we'll store the payment id already, so when people arrive to the redirecturl before the webhook fired, we can check for it
    eme_update_payment_pg_pid( $payment['id'], $bancontactwero_payment->paymentId );
    wp_redirect($url);
    exit;
}

function eme_complete_transaction_bancontactwero( $payment ) {
    $gateway     = 'bancontactwero';
    $api_key     = get_option( "eme_{$gateway}_api_key" );
    if ( ! $api_key ) {
        return 'failed';
    }

    $bancontactwero_paymentid = isset( $payment['pg_pid'] ) && is_scalar( $payment['pg_pid'] ) ? (string) $payment['pg_pid'] : '';
    if ( $bancontactwero_paymentid === '' ) {
        return 'failed';
    }
    if ( ! class_exists( 'BancontactWero\Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/BancontactWero/src/Client.php';
    }
    $bancontactwero = new \BancontactWero\Client( $api_key );
    $mode     = get_option( 'eme_bancontactwero_env' );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $bancontactwero->setEndpointTest();
    }
    try {
        $bancontactwero_payment = $bancontactwero->retrievePayment( $bancontactwero_paymentid );
    } catch ( Exception $e ) {
        return 'failed';
    }

    $payment_id = isset( $bancontactwero_payment->reference ) && is_scalar( $bancontactwero_payment->reference ) ? (string) $bancontactwero_payment->reference : '';
    if ( $payment_id === '' || $payment_id !== (string) $payment['id'] ) {
        error_log("EME bancontactwero error: wrong payment id $payment_id, expected {$payment['id']}");
        return 'failed';
    }

    $expected_cur   = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
    if ( ! eme_payment_currency_matches( $bancontactwero_payment->currency ?? null, $expected_cur ) ) {
        error_log( 'EME complete_transaction_bancontactwero currency mismatch' );
        return 'failed';
    }
    // The payment is paid and to be sure we also check the paid amount
    if ( ( $bancontactwero_payment->status ?? '' ) === 'SUCCEEDED' && eme_payment_amount_is_sufficient( $bancontactwero_payment->amount ?? null, $expected_price ) ) {
        if (!eme_mark_payment_paid( $payment_id, 1, $gateway, $bancontactwero_paymentid )) {
            return 'failed';
        }
        return 'paid';
    }
    return 'failed';
}

function eme_notification_bancontactwero() {
    $gateway     = 'bancontactwero';
    $api_key     = get_option( "eme_{$gateway}_api_key" );
    if ( ! $api_key ) {
        exit;
    }

    if ( ! class_exists( 'BancontactWero\Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/BancontactWero/src/Client.php';
    }
    $bancontactwero = new \BancontactWero\Client( $api_key );
    $mode     = get_option( 'eme_bancontactwero_env' );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $bancontactwero->setEndpointTest();
    }

	$payload = @file_get_contents( 'php://input' );

    // do not trust the notification, retrieve the payment from bancontactwero and check it
    $data = is_string( $payload ) ? json_decode( $payload ) : null;
    if ( ! is_object( $data ) || ! isset( $data->paymentId ) || ! is_string( $data->paymentId ) || $data->paymentId === '' ) {
        http_response_code( 400 );
        exit;
    }
    $bancontactwero_paymentid = $data->paymentId;

    $headers = array();
    if ( function_exists( 'getallheaders' ) ) {
        $request_headers = getallheaders();
        if ( is_array( $request_headers ) ) {
            $headers = $request_headers;
        }
    }
    $signature_header = null;
    foreach ( $headers as $name => $value ) {
        if ( is_string( $name ) && strcasecmp( $name, 'Signature' ) === 0 ) {
            $signature_header = $value;
            break;
        }
    }
    if ( ( ! is_string( $signature_header ) || $signature_header === '' ) && isset( $_SERVER['HTTP_SIGNATURE'] ) ) {
        $signature_header     = $_SERVER['HTTP_SIGNATURE'];
        $headers['Signature'] = $signature_header;
    }
    if ( ! is_string( $signature_header ) || $signature_header === '' ) {
        // it happened in the past that notifications arrived with signature, so just log it for now
        error_log( 'EME bancontactwero notification: no Signature header present' );
    } else {
        // for now only log issues with the signature, bancontact is not 100% reliable for that right now
        // we'll keep this for some months, once all ok in the logs we'll switch it on permanently
        try {
            if ( ! $bancontactwero->verifyWebhookSignature( is_string( $payload ) ? $payload : '', $headers ) ) {
                error_log( 'EME bancontactwero notification: signature verification failed' );
            }
        } catch ( Exception $e ) {
            error_log( 'EME bancontactwero notification: signature verification failed: ' . $e->getMessage() );
        }
    }

    try {
        $bancontactwero_payment = $bancontactwero->retrievePayment( $bancontactwero_paymentid );
    } catch ( Exception $e ) {
        http_response_code( 400 );
        exit;
    }

    // ignore notifs that are not success
    if ( ( $bancontactwero_payment->status ?? '' ) !== 'SUCCEEDED' ) {
        http_response_code( 200 );
        exit;
    }

    $payment_id = isset( $bancontactwero_payment->reference ) && is_scalar( $bancontactwero_payment->reference ) ? (string) $bancontactwero_payment->reference : '';
    $payment    = $payment_id !== '' ? eme_get_payment( $payment_id ) : false;
    if ( ! $payment || $payment_id !== (string) $payment['id'] ) {
        // notif for payment that doesn't exist, let's quit
        http_response_code( 403 );
        exit;
    }
    $expected_cur   = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, $gateway );
    if ( ! eme_payment_currency_matches( $bancontactwero_payment->currency ?? null, $expected_cur ) ) {
        error_log( 'EME notification_bancontactwero currency mismatch' );
        http_response_code( 200 );
        exit;
    }
    if ( eme_payment_amount_is_sufficient( $bancontactwero_payment->amount ?? null, $expected_price ) ) {
        eme_mark_payment_paid( $payment_id, 1, $gateway, $bancontactwero_paymentid );
    } else {
        error_log( "EME bancontactwero notification price mismatch for payment $payment_id: paid " . ( $bancontactwero_payment->amount ?? 'unknown' ) . ", expected $expected_price" );
    }
    http_response_code( 200 );
    exit;
}

function eme_refund_booking_mollie( $booking ) {
    $api_key = get_option( 'eme_mollie_api_key' );
    if ( ! $api_key ) {
        return;
    }
    require_once EME_PLUGIN_DIR . 'payment_gateways/Mollie/mollie-api.php';

    try {
        $mollie_payment = eme_mollie_request(
            'GET',
            'payments/' . rawurlencode( $booking['pg_pid'] ),
            [],
            $api_key
        );
    } catch ( Exception $e ) {
        return false;
    }

    $event = eme_get_event( $booking['event_id'] );
    if ( ! empty( $event ) ) {
        $cur = $event['currency'];
        // according to the refund example, mollie requires 2 decimals
        $price = eme_get_total_booking_price( $booking );
        $price = eme_payment_gateway_total( $price, $cur, $booking['pg'] );
        $price = sprintf( '%01.2f', $price );
        // canBeRefunded: status is paid or authorized and amountRemaining is set
        if ( eme_mollie_can_be_refunded( $mollie_payment ) && $mollie_payment->amountRemaining->currency === $cur && $mollie_payment->amountRemaining->value >= $price) {
            try {
                eme_mollie_request(
                    'POST',
                    'payments/' . rawurlencode( $mollie_payment->id ) . '/refunds',
                    [
                        'amount' => [
                            'currency' => $cur,
                            'value'    => sprintf( '%01.2f', $price ),
                        ],
                        'description' => sprintf(__( 'Booking refunded for %1$s, payment id %2$d', 'events-made-easy' ),$event['event_name'],$booking['payment_id']),
                    ],
                    $api_key
                );
                return true;
            } catch ( Exception $e ) {
                return false;
            }
        } else {
            return false;
        }
    } else {
        return false;
    }
}

function eme_notification_worldpay() {
    // for worldpay notifications to work: enable dynamic payment response in your worldpay setup, using the param MC_callback
    $worldpay_demo = get_option( 'eme_worldpay_demo' );
    if ( $worldpay_demo == 1 ) {
        $worldpay_pwd = get_option( 'eme_worldpay_test_pwd' );
    } else {
        $worldpay_pwd = get_option( 'eme_worldpay_live_pwd' );
    }

    $post_pwd        = eme_sanitize_request( $_POST['callbackPW'] );
    $trans_status    = eme_sanitize_request( $_POST['transStatus'] );
    $trans_id        = eme_sanitize_request( $_POST['transId'] );
    $test_mode       = eme_sanitize_request( $_POST ['testMode'] ?? 0 );
    $post_instid     = eme_sanitize_request( $_POST['instId'] );
    $worldpay_instid = eme_sanitize_request( get_option( 'eme_worldpay_instid' ) );
    $payment_id      = intval( $_POST['cartId'] );
    $amount          = floatval( $_POST['amount'] );

    $payment = eme_get_payment( $payment_id );
    if ( ! $payment ) {
        return;
    }
    $expected_cur = eme_payment_currency( $payment );
    $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, 'worldpay' );
    $received_cur = eme_sanitize_request( $_POST['authCurrency'] ?? ( $_POST['currency'] ?? null ) );
    if ( ! eme_payment_currency_matches( $received_cur, $expected_cur ) ) {
        error_log( 'EME notification_worldpay currency mismatch' );
        return;
    }
    if ( ! eme_payment_amount_is_sufficient( $amount, $expected_price ) ) {
        error_log( "EME worldpay notification price mismatch for payment $payment_id: paid $amount, expected $expected_price" );
        return;
    }
    if ( is_string( $worldpay_pwd ) && $worldpay_pwd !== '' && is_string( $post_pwd ) && hash_equals( $worldpay_pwd, $post_pwd ) && $trans_status == 'Y' && $test_mode == 0 && $post_instid == $worldpay_instid ) {
        eme_mark_payment_paid( $payment_id, 1, 'worldpay', $trans_id );
    }
}

function eme_notification_opayo() {
    $opayo_demo = get_option( 'eme_opayo_demo' );
    if ( $opayo_demo == 1 ) {
        $opayo_pwd = get_option( 'eme_opayo_test_pwd' );
    } else {
        $opayo_pwd = get_option( 'eme_opayo_live_pwd' );
    }

    // crypt is passed as part of the request
    if ( empty( $_GET['crypt'] ) ) {
        return;
    }
    require_once EME_PLUGIN_DIR . 'payment_gateways/opayo/eme-opayo-util.php';
    $crypt      = eme_sanitize_request( $_GET['crypt'] );
    $decrypt    = SagepayUtil::decryptAes( $crypt, $opayo_pwd );
    $decryptArr = SagepayUtil::queryStringToArray( $decrypt );
    if ( $decrypt && ! empty( $decryptArr ) ) {
        if ( $decryptArr['Status'] == 'OK' ) {
            $payment_id = $decryptArr['VendorTxCode'];
            $amount     = floatval( $decryptArr['Amount'] );
            $payment    = eme_get_payment( $payment_id );
            if ( ! $payment ) {
                return;
            }
            $expected_cur = eme_payment_currency( $payment );
            $expected_price = eme_payment_gateway_total( eme_get_payment_price( $payment_id ), $expected_cur, 'opayo' );
            $received_cur = $decryptArr['Currency'] ?? null;
            if ( ! eme_payment_currency_matches( $received_cur, $expected_cur ) ) {
                error_log( 'EME notification_opayo currency mismatch' );
                return;
            }
            if ( ! eme_payment_amount_is_sufficient( $amount, $expected_price ) ) {
                error_log( "EME opayo notification price mismatch for payment $payment_id: paid $amount, expected $expected_price" );
                return;
            }
            eme_mark_payment_paid( $payment_id, 1, 'opayo', $decryptArr['VPSTxId'] );
        }
    }
}

function eme_get_configured_pgs() {
    // allow people to change the sequence or even add their own payment gateway
    $pgs = wp_cache_get( 'eme_configured_pgs' );
    if ( $pgs === false ) {
        $pgs = [];
        if ( ! empty( get_option( 'eme_paypal_clientid' ) ) ) {
            $pgs[] = 'paypal';
        }
        if ( ! empty( get_option( 'eme_legacypaypal_business' ) ) ) {
            $pgs[] = 'legacypaypal';
        }
        if ( ! empty( get_option( 'eme_webmoney_purse' ) ) ) {
            $pgs[] = 'webmoney';
        }
        if ( ! empty( get_option( 'eme_fdgg_store_name' ) ) ) {
            $pgs[] = 'fdgg';
        }
        if ( ! empty( get_option( 'eme_mollie_api_key' ) ) ) {
            $pgs[] = 'mollie';
        }
        if ( ! empty( get_option( 'eme_bancontactwero_api_key' ) ) ) {
            $pgs[] = 'bancontactwero';
        }
        if ( ! empty( get_option( 'eme_worldpay_instid' ) ) ) {
            $pgs[] = 'worldpay';
        }
        if ( ! empty( get_option( 'eme_opayo_vendor_name' ) ) ) {
            $pgs[] = 'opayo';
        }
        if ( ! empty( get_option( 'eme_sumup_api_key' ) ) ) {
            $pgs[] = 'sumup';
        }
        if ( ! empty( get_option( 'eme_stripe_private_key' ) ) ) {
            $pgs[] = 'stripe';
        }
        if ( ! empty( get_option( 'eme_braintree_private_key' ) ) ) {
            $pgs[] = 'braintree';
        }
        if ( ! empty( get_option( 'eme_instamojo_key' ) ) ) {
            $pgs[] = 'instamojo';
        }
        if ( ! empty( get_option( 'eme_mercadopago_sandbox_token' ) ) || ! empty( get_option( 'eme_mercadopago_live_token' ) ) ) {
            $pgs[] = 'mercadopago';
        }
        if ( ! empty( get_option( 'eme_fondy_secret_key' ) ) ) {
            $pgs[] = 'fondy';
        }
        if ( ! empty( get_option( 'eme_offline_payment' ) ) ) {
            $pgs[] = 'offline';
        }
        if ( has_filter( 'eme_configured_payment_gateways' ) ) {
            $pgs = apply_filters( 'eme_configured_payment_gateways', $pgs );
        }
        wp_cache_set( 'eme_configured_pgs', $pgs, '', 10 );
    }
    return $pgs;
}

function eme_configured_pgs_descriptions() {
    $pgs            = eme_payment_gateways();
    $configured_pgs = eme_get_configured_pgs();
    foreach ($pgs as $pg=>$desc) {
        if (!in_array($pg,$configured_pgs))
            unset($pgs[$pg]);
    }
    return $pgs;
}

function eme_event_can_pay_online( $event ) {
    // count the online payment gateways active for this event
    if ( empty( $event['event_properties']['payment_gateways'] ) || !is_array( $event['event_properties']['payment_gateways'] ) )
        return 0;
    $pgs      = eme_get_configured_pgs();
    $pg_count = 0;
    foreach ( $pgs as $pg ) {
        if ( !eme_is_offline_pg($pg) && in_array($pg, $event['event_properties']['payment_gateways']) ) {
            ++$pg_count;
        }
    }
    return $pg_count;
}

function eme_event_has_pg_configured( $event, $gateway ) {
    if ( !eme_event_count_pgs( $event ) )
        return false;
    if ( in_array( $gateway, $event['event_properties']['payment_gateways'] ) )
        return true;
    return false;
}

function eme_event_has_pgs_configured( $event ) {
    if ( eme_event_count_pgs( $event ) > 0 ) {
        return true;
    }
    return false;
}

function eme_membership_can_pay_online( $membership ) {
    // count the payment gateways active for this event
    if ( empty( $membership['properties']['payment_gateways'] ) || !is_array( $membership['properties']['payment_gateways'] ) )
        return 0;
    $pgs      = eme_get_configured_pgs();
    $pg_count = 0;
    foreach ( $pgs as $pg ) {
        if ( !eme_is_offline_pg($pg) && in_array($pg, $membership['properties']['payment_gateways']) ) {
            ++$pg_count;
        }
    }
    return $pg_count;
}

function eme_membership_has_pg_configured( $membership, $gateway ) {
    if ( !eme_membership_count_pgs( $membership ) )
        return false;
    if ( in_array( $gateway, $membership['properties']['payment_gateways'] ) )
        return true;
    return false;
}

function eme_membership_has_pgs_configured( $membership ) {
    if ( eme_membership_count_pgs( $membership ) > 0 ) {
        return true;
    }
    return false;
}

function eme_fs_event_has_pg_configured( $gateway ) {
    if ( !eme_fs_event_count_pgs() )
        return false;
    $eme_fs_options = get_option('eme_fs');
    if ( isset($eme_fs_options['payment_gateways']) && is_array($eme_fs_options['payment_gateways']) && in_array( $gateway, $eme_fs_options['payment_gateways'] ) )
        return true;
    return false;
}

function eme_fs_event_has_pgs_configured() {
    if ( eme_fs_event_count_pgs() > 0 ) {
        return true;
    }
    return false;
}

function eme_event_count_pgs( $event ) {
    // count the payment gateways active for this event
    if ( empty( $event['event_properties']['payment_gateways'] ) || !is_array( $event['event_properties']['payment_gateways'] ) )
        return 0;
    $pgs      = eme_get_configured_pgs();
    $pg_count = 0;
    foreach ( $pgs as $pg ) {
        if ( in_array($pg, $event['event_properties']['payment_gateways']) ) {
            ++$pg_count;
        }
    }
    return $pg_count;
}

function eme_membership_count_pgs( $membership ) {
    // count the payment gateways active for this event
    if ( empty( $membership['properties']['payment_gateways'] ) || !is_array( $membership['properties']['payment_gateways'] ) )
        return 0;
    $pgs      = eme_get_configured_pgs();
    $pg_count = 0;
    foreach ( $pgs as $pg ) {
        if ( in_array($pg, $membership['properties']['payment_gateways']) ) {
            ++$pg_count;
        }
    }
    return $pg_count;
}

function eme_fs_event_count_pgs( ) {
    $pgs            = eme_get_configured_pgs();
    $pg_count       = 0;
    $eme_fs_options = get_option('eme_fs');
    foreach ( $pgs as $pg ) {
        if ( isset($eme_fs_options['payment_gateways']) && in_array($pg, $eme_fs_options['payment_gateways']) ) {
            ++$pg_count;
        }
    }
    return $pg_count;
}

function eme_event_get_first_pg( $event ) {
    $pgs = eme_get_configured_pgs();
    foreach ( $pgs as $pg ) {
        if ( !empty($event['event_properties']['payment_gateways']) && in_array($pg, $event['event_properties']['payment_gateways']) ) {
            return $pg;
        }
    }
    return false;
}

function eme_membership_get_first_pg( $membership ) {
    $pgs = eme_get_configured_pgs();
    foreach ( $pgs as $pg => $value ) {
        if ( !empty($membership['properties']['payment_gateways']) && in_array($pg, $membership['properties']['payment_gateways']) ) {
            return $pg;
        }
    }
    return false;
}

function eme_fs_event_get_first_pg( ) {
    $eme_fs_options = get_option('eme_fs');
    $pgs            = eme_get_configured_pgs();
    foreach ( $pgs as $pg => $value ) {
        if ( !empty($eme_fs_options['payment_gateways']) && in_array($pg, $eme_fs_options['payment_gateways']) ) {
            return $pg;
        }
    }
    return false;
}

function eme_create_fs_event_payment( $event_id ) {
    global $wpdb;
    $payments_table           = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $payment_id               = false;
    $payment                  = [];
    $payment['random_id']     = eme_random_id();
    $payment['related_id']    = $event_id;
    $payment['target']        = 'fs_event';
    $payment['creation_date'] = current_time( 'mysql', false );
    if ( $wpdb->insert( $payments_table, $payment ) ) {
        $payment_id = $wpdb->insert_id;
    }
    return $payment_id;
}

function eme_create_member_payment( $member_id ) {
    global $wpdb;
    $payments_table           = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $members_table            = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $payment_id               = false;
    $payment                  = [];
    $payment['random_id']     = eme_random_id();
    $payment['related_id']    = $member_id;
    $payment['target']        = 'member';
    $payment['creation_date'] = current_time( 'mysql', false );
    if ( $wpdb->insert( $payments_table, $payment ) ) {
        $payment_id           = $wpdb->insert_id;
        $where['member_id']   = $member_id;
        $fields['unique_nbr'] = eme_unique_nbr( $payment_id );
        $fields['payment_id'] = $payment_id;
        $wpdb->update( $members_table, $fields, $where );
    }
    return $payment_id;
}

function eme_create_booking_payment( $booking_ids ) {
    global $wpdb;
    $payments_table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $bookings_table = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;

    // some safety
    if ( ! $booking_ids ) {
        return false;
    }

    $payment_id               = false;
    $payment                  = [];
    $payment['random_id']     = eme_random_id();
    $payment['target']        = 'booking';
    // we don't set the related id here, since multiple bookings can be linked to one payment
    $payment['creation_date'] = current_time( 'mysql', false );
    if ( $wpdb->insert( $payments_table, $payment ) ) {
        $payment_id      = $wpdb->insert_id;
        $booking_ids_arr = explode( ',', $booking_ids );
        foreach ( $booking_ids_arr as $booking_id ) {
            $where                = [];
            $fields               = [];
            $where['booking_id']  = $booking_id;
            $fields['unique_nbr'] = eme_unique_nbr( $payment_id );
            $fields['payment_id'] = $payment_id;
            $wpdb->update( $bookings_table, $fields, $where );
        }
    }
    return $payment_id;
}

function eme_get_payment( $payment_id=0, $payment_randomid = 0, $cache = true ) {
    global $wpdb;
    $payments_table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;

    if ( $payment_id && $cache ) {
        $payment = wp_cache_get( "eme_payment $payment_id" );
    } else {
        $payment = false;
    }

    if ( $payment === false ) {
        if ( $payment_id ) {
            $prepared_sql = $wpdb->prepare( "SELECT * FROM $payments_table WHERE id=%d", $payment_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        } else {
            $prepared_sql = $wpdb->prepare( "SELECT * FROM $payments_table WHERE random_id=%s", $payment_randomid ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
        $payment = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        if ($payment_id) {
            wp_cache_set( "eme_payment $payment_id", $payment, '', 10 );
        }
    }
    return $payment;
}

function eme_get_payment_by_pg_pid( $pg_pid ) {
    global $wpdb;
    $payments_table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $prepared_sql   = $wpdb->prepare( "SELECT * FROM $payments_table WHERE pg_pid=%s", $pg_pid ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_payment_booking_ids( $payment_id ) {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT booking_id FROM $table_name WHERE status IN (%d,%d,%d) AND payment_id=%d", EME_RSVP_STATUS_APPROVED, EME_RSVP_STATUS_PENDING, EME_RSVP_STATUS_USERPENDING, $payment_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_payment_member_ids( $payment_id ) {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT member_id FROM $table_name WHERE status IN (%d,%d,%d) AND payment_id=%d", EME_MEMBER_STATUS_GRACE, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_PENDING, $payment_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_randompayment_booking_ids( $payment_randomid, $check_trash = 0 ) {
    global $wpdb;
    $payments_table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $bookings_table = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;
    if ( $check_trash ) {
        $prepared_sql = $wpdb->prepare( "SELECT $bookings_table.booking_id FROM $bookings_table LEFT JOIN $payments_table ON $bookings_table.payment_id=$payments_table.id where $bookings_table.status = %d AND $payments_table.random_id=%s", EME_RSVP_STATUS_TRASH, $payment_randomid ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    } else {
        $prepared_sql = $wpdb->prepare( "SELECT $bookings_table.booking_id FROM $bookings_table LEFT JOIN $payments_table ON $bookings_table.payment_id=$payments_table.id where $bookings_table.status IN (%d,%d,%d) AND $payments_table.random_id=%s", EME_RSVP_STATUS_APPROVED, EME_RSVP_STATUS_PENDING, EME_RSVP_STATUS_USERPENDING, $payment_randomid ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_delete_payment( $payment_id ) {
    global $wpdb;
    $payments_table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $wpdb->delete( $payments_table, [ 'id' => $payment_id ], ['%d'] );
    wp_cache_delete( "eme_payment ".$payment_id );
}

function eme_get_payment_paid( $payment ) {
    if ( $payment['target'] == 'member' ) {
        $member = eme_get_member_by_paymentid( $payment['id'] );
        return $member['paid'];
    } elseif ( $payment['target'] == 'fs_event' ) {
        // events are simple :-)
        return $payment['pg_handled'];
    } else {
        $unpaid_count = eme_payment_count_unpaid_bookings( $payment['id'] );
        if ( $unpaid_count > 0 ) {
            return 0;
        } else {
            return 1;
        }
    }
}

function eme_get_payment_seats( $payment ) {
    $seats = 0;
    // does only work for bookings of course
    if ( $payment['target'] != 'booking' ) {
        return 0;
    }

    $bookings = eme_get_bookings_by_paymentid( $payment['id'] );
    foreach ( $bookings as $booking ) {
        $seats += eme_get_total( $booking['booking_seats'] );
    }
    return $seats;
}

function eme_get_rsvp_payment_price_novat( $payment_id ) {
    $price    = 0;
    $bookings = eme_get_bookings_by_paymentid( $payment_id );
    foreach ( $bookings as $booking ) {
        $event               = eme_get_event($booking['event_id']);
        $total_booking_price = eme_get_total_booking_price( $booking );
        // take into account already received payments (in any possible way)
        if ( empty( $booking['remaining'] ) && empty( $booking['received'] ) ) {
            $remaining = $total_booking_price;
        } else {
            $remaining = $booking['remaining'];
        }
        $price += $remaining / ( 1 + $event['event_properties']['vat_pct'] / 100 );
    }
    return $price;
}
function eme_get_rsvp_payment_price_vatonly( $payment_id ) {
    $price    = 0;
    $bookings = eme_get_bookings_by_paymentid( $payment_id );
    foreach ( $bookings as $booking ) {
        $event               = eme_get_event($booking['event_id']);
        $total_booking_price = eme_get_total_booking_price( $booking );
        // take into account already received payments (in any possible way)
        if ( empty( $booking['remaining'] ) && empty( $booking['received'] ) ) {
            $remaining = $total_booking_price;
        } else {
            $remaining = $booking['remaining'];
        }
        $price += $remaining - $remaining / ( 1 + $event['event_properties']['vat_pct'] / 100 );
    }
    return $price;
}

function eme_get_rsvp_payment_price( $payment_id ) {
    $price    = 0;
    $bookings = eme_get_bookings_by_paymentid( $payment_id );
    foreach ( $bookings as $booking ) {
        $total_booking_price = eme_get_total_booking_price( $booking );
        // take into account already received payments (in any possible way)
        if ( empty( $booking['remaining'] ) && empty( $booking['received'] ) ) {
            $remaining = $total_booking_price;
        } else {
            $remaining = $booking['remaining'];
        }
        $price += $remaining;
    }
    return $price;
}

function eme_get_fs_payment_price( $payment_id ) {
    $eme_fs_options = get_option('eme_fs');
    return $eme_fs_options['price'] ?? 0;
}
function eme_get_fs_payment_price_novat( $payment_id ) {
    $vat_pct = get_option('eme_default_vat');
    $price = eme_get_fs_payment_price( $payment_id );
    return $price / ( 1 + $vat_pct / 100 );
}
function eme_get_fs_payment_price_vatonly( $payment_id ) {
    $vat_pct = get_option('eme_default_vat');
    $price = eme_get_fs_payment_price( $payment_id );
    return $price - $price / ( 1 + $vat_pct / 100 );
}

function eme_get_payment_price( $payment_id ) {
    $payment = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        return 0;
    }
    if ( $payment['target'] == 'member' ) {
        return eme_get_member_payment_price( $payment_id );
    }
    if ( $payment['target'] == 'fs_event' ) {
        return eme_get_fs_payment_price( $payment_id );
    }
    return eme_get_rsvp_payment_price( $payment_id );
}
function eme_get_payment_price_novat( $payment_id ) {
    $payment = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        return 0;
    }
    if ( $payment['target'] == 'member' ) {
        return eme_get_member_payment_price_novat( $payment_id );
    }
    if ( $payment['target'] == 'fs_event' ) {
        return eme_get_fs_payment_price_novat( $payment_id );
    }
    return eme_get_rsvp_payment_price_novat( $payment_id );
}
function eme_get_payment_price_vatonly( $payment_id ) {
    $payment = eme_get_payment( $payment_id );
    if ( empty( $payment ) ) {
        return 0;
    }
    if ( $payment['target'] == 'member' ) {
        return eme_get_member_payment_price_vatonly( $payment_id );
    }
    if ( $payment['target'] == 'fs_event' ) {
        return eme_get_fs_payment_price_vatonly( $payment_id );
    }
    return eme_get_rsvp_payment_price_vatonly( $payment_id );
}

function eme_get_member_payment_price( $payment_id ) {
    $price  = 0;
    $member = eme_get_member_by_paymentid( $payment_id );
    $price  = eme_get_total_member_price( $member );
    return $price;
}
function eme_get_member_payment_price_novat( $payment_id ) {
    $price = 0;
    $member = eme_get_member_by_paymentid( $payment_id );
    if ( empty( $member ) ) {
        return 0;
    }
    $membership = eme_get_membership( $member['membership_id'] );
    $vat_pct = $membership['properties']['vat_pct'];
    $price = eme_get_total_member_price( $member );
    return $price / ( 1 + $vat_pct / 100 );
}
function eme_get_member_payment_price_vatonly( $payment_id ) {
    $price = 0;
    $member = eme_get_member_by_paymentid( $payment_id );
    if ( empty( $member ) ) {
        return 0;
    }
    $membership = eme_get_membership( $member['membership_id'] );
    $vat_pct = $membership['properties']['vat_pct'];
    $price = eme_get_total_member_price( $member );
    return $price - $price / ( 1 + $vat_pct / 100 );
}

function eme_update_attendance_count( $booking_id ) {
    global $wpdb;
    if ( $booking_id ) {
        $table = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;
        $prepared_sql = $wpdb->prepare( "UPDATE $table SET attend_count=attend_count+1 WHERE booking_id=%d",$booking_id); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->query( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    } else {
        return false;
    }
}

function eme_get_attendance_count( $booking_id ) {
    global $wpdb;
    if ( $booking_id ) {
        $table = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;
        $prepared_sql = $wpdb->prepare( "SELECT attend_count FROM $table WHERE booking_id=%d", $booking_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    } else {
        return 0;
    }
}

function eme_update_payment_pg_pid( $payment_id, $pg_pid = '' ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_PAYMENTS_TBNAME;
    $wpdb->update(
        $table,
        [ 'pg_pid' => $pg_pid, 'pg_handled' => 0 ],
        [ 'id' => $payment_id ],
        [ '%s', '%d' ],
        [ '%d' ]
    );
    wp_cache_delete( "eme_payment ".$payment_id );
}

// Claim the observed state in one database write, rather than a read followed by an unconditional update.
function eme_claim_payment_notification( $payment, $pg_pid ) {
    global $wpdb;
    if ( ! is_scalar( $pg_pid ) || (string) $pg_pid === '' ||
         ! isset( $payment['id'], $payment['pg_handled'] ) || ! array_key_exists( 'pg_pid', $payment ) ) {
        return false;
    }
    $pg_pid = (string) $pg_pid;
    if ( (int) $payment['pg_handled'] === 1 && (string) $payment['pg_pid'] === $pg_pid ) {
        return false;
    }
    $changed = $wpdb->update(
        EME_DB_PREFIX . EME_PAYMENTS_TBNAME,
        [ 'pg_pid' => $pg_pid, 'pg_handled' => 1 ],
        [ 'id' => $payment['id'], 'pg_pid' => $payment['pg_pid'], 'pg_handled' => $payment['pg_handled'] ],
        [ '%s', '%d' ],
        [ '%d', '%s', '%d' ]
    );
    wp_cache_delete( "eme_payment " . $payment['id'] );
    return $changed === 1;
}

function eme_mark_payment_paid( $payment_id, $is_ipn = 1, $pg = '', $pg_pid = '' ) {
    $payment = eme_get_payment( $payment_id, 0, false ); // cache=false so fresh read: the claim below compares against pg_pid/pg_handled
    if ( empty( $payment ) ) {
        return false;
    }
    // check for valid bookings before claiming, otherwise a failed attempt would leave the payment claimed (pg_handled=1) and all retries would be refused
    $booking_ids = [];
    if ( $payment['target'] != 'member' && $payment['target'] != 'fs_event' ) {
        $booking_ids = eme_get_payment_booking_ids( $payment_id );
        if ( empty( $booking_ids ) ) {
            error_log( 'EME mark_payment_paid: no valid bookings for payment ' . $payment_id );
            return false;
        }
    }
    if ( $is_ipn ) {
        if ( ! eme_claim_payment_notification( $payment, $pg_pid ) ) {
            // Lost the claim: if the same pg_pid was already handled (duplicate webhook, webhook racing the return url, page refresh), the payment is paid, so report success.
            // Only a different pg_pid (or no pg_pid) counts as a real failure.
            if ( (string) $pg_pid === '' ) {
                return false;
            }
            $fresh = eme_get_payment( $payment_id, 0, false );
            return ! empty( $fresh ) && (int) $fresh['pg_handled'] === 1 && (string) $fresh['pg_pid'] === (string) $pg_pid;
        }
    } elseif ( $payment['pg_pid'] != $pg_pid ) {
        eme_update_payment_pg_pid( $payment_id, $pg_pid );
    }

    if ( $payment['target'] == 'member' ) {
        eme_accept_member_payment( $payment_id, $pg, $pg_pid );
        if ( $is_ipn ) {
            $member = eme_get_member_by_paymentid( $payment_id );
            eme_email_member_action( $member, 'ipnReceived' );
            if ( has_action( 'eme_ipn_member_action' ) ) {
                do_action( 'eme_ipn_member_action', $member );
            }
        }
        return true;
    } elseif ( $payment['target'] == 'fs_event' ) {
        // set event status to the wanted one of FS
        $eme_fs_options = get_option('eme_fs');
        eme_change_event_status($payment['related_id'],$eme_fs_options['auto_publish']);
        if ( $is_ipn ) {
            $event = eme_get_event($payment['related_id']);
            eme_email_fs_event_action( $event, 'ipnReceived' );
            if ( has_action( 'eme_ipn_fs_event_action' ) ) {
                do_action( 'eme_ipn_fs_event_action', $event );
            }
        }
        return true;
    } else {
        $total_price = eme_get_payment_price( $payment_id );
        foreach ( $booking_ids as $booking_id ) {
            $booking = eme_get_booking( $booking_id );
            $event   = eme_get_event( $booking['event_id'] );
            if ( empty( $event ) ) {
                    continue;
            }
            $mailing_approved = get_option( 'eme_rsvp_mail_notify_approved' );
            $mailing_paid     = get_option( 'eme_rsvp_mail_notify_paid' );

            $mail_sent = 0;
            if ( $event['event_properties']['auto_approve'] && $booking['status'] == EME_RSVP_STATUS_PENDING && ! $booking['waitinglist'] ) {
                if ( $event['event_properties']['ignore_pending'] ) {
                    // we check for available seats, excluding waiting list, and excluding this pending booking
                    // reason: it is very well possible that the booking is pending, being paid for but other bookings already happened and the event is now "full"
                    $seats_available = eme_are_seats_available_for( $booking['event_id'], $booking['booking_seats'], 1, $booking['booking_id'] );
                    if ( $seats_available ) {
                        $res = eme_mark_booking_paid_approved( $booking, $pg, $pg_pid );
                        if ( $res ) {
                            //booking changed, let's get it again
                            $booking = eme_get_booking( $booking_id );
                            // if the option to send a mail after payment is received is active, we don't send a second mail for approval
                            // However: if the price to pay is 0, then no payment mail is sent ... so then we do send the approval mail
                            if ( !$mail_sent && $mailing_approved && ( ! $mailing_paid || $total_price == 0 ) ) {
                                eme_email_booking_action( $booking, 'approveBooking' );
                                $mail_sent = 1;
                            }
                        }
                    } else {
                        // a pending booking got paid via payment gateway and autoapprove is on, but
                        // no more seats available ==> we'll send out a special mail then
                        $res = eme_mark_booking_paid( $booking, $pg, $pg_pid );
                        if ( $res ) {
                            //booking changed, let's get it again
                            $booking = eme_get_booking( $booking_id );
                            eme_email_booking_action( $booking, 'pendingButPaid' );
                        }
                    }
                } else {
                    $res = eme_mark_booking_paid_approved( $booking, $pg, $pg_pid );
                    if ( $res ) {
                        //booking changed, let's get it again
                        $booking = eme_get_booking( $booking_id );
                        // if the option to send a mail after payment is received is active, we don't send a second mail for approval
                        // However: if the price to pay is 0, then no payment mail is sent ... so then we do send the approval mail
                        if ( !$mail_sent && $mailing_approved && ( ! $mailing_paid || $total_price == 0 ) ) {
                            eme_email_booking_action( $booking, 'approveBooking' );
                            $mail_sent = 1;
                        }
                    }
                }
            } else {
                $res = eme_mark_booking_paid( $booking, $pg, $pg_pid );
                if ( $res ) {
                    //booking changed, let's get it again
                    $booking = eme_get_booking( $booking_id );
                }
            }

            // Send the paid email if the event price is >0, not when the total price to pay is >0, since that can be 0 due to discount
            $booking_event_price = eme_get_booking_event_price( $booking );
            if ( !$mail_sent && $mailing_paid && ($total_price > 0 || ($total_price==0 && $booking_event_price>0) ) ) {
                eme_email_booking_action( $booking, 'paidBooking' );
            }

            if ( $is_ipn ) {
                eme_email_booking_action( $booking, 'ipnReceived' );
                if ( has_action( 'eme_ipn_action' ) ) {
                    do_action( 'eme_ipn_action', $booking );
                }
            }
        }
    }
    return true;
}

function eme_replace_payment_gateway_placeholders( $format, $pg, $total_price, $currency, $vat_pct, $target='html', $lang='', $do_shortcode = 1 ) {
    $orig_target = $target;
    if ( $target == 'htmlmail' ) {
        $target = 'html';
    }
    if (empty($lang)) {
        $lang = eme_detect_lang();
    }

    $charge        = eme_payment_gateway_extra_charge( $total_price, $pg );
    $needle_offset = 0;
    preg_match_all( '/#(ESC)?_[A-Za-z0-9_]+(\{(?>[^{}]+|(?2))*\})*+/', $format, $placeholders, PREG_OFFSET_CAPTURE );
    foreach ( $placeholders[0] as $orig_result ) {
        $result             = $orig_result[0];
        $orig_result_needle = $orig_result[1] - $needle_offset;
        $orig_result_length = strlen( $orig_result[0] );
        $replacement        = '';
        $found              = 1;
        $need_escape        = 0;
        if ( strstr( $result, '#ESC' ) ) {
            $result      = str_replace( '#ESC', '#', $result );
            $need_escape = 1;
        }

        if ( preg_match( '/#_EXTRACHARGE$/', $result ) ) {
            $replacement = eme_localized_price( $charge, $currency, $target );
        } elseif ( preg_match( '/#_EXTRACHARGE_NO_VAT$/', $result ) ) {
            $price       = $charge / ( 1 + $vat_pct / 100 );
            $replacement = eme_localized_price( $price, $currency, $target );
        } elseif ( preg_match( '/#_EXTRACHARGE_VAT_ONLY$/', $result ) ) {
            $price       = $charge - $charge / ( 1 + $vat_pct / 100 );
            $replacement = eme_localized_price( $charge, $currency, $target );
        } elseif ( preg_match( '/#_CURRENCY$/', $result ) ) {
            $replacement = $currency;
        } elseif ( preg_match( '/#_CURRENCYSYMBOL$/', $result ) ) {
            $replacement = eme_localized_currencysymbol( $currency );
        } elseif ( preg_match( '/#_PRICE_INCLUDING_CHARGES$|#_GATEWAY_PRICE$/', $result ) ) {
            $price       = $total_price + $charge;
            $replacement = eme_localized_price( $price, $currency );
        } elseif ( preg_match( '/#_PRICE_INCLUDING_CHARGES_NO_VAT$|#_GATEWAY_PRICE_NO_VAT$/', $result ) ) {
            $price       = $total_price + $charge;
            $price       = $price / ( 1 + $vat_pct / 100 );
            $replacement = eme_localized_price( $price, $currency, $target );
        } elseif ( preg_match( '/#_PRICE_INCLUDING_CHARGES_VAT_ONLY$|#_GATEWAY_PRICE_VAT_ONLY$/', $result ) ) {
            $price       = $total_price + $charge;
            $price       = $price - $price / ( 1 + $vat_pct / 100 );
            $replacement = eme_localized_price( $price, $currency, $target );
        } elseif ( preg_match( '/#_PAYMENTGATEWAYUSED$/', $result ) ) {
            $pgs         = eme_payment_gateways();
            $replacement = $pgs[ $pg ];
        } else {
            $found = 0;
        }
        if ( $found ) {
            if ( $need_escape ) {
                $replacement = esc_html( preg_replace( '/\n|\r/', '', $replacement ) );
            }
            $format         = substr_replace( $format, $replacement, $orig_result_needle, $orig_result_length );
            $needle_offset += $orig_result_length - strlen( $replacement );
        }
    }

    // now, replace any language tags found in the format itself
    $format = eme_translate( $format, $lang );

    if ( $do_shortcode ) {
        return do_shortcode( $format );
    } else {
        return $format;
    }
}

function eme_payment_count_unpaid_bookings( $payment_id ) {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_BOOKINGS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT COUNT(*) FROM $table_name WHERE status IN (%d,%d,%d) AND payment_id=%d AND booking_paid=0", EME_RSVP_STATUS_APPROVED, EME_RSVP_STATUS_PENDING, EME_RSVP_STATUS_USERPENDING, $payment_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_refund_booking( $booking ) {
    if ( empty( $booking['pg'] ) || empty( $booking['pg_pid'] ) ) {
        return;
    }
    $pg = $booking['pg'];
    // let's use variable function names
    $refund_function = 'eme_refund_booking_' . $pg;
    if ( function_exists( $refund_function ) ) {
        $res = $refund_function( $booking );
        if ( $res ) {
            // now that the refund is done, mark it as unpaid
            return eme_mark_booking_unpaid( $booking );
        } else {
            return false;
        }
    } else {
        return false;
    }
}

function eme_cancel_payment_form( $payment_randomid ) {
    // not used from the admin backend, but we check to be sure
    if ( eme_is_admin_request() ) {
        return;
    }

    $booking_ids = eme_get_randompayment_booking_ids( $payment_randomid );
    if ( empty( $booking_ids ) ) {
        // check trash (already cancelled)
        $trashed_booking_ids = eme_get_randompayment_booking_ids( $payment_randomid, 1 );
        if ( empty( $trashed_booking_ids ) ) {
            // nothing found in trash either: return a generic message
            return "<div id='eme-cancel-payment-message-error' class='eme-message-error eme-cancel-payment eme-cancel-payment-error'>" . __( 'Nothing found or booking already cancelled', 'events-made-easy' ) . '</div>';
        } else {
            // something found in trash: so already cancelled
            return "<div id='eme-cancel-payment-message-error' class='eme-message-error eme-cancel-payment eme-cancel-payment-error'>" . __( 'Booking already cancelled', 'events-made-easy' ) . '</div>';
        }
    }
    $format = get_option( 'eme_cancel_payment_form_format' );

    // we need to know who did the booking, so get the first bookings person_id
    $person_ids = eme_get_booking_personids( $booking_ids );
    $person     = eme_get_person( $person_ids[0] );

	$form_id = "eme_".eme_random_id(); // JS selectors need to start with a letter, so to be sure we prefix it
    $nonce   = wp_nonce_field( "cancel payment $payment_randomid", 'eme_frontend_nonce', false, false );

    $output  = "<div id='eme-cancel-payment-message-ok-$form_id' class='eme-message-success eme-cancel-payment-message eme-cancel-payment-message-success eme-hidden'></div><div id='eme-cancel-payment-message-error-$form_id' class='eme-message-error eme-cancel-payment-message eme-cancel-payment-message-error eme-hidden'></div><div id='div_eme-cancel-payment-form-$form_id'><form id='$form_id' name='eme-cancel-payment-form' method='post' action='#'>
                $nonce
                <span id='honeypot_check'><input type='text' name='honeypot_check' value='' autocomplete='off'></span>
                <input type='hidden' name='eme_pmt_rndid' value='" . $payment_randomid . "'>
                ";
    $output .= eme_replace_cancel_payment_placeholders( $format, $person, $booking_ids );
    $output .= '</form>';
    return $output;
}

add_action( 'wp_ajax_eme_cancel_payment', 'eme_cancel_payment_ajax' );
add_action( 'wp_ajax_nopriv_eme_cancel_payment', 'eme_cancel_payment_ajax' );
add_action( 'wp_ajax_eme_get_bancontactwero_iban', 'eme_ajax_get_bancontactwero_iban' );

function eme_cancel_payment_ajax() {
    $payment_randomid = eme_sanitize_request( $_POST['eme_pmt_rndid'] );
    if ( ! isset( $_POST['honeypot_check'] ) || ! empty( $_POST['honeypot_check'] ) ) {
        $form_html = __( "Bot detected. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' );
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }
    if ( empty( $_POST['eme_frontend_nonce'] ) || ! wp_verify_nonce( $_POST['eme_frontend_nonce'], "cancel payment $payment_randomid" ) ) {
        $form_html = __( "Form tampering detected. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' );
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }

    // check the captchas
    $captcha_res = eme_check_captcha();

    $format      = get_option( 'eme_cancelled_payment_format' );
    $booking_ids = eme_get_randompayment_booking_ids( $payment_randomid );
    if ( empty( $booking_ids ) ) {
        $trashed_booking_ids = eme_get_randompayment_booking_ids( $payment_randomid, 1 );
        if ( empty( $trashed_booking_ids ) ) {
            // nothing found in trash either: return a generic message
            $form_html = __( 'Nothing found or booking already cancelled', 'events-made-easy' );
        } else {
            // something found in trash: so already cancelled
            $form_html = __( 'Booking already cancelled', 'events-made-easy' );
        }
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }
    // we need to know who did the booking, so get the first bookings person_id
    $person_ids       = eme_get_booking_personids( $booking_ids );
    $person           = eme_get_person( $person_ids[0] );
    $tmp_format       = get_option( 'eme_cancel_payment_line_format' );
    $replacement      = '';
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    foreach ( $booking_ids as $booking_id ) {
        $booking = eme_get_booking( $booking_id );
        $event   = eme_get_event( $booking['event_id'] );
        if ( empty( $event ) ) {
            continue;
        }
        // first the rsvp cutoff based on event start date
        $cancel_cutofftime    = new emeExpressiveDate( $event['event_start'], EME_TIMEZONE );
        $eme_cancel_rsvp_days = -1 * $event['event_properties']['cancel_rsvp_days'];
        $cancel_cutofftime->modifyDays( $eme_cancel_rsvp_days );
        if ( $cancel_cutofftime < $eme_date_obj_now ) {
            // cancel no longer allowed for this booking: continue the loop
            continue;
        }
        // second the rsvp cutoff based on booking age
        $cancel_cutofftime    = new emeExpressiveDate( $booking['creation_date'], EME_TIMEZONE );
        $eme_cancel_rsvp_days = $event['event_properties']['cancel_rsvp_age'];
        $cancel_cutofftime->modifyDays( $eme_cancel_rsvp_days );
        if ( $eme_cancel_rsvp_days && $cancel_cutofftime < $eme_date_obj_now ) {
            // cancel no longer allowed for this booking: continue the loop
            continue;
        }

        if ( has_action( 'eme_frontend_cancel_booking_action' ) ) {
            do_action( 'eme_frontend_cancel_booking_action', $booking );
        }
        // delete the booking before the mail is sent, so free seats are correct
        eme_trash_booking( $booking_id );
        eme_manage_waitinglist( $event );
        eme_email_booking_action( $booking, 'cancelBooking' );
        $replacement .= eme_replace_booking_placeholders( $tmp_format, $event, $booking );
    }
    $form_html = str_replace( '#_CANCEL_PAYMENT_LINE', $replacement, $format );

    // replace leftover placeholders at the end
    $form_html = eme_replace_people_placeholders( $form_html, $person );

    // don't delete the linked payment, since the booking is in trash and can still be restored
    // eme_delete_payment($booking['payment_id']);

    eme_captcha_remove( $captcha_res );
    echo wp_json_encode(
        [
            'Result'      => 'OK',
            'htmlmessage' => $form_html,
        ]
    );
    wp_die();
}

function eme_ajax_get_bancontactwero_iban() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    $ajaxResult              = [];

    if ( ! (
        current_user_can( get_option( 'eme_cap_registrations' ) ) ||
        current_user_can( get_option( 'eme_cap_author_registrations' ) ) ||
        current_user_can( get_option( 'eme_cap_approve' ) ) ||
        current_user_can( get_option( 'eme_cap_author_approve' ) ) ||
        current_user_can( get_option( 'eme_cap_list_members' ) )
    ) ) {
        $ajaxResult['Result']      = 'Error';
        $ajaxResult['htmlmessage'] = __( 'Access denied!', 'events-made-easy' );
        print wp_json_encode( $ajaxResult );
        wp_die();
    }
    $api_key = get_option( "eme_bancontactwero_api_key" );
    if ( ! $api_key ) {
        wp_die();
    }
    if ( ! class_exists( 'BancontactWero\Client' ) ) {
        require_once EME_PLUGIN_DIR . 'payment_gateways/BancontactWero/src/Client.php';
    }

    $pg_pid = isset( $_POST['pg_pid'] ) && is_string( $_POST['pg_pid'] ) ? eme_sanitize_request( $_POST['pg_pid'] ) : '';
    if ( $pg_pid === '' ) {
        wp_die();
    }
    $mode     = get_option( 'eme_bancontactwero_env' );
    $bancontactwero = new \BancontactWero\Client( $api_key );
    if ( preg_match( '/sandbox/', $mode ) ) {
        $bancontactwero->setEndpointTest();
    }
    try {
        $iban = $bancontactwero->getRefundIban( $pg_pid );
    } catch ( Exception $e ) {
        wp_die();
    }

    $ajaxResult = [];
    $ajaxResult['iban'] = $iban;
    $payment = eme_get_payment_by_pg_pid( $pg_pid );
    $ajaxResult['payment_id'] = $payment['id']; 
    print wp_json_encode( $ajaxResult );
    wp_die();
}

function echo_configured_pg($pg) {
    $configured_pgs = eme_get_configured_pgs();
    if (in_array($pg, $configured_pgs))
        echo '&nbsp;<b style="color: green;">' . esc_html__( 'Configured', 'events-made-easy' ) . '</b>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded HTML wrapper
}
