<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

add_action( 'wp_ajax_eme_client_clock', 'eme_client_clock_ajax' );
add_action( 'wp_ajax_nopriv_eme_client_clock', 'eme_client_clock_ajax' );
function eme_client_clock_ajax() {
    $valid = true;
    $ret   = '0';
    // Set php clock values in an array
    $phptime_obj = new emeExpressiveDate( 'now', EME_TIMEZONE );
    // if clock data not set
    if ( ! isset( $_COOKIE['eme_client_time'] ) ) {
        // no valid data received
        $valid = false;
        // ret=1 will cause the client browser to refresh, this will allow the cookie to be read upon refresh (and so no global var is needed)
        $ret = '1';
        // Preset php clock values in client cookie for fall-back if valid client clock data isn't received.
        $client_timeinfo['eme_client_unixtime'] = (int) $phptime_obj->format( 'U' ); // Integer seconds since 1/1/1970 @ 12:00 AM
        $client_timeinfo['eme_client_seconds']  = (int) $phptime_obj->format( 's' ); // Integer second this minute (0-59)
        $client_timeinfo['eme_client_minutes']  = (int) $phptime_obj->format( 'i' ); // Integer minute this hour (0-59)
        $client_timeinfo['eme_client_hours']    = (int) $phptime_obj->format( 'h' ); // Integer hour this day (0-23)
        $client_timeinfo['eme_client_wday']     = (int) $phptime_obj->format( 'w' ); // Integer day this week (0-6), 0 = Sunday, ... , 6 = Saturday
        $client_timeinfo['eme_client_mday']     = (int) $phptime_obj->format( 'j' ); // Integer day this month 1-31)
        $client_timeinfo['eme_client_month']    = (int) $phptime_obj->format( 'n' ); // Integer month this year (1-12)
        $client_timeinfo['eme_client_fullyear'] = (int) $phptime_obj->format( 'Y' ); // Integer year (1970-9999)
    } else {
        try {
            $client_timeinfo = eme_sanitize_request( json_decode( $_COOKIE['eme_client_time'], true ) );
            if ( ! is_array( $client_timeinfo ) ) {
                $client_timeinfo = [];
            }
            $ret = '0';
        } catch ( Exception $error ) {
            $client_timeinfo = [];
            $valid = false;
        }
        if ( ! isset( $client_timeinfo['eme_client_unixtime'] ) ) {
            $client_timeinfo['eme_client_unixtime'] = (int) $phptime_obj->format( 'U' );
        }
        if ( ! isset( $client_timeinfo['eme_client_seconds'] ) ) {
            $client_timeinfo['eme_client_seconds'] = (int) $phptime_obj->format( 's' );
        }
        if ( ! isset( $client_timeinfo['eme_client_minutes'] ) ) {
            $client_timeinfo['eme_client_minutes'] = (int) $phptime_obj->format( 'i' );
        }
        if ( ! isset( $client_timeinfo['eme_client_hours'] ) ) {
            $client_timeinfo['eme_client_hours'] = (int) $phptime_obj->format( 'h' );
        }
        if ( ! isset( $client_timeinfo['eme_client_wday'] ) ) {
            $client_timeinfo['eme_client_wday'] = (int) $phptime_obj->format( 'w' );
        }
        if ( ! isset( $client_timeinfo['eme_client_mday'] ) ) {
            $client_timeinfo['eme_client_mday'] = (int) $phptime_obj->format( 'j' );
        }
        if ( ! isset( $client_timeinfo['eme_client_month'] ) ) {
            $client_timeinfo['eme_client_month'] = (int) $phptime_obj->format( 'n' );
        }
        if ( ! isset( $client_timeinfo['eme_client_fullyear'] ) ) {
            $client_timeinfo['eme_client_fullyear'] = (int) $phptime_obj->format( 'Y' );
        }
    }

    // Cast client clock values as integers to avoid mathematical errors and set in temporary local variables.
    $client_unixtime = intval( $_POST['client_unixtime'] ?? 0 );
    $client_seconds  = intval( $_POST['client_seconds'] ?? 0 );
    $client_minutes  = intval( $_POST['client_minutes'] ?? 0 );
    $client_hours    = intval( $_POST['client_hours'] ?? 0 );
    $client_wday     = intval( $_POST['client_wday'] ?? 0 );
    $client_mday     = intval( $_POST['client_mday'] ?? 0 );
    $client_month    = intval( $_POST['client_month'] ?? 0 );
    $client_fullyear = intval( $_POST['client_fullyear'] ?? 0 );

    // Client clock sanity tests
    if ( abs( $client_unixtime - $client_timeinfo['eme_client_unixtime'] ) > 300 ) {
        $valid = false; // allow +/-5 min difference
    }
    if ( abs( $client_seconds - 30 ) > 30 ) {
        $valid = false; // Seconds <0 or >60
    }
    if ( abs( $client_minutes - 30 ) > 30 ) {
        $valid = false; // Minutes <0 or >60
    }
    if ( abs( $client_hours - 12 ) > 12 ) {
        $valid = false; // Hours <0 or >24
    }
    if ( abs( $client_wday - 3 ) > 3 ) {
        $valid = false; // Weekday <0 or >6
    }
    if ( abs( $client_mday - $client_timeinfo['eme_client_mday'] ) > 30 ) {
        $valid = false; // >30 day difference
    }
    if ( abs( $client_month - $client_timeinfo['eme_client_month'] ) > 11 ) {
        $valid = false; // >11 month difference
    }
    if ( abs( $client_fullyear - $client_timeinfo['eme_client_fullyear'] ) > 1 ) {
        $valid = false; // >1 year difference
    }

    // To insure mutual consistency, don't use any client values unless they all passed the tests.
    if ( $valid ) {
        $client_timeinfo['eme_client_unixtime'] = $client_unixtime;
        $client_timeinfo['eme_client_seconds']  = $client_seconds;
        $client_timeinfo['eme_client_minutes']  = $client_minutes;
        $client_timeinfo['eme_client_hours']    = $client_hours;
        $client_timeinfo['eme_client_wday']     = $client_wday;
        $client_timeinfo['eme_client_mday']     = $client_mday;
        $client_timeinfo['eme_client_month']    = $client_month;
        $client_timeinfo['eme_client_fullyear'] = $client_fullyear;
    }

    // client cookie lifetime = 0 (the session)
    // the cookie is stored using wp_json_encode and not eme_json_encode_safe, to avoid for Object Injection
    // See https://www.owasp.org/index.php/PHP_Object_Injection
    setcookie( 'eme_client_time', wp_json_encode( $client_timeinfo ), 0, COOKIEPATH, COOKIE_DOMAIN );
    echo $ret; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed 0 or 1
    wp_die();
}

function eme_captcha_generate( $file ) {
    // 23 letters (not the "l",o","q")
    $alphabet = 'abcdefghjkmnpqrstuvwxyz';
    $random1  = substr( $alphabet, wp_rand( 1, 23 ) - 1, 1 );
    $random2  = wp_rand( 2, 9 );
    $rand     = wp_rand( 1, 23 ) - 1;
    $random3  = substr( $alphabet, wp_rand( 1, 23 ) - 1, 1 );
    $random4  = wp_rand( 2, 9 );
    $rand     = wp_rand( 1, 23 ) - 1;
    $random5  = substr( $alphabet, wp_rand( 1, 23 ) - 1, 1 );

    $randomtext = $random1 . $random2 . $random3 . $random4 . $random5;
    // strtolower not needed, $alphabet lowercase only
    //$randomtext=strtolower($randomtext);

    $res = 'eme_captcha_' . $file . '-' . md5( $randomtext );
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- filesystem check
    touch( get_temp_dir() . $res );

    $im = imagecreatetruecolor( 120, 38 );

    // some colors
    $white             = imagecolorallocate( $im, 255, 255, 255 );
    $grey              = imagecolorallocate( $im, 128, 128, 128 );
    $black             = imagecolorallocate( $im, 0, 0, 0 );
    $red               = imagecolorallocate( $im, 200, 0, 0 );
    $blue              = imagecolorallocate( $im, 0, 0, 200 );
    $green             = imagecolorallocate( $im, 0, 200, 0 );
    $background_colors = [ $red, $blue, $green, $black ];

    // draw rectangle in random color
    $background_color = $background_colors[ wp_rand( 0, 3 ) ];
    imagefilledrectangle( $im, 0, 0, 120, 38, $background_color );

    // replace font.ttf with the location of your own ttf font file
    $font           = EME_PLUGIN_DIR . 'assets/fonts/font.ttf';

    if ( function_exists( 'imagettftext' ) ) {
        // add shadow
        imagettftext( $im, 25, 8, 15, 28, $grey, $font, $random1 );
        imagettftext( $im, 25, -8, 35, 28, $grey, $font, $random2 );
        imagettftext( $im, 25, 8, 55, 28, $grey, $font, $random3 );
        imagettftext( $im, 25, -8, 75, 28, $grey, $font, $random4 );
        imagettftext( $im, 25, 8, 95, 28, $grey, $font, $random5 );

        // add text
        imagettftext( $im, 25, 8, 8, 30, $white, $font, $random1 );
        imagettftext( $im, 25, -8, 28, 30, $white, $font, $random2 );
        imagettftext( $im, 25, 8, 48, 30, $white, $font, $random3 );
        imagettftext( $im, 25, -8, 68, 30, $white, $font, $random4 );
        imagettftext( $im, 25, 8, 88, 30, $white, $font, $random5 );
    } else {
        // add shadow
        imagestring( $im, 5, 15, 5, $random1, $grey );
        imagestring( $im, 5, 35, 5, $random2, $grey );
        imagestring( $im, 5, 55, 5, $random3, $grey );
        imagestring( $im, 5, 75, 5, $random4, $grey );
        imagestring( $im, 5, 95, 5, $random5, $grey );
        // add text
        imagestring( $im, 5, 15, 7, $random1, $white );
        imagestring( $im, 5, 35, 7, $random2, $white );
        imagestring( $im, 5, 55, 7, $random3, $white );
        imagestring( $im, 5, 75, 7, $random4, $white );
        imagestring( $im, 5, 95, 7, $random5, $white );
    }

    // give image back
    header( 'Content-type: image/gif' );
    imagegif( $im );
    exit;
}

function eme_load_captcha_html() {
    $captcha_id  = "eme_".eme_random_id(); // JS selectors need to start with a letter, so to be sure we prefix it
    $captcha_url = eme_captcha_url( $captcha_id );
    if ( $captcha_url ) {
        $replacement = '<p>' . __( 'Please enter the displayed code.', 'events-made-easy' ) . '</p>';
        $replacement .= "<input type='hidden' name='eme_captcha_id' value='$captcha_id'><img class='eme-captcha-img' src='$captcha_url'><br><input required='required' type='text' name='captcha_check' id='captcha_check' autocomplete='off' class='nodynamicupdates'>";
    } else {
        $replacement = __( 'Problem while generating the captcha, please check with the site administrator', 'events-made-easy' );
    }
    return $replacement;
}

function eme_load_recaptcha_html() {
    if ( ! wp_script_is( 'eme-recaptcha', 'enqueued' ) ) {
        wp_enqueue_script( 'eme-recaptcha' );
    }

    $eme_recaptcha_sitekey = get_option( 'eme_recaptcha_site_key' );
    return '<!-- Google reCAPTCHA widget -->
        <div class="g-recaptcha" data-sitekey="' . $eme_recaptcha_sitekey . '"></div>';
}

function eme_load_hcaptcha_html() {
    if ( ! wp_script_is( 'eme-hcaptcha', 'enqueued' ) ) {
        wp_enqueue_script( 'eme-hcaptcha' );
    }

    $eme_hcaptcha_sitekey = get_option( 'eme_hcaptcha_site_key' );
    return '<!-- hCaptcha widget -->
        <div class="h-captcha" data-sitekey="' . $eme_hcaptcha_sitekey . '"></div>';
}

function eme_load_cfcaptcha_html() {
    if ( ! wp_script_is( 'eme-cfcaptcha', 'enqueued' ) ) {
        wp_enqueue_script( 'eme-cfcaptcha' );
    }

    $eme_cfcaptcha_sitekey = get_option( 'eme_cfcaptcha_site_key' );
    return '<!-- Cloudflare Turnstile Captcha widget -->
        <div class="cf-turnstile" data-sitekey="' . $eme_cfcaptcha_sitekey . '"></div>';
}

function eme_load_friendlycaptcha_html() {
    if ( ! wp_script_is( 'eme-friendlycaptcha', 'enqueued' ) ) {
        wp_enqueue_script( 'eme-friendlycaptcha' );
    }

    $eme_friendlycaptcha_sitekey = get_option( 'eme_friendlycaptcha_site_key' );
    return '<!-- Friendly Captcha widget -->
        <div class="frc-captcha" data-sitekey="' . $eme_friendlycaptcha_sitekey . '"></div>';
}

function eme_check_recaptcha() {
    $eme_recaptcha            = get_option( 'eme_recaptcha_for_forms' );
    $eme_recaptcha_site_key   = get_option( 'eme_recaptcha_site_key' );
    $eme_recaptcha_api_key    = get_option( 'eme_recaptcha_api_key' );
    $eme_recaptcha_project_id = get_option( 'eme_recaptcha_project_id' );
    if ( isset( $_POST['g-recaptcha-response'] ) && ! empty( $eme_recaptcha_api_key ) && ! empty( $eme_recaptcha_project_id ) && $eme_recaptcha ) {
        $url  = 'https://recaptchaenterprise.googleapis.com/v1/projects/' . $eme_recaptcha_project_id . '/assessments?key=' . $eme_recaptcha_api_key;
        $data = [
            'event' => [
                'token'   => eme_sanitize_request( $_POST['g-recaptcha-response'] ),
                'siteKey' => $eme_recaptcha_site_key,
            ],
        ];
        $response = wp_remote_post( $url, [
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( $data ),
        ] );
        if ( is_wp_error( $response ) ) {
            return false;
        }
        $body                = json_decode( wp_remote_retrieve_body( $response ) );
        $score               = $body->riskAnalysis->score ?? 0;
        $valid               = $body->tokenProperties->valid ?? false;
        $eme_recaptcha_score = get_option( 'eme_recaptcha_score', 0.5 );
        return $valid && $score >= (float) $eme_recaptcha_score;
    } else {
        return false;
    }
}

function eme_check_hcaptcha() {
    $eme_hcaptcha     = get_option( 'eme_hcaptcha_for_forms' );
    $eme_hcaptcha_key = get_option( 'eme_hcaptcha_secret_key' );
    if ( isset( $_POST['h-captcha-response'] ) && ! empty( $eme_hcaptcha_key ) && $eme_hcaptcha ) {
        $url      = 'https://hcaptcha.com/siteverify';
        $data     = [
            'secret'   => $eme_hcaptcha_key,
            'response' => eme_sanitize_request( $_POST['h-captcha-response'] ),
        ];
        $response = wp_remote_post( $url, [ 'body' => $data ] );
        if ( is_wp_error( $response ) ) {
            return false;
        } else {
            $body = wp_remote_retrieve_body( $response );
            $responseCaptchaData = json_decode( $body );
            if ( $responseCaptchaData->success ) {
                return true;
            } else {
                return false;
            }
        }
    } else {
        return false;
    }
}

function eme_check_cfcaptcha() {
    $eme_cfcaptcha     = get_option( 'eme_cfcaptcha_for_forms' );
    $eme_cfcaptcha_key = get_option( 'eme_cfcaptcha_secret_key' );
    if ( isset( $_POST['cf-turnstile-response'] ) && ! empty( $eme_cfcaptcha_key ) && $eme_cfcaptcha ) {
        $url      = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $data     = [
            'secret'   => $eme_cfcaptcha_key,
            'response' => eme_sanitize_request( $_POST['cf-turnstile-response'] ),
        ];
        $response = wp_remote_post( $url, [ 'body' => $data ] );
        if ( is_wp_error( $response ) ) {
            return false;
        } else {
            $body = wp_remote_retrieve_body( $response );
            $responseCaptchaData = json_decode( $body );
            if ( $responseCaptchaData->success ) {
                return true;
            } else {
                return false;
            }
        }
    } else {
        return false;
    }
}

function eme_check_friendlycaptcha() {
    $eme_friendlycaptcha           = get_option( 'eme_friendlycaptcha_for_forms' );
    $eme_friendlycaptcha_sitekey   = get_option( 'eme_friendlycaptcha_site_key' );
    $eme_friendlycaptcha_secretkey = get_option( 'eme_friendlycaptcha_secret_key' );
    if ( isset( $_POST['frc-captcha-response'] ) && ! empty( $eme_friendlycaptcha_secretkey ) && !empty($eme_friendlycaptcha_sitekey) && $eme_friendlycaptcha ) {
        $url      = 'https://global.frcapi.com/api/v2/captcha/siteverify';
        $data     = [
            'sitekey'  => $eme_friendlycaptcha_sitekey,
            'response' => eme_sanitize_request( $_POST['frc-captcha-response'] ),
        ];
        $headers  = [
            'X-API-Key' => $eme_friendlycaptcha_secretkey
        ];
        $response = wp_remote_post( $url, [ 'body' => $data, 'headers' => $headers ] );
        if ( is_wp_error( $response ) ) {
            return false;
        } else {
            $body = wp_remote_retrieve_body( $response );
            $responseCaptchaData = json_decode( $body );
            if ( $responseCaptchaData->success ) {
                return true;
            } else {
                return false;
            }
        }
    } else {
        return false;
    }
}

function eme_check_emecaptcha( $remove_upon_success = 0 ) {
    if ( empty( $_POST['eme_captcha_id'] ) ) {
        return false;
    }
    if ( empty( $_POST['captcha_check'] ) ) {
        return false;
    }
    $captcha_id = eme_sanitize_filenamechars( $_POST['eme_captcha_id'] );
    if ( empty( $captcha_id ) ) {
        return false;
    }
    // make it a bit easier for people and lowercase their response
    $captcha_response = eme_sanitize_filenamechars( strtolower( $_POST['captcha_check'] ) );
    if ( empty( $captcha_response ) ) {
        return false;
    }
    $res = get_temp_dir() . 'eme_captcha_' . $captcha_id . '-' . md5( $captcha_response );

    // normally the captcha gets removed upon validation
    // sometimes you do other form validations later on, and then this is not desired
    // because if other form validation would fail, the captcha would still be gone
    // and people would need to re-enter it
    // In such cases, call eme_captcha_remove on the file later on
    // (although there's also a cron that removes captchas older than xxx minutes, so no real requirement)
    if ( file_exists( $res ) ) {
        if ( $remove_upon_success ) {
            wp_delete_file( $res );
            return true;
        } else {
            return $res;
        }
    } else {
        return false;
    }
}

function eme_check_captcha( $properties = [], $remove_captcha_if_ok = 0 ) {
    $captcha_res = false;
    if ( (! empty( $properties ) && !empty($properties['captcha_only_logged_out'])) ||
        (empty( $properties ) && get_option( 'eme_captcha_only_logged_out' ) ) ) {
        if (is_user_logged_in()) {
            return true;
        }
    }
    $configured_captchas = eme_get_configured_captchas();
    $selected_captcha = !empty($properties) && isset($properties['selected_captcha']) && isset($configured_captchas[$properties['selected_captcha']]) ? $properties['selected_captcha'] : '';

    if ( ( ! empty( $properties ) && $selected_captcha == 'recaptcha' ) || ( empty( $properties ) && isset( $configured_captchas['recaptcha'] ) ) ) {
        $captcha_res = eme_check_recaptcha();
        if ( ! $captcha_res ) {
            $message = esc_html__( 'Please check the Google reCAPTCHA box', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $message,
                ]
            );
            wp_die();
        }
    }
    if ( ( ! empty( $properties ) && $selected_captcha == 'hcaptcha' ) || ( empty( $properties ) && isset( $configured_captchas['hcaptcha'] ) ) ) {
        $captcha_res = eme_check_hcaptcha();
        if ( ! $captcha_res ) {
            $message = esc_html__( 'Please check the hCaptcha box', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $message,
                ]
            );
            wp_die();
        }
    }
    if ( ( ! empty( $properties ) && $selected_captcha == 'cfcaptcha' ) || ( empty( $properties ) && isset( $configured_captchas['cfcaptcha'] ) ) ) {
        $captcha_res = eme_check_cfcaptcha();
        if ( ! $captcha_res ) {
            $message = esc_html__( 'Please check the Cloudflare Turnstile box', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $message,
                ]
            );
            wp_die();
        }
    }
    if ( ( ! empty( $properties ) && $selected_captcha == 'friendlycaptcha' ) || ( empty( $properties ) && isset( $configured_captchas['friendlycaptcha'] ) ) ) {
        $captcha_res = eme_check_friendlycaptcha();
        if ( ! $captcha_res ) {
            $message = esc_html__( 'Please check the Friendly Captcha box', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $message,
                ]
            );
            wp_die();
        }
    }
    if ( ( ! empty( $properties ) && $selected_captcha == 'captcha' ) || ( empty( $properties ) && isset( $configured_captchas['captcha'] ) ) ) {
        $captcha_res = eme_check_emecaptcha( $remove_captcha_if_ok );
        if ( ! $captcha_res ) {
            $message = esc_html__( 'You entered an incorrect code', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $message,
                ]
            );
            wp_die();
        }
    }
    return $captcha_res;
}

function eme_generate_captchas_html($selected_captcha = '', $eme_captcha_only_logged_out = null) {
    if ( eme_is_admin_request() ) {
        return '';
    }
    if ( $eme_captcha_only_logged_out === null ) {
        $eme_captcha_only_logged_out = get_option( 'eme_captcha_only_logged_out' );
    }
    if ( $eme_captcha_only_logged_out && is_user_logged_in() ) {
        return '';
    }

    $configured_captchas = eme_get_configured_captchas();
    if (!empty($configured_captchas)) {
        if (empty($selected_captcha))
            $selected_captcha = array_key_first($configured_captchas);
        elseif (!empty($selected_captcha) && !array_key_exists($selected_captcha, $configured_captchas))
            $selected_captcha = array_key_first($configured_captchas);
        $captcha_function = 'eme_load_'.$selected_captcha.'_html';
        if (function_exists($captcha_function))
            return $captcha_function();
    }
    return '';
}

function eme_add_missing_placeholders( $format, $add_captcha = 0, $add_dyndata = 0 ) {

    if ( $add_dyndata && ! preg_match( '/#_DYNAMICDATA/', $format ) ) {
        $text = '#_DYNAMICDATA';
        if ( preg_match( '/#_SUBMIT/', $format ) ) {
            $format = preg_replace( '/#_SUBMIT/', "$text<br>#_SUBMIT", $format );
        } else {
            $format .= $text;
        }
    }

    $configured_captchas = eme_get_configured_captchas();
    if ( $add_captcha && !empty($configured_captchas) && !preg_match( '/#_CFCAPTCHA|#_HCAPTCHA|#_RECAPTCHA|#_CAPTCHA/', $format ) ) {
        $captcha_text = '#_CAPTCHA';
        if ( preg_match( '/#_SUBMIT/', $format ) ) {
            $format = preg_replace( '/#_SUBMIT/', "$captcha_text<br>#_SUBMIT", $format );
        } else {
            $format .= $captcha_text;
        }
    }
    if ( preg_match( '/#_CAPTCHAHTML\{.*\}/s', $format ) ) {
        $format = $add_captcha && !empty($configured_captchas)
            ? preg_replace( '/#_CAPTCHAHTML\{(.*?)\}/s', '$1', $format )
            : preg_replace( '/#_CAPTCHAHTML\{(.*?)\}/s', '', $format );
    }

    if ( ! preg_match( '/#_SUBMIT/', $format ) ) {
        $format .= '<br>#_SUBMIT';
    }
    return $format;
}

function eme_captcha_remove( $captcha_file ) {
    if ( ! empty( $captcha_file ) && is_string( $captcha_file ) && file_exists( $captcha_file ) ) {
        wp_delete_file( $captcha_file );
    }
}

function eme_if_shortcode($atts, $content) {
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'tag'         => '',
            'value'       => '',
            'eq'          => '',
            'notvalue'    => '',
            'ne'          => '',
            'lt'          => '',
            'le'          => '',
            'gt'          => '',
            'ge'          => '',
            'inrange'     => '',
            'contains'    => '',
            'notcontains' => '',
            'is_empty'    => 0,
            'incsv'       => '',
            'notincsv'    => '',
        ],
        $atts
    );

    $tag = eme_replace_generic_placeholders($atts['tag']);
    $content = eme_replace_generic_placeholders($content);

    if ($atts['is_empty']) {
        if (empty($tag)) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['value']) || !empty($atts['value'])) {
        if ($tag == $atts['value']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['eq']) || !empty($atts['eq'])) {
        if ($tag == $atts['eq']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['ne']) || !empty($atts['ne'])) {
        if ($tag != $atts['ne']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['notvalue']) || !empty($atts['notvalue'])) {
        if ($tag != $atts['notvalue']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['lt']) || !empty($atts['lt'])) {
        if ($tag < $atts['lt']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['le']) || !empty($atts['le'])) {
        if ($tag <= $atts['le']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['gt']) || !empty($atts['gt'])) {
        if ($tag > $atts['gt']) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['ge']) || !empty($atts['ge'])) {
        if ($tag >= $atts['ge']) {
            return do_shortcode($content);
        }
    } elseif (!empty($atts['inrange'])) {
        $inrange_arr = explode('..', $atts['inrange']);
        if (count($inrange_arr) == 2 && is_numeric($tag) && is_numeric($inrange_arr[0]) && is_numeric($inrange_arr[1])) {
            if ($tag >= $inrange_arr[0] && $tag <= $inrange_arr[1]) {
                return do_shortcode($content);
            }
        }
    } elseif (is_numeric($atts['contains']) || !empty($atts['contains'])) {
        if (strpos($tag, $atts['contains']) !== false) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['notcontains']) || !empty($atts['notcontains'])) {
        if (strpos($tag, $atts['notcontains']) === false) {
            return do_shortcode($content);
        }
    } elseif (is_numeric($atts['incsv']) || !empty($atts['incsv'])) {
        if (preg_match('/,/', $atts['incsv'])) {
            $incsv_arr = explode(',', $atts['incsv']);
            foreach ($incsv_arr as $incsv) {
                $incsv = trim($incsv);
                if (in_array($incsv, explode(',', $tag)) || in_array($incsv, explode(', ', $tag))) {
                    return do_shortcode($content);
                }
            }
        } elseif (preg_match('/\+/', $atts['incsv'])) {
            $incsv_arr = preg_split('/\+/', $atts['incsv'], 0, PREG_SPLIT_NO_EMPTY);
            $found = 1;
            foreach ($incsv_arr as $incsv) {
                $incsv = trim($incsv);
                if (!(in_array($incsv, explode(',', $tag)) || in_array($incsv, explode(', ', $tag)))) {
                    $found = 0;
                }
            }
            if ($found) {
                return do_shortcode($content);
            }
        } else {
            $incsv = trim($atts['incsv']);
            if (in_array($incsv, explode(',', $tag)) || in_array($incsv, explode(', ', $tag))) {
                return do_shortcode($content);
            }
        }
    } elseif (is_numeric($atts['notincsv']) || !empty($atts['notincsv'])) {
        if (preg_match('/,/', $atts['notincsv'])) {
            $notincsv_arr = explode(',', $atts['notincsv']);
            $found = 0;
            foreach ($notincsv_arr as $notincsv) {
                $notincsv = trim($notincsv);
                if (in_array($notincsv, explode(',', $tag)) || in_array($notincsv, explode(', ', $tag))) {
                    $found = 1;
                }
            }
            if (!$found) {
                return do_shortcode($content);
            }
        } elseif (preg_match('/\+/', $atts['notincsv'])) {
            $notincsv_arr = preg_split('/\+/', $atts['notincsv'], 0, PREG_SPLIT_NO_EMPTY);
            $found = 0;
            foreach ($notincsv_arr as $notincsv) {
                $notincsv = trim($notincsv);
                if (in_array($notincsv, explode(',', $tag)) || in_array($notincsv, explode(', ', $tag))) {
                    $found = 1;
                }
            }
            if (!$found) {
                return do_shortcode($content);
            }
        } else {
            $notincsv = trim($atts['notincsv']);
            if (!(in_array($notincsv, explode(',', $tag)) || in_array($notincsv, explode(', ', $tag)))) {
                return do_shortcode($content);
            }
        }
    } elseif (!empty($tag)) {
        return do_shortcode($content);
    }
    // return empty in all other cases
    return '';
}

function eme_for_shortcode( $atts, $content ) {
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'min'  => 1,
            'max'  => 0,
            'list' => '',
            'sep'  => ',',
        ],
        $atts
    );
    $min         = intval( $atts['min'] );
    $max         = intval( $atts['max'] );
    $result      = '';
    $loopcounter = 1;
    if ( ! empty( $atts['list'] ) ) {
        $list   = eme_replace_generic_placeholders($atts['list']); // currently mainly usefull to loop over all categories when using #_ALLCATEGORYIDS
        $search = [ '#_LOOPVALUE', '#URL_LOOPVALUE', '#_LOOPCOUNTER' ];
        $array_values = explode( $atts['sep'], $list );
        foreach ( $array_values as $val ) {
            $url_val     = rawurlencode( $val );
            $esc_val     = eme_sanitize_request( esc_html( preg_replace( '/\n|\r/', '', $val ) ) );
            $replace     = [ $esc_val, $url_val, $loopcounter ];
            $tmp_content = str_replace( $search, $replace, $content );
            $result     .= do_shortcode( $tmp_content );
            ++$loopcounter;
        }
    } else {
        $search = [ '#_LOOPVALUE', '#_LOOPCOUNTER' ];
        while ( $min <= $max ) {
            $replace     = [ $min, $loopcounter ];
            $tmp_content = str_replace( $search, $replace, $content );
            $result     .= do_shortcode( $tmp_content );
            ++$min;
            ++$loopcounter;
        }
    }
    return $result;
}

// Returns true if the page in question is the events page
function eme_is_events_page() {
    $events_page_id = eme_get_events_page_id();
    if ( $events_page_id ) {
        return is_page( $events_page_id );
    } else {
        return false;
    }
}

function eme_get_events_page_id() {
    // in theory every call to get_option is cached, but since we also check for polylang translation issues
    // we don't want to call the pll_ functions too often ...
    $page_id = wp_cache_get( "eme_page_id" );
    if ( $page_id === false ) {
        $page_id = get_option( 'eme_events_page' );
        // if a language is set, then remove it
        // this needs a bit optimising so it is not executed each time though ...
        if ( function_exists( 'pll_get_post_language' ) ) {
            $post_lang = pll_get_post_language($page_id);
            if (!empty($post_lang)) {
                pll_set_post_language($page_id,'');
            }
        }
        wp_cache_set( "eme_page_id", $page_id, '', 5 );
    }
    return $page_id;
}

function eme_get_events_page( $justurl = 1, $text = '', $language = '' ) {
    $events_page_id = eme_get_events_page_id();
    if (!empty($events_page_id)) {
        $page_link      = get_permalink( $events_page_id );
    } else {
        $page_link      = trailingslashit( home_url() );
    }
    // opt-in only: most callers (payment gateway notification urls, the admin ui, the raw
    // [eme_events_page] shortcode, ...) must NOT get a language tacked on, so we only add it
    // when a caller explicitly asks for it
    $url_lang_mode = eme_lang_url_mode();
    if ($url_lang_mode != 0) {
        $page_link = eme_add_lang_query_arg( $page_link, $language );
    }

    if ( $justurl || empty( $text ) ) {
        $result = $page_link;
    } else {
        $text   = esc_html( $text );
        $result = "<a href='" . esc_url( $page_link ) . "' title='$text'>$text</a>";
    }
    return $result;
}

function eme_is_single_day_page() {
    return ( eme_is_events_page() && ! empty( get_query_var( 'calendar_day' ) ) );
}

function eme_is_single_event_page() {
    return ( eme_is_events_page() && ! empty( get_query_var( 'event_id' ) ) );
}

function eme_is_single_location_page() {
    return ( eme_is_events_page() && ! empty( get_query_var( 'location_id' ) ) && empty( get_query_var( 'calendar_day' ) ) );
}

function eme_get_contact( $contact_id = 0 ) {
    $userinfo = false;
    if ($contact_id > 0 ) {
        $userinfo = get_userdata( $contact_id );
    }
    // suppose the user has been deleted ...
    if ( $userinfo === false ) {
        $contact_id = intval(get_option( 'eme_default_contact_person',0) );
        $userinfo = get_userdata( $contact_id );
    }
    // still false? Means the user doesn't exist and the default contact person neither
    if ( $userinfo === false ) {
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            $thisblog = get_current_blog_id();
            $userinfo = get_user_by( 'email', get_blog_option( $thisblog, 'admin_email' ) );
        } else {
            $userinfo = get_user_by( 'email', get_option( 'admin_email' ) );
        }
        // still nothing ? Can be if the main admin email is not matching a user, so get the first admin
        if ( ! $userinfo ) {
            $user_query = new WP_User_Query( [ 'role' => 'administrator', 'number' => 1 ] );
            $users      = $user_query->get_results(); // array of WP_User objects, like get_users
            $userinfo   = $users[0];
        }
    }
    return $userinfo;
}

function eme_get_event_contact( $event = null ) {
    if ( $event !== null && isset( $event['event_contactperson_id'] ) ) {
        $contact_id = intval($event['event_contactperson_id']);
        if ( $contact_id < 1 && isset( $event['event_author'] ) && $event['event_author'] > 0 ) {
            $contact_id = $event['event_author'];
        }
    } else {
        $contact_id = 0;
    }
    return eme_get_contact( $contact_id );
}

function eme_get_author( $event ) {
    $author_id = $event['event_author'];
    if ( $author_id < 1 ) {
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            $thisblog = get_current_blog_id();
            $userinfo = get_user_by( 'email', get_blog_option( $thisblog, 'admin_email' ) );
        } else {
            $userinfo = get_user_by( 'email', get_option( 'admin_email' ) );
        }
        #$contact_id = get_current_user_id();
    } else {
        $userinfo = get_userdata( intval($author_id) );
    }
    return $userinfo;
}

function eme_get_user_phone( $user_id ) {
    return get_user_meta( $user_id, 'eme_phone', true );
}

function eme_update_user_phone( $user_id, $phone ) {
    update_user_meta( $user_id, 'eme_phone', $phone );
}

// got from https://davidwalsh.name/php-email-encode-prevent-spam
function eme_ascii_encode( $e, $target = 'html' ) {
    return eme_email_obfuscate( $e, $target );
}
function eme_email_obfuscate( $e, $target = 'html' ) {
    if ( $target == 'htmlmail' ) {
        return esc_html( $e );
    } elseif ( $target == 'text' ) {
        return $e;
    } else {
        $output = '';
        if ( has_filter( 'eme_email_obfuscate_filter' ) ) {
            $output = apply_filters( 'eme_email_obfuscate_filter', $e );
        } else {
            for ( $i = 0; $i < strlen( $e ); $i++ ) {
                $output .= '&#' . ord( $e[ $i ] ) . ';';
            }
        }
        return $output;
    }
}

function eme_unique_slug( $slug, $table, $column, $index_col, $index_colval = 0 ) {
    global $wpdb;
    $table_name = EME_DB_PREFIX . $table;
    $slug       = untrailingslashit( $slug );
    // code taken from function wp_unique_term_slug
    $prepared_sql = $wpdb->prepare( "SELECT $column FROM $table_name WHERE $index_col<> $index_colval AND $column = %s", $slug ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    // it exists .... so strip of the last numbers and start finding new ones
    if ( $wpdb->get_var( $prepared_sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $slug = preg_replace( '/\-\d+$/', '', $slug );
        $num  = 2;
        do {
            $alt_slug = $slug . "-$num";
            ++$num;
            $slug_check = $wpdb->get_var( $wpdb->prepare( "SELECT $column FROM $table_name WHERE $index_col<> $index_colval AND $column = %s", $alt_slug ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        } while ( $slug_check );
        $slug = $alt_slug;
    }
    return $slug;
}

function eme_permalink_convert_noslash( $val ) {
    // return the permalink without trailing slash
    return eme_permalink_convert( $val, 0 );
}

function eme_permalink_convert( $val, $trailing_slash = 1 ) {
    // WP provides a function to convert accents to their ascii counterparts
    // called remove_accents, but we also want to replace spaces with "-"
    // and trim the last space. sanitize_title_with_dashes does all that
    // first call untrailingslashit to remove a trailing '/' if at all present in the value
    $val = sanitize_title_with_dashes( remove_accents( untrailingslashit( $val ) ) );
    // now remove anything that would be a html char
    // from https://stackoverflow.com/questions/2103797/url-friendly-username-in-php
    $val = strtolower( trim( preg_replace( '~[^0-9a-z]+~i', '-', html_entity_decode( preg_replace( '~&([a-z]{1,2})(?:acute|cedil|circ|grave|lig|orn|ring|slash|th|tilde|uml);~i', '$1', htmlentities( $val, ENT_QUOTES, 'UTF-8' ) ), ENT_QUOTES, 'UTF-8' ) ), '-' ) );

    // and then, add a trailing slash
    if ( $trailing_slash ) {
        return trailingslashit( $val );
    } else {
        return $val;
    }
}

function eme_event_url( $event, $language = '' ) {
    global $wp_rewrite;

    if (empty($event)) {
        return '';
    }
    if ( $event['event_url'] != '' && get_option( 'eme_use_external_url' ) && eme_is_url( $event['event_url'] ) ) {
        $the_link = $event['event_url'];
        $parsed   = wp_parse_url( $the_link );
        // we need some full url kind of thing
        if ( empty( $parsed['scheme'] ) ) {
            $the_link = 'https://' . ltrim( $the_link, '/' );
        }
        return $the_link;
    }

    if ( empty( $language ) ) {
        $language = eme_detect_lang();
    }
    if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
        $events_prefixes = explode( ',', get_option( 'eme_permalink_events_prefix', 'events' ) );
        if ( ! empty( $event['event_prefix'] ) && in_array( $event['event_prefix'], $events_prefixes ) ) {
            $events_prefix = eme_permalink_convert( $event['event_prefix'] );
        } else {
            $events_prefix = eme_permalink_convert( $events_prefixes[0] );
        }
        if ( empty( $event['event_slug'] ) ) {
            $name = $events_prefix . $event['event_id'] . '/' . eme_permalink_convert_noslash( $event['event_name'] );
        } elseif ( substr( $event['event_slug'], -1 ) == '/' ) { // old style stuff
            $name = $events_prefix . $event['event_id'] . '/' . eme_permalink_convert_noslash( $event['event_slug'] );
        } else {
            $name = $events_prefix . eme_permalink_convert_noslash( $event['event_slug'] );
        }
        $the_link = eme_uri_add_lang( $name, $language );
    } else {
        $the_link = eme_get_events_page( language: $language );
        $the_link = add_query_arg( [ 'event_id' => $event['event_id'] ], $the_link );
    }
    return $the_link;
}

function eme_location_url( $location, $language = '' ) {
    global $wp_rewrite;

    if (empty($location)) {
        return '';
    }
    $the_link = '';
    if ( $location['location_url'] != '' && ( get_option( 'eme_use_external_url' ) || $location['location_properties']['online_only'] ) && eme_is_url( $location['location_url'] ) ) {
        $the_link = $location['location_url'];
        $parsed   = wp_parse_url( $the_link );
        if ( empty( $parsed['scheme'] ) ) {
            $the_link = 'https://' . ltrim( $the_link, '/' );
        }
    } elseif ( isset( $location['location_id'] ) && isset( $location['location_name'] ) ) {
        if ( empty( $language ) ) {
            $language = eme_detect_lang();
        }
        if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
            $locations_prefixes = explode( ',', get_option( 'eme_permalink_locations_prefix', 'locations' ) );
            if ( ! empty( $location['location_prefix'] ) && in_array( $location['location_prefix'], $locations_prefixes ) ) {
                $locations_prefix = eme_permalink_convert( $location['location_prefix'] );
            } else {
                $locations_prefix = eme_permalink_convert( $locations_prefixes[0] );
            }

            if ( empty( $location['location_slug'] ) ) {
                $name = $locations_prefix . $location['location_id'] . '/' . eme_permalink_convert_noslash( $location['location_name'] );
            } elseif ( substr( $location['location_slug'], -1 ) == '/' ) {
                $name = $locations_prefix . $location['location_id'] . '/' . eme_permalink_convert_noslash( $location['location_slug'] );
            } else {
                $name = $locations_prefix . eme_permalink_convert_noslash( $location['location_slug'] );
            }
            $the_link = eme_uri_add_lang( $name, $language );
        } else {
            $the_link = eme_get_events_page( language: $language );
            $the_link = add_query_arg( [ 'location_id' => $location['location_id'] ], $the_link );
        }
    }
    return $the_link;
}

function eme_calendar_day_url( $day ) {
    global $wp_rewrite;

    if (empty($day)) {
        return '';
    }
    $language = eme_detect_lang();

    if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
        $cal_prefix_option = get_option( 'eme_permalink_calendar_prefix', '' );
        if ( empty( $cal_prefix_option ) ) {
            $events_prefixes = explode( ',', get_option( 'eme_permalink_events_prefix', 'events' ) );
            $cal_prefix = eme_permalink_convert( $events_prefixes[0] );
        } else {
            $cal_prefix = eme_permalink_convert( $cal_prefix_option );
        }
        $name     = $cal_prefix . eme_permalink_convert_noslash( $day );
        $the_link = eme_uri_add_lang( $name, $language );
    } else {
        $the_link = eme_get_events_page( language: $language );
        $the_link = add_query_arg( [ 'calendar_day' => $day ], $the_link );
    }
    return $the_link;
}

function eme_booking_confirm_url( $payment ) {
    // the user confirm url is actually going to the payment page as well, but we use another permalink to be nicer to people
    global $wp_rewrite;

    if (empty($payment)) {
        return '';
    }
    $language = eme_detect_lang();
    if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
        $events_prefixes = explode( ',', get_option( 'eme_permalink_events_prefix', 'events' ) );
        $confirm_prefix  = eme_permalink_convert( $events_prefixes[0] ) . 'confirm/';
        $name            = $confirm_prefix . $payment['random_id'];
        $the_link        = eme_uri_add_lang( $name, $language );
    } else {
        $the_link = eme_get_events_page( language: $language );
        $the_link = add_query_arg(
            [
                'eme_pmt_rndid'    => $payment['random_id'],
                'eme_rsvp_confirm' => 1,
            ],
            $the_link
        );
    }
    return $the_link;
}

function eme_payment_url( $payment, $resultcode = 0 ) {
    global $wp_rewrite;

    $language = eme_detect_lang();
    if (empty($payment)) {
        // we return a useful url, so payment redirects always have somewhere to redirect to
        return eme_get_events_page( language: $language );
    }

    if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
        $payments_prefix_option = get_option( 'eme_permalink_payments_prefix', '' );
        if ( empty( $payments_prefix_option ) ) {
            $events_prefixes = explode( ',', get_option( 'eme_permalink_events_prefix', 'events' ) );
            $payments_prefix = eme_permalink_convert( $events_prefixes[0] ) . 'p/';
        } else {
            $payments_prefix = eme_permalink_convert( $payments_prefix_option );
        }
        $name     = $payments_prefix . $payment['random_id'];
        $the_link = eme_uri_add_lang( $name, $language );
    } else {
        $the_link = eme_get_events_page( language: $language );
        $the_link = add_query_arg( [ 'eme_pmt_rndid' => $payment['random_id'] ], $the_link );
    }
    if ( $resultcode > 0 ) {
        // we return the payment url but we want to indicate a payment failure too
        $the_link = add_query_arg( [ 'res_fail' => $resultcode ], $the_link );
    }
    return $the_link;
}

function eme_category_url( $category ) {
    global $wp_rewrite;

    if (empty($category)) {
        return '';
    }
    $language = eme_detect_lang();
    if ( isset( $wp_rewrite ) && $wp_rewrite->using_permalinks() ) {
        $categories_prefixes = explode( ',', get_option( 'eme_permalink_categories_prefix', '' ) );
        if ( empty( $categories_prefixes ) ) {
            $categories_prefixes = explode( ',', get_option( 'eme_permalink_events_prefix', 'events' ) );
            $extra_prefix = 'cat/';
        } else {
            $extra_prefix = '';
        }
        if ( ! empty( $category['category_prefix'] ) && in_array( $category['category_prefix'], $categories_prefixes ) ) {
            $cats_prefix = eme_permalink_convert( $category['category_prefix'] );
        } else {
            $cats_prefix = eme_permalink_convert( $categories_prefixes[0] );
        }
        if ( empty( $category['category_slug'] ) ) {
            $name = $cats_prefix . $extra_prefix . eme_permalink_convert_noslash( $category['category_name'] );
        } else {
            $name = $cats_prefix . $extra_prefix . eme_permalink_convert_noslash( $category['category_slug'] );
        }

        $the_link = eme_uri_add_lang( $name, $language );
    } else {
        $the_link = eme_get_events_page( language: $language );
        $slug     = $category['category_slug'] ? $category['category_slug'] : $category['category_name'];
        $the_link = add_query_arg( [ 'eme_event_cat' => $slug ], $the_link );
    }
    return $the_link;
}

function eme_check_invite_url( $event_id ) {
    if ( ! isset( $_REQUEST['eme_invite'] ) || ! is_string( $_REQUEST['eme_invite'] ) ) {
        return 0;
    }
    $invite_get = eme_sanitize_request( $_REQUEST['eme_invite'] );
    if ( ! isset( $_REQUEST['eme_email'] ) || ! is_string( $_REQUEST['eme_email'] ) ) {
        return 0;
    }
    $hash_string = eme_sanitize_email( $_REQUEST['eme_email'] );
    if ( ! empty( $_REQUEST['eme_ln'] ) ) {
        if ( ! is_string( $_REQUEST['eme_ln'] ) ) {
            return 0;
        }
        $hash_string .= eme_sanitize_request( $_REQUEST['eme_ln'] );
    }
    if ( ! empty( $_REQUEST['eme_fn'] ) ) {
        if ( ! is_string( $_REQUEST['eme_fn'] ) ) {
            return 0;
        }
        $hash_string .= eme_sanitize_request( $_REQUEST['eme_fn'] );
    }
    $invite_check = wp_hash( $hash_string . '|' . $event_id, 'nonce' );
    if ( ! hash_equals( $invite_check, $invite_get ) ) {
        return 0;
    } else {
        return 1;
    }
}

function eme_invite_url( $event, $email, $lastname, $firstname, $lang ) {
    if (empty($event)) {
        return '';
    }
    $the_link    = eme_event_url( $event, $lang );
    $hashstring  = $email . $lastname . $firstname;
    $invite_hash = wp_hash( $hashstring . '|' . $event['event_id'], 'nonce' );
    $args        = [
        'eme_email'  => $email,
        'eme_invite' => $invite_hash,
    ];
    if ( ! empty( $lastname ) ) {
        $args['eme_ln'] = $lastname;
    }
    if ( ! empty( $firstname ) ) {
        $args['eme_fn'] = $firstname;
    }
    return add_query_arg( urlencode_deep( $args ), $the_link );
}

// A valid invite link is a capability to book for the invited person, even if that person
// belongs to another wp user. The hash already binds the email/lastname/firstname to the event,
// so the submitted booking details must be exactly the invited ones.
function eme_invite_allows_booking_for( $event_id, $lastname, $firstname, $email ) {
    if ( ! eme_check_invite_url( $event_id ) ) {
        return false;
    }
    if ( isset( $_REQUEST['eme_email'] ) && strcasecmp( eme_sanitize_email( $_REQUEST['eme_email'] ), (string) $email ) !== 0 ) {
        return false;
    }
    if ( ! empty( $_REQUEST['eme_ln'] ) && strcasecmp( eme_sanitize_request( $_REQUEST['eme_ln'] ), (string) $lastname ) !== 0 ) {
        return false;
    }
    if ( ! empty( $_REQUEST['eme_fn'] ) && strcasecmp( eme_sanitize_request( $_REQUEST['eme_fn'] ), (string) $firstname ) !== 0 ) {
        return false;
    }
    return true;
}

// Capability part: may the current user make a booking for somebody else for this event?
// These are the same rights the backend booking pages require: registrations managers, or the
// author/contact person of the event when they have the "author" registrations right.
// Doesn't depend on the (forgeable) referer, so use this where a decision must not be spoofable.
function eme_user_can_book_for_others( $event ) {
    if ( empty( $event ) || ! is_array( $event ) || ! is_user_logged_in() ) {
        return false;
    }
    if ( current_user_can( get_option( 'eme_cap_registrations' ) ) ) {
        return true;
    }
    $current_userid = get_current_user_id();
    return current_user_can( get_option( 'eme_cap_author_registrations' ) ) &&
        ( (int) $event['event_author'] === $current_userid || (int) $event['event_contactperson_id'] === $current_userid );
}

function eme_rsvp_checkurl( $booking_id ) {
    if (empty($booking_id)) {
        return '';
    }
    $hash = wp_hash( $booking_id . '|' . 'check_rsvp' , 'nonce' );
    // no language: it is checked by someone else in the browser
    $the_link = eme_get_events_page();
    $the_link = add_query_arg(
        [
            'eme_check_rsvp' => 1,
            'bid'  => $booking_id,
            'eme_hash' => $hash,
        ],
        $the_link
    );
    return $the_link;
}

function eme_rsvp_proofurl( $booking_id ) {
    if (empty($booking_id)) {
        return '';
    }
    $hash = wp_hash( $booking_id . '|' . 'rsvp_proof' , 'nonce' );
    // no language: it is checked by someone else in the browser
    $the_link = eme_get_events_page();
    $the_link = add_query_arg(
        [
            'eme_rsvp_proof' => 1,
            'bid'  => $booking_id,
            'eme_hash' => $hash,
        ],
        $the_link
    );
    return $the_link;
}

function eme_cpi_url( $person_id, $orig_email ) {
    if (empty($person_id)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $nonce    = wp_create_nonce( "change_pi $person_id $orig_email" );
    $the_link = add_query_arg(
        urlencode_deep(
            [
                'eme_cpi'       => $person_id,
                'email'         => $orig_email,
                'eme_cpi_nonce' => $nonce,
            ]
        ),
        $the_link
    );
    return $the_link;
}

function eme_verify_member_checkurl() {
    if ( ! isset( $_GET['member_id'] ) || ! is_string( $_GET['member_id'] ) ) {
        return 0;
    }
    $member_id = intval( $_GET['member_id'] );
    if ( ! isset( $_GET['eme_nonce'] ) || ! is_string( $_GET['eme_nonce'] ) ) {
        return 0;
    }
    $nonce_get = eme_sanitize_request( $_GET['eme_nonce'] );
    $nonce_check = wp_hash( $member_id, 'nonce' );
    if ( ! hash_equals( $nonce_check, $nonce_get ) ) {
        return 0;
    } else {
        return eme_is_active_memberid( $member_id );
    }
}

function eme_member_checkurl( $member ) {
    if (empty($member)) {
        return '';
    }
    $hash     = wp_hash( $member['member_id'], 'nonce' );
    // no language: it is checked by someone else in the browser
    $the_link = eme_get_events_page();
    $the_link = add_query_arg(
        [
            'eme_check_member' => 1,
            'member_id' => $member['member_id'],
            'eme_nonce' => $hash,
        ],
        $the_link
    );
    return $the_link;
}

function eme_admin_report_hash( $event_id, $action ) {
    return wp_hash( $event_id . '|' . $action, 'nonce' );
}

function eme_payment_return_url( $payment, $resultcode ) {
    if (empty($payment)) {
        return '';
    }
    $language = eme_detect_lang();
    $the_link = eme_get_events_page( language: $language );

    if ( is_numeric( $resultcode ) && $resultcode == 0 ) {
        $res = 'success';
    } elseif ( is_numeric( $resultcode ) && $resultcode > 0 ) {
        // failure with a reason code, the code is mapped to a generic message on the payment page
        return eme_payment_url( $payment, $resultcode );
    } else {
        // if the resultcode is not a positive number, we return it literally
        // this is used for e.g. mollie, which in background first transfers the
        // payment result using the notification link and then redirects to the return url
        $res = $resultcode;
    }
    $the_link = add_query_arg( [ 'eme_pmt_result' => $res ], $the_link );
    $the_link = add_query_arg( [ 'eme_pmt_rndid' => $payment['random_id'] ], $the_link );
    return $the_link;
}

function eme_tasksignup_cancel_url( $signup ) {
    if (empty($signup)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $the_link = add_query_arg( [ 'eme_cancel_signup' => $signup['random_id'] ], $the_link );
    return $the_link;
}

function eme_cancel_url( $payment ) {
    if (empty($payment)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $the_link = add_query_arg( [ 'eme_cancel' => $payment['random_id'] ], $the_link );
    return $the_link;
}

function eme_unsub_url() {
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $the_link = add_query_arg( [ 'eme_unsub' => 1 ], $the_link );
    return $the_link;
}

function eme_unsub_rid_url($rid) {
    if (empty($rid)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $the_link = add_query_arg( [ 'eme_unsub' => $rid ], $the_link );
    return $the_link;
}

function eme_unsub_confirm_url( $email, $groups ) {
    if (empty($email)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $nonce    = wp_create_nonce( "unsub $email$groups" );
    $args     = [
        'eme_unsub_confirm' => $email,
        'eme_unsub_nonce'   => $nonce,
    ];
    if ( ! empty( $groups ) ) {
        $args['g'] = $groups;
    }
    return add_query_arg( urlencode_deep( $args ), $the_link );
}

function eme_sub_confirm_url( $lastname, $firstname, $email, $groups ) {
    if (empty($email)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = eme_get_events_page( language: $language );
    $nonce    = wp_create_nonce( "sub $lastname$firstname$email$groups" );
    $args     = [
        'eme_sub_confirm' => $email,
        'lastname'        => $lastname,
        'firstname'       => $firstname,
        'eme_sub_nonce'   => $nonce,
    ];
    if ( ! empty( $groups ) ) {
        $args['g'] = $groups;
    }
    return add_query_arg( urlencode_deep( $args ), $the_link );
}

function eme_single_event_ical_url( $id ) {
    if (empty($id)) {
        return '';
    }
    $language = eme_detect_lang();

    $the_link = site_url( '/?eme_ical=public_single&event_id=' . $id );
    $the_link = eme_add_lang_query_arg( $the_link, $language );
    return $the_link;
}

function eme_captcha_url( $file ) {
    if (empty($file)) {
        return '';
    }
    $the_link = '';
    // if there's an issue with the tmp dir, return false so we can show a message in the form
    $tmp_dir = get_temp_dir();
    if ( ! @is_dir( $tmp_dir ) || ! wp_is_writable( $tmp_dir ) ) {
        return false;
    }
    $ts = time();
    // ts added to try and prevent initial caching
    $the_link = add_query_arg(
        [
            'eme_captcha'  => 'generate',
            'f'            => $file,
            'ts'           => $ts,
            'eme_ctoken'   => wp_hash( $file . '|' . $ts, 'nonce' ),
        ],
        $the_link
    );
    return $the_link;
}

function eme_tracker_url( $random_id ) {
    if (empty($random_id)) {
        return '';
    }
    // no language: this is a mail-open tracking pixel, no content is ever rendered
    $the_link = eme_get_events_page();
    $the_link = add_query_arg( [ 'eme_tracker_id' => $random_id ], $the_link );
    return $the_link;
}

function eme_current_page_url( $extra_arg = [] ) {
    global $wp;
    $the_link = home_url( add_query_arg( [], $wp->request ) );
    if ( ! empty( $extra_arg ) ) {
        $extra_arg = array_map( 'esc_attr', $extra_arg );
        $the_link  = add_query_arg( $extra_arg, $the_link );
    }
    return $the_link;
}

function eme_check_event_exists( $id ) {
    $event = eme_get_event( $id );
    return $event;
}

function eme_check_location_exists( $id ) {
    $location = eme_get_location( $id );
    return $location;
}

function eme_are_dates_valid( $dates ) {
    // if it is a series of dates
    if ( strstr( $dates, ',' ) ) {
        $dates_arr = explode( ',', $dates );
        foreach ( $dates_arr as $date ) {
            if ( ! eme_is_date( $date ) ) {
                return false;
            }
        }
    } elseif ( ! eme_is_date( $dates ) ) {
        return false;
    }
    return true;
}

function eme_is_date( $date ) {
    return eme_is_datetime( $date, 'Y-m-d');
}

function eme_is_datetime( $date, $format = 'Y-m-d H:i:s' ) {
    $d      = DateTime::createFromFormat( $format, $date );
    return $d && $d->format( $format ) == $date;
}

function eme_capNamesCB( $cap ) {
    $cap = str_replace( '_', ' ', $cap );
    $cap = ucfirst( $cap );
    return $cap;
}
function eme_get_all_caps() {
    global $wp_roles;
    $capabilities = [];

    foreach ( $wp_roles->roles as $role ) {
        if ( $role['capabilities'] ) {
            foreach ( $role['capabilities'] as $cap => $val ) {
                if ( ! preg_match( '/^level/', $cap ) ) {
                    $capabilities[ $cap ] = eme_capNamesCB( $cap );
                }
            }
        }
    }

    #   $sys_caps = get_option('syscaps');
    #   if ( is_array($sys_caps) ) {
    #      $capabilities = array_merge($sys_caps, $capabilities);
    #   }

    asort( $capabilities );
    return $capabilities;
}

function eme_status_array() {
    $status_array                              = [];
    $status_array[ EME_EVENT_STATUS_PUBLIC ]   = __( 'Public', 'events-made-easy' );
    $status_array[ EME_EVENT_STATUS_PRIVATE ]  = __( 'Private', 'events-made-easy' );
    $status_array[ EME_EVENT_STATUS_UNLISTED ] = __( 'Unlisted (hidden)', 'events-made-easy' );
    $status_array[ EME_EVENT_STATUS_DRAFT ]    = __( 'Draft', 'events-made-easy' );
    $status_array[ EME_EVENT_STATUS_FS_DRAFT ] = __( 'Frontend Draft (unpaid)', 'events-made-easy' );
    $status_array[ EME_EVENT_STATUS_TRASH ]    = __( 'Trashed', 'events-made-easy' );
    return $status_array;
}

function eme_member_status_array() {
    $status_array                              = [];
    $status_array[ EME_MEMBER_STATUS_PENDING ] = __( 'Pending', 'events-made-easy' );
    $status_array[ EME_MEMBER_STATUS_ACTIVE ]  = __( 'Active', 'events-made-easy' );
    $status_array[ EME_MEMBER_STATUS_GRACE ]   = __( 'Grace period', 'events-made-easy' );
    $status_array[ EME_MEMBER_STATUS_EXPIRED ] = __( 'Expired', 'events-made-easy' );
    return $status_array;
}

// The next function is to format the datetime in the expected format for the calendar javascript to be able to parse it
// If the argument is just a date (no time portion), this function doesn't need to be called since the calendar JS can cope with that already
function eme_js_datetime( $mydate, $timezone = '' ) {
    if ( empty( $timezone ) ) {
        $timezone = EME_TIMEZONE;
    }

    //  $ExactBrowserNameUA=strtolower($_SERVER['HTTP_USER_AGENT']);
    //  if (strpos($ExactBrowserNameUA, "safari/") and strpos($ExactBrowserNameUA, "opr/")==false and strpos($ExactBrowserNameUA, "chrome/")==false) {
    //     $safari=1;
    //  } else {
    //     $safari=0;
    //  }

    if ( empty( $mydate ) || preg_match( '/^0000-00-00/', $mydate ) ) {
        return '';
    } elseif ( strstr( $mydate, ',' ) ) {
        $dates   = explode( ',', $mydate );
        $res_arr = [];
        foreach ( $dates as $date ) {
            $eme_date_obj = new emeExpressiveDate( $date, $timezone );
            //if ($safari)
            //     $res_arr[]=$eme_date_obj->format('U')*1000;
            //  else
            $res_arr[] = $eme_date_obj->format( 'Y-m-d\TH:i:s' );
        }
        return join( ',', $res_arr );
    } else {
        $eme_date_obj = new emeExpressiveDate( $mydate, $timezone );
        //if ($safari)
        //     return $eme_date_obj->format('U')*1000;
        //  else
        return $eme_date_obj->format( 'Y-m-d\TH:i:s' );
    }
}

function eme_get_time_from_dt( $datetime ) {
    return substr( $datetime, 11, 8 );
}
function eme_get_date_from_dt( $datetime ) {
    return substr( $datetime, 0, 10 );
}

function eme_N_weekday( $date_obj ) {
    return $date_obj->format( 'N' );
}

function eme_localized_datetime( $mydate, $timezone = '', $datetime_format = '' ) {
    if ( eme_is_empty_datetime( $mydate ) ) {
        return '';
    }
    if ( $datetime_format == 1 ) {
        return eme_localized_date( $mydate, $timezone, 1 ) . ' ' . eme_localized_time( $mydate, $timezone, 1 );
    } elseif ( ! empty( $datetime_format ) ) {
        return eme_localized_date( $mydate, $timezone, $datetime_format );
    } else {
        return eme_localized_date( $mydate, $timezone ) . ' ' . eme_localized_time( $mydate, $timezone );
    }
}

function eme_localized_date( $mydate, $timezone = '', $date_format = '' ) {
    if ( eme_is_empty_date( $mydate ) ) {
        return '';
    }
    if ( $date_format == 1 ) {
        $date_format = get_option( 'eme_backend_dateformat' );
    }
    if ( empty( $date_format ) ) {
        $date_format = EME_WP_DATE_FORMAT;
    }
    if ( empty( $timezone ) ) {
        $timezone = EME_TIMEZONE;
    }

    // catch possible issues with invalid/unparseable dates etc ...
    try {
        // $mydate contains the timezone, but in case it doesn't we provide it
        $eme_date_obj = new emeExpressiveDate( $mydate, $timezone );
    } catch ( Exception $error ) {
        return $mydate;
    }

    $eme_tz_obj = new DateTimeZone( $timezone );
    $result     = wp_date( $date_format, $eme_date_obj->getTimestamp(), $eme_tz_obj );
    return $result;
}

function eme_localized_time( $mytime, $timezone = '', $time_format = '' ) {
    if ( $time_format == 1 ) {
        $time_format = get_option( 'eme_backend_timeformat' );
    }
    if ( empty( $time_format ) ) {
        $time_format = EME_WP_TIME_FORMAT;
    }
    if ( empty( $timezone ) ) {
        $timezone = EME_TIMEZONE;
    }

    // if strlen is >6, we assume it includes the date-portion in the string too
    if ( strlen( $mytime ) < 6 ) {
        $result = eme_localized_date( '2012-01-01 ' . $mytime, $timezone, $time_format );
    } else {
        $result = eme_localized_date( $mytime, $timezone, $time_format );
    }
    if ( get_option( 'eme_time_remove_leading_zeros' ) ) {
        $result = str_replace( ':00', '', $result );
        $result = str_replace( ':0', ':', $result );
    }
    return $result;
}

function eme_convert_localized_time( $time_format, $mytime ) {
    if ( empty( $time_format ) ) {
        $time_format = EME_WP_TIME_FORMAT;
    }

    if ( empty ( $mytime ) ) {
        return '';
    }
    $date_obj = emeExpressiveDate::createfromformat( $time_format, $mytime, emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
    return $date_obj->format( 'H:i:00' );
}

// the following is the same as eme_localized_date, but for rfc822 format
function eme_rfc822_date( $mydate, $tz ) {
    //$result = date('r', strtotime($mydate));
    $eme_date_obj = new emeExpressiveDate( $mydate, $tz );
    return $eme_date_obj->format( 'r' );
}

function eme_localized_currencysymbol( $cur ) {
    if ( ! class_exists( 'NumberFormatter' ) ) {
        return $cur;
    } else {
        $locale    = determine_locale();
        $formatter = new NumberFormatter( $locale . "@currency=$cur", NumberFormatter::CURRENCY );
        return $formatter->getSymbol( NumberFormatter::CURRENCY_SYMBOL );
    }
}

function eme_localized_price( $price, $cur, $target = 'html' ) {
    // number_format needs a floating point, so if price is empty (for e.g. discounts), make it 0
    if ( empty( $price ) ) {
        $price = 0;
    }
    if ( eme_is_multi( $price ) ) {
        $price_arr = eme_convert_multi2array( $price );
    } else {
        $price_arr = [ $price ];
    }

    $locale = determine_locale();
    if ( class_exists( 'NumberFormatter' ) && get_option( 'eme_localize_price' ) ) {
        $eme_localize_price = 1;
    } else {
        $eme_localize_price = 0;
    }

    if ( $eme_localize_price ) {
        $formatter = new NumberFormatter( $locale . "@currency=$cur", NumberFormatter::CURRENCY );
    }

    $eme_zero_decimal_currencies_arr = eme_zero_decimal_currencies();
    if ( in_array( $cur, $eme_zero_decimal_currencies_arr ) ) {
        $decimals = 0;
    } else {
        $decimals = intval( get_option( 'eme_decimals' ) );
    }

    $res = [];
    foreach ( $price_arr as $t_price ) {
        if ( $eme_localize_price ) {
            $result = $formatter->formatCurrency( $t_price, $cur );
        } else {
            $result = number_format_i18n( $t_price, $decimals );
        }

        // the result can contain html entities, for e.g. text emails we don't want that of course
        if ( $target == 'html' ) {
            $res[] = $result;
        } else {
            $res[] = html_entity_decode( $result );
        }
    }
    return implode( '||', $res );
}

function eme_int_price( $price ) {
    // number_format needs a floating point, so if price is empty (for e.g. discounts), make it 0
    if ( empty( $price ) ) {
        $price = 0;
    }

    $locale = determine_locale();
    if ( class_exists( 'NumberFormatter' ) ) {
        $formatter = new NumberFormatter( $locale, NumberFormatter::DECIMAL );
        $res       = numfmt_parse( $formatter, $price );
        if ( $res === false ) {
            $res = $price;
        }
    } else {
        $res = $price;
    }
    if ( is_numeric( $res ) ) {
        return $res;
    } else {
        return 0;
    }
}

function eme_currency_array() {
    $currency_array         = [];
    $currency_array ['ARS'] = __( 'Argentine Peso', 'events-made-easy' );
    $currency_array ['AUD'] = __( 'Australian Dollar', 'events-made-easy' );
    $currency_array ['BIF'] = __( 'Burundian Franc', 'events-made-easy' );
    $currency_array ['BRL'] = __( 'Brazilian Real', 'events-made-easy' );
    $currency_array ['CAD'] = __( 'Canadian Dollar', 'events-made-easy' );
    $currency_array ['CLP'] = __( 'Chilean Peso', 'events-made-easy' );
    $currency_array ['CNY'] = __( 'Chinese Yuan Renminbi', 'events-made-easy' );
    $currency_array ['CZK'] = __( 'Czech Koruna', 'events-made-easy' );
    $currency_array ['DKK'] = __( 'Danish Krone', 'events-made-easy' );
    $currency_array ['DJF'] = __( 'Djiboutian Franc', 'events-made-easy' );
    $currency_array ['EUR'] = __( 'Euro', 'events-made-easy' );
    $currency_array ['GBP'] = __( 'Pound Sterling', 'events-made-easy' );
    $currency_array ['GNF'] = __( 'Guinean Franc', 'events-made-easy' );
    $currency_array ['HKD'] = __( 'Hong Kong Dollar', 'events-made-easy' );
    $currency_array ['HUF'] = __( 'Hungarian Forint', 'events-made-easy' );
    $currency_array ['INR'] = __( 'Indian Rupee', 'events-made-easy' );
    $currency_array ['ILS'] = __( 'Israeli New Sheqel', 'events-made-easy' );
    $currency_array ['JPY'] = __( 'Japanese Yen', 'events-made-easy' );
    $currency_array ['KMF'] = __( 'Comoro Franc', 'events-made-easy' );
    $currency_array ['KRW'] = __( 'South Korean Won', 'events-made-easy' );
    $currency_array ['MGA'] = __( 'Malagasy Ariary', 'events-made-easy' );
    $currency_array ['MXN'] = __( 'Mexican Peso', 'events-made-easy' );
    $currency_array ['NOK'] = __( 'Norwegian Krone', 'events-made-easy' );
    $currency_array ['NZD'] = __( 'New Zealand Dollar', 'events-made-easy' );
    $currency_array ['PHP'] = __( 'Philippine Peso', 'events-made-easy' );
    $currency_array ['PLN'] = __( 'Polish Zloty', 'events-made-easy' );
    $currency_array ['PYG'] = __( 'Paraguayan Guarani', 'events-made-easy' );
    $currency_array ['RUB'] = __( 'Russian Ruble', 'events-made-easy' );
    $currency_array ['RWF'] = __( 'Rwandan Franc', 'events-made-easy' );
    $currency_array ['SGD'] = __( 'Singapore Dollar', 'events-made-easy' );
    $currency_array ['SEK'] = __( 'Swedish Krona', 'events-made-easy' );
    $currency_array ['CHF'] = __( 'Swiss Franc', 'events-made-easy' );
    $currency_array ['THB'] = __( 'Thai Baht', 'events-made-easy' );
    $currency_array ['USD'] = __( 'U.S. Dollar', 'events-made-easy' );
    $currency_array ['VND'] = __( 'Vietnamese dong', 'events-made-easy' );
    $currency_array ['VUV'] = __( 'Vanuatu vatu', 'events-made-easy' );
    $currency_array ['XAF'] = __( 'CFA Franc BEAC', 'events-made-easy' );
    $currency_array ['XOF'] = __( 'CFA Franc BCEAO', 'events-made-easy' );
    $currency_array ['XPF'] = __( 'CFP Franc (Franc Pacifique)', 'events-made-easy' );
    $currency_array ['ZAR'] = __( 'South African Rand', 'events-made-easy' );

    # the next filter allows people to add extra currencies:
    if ( has_filter( 'eme_add_currencies' ) ) {
        $currency_array = apply_filters( 'eme_add_currencies', $currency_array );
    }
    natcasesort( $currency_array );
    return $currency_array;
}

function eme_currency_codes() {
    $currency_array         = [];
    $currency_array ['ARS'] = '032';
    $currency_array ['AUD'] = '036';
    $currency_array ['BIF'] = '108';
    $currency_array ['BRL'] = '986';
    $currency_array ['CAD'] = '124';
    $currency_array ['CLP'] = '152';
    $currency_array ['CNY'] = '156';
    $currency_array ['CZK'] = '203';
    $currency_array ['DKK'] = '208';
    $currency_array ['DJF'] = '262';
    $currency_array ['EUR'] = '978';
    $currency_array ['GBP'] = '826';
    $currency_array ['GNF'] = '978';
    $currency_array ['HKD'] = '344';
    $currency_array ['HUF'] = '348';
    $currency_array ['INR'] = '356';
    $currency_array ['ILS'] = '376';
    $currency_array ['JPY'] = '392';
    $currency_array ['KMF'] = '174';
    $currency_array ['KRW'] = '410';
    $currency_array ['MGA'] = '969';
    $currency_array ['MXN'] = '484';
    $currency_array ['NOK'] = '578';
    $currency_array ['NZD'] = '554';
    $currency_array ['PHP'] = '608';
    $currency_array ['PLN'] = '985';
    $currency_array ['PYG'] = '600';
    $currency_array ['RWF'] = '646';
    $currency_array ['SGD'] = '702';
    $currency_array ['SEK'] = '752';
    $currency_array ['CHF'] = '756';
    $currency_array ['THB'] = '764';
    $currency_array ['USD'] = '840';
    $currency_array ['VND'] = '704';
    $currency_array ['VUV'] = '548';
    $currency_array ['XAF'] = '950';
    $currency_array ['XOF'] = '952';
    $currency_array ['XPF'] = '953';
    $currency_array ['ZAR'] = '710';

    # the next filter allows people to add extra currencies:
    if ( has_filter( 'eme_add_currency_codes' ) ) {
        $currency_array = apply_filters( 'eme_add_currency_codes', $currency_array );
    }
    return $currency_array;
}

function eme_zero_decimal_currencies() {
    # returns an array of currencies that don't have decimals
    $currency_array = [
        'BIF',
        'CLP',
        'DJF',
        'GNF',
        'JPY',
        'KMF',
        'KRW',
        'MGA',
        'PYG',
        'RWF',
        'VND',
        'VUV',
        'XAF',
        'XOF',
        'XPF',
    ];
    # the next filter allows people to add extra currencies:
    if ( has_filter( 'eme_add_zero_decimal_currencies' ) ) {
        $currency_array = apply_filters( 'eme_add_zero_decimal_currencies', $currency_array );
    }
    return $currency_array;
}

function eme_thumbnail_sizes() {
    $sizes = [];
    foreach ( get_intermediate_image_sizes() as $s ) {
        $sizes[ $s ] = $s;
    }
    return $sizes;
}

function eme_unique_nbr_check( $my_nbr ) {
    // zero pad to the left with zeros (if string length is smaller than 12)
    // and make sure to only take the last 10 chars (if string lenght is greater than 12)
    $unique_nbr        = substr( sprintf( '%012d', $my_nbr ), -12 );
    $unique_nbr_main   = substr( $unique_nbr, 0, 10 );
    $unique_nbr_verify = eme_unique_nbr( $unique_nbr_main );
    return ( $unique_nbr == $unique_nbr_verify );
}

function eme_unique_nbr( $my_nbr ) {
    // zero pad to the left with zeros (if string length is smaller than 10)
    // and make sure to only take the last 10 chars (if string lenght is greater than 10)
    $unique_nbr_main = substr( sprintf( '%010d', $my_nbr ), -10 );
    // the control number is the %97 result, or 97 in case %97=0
    $unique_nbr_check = $unique_nbr_main % 97;
    if ( $unique_nbr_check == 0 ) {
        $unique_nbr_check = 97;
    }
    $unique_nbr_check = sprintf( '%02d', $unique_nbr_check );
    return $unique_nbr_main . $unique_nbr_check;
}

function eme_array_has_dupes($my_arr) {
    if (!empty($my_arr) && is_array($my_arr)) {
        // Filter out "BEGINOPTGROUP" and "ENDOPTGROUP" values
        $filtered_arr = array_filter($my_arr, function($value) {
            return $value !== "BEGINOPTGROUP" && $value !== "ENDOPTGROUP";
        });

        // If after filtering we have no values left, there can't be duplicates
        if (empty($filtered_arr)) {
            return false;
        }

        return count($filtered_arr) !== count(array_unique($filtered_arr));
    } else {
        return false;
    }
}

function eme_unique_nbr_formatted( $my_nbr ) {
    if ( empty( $my_nbr ) ) {
        return $my_nbr;
    }
    return '+++' . substr( $my_nbr, 0, 3 ) . '/' . substr( $my_nbr, 3, 4 ) . '/' . substr( $my_nbr, 7, 5 ) . '+++';
}

// returns 1 if each element of array1 is > than the correspondig element of array2
function eme_array_gt( $array1, $array2 ) {
    if ( count( $array1 ) != count( $array2 ) ) {
        return false;
    }
    foreach ( $array1 as $key => $value ) {
        if ( $array1[ $key ] <= $array2[ $key ] ) {
            return 0;
        }
    }
    return 1;
}

// returns 1 if each element of array1 is >= the correspondig element of array2
function eme_array_ge( $array1, $array2 ) {
    if ( count( $array1 ) != count( $array2 ) ) {
        return false;
    }
    foreach ( $array1 as $key => $value ) {
        if ( $array1[ $key ] < $array2[ $key ] ) {
            return 0;
        }
    }
    return 1;
}

// returns 1 if each element of array1 is < than the correspondig element of array2
function eme_array_lt( $array1, $array2 ) {
    if ( count( $array1 ) != count( $array2 ) ) {
        return false;
    }
    foreach ( $array1 as $key => $value ) {
        if ( $array1[ $key ] >= $array2[ $key ] ) {
            return 0;
        }
    }
    return 1;
}

// returns 1 if each elements of array1 is <= than the correspondig element of array2
function eme_array_le( $array1, $array2 ) {
    if ( count( $array1 ) != count( $array2 ) ) {
        return false;
    }
    foreach ( $array1 as $key => $value ) {
        if ( $array1[ $key ] > $array2[ $key ] ) {
            return 0;
        }
    }
    return 1;
}

// returns true if the array values are all numeric
function eme_is_numeric_array( $only_numbers ) {
    if ( ! is_array( $only_numbers ) ) {
        return false;
    }
    return array_filter( $only_numbers, 'is_numeric' ) === $only_numbers;
}

function eme_is_list_of_numbers( $text ) {
    $id_arr = explode( ',', $text );
    return eme_is_numeric_array( $id_arr );
}

// returns true if the array values are all integers
function eme_is_integer_array( $only_integers ) {
    if ( ! is_array( $only_integers ) ) {
        return false;
    }
    return array_filter( $only_integers, 'eme_isInt' ) === $only_integers;
}

function eme_is_list_of_int( $text ) {
    if ( is_int( $text ) ) {
        return true;
    }
    if (!is_string($text )) {
        return false;
    }
    $id_arr = explode( ',', $text );
    return eme_is_integer_array( $id_arr );
}

function eme_array_remove_empty_elements( $arr ) {
    $arr = array_filter( $arr, 'strlen' );
    return $arr;
}

function eme_nl2br( $arg ) {
    return preg_replace( "/\r\n?|\n\r?/", '<br>', $arg );
}

function eme_br2nl( $arg ) {
    return preg_replace( '/<br ?\/?>/', "\n", $arg );
}

function eme_str_numbers_only( $arg ) {
    return preg_replace( '/[^0-9]/', '', $arg );
}

function eme_str_only( $arg ) {
    return preg_replace( '/[^0-9a-z_\.\-]/i', '', $arg );
}

function eme_is_url( $url ) {
    if ( eme_is_empty_string( $url ) ) {
        return false;
    }
    $parsed = wp_parse_url( $url );
    if ( empty( $parsed['scheme'] ) ) {
        $url = 'https://' . ltrim( $url, '/' );
    }
    return filter_var( $url, FILTER_VALIDATE_URL );
}

// emails entered via frontend form need to be checked better
function eme_is_email_frontend( $email ) {
    return eme_is_email( $email, 1);
}

function eme_is_email( $email, $extra_checks_required = 0 ) {
    if ( eme_is_empty_string( $email ) ) {
        return false;
    }
    // FILTER_VALIDATE_EMAIL is not utf-8 compliant
    // so we add an extra regex too, which allows pretty much every unicode word characters
    $email_regex_ok = 0;
    if ( filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
        $email_regex_ok = 1;
    } elseif ( preg_match( '/^[\w\-\.\+]+@([\w\-]+\.)+[\w\-]{2,63}$/u', $email ) ) {
        $email_regex_ok = 1;
    }
    if (!$email_regex_ok) {
        return false;
    }

    if ( $extra_checks_required ) {
        // check the blacklist
        $mail_blacklist = get_option( 'eme_mail_blacklist' );
        if ( ! empty( $mail_blacklist ) ) {
            foreach ( preg_split( "/((\r?\n)|(\r\n?))/", $mail_blacklist ) as $line ) {
                $line = preg_quote( trim( $line ) );
                if ( preg_match( "/$line$/", $email ) ) {
                    return false;
                }
            }
        }

        // now do a dns lookup
        // get the part after the '@'
        $fqdn = substr( strrchr( $email, '@' ), 1 );
        // add trailing '.'
        $fqdn .= ( substr( $fqdn, -1 ) == '.' ? '' : '.' );
        $mx_records = [];
        $result = getmxrr( $fqdn, $mx_records );
        if ( $result ) {
            if ( ! isset( $mx_records ) || ( count( $mx_records ) == 0 ) ) {
                $result = false;
            }
            $mx_resolve = false;
            foreach ( $mx_records as $mx_record ) {
                $result = filter_var( gethostbyname( $mx_record ), FILTER_VALIDATE_IP );
                if ( ! empty( $result ) ) {
                    $mx_resolve = true;
                }
            }
            if ( ! $mx_resolve ) {
                $result = false;
            }
        }
        // no mx found? Then try the hostname
        if ( ! $result ) {
            $result = filter_var( gethostbyname( $fqdn ), FILTER_VALIDATE_IP );
        }
        if ( empty( $result ) ) {
            return false;
        }
    }
    return true;
}

function eme_is_multi( $element ) {
    return str_contains( (string) $element, '||' );
}

function eme_convert_multi2br( $multistring ) {
    if ($multistring === '' || $multistring === null) {
        return '';
    }
    return str_replace( '||', '<br>', $multistring );
}

function eme_convert_multi2array( $multistring ) {
    if ($multistring === '' || $multistring === null) {
        return [];
    }
    return explode( '||', $multistring );
}

function eme_convert_array2multi( $multiarr, $sep = '||' ) {
    if (empty($multiarr)) {
        return '';
    }
    return join( $sep, $multiarr );
}

function eme_random_id() {
    $length = 14 + 32;
    $bytes = random_bytes( ceil( $length / 2 ) );
    return substr( bin2hex( $bytes ), 0, $length );
}

// API function so people can call this from their theme's search.php
function eme_wordpress_search_locations() {
    if ( isset( $_REQUEST['s'] ) ) {
        return eme_search_locations( eme_sanitize_request($_REQUEST['s']) );
    }
}

// API function so people can call this from their theme's search.php
function eme_wordpress_search( $scope = 'future' ) {
    return eme_wordpress_search_events( $scope );
}
function eme_wordpress_search_events( $scope = 'future' ) {
    if ( ! isset( $_REQUEST['s'] ) ) {
        return [];
    }
    global $wpdb;
    $statuses = is_user_logged_in()
        ? [ EME_EVENT_STATUS_PUBLIC, EME_EVENT_STATUS_PRIVATE ]
        : [ EME_EVENT_STATUS_PUBLIC ];
    $ph   = implode( ', ', array_fill( 0, count( $statuses ), '%d' ) );
    $cond = [ 'prepared' => [ $wpdb->prepare( "event_status IN ($ph)", ...$statuses ) ] ];
    return eme_search_events( eme_sanitize_request( $_REQUEST['s'] ), $scope, 0, $cond );
}

// Show events and/or locations in the WP search results (options eme_search_show_events/eme_search_show_locations).
// Events and locations are not posts, so we add them as virtual posts to the main search query.
// WP_Post::get_instance() (so get_post(), get_the_title( $id ), ...) refuses IDs <= 0, so the virtual post IDs must be positive.
// We use an offset above the highest real post ID (and at least 2000000000, since some hosts like wp.com have very high IDs):
// events get offset+2*event_id, locations offset+2*location_id+1, so they never collide with each other or with real posts.
function eme_search_virtual_id_offset() {
    static $offset = null;
    if ( null === $offset ) {
        global $wpdb;
        $max_id = (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->posts" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- core table name
        $offset = (int) apply_filters( 'eme_search_virtual_id_offset', max( 2000000000, $max_id + 1000000 ) );
    }
    return $offset;
}

function eme_search_register_post_types() {
    // only needed so themes that call get_post_type_object() don't choke on the virtual posts
    if ( get_option( 'eme_search_show_events', 0 ) ) {
        register_post_type( 'eme_search_event', [ 'label' => __( 'Events', 'events-made-easy' ), 'public' => false, 'exclude_from_search' => true, 'rewrite' => false, 'query_var' => false ] );
    }
    if ( get_option( 'eme_search_show_locations', 0 ) ) {
        register_post_type( 'eme_search_location', [ 'label' => __( 'Locations', 'events-made-easy' ), 'public' => false, 'exclude_from_search' => true, 'rewrite' => false, 'query_var' => false ] );
    }
}

function eme_search_virtual_post( $id, $type, $title, $author, $content, $date, $url ) {
    $post = new WP_Post(
        (object) [
            'ID'             => $id,
            'post_author'    => intval($author),
            'post_date'      => $date,
            'post_date_gmt'  => get_gmt_from_date( $date ),
            'post_content'   => $content,
            'post_title'     => wp_strip_all_tags( $title ),
            'post_excerpt'   => $content,
            'post_status'    => 'publish',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
            'post_name'      => $type . '-' . $id,
            'post_type'      => $type,
            'guid'           => $url, // used as permalink, see eme_search_post_type_link
            'filter'         => 'raw',
        ]
    );
    // block themes fetch the post again by ID (get_post( $id )), so make it known in the object cache
    wp_cache_set( $id, $post, 'posts', MINUTE_IN_SECONDS );
    return $post;
}

function eme_search_the_posts( $posts, $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || (int) $query->get( 'paged' ) > 1 ) {
        return $posts;
    }
    // an empty search term would match everything
    if ( '' === trim( (string) $query->get( 's' ) ) ) {
        return $posts;
    }
    $virtual = [];
    if ( get_option( 'eme_search_show_events', 0 ) ) {
        $title_format = get_option( 'eme_search_events_title_format' );
        $format = get_option( 'eme_search_events_format' );
        if ( empty( $format ) ) {
            $format = '#_EXCERPT';
        }
        $events = eme_wordpress_search_events( apply_filters( 'eme_search_events_scope', 'future' ) );
        foreach ( (array) $events as $event ) {
            $virtual[] = eme_search_virtual_post(
                eme_search_virtual_id_offset() + 2 * intval( $event['event_id'] ),
                'eme_search_event',
                eme_replace_event_placeholders( $title_format, $event ),
                $event['event_author'],
                eme_replace_event_placeholders( $format, $event ),
                $event['event_start'],
                eme_event_url( $event )
            );
        }
    }
    if ( get_option( 'eme_search_show_locations', 0 ) ) {
        $title_format = get_option( 'eme_search_locations_title_format' );
        $format = get_option( 'eme_search_locations_format' );
        if ( empty( $format ) ) {
            $format = '#_LOCATIONEXCERPT';
        }
        $locations = eme_wordpress_search_locations();
        foreach ( (array) $locations as $location ) {
            $location = eme_get_extra_location_data( $location );
            $virtual[] = eme_search_virtual_post(
                eme_search_virtual_id_offset() + 2 * intval( $location['location_id'] ) + 1,
                'eme_search_location',
                eme_replace_locations_placeholders( $title_format, $location ),
                $location['location_author'],
                eme_replace_locations_placeholders( $format, $location ),
                current_time( 'mysql' ),
                eme_location_url( $location )
            );
        }
    }
    if ( empty( $virtual ) ) {
        return $posts;
    }
    $query->found_posts += count( $virtual );
    return array_merge( $virtual, $posts );
}

function eme_search_post_type_link( $link, $post ) {
    if ( 'eme_search_event' === $post->post_type || 'eme_search_location' === $post->post_type ) {
        return $post->guid;
    }
    return $link;
}

function eme_fake_booking( $event ) {
    $booking = eme_booking_from_form( $event );
    // indicate a negative person ID, so we can check on that later on if needed
    $booking['person_id'] = -1;
    return $booking;
}

function eme_booking_from_form( $event ) {
    $booking        = eme_new_booking();
    $bookedSeats    = 0;
    $bookedSeats_mp = [];
    $dcodes_entered = [];
    $event_id       = $event['event_id'];
    // with a seatmap, the selected seats define the number of seats (and the number per price category)
    // seatmap mode is decided by the event, not by posted data
    $seatmap_mode = eme_seatlayout_event_uses_seatmap( $event );
    if ( $seatmap_mode ) {
        $seat_ids        = eme_seatlayout_get_posted_seat_ids( $event_id );
        $seat_counts     = eme_seatlayout_counts_for_seat_ids( $event, $seat_ids );
        $bookedSeats     = $seat_counts['total'];
        if ( eme_is_multi( $event['price'] ) ) {
            $bookedSeats_mp = $seat_counts['mp'];
        }
        $booking['seat_ids'] = $seat_ids;
    } elseif ( ! eme_is_multi( $event['price'] ) ) {
        if ( isset( $_POST['bookings'][ $event_id ]['bookedSeats'] ) ) {
            // EME_RSVP_MAX_SEATS_TO_BOOK as a absolute and ridiculous max, we could use unsigned medium int max too, but come on ...
            $bookedSeats = min( EME_RSVP_MAX_SEATS_TO_BOOK, max( 0, intval( $_POST['bookings'][ $event_id ]['bookedSeats'] ) ) );
        } else {
            $bookedSeats = 0;
        }
    } else {
        // for multiple prices, we have multiple booked Seats as well
        // the next foreach is only valid when called from the frontend

        // make sure the array contains the correct keys first
        $booking_prices_mp = eme_convert_multi2array( $event['price'] );
        foreach ( $booking_prices_mp as $key => $value ) {
            $bookedSeats_mp[ $key ] = 0;
        }
        if ( isset( $_POST['bookings'][ $event_id ] ) ) {
            foreach ( wp_unslash( $_POST['bookings'][ $event_id ] ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                if ( preg_match( '/^bookedSeats(\d+)$/', (string) $key, $matches ) ) {
                    $field_id = intval( $matches[1] ) - 1;
                    if ( isset( $bookedSeats_mp[ $field_id ] ) ) {
                        $bookedSeats_mp[ $field_id ] = min( EME_RSVP_MAX_SEATS_TO_BOOK, max( 0, intval( $value ) ) );
                    }
                }
            }
        }
        $bookedSeats = array_sum( $bookedSeats_mp );
    }
    if ( isset( $_POST['bookings'][ $event_id ] ) ) {
        foreach ( wp_unslash( $_POST['bookings'][ $event_id ] ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if ( preg_match( '/^DISCOUNT/', eme_sanitize_request( $key ), $matches ) ) {
                $dcode_entered = eme_sanitize_request( $value );
                if ( ! empty( $value ) ) {
                    $dcodes_entered[] = $dcode_entered;
                }
            }
        }
    }

    // for non-multi event seats, let's check the waitinglist option too (not for seatmap events: you pick free seats)
    if ( ! $seatmap_mode && ! eme_is_multi( $event['event_seats'] ) ) {
        $waitinglist_seats = $event['event_properties']['waitinglist_seats'];
        // check for real available seats excluding waitinglis
        $avail_seats = eme_get_available_seats( $event_id, 1 );
        if ( $waitinglist_seats > 0 && $avail_seats <= 0 ) {
            $booking['waitinglist'] = 1;
        }
    }

    if ( isset( $_POST['bookings'][ $event_id ]['eme_rsvpcomment'] ) ) {
        $bookerComment = eme_sanitize_request( $_POST['bookings'][ $event_id ]['eme_rsvpcomment'] );
    } elseif ( isset( $_POST['eme_rsvpcomment'] ) ) {
        $bookerComment = eme_sanitize_request( $_POST['eme_rsvpcomment'] );
    } else {
        $bookerComment = '';
    }

    $booking['booking_id']       = 0;
    $booking['event_id']         = $event_id;
    $booking['booking_seats']    = $bookedSeats;
    $booking['booking_seats_mp'] = eme_convert_array2multi( $bookedSeats_mp );
    $booking['event_price']      = $event['price'];
    $booking['booking_comment']  = $bookerComment;
    $booking['extra_charge']     = eme_store_booking_answers( $booking, 0 );

    $booking['dcodes_entered'] = $dcodes_entered;
    $calc_discount             = eme_booking_discount( $event, $booking );
    $booking['discount']       = $calc_discount['discount'];
    $booking['dcodes_used']    = $calc_discount['dcodes_used'];
    $booking['discountids']    = $calc_discount['discountids'];
    $booking['dgroupid']       = $calc_discount['dgroupid'];
    $booking['remaining']      = eme_get_total_booking_price( $booking );
    return $booking;
}

add_action( 'wp_ajax_eme_calc_bookingprice', 'eme_calc_bookingprice_ajax' );
add_action( 'wp_ajax_nopriv_eme_calc_bookingprice', 'eme_calc_bookingprice_ajax' );
function eme_calc_bookingprice_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );
    // first detect multibooking
    $event_ids = [];
    if ( isset( $_POST['bookings'] ) ) {
        foreach ( wp_unslash( $_POST['bookings'] ) as $key => $val ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $event_ids[] = intval( $key );
        }
    }
    $total = 0;
    $cur   = '';

    foreach ( $event_ids as $event_id ) {
        $event = eme_get_event( $event_id );
        if ( ! empty( $event ) ) {
            $fake_booking = eme_fake_booking( $event );
            $total       += $fake_booking['remaining'];
            $cur          = $event['currency'];
        }
    }

    $result = eme_localized_price( $total, $cur );
    echo wp_json_encode( [ 'total' => $result ] );
    wp_die();
}

add_action( 'wp_ajax_eme_calc_bookingprice_detail', 'eme_calc_bookingprice_detail_ajax' );
add_action( 'wp_ajax_nopriv_eme_calc_bookingprice_detail', 'eme_calc_bookingprice_detail_ajax' );
function eme_calc_bookingprice_detail_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );
    // first detect multibooking
    $event_ids = [];
    if ( isset( $_POST['bookings'] ) ) {
        foreach ( wp_unslash( $_POST['bookings'] ) as $key => $val ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $event_ids[] = intval( $key );
        }
    }
    $total  = 0;
    $cur    = '';
    $result = '';
    $pgs    = eme_configured_pgs_descriptions();

    $count = count($event_ids);
    foreach ( $event_ids as $event_id ) {
        $event = eme_get_event( $event_id );
        // if there's more than 1 event: show the event name too
        if ($count>1) {
            $result .= esc_html( eme_translate( $event['event_name'] . ' (' . eme_localized_date( $event['event_start'], EME_TIMEZONE, 1 ) . ')' ) ) . "<br>";
        }
        if ( ! empty( $event ) ) {
            $fake_booking = eme_fake_booking( $event );
            $total        = $fake_booking['remaining'];
            $cur          = $event['currency'];
            if ($total > 0) {
                foreach ( $pgs as $pg => $pg_name ) {
                    if ( isset($event['event_properties']['payment_gateways']) && in_array($pg, $event['event_properties']['payment_gateways']) ) {
                        $charge = eme_payment_gateway_extra_charge( $total, $pg);
                        $new_total = eme_localized_price( $total + $charge, $cur );
                        $result .= " $pg_name: $new_total<br>";
                    }
                }
            } else {
                $result .= eme_localized_price( $total, $cur );
            }
        }
    }

    echo wp_json_encode( [ 'total' => $result ] );
    wp_die();
}

// the people dyndata only gets called from the backend, so we use wp ajax and check the admin nonce
add_action( 'wp_ajax_eme_people_dyndata', 'eme_dyndata_people_ajax' );
function eme_dyndata_people_ajax() {
    check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
    if ( ! current_user_can( get_option( 'eme_cap_access_people' ) ) ) {
        wp_die();
    }
    // for new persons, the id=0
    if ( isset( $_POST['person_id'] ) ) {
        $person_id = intval( $_POST['person_id'] );
    } else {
        $person_id = 0;
    }
    $dynamic_field_class = 'nodynamicupdates dynamicfield';

    if ( $person_id ) {
        $answers = eme_get_person_answers( $person_id );
        $files   = eme_get_uploaded_files( $person_id, 'people' );
    } else {
        $answers = [];
        $files   = [];
    }

    if ( isset( $_POST['groups'] ) && eme_is_integer_array( $_POST['groups'] ) ) {
        $groups = eme_sanitize_request( $_POST['groups'] );
    } else {
        $groups = [];
    }
    // We need the groupid 0 as the first element, to show fields not belonging to a specific group (the array keys are not important here, only the values)
    array_unshift( $groups, '0' );
    $form_html = '';
    foreach ( $groups as $group_id ) {
        $group      = eme_get_group( $group_id );
        $fields = eme_get_dyndata_people_fields( 'group:' . $group_id );
        if ( ! empty( $fields ) ) {
            if ( ! $group_id ) {
                $form_html .= "<hr><div><span id='eme-people-dyndata-group-" . $group_id . "'>" . esc_html( __( 'Extra info', 'events-made-easy' ) ) . '</span><table>';
            } else {
                $form_html .= "<hr><div><span id='eme-people-dyndata-group-" . $group_id . "'>" . esc_html( __( 'Group', 'events-made-easy' ) . ' ' . $group['name'] ) . '</span><table>';
            }
            foreach ( $fields as $formfield ) {
                $field_id       = $formfield['field_id'];
                $form_html     .= '<tr><td>';
                $name           = esc_html( eme_translate( $formfield['field_name'] ) );
                $form_html     .= "$name</td><td>";
                $var_prefix     = "dynamic_personfields[$person_id][";
                $var_postfix    = ']';
                $postfield_name = "{$var_prefix}FIELD" . $field_id . $var_postfix;
                $postvar_arr    = [ 'dynamic_personfields', $person_id, 'FIELD' . $field_id ];
                // the first time there's no $_POST yet
                if ( ! empty( $_POST ) ) {
                    $entered_val = eme_getValueFromPath( $_POST, $postvar_arr );
                } else {
                    $entered_val = false;
                }
                $entered_val = eme_sanitize_request( $entered_val );

                if ( $entered_val === false ) {
                    foreach ( $answers as $answer ) {
                        if ( $answer['field_id'] == $field_id ) {
                            $entered_val = $answer['answer'];
                        }
                    }
                }
                // the next code prevents uploading a file for a file field if already done
                if ( $formfield['field_type'] == 'file' || $formfield['field_type'] == 'multifile' ) {
                    $entered_files = [];
                    foreach ( $files as $file ) {
                        if ( $file['field_id'] == $field_id ) {
                            $entered_files[] = $file;
                        }
                    }
                    $entered_val = $entered_files;
                }
                if ( $formfield['field_required'] ) {
                    $required = 1;
                } else {
                    $required = 0;
                }
                $form_html .= eme_get_formfield_html( $formfield, $postfield_name, $entered_val, $required, $dynamic_field_class );
                if ( $formfield['field_required'] ) {
                    $form_html .= "<div class='eme-required-field'>" . get_option( 'eme_form_required_field_string' ) . '</div>';
                }
                $form_html .= '</td></tr>';
            }
            $form_html .= '</table></div>';
        }
    }
    echo wp_json_encode( [ 'Result' => $form_html ] );
    wp_die();
}

add_action( 'wp_ajax_eme_dyndata_rsvp', 'eme_dyndata_rsvp_ajax' );
add_action( 'wp_ajax_nopriv_eme_dyndata_rsvp', 'eme_dyndata_rsvp_ajax' );
function eme_dyndata_rsvp_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );

    $backend_request = false;
    // the backend forms post an admin nonce, the frontend forms don't: without it this is a frontend
    // request, whatever the (forgeable) referer says
    if ( ! isset( $_POST['eme_admin_nonce'] ) ) {
        eme_mark_frontend_request();
    } else {
        // nonce present: we already check it
        check_admin_referer( "eme_admin", 'eme_admin_nonce' );
        if (eme_is_admin_request()) {
            $backend_request = true;
        }
    }

    // first detect multibooking
    $event_ids = [];
    if ( ! empty( $_POST['eme_event_ids'] ) ) {
        $event_ids = array_map( 'intval', $_POST['eme_event_ids'] );
    } elseif ( $backend_request && ! empty( $_POST['event_id'] ) ) {
        // the case when adding a booking in the backend
        $event_ids = [ 0 => intval( $_POST['event_id'] ) ];
    }

    if ( $backend_request && ! empty( $_POST['booking_id'] ) ) {
        // the case when editing a booking in the backend
        $booking_id = intval( $_POST['booking_id'] );
        $booking   = eme_get_booking( $booking_id );
        if ($booking) {
            $event_ids = [ 0 => $booking['event_id'] ];
        }
    } else {
        $booking = [];
    }

    $form_html = '';
    foreach ( $event_ids as $event_id ) {
        $event = eme_get_event( $event_id );
        if ( empty( $event ) ) {
            continue;
        }
 
        // the backend cases need the right to manage the bookings of this event (checked on capabilities, not on the referer)
        $can_book_for_others = eme_user_can_book_for_others( $event );
        if ( $backend_request && ! $can_book_for_others ) {
            continue;
        }

        // we use a fake booking to get an initial price based on current entered data
        $fake_booking = eme_fake_booking( $event );
        if ( ! empty( $booking ) ) {
            // if we work on an existing booking (backend), take some values from the fake booking and keep the rest
            $booking['booking_seats']    = $fake_booking['booking_seats'];
            $booking['booking_seats_mp'] = $fake_booking['booking_seats_mp'];
            $booking['booking_comment']  = $fake_booking['booking_comment'];
            $fake_booking                = $booking;
        }

        if ( isset( $event['event_properties']['rsvp_dyndata'] ) ) {
            $conditions = $event['event_properties']['rsvp_dyndata'];
            foreach ( $conditions as $count => $condition ) {
                // the next check is mostly to eliminate older conditions that didn't have the field-param
                if ( empty( $condition['field'] ) ) {
                    continue;
                }
                // sensible values ...
                if ( empty( $condition['grouping'] ) ) {
                    $grouping = $count;
                } else {
                    $grouping = intval( $condition['grouping'] );
                }

                if ( $condition['field'] == '#_GROUPS' ) {
                    // the groups of the person these details match (if we may use that person), no wp id involved.
                    // No match means a new person, and a new person has no groups.
                    $group_person = eme_get_usable_person_by_post( $can_book_for_others );
                    $group_names  = $group_person ? eme_get_persongroup_names( $group_person['person_id'] ) : [];
                    $entered_val  = join( ',', array_map( 'esc_html', $group_names ) );
                } else {
                    // indicate "1" to make sure the answers are taken from the POST, and not from the existing member
                    $entered_val = eme_replace_booking_placeholders( $condition['field'], $event, $fake_booking, 0, 'html', '', 1 );
                }

                if ( $condition['condition'] == 'eq' && $entered_val == $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'ne' && $entered_val != $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'contains' && strpos( $entered_val, $condition['condval'] ) !== false ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'notcontains' && strpos( $entered_val, $condition['condval'] ) === false ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'incsv' && ( in_array( $condition['condval'], explode( ',', $entered_val ) ) || in_array( $condition['condval'], explode( ', ', $entered_val ) ) ) ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'notincsv' && ! ( in_array( $condition['condval'], explode( ',', $entered_val ) ) || in_array( $condition['condval'], explode( ', ', $entered_val ) ) ) ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'lt' && $entered_val < $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    if ( $condition['repeat'] ) {
                        $entered_val          = intval( $entered_val );
                        $condition['condval'] = intval( $condition['condval'] );
                        for ( $i = $entered_val;$i < $condition['condval'];$i++ ) {
                            $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping, $i - $entered_val );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    }
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'gt' && $entered_val > $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    if ( $condition['repeat'] ) {
                        $entered_val          = intval( $entered_val );
                        $condition['condval'] = intval( $condition['condval'] );
                        for ( $i = $condition['condval'];$i < $entered_val;$i++ ) {
                            $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping, $i - $condition['condval'] );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    }
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'ge' && $entered_val >= $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    if ( $condition['repeat'] ) {
                        $entered_val          = intval( $entered_val );
                        $condition['condval'] = intval( $condition['condval'] );
                        for ( $i = $condition['condval'];$i <= $entered_val;$i++ ) {
                            $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping, $i - $condition['condval'] );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_rsvp_formfields_placeholders( $event, $fake_booking, $template, $grouping );
                    }
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
            }
        }
    }
    echo wp_json_encode( [ 'Result' => do_shortcode( $form_html ) ] );
    wp_die();
}

# next is needed so WP doesn't strip rgb()-calls in style colors
function eme_safe_css_allow_color_functions( $allow, $css_string ) {
    if ( $allow ) {
        return $allow;
    }
    // strip plain color functions, then re-apply core's forbidden-character check
    $stripped = preg_replace( '/\b(?:rgba?|hsla?)\(\s*[0-9.,%\s\/-]+\)/i', '', $css_string );
    return 0 === preg_match( '%[\\\\(&=}]|/\*%', $stripped );
}

function eme_safe_css_attributes( $array ) {
    $eme_allowed = get_option( 'eme_allowed_style_attr' );
    foreach ( preg_split( "/((\r?\n)|(\r\n?))/", $eme_allowed ) as $line ) {
        $line = trim( $line );
        if ( $line !== '' ) {
            $array[] = $line;
        }
    }
    return $array;
}

function _eme_find_html_tag_end( $html, $start ) {
    $length = strlen( $html );
    if ( 0 === substr_compare( $html, '<!--', $start, 4 ) ) {
        $end = strpos( $html, '-->', $start + 4 );
        return false === $end ? false : $end + 2;
    }
    $quote = '';
    for ( $i = $start + 1; $i < $length; ++$i ) {
        $char = $html[ $i ];
        if ( '' !== $quote ) {
            if ( $char === $quote ) {
                $quote = '';
            }
            continue;
        }
        if ( '"' === $char || "'" === $char ) {
            $quote = $char;
            continue;
        }
        if ( '>' === $char ) {
            return $i;
        }
    }
    return false;
}

// Best-effort removal of inline event handler attributes (on*) from a single tag.
// This is defense-in-depth only, NOT a security boundary: it is a hand-rolled
// tokenizer and is never the sole protection for untrusted input. The filtered
// (non-unfiltered_html) path relies on wp_kses() instead; the unfiltered path
// trusts the user by definition (WordPress grants them raw HTML).
function _eme_strip_event_attributes_from_tag( $tag ) {
    $length = strlen( $tag );
    if ( $length < 2 || '<' !== $tag[0] || '/' === $tag[1] || '!' === $tag[1] || '?' === $tag[1] ) {
        return $tag;
    }
    $i = 1;
    while ( $i < $length && ! ctype_space( $tag[ $i ] ) && '/' !== $tag[ $i ] && '>' !== $tag[ $i ] ) {
        ++$i;
    }
    $out = substr( $tag, 0, $i );
    while ( $i < $length ) {
        $whitespace_start = $i;
        while ( $i < $length && ( ctype_space( $tag[ $i ] )
            || ( '/' === $tag[ $i ] && ! ( $i + 1 < $length && '>' === $tag[ $i + 1 ] ) ) ) ) {
            ++$i;
        }
        $whitespace = substr( $tag, $whitespace_start, $i - $whitespace_start );
        if ( $i >= $length ) {
            $out .= $whitespace;
            break;
        }
        if ( '>' === $tag[ $i ] || ( '/' === $tag[ $i ] && $i + 1 < $length && '>' === $tag[ $i + 1 ] ) ) {
            $out .= $whitespace . substr( $tag, $i );
            break;
        }
        $attribute_start = $i;
        while ( $i < $length ) {
            $char = $tag[ $i ];
            if ( ctype_space( $char ) || '=' === $char || '>' === $char || '/' === $char ) {
                break;
            }
            ++$i;
        }
        $attribute_name = substr( $tag, $attribute_start, $i - $attribute_start );
        if ( '' === $attribute_name ) {
            $out .= $whitespace . $tag[ $i ];
            ++$i;
            continue;
        }
        while ( $i < $length && ctype_space( $tag[ $i ] ) ) {
            ++$i;
        }
        if ( $i < $length && '=' === $tag[ $i ] ) {
            ++$i;
            while ( $i < $length && ctype_space( $tag[ $i ] ) ) {
                ++$i;
            }
            if ( $i < $length ) {
                $quote = $tag[ $i ];
                if ( '"' === $quote || "'" === $quote ) {
                    ++$i;
                    while ( $i < $length && $tag[ $i ] !== $quote ) {
                        ++$i;
                    }
                    if ( $i < $length ) {
                        ++$i;
                    }
                } else {
                    while ( $i < $length && ! ctype_space( $tag[ $i ] ) && '>' !== $tag[ $i ] ) {
                        if ( '/' === $tag[ $i ] && $i + 1 < $length && '>' === $tag[ $i + 1 ] ) {
                            break;
                        }
                        ++$i;
                    }
                }
            }
        }
        $attribute = substr( $tag, $attribute_start, $i - $attribute_start );
        if ( strlen( $attribute_name ) <= 2 || 0 !== stripos( $attribute_name, 'on' ) ) {
            $out .= $whitespace . $attribute;
        }
    }
    return $out;
}

function _eme_strip_inline_event_handlers( $html ) {
    $length = strlen( $html );
    $out    = '';
    $offset = 0;
    while ( $offset < $length ) {
        $tag_start = strpos( $html, '<', $offset );
        if ( false === $tag_start ) {
            $out .= substr( $html, $offset );
            break;
        }
        $out .= substr( $html, $offset, $tag_start - $offset );
        $next = $tag_start + 1 < $length ? $html[ $tag_start + 1 ] : '';
        if ( ! ctype_alpha( $next ) && '/' !== $next && '!' !== $next && '?' !== $next ) {
            $out .= '<';
            $offset = $tag_start + 1;
            continue;
        }
        $tag_end = _eme_find_html_tag_end( $html, $tag_start );
        if ( false === $tag_end ) {
            $out .= _eme_strip_event_attributes_from_tag( substr( $html, $tag_start ) );
            break;
        }
        $out .= _eme_strip_event_attributes_from_tag( substr( $html, $tag_start, $tag_end - $tag_start + 1 ) );
        $offset = $tag_end + 1;
    }
    return $out;
}

function _eme_kses_single( $value, $allow_unfiltered, $unslash ) {
    if ( empty( $value ) ) {
        return $value;
    }
    $value = eme_strip_weird( $value );
    // decode entities BEFORE stripping tags, so an attacker can't hide a tag as
    // &lt;img onerror=...&gt; to sneak past wp_kses and reappear as live markup
    // once the browser decodes it again on render
    $value = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
    // Only request data is slashed by WordPress; stored values must not be unslashed again.
    if ( $unslash ) {
        $value = wp_unslash( $value );
    }
    // To filter out JS, we should use domdocument, but the problem is that sometimes the
    // html is intentional incomplete, which would cause issues with domdocument
    // See https://codereview.stackexchange.com/questions/30045/regex-to-remove-inline-javascript-from-string
    if ( $allow_unfiltered ) {
        // The user has the unfiltered_html capability (WordPress would store their
        // raw HTML), so this branch cannot be a real security boundary. We still do
        // a best-effort cleanup (strip script elements and inline on* handlers).
        // Untrusted input always goes through the wp_kses() branch below.
        // Remove complete script elements first, then any stray opening/closing
        // script tags (an unclosed <script src=...> would otherwise survive).
        $res = preg_replace( '#<\s*script\b[^>]*>.*?<\s*/\s*script\s*>#is', '', $value );
        $res = preg_replace( '#<\s*/?\s*script\b[^>]*>#is', '', $res );
        return _eme_strip_inline_event_handlers( $res );
    }
    $allowed_html = wp_kses_allowed_html( 'post' );
    // this option is per line
    // one line is first the tag and then the allowed attributes, all seperated by ','
    $eme_allowed = get_option( 'eme_allowed_html' );
    foreach ( preg_split( "/((\r?\n)|(\r\n?))/", $eme_allowed ) as $line ) {
        $line = preg_replace( '/\s+/', '', $line );
        $info = explode( ',', $line );
        // the first element is the tag, the rest the attributes
        $tag = array_shift( $info );
        if ( ! array_key_exists( $tag, $allowed_html ) ) {
            $allowed_html[ $tag ] = [];
        }
        foreach ( $info as $attr ) {
            $allowed_html[ $tag ][ $attr ] = true;
        }
    }
    // always allow span+style, and meta
    if ( ! isset( $allowed_html['span'] ) ) {
        $allowed_html['span'] = [];
    }
    $allowed_html['span']['style'] = true;
    if ( ! isset( $allowed_html['meta'] ) ) {
        $allowed_html['meta'] = [];
    }

    add_filter( 'safe_style_css', 'eme_safe_css_attributes' );
    add_filter( 'safecss_filter_attr_allow_css', 'eme_safe_css_allow_color_functions', 10, 2 );
    // brute-force remove script tags, even if wp_kses wouldn't do it
    $res = preg_replace( '#<\s*script(.*?)>(.*?)<\s*/\s*script\s*>#is', '', wp_kses( $value, $allowed_html ) );
    $res = _eme_strip_inline_event_handlers( $res );
    remove_filter( 'safecss_filter_attr_allow_css', 'eme_safe_css_allow_color_functions', 10, 2 );
    remove_filter( 'safe_style_css', 'eme_safe_css_attributes' );
    return $res;
}

function _eme_kses_value( $value, $allow_unfiltered, $unslash ) {
    if ( is_array( $value ) ) {
        return array_map( static function( $v ) use ( $allow_unfiltered, $unslash ) {
            return _eme_kses_value( $v, $allow_unfiltered, $unslash );
        }, $value );
    }
    return _eme_kses_single( $value, $allow_unfiltered, $unslash );
}

function eme_kses_request( $value ) {
    return _eme_kses_value( $value, 0, true );
}

function eme_kses( $value ) {
    return _eme_kses_value( $value, 0, false );
}

function eme_kses_request_maybe_unfiltered( $value ) {
    // if allow_unfiltered is on: check if the user is actually allowed do it
    $allow_unfiltered = current_user_can( 'unfiltered_html' ) ? 1 : 0;
    return _eme_kses_value( $value, $allow_unfiltered, true );
}

function eme_kses_maybe_unfiltered( $value ) {
    // if allow_unfiltered is on: check if the user is actually allowed do it
    $allow_unfiltered = current_user_can( 'unfiltered_html' ) ? 1 : 0;
    return _eme_kses_value( $value, $allow_unfiltered, false );
}

function eme_strip_weird( $value ) {
    if ( empty( $value ) ) {
        return $value;
    }
    if ( is_array( $value ) ) {
        return array_map( 'eme_strip_weird', $value );
    } else {
        # the next preg_replace would remove emoji codes from html, so we don't do this
        #$value = preg_replace('/[\x00-\x08\x10\x0B\x0C\x0E-\x19\x7F]'.
        #                      '|[\x00-\x7F][\x80-\xBF]+'.
        #                      '|([\xC0\xC1]|[\xF0-\xFF])[\x80-\xBF]*'.
        #                      '|[\xC2-\xDF]((?![\x80-\xBF])|[\x80-\xBF]{2,})'.
        #                      '|[\xE0-\xEF](([\x80-\xBF](?![\x80-\xBF]))|(?![\x80-\xBF]{2})|[\x80-\xBF]{3,})/S',
        #                       '?', $value);
        //reject overly long 3 byte sequences and UTF-16 surrogates and replace with ?
        $value = preg_replace(
            '/\xE0[\x80-\x9F][\x80-\xBF]' .
            '|\xED[\xA0-\xBF][\x80-\xBF]/S',
            '?',
            $value
        );
        return $value;
    }
}

function eme_get_editor_settings( $name, $tinymce = true, $quicktags = true, $media_buttons = true, $rows = 10 ) {
    if ( ! $tinymce ) {
        static $quicktags_buttons_added = false;
        if ( ! $quicktags_buttons_added ) {
            $js = "if (typeof QTags !== 'undefined') {\n" .
                "\tQTags.addButton('br', 'br', '<br>');\n" .
                "\tQTags.addButton('p', 'p', '<p>', '</p>');\n" .
                '}';
            wp_add_inline_script( 'quicktags', $js );
            $quicktags_buttons_added = true;
        }
    }

    return [
        'textarea_name' => $name,
        'textarea_rows' => $rows,
        'tinymce'       => $tinymce,
        'quicktags'     => $quicktags,
        'media_buttons' => $media_buttons,
    ];
}

function eme_nl2br_save_html( $string ) {
    // empty or no \n found: do nothing
    if (empty($string) || !str_contains($string, "\n")) {
        return $string;
    }

    // avoid looping if no html tags are in the string, just do nl2br
    if ( ! preg_match( '#<.+>#', $string ) ) {
        return nl2br( $string );
    }

    // replace other lineendings
    $string = str_replace( [ "\r\n", "\r" ], "\n", $string );

    $htmleditor = get_option( 'eme_htmleditor' );
    if ($htmleditor != 'tinymce') {
        // if not tinmce and p, br, span, table tags exist, we consider it full-fledged html and no longer touch it
        // this is normally always the case if not tinymce, but in case people switch between editors ...
        if (str_contains($string, '<p') ||
            str_contains($string, '<table') ||
            str_contains($string, '<span') ||
            str_contains($string, '<br') ) {
            // the next avoids wordpress adding breaks via "the_content" filter
            // while this seems weird, copy/paste from word can lead to words on another line that are meant to be separated by a space
            // if not tinymce, no other changes anymore
            //$string = str_replace( "\n", " ", $string );
            return $string;
        }
    }

    if ($htmleditor == 'tinymce') {
        // remove unwanted empty lines after tr/td tags
        $string = preg_replace('/(<tr[^>]*>)\s+/i', '$1', $string);   // after opening <tr>
        $string = preg_replace('/\s+(<\/tr>)/i', '$1', $string);      // before closing </tr>
        $string = preg_replace('/(<td[^>]*>)\s+/i', '$1', $string);   // after opening <td>
        $string = preg_replace('/\s+(<\/td>)/i', '$1', $string);      // before closing </td>
        // if br is found, replace it by BREAK
        $string = preg_replace( '/\n*<br\W*?\/?>\n*/', '__EMEBREAKEME__', $string );
    }

    $lines      = explode( "\n", $string );
    $last_index = count( $lines ) - 1;
    $add_br     = 1;
    foreach ( $lines as $i => $line ) {
        if ( $i != $last_index ) {
            // no br if certain tags are found
            if ( str_contains( $line, '<script' ) ) {
                $add_br = 0;
                continue;
            }
            if ( str_contains( $line, '</script>' ) ) {
                $add_br = 1;
                continue;
            }
            if ( $add_br ) {
                // if the line finishes with a html opening or closing tag or an eme_if (or events_if), we don't add a br-tag
                if ( ! preg_match( '#</?(\w+).*?>\s*$|\[\/?(eme|events)_if.*?\]\s*$#', $line ) ) {
                    # add a br only if the next line doesn't begin with a opening or closing tag or eme_if (or events_if)
                    if ( ! preg_match( '#^\s*</?|^\s*\[\/?(eme|events)_if#', $lines[ $i + 1 ] ) ) {
                        $lines[ $i ] .= '<br>';
                    }
                } elseif ( preg_match( '#</a>\s*$#', $line ) && preg_match( '#^\s*$#', $lines[ $i + 1 ] ) ) {
                    # add a br if one line ends on closing a and the next line is empty
                    $lines[ $i ] .= '<br>';
                } elseif ( preg_match( '#</span>\s*$#', $line ) && preg_match( '#^\s*<span#', $lines[ $i + 1 ] ) ) {
                    # add a br if one line ends on closing span and the next starts with opening span too
                    $lines[ $i ] .= '<br>';
                }
            }
        }
    }
    // now that we added the needed br-tags, join back together and return the modified string
    // since we call this function in eme_wysiwyg_textarea too, we keep the carriage returns
    $res = implode( "\n", $lines );
    if ($htmleditor == 'tinymce') {
        $res = str_replace( '__EMEBREAKEME__', "<br>\n", $res );
    }
    return $res;
}

function eme_wp_date_format_php_to_datepicker_js( $php_format ) {
    return $php_format;
    $SYMBOLS_MATCHING   = [
        // Day
        'd' => 'dd',
        'D' => 'D',
        'j' => 'd',
        'l' => 'DD',
        'N' => '',
        'S' => '',
        'w' => '',
        'z' => 'o',
        // Week
        'W' => '',
        // Month
        'F' => 'MM',
        'm' => 'mm',
        'M' => 'M',
        'n' => 'm',
        't' => '',
        // Year
        'L' => '',
        'o' => '',
        'Y' => 'yyyy',
        'y' => 'yy',
    ];
    $fdatepicker_format = '';
    for ( $i = 0; $i < strlen( $php_format ); $i++ ) {
        $char = $php_format[ $i ];
        if ( $char === '\\' ) { // PHP date format escaping character
            ++$i;
            $fdatepicker_format .= $php_format[ $i ];
        } elseif ( isset( $SYMBOLS_MATCHING[ $char ] ) ) {
            $fdatepicker_format .= $SYMBOLS_MATCHING[ $char ];
        } else {
            $fdatepicker_format .= $char;
        }
    }
    return $fdatepicker_format;
}

/*
function eme_wp_time_format_php_to_datepicker_js( $php_format ) {
    return $php_format;
    $SYMBOLS_MATCHING   = [
        'a' => 'aa', // am/pm
        'A' => 'AA', // AM/PM
        'g' => 'h', // 12-hour format of an hour without leading zeros
        'h' => 'hh', // 12-hour format of an hour with leading zeros
        'G' => 'h', // 24-hour format of an hour without leading zeros
        'H' => 'hh', // 24-hour format of an hour with leading zeros
        'i' => get_option( 'eme_time_remove_leading_zeros' ) ? 'i' : 'ii', // Minutes with leading zeros
        's' => '', // seconds with leading zeros
        'e' => '', // Timezone identifier
        'I' => '', // Whether or not the date is in daylight saving time
        'O' => '', // Difference to Greenwich time (GMT) in hours
        'P' => '', // Difference to Greenwich time (GMT) with colon between hours and minutes
        'T' => '', // Timezone abbreviation
        'Z' => '', // Timezone offset in seconds
    ];
    $fdatepicker_format = '';
    for ( $i = 0; $i < strlen( $php_format ); $i++ ) {
        $char = $php_format[ $i ];
        if ( $char === '\\' ) { // PHP date format escaping character
            ++$i;
            $fdatepicker_format .= $php_format[ $i ];
        } elseif ( isset( $SYMBOLS_MATCHING[ $char ] ) ) {
            $fdatepicker_format .= $SYMBOLS_MATCHING[ $char ];
        } else {
            $fdatepicker_format .= $char;
        }
    }
    return $fdatepicker_format;
}
 */

function eme_getValueFromPath( $arr, $path ) {
    // todo: add checks on $path
    $dest     = $arr;
    $finalKey = array_pop( $path );
    foreach ( $path as $key ) {
        if ( ! isset( $dest[ $key ] ) ) {
            return false;
        }
        $dest = $dest[ $key ];
    }
    if ( ! isset( $dest[ $finalKey ] ) ) {
        return false;
    }
    return $dest[ $finalKey ];
}

function eme_get_wp_image( $image_id ) {
    $image = get_post( $image_id );
    if (empty($image)) {
        return false;
    }
    return [
        'alt'         => get_post_meta( $image->ID, '_wp_attachment_image_alt', true ),
        'caption'     => $image->post_excerpt,
        'description' => $image->post_content,
        'href'        => get_permalink( $image->ID ),
        'src'         => $image->guid,
        'title'       => $image->post_title,
    ];
}

function eme_column_exists( $table_name, $column_name ) {
    global $wpdb;
    foreach ( $wpdb->get_col( "DESC $table_name", 0 ) as $column ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( $column == $column_name ) {
            return true;
        }
    }
    return false;
}

function eme_table_exists( $table_name ) {
    global $wpdb;
    $prepared_sql = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) );
    $db_result    = $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    if ( empty( $db_result ) ) {
        return false;
    } else {
        return strtolower( $db_result ) === strtolower( $table_name );
    }
}

/**
 * Get allowed columns for a table (cached)
 */
function eme_get_table_columns( $table ) {
    global $wpdb;

    static $cache = [];

    if ( isset( $cache[ $table ] ) ) {
        return $cache[ $table ];
    }

    $cols = $wpdb->get_col( "DESCRIBE `$table`", 0 ); // table is internal constant
    $cache[ $table ] = $cols;

    return $cols;
}

function eme_maybe_drop_column( $table_name, $column_name ) {
    global $wpdb;
    if ( eme_column_exists( $table_name, $column_name ) ) {
        $wpdb->query( "ALTER TABLE $table_name DROP COLUMN $column_name;" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    return true;
}

function eme_drop_table( $table ) {
    global $wpdb;
    $wpdb->query( "DROP TABLE IF EXISTS $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

function eme_add_index_if_not_exists( $table_name, $columns, $index_name = '' ) {
    global $wpdb;

    // Handle both string (single column) and array (multiple columns)
    if ( is_string( $columns ) ) {
        $columns = array( $columns );
    }

    // Generate index name if not provided
    if ( empty( $index_name ) ) {
        $index_name = implode( '_', $columns );
    }

    // Check if index exists using SHOW INDEX
    $exists = $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM `$table_name` WHERE Key_name = %s", $index_name) );

    if ( ! $exists ) {
        $columns_sql = '`' . implode( '`, `', $columns ) . '`';
        $wpdb->query( "ALTER TABLE `$table_name` ADD INDEX `$index_name` ( $columns_sql )" );
        return true;
    }
    return false;
}

function eme_convert_charset( $table, $charset, $collate ) {
    global $wpdb;
    $table = EME_DB_PREFIX . $table;
    $sql   = "ALTER TABLE $table CONVERT TO $charset $collate;";
    $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_total( $multistring ) {
    if ( eme_is_multi( $multistring ) ) {
        return array_sum( eme_convert_multi2array( $multistring ) );
    }
    return $multistring+0; // convert to a number (type is float if string is a float, otherwise it is int)
}

function eme_get_wpid_by_post() {
    if ( ! empty( $_POST['wp_id'] ) ) {
        return intval( $_POST['wp_id'] );
    }
    return 0;
}

// sanitize_text_field and sanitize_textarea_field strip html tags, be aware
function eme_sanitize_request( $value ) {
    if ( empty( $value ) )
        return $value;
    if ( is_array( $value ) ) {
        return array_map( 'eme_sanitize_request', $value );
    }
    if (str_contains($value, "\n")) {
        return sanitize_textarea_field( wp_unslash( $value ) );
    } else {
        return sanitize_text_field( wp_unslash( $value ) );
    }
}

function eme_sanitize_person_name( $value ) {
    if ( is_array( $value ) ) {
        return array_map( 'eme_sanitize_person_name', $value );
    }
    if ( ! is_string( $value ) ) {
        return $value;
    }
    return eme_neutralize_template_syntax( eme_sanitize_request( $value ), 'text' );
}

function eme_sanitize_email( $email ) {
    // first replace " " by PLUSSIGN
    // then sanitize_email
    // then replace PLUSSIGN by "+" since sanitize_email doesn't allow "+" but it is in fact valid ...
    $email = str_replace( ' ', 'PLUSSIGN', $email );
    $email = sanitize_email( $email );
    $email = str_replace( 'PLUSSIGN', '+', $email );
    return $email;
}

// same as wp sanitize_sql_orderby function, but also allow the "." for table names
function eme_sanitize_sql_orderby( $orderby ) {
    if ( preg_match( '/^\s*(([a-z0-9_\.\=]+|`[a-z0-9_\.\=]+`)(\s+(ASC|DESC))?\s*(,\s*(?=[a-z0-9_\.\=`])|$))+$/i', $orderby ) || preg_match( '/^\s*RAND\(\s*\)\s*$/i', $orderby ) ) {
        return $orderby;
    }
    return false;
}

// a simple flag to signal that a query with custom (user supplied) ordering parameters resulted in an
// SQL error: the frontend shows a generic error message to the visitor, the details only reach the server error log
function eme_clear_orderby_error() {
    global $eme_orderby_error;
    $eme_orderby_error = false;
}
function eme_mark_orderby_error() {
    global $eme_orderby_error;
    $eme_orderby_error = true;
}
function eme_get_orderby_error() {
    global $eme_orderby_error;
    return ! empty( $eme_orderby_error );
}

function eme_sort_stringlenth( $a, $b ) {
    return strlen( $b ) - strlen( $a );
}

function eme_rss_cdata( $value ) {
    #$value =  str_replace ( ">", "&gt;", str_replace ( "<", "&lt;", $value ) );
    return '<![CDATA[' . $value . ']]>';
}

function eme_esc_html( $value ) {
    if ( $value === null || $value === '' ) {
        return $value;
    }
    if ( is_array( $value ) ) {
        return array_map( 'eme_esc_html', $value );
    }
    return esc_html( $value );
}

function eme_sanitize_filenamechars( $filepart ) {
    $filepart = trim( $filepart );
    return preg_replace( '/[^\da-z \-]/i', '_', $filepart );
}

function eme_sanitize_attach_filename( $filename, $use_simple_sanitize=0 ) {
    $filename    = trim( $filename );
    if ( empty( $filename ) ) {
        return false;
    }

    // if use_simple_sanitize=0: check if pcre has utf-8 support and if fileame then seems utf8, we do our own function
    // to check if pcre has utf-8 support: do a small pcre check with the u-flag, hide the warning and catch the result
    $utf8_pcre = @preg_match( '/^./u', 'a' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    if (!$use_simple_sanitize && $utf8_pcre && ((function_exists('wp_is_valid_utf8') && wp_is_valid_utf8( $filename ) ) || seems_utf8($filename) ) ) {
        $filename = preg_replace(
            '~
            [<>:"/\\\|?*]|           # file system reserved https://en.wikipedia.org/wiki/Filename#Reserved_characters_and_words
            [\x00-\x1F]|             # control characters https://msdn.microsoft.com/en-us/library/windows/desktop/aa365247%28v=vs.85%29.aspx
            [\x7F\xA0\xAD]|          # non-printing characters DEL, NO-BREAK SPACE, SOFT HYPHEN
            [#\[\]@!$&\'()+,;=]|     # URI reserved https://www.rfc-editor.org/rfc/rfc3986#section-2.2
                [{}^\~`]                 # URL unsafe characters https://www.ietf.org/rfc/rfc1738.txt
                ~xu',
    '-', $filename);
    } else {
        $filename = sanitize_file_name( $filename );
    /*
        $nameFile = pathinfo($filename, PATHINFO_FILENAME);
        if ( empty( $nameFile ) ) {
            return false;
        }
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        if (empty($extension)) {
            $extension = 'none';
        }

        $clean     = eme_sanitize_filenamechars( $nameFile );
        $clean_ext = eme_sanitize_filenamechars( $extension );
        if (empty($clean) || empty($clean_ext)) {
            return false;
        }
        $filename = "$clean.$clean_ext";
     */
    }

    /*
     * Now some cleanup
     */
    $filename = ltrim($filename, '.');
    // reduce consecutive characters
    $filename = preg_replace([
        '/ +/', // "file   name.zip" becomes "file-name.zip"
        '/_+/', // "file___name.zip" becomes "file-name.zip"
        '/-+/' // "file---name.zip" becomes "file-name.zip"
    ], '-', $filename);

    $filename = preg_replace([
        '/-*\.-*/', // "file--.--.-.--name.zip" becomes "file.name.zip"
        '/\.{2,}/' // "file...name..zip" becomes "file.name.zip"
    ], '.', $filename);
    // ".file-name.-" becomes "file-name"
    $filename = trim($filename, '.-');
    if ( empty( $filename ) ) {
        return false;
    }
    return $filename;

}

function eme_sanitize_upload_filename( $fName, $field_id, $extra_id = '' ) {
    if ( empty( $fName ) ) {
        return false;
    }
    $sanitized_fName = eme_sanitize_attach_filename( $fName, 1 ); // we force the use of the wp sanitize function and clean up the resulting name
    if ( empty( $sanitized_fName ) ) {
        return false;
    }
    $rand_id   = eme_random_id();
    return "$rand_id-$field_id-$extra_id-$sanitized_fName";
}

function eme_upload_file_err( $code ) {
    $message = match( $code ) {
        UPLOAD_ERR_INI_SIZE => __( 'The uploaded file exceeds the upload_max_filesize directive in php.ini', 'events-made-easy' ),
        UPLOAD_ERR_FORM_SIZE => __( 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form', 'events-made-easy' ),
        UPLOAD_ERR_PARTIAL => __( 'The uploaded file was only partially uploaded', 'events-made-easy' ),
        UPLOAD_ERR_NO_FILE => __( 'No file was uploaded', 'events-made-easy' ),
        UPLOAD_ERR_NO_TMP_DIR => __( 'Missing a temporary folder', 'events-made-easy' ),
        UPLOAD_ERR_CANT_WRITE => __( 'Failed to write file to disk', 'events-made-easy' ),
        UPLOAD_ERR_EXTENSION => __( 'File upload stopped by extension', 'events-made-easy' ),
        default => __( 'Unknown upload error', 'events-made-easy' ),
    };
    return $message;
}

function eme_upload_files( $id, $type = 'bookings' ) {
    //$supported_mime_types = wp_get_mime_types();
    $errors               = [];
    $max_upload_wp        = wp_max_upload_size();
    $eme_is_admin_request = eme_is_admin_request();
    foreach ( $_FILES as $key => $value ) {
        if ( preg_match( '/^FIELD(\d+)_(.*)/', $key, $matches ) ) {
            $field_id = intval( $matches[1] );
            // the extra_id variable contains numbers, this is the case where we upload dynamic fields etc ... where the name is not just FIELD22 but e.g. FIELD22_1
            $extra_id = intval( $matches[2] );
        } elseif ( preg_match( '/^FIELD(\d+)/', $key, $matches ) ) {
            $field_id = intval( $matches[1] );
            $extra_id = '';
        }
        if ( ! $field_id ) {
            continue;
        }

        // if it is a person-field, override the type
        $formfield = eme_get_formfield( $field_id );
        if ( $formfield['field_purpose'] == 'people' ) {
            if ( $type == 'bookings' ) {
                $booking = eme_get_booking( $id );
                $id      = $booking['person_id'];
            } elseif ( $type == 'members' ) {
                $member = eme_get_member( $id );
                $id     = $member['person_id'];
            }
            $type     = 'people';
            $extra_id = '';
        }
        // now we know where to store it, so create the dir
        $targetPath = EME_UPLOAD_DIR . '/' . $type . '/' . $id;
        $mkdir_res = eme_mkdir_with_index( $targetPath );
        if ( ! $mkdir_res ) {
            $errors[] = __( 'Failure creating upload dir, please check your permissions.', 'events-made-easy' );
            continue;
        }
        if ( $eme_is_admin_request && isset( $_REQUEST['eme_admin_action'] ) ) {
            if ( ! empty( $formfield['admin_values'] ) ) {
                $field_values = $formfield['admin_values'];
            } else {
                $field_values = $formfield['field_values'];
            }
        } else {
            $field_values = $formfield['field_values'];
        }
        if ( intval( $field_values ) > 0 ) {
            $mb = 1024 * 1024 * intval( $field_values );
            if ( $mb > $max_upload_wp ) {
                $max_size = $max_upload_wp;
            } elseif ( $mb > 0 ) {
                $max_size = $mb;
            }
        } else {
            $max_size = $max_upload_wp;
        }

        if ( ! is_array( $_FILES[ $key ]['name'] ) ) {
            // check for upload issues
            $fileName        = eme_sanitize_request( $_FILES[ $key ]['name'] );
            $fileNameChanged = eme_sanitize_upload_filename( $fileName, $field_id, $extra_id );
            $temp_name       = $_FILES[ $key ]['tmp_name'];
            $file_size       = $_FILES[ $key ]['size'];
            $fileError       = $_FILES[ $key ]['error'];

            // first check if upload is required but nothing uploaded
            if ( $fileError == UPLOAD_ERR_NO_FILE || empty( $fileName ) || empty( $fileNameChanged ) || $file_size == 0 ) {
                // nothing uploaded, so check if we wanted something
                if ( $formfield['field_required'] && ! $eme_is_admin_request ) {
                    $errors[] = __( 'File upload is required.', 'events-made-easy' );
                } else {
                    continue;
                }
            }

            // now check the filename being ok
            if ( $fileNameChanged === false ) {
                $errors[] = __( 'Illegal filename.', 'events-made-easy' );
                continue;
            }

            // if already uploaded
            if ( file_exists( $targetPath . '/' . $fileNameChanged ) ) {
                $errors[] = $fileName . ': ' . __( 'File already exists.', 'events-made-easy' );
                continue;
            }

            // if too large
            if ( $file_size > $max_size ) {
                $errors[] = $fileName . ': ' . __( 'File too large.', 'events-made-easy' );
                continue;
            }

            // if any upload error (the UPLOAD_ERR_NO_FILE code is already handled)
            if ( $fileError > 0 ) {
                $errors[] = $fileName . ': ' . eme_upload_file_err( $fileError );
                continue;
            }
            // this checks if the filetype detected matches with the extension given
            // based on code from WordPress file upload, but stricter (no upload if anything goes wrong)
            $wp_filetype     = wp_check_filetype_and_ext( $temp_name, $fileNameChanged );
            $t_ext           = empty( $wp_filetype['ext'] ) ? '' : $wp_filetype['ext'];
            $t_type          = empty( $wp_filetype['type'] ) ? '' : $wp_filetype['type'];
            $proper_filename = empty( $wp_filetype['proper_filename'] ) ? '' : $wp_filetype['proper_filename'];
            if ( ! $t_type || ! $t_ext || ! empty( $proper_filename ) ) {
                $errors[] = $fileName . ': ' . __( 'Incorrect file type.', 'events-made-easy' );
                continue;
            }

            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- file upload handling
            if ( ! move_uploaded_file( $temp_name, $targetPath . '/' . $fileNameChanged ) ) {
                $errors[] = $fileName . ': ' . __( 'Upload failed.', 'events-made-easy' );
                continue;
            }
        } else {
            // multiple upload case
            // Count # of uploaded files in array
            $total = count( $_FILES[ $key ]['name'] );
            // Loop through each file
            for ( $i = 0; $i < $total; $i++ ) {
                // check for upload issues
                $fileName        = eme_sanitize_request( $_FILES[ $key ]['name'][ $i ] );
                $fileNameChanged = eme_sanitize_upload_filename( $fileName, $field_id, $extra_id );
                $temp_name       = $_FILES[ $key ]['tmp_name'][ $i ];
                $file_size       = $_FILES[ $key ]['size'][ $i ];
                $fileError       = $_FILES[ $key ]['error'][ $i ];

                // first check if upload is required but nothing uploaded
                if ( $fileError == UPLOAD_ERR_NO_FILE || empty( $fileName ) || empty( $fileNameChanged ) || $file_size == 0 ) {
                    // nothing uploaded, so check if we wanted something
                    if ( $formfield['field_required'] && ! $eme_is_admin_request ) {
                        $errors[] = __( 'File upload is required.', 'events-made-easy' );
                    } else {
                        continue;
                    }
                }

                // now check the filename being ok
                if ( $fileNameChanged === false ) {
                    $errors[] = __( 'Illegal filename.', 'events-made-easy' );
                    continue;
                }

                // if already uploaded
                if ( file_exists( $targetPath . '/' . $fileNameChanged ) ) {
                    $errors[] = $fileName . ': ' . __( 'File already exists.', 'events-made-easy' );
                    continue;
                }

                // if too large
                if ( $file_size > $max_size ) {
                    $errors[] = $fileName . ': ' . __( 'File too large.', 'events-made-easy' );
                    continue;
                }

                // if any upload error (the UPLOAD_ERR_NO_FILE code is already handled)
                if ( $fileError > 0 ) {
                    $errors[] = $fileName . ': ' . eme_upload_file_err( $fileError );
                    continue;
                }
                // this checks if the filetype detected matches with the extension given
                // based on code from WordPress file upload, but stricter (no upload if anything goes wrong)
                $wp_filetype     = wp_check_filetype_and_ext( $temp_name, $fileNameChanged );
                $t_ext           = empty( $wp_filetype['ext'] ) ? '' : $wp_filetype['ext'];
                $t_type          = empty( $wp_filetype['type'] ) ? '' : $wp_filetype['type'];
                $proper_filename = empty( $wp_filetype['proper_filename'] ) ? '' : $wp_filetype['proper_filename'];
                if ( ! $t_type || ! $t_ext || ! empty( $proper_filename ) ) {
                    $errors[] = $fileName . ': ' . __( 'Incorrect file type.', 'events-made-easy' );
                    continue;
                }

                // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- file upload handling
                if ( ! move_uploaded_file( $temp_name, $targetPath . '/' . $fileNameChanged ) ) {
                    $errors[] = $fileName . ': ' . __( 'Upload failed.', 'events-made-easy' );
                    continue;
                }
            }
        }
    }
    if ( ! empty( $errors ) ) {
        return '<p>' . __( 'Errors encountered while uploading files', 'events-made-easy' ) . '<br>' . join( '<br>', array_map( 'esc_html', $errors ) ) . '</p>';
    } else {
        return '';
    }
}

function eme_get_uploaded_files( $id, $type = 'bookings' ) {
    $res = [];
    $dir = EME_UPLOAD_DIR . '/' . $type . '/' . $id;
    if ( is_dir( $dir ) ) {
        $handle = opendir( $dir );
        if ( $handle ) {
            while ( ( $entry = readdir( $handle ) ) !== false ) {
                if ( $entry != '.' && $entry != '..' ) {
                    $info = explode( '-', $entry, 4 ); // max 4 parts (the rest is part of the name)
                    // ignore files not matching the uploaded scheme
                    // this already ignores the ticket.pdf, member.pdf and qrcode.gif files
                    if ( count( $info ) != 4 ) {
                        continue;
                    }
                    $line              = [];
                    $line['id']        = $id;
                    $line['type']      = $type;
                    $line['random_id'] = $info[0];
                    $line['field_id']  = $info[1];
                    $formfield         = eme_get_formfield( $info[1] );
                    if ( $formfield ) {
                        $line['field_name'] = esc_html( eme_translate( $formfield['field_name'] ) );
                    } else {
                        // unknown ...
                        $line['field_name'] = $entry;
                    }

                    $line['extra_id'] = $info[2];
                    // the name of the file given by the person
                    $line['name'] = $info[3];
                    $line['url']  = EME_UPLOAD_URL . "/$type/$id/$entry";
                    $res[]        = $line;
                }
            }
            closedir( $handle );
        }
    }
    return $res;
}

function eme_get_uploaded_file_linkdelete( $file ) {
    $style_del = 'eme_del_upload-button';
    // the name of the file given by the person
    $name = $file['name'];
    $url  = esc_url( $file['url'] );
    // person/member/... id
    $id = $file['id'];
    // person, member ...
    $type      = $file['type'];
    $random_id = $file['random_id'];
    $extra_id  = $file['extra_id'];
    $field_id  = $file['field_id'];
    $html      = "<a href='$url'>$name</a> <a class='$style_del' href='#' data-id='$id' data-name='$name' data-random_id='$random_id' data-type='$type' data-extra_id='$extra_id' data-field_id='$field_id'><img src=" . esc_url(EME_PLUGIN_URL) . 'images/cross.png></a>';
    return "<span id='span_$random_id'>$html<br></span>";
}

function eme_get_uploaded_file_html( $file, $new_tab = 1 ) {
    // the name of the file given by the person
    $name = eme_neutralize_template_syntax( esc_html( $file['name'] ), 'html' );
    $url  = esc_url($file['url']);
    if ( $new_tab ) {
        return "<a href='$url' target='_blank' rel='noopener noreferrer'>$name</a><br>";
    } else {
        return "<a href='$url'>$name</a><br>";
    }
}

function eme_delTree( $dir ) {
    $files = array_diff( scandir( $dir ), [ '.', '..' ] );
    foreach ( $files as $file ) {
        ( is_dir( "$dir/$file" ) ) ? eme_delTree( "$dir/$file" ) : wp_delete_file( "$dir/$file" );
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- directory cleanup
    return rmdir( $dir );
}
function eme_delete_uploaded_files( $id, $type = 'bookings' ) {
    $dir = EME_UPLOAD_DIR . '/' . $type . '/' . $id;
    if ( is_dir( $dir ) ) {
        eme_delTree( $dir );
    }
}
function eme_delete_uploaded_file( $file, $id, $type = 'bookings' ) {
    if ( ! in_array( $type, [ 'bookings', 'people', 'members' ], true ) ||
         ! is_string( $file ) || $file !== basename( $file ) ||
         strpos( $file, '\\' ) !== false || $file === '.' || $file === '..' ||
         ! filter_var( $id, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] ) ) {
        return;
    }
    $root = realpath( EME_UPLOAD_DIR );
    $dir = realpath( EME_UPLOAD_DIR . '/' . $type . '/' . $id );
    if ( $root === false || $dir !== $root . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $id ) {
        return;
    }
    $path = $dir . DIRECTORY_SEPARATOR . $file;
    if ( is_file( $path ) && ! is_link( $path ) ) {
        wp_delete_file( $path );
    }
}

// the next 2 functions allow us to parse html-text and return the urls as "name [url]"
function eme_buildlink_callback( $matches ) {
    $url = str_replace( ' ', '', $matches[2] );
    return $matches[4] . ' [' . $url . ']';
}

function eme_replacelinks( $text ) {
    $linksearch = '/<a [^>]*href=("|\')([^"\']+)\1([^>]*)>(.*?)<\/a>/i';
    return preg_replace_callback( $linksearch, 'eme_buildlink_callback', $text );
}

// the next 2 functions allow us to parse html-text and return the iframe as "[url]"
function eme_buildiframe_callback( $matches ) {
    $url = str_replace( ' ', '', $matches[2] );
    return ' [' . $url . ']';
}
function eme_replaceiframe( $text ) {
    $linksearch = '/<iframe [^>]*src=("|\')([^"\']+)\1([^>]*)>(.*?)<\/iframe>/i';
    return preg_replace_callback( $linksearch, 'eme_buildlink_callback', $text );
}

function eme_is_admin_request() {
    // The referer used below is sent by the client, so it can be forged: a logged-in user can post to
    // admin-ajax.php with a referer pointing to the admin area. The handlers of the frontend form submits
    // therefore mark themselves as frontend (see eme_mark_frontend_request), after which nothing
    // the client sends can make the request count as a backend request.
    if ( defined( 'EME_FRONTEND_REQUEST' ) ) {
        return false;
    }

    // Get admin URL and referrer.
    $admin_url = strtolower( admin_url() );
    $referrer  = strtolower( wp_get_referer() );

    // Check if this is a admin request. If true, it
    // could also be a AJAX request from the frontend.
    if ( is_user_logged_in() && is_admin() ) {
        // Check if the user comes from an admin page.
        if ( 0 === strpos( $referrer, $admin_url ) ) {
            return true;
        } else {
            // Check for AJAX requests.
            return ! wp_doing_ajax();
        }
    } else {
        return false;
    }
}

// to be called first thing in the handlers of the frontend form submits (bookings, members, tasks)
function eme_mark_frontend_request() {
    if ( ! defined( 'EME_FRONTEND_REQUEST' ) ) {
        define( 'EME_FRONTEND_REQUEST', true );
    }
}

// a eme_fputcsv function to replace the original fputcsv
// reason: we want to enclose all fields with $enclosure
function eme_fputcsv( $fh, $fields, $delimiter = ';', $enclosure = '"' ) {
    $delimiter_esc = preg_quote( $delimiter, '/' );
    $enclosure_esc = preg_quote( $enclosure, '/' );

    // not an array, then return
    if ( ! is_array( $fields ) ) {
        return;
    }

    $output = [];
    foreach ( $fields as $field ) {
        $output[] = preg_match( "/(?:{$delimiter_esc}|{$enclosure_esc}|\s|\r|\t|\n)/", $field ) ? (
            $enclosure . str_replace( $enclosure, $enclosure . $enclosure, $field ) . $enclosure
        ) : $enclosure . $field . $enclosure;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CSV export
    fwrite( $fh, join( $delimiter, $output ) . "\r\n" );
}

function eme_nocache_headers() {
    header( 'Expires: Sun, 01 Jan 2014 00:00:00 GMT' );
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
    header( 'Cache-Control: post-check=0, pre-check=0', false );
    header( 'Pragma: no-cache' );
}

function eme_text_split_newlines( $text ) {
    // returns an array of trimmed lines, based on text input
    $text  = str_replace( [ "\r\n", "\r" ], "\n", $text );
    $lines = explode( "\n", $text );
    return $lines;
}

function eme_ajax_record_list( $tablename, $cap ) {
    global $wpdb;
    $table        = EME_DB_PREFIX . $tablename;
    $fTableResult = [];
    // The toolbar search input
    $q           = eme_sanitize_request( $_REQUEST['q'] ?? [] );
    $opt         = eme_sanitize_request( $_REQUEST['opt'] ?? [] );
    $where       = '';
    $where_array = [];
    if ( ! empty( $q ) && is_array( $q ) && is_array( $opt ) ) {
        $count_q   = count( $q );
        $count_opt = count( $opt );
        $allowed_columns = eme_get_table_columns( $table );
        if ( $count_q === $count_opt ) {
            for ( $i = 0; $i < $count_opt; $i++ ) {
                $fld = $opt[ $i ];
                if ( in_array( $fld, $allowed_columns, true ) ) {
                    $where_array[] = $wpdb->prepare(
                        "`$fld` LIKE %s",
                        '%' . $wpdb->esc_like( $q[ $i ] ) . '%'
                    );
                }
            }
            if ( ! empty( $where_array ) ) {
                $where = ' WHERE ' . implode( ' AND ', $where_array );
            }
        }
    }
    if ( current_user_can( get_option( $cap ) ) ) {
        $sql         = "SELECT COUNT(*) FROM $table $where";
        $recordCount = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $limit       = eme_get_ftable_limit();
        $orderby     = eme_get_ftable_orderby();

        $sql                    = "SELECT * FROM $table $where $orderby $limit";
        $rows                   = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $fTableResult['Result'] = 'OK';
        if ( isset( $_REQUEST['options_list'] ) ) {
            $fTableResult['Options'] = $rows;
        } else {
            $fTableResult['Records']          = $rows;
            $fTableResult['TotalRecordCount'] = $recordCount;
        }
    } else {
        $fTableResult['Result']  = 'ERROR';
        $fTableResult['Message'] = __( 'Access denied!', 'events-made-easy' );
    }
    print wp_json_encode( $fTableResult );
    wp_die();
}

function eme_ajax_record_delete( $tablename, $cap, $postvar ) {
    global $wpdb;
    $table        = EME_DB_PREFIX . $tablename;
    $fTableResult = [];

    if ( current_user_can( get_option( $cap ) ) && isset( $_POST[ $postvar ] ) ) {
        // Validate that the column name exists in the table
        $table_columns = eme_get_table_columns( $table );
        if ( ! in_array( $postvar, $table_columns ) ) {
            $fTableResult['Result']      = 'ERROR';
            $fTableResult['htmlmessage'] = eme_message_error_div( __( 'Invalid column name!', 'events-made-easy' ) );
            print wp_json_encode( $fTableResult );
            wp_die();
        }

        // Get and sanitize the POST values
        $ids_string = eme_sanitize_request( $_POST[ $postvar ] );
        $ids_arr = explode( ',', $ids_string );

        if ( eme_is_integer_array( $ids_arr ) ) {
            // Convert all IDs to integers
            $ids_arr_int = array_map( 'intval', $ids_arr );
            $placeholders = implode( ',', array_fill( 0, count( $ids_arr_int ), '%d' ) );

            // Build and execute the query with proper preparation
            $sql = "DELETE FROM $table WHERE $postvar IN ($placeholders)";
            $wpdb->query( $wpdb->prepare( $sql, ...$ids_arr_int ) );
        }

        $fTableResult['Result']      = 'OK';
        $fTableResult['htmlmessage'] = eme_message_ok_div( __( 'Records deleted!', 'events-made-easy' ) );
    } else {
        $fTableResult['Result']      = 'ERROR';
        $fTableResult['htmlmessage'] = eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) );
    }
    print wp_json_encode( $fTableResult );
    wp_die();
}

function eme_ajax_record_edit( $tablename, $cap, $id_column, $record, $record_function = '', $update = 0 ) {
    global $wpdb;
    $table        = EME_DB_PREFIX . $tablename;
    $fTableResult = [];
    if ( ! $record ) {
        $fTableResult['Result']  = 'Error';
        $fTableResult['Message'] = __( 'No such record', 'events-made-easy' );
        print wp_json_encode( $fTableResult );
        wp_die();
    }
    if ( current_user_can( get_option( $cap ) ) ) {
        if ( $update ) {
            $wpdb->update( $table, $record, [ $id_column => $record[ $id_column ] ] );
        } else {
            $wpdb->insert( $table, $record );
        }
        if ( $wpdb->last_error !== '' ) {
            $fTableResult['Result'] = 'Error';
            if ( $update ) {
                $fTableResult['Message'] = __( 'Update failed: ', 'events-made-easy' ) . $wpdb->last_error;
            } else {
                $fTableResult['Message'] = __( 'Insert failed: ', 'events-made-easy' ) . $wpdb->last_error;
            }
        } else {
            $fTableResult['Result'] = 'OK';
            if ( ! $update ) {
                $record_id = $wpdb->insert_id;
                if ( $record_function ) {
                    $record = $record_function( $record_id );
                } else {
                    $record[ $id_column ] = $record_id;
                }
                $fTableResult['Record'] = array_map( 'esc_html', $record );
            }
        }
    } else {
        $fTableResult['Result']  = 'Error';
        $fTableResult['Message'] = __( 'Access denied!', 'events-made-easy' );
    }

    print wp_json_encode( $fTableResult );
    wp_die();
}

function eme_str_split_unicode( $str, $l = 0 ) {
    if ( $l > 0 ) {
        $ret = [];
        $len = mb_strlen( $str, 'UTF-8' );
        for ( $i = 0; $i < $len; $i += $l ) {
            $ret[] = mb_substr( $str, $i, $l, 'UTF-8' );
        }
        return $ret;
    }
    return preg_split( '//u', $str, -1, PREG_SPLIT_NO_EMPTY );
}

function eme_get_attachment_link( $id ) {
    if ( ! empty( $id ) ) {
        if ( is_numeric( $id ) ) {
            $_post = get_post( $id );
            if ( ! empty( $_post ) ) {
                $url       = esc_url( wp_get_attachment_url( $_post->ID ) );
                $link_text = $_post->post_title;
                if ( '' === trim( $link_text ) ) {
                    $link_text = pathinfo( get_attached_file( $_post->ID ), PATHINFO_BASENAME );
                }
                return "<a target='_blank' rel='noopener noreferrer' href='$url'>".esc_html($link_text)."</a>";
            }
        } elseif ( is_array( $id ) ){
            if (eme_is_empty_string($id[0])) {
                $link_text = pathinfo( $id[1], PATHINFO_FILENAME );
                $extension = pathinfo( $id[1], PATHINFO_EXTENSION);
                if (empty($extension))
                    $extension = "none";
                // now rename parts of the file
                $link_text = preg_replace( '/(member-\d+|booking-\d+)-.*/', '$1', $link_text );
                $link_text = preg_replace( '/.*-(qrcode.*)/', '$1', $link_text );
                $link_text .= ".$extension";
            } else {
                $link_text = pathinfo( $id[0], PATHINFO_BASENAME );
            }
            $url = esc_url( str_replace( EME_UPLOAD_DIR, EME_UPLOAD_URL, $id[1] ) );
            return "<a target='_blank' rel='noopener noreferrer' href='$url'>".esc_html($link_text)."</a>";
        } else {
            // not numeric ? Then it is a path
            $link_text = pathinfo( $id, PATHINFO_FILENAME );
            $extension = pathinfo( $id, PATHINFO_EXTENSION);
            if (empty($extension))
                $extension = "none";
            $link_text = preg_replace( '/(member-\d+|booking-\d+)-.*/', '$1', $link_text );
            $link_text = preg_replace( '/.*-(qrcode.*)/', '$1', $link_text );
            $link_text .= ".$extension";
            $url = esc_url( str_replace( EME_UPLOAD_DIR, EME_UPLOAD_URL, $id ) );
            return "<a target='_blank' rel='noopener noreferrer' href='$url'>".esc_html($link_text)."</a>";
        }
    }
    return '';
}

function eme_excerpt( $text, $cache_id = '' ) {
    // since the excerpt is also asked for in og-headers and such, let's cache it
    if ( ! empty( $cache_id ) ) {
        $excerpt = wp_cache_get( $cache_id );
    } else {
        $excerpt = false;
    }
    if ( $excerpt === false ) {
        // taken from wp_trim_excerpt function
        $excerpt = strip_shortcodes( $text );
        $excerpt = excerpt_remove_blocks( $excerpt );

        /** This filter is documented in wp-includes/post-template.php */
        $excerpt = apply_filters( 'the_content', $excerpt );
        $excerpt = str_replace( ']]>', ']]&gt;', $excerpt );
        if ( ! empty( $cache_id ) ) {
            wp_cache_set( $cache_id, $excerpt, '', 5 );
        }
    }
    return $excerpt;
}

function eme_generate_unique_wp_username( $name ) {
    $basic_username = preg_replace( '/\s+/', '', $name );
    $username       = sanitize_user( $basic_username );
    while ( username_exists( $username ) ) {
        $rnd_str  = sprintf( '%0d', wp_rand( 1, 999999 ) );
        $username = sanitize_user( $basic_username . '-' . $rnd_str );
    }
    return $username;
}

function eme_create_wp_user( $person ) {
    $username = eme_generate_unique_wp_username( $person['lastname'] . $person['firstname'] );
    // use register_new_user so the person gets a mail
    // $user_id = register_new_user( $username, $person['email'] ) ;
    $user_pass = wp_generate_password( 12, false );
    if ( has_filter( 'eme_wp_userdata_filter' ) ) {
        $userdata = apply_filters( 'eme_wp_userdata_filter', $person );
    } else {
        $userdata = [];
    }

    // let's do everything in one go
    $userdata['user_pass']  = $user_pass;
    if (!isset($userdata['user_login']))
        $userdata['user_login'] = wp_slash( $username );
    else
        $userdata['user_login'] = wp_slash( $userdata['user_login'] );
    $userdata['user_email'] = wp_slash( $person['email'] );
    $userdata['last_name']  = $person['lastname'];
    $userdata['first_name'] = $person['firstname'];
    if ( ! isset( $userdata['meta_input']['eme_phone'] ) && ! empty( $person['phone'] ) ) {
        $userdata['meta_input']['eme_phone'] = $person['phone'];
    }
    $user_id = wp_insert_user( $userdata );

    if ( ! is_wp_error( $user_id ) ) {
        wp_send_new_user_notifications( $user_id );
        // now link the wp user to the EME person
        $person['wp_id'] = $user_id;
        $person['properties']['wp_delete_user'] = 1;
        eme_db_update_person( $person['person_id'], $person );
        return $user_id;
    } else {
        return 0;
    }
}

function eme_format_full_name( $firstname, $lastname, $email='' ) {
    // the special case where the firstname/lastname are empty: then we use email as name if given as arg
    if (empty($firstname) && empty($lastname) && !empty($email)) {
        return $email;
    }
    $format = get_option( 'eme_full_name_format' );
    if ( ! strstr( $format, '#_LASTNAME' ) ) {
        $format .= ' #_LASTNAME';
    }
    if ( ! strstr( $format, '#_FIRSTNAME' ) ) {
        $format .= ' #_FIRSTNAME';
    }
    $patterns        = [];
    $patterns[0]     = '/#_LASTNAME/';
    $patterns[1]     = '/#_FIRSTNAME/';
    $replacements    = [];
    $replacements[0] = $lastname;
    $replacements[1] = $firstname;
    $res             = preg_replace( $patterns, $replacements, $format );
    $res             = trim( $res );
    // if $res is a string that only contains spaces: return empty string
    if ( eme_is_empty_string( $res ) ) {
        return '';
    } else {
        return eme_translate($res);
    }
}

function eme_extra_event_headers( $event ) {
    $allowed_statuses = [ EME_EVENT_STATUS_PUBLIC, EME_EVENT_STATUS_PRIVATE, EME_EVENT_STATUS_UNLISTED ];
    if ( ! in_array( (int) $event['event_status'], $allowed_statuses, true ) ) {
        return;
    }
    if ( $event['event_status'] == EME_EVENT_STATUS_PRIVATE && ! is_user_logged_in() ) {
        return;
    }

    $header = '<meta property="og:type" content="article">
        <meta property="og:title" content="#_NAME">
        <meta property="og:url" content="#_EVENTPAGEURL">
        <meta property="og:image" content="#_EVENTIMAGEURL">
        <meta property="og:description" content="#_EXCERPT">
        <meta name="twitter:image" content="#_EVENTIMAGEURL">
        <meta name="twitter:description" content="#_EXCERPT">
        <meta name="twitter:title" content="#_NAME">
        <meta name="twitter:card" content="summary">
        <meta name="description" content="#_EXCERPT">';
    if ( has_filter( 'eme_extra_event_headers_filter' ) ) {
        $header = apply_filters( 'eme_extra_event_headers_filter', $header, $event );
    }
    # escape every placeholder in the meta header (including ones added by the
    # filter above) by prefixing it with #ESC, and resolve the header as text
    $header = str_replace( '#_', '#ESC_', $header );
    $header = eme_replace_event_placeholders( $header, $event, 'text' );
    $header .= "\n";
    $content             = [];
    $content['@context'] = 'https://schema.org';
    $content['@type']    = 'Event';
    $content['name']     = '#_EVENTNAME';
    $content['url']      = '#_EVENTPAGEURL';
    // to make sure description is not empty
    if ( eme_is_empty_string( $event['event_notes'] ) ) {
        $content['description'] = '#_EVENTNAME';
    } else {
        $content['description'] = '#_EXCERPT';
    }
    if ( $event['event_properties']['all_day'] ) {
        $content['startDate'] = '#_STARTDATE{Y-m-d}';
        $content['endDate']   = '#_ENDDATE{Y-m-d}';
    } else {
        $content['startDate'] = '#_STARTDATETIME_8601';
        $content['endDate']   = '#_ENDDATETIME_8601';
    }
    if ( ! empty( $event['event_image_id'] ) ) {
        $content['image'] = '#_EVENTIMAGEURL';
    }

    // location is a required property, so add it, even if empty
    $loc      = [];
    $location = eme_get_location( $event['location_id'] );
    if ( ! empty( $location ) && ! empty( $location['location_url'] ) ) {
        if ( $location['location_properties']['online_only'] ) {
            $content['eventAttendanceMode'] = 'https://schema.org/OnlineEventAttendanceMode';
            $loc['@type']                   = 'VirtualLocation';
            $loc['url']                     = '#_LOCATION_EXTERNAL_URL';
        } else {
            $content['eventAttendanceMode'] = 'https://schema.org/MixedEventAttendanceMode';
            $location1                      = [];
            $location1['@type']             = 'VirtualLocation';
            $location1['url']               = '#_LOCATION_EXTERNAL_URL';
            $location2                      = [];
            $location2['@type']             = 'Place';
            $location2['name']              = '#_LOCATION';
            $address                        = [];
            $address['@type']               = 'PostalAddress';
            $address['streetAddress']       = '#_ADDRESS';
            $address['addressLocality']     = '#_CITY';
            $address['postalCode']          = '#_ZIP';
            $address['addressCountry']      = '#_COUNTRY';
            $location2['address']           = $address;
            $loc[]                          = $location1;
            $loc[]                          = $location2;
        }
    } else {
        $content['eventAttendanceMode'] = 'https://schema.org/OfflineEventAttendanceMode';
        $loc['@type']                   = 'Place';
        $loc['name']                    = '#_LOCATION';
        $address                        = [];
        $address['@type']               = 'PostalAddress';
        $address['streetAddress']       = '#_ADDRESS';
        $address['addressLocality']     = '#_CITY';
        $address['postalCode']          = '#_ZIP';
        $address['addressCountry']      = '#_COUNTRY';
        $loc['address']                 = $address;
    }
    $content['location'] = $loc;

    if ( $event['event_rsvp'] ) {
        $offers          = [];
        $offers['@type'] = 'Offer';
        $offers['url']   = '#_EVENTPAGEURL';
        if ( ! eme_is_multi( $event['price'] ) ) {
            $price = $event['price'];
        } else {
            $prices = eme_convert_multi2array( $event['price'] );
            // let's take the lowest price then
            $price = min( $prices );
        }
        $offers['price']         = $price;
        $offers['priceCurrency'] = $event['currency'];

        // allow rsvp from rsvp_start_number_days:rsvp_start_number_hours before the event starts/ends (rsvp_start_target)
        if ( ( $event['event_properties']['rsvp_start_number_days'] > 0 || $event['event_properties']['rsvp_start_number_hours'] > 0 ) ) {
            $event_rsvp_startdatetime = new emeExpressiveDate( $event['event_start'], EME_TIMEZONE );
            $event_rsvp_enddatetime   = new emeExpressiveDate( $event['event_end'], EME_TIMEZONE );
            if ( $event['event_properties']['rsvp_start_target'] == 'end' ) {
                $event_rsvp_start = $event_rsvp_enddatetime->copy();
            } else {
                $event_rsvp_start = $event_rsvp_startdatetime->copy();
            }

            $event_rsvp_start->minusDays( $event['event_properties']['rsvp_start_number_days'] )->minusHours( $event['event_properties']['rsvp_start_number_hours'] );
            $validfrom = $event_rsvp_start->format( 'c' );
        } elseif ( eme_is_empty_datetime( $event['creation_date'] ) ) {
            $validfrom = '#_STARTDATETIME_8601';
        } else {
            $eme_date_obj = new emeExpressiveDate( $event['creation_date'], EME_TIMEZONE );
            $validfrom    = $eme_date_obj->format( 'c' );
        }
        $offers['validFrom'] = $validfrom;
        $seats_available     = eme_are_seats_available( $event );
        if ( $seats_available ) {
            $offers['availability'] = 'https://schema.org/InStock';
        } else {
            $offers['availability'] = 'https://schema.org/SoldOut';
        }
        $content['offers'] = $offers;
    }
    // performer is a recommended option, so lets add one if a custom field of name "performer" is present
    $formfield = eme_get_formfield( 'performer' );
    if ( ! empty( $formfield ) && $formfield['field_purpose'] == 'events' ) {
        $field_id = $formfield['field_id'];
        $answers  = eme_get_event_cf_answers( $event['event_id'] );
        foreach ( $answers as $answer ) {
            if ( $answer['field_id'] == $field_id ) {
                $val = eme_answer2readable( answer: $answer['answer'], formfield: $formfield, target: 'text' );
                if ( ! empty( $val ) ) {
                    // free text: make sure the placeholder walk below can't expand it
                    $val = str_replace( '#_', '#', $val );
                    $performer            = [];
                    $performer['@type']   = 'Person';
                    $performer['name']    = $val;
                    $content['performer'] = $performer;
                }
                break;
            }
        }
    }

    // add something, in case no performer custom field exists
    if ( ! isset( $content['performer'] ) ) {
        $performer            = [];
        $performer['@type']   = 'Person';
        $performer['name']    = '#_CONTACTNAME';
        $content['performer'] = $performer;
    }
    $organizer          = [];
    $organizer['@type'] = 'Organization';
    $organizer['name']  = '#_CONTACTNAME';
    $organizer['url']   = '#_EVENTPAGEURL';
    $content['organizer']   = $organizer;
    $content['eventStatus'] = 'https://schema.org/EventScheduled';

    if ( has_filter( 'eme_extra_event_headers_json_filter' ) ) {
        $content = apply_filters( 'eme_extra_event_headers_json_filter', $content, $event );
    }
    // resolve only pure placeholder strings (template values), as plain text;
    // custom-field values, prices etc. are left alone and the encoder escapes everything
    array_walk_recursive( $content, function ( &$v ) use ( $event ) {
        if ( is_string( $v ) && str_contains( $v, '#_' ) ) {
            $v = eme_replace_event_placeholders( $v, $event, 'text' );
        }
    } );
    $json = wp_json_encode( $content, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    if ( $json === false ) {
        $json = '{}';
    }

    return $header . '<script type="application/ld+json">' . $json . '</script>';
}

function eme_isjson( $data ) {
    if (!is_string($data)) return false;
    $decoded_data = json_decode($data, true);
    if (json_last_error() !== JSON_ERROR_NONE) return false;
    return is_array($decoded_data);
}

function eme_is_serialized( $data ) {
    return ( eme_isjson($data) || is_serialized( $data ) );
}

// the function is called serialize, but in fact prefers to do json_encde for security
function eme_serialize( $data ) {
    return eme_json_encode_safe( $data );
}
function eme_json_encode_safe( $data ) {
    // If it's already a JSON string, return it directly
    if ( eme_isjson( $data ) ) {
        return $data;
    }
    // If it's a serialized PHP string, convert to JSON
    if ( is_serialized( $data ) ) {
        $data = unserialize( $data, ['allowed_classes' => false] );
    }
    return json_encode( $data );
}

function eme_unserialize( $data ) {
    return eme_json_decode_safe( $data );
}
function eme_json_decode_safe( $data ) {
    if ( is_serialized( $data ) ) {
        return unserialize( $data, ['allowed_classes' => false] );
    } elseif (eme_isjson($data)) {
        // add TRUE to make sure the return is an array
        return json_decode ($data, true);
    } else {
        return $data;
    }
}

function eme_prettyprint_assoc( $jsonData, $pre = '' ) {
    $pretty = '';
    foreach ( $jsonData as $key => $val ) {
        $pretty .= $pre . esc_html( ucfirst( $key ) ) . ': ';
        if ( strcmp( gettype( $val ), 'array' ) == 0 ) {
            $pretty .= "<br>\n";
            $sno     = 1;
            foreach ( $val as $value ) {
                $pretty .= $pre . '&nbsp;' . $sno++ . ":<br>\n";
                $pretty .= eme_prettyprint_assoc( $value, $pre . '&nbsp;&nbsp;' );
            }
        } else {
            $pretty .= esc_html( $val ) . "<br>\n";
        }
    }
    return $pretty;
}

function eme_generate_qrcode( $url_to_encode, $targetBasePath, $targetBaseUrl, $size ) {
    eme_mkdir_with_index( $targetBasePath );
    if ( $size == 'small' ) {
        $real_size = 1;
    } elseif ( $size == 'medium' ) {
        $real_size = 2;
    } elseif ( $size == 'large' ) {
        $real_size = 4;
    } elseif ( $size == 'huge' ) {
        $real_size = 8;
    } else {
        $real_size = intval( $size );
    }
    if ( $real_size < 1 || $real_size > 8 ) {
        $real_size = 2;
    }

    if ( $real_size == 2 ) {
        $name = 'qrcode.gif';
    } else {
        $name = 'qrcode_' . $real_size . '.gif';
    }

    $qr_arr = glob( "$targetBasePath/*-$name" );
    if ( ! empty( $qr_arr ) ) {
        $existing_file = $qr_arr[0];
        #if (file_exists($existing_file) && time()-filemtime($existing_file) > 24 * 3600) {
        #   // file older than a day: remove it
        #   // if not older: we use that one
        #   wp_delete_file($existing_file);
        #   $existing_file = "";
        #}
    } else {
        $existing_file = '';
    }
    if ( empty( $existing_file ) ) {
        $rand_id     = eme_random_id();
        $target_file = $targetBasePath . '/' . $rand_id . '-' . $name;
        $target_url  = $targetBaseUrl . '/' . $rand_id . '-' . $name;
        if ( ! class_exists( 'QRCode' ) ) {
            require_once EME_INCLUDE_DIR . 'class-qrcode.php';
        }
        if ( $real_size <= 2 ) {
            $qr_error_level = QR_ERROR_CORRECT_LEVEL_M;
        } else {
            $qr_error_level = QR_ERROR_CORRECT_LEVEL_Q;
        }
        $qr = QRCode::getMinimumQRCode( $url_to_encode, $qr_error_level );
        $im = $qr->createImage( $real_size );
        imagegif( $im, $target_file );
    } else {
        $target_file = $targetBasePath . '/' . basename( $existing_file );
        $target_url  = $targetBaseUrl . '/' . basename( $existing_file );
    }
    return [ $target_file, $target_url ];
}

function eme_check_access( $post_id ) {
    $access_allowed = wp_cache_get( "eme_access $post_id" );
    if ( $access_allowed === false ) {
        $access_allowed = 1;
        $custom_values  = @get_post_custom( $post_id );
        if ( is_array( $custom_values ) ) {
            $eme_drip_counter  = ! empty( $custom_values['eme_drip_counter'] ) ? intval( $custom_values['eme_drip_counter'][0] ) : 0;
            $eme_membershipids = isset( $custom_values['eme_membershipids'] ) ? $custom_values['eme_membershipids'][0] : '';
            $eme_groupids      = isset( $custom_values['eme_groupids'] ) ? $custom_values['eme_groupids'][0] : '';
            if ( eme_is_serialized( $eme_membershipids ) ) {
                $page_membershipids = eme_json_decode_safe( $eme_membershipids );
            } else {
                $page_membershipids = [];
            }
            if ( eme_is_serialized( $eme_groupids ) ) {
                $page_groupids = eme_json_decode_safe( $eme_groupids );
            } else {
                $page_groupids = [];
            }
            if ( ! empty( $page_membershipids ) ) {
                // check if the memberships still exist
                $existing_membershipids = eme_memberships_exists( $page_membershipids );
                if ( ! empty( $existing_membershipids ) ) {
                    // not logged in? then no access since at least one EME membership is required
                    $wp_id = get_current_user_id();
                    if ( ! $wp_id ) {
                        $access_allowed = 0;
                    } else {
                        $person_membershipids = eme_get_active_membershipids_by_wpid( $wp_id );
                        if ( ! empty( $person_membershipids ) ) {
                            $res_intersect = array_intersect( $person_membershipids, $existing_membershipids );
                        } else {
                            $res_intersect = 0;
                        }
                        if ( empty( $res_intersect ) ) {
                            $access_allowed = 0;
                        } elseif ( $eme_drip_counter ) {
                            // if we need to drip content, get the member and check the payment date
                            $person_id        = eme_get_personid_by_wpid( $wp_id );
                            $show_content     = 0;
                            $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
                            foreach ( $res_intersect as $membership_id ) {
                                $member = eme_get_active_member_by_personid_membershipid( $person_id, $membership_id );
                                if ( ! empty( $member ) ) {
                                    $payment_obj = new emeExpressiveDate( $member['payment_date'], EME_TIMEZONE );
                                    if ( $member['paid'] && $eme_date_obj_now >= $payment_obj->modifyDays( $eme_drip_counter ) ) {
                                        $show_content = 1;
                                        break;
                                    }
                                }
                            }
                            if ( ! $show_content ) {
                                $access_allowed = 0;
                            }
                        }
                    }
                }
            }
            if ( ! empty( $page_groupids ) ) {
                // check if the groups still exist
                $existing_groupids = eme_groups_exists( $page_groupids );
                if ( ! empty( $existing_groupids ) ) {
                    // not logged in? then no access since at least one EME group is required
                    $wp_id = get_current_user_id();
                    if ( ! $wp_id ) {
                        $access_allowed = 0;
                    } else {
                        $person_groupids = eme_get_persongroup_ids( 0, $wp_id );
                        if ( ! empty( $person_groupids ) ) {
                            $res_intersect = array_intersect( $person_groupids, $existing_groupids );
                        } else {
                            $res_intersect = 0;
                        }
                        if ( empty( $res_intersect ) ) {
                            $access_allowed = 0;
                        }
                    }
                }
            }
            wp_cache_set( "eme_access $post_id", $access_allowed, '', 60 );
        }
    }
    return $access_allowed;
}

function eme_migrate_event_payment_options() {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_EVENTS_TBNAME;

    $payment_options = [ 'use_paypal', 'use_2co', 'use_webmoney', 'use_fdgg', 'use_mollie' ];
    foreach ( $payment_options as $payment_option ) {
        $sql = "SELECT event_id from $table_name WHERE $payment_option=1";
        $ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        if ( ! empty( $ids ) ) {
            foreach ( $ids as $id ) {
                $event = eme_get_event( $id );
                if ( ! empty( $event ) ) {
                    $event['event_properties'][ $payment_option ] = 1;
                    eme_db_update_event( $event, $id );
                }
            }
        }
    }
}

function eme_migrate_event_rsvpstartend_options() {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_EVENTS_TBNAME;

    $sql = "SELECT event_id, rsvp_number_days, rsvp_number_hours from $table_name WHERE rsvp_number_days>0 OR rsvp_number_hours>0";
    $res = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
    if ( ! empty( $res ) ) {
        foreach ( $res as $row ) {
            $event = eme_get_event( $row['event_id'] );
            $event['event_properties'][ 'rsvp_end_number_days' ] = $row['rsvp_number_days'];
            $event['event_properties'][ 'rsvp_end_number_hours' ] = $row['rsvp_number_hours'];
            eme_db_update_event( $event, $row['event_id'] );
        }
    }
}

// reminder days: 0 used to mean "no reminder", now '' means "no reminder" and 0 is a valid reminder day
function eme_migrate_event_reminder_days_options() {
    global $wpdb;
    $table_name = EME_DB_PREFIX . EME_EVENTS_TBNAME;

    // only fetch events storing a 0 (int or string) for one of the reminder days properties
    $like_conditions = [];
    foreach ( [ 'task_reminder_days', 'rsvp_pending_reminder_days', 'rsvp_approved_reminder_days' ] as $reminder_key ) {
        // json format
        $like_conditions[] = $wpdb->prepare( 'event_properties LIKE %s', '%' . $wpdb->esc_like( "\"$reminder_key\":0" ) . '%' );
        $like_conditions[] = $wpdb->prepare( 'event_properties LIKE %s', '%' . $wpdb->esc_like( "\"$reminder_key\":\"0\"" ) . '%' );
        // legacy php serialized format
        $like_conditions[] = $wpdb->prepare( 'event_properties LIKE %s', '%' . $wpdb->esc_like( "\"$reminder_key\";i:0;" ) . '%' );
        $like_conditions[] = $wpdb->prepare( 'event_properties LIKE %s', '%' . $wpdb->esc_like( "\"$reminder_key\";s:1:\"0\";" ) . '%' );
    }
    $sql = "SELECT event_id FROM $table_name WHERE " . implode( ' OR ', $like_conditions );
    $ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

    foreach ( $ids as $id ) {
        $event = eme_get_event( $id );
        if ( empty( $event ) ) {
            continue;
        }
        $changed = false;
        foreach ( [ 'task_reminder_days', 'rsvp_pending_reminder_days', 'rsvp_approved_reminder_days' ] as $reminder_key ) {
            $val = $event['event_properties'][ $reminder_key ] ?? null;
            if ( $val === 0 || $val === '0' ) {
                $event['event_properties'][ $reminder_key ] = '';
                $changed = true;
            }
        }
        if ( $changed ) {
            // only update the properties column, so modif_date and slug stay untouched
            $wpdb->update( $table_name, [ 'event_properties' => eme_json_encode_safe( $event['event_properties'] ) ], [ 'event_id' => intval( $id ) ] );
            wp_cache_delete( "eme_event $id" );
        }
    }
}

function eme_is_empty_string( $text ) {
    if ( $text === '' || $text === null ) {
        return true;
    } elseif ( is_array( $text ) ) {
        foreach ( $text as $item ) {
            if ( ! eme_is_empty_string( $item ) ) {
                return false;
            }
        }
        return true;
    } else {
        $text = trim( $text );
    }
    // empty or only open+close empty html tags: then return true
    if ( $text === '' || preg_match( '/^(?:<([a-z][a-z0-9]*)\s*>\s*<\/\1>)*$/i', $text ) ) {
        return true;
    } else {
        return false;
    }
}

function eme_is_empty_date( $mydate ) {
    if ( empty( $mydate ) || $mydate == '0000-00-00' || $mydate == 'NULL' ) {
        return true;
    } else {
        return false;
    }
}

function eme_is_empty_datetime( $mydate ) {
    if ( empty( $mydate ) || $mydate == '0000-00-00 00:00:00' || $mydate == 'NULL' ) {
        return true;
    } else {
        return false;
    }
}

function eme_wysiwyg_textarea( $name, $value, $show_wp_editor = 0, $show_full = 0, $data_default_optionname = '' ) {
    $html_editor = get_option('eme_htmleditor');
    $editor_id =  preg_replace( '/\[|\]/', '_', $name);
    $data_default = '';
    if ( $show_wp_editor ) {
        $value = eme_nl2br_save_html( $value);
    }
    if (!empty($data_default_optionname)) {
        // for the default we convert newlines to breaks intelligently, as we do later on too
        // this way the html editor can show the layout as intended
        $data_default = 'data-default="'.esc_attr(eme_nl2br_save_html(get_option($data_default_optionname))).'"';
        ?>
        <span style="display: none;" <?php echo $data_default; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped with esc_attr() on line 4094 ?> data-targetid="<?php echo esc_attr( $editor_id ); ?>"></span>
        <?php
        // adding defaults in tinymce is difficult so we force the plain editor
        if ($html_editor == 'tinymce') {
            $show_full = 0;
        }
    }

    if ( $show_wp_editor ) {
        switch ( $html_editor ) {
            case 'jodit':
                ?>
                <textarea class="eme-editor" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $editor_id ); ?>" rows="6"><?php echo esc_html( $value ); ?></textarea>
                <?php
                break;
            default: // the original tinymce goes here
                if ( $show_full ) {
                    $eme_editor_settings = eme_get_editor_settings($name);
                } else {
                    $eme_editor_settings = eme_get_editor_settings($name, false );
                }
                wp_editor( $value, $editor_id, $eme_editor_settings );
        }
    } else { 
        ?>
        <textarea name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $editor_id ); ?>" rows="6" style="width: 95%"><?php echo esc_html( $value ); ?></textarea>
        <?php
    }
}

function eme_get_answerid( $answers, $related_id, $type, $field_id, $grouping = 0, $occurence = 0 ) {
    foreach ( $answers as $answer ) {
        if ( $answer['related_id'] == $related_id &&
            $answer['type'] == $type &&
            $answer['field_id'] == $field_id &&
            $answer['eme_grouping'] == $grouping &&
            $answer['occurence'] == $occurence ) {
            return $answer['answer_id'];
        }
    }
    return 0;
}
function eme_insert_answer( $type, $related_id, $field_id, $answer, $grouping_id = 0, $occurence = 0 ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $wpdb->insert(
        $answers_table,
        array(
            'type'         => $type,
            'related_id'   => $related_id,
            'field_id'     => $field_id,
            'answer'       => $answer,
            'eme_grouping' => $grouping_id,
            'occurence'    => $occurence
        ),
        array(
            '%s', // type
            '%d', // related_id
            '%d', // field_id
            '%s', // answer
            '%d', // eme_grouping
            '%d'  // occurence
        )
    );
    return $wpdb->insert_id;
}

function eme_update_answer( $answer_id, $value ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    return $wpdb->update( $answers_table, ['answer'=>$value], ['answer_id'=>$answer_id] );
}

function eme_delete_answer( $answer_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    if ( null !== $answer_id ) {
        return $wpdb->delete( $answers_table, [ 'answer_id' => $answer_id ], [ '%d' ] );
    }
    return false;
}

function eme_delete_answer_by_field( $type = '', $related_id = 0, $field_id = 0, $grouping_id = 0, $occurence = 0 ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    if ( '' === $type || $related_id <= 0 || $field_id <= 0 ) {
        return false;
    }
    return $wpdb->delete(
        $answers_table,
        [
            'related_id'   => $related_id,
            'field_id'     => $field_id,
            'type'         => $type,
            'eme_grouping' => $grouping_id,
            'occurence'    => $occurence
        ],
        [ '%d', '%d', '%s', '%d', '%d' ]
    );
}

function eme_get_db_prefix() {
    global $wpdb;
    if ( is_multisite() && get_option( 'eme_multisite_active' ) ) {
        return $wpdb->base_prefix;
    } else {
        return $wpdb->prefix;
    }
}

function eme_is_datamaster() {
    global $wpdb;
    if ( is_multisite() && get_option( 'eme_multisite_active' ) ) {
        if ( $wpdb->base_prefix == $wpdb->prefix ) {
            return 1;
        } else {
            return 0;
        }
    } else {
        return 1;
    }
}

function eme_get_initials( $myname ) {
    $words = preg_split( '/\s/', $myname, -1, PREG_SPLIT_NO_EMPTY );
    $res   = implode(
        '.',
        array_map(
            function ( $a ) {
                return mb_substr( $a[0], 0, 1, 'UTF-8' );
            },
            $words
        )
    );
    // add trailing '.'
    $res .= ( mb_substr( $res, -1 ) == '.' ? '' : '.' );
    return $res;
}

function eme_js_redirect( $mylink, $timeout=0 ) {
    $mylink = wp_sanitize_redirect( $mylink );
    $res = '<script type="text/javascript">';
    if ($timeout) {
        // timeout is in seconds
        $timeout *= 1000;
        $res .= "setTimeout(() => window.location.href='$mylink', $timeout);";
    } else {
        $res .= "window.location.href='$mylink';";
    }
    $res .= '</script>';
    return $res;
}

function eme_mkdir_with_index( $targetPath ) {
    $mkdir_res = true;
    if ( ! is_dir( $targetPath ) ) {
        $mkdir_res = wp_mkdir_p( $targetPath );
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- filesystem check
    if ( $mkdir_res && is_writable( $targetPath ) && ! is_file( $targetPath . '/index.html' ) ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- filesystem check
        touch( $targetPath . '/index.html' );
    }
    return $mkdir_res;
}

function eme_regenerate_extra_include_signatures() {
    $signatures = [];
    if ( file_exists( EME_EXTRA_INCLUDE_DIR ) && is_dir( EME_EXTRA_INCLUDE_DIR ) ) {
        foreach ( glob( EME_EXTRA_INCLUDE_DIR . '/eme_*.php' ) as $file ) {
            if ( is_file( $file ) && ! is_link( $file ) && is_readable( $file ) ) {
                $hash = hash_file( 'sha256', $file );
                if ( is_string( $hash ) ) {
                    $signatures[ basename( $file ) ] = $hash;
                }
            }
        }
    }
    update_option( 'eme_extra_include_signatures', $signatures );
    $current_user = wp_get_current_user();
    $username = $current_user ? $current_user->user_login : 'unknown';
    error_log( "EME: Extra include signatures regenerated by user '{$username}'. Files: " . implode( ', ', array_keys( $signatures ) ) );
}

function eme_isFloat($amount ): bool {
    // if not numeric, return false
    if (!is_numeric($amount)) return false;
    $amount +=0; // this converts strings to int or float
    // we want to know if it is really a floating point, not an integer
    return is_float( $amount ) && intval( $amount ) != $amount;
}

function eme_isInt($amount ): bool {
    // if not numeric, return false
    if (!is_numeric($amount)) return false;
    $amount +=0; // this converts strings to int or float
    return is_int( $amount );
}

function eme_get_field_name($eme_opt_group, $opt_name, $is_arr=0) {
    if ($is_arr)
        return sprintf( '%s[%s][]', $eme_opt_group, $opt_name );
    else
        return sprintf( '%s[%s]', $eme_opt_group, $opt_name );
}

function eme_get_configured_captchas() {
    $captchas = wp_cache_get( 'eme_configured_captchas' );
    if ( $captchas === false ) {
        $captchas = [];
        if ( ! empty( get_option( 'eme_recaptcha_for_forms' ) ) && ! empty( get_option( 'eme_recaptcha_site_key' ) ) && ! empty( get_option( 'eme_recaptcha_api_key' ) ) && ! empty( get_option( 'eme_recaptcha_project_id' ) ) )
            $captchas['recaptcha'] = __('Google reCAPTCHA','events-made-easy');
        if ( ! empty( get_option( 'eme_hcaptcha_for_forms' ) ) && ! empty( get_option( 'eme_hcaptcha_site_key' ) ) )
            $captchas['hcaptcha'] = __('hCaptcha','events-made-easy');
        if ( ! empty( get_option( 'eme_cfcaptcha_for_forms' ) ) && ! empty( get_option( 'eme_cfcaptcha_site_key' ) ) )
            $captchas['cfcaptcha'] = __('Cloudflare Turnstile','events-made-easy');
        if ( ! empty( get_option( 'eme_friendlycaptcha_for_forms' ) ) && ! empty( get_option( 'eme_friendlycaptcha_site_key' ) ) )
            $captchas['cfcaptcha'] = __('Friendly Captcha','events-made-easy');
        if ( ! empty( get_option( 'eme_captcha_for_forms' ) ) && function_exists( 'imagecreatetruecolor' ) )
            $captchas['captcha'] = __('Basic EME Captcha','events-made-easy');
        wp_cache_set( 'eme_configured_captchas', $captchas, '', 60 );
    }
    return $captchas;
}

// easy function that allows transition from old use_* properties for captcha to newer
// So no need to change for newer captchas!!
function eme_get_selected_captcha($properties) {
    $selected_captcha = '';
    if (isset($properties['selected_captcha']))
        $selected_captcha = $properties['selected_captcha'];
    elseif (!empty($properties['use_recaptcha']))
        $selected_captcha = 'recaptcha';
    elseif (!empty($properties['use_hcaptcha']))
        $selected_captcha = 'hcaptcha';
    elseif (!empty($properties['use_cfcaptcha']))
        $selected_captcha = 'cfcaptcha';
    elseif (!empty($properties['use_captcha']))
        $selected_captcha = 'captcha';

    $configured_captchas = eme_get_configured_captchas();
    if (!empty($selected_captcha) && !array_key_exists($selected_captcha, $configured_captchas))
        $selected_captcha = array_key_first($configured_captchas);
    return $selected_captcha;
}

function eme_get_ftable_limit() {
    $limit = '';
    if ( isset( $_REQUEST['jtStartIndex'] ) && ! empty( $_REQUEST['jtPageSize'] ) ) {
        $limit = ' LIMIT ' . intval( $_REQUEST['jtStartIndex'] ) . ',' . intval( $_REQUEST['jtPageSize'] );
    }
    return $limit;
}

function eme_get_ftable_orderby($preferred_sorting = '') {
    $preferred_sorting = eme_sanitize_sql_orderby( $preferred_sorting );
    $sanitized_sorting = eme_sanitize_sql_orderby(
        sanitize_text_field( wp_unslash( $_REQUEST['jtSorting'] ?? '' ) )
    );

    $orderby = '';
    if ( ! empty( $sanitized_sorting ) ) {
        if ( ! empty( $preferred_sorting ) ) {
            $orderby = "ORDER BY $preferred_sorting, $sanitized_sorting";
        } else {
            $orderby = "ORDER BY $sanitized_sorting";
        }
    }
    return $orderby;
}

function eme_rightclickhint() {
?>
    <span class="rightclickhint">
    <?php esc_html_e( 'Hint: right-click on the column headers to show/hide columns', 'events-made-easy' );

    echo "<br>";
    if ( !isset( $_SERVER['HTTP_USER_AGENT'] ) || !preg_match('/Mobi|Android/i',$_SERVER['HTTP_USER_AGENT'] ) ) {
        esc_html_e( 'Use Ctrl-click to sort on multiple columns', 'events-made-easy' );
    } else {
        esc_html_e( 'All selected columns are used for sorting', 'events-made-easy' );
    }
    ?>
    </span>
<?php
}

function eme_merge_classes_into_attrs($class, $attributes) {
    $existing_classes = [];
    
    // Extract existing class from attributes if present
    // Match class attribute with either single or double quotes
    if (preg_match('/\bclass=([\'"])(.*?)\1/', $attributes, $matches)) {
        $existing_classes = array_filter(explode(' ', $matches[2]));
        // Remove the class attribute from the original string
        $attributes = preg_replace('/\s*\bclass=([\'"]).*?\1/', '', $attributes);
    }
    
    // Merge with the new class
    $new_classes = array_filter(explode(' ', $class));
    $merged_classes = array_unique(array_merge($existing_classes, $new_classes));
    $class_value = implode(' ', $merged_classes);
    
    // Build the class attribute if we have any classes
    $class_att = !empty($merged_classes) ? "class='" . esc_attr($class_value) . "'" : '';
    
    // Combine with other attributes
    return trim($class_att . ' ' . $attributes);
}

/**
 * Parse a raw HTML attribute string (e.g. from a template placeholder) and
 * return a safely re-escaped version. Known boolean attributes are preserved.
 * Mirrors the style of eme_merge_classes_into_attrs but for all attributes.
 *
 * Handles:  attr='value'  attr="value"  attr=value  boolean-attr
 */
function eme_sanitize_attr_string( $attributes, $extra_class = '' ) {
    if ( empty( $attributes ) ) {
        // quick stuff
        return $extra_class ? "class='" . esc_attr( $extra_class ) . "'" : '';
    }

    // Allowed attribute names (all data-attrs allowed too)
    $allowed_attrs = [
        'id', 'name', 'class', 'style', 'title', 'placeholder', 'value',
        'min', 'max', 'step', 'size', 'rows', 'cols', 'maxlength', 'minlength',
        'pattern', 'autocomplete', 'autofocus', 'tabindex',
        'readonly', 'disabled', 'required', 'multiple', 'checked', 'selected'
    ];

    $boolean_attrs = [ 'readonly', 'disabled', 'required', 'multiple', 'checked', 'selected', 'autofocus' ];

    // Parse all attr=value pairs (single/double/unquoted) and bare boolean attrs
    preg_match_all(
        '/(\w[\w-]*)(?:\s*=\s*(?:\'([^\']*)\'|"([^"]*)"|(\S+)))?/',
        $attributes,
        $matches,
        PREG_SET_ORDER
    );

    $out_parts  = [];
    $class_val  = $extra_class; // start with any extra class

    foreach ( $matches as $m ) {
        $attr_name = strtolower( $m[1] );

        if ( ! in_array( $attr_name, $allowed_attrs, true ) && !str_starts_with($attr_name, 'data-') ) {
            continue; // safe attributes only
        }

        // Determine value (group 2=single-quoted, 3=double-quoted, 4=unquoted, empty=boolean)
        $has_value = isset( $m[2] ) || isset( $m[3] ) || isset( $m[4] );
        $attr_val = '';
        if (isset($m[2]) && $m[2] !== '') {
            $attr_val = $m[2];  // single-quoted
        } elseif (isset($m[3]) && $m[3] !== '') {
            $attr_val = $m[3];  // double-quoted
        } elseif (isset($m[4]) && $m[4] !== '') {
            $attr_val = $m[4];  // unquoted
        }

        if ( $attr_name === 'class' ) {
            $class_val = trim( $class_val . ' ' . $attr_val );
            continue;
        }

        if ( in_array( $attr_name, $boolean_attrs, true ) ) {
            if ( ! $has_value || $attr_val === $attr_name || $attr_val === '' ) {
                $out_parts[] = esc_attr( $attr_name ) . "='" . esc_attr( $attr_name ) . "'";
            } else {
                // e.g. required='required'
                $out_parts[] = esc_attr( $attr_name ) . "='" . esc_attr( $attr_val ) . "'";
            }
            continue;
        }

        $out_parts[] = esc_attr( $attr_name ) . "='" . esc_attr( $attr_val ) . "'";
    }

    // Add merged class attribute
    if ( ! empty( $class_val ) ) {
        $out_parts[] = "class='" . esc_attr( trim( $class_val ) ) . "'" ;
    }
    return implode( ' ', $out_parts );
}

function eme_remove_attrs($attrs_to_remove, $attributes) {
    // Convert single attribute to array for uniform processing
    if (!is_array($attrs_to_remove)) {
        $attrs_to_remove = [ $attrs_to_remove ];
    }

    foreach ($attrs_to_remove as $attr) {
        // Pattern explanation:
        // \s*            - optional whitespace before attribute
        // \b             - word boundary
        // $attr          - attribute name to remove
        // (?:            - non-capturing group for:
        //   \s*=\s*      - equals with optional whitespace
        //   (['"])?      - optional quote (single or double)
        //   .*?          - lazy match for value
        //   (?(1)\1)     - backreference to quote if it was matched
        // )?             - make the whole value part optional
        // (?=\s|$)       - lookahead for whitespace or end of string
        $pattern = '/\s*\b' . preg_quote($attr, '/') .
            '(?:\s*=\s*([\'"]).*?(?:\1))?(?=\s|$)/i';
        $attributes = preg_replace($pattern, '', $attributes);
    }

    // Clean up any leftover spaces
    $attributes = trim(preg_replace('/\s+/', ' ', $attributes));
    return $attributes;
}

function eme_message_div($message) {
    return "<div>" .$message.'</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- managed generated message string
}
function eme_message_ok_div($message, $is_dismissible = 0) {
    $dismiss_class = $is_dismissible ? "is-dismissible inline" : "";
    return "<div class='notice notice-success $dismiss_class eme-message-admin'>" . wp_kses_post( $message ) . '</div>';
}
function eme_message_warning_div($message, $is_dismissible = 0) {
    $dismiss_class = $is_dismissible ? "is-dismissible inline" : "";
    return "<div class='notice notice-warning $dismiss_class eme-message-admin'>" . wp_kses_post( $message ) . '</div>';
}
function eme_message_error_div($message, $is_dismissible = 0) {
    $dismiss_class = $is_dismissible ? "is-dismissible inline" : "";
    return "<div class='notice notice-error $dismiss_class eme-message-admin'>" . wp_kses_post( $message ) . '</div>';
}

function eme_neutralize_template_syntax( $value, $target = 'html' ) {
    if ( is_array( $value ) ) {
        return array_map(
            function ( $item ) use ( $target ) {
                return eme_neutralize_template_syntax( $item, $target );
            },
            $value
        );
    }
    if ( ! is_string( $value ) ) {
        return $value;
    }
    if ( $target == 'html' || $target == 'htmlmail' || $target == 'rss' ) {
        $value = str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], $value );
        $value = preg_replace( '/#(?=(?:_|@|ESC|URL))/', '&#35;', $value );
    } else {
        $value = preg_replace( '/\[(?=[A-Za-z0-9_\/-])/', '[ ', $value );
        $value = preg_replace( '/(?<=[A-Za-z0-9_\/-])\]/', ' ]', $value );
        // match a '#' only when followed by _, @, ESC or URL (i.e. the start of a placeholder); the lookahead leaves those characters untouched
        $value = preg_replace( '/#(?=(?:_|@|ESC|URL))/', '# ', $value );
    }
    return $value;
}

// for form field values: always returns a string, arrays/null become ''
function eme_neutralize_scalar( $value ) {
    return is_scalar( $value ) ? eme_neutralize_template_syntax( (string) $value ) : '';
}

function eme_sanitize_placeholder_output( $replacement, $target, $esc_html = false, $neutralize = true ) {
    if ( $target == 'html' || $target == 'htmlmail' ) {
        $replacement = eme_kses( $replacement );
        if ( $esc_html ) {
            $replacement = esc_html( $replacement );
        }
        $replacement = apply_filters( 'eme_general', $replacement );
    } elseif ( $target == 'rss' ) {
        $replacement = apply_filters( 'the_content_rss', $replacement );
    } else {
        $replacement = apply_filters( 'eme_text', $replacement );
    }
    if ( $neutralize ) {
        $replacement = eme_neutralize_template_syntax( $replacement, $target );
    }
    return $replacement;
}
