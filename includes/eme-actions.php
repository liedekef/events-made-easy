<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// the early init runs before theme functions.php is loaded, so we only call things that don't call custom filters
function eme_actions_early_init() {
    $eme_is_admin_request = eme_is_admin_request();
    if ( isset( $_GET['eme_captcha'] ) && $_GET['eme_captcha'] === 'generate' ) {
        if ( ! isset( $_GET['f'], $_GET['ts'], $_GET['eme_ctoken'] ) ||
             ! is_string( $_GET['f'] ) || ! is_string( $_GET['ts'] ) || ! is_string( $_GET['eme_ctoken'] ) ) {
            status_header( 400 );
            exit;
        }
        $captcha_id = eme_sanitize_filenamechars( $_GET['f'] );
        $ts         = intval( $_GET['ts'] ?? 0 );
        $token      = sanitize_text_field( wp_unslash( $_GET['eme_ctoken'] ?? '' ) );
        $ttl        = apply_filters( 'eme_captcha_token_ttl', 600 );
        //$rate_limit = apply_filters( 'eme_captcha_rate_limit', 10 );

        // rate limiting: max $rate_limit requests per minute per IP
        //$ip          = $_SERVER['REMOTE_ADDR'] ?? '';
        //$rate_key    = 'eme_captcha_rate_' . md5( $ip );
        //$rate_count  = (int) get_transient( $rate_key );
        //if ( $rate_count >= $rate_limit ) {
        //    status_header( 429 );
        //    echo 'Too many requests';
        //    exit;
        //}
        //set_transient( $rate_key, $rate_count + 1, 60 );

        if ( $_GET['f'] == $captcha_id && ! eme_is_empty_string( $captcha_id ) && get_option( 'eme_captcha_for_forms' )
             && $ts > 0 && $ts >= time() - $ttl && $ts <= time()
             && hash_equals( wp_hash( $captcha_id . '|' . $ts, 'nonce' ) , $token ) ) {
            eme_captcha_generate( $captcha_id );
        }
        exit;
    }
    if ( !empty( $_GET['eme_tracker_id'] ) ) {
        if ( ! is_string( $_GET['eme_tracker_id'] ) ) {
            status_header( 400 );
            exit;
        }
        $tracker_id = eme_sanitize_filenamechars( $_GET['eme_tracker_id'] );
        if ( ! eme_is_empty_string( $tracker_id ) ) {
            eme_mail_track( $tracker_id );
        }
        exit;
    }

    if ( get_query_var( 'eme_rsvp_proof' ) && !empty( $_GET['bid'] ) && !empty( $_GET['eme_hash'] ) ) {
        $booking_id = filter_var( $_GET['bid'], FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] );
        if ( ! $booking_id || ! is_string( $_GET['eme_hash'] ) ) {
            status_header( 400 );
            exit;
        }
        $get_rsvp_proof_hash = eme_sanitize_request( $_GET['eme_hash'] );
        $calc_rsvp_proof_hash = wp_hash( $booking_id . '|' . 'rsvp_proof' , 'nonce' );
        if ( hash_equals( $calc_rsvp_proof_hash, $get_rsvp_proof_hash ) ) {
            $booking = eme_get_booking( $booking_id );
            if (!empty($booking) && $booking['attend_count'] > 0 ) {
                $payment = eme_get_payment ($booking['payment_id']);
                $event   = eme_get_event( $booking['event_id'] );
                if ( $event && $payment && $payment['target'] == 'booking' ) {
                    // the 1 param at the end causes direct streaming to the browser
                    eme_generate_booking_pdf($booking, $event, $event['event_properties']['attendance_proof_tpl'], 1);
                }
            }
        }
    }

    if ( isset( $_POST['eme_ajax_action'] ) && $_POST['eme_ajax_action'] == 'task_autocomplete_people' && isset( $_POST['task_lastname'] ) ) {
        check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );
        $no_wp_die = 1;
        if ( is_user_logged_in() && isset( $_POST['eme_event_ids'] ) ) {
            $event = eme_get_event( intval( $_POST['eme_event_ids'][0] ) );
            if ( ! empty( $event ) && current_user_can( get_option( 'eme_cap_manage_task_signups' ) ) ) {
                eme_ajax_people_autocomplete( $no_wp_die );
            }
        }
        exit;
    }

    if ( isset( $_POST['eme_ajax_action'] ) && $_POST['eme_ajax_action'] == 'rsvp_autocomplete_people' && isset( $_POST['lastname'] ) ) {
        $no_wp_die = 1;

        if ( isset( $_POST['event_id'] ) && $eme_is_admin_request ) {
            check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
            // this is the case for new registrations in the backend
            $event_id = intval( $_POST['event_id'] );
            $event    = eme_get_event( $event_id );
            if ( eme_user_can_book_for_others( $event ) ) {
                eme_ajax_people_autocomplete( $no_wp_die, $event['registration_wp_users_only'] );
            }
        } elseif ( isset( $_POST['booking_id'] ) && $eme_is_admin_request ) {
            check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
            // this is the case for updating a registration in the backend
            $booking_id = intval( $_POST['booking_id'] );
            $event      = eme_get_event_by_booking_id( $booking_id );
            if ( eme_user_can_book_for_others( $event ) ) {
                eme_ajax_people_autocomplete( $no_wp_die, $event['registration_wp_users_only'] );
            }
        } elseif ( isset( $_POST['membership_id'] ) && is_user_logged_in() ) {
            if ( ( ! isset( $_POST['eme_admin_nonce'] ) && ! isset( $_POST['eme_frontend_nonce'] ) ) ||
                ( isset( $_POST['eme_admin_nonce'] ) && ! wp_verify_nonce( $_POST['eme_admin_nonce'], 'eme_admin' ) ) ||
                ( isset( $_POST['eme_frontend_nonce'] ) && ! wp_verify_nonce( $_POST['eme_frontend_nonce'], 'eme_frontend' ) ) ) {
                header( 'Content-type: application/json; charset=utf-8' );
                echo wp_json_encode( __( 'Access denied!', 'events-made-easy' ) );
                if ( wp_doing_ajax() ) {
                    wp_die( -1, 403 );
                } else {
                    die( '-1' );
                }
            }
            if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
                $membership = eme_get_membership( intval( $_POST['membership_id'] ) );
                eme_ajax_people_autocomplete( $no_wp_die, $membership['properties']['registration_wp_users_only'] );
            }
        } elseif ( is_user_logged_in() && isset( $_POST['eme_event_ids'] ) ) {
            check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );
            $event          = eme_get_event( intval( $_POST['eme_event_ids'][0] ) );
            if ( ! empty( $event ) && eme_user_can_book_for_others( $event ) ) {
                eme_ajax_people_autocomplete( $no_wp_die, $event['registration_wp_users_only'] );
            }
        } else {
            header( 'Content-type: application/json; charset=utf-8' );
            echo wp_json_encode( [] );
        }
        exit;
    }
}

function eme_actions_init() {
    // first the no cache headers
    //eme_nocache_headers();

    $eme_is_admin_request = eme_is_admin_request();

    // now, first update if needed
    $db_version = intval( get_option( 'eme_version' ) );
    if ( $db_version && $db_version != EME_DB_VERSION ) {
        _eme_install();
    }

    // now first all ajax ops: exit needed
    if ( isset( $_GET ['eme_ical'] ) && $_GET ['eme_ical'] == 'public_single' && isset( $_GET ['event_id'] ) ) {
        eme_ical_single();
        exit;
    }
    if ( isset( $_GET ['eme_ical'] ) && $_GET ['eme_ical'] == 'public' ) {
        eme_ical();
        exit;
    }
    if ( isset( $_GET ['eme_sitemap'] ) && $_GET ['eme_sitemap'] == 'public' ) {
        eme_sitemap();
        exit;
    }
    if ( isset( $_GET['eme_rss'] ) && $_GET['eme_rss'] == 'main' ) {
        eme_rss();
        exit;
    }

    if ( isset( $_GET['eme_admin_action'] ) && $eme_is_admin_request ) {
        switch ( $_GET['eme_admin_action'] ) {
            case 'booking_printable':
                // accessible from backend and frontend, so we hash_equals wp_verify_nonce
                $event_id = intval( $_GET['event_id'] ?? 0 );
                $hash = $_GET['eme_admin_nonce'] ?? '';
                if ( ! $event_id || ! is_string( $hash ) || ! hash_equals( eme_admin_report_hash( $event_id, 'booking_printable' ), $hash ) ) {
                    wp_die( esc_html__( 'Access denied!', 'events-made-easy' ) );
                }
                if ( current_user_can( get_option( 'eme_cap_list_events' ) ) ) {
                    eme_printable_booking_report( $event_id );
                    exit;
                }
                break;
            case 'booking_csv':
                // accessible from backend and frontend, so we use hash_equals
                $event_id = intval( $_GET['event_id'] ?? 0 );
                $hash = $_GET['eme_admin_nonce'] ?? '';
                if ( ! $event_id || ! is_string( $hash ) || ! hash_equals( eme_admin_report_hash( $event_id, 'booking_csv' ), $hash ) ) {
                    wp_die( esc_html__( 'Access denied!', 'events-made-easy' ) );
                }
                if ( current_user_can( get_option( 'eme_cap_list_events' ) ) ) {
                    eme_csv_booking_report( $event_id );
                    exit;
                }
                break;
            case 'tasksignups_csv':
                // accessible from backend and frontend, so we use hash_equals
                $event_id = intval( $_GET['event_id'] ?? 0 );
                $hash = $_GET['eme_admin_nonce'] ?? '';
                if ( ! $event_id || ! is_string( $hash ) || ! hash_equals( eme_admin_report_hash( $event_id, 'tasksignups_csv' ), $hash ) ) {
                    wp_die( esc_html__( 'Access denied!', 'events-made-easy' ) );
                }
                if ( current_user_can( get_option( 'eme_cap_list_events' ) ) ) {
                    eme_csv_tasksignups_report( $event_id );
                    exit;
                }
                break;
            case 'export_events':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_events();
                }
                exit;
            case 'export_people':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_people();
                }
                exit;
            case 'export_locations':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_locations();
                }
                exit;
            case 'export_discounts':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_discounts();
                }
                exit;
            case 'export_dgroups':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_discountgroups();
                }
                exit;
            case 'export_countries':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_countries();
                }
                exit;
            case 'export_states':
                check_admin_referer( 'eme_admin_export', 'eme_admin_nonce' );
                if ( current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
                    eme_export_csv_states();
                }
                exit;
        }
    }

    # payment notifications can apply filters in eme_get_configured_pgs(), so these need to be in eme_actions_init, not in eme_actions_early_init
    // payment charges and eme_get_configured_pgs can apply custom filters, so we leave these in eme_actions_init too
    if ( isset( $_REQUEST['eme_eventAction'] ) ) {
        $configured_pgs = eme_get_configured_pgs();
        foreach ($configured_pgs as $pg) {
            // don't care if it is GET or POST for notifications (most use GET, fdgg uses POST)
            $notification_function = 'eme_notification_'.$pg;
            if ( $_REQUEST['eme_eventAction'] == $pg.'_notification' && function_exists($notification_function)) {
                $notification_function();
                if ($pg != "opayo") {
                    // opayo doesn't use a notification url, but sends the status along as part of the return url, so we just check
                    // the status and set paid or not, but then we continue regular flow of events
                    exit();
                }
            }

            // charge calls normally come in via POST, but let's be generic and use REQUEST too
            $charge_function = 'eme_charge_'.$pg;
            if ( $_REQUEST['eme_eventAction'] == $pg.'_charge' && function_exists($charge_function)) {
                $charge_function();
            }
        }
    }
}
add_action( 'init', 'eme_actions_init', 1 );

// setup_theme fires before the theme is loaded, thus avoiding issues with themes adding empty lines at the top and thus e.g. rendering captcha invalid
// But then the custom filters in the theme functions.php are not yet loaded, causing issues with a number of hooks here
add_action( 'setup_theme', 'eme_actions_early_init', 1 );

// load languages in time
// loading should not be needed
// but WP has issues with multisite and users with custom language and not-wp hosted plugins
add_action( 'plugins_loaded', 'eme_load_textdomain', 1 );

function eme_actions_admin_init() {
    global $current_user, $plugin_page;

    $eme_date_obj = new emeExpressiveDate( 'now', EME_TIMEZONE );
    eme_options_register();

    $user_id = $current_user->ID;
    if ( isset( $_GET['eme_notice_ignore'] ) && ( $_GET['eme_notice_ignore'] == 'hello' ) && isset( $_GET['_eme_nonce'] ) && wp_verify_nonce( $_GET['_eme_nonce'], 'eme_dismiss_notice' ) ) {
        update_user_meta( $user_id, 'eme_hello_notice_ignore', $eme_date_obj->format( 'Ymd' ) );
    }
    if ( isset( $_GET['eme_notice_ignore'] ) && ( $_GET['eme_notice_ignore'] == 'donate' ) && isset( $_GET['_eme_nonce'] ) && wp_verify_nonce( $_GET['_eme_nonce'], 'eme_dismiss_notice' ) ) {
        update_user_meta( $user_id, 'eme_donate_notice_ignore', EME_VERSION . $eme_date_obj->format( 'Ymd' ) );
    }

    // do some actions when the settings have been updated
    if ( $plugin_page == 'eme-options' && isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] == 'true' ) {
        eme_options_postsave_actions();
    }

    // add the gdpr text to the example guide
    eme_gdpr_add_suggested_privacy_content();
}
add_action( 'admin_init', 'eme_actions_admin_init' );

// GDPR export and erase filters
add_filter( 'wp_privacy_personal_data_exporters', 'eme_gdpr_register_exporters' );
add_filter( 'wp_privacy_personal_data_erasers', 'eme_gdpr_register_erasers' );

function eme_add_events_locations_link_search( $results, $query ) {
    if ( ! isset( $query['s'] ) ) {
        return $results;
    }
    // Add only on the first result page
    if ( $query['offset'] > 0 ) {
        return $results;
    }
    $events = eme_search_events( $query['s'] );
    foreach ( $events as $event ) {
        $results[] = [
            'ID'        => $event['event_id'],
            'title'     => trim( esc_html( wp_strip_all_tags( eme_translate($event['event_name']) ) . ' (' . eme_localized_datetime( $event['event_start'], EME_TIMEZONE ) . ')' ) ),
            'permalink' => eme_event_url( $event ),
            'info'      => __( 'Event', 'events-made-easy' ),
        ];
    }
    $locations = eme_search_locations( $query['s'] );
    foreach ( $locations as $location ) {
        $results[] = [
            'ID'        => $location['location_id'],
            'title'     => trim( esc_html( wp_strip_all_tags( eme_translate($location['location_name']) ) ) ),
            'permalink' => eme_location_url( $location ),
            'info'      => __( 'Location', 'events-made-easy' ),
        ];
    }
    return $results;
}
add_filter( 'wp_link_query', 'eme_add_events_locations_link_search', 10, 2 );

// events and locations in the WP search results
add_action( 'init', 'eme_search_register_post_types' );
add_filter( 'the_posts', 'eme_search_the_posts', 10, 2 );
add_filter( 'post_type_link', 'eme_search_post_type_link', 10, 2 );

function eme_actions_widgets_init() {
    register_widget( 'WP_Widget_eme_list' );
    register_widget( 'WP_Widget_eme_calendar' );
}
add_action( 'widgets_init', 'eme_actions_widgets_init' );

add_action( 'wp_head', 'eme_general_head' );
add_action( 'wp_footer', 'eme_general_footer' );
//if (get_option('eme_load_js_in_header')) {
//   add_action('wp_head', 'eme_ajaxize_calendar');
//} else {
//   add_action('wp_footer', 'eme_ajaxize_calendar');
//}
add_filter( 'oembed_discovery_links', function ( $output ) {
    return ( eme_is_single_event_page() || eme_is_single_location_page() ) ? '' : $output;
} );

function eme_admin_register_scripts() {
    wp_register_script( 'eme-sethtml', EME_PLUGIN_URL . 'js/eme_sethtml.js', [], EME_VERSION );
    wp_register_script( 'eme-select', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.js', [], EME_VERSION );
    wp_register_script( 'eme-sortable', EME_PLUGIN_URL . 'js/sortable/sortable.min.js', [ ], EME_VERSION );
    wp_register_script( 'eme-ftable', EME_PLUGIN_URL . 'js/ftable/ftable.min.js', [ ], EME_VERSION );
    wp_register_script( 'eme-basic', EME_PLUGIN_URL . 'js/eme.js', [ 'eme-select', 'eme-sethtml' ], EME_VERSION );
    wp_register_script( 'eme-admin', EME_PLUGIN_URL . 'js/eme_admin.js', [ 'eme-ftable', 'eme-sortable', 'eme-sethtml' ], EME_VERSION );

    wp_register_style( 'eme-leaflet-css', EME_PLUGIN_URL . 'js/leaflet-1.9.4/leaflet.css', [], EME_VERSION );
    wp_register_script( 'eme-leaflet-maps', EME_PLUGIN_URL . 'js/leaflet-1.9.4/leaflet.js', [ ], EME_VERSION );
    wp_register_script( 'eme-edit-maps', EME_PLUGIN_URL . 'js/eme_edit_maps.js', [ 'eme-basic', 'eme-leaflet-maps' ], EME_VERSION );
    wp_register_script( 'eme-autocomplete-form', EME_PLUGIN_URL . 'js/eme_autocomplete_form.js', [ 'eme-basic' ], EME_VERSION );
    wp_register_script( 'eme-options', EME_PLUGIN_URL . 'js/eme_admin_options.js', [ ], EME_VERSION );
    wp_register_script( 'eme-formfields', EME_PLUGIN_URL . 'js/eme_admin_fields.js', [ 'eme-sethtml' ], EME_VERSION );

    // jodit stuff
    wp_register_script('jodit-js', EME_PLUGIN_URL . 'js/jodit/jodit.fat.min.js', [], EME_VERSION);
    wp_register_style('jodit-css', EME_PLUGIN_URL . 'js/jodit/jodit.fat.min.css', [], EME_VERSION);
    wp_register_script('eme-jodit', EME_PLUGIN_URL . 'js/eme_jodit.js', ['jodit-js'], EME_VERSION);

    $locale_code     = determine_locale();
    $locale_code     = str_replace( '_', '-', $locale_code );
    $locale_file     = EME_PLUGIN_DIR . "js/ftable/localization/ftable.$locale_code.js";
    $locale_file_url = EME_PLUGIN_URL . "js/ftable/localization/ftable.$locale_code.js";
    // for english, no translation code is needed)
    if ( $locale_code != 'en-US' ) {
        if ( ! file_exists( $locale_file ) ) {
            $locale_code     = substr( $locale_code, 0, 2 );
            $locale_file     = EME_PLUGIN_DIR . "js/ftable/localization/ftable.$locale_code.js";
            $locale_file_url = EME_PLUGIN_URL . "js/ftable/localization/ftable.$locale_code.js";
        }
        if ( file_exists( $locale_file ) ) {
            wp_register_script( 'eme-ftable-locale', $locale_file_url, '', EME_VERSION );
        }
    }


    wp_register_script( 'eme-rsvp', EME_PLUGIN_URL . 'js/eme_admin_rsvp.js', [ 'eme-admin', 'eme-autocomplete-form' ], EME_VERSION );
    wp_register_script( 'eme-holidays', EME_PLUGIN_URL . 'js/eme_admin_holidays.js', [ 'eme-admin', 'eme-autocomplete-form' ], EME_VERSION );
    wp_register_script( 'eme-categories', EME_PLUGIN_URL . 'js/eme_admin_categories.js', [ 'eme-admin', 'eme-autocomplete-form' ], EME_VERSION );
    wp_register_script( 'eme-sendmails', EME_PLUGIN_URL . 'js/eme_admin_sendmails.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-discounts', EME_PLUGIN_URL . 'js/eme_admin_discounts.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-countries', EME_PLUGIN_URL . 'js/eme_admin_countries.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-people', EME_PLUGIN_URL . 'js/eme_admin_people.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-templates', EME_PLUGIN_URL . 'js/eme_admin_templates.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-tasksignups', EME_PLUGIN_URL . 'js/eme_admin_tasksignups.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-members', EME_PLUGIN_URL . 'js/eme_admin_members.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-events', EME_PLUGIN_URL . 'js/eme_admin_events.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-locations', EME_PLUGIN_URL . 'js/eme_admin_locations.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_script( 'eme-attendances', EME_PLUGIN_URL . 'js/eme_admin_attendances.js', [ 'eme-admin' ], EME_VERSION );
    wp_register_style( 'eme_textsec', EME_PLUGIN_URL . 'css/text-security/text-security-disc.css', [], EME_VERSION );
    wp_register_style( 'eme_stylesheet', EME_PLUGIN_URL . 'css/eme.css', [], EME_VERSION );
    $eme_css_name = get_stylesheet_directory() . '/eme.css';
    if ( file_exists( $eme_css_name ) ) {
        wp_register_style( 'eme_stylesheet_extra', get_stylesheet_directory_uri() . '/eme.css', [ 'eme_stylesheet' ], EME_VERSION );
    }
    wp_register_style( 'eme-ftable-css', EME_PLUGIN_URL . 'js/ftable/themes/lightcolor/gray/ftable.min.css', [], EME_VERSION );
    wp_register_style( 'eme-select-css', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.css', [], EME_VERSION );
    wp_register_style( 'eme-ftables-css', EME_PLUGIN_URL . 'css/ftables.css', [], EME_VERSION );
    eme_admin_enqueue_js();
}
add_action( 'admin_enqueue_scripts', 'eme_admin_register_scripts' );

function eme_register_scripts() {
    // the frontend also needs the datepicker (the month filter) and also for custom fields
    if ( get_option( 'eme_load_js_in_header' ) ) {
        $load_js_in_footer = false;
    } else {
        $load_js_in_footer = true;
    }
    $language = eme_detect_lang();

    wp_register_script( 'eme-select', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.js', [], EME_VERSION );
    // when loading scripts in footer, the html is already loaded and present, so defer does nothing usefull anymore (defer only really usefull in header)
    //wp_register_script( 'eme-basic', EME_PLUGIN_URL . 'js/eme.js', [ ], EME_VERSION, [ 'in_footer' => $load_js_in_footer, 'strategy' => 'defer' ] );
    wp_register_script( 'eme-sethtml', EME_PLUGIN_URL . 'js/eme_sethtml.js', [ ], EME_VERSION, [ 'in_footer' => $load_js_in_footer ] );
    wp_register_script( 'eme-basic', EME_PLUGIN_URL . 'js/eme.js', [ 'eme-sethtml' ], EME_VERSION, [ 'in_footer' => $load_js_in_footer ] );
    $eme_fs_options = get_option('eme_fs');
    /* translators: "state" refers to a geographical region (e.g., province, canton, department) */
    $translation_array = [
        'translate_plugin_url'         => EME_PLUGIN_URL,
        'translate_ajax_url'           => esc_url( admin_url( 'admin-ajax.php' ) ),
        'translate_selectstate'        => __( 'Select state', 'events-made-easy' ),
        'translate_selectcountry'      => __( 'Select country', 'events-made-easy' ),
        'translate_optionselect'       => __( 'Make your choice', 'events-made-easy' ),
        'translate_frontendnonce'      => wp_create_nonce( 'eme_frontend' ),
        'translate_error'              => __( 'An error has occurred', 'events-made-easy' ),
        'translate_clear'              => __( 'Clear', 'events-made-easy' ),
        'translate_mailingpreferences' => __( 'Mailing preferences', 'events-made-easy' ),
        'translate_yessure'            => __( "Yes, I'm sure", 'events-made-easy' ),
        'translate_firstDayOfWeek'     => get_option( 'start_of_week' ),
        'translate_pleasewait'         => __( 'Please wait', 'events-made-easy' ),
        'translate_fs_wysiwyg'         => !empty($eme_fs_options['use_wysiwyg']) ? 'true': 'false',
        'translate_flanguage'          => $language,
        'translate_minutesStep'        => intval(get_option( 'eme_timepicker_minutesstep' )),
        'translate_fdateformat'        => EME_WP_DATE_FORMAT,
        'translate_ftimeformat'        => EME_WP_TIME_FORMAT,
        'translate_fdatetimeformat'    => EME_WP_DATE_FORMAT . ' ' . EME_WP_TIME_FORMAT
    ];
    wp_localize_script( 'eme-basic', 'emebasic', $translation_array );

    if ( get_option( 'eme_use_client_clock' ) && ! isset( $_COOKIE['eme_client_time'] ) ) {
        // client clock should be executed asap, so load it in the header, and no defer
        $translation_array = [
            'translate_ajax_url' => esc_url( admin_url( 'admin-ajax.php' ) ),
        ];
        wp_register_script( 'eme-client_clock_submit', EME_PLUGIN_URL . 'js/client-clock.js', [ ], EME_VERSION );
        wp_localize_script( 'eme-client_clock_submit', 'emeclock', $translation_array );
        wp_enqueue_script( 'eme-client_clock_submit' );
    }

    // the frontend also needs the autocomplete (rsvp form)
    $search_tables = get_option( 'eme_autocomplete_sources' );
    if ( $search_tables != 'none' && is_user_logged_in() ) {
        wp_register_script( 'eme-autocomplete-form', EME_PLUGIN_URL . 'js/eme_autocomplete_form.js', [ 'eme-basic' ], EME_VERSION, [ 'in_footer' => $load_js_in_footer ] );
    }
    $eme_map_is_active = get_option( 'eme_map_is_active' );
    if ( $eme_map_is_active) {
        wp_register_script( 'eme-leaflet-maps', EME_PLUGIN_URL . 'js/leaflet-1.9.4/leaflet.js', [ ], EME_VERSION, [ 'in_footer' => true ] );
        wp_register_script( 'eme-leaflet-gestures', EME_PLUGIN_URL . 'js/leaflet-gesturehandling-1.2.1/leaflet-gesture-handling.min.js', [ 'eme-leaflet-maps' ], EME_VERSION, [ 'in_footer' => true ] );
        wp_register_script( 'eme-leaflet-markercluster', EME_PLUGIN_URL . 'js/leaflet-markercluster-1.4.1/leaflet.markercluster.js', [ 'eme-leaflet-maps' ], EME_VERSION, [ 'in_footer' => true ] );
        wp_register_style( 'eme-leaflet-css', EME_PLUGIN_URL . 'js/leaflet-1.9.4/leaflet.css', [], EME_VERSION );
        wp_register_style( 'eme-markercluster-css1', EME_PLUGIN_URL . 'js/leaflet-markercluster-1.4.1/MarkerCluster.css', [], EME_VERSION );
        wp_register_style( 'eme-markercluster-css2', EME_PLUGIN_URL . 'js/leaflet-markercluster-1.4.1/MarkerCluster.Default.css', [], EME_VERSION );
        wp_register_style( 'eme-gestures-css', EME_PLUGIN_URL . 'js/leaflet-gesturehandling-1.2.1/leaflet-gesture-handling.min.css', [], EME_VERSION );
        wp_register_script( 'eme-show-maps', EME_PLUGIN_URL . 'js/eme_show_maps.js', [ 'eme-leaflet-maps', 'eme-sethtml' ], EME_VERSION, [ 'in_footer' => true ] );
        $translation_array = [
            'translate_addressnotfound' => __('Address not found', 'events-made-easy' ),
            'translate_couldnotcalcroute' => __('Could not calculate route', 'events-made-easy' ),
            'translate_osm_url' => get_option( 'eme_osm_url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png' ),
            'translate_osm_attribution' => get_option( 'eme_osm_attribution', 'Map data &copy; <a href="https://openstreetmap.org">OpenStreetMap</a>' ),
        ];
        wp_localize_script( 'eme-show-maps', 'emeshowmaps', $translation_array );
        wp_register_script( 'eme-edit-maps', EME_PLUGIN_URL . 'js/eme_edit_maps.js', [ 'eme-basic', 'eme-leaflet-maps' ], EME_VERSION, [ 'in_footer' => true ] );
        wp_register_script( 'eme-leaflet-routing', EME_PLUGIN_URL . 'js/leaflet-routing-machine-3.2.12/leaflet-routing-machine.min.js', [ 'eme-leaflet-maps' ], EME_VERSION, [ 'in_footer' => true ] );
        wp_register_style( 'eme-leaflet-routing-css', EME_PLUGIN_URL . 'js/leaflet-routing-machine-3.2.12/leaflet-routing-machine.css', [ 'eme-leaflet-css' ], EME_VERSION );
        $translation_array = [
            'translate_map_zooming'      => get_option( 'eme_map_zooming' ) ? 'true' : 'false',
            'translate_osm_url'          => get_option( 'eme_osm_url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png' ),
            'translate_osm_attribution'  => get_option( 'eme_osm_attribution', 'Map data &copy; <a href="https://openstreetmap.org">OpenStreetMap</a>' ),
            'translate_ajax_url'         => esc_url( admin_url( 'admin-ajax.php' ) ),
            'translate_nonce_field'      => 'eme_frontend_nonce',
            'translate_nonce'            => wp_create_nonce( 'eme_frontend' ),
        ];
        wp_localize_script( 'eme-edit-maps', 'emeeditmaps', $translation_array );
        wp_register_script( 'eme-fs-location', EME_PLUGIN_URL . 'js/eme_fs.js', [ 'eme-basic', 'eme-leaflet-maps', 'eme-edit-maps', 'eme-sethtml' ], EME_VERSION, [ 'in_footer' => true ] );
    } else {
        wp_register_script( 'eme-fs-location', EME_PLUGIN_URL . 'js/eme_fs.js', [ 'eme-basic', 'eme-sethtml' ], EME_VERSION, [ 'in_footer' => true ] );
    }
    $map_is_active = $eme_map_is_active ? 'true' : 'false';
    $translation_array = [
        'translate_ajax_url'        => esc_url( admin_url( 'admin-ajax.php' ) ),
        'translate_plugin_url'      => EME_PLUGIN_URL,
        'translate_map_is_active'   => $map_is_active,
        'translate_flanguage'       => $language,
        'translate_nomatchlocation' => __( 'No matching location found', 'events-made-easy' ),
        'translate_frontendnonce'   => wp_create_nonce( 'eme_frontend' ),
    ];
    wp_localize_script( 'eme-fs-location', 'emefs', $translation_array );

    // jodit stuff
    wp_register_script('jodit-js', EME_PLUGIN_URL . 'js/jodit/jodit.fat.min.js', [], EME_VERSION, [ 'in_footer' => true ]);
    wp_register_style('jodit-css', EME_PLUGIN_URL . 'js/jodit/jodit.fat.min.css', [], EME_VERSION);
    wp_register_script('eme-jodit', EME_PLUGIN_URL . 'js/eme_jodit.js', ['jodit-js'], EME_VERSION, [ 'in_footer' => true ]);
    $translation_array = [
        'translate_joditnonce'      => wp_create_nonce( 'eme_jodit' ),
	    'translate_flanguage'       => $language,
	    'translate_insertimage'     => __('Insert image', 'events-made-easy' ),
	    'translate_insert'          => __('Insert', 'events-made-easy' ),
	    'translate_cancel'          => __('Cancel', 'events-made-easy' ),
	    'translate_insertfrommedia' => __('Insert from Media Library', 'events-made-easy' ),
	    'translate_preview'         => __('Preview', 'events-made-easy' ),
	    'translate_visual'          => __('Visual', 'events-made-easy' ),
	    'translate_code'            => __('Code', 'events-made-easy' ),
	    'translate_insertnbsp'      => __('Insert non-breaking space', 'events-made-easy' ),
	];
    wp_localize_script( 'eme-jodit', 'emejodit', $translation_array );

    if ( get_option( 'eme_recaptcha_for_forms' ) ) {
        // using explicit rendering of the captcha would allow to capture the widget id and reset it if needed, but we won't use that ...
        wp_register_script( 'eme-recaptcha', 'https://www.google.com/recaptcha/enterprise.js', [ 'eme-basic' ], false, [ 'strategy' => 'async', 'in_footer' => true ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NoExplicitVersion -- External CDN script, version is managed by provider.
    }
    if ( get_option( 'eme_hcaptcha_for_forms' ) ) {
        wp_register_script( 'eme-hcaptcha', 'https://js.hcaptcha.com/1/api.js', [ 'eme-basic' ], false, [ 'strategy' => 'async', 'in_footer' => true ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NoExplicitVersion -- External CDN script, version is managed by provider.
    }
    if ( get_option( 'eme_cfcaptcha_for_forms' ) ) {
        wp_register_script( 'eme-cfcaptcha', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [ 'eme-basic' ], false, [ 'strategy' => 'async', 'in_footer' => true ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NoExplicitVersion,PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- External CDN script, version is managed by provider.
    }
    if ( get_option( 'eme_friendlycaptcha_for_forms' ) ) {
        wp_register_script( 'eme-friendlycaptcha', 'https://cdn.jsdelivr.net/npm/@friendlycaptcha/sdk@0.2.0/site.compat.min.js', [ 'eme-basic' ], false, [ 'strategy' => 'async', 'in_footer' => true ] ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NoExplicitVersion,PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- External CDN script, version is managed by provider.
    }
}
add_action( 'wp_enqueue_scripts', 'eme_register_scripts' );

function eme_enqueue_frontend() {
    if ( ! wp_script_is( 'eme-basic', 'enqueued' ) ) {
        eme_enqueue_datetimepicker();
        wp_enqueue_script( 'eme-select' );
        // for english, no translation code is needed)
        wp_enqueue_script( 'eme-basic' );
        wp_enqueue_style( 'eme-select-css', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.css', [], EME_VERSION );

        wp_enqueue_style( 'eme_textsec', EME_PLUGIN_URL . 'css/text-security/text-security-disc.css', [], EME_VERSION );
        wp_enqueue_style( 'eme_stylesheet', EME_PLUGIN_URL . 'css/eme.css', [], EME_VERSION );
        $eme_css_name = get_stylesheet_directory() . '/eme.css';
        if ( file_exists( $eme_css_name ) ) {
            wp_enqueue_style( 'eme_stylesheet_extra', get_stylesheet_directory_uri() . '/eme.css', [ 'eme_stylesheet' ], EME_VERSION );
        }
    }
}

add_action( 'template_redirect', 'eme_template_redir' );
add_action( 'admin_notices', 'eme_admin_notices' );

function eme_admin_notices() {
    global $pagenow, $plugin_page;
    $current_user = wp_get_current_user();
    $user_id      = $current_user->ID;
    $eme_date_obj = new emeExpressiveDate( 'now', EME_TIMEZONE );

    $events_page_id = eme_get_events_page_id();
    if ( $pagenow == 'post.php' && isset( $_GET['action'] ) && $_GET['action'] == 'edit' && isset( $_GET['post'] ) && $_GET['post'] == "$events_page_id" ) {
        // translators: %s is the URL to the settings page
        $message = sprintf( __( "This page corresponds to <strong>Events Made Easy</strong> events page. Its content will be overriden by <strong>Events Made Easy</strong>. If you want to display your content, you can can assign another page to <strong>Events Made Easy</strong> in the <a href='%s'>Settings</a>. ", 'events-made-easy' ), 'admin.php?page=eme-options' );
        $notice  = "<div class='error'><p>$message</p></div>";
        echo wp_kses_post( $notice );
    }

    // only show the notices to admin users
    $allowed_roles = [ 'administrator' ];
    if ( array_intersect( $allowed_roles, $current_user->roles ) ) {
        $single                   = true;
        $eme_hello_notice_ignore  = get_user_meta( $user_id, 'eme_hello_notice_ignore', $single );
        $eme_donate_notice_ignore = get_user_meta( $user_id, 'eme_donate_notice_ignore', $single );
        if ($eme_donate_notice_ignore ) {
            // if the donate notice doesn't contain the current version, show the notice
            if ( ! preg_match( '/^'.EME_VERSION.'/', $eme_donate_notice_ignore ) ) {
                $eme_donate_notice_ignore = '';
            } else {
                $eme_donate_notice_ignore = preg_replace( '/^'.EME_VERSION.'/', '', $eme_donate_notice_ignore );
                // let's show the donate notice again after 3 months
                if ( intval( $eme_date_obj->format( 'Ymd' ) ) - intval( $eme_donate_notice_ignore ) > 90 ) {
                    $eme_donate_notice_ignore = '';
                }
            }
        }
        if ( empty($eme_hello_notice_ignore) && !empty($plugin_page) && preg_match( '/^eme-/', $plugin_page ) ) { ?>
        <div class="notice-updated notice" style="padding: 10px 10px 10px 10px; border: 1px solid #ddd; background-color:#FFFFE0;"><?php
			/* translators: 1: user name, 2: widgets URL, 3: widgets title, 4: template tags URL, 5: template tags title, 6: shortcodes URL, 7: shortcodes title, 8: settings URL, 9: settings title, 10: dismiss title */
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML format string with escaped arguments
			printf(
				__( "<p>Hey, <strong>%1\$s</strong>, welcome to <strong>Events Made Easy</strong>! We hope you like it around here.</p><p>Now it's time to insert events lists through <a href='%2\$s' title='%3\$s'>widgets</a>, <a href='%4\$s' title='%5\$s'>template tags</a> or <a href='%6\$s' title='%7\$s'>shortcodes</a>.</p><p>By the way, have you taken a look at the <a href='%8\$s' title='%9\$s'>Settings page</a>? That's where you customize the way events and locations are displayed.</p><p>What? Tired of seeing this advice? I hear you, <a href='#' class='eme-dismiss-notice' data-notice='hello' title='%10\$s'>click here</a> and you won't see this again!</p>", 'events-made-easy' ),
				esc_html( $current_user->display_name ),
				esc_url( admin_url( 'widgets.php' ) ),
				esc_attr__( 'Widgets page', 'events-made-easy' ),
				esc_url( 'https://www.e-dynamics.be/wordpress/eme-docs/placeholders-formatting-the-content-of-events-and-locations/' ),
				esc_attr__( 'Template tags documentation', 'events-made-easy' ),
				esc_url( 'https://www.e-dynamics.be/wordpress/eme-docs/shortcodes/' ),
				esc_attr__( 'Shortcodes documentation', 'events-made-easy' ),
				esc_url( admin_url( 'admin.php?page=eme-options' ) ),
				esc_attr__( 'Change settings', 'events-made-easy' ),
				esc_attr__( "Don't show this advice again", 'events-made-easy' )
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		?></div>
<?php
        }

        if ( empty($eme_donate_notice_ignore) && !empty($plugin_page) && preg_match( '/^eme-/', $plugin_page ) ) {
?>
<div class="notice-updated notice" style="padding: 10px 10px 10px 10px; border: 1px solid #ddd; background-color:#FFFFE0;">
    <div>
    <h3><?php esc_html_e( 'Events Made Easy has been installed or upgraded', 'events-made-easy' ); ?></h3>
    <h3><?php esc_html_e( 'Please donate to the development of Events Made Easy', 'events-made-easy' ); ?></h3>
<?php
            echo wp_kses_post( __( 'If you find <strong>Events Made Easy</strong> useful to you, please consider making a small donation to help contribute to my time invested and to further development. Thanks for your kind support!', 'events-made-easy' ) );
?>
    <br><br>
<?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- PayPal donate button, external image is intentional ?>
PayPal: <a href="https://www.paypal.com/donate/?business=SMGDS4GLCYWNG&no_recurring=0&currency_code=EUR"><img src="https://www.paypal.com/en_US/i/btn/btn_donate_LG.gif" alt="PayPal - The safer, easier way to pay online!"></a>
    <br><br>
Github: <a href="https://github.com/sponsors/liedekef">Github sponsoring</a>
    <br><br>
<?php
            printf( '<a href="#" class="eme-dismiss-notice" data-notice="donate" title="%s">%s</a>', esc_attr__("Dismiss",'events-made-easy'), esc_attr__("Dismiss",'events-made-easy') );
?>
    </div>
</div>
<?php
        }
    }
}

// when editing other profiles then your own
add_action( 'edit_user_profile', 'eme_user_profile' );
add_action( 'edit_user_profile_update', 'eme_update_user_profile' );
// when editing your own profile
add_action( 'show_user_profile', 'eme_user_profile' );
add_action( 'personal_options_update', 'eme_update_user_profile' );
// hook after user profile is updated
add_action( 'profile_update', 'eme_after_profile_update', 10, 2 );

add_action('wp_ajax_eme_dismiss_notice', 'eme_handle_dismiss_notice');
function eme_handle_dismiss_notice() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );

    if (!isset($_POST['notice'])) {
        wp_send_json_error();
    }

    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;
    $eme_date_obj = new emeExpressiveDate('now', EME_TIMEZONE);

    $notice = sanitize_text_field($_POST['notice']);

    if ($notice === 'hello') {
        update_user_meta($user_id, 'eme_hello_notice_ignore', $eme_date_obj->format('Ymd'));
    } elseif ($notice === 'donate') {
        update_user_meta($user_id, 'eme_donate_notice_ignore', EME_VERSION . $eme_date_obj->format('Ymd'));
    }

    wp_send_json_success();
}

add_action( 'wp_ajax_eme_del_upload', 'eme_del_upload_ajax' );
function eme_del_upload_ajax() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    if ( ! (current_user_can( get_option( 'eme_cap_edit_people' ) ) || current_user_can( get_option( 'eme_cap_edit_members' ) ) ) ) {
        wp_die();
    }

    if ( isset( $_POST['id'] ) && isset( $_POST['name'] ) && isset( $_POST['type'] ) && isset( $_POST['random_id'] ) && isset( $_POST['field_id'] ) && isset( $_POST['extra_id'] ) ) {
        foreach ( [ 'id', 'name', 'type', 'random_id', 'field_id', 'extra_id' ] as $key ) {
            if ( ! is_string( $_POST[ $key ] ) ) {
                wp_die( '', '', [ 'response' => 400 ] );
            }
        }
        $id = filter_var( $_POST['id'], FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] );
        if ( ! $id ) {
            wp_die( '', '', [ 'response' => 400 ] );
        }
        $type      = eme_sanitize_request( $_POST['type'] );
        $random_id = eme_sanitize_request( $_POST['random_id'] );
        // in case of empty string: don't do an intval (it would result in 0, which is not what we want)
        if ( empty( $_POST['extra_id'] ) ) {
            $extra_id = '';
        } else {
            $extra_id = intval( $_POST['extra_id'] );
        }
        $field_id = intval( $_POST['field_id'] );
        $fName    = trim( eme_sanitize_request( $_POST['name'] ) );
        $indexOFF     = strrpos( $fName, '.' );
        if ( $indexOFF !== false ) {
            $nameFile  = substr( $fName, 0, $indexOFF );
            $extension = substr( $fName, $indexOFF + 1 );
        } else {
            $nameFile  = $fName;
            $extension = 'none';
        }
        $clean     = eme_sanitize_filenamechars( $nameFile );
        $clean_ext = eme_sanitize_filenamechars( $extension );
        $random_id = eme_sanitize_filenamechars( $random_id );
        if ( empty( $clean ) || empty( $clean_ext ) || empty( $random_id ) ) {
            return;
        }
        $fname = "$random_id-$field_id-$extra_id-$clean.$clean_ext";

        if ( $type === 'people' && current_user_can( get_option( 'eme_cap_edit_people' ) ) ) {
            eme_delete_uploaded_file( $fname, $id, $type );
        } elseif ( $type === 'members' && current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            eme_delete_uploaded_file( $fname, $id, $type );
        } elseif ( $type === 'bookings' && eme_user_can_book_for_others( eme_get_event_by_booking_id( $id ) ) ) {
            eme_delete_uploaded_file( $fname, $id, $type );
        }
    }
    wp_die();
}

add_action( 'send_headers', 'eme_frontend_nocache_headers' );
function eme_frontend_nocache_headers() {
    if ( get_option( 'eme_frontend_nocache' ) ) {
        eme_nocache_headers();
    }
}

function eme_enqueue_datetimepicker() {
    if ( get_option( 'eme_load_js_in_header' ) ) {
        $load_js_in_footer = false;
    } else {
        $load_js_in_footer = true;
    }

    wp_enqueue_script( 'eme-fdatepicker', EME_PLUGIN_URL . 'js/fdatepicker/js/fdatepicker.min.js', [ ], EME_VERSION, $load_js_in_footer );
    wp_enqueue_style( 'eme-fdatepicker', EME_PLUGIN_URL . 'js/fdatepicker/css/fdatepicker.min.css', [], EME_VERSION );
    // fdatepicker only needs the language (for now)
    $language = eme_detect_lang();
    // for english, no translation code is needed)
    if ( $language != 'en' ) {
        $locale_file     = EME_PLUGIN_DIR . "js/fdatepicker/js/i18n/fdatepicker.$language.js";
        $locale_file_url = EME_PLUGIN_URL . "js/fdatepicker/js/i18n/fdatepicker.$language.js";
        if ( file_exists( $locale_file ) ) {
            wp_enqueue_script( 'eme-fdatepick-locale', $locale_file_url, [ 'eme-fdatepicker' ], EME_VERSION, $load_js_in_footer );
        }
    }
}

// action executed after plugin update
// currently not needed, so we disable the action hook
function eme_update_completed( $upgrader_object, $options ) {
    // If an update has taken place and the updated type is plugins and the plugins element exists
    if ( $options['action'] == 'update' && $options['type'] == 'plugin' && isset( $options['plugins'] ) ) {
        foreach( $options['plugins'] as $plugin ) {
            // Check to ensure it's my plugin
            if( $plugin == EME_PLUGIN_BASENAME ) {
                $current_userid = get_current_user_id();
                delete_user_meta( $current_userid, 'eme_donate_notice_ignore' );
            }
        }
    }
}
//add_action( 'upgrader_process_complete', 'eme_update_completed', 10, 2 );


add_action('wp_dashboard_setup', 'eme_custom_dashboard_widget');
function eme_custom_dashboard_widget() {
    wp_add_dashboard_widget('eme_custom_events_widget', __('Events Made Easy','events-made-easy'), 'eme_custom_dashboard_next_events');
}

function eme_custom_dashboard_next_events() {
    $format        = "<li>#_STARTDATE #_STARTTIME <a href='#_EDITEVENTURL'>#_EVENTNAME</a> </li>";
    $format_header = '<h3>'.__('List of next 10 events','events-made-easy').'</h3><ul>';
    $format_footer = '</ul>';
    echo eme_get_events_list(limit: 10, format: $format, format_header: $format_header, format_footer: $format_footer); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_get_events_list()
}

add_action( 'rest_api_init', function () {
    register_rest_route( 'events-made-easy/v1', '/processqueue/(?P<interval>\d+)', [
        'methods' => 'GET',
        'callback' => 'eme_process_queue',
        'args' => [
            'interval' => [
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric( $param );
                }
            ],
        ],
        'permission_callback' => function () {
            return current_user_can( get_option( 'eme_cap_send_other_mails' ) ) ||
                current_user_can( get_option( 'eme_cap_send_mails' ) );
        }
    ] );
    register_rest_route( 'events-made-easy/v1', '/processbounces', [
        'methods' => 'GET',
        'callback' => function () {
            $res = eme_process_bounces();
            if ( isset( $res['error'] ) ) {
                return new WP_REST_Response( [ 'error' => $res['error'] ], 500 );
            }
            $res['success'] = true;
            return new WP_REST_Response( $res, 200 );
        },
        'permission_callback' => function () {
            return current_user_can( get_option( 'eme_cap_send_other_mails' ) ) ||
                current_user_can( get_option( 'eme_cap_send_mails' ) );
        }
    ] );
} );

add_action( 'wp_ajax_eme_process_bounces', 'eme_ajax_process_bounces' );
function eme_ajax_process_bounces() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    if ( ! current_user_can( get_option( 'eme_cap_send_other_mails' ) ) &&
         ! current_user_can( get_option( 'eme_cap_send_mails' ) ) ) {
        wp_send_json_error( 'Unauthorized', 403 );
    }
    $res = eme_process_bounces();
    if ( isset( $res['error'] ) ) {
        wp_send_json_error( $res['error'] );
    }
    wp_send_json_success( $res );
}

// AJAX handler for rendering shortcodes in Jodit preview
add_action('wp_ajax_eme_jodit_preview_render', 'eme_jodit_preview_render');
function eme_jodit_preview_render() {
    check_ajax_referer( 'eme_jodit', 'eme_jodit_nonce' );
    if (!current_user_can( get_option( 'eme_cap_edit_events' ) ) ) {
        wp_send_json_error('Unauthorized', 403);
    }

    if ( empty( $_POST['html'] ) || ! is_string( $_POST['html'] ) ) {
        wp_send_json_error('No HTML received.');
    }

    // Render shortcodes in the HTML
    $content = do_shortcode(wp_unslash($_POST['html']));

    // remove potential unsecured tags
    //$rendered = apply_filters('the_content', $content);
    $rendered = eme_kses_request( $content );

    if ( ! empty( $_POST['screen_id'] ) && $_POST['screen_id'] == 'events-made-easy_page_eme-emails' ) {
        $rendered = eme_replaceiframe($rendered);
    }
    if ( ! empty( $_POST['screen_id'] ) && $_POST['screen_id'] == 'events-made-easy_page_eme-options' ) {
        if (! empty( $_POST['eme_tab'] ) && $_POST['eme_tab'] == 'rsvp') {
            if (! empty( $_POST['editor_id']) && $_POST['editor_id'] == 'eme_registration_form_format' ) {
                $new_booking = eme_new_booking();
                $new_event = eme_new_event();
                $rendered = eme_replace_rsvp_formfields_placeholders( '', $new_event, $new_booking, $rendered );
            }
        }
        if (! empty( $_POST['eme_tab'] ) && $_POST['eme_tab'] == 'emefs') {
            $rendered = eme_event_fs_form($rendered);
        }
    }

    $rendered = '<div class="jodit__preview-box jodit-context" style="position: relative; padding: 16px; min-width: 1024px; min-height: 600px; border: 0px;">' . $rendered . '</div>';
    wp_send_json_success(['html' => $rendered]);
}
?>
