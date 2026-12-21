<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

function eme_fs_can_submit_event() {
    $eme_fs_options = get_option( 'eme_fs' );
    if ( is_user_logged_in() ) {
        return current_user_can( $eme_fs_options['cap_add_event'] ?? DEFAULT_CAP_ADD_EVENT );
    }
    return ! empty( $eme_fs_options['guest_submit'] );
}

function eme_email_fs_event_action( $event, $action ) {
    $eme_fs_options = get_option('eme_fs');
    if (empty($eme_fs_options['contact_person']) || $eme_fs_options['contact_person']<=0)
        return;
    $contact        = eme_get_contact($eme_fs_options['contact_person']);
    $contact_email  = $contact->user_email;
    $contact_name   = $contact->display_name;
    $mail_text_html = get_option( 'eme_mail_send_html' ) ? 'htmlmail' : 'text';

    $author         = eme_get_author($event);
    $person         = eme_get_person_by_wp_id( $author->ID );
    if ( empty( $person ) ) {
        $person = eme_fake_person_by_wp_id( $author->ID );
    }
    $person_name    = eme_format_full_name( $person['firstname'], $person['lastname'], $person['email'] );

    // first get the initial values
    $person_subject  = '';
    $person_body     = '';
    $contact_subject = '';
    $contact_body    = '';
    $attachment_ids         = '';
    $attachment_tmpl_ids_arr = [];

    if ( $action == 'ipnReceived' ) {
        $attachment_ids = get_option( 'eme_fs_ipn_attach_ids' );
        $attachment_tmpl_ids_arr = get_option( 'eme_fs_ipn_attach_tmpl_ids' );
        $contact_subject = get_option('eme_fs_contactperson_ipn_email_subject');
        $contact_body = get_option('eme_fs_contactperson_ipn_email_body');
        $person_subject = get_option('eme_fs_author_ipn_email_subject');
        $person_body = get_option('eme_fs_author_ipn_email_body');
    } elseif ( $action == 'newevent' ) {
        $contact_subject = get_option('eme_fs_contactperson_newevent_email_subject');
        $contact_body = get_option('eme_fs_contactperson_newevent_email_body');
    }

    if ( ! empty( $person_subject ) ) {
        $person_subject = eme_replace_event_placeholders( $person_subject, $event, 'text' );
    }
    if ( ! empty( $person_body ) ) {
        $person_body = eme_replace_event_placeholders( $person_body, $event, $mail_text_html );
    }
    if ( ! empty( $contact_subject ) ) {
        $contact_subject = eme_replace_event_placeholders( $contact_subject, $event, 'text' );
    }
    if ( ! empty( $contact_body ) ) {
        $contact_body = eme_replace_event_placeholders( $contact_body, $event, $mail_text_html );
    }

    $mail_res = true; // make sure we return true if no mail is sent due to empty subject or body
    if ( ! empty( $contact_subject ) && ! empty( $contact_body ) ) {
        $mail_res = eme_queue_mail( $contact_subject, $contact_body, $contact_email, $contact_name, $contact_email, $contact_name, $contact_email, $contact_name );
    }
    if ( ! empty( $person_subject ) && ! empty( $person_body ) ) {
        // this possibily overrides mail_res, but that's ok since errors for mail to people are more important than to the contact person
        // to make sure the attachment_ids is an array ...
        if ( empty( $attachment_ids ) ) {
            $attachment_ids_arr = [];
        } else {
            $attachment_ids_arr = array_unique(explode( ',', $attachment_ids ));
        }
        // create and add the needed pdf attachments too
        if ( !empty( $attachment_tmpl_ids_arr ) ) {
            foreach ($attachment_tmpl_ids_arr as $attachment_tmpl_id) {
                $pdf_path = eme_generate_fs_event_pdf( $person, $event, $attachment_tmpl_id );
                if ( $pdf_path ) {
                    $attachment_ids_arr[] = $pdf_path;
                }
            }
        }

        $mail_res = eme_queue_mail( $person_subject, $person_body, $contact_email, $contact_name, $person['email'], $person_name, $contact_email, $contact_name, 0, $person['person_id'], 0, $attachment_ids_arr );
    }

    return $mail_res;
}

function eme_generate_fs_event_pdf( $person, $event, $template_id ) {
    $template = eme_get_template( $template_id );

    // if the template is not meant for pdf, return
    if ( $template['type'] != "pdf" ) {
        return;
    }

    $targetPath  = EME_UPLOAD_DIR . '/fsevents/' . $person['wp_id'];

    // the template format needs br-handling, so lets use a handy function
    $format = eme_get_template_format( $template_id );

    require_once EME_INCLUDE_DIR . 'dompdf/vendor/autoload.php';
    // instantiate and use the dompdf class
    $options = new Dompdf\Options();
    $options->set( 'isRemoteEnabled', true );
    $options->set( 'allowedRemoteHosts', [ wp_parse_url( site_url(), PHP_URL_HOST ) ] );
    $options->set( 'isHtml5ParserEnabled', true );
    $dompdf      = new Dompdf\Dompdf( $options );
    $margin_info = 'margin: ' . $template['properties']['pdf_margins'];
    $font_info       = 'font-family: ' . get_option( 'eme_pdf_font' );
    $orientation = $template['properties']['pdf_orientation'];
    $pagesize    = $template['properties']['pdf_size'];
    if ( $pagesize == 'custom' ) {
        $pagesize = [ 0, 0, $template['properties']['pdf_width'], $template['properties']['pdf_height'] ];
    }

    $dompdf->setPaper( $pagesize, $orientation );
    $css = "\n<link rel='stylesheet' id='eme-css'  href='" . esc_url(EME_PLUGIN_URL) . "css/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
    $eme_css_name = get_stylesheet_directory() . '/eme.css';
    if ( file_exists( $eme_css_name ) ) {
        $css        .= "\n<link rel='stylesheet' id='eme-css-extra'  href='" . get_stylesheet_directory_uri() . "/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
    }
    $extra_html_header = get_option( 'eme_html_header' );
    $extra_html_header = trim( preg_replace( '/\r\n/', "\n", $extra_html_header ) );

    $html = "<html>
        <head>
        <style>
        @page { $margin_info; }
body { $margin_info; $font_info; }
div.page-break {
page-break-before: always;
}
</style>$css
    $extra_html_header
    </head>
    <body>
";

    if (!empty($person['wp_id'])) {
        $format = eme_replace_people_placeholders( $format, $person );
    }
    $html .= eme_replace_event_placeholders( $format, $event );
    $html .= "</body></html>";
    $dompdf->loadHtml( $html, get_bloginfo( 'charset' ) );
    $dompdf->render();
    // now we know where to store it, so create the dir
    eme_mkdir_with_index( $targetPath );
    // unlink old pdf
    array_map( 'wp_delete_file', glob( "$targetPath/fsevent-{$event['event_id']}-$template_id-*.pdf" ) );
    // now put new one
    $rand_id     = eme_random_id();
    $target_file = $targetPath . "/fsevent-{$event['event_id']}-$template_id-$rand_id.pdf";
    file_put_contents( $target_file, $dompdf->output() );
    return $target_file;
}


function eme_add_event_form_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $eme_fs_options = get_option('eme_fs');

    if ( ! eme_fs_can_submit_event() ) {
        if (!empty($eme_fs_options['redirect_to_login'])) {
            //auth_redirect();
            global $wp;
            $current_url = home_url( add_query_arg( [], $wp->request ) );
            if (is_user_logged_in())
                $login_url = wp_login_url($current_url,true);
            else
                $login_url = wp_login_url($current_url);
            return eme_js_redirect($login_url);
        } else {
            if (empty($eme_fs_options['guest_not_allowed_text']))
                $eme_fs_options['guest_not_allowed_text'] = __("Sorry, but you're not allowed to submit new events.","events-made-easy");
            return "<div class='eme_fs_not_allowed'>". $eme_fs_options['guest_not_allowed_text'] . "</div>";
        }
        return false;
    }

    wp_enqueue_style( 'eme-leaflet-css' );
    wp_enqueue_script( 'eme-fs-location' );
    wp_enqueue_script( 'eme-edit-maps' );
    if (get_option( 'eme_htmleditor' ) == 'jodit') {
        // WordPress media library
        wp_enqueue_media();
        wp_enqueue_script('eme-jodit');
        wp_enqueue_style('jodit-css');
    }

    $atts = shortcode_atts( [ 'id' => 0, 'startdatetime' => '' ], $atts );
    $atts['id'] = intval($atts['id']);
    if ( $atts['startdatetime'] != 'now' )
        $atts['startdatetime'] = '';

    $form_id = "eme_".eme_random_id(); // JS selectors need to start with a letter, so to be sure we prefix it
    $nonce = wp_nonce_field( 'eme_frontend', 'eme_frontend_nonce', false, false );
    $form_html   = "<noscript><div class='eme-noscriptmsg'>" . __( 'Javascript is required for this form to work properly', 'events-made-easy' ) . "</div></noscript>
        <div id='eme-fs-message-ok-$form_id' class='eme-message-success eme-fs-message eme-fs-message-success eme-hidden'></div><div id='eme-fs-message-error-$form_id' class='eme-message-error eme-fs-message eme-fs-message-error eme-hidden'></div><div id='div_eme-fs-form-$form_id' class='eme-showifjs eme-hidden'><form id='$form_id' name='eme-fs-form' method='post' action='#'>
        $nonce
        <span id='honeypot_check'><input type='text' name='honeypot_check' value='' autocomplete='off'></span>
";
    $format = '';
    if ($atts['id']) {
        $format = eme_get_template_format( $atts['id'] );
    }
    $form_html .= eme_event_fs_form( $format, $atts['startdatetime'] );
    $form_html  .= '</form></div>';
    return $form_html;
}

function eme_event_fs_form( $format, $startdatetime = '' ) {
    $eme_fs_options = get_option('eme_fs');
    if (empty($format)) {
        $format = $eme_fs_options['form_format'];
    }

    // replace EME language tags as early as possible
    $format = eme_translate_string( $format );

    // the generic placeholders
    $format = eme_replace_generic_placeholders( $format );

    // if the start datetime should be set to now
    $data_date = '';
    $data_time = '';
    if ($startdatetime == 'now') {
        $data_date = "data-date='" . eme_js_datetime('now')."'";
        $eme_date_obj_now = new emeExpressiveDate( 'now' );
        $data_time = "value='".$eme_date_obj_now->format( EME_WP_TIME_FORMAT )."'";
    }

    $add_captcha = is_user_logged_in() && get_option( 'eme_captcha_only_logged_out' );
    $format = eme_add_missing_placeholders( $format, $add_captcha);

    $latitude_added = 0;
    $longitude_added = 0;
    $location_id_added = 0;
    $needle_offset = 0;
    preg_match_all( '/#(REQ)?_[A-Za-z0-9_]+(\{(?>[^{}]+|(?2))*\})*+/', $format, $placeholders, PREG_OFFSET_CAPTURE );
    $empty_event = eme_new_event();
    foreach ( $placeholders[0] as $orig_result ) {
        $result             = $orig_result[0];
        $orig_result_needle = $orig_result[1] - $needle_offset;
        $orig_result_length = strlen( $orig_result[0] );
        $found              = 1;
        $required           = 0;
        $replacement        = '';
        $more               = '';
        $type               = 'text';

        if ( strstr( $result, '#REQ' ) ) {
            $result       = str_replace( '#REQ', '#', $result );
            $required     = 1;
        }               

        #_FIELD{} or #_FIELD{}{}{}
        #_ATT{} of #_ATT{}{}{} 
        #_PROP{} of #_PROP{}{}{}
        #_CUSTOMFIELD{}
        if ( preg_match( '/#_FIELD\{(.+?)\}(\{.*?\})?(\{.+?\})?$/', $result, $matches ) ) {
            $field = eme_sanitize_request($matches[1]);
            if ( !empty( $matches[2] ) ) {
                // remove { and } (first and last char of second match)
                $type = substr( $matches[2], 1, -1 );
            }
            if ( !empty( $matches[3] ) ) {
                // remove { and } (first and last char of second match)
                $more = substr( $matches[3], 1, -1 );
                $more = eme_replace_generic_placeholders( $more );
            }
            // for now date/time
            if ( $field == 'event_start_date' ) {
                $more .= " $data_date";
            }
            if ( $field == 'event_start_time' ) {
                $more .= " $data_time";
            }

            // for backwards compatibility
            if ($field == "location_address") $field="location_address1";
            if ($field == "location_town") $field="location_city";
            if ($field == "location_id") $location_id_added=1;

            // ignore manual adding lat and long (they are added autom)
            if ($field!="location_latitude" && $field!="location_longitude") {
                // try to be intelligent: if a property exists, we use the property
                if (!isset($empty_event[$field]) && isset($empty_event['event_properties'][$field])) {
                    $replacement = eme_get_fs_field_html('event-properties', 'prop-'.$type , $more , $required, $field);
                } else {
                    $replacement = eme_get_fs_field_html($field, $type , $more , $required);
                }
            }

            // location also needs id, latitude and longitude (these are hidden anyway)
            if ( strstr( $field, 'location_' ) ) {
                if (!$location_id_added) {
                    $replacement .= eme_get_fs_field_html("location_id");
                    $location_id_added = 1;
                }
                if (!$latitude_added) {
                    $replacement .= eme_get_fs_field_html("location_latitude");
                    $latitude_added = 1;
                }
                if (!$longitude_added) {
                    $replacement .= eme_get_fs_field_html("location_longitude");
                    $longitude_added = 1;
                }
            }
        } elseif ( preg_match( '/#_ATT\{(.+?)\}(\{.*?\})?(\{.+?\})?/', $result, $matches ) ) {
            $att = eme_sanitize_request($matches[1]);
            if ( !empty( $matches[2] ) ) {
                // remove { and } (first and last char of second match)
                $type = substr( $matches[2], 1, -1 );
            }
            if ( !empty( $matches[3] ) ) {
                // remove { and } (first and last char of second match)
                $more = substr( $matches[3], 1, -1 );
                $more = eme_replace_generic_placeholders( $more );
            }
            $replacement = eme_get_fs_field_html('event-attributes', 'att-'.$type , $more , $required, $att);
        } elseif ( preg_match( '/#_PROP\{(.+?)\}(\{.*?\})?(\{.+?\})?/', $result, $matches ) ) {
            $prop = eme_sanitize_request($matches[1]);
            if ( !empty( $matches[2] ) ) {
                // remove { and } (first and last char of second match)
                $type = substr( $matches[2], 1, -1 );
            }
            if ( !empty( $matches[3] ) ) {
                // remove { and } (first and last char of second match)
                $more = substr( $matches[3], 1, -1 );
                $more = eme_replace_generic_placeholders( $more );
            }
            $replacement = eme_get_fs_field_html('event-properties', 'prop-'.$type , $more , $required, $prop);
        } elseif ( preg_match( '/#_CUSTOMFIELD\{(.+?)\}$/', $result, $matches ) ) {
            $formfield = eme_get_formfield($matches[1]);
            if ($formfield && ($formfield['field_purpose']=='events' || $formfield['field_purpose']=='locations')) {
                $postfield_name="FIELD".$formfield['field_id'];
                if ($formfield['field_required'])
                    $required=1;
                $replacement = eme_get_formfield_html($formfield,$postfield_name,'',$required);
            }
        } elseif ( preg_match( '/#_CFCAPTCHA|#_HCAPTCHA|#_RECAPTCHA|#_CAPTCHA$/', $result ) ) {
            if (is_user_logged_in() && get_option( 'eme_captcha_only_logged_out' )) {
                $replacement = '';
            } elseif ( !empty($eme_fs_options['selected_captcha']) ) {
                $replacement = eme_generate_captchas_html($eme_fs_options['selected_captcha']);
            }
        } elseif ( preg_match( '/#_MAP$/', $result ) ) {
            $replacement = "<div id='eme-edit-location-map' class='eme-frontendedit-location-map' data-map_icon='" . esc_attr( get_option( 'eme_location_map_icon' ) ) . "'></div>";
        } elseif ( preg_match( '/#_SUBMIT(\{.+?\})?/', $result, $matches ) ) {
            if ( isset( $matches[1] ) ) {
                // remove { and } (first and last char of second match)
                $label = substr( $matches[1], 1, -1 );
            } else {
                $label = __( 'Create event', 'events-made-easy' );
            }
            $replacement = "<input name='eme_submit_button' class='eme_submit_button' type='submit' value='" . esc_attr( eme_translate( $label ) ) . "'>";
        } else {
            $found = 0;
        }

        if ( $required ) {
            $eme_form_required_field_string = get_option( 'eme_form_required_field_string' );
            if ( ! empty( $eme_form_required_field_string ) ) {
                $replacement .= "<div class='eme-required-field'>$eme_form_required_field_string</div>";
            }
        }

        if ( $found ) {
            // to be sure
            if ($replacement === null) {
                $replacement = "";
            }
            $format         = substr_replace( $format, $replacement, $orig_result_needle, $orig_result_length );
            $needle_offset += $orig_result_length - strlen( $replacement );
        }
    }
    $format = eme_translate( $format );
    return do_shortcode( $format );
}

function eme_get_fs_field_html( $field = false, $type = 'text', $more = '', $required = 0, $field_id = false ) {
    if ( ! $field ) {
        return false;
    }
    $localized_field_id = '';
    $eme_fs_options     = get_option( 'eme_fs' );
    $selected_captcha   = eme_get_selected_captcha( $eme_fs_options );

    if ( $type !== 'hidden' ) {
        switch ( $field ) {
            case 'event_notes':
            case 'location_description':
                $type = !empty($eme_fs_options['use_wysiwyg']) ? 'wysiwyg_textarea' : 'textarea';
                break;
            case 'event_category_ids':
                $type = ( $type !== 'radio' ) ? 'category_select' : 'category_radio';
                break;
            case 'event_status':
                $type = 'status_select';
                break;
            case 'event_rsvp':
                $type = 'binary';
                break;
            case 'location_id':
            case 'location_latitude':
            case 'location_longitude':
                $type = 'hidden';
                break;
            case 'event_start_time':
                $more .= " readonly='readonly' class='eme_formfield_ftime'";
                $type = 'datetime';
                break;
            case 'event_end_time':
                $more .= " readonly='readonly' class='eme_formfield_ftime'";
                $type = 'datetime';
                break;
            case 'event_start_date':
                $more .= " readonly='readonly' class='eme_formfield_fdate'";
                $type     = 'datetime';
                $required = 1;
                break;
            case 'event_end_date':
                $more .= " readonly='readonly' class='eme_formfield_fdate'";
                $type = 'datetime';
                break;
            case 'location_name':
                $required = 1;
                $type     = 'search';
                // picking a location from the suggestions locks the fields, so the name
                // needs a way to be emptied again
                $more    .= " data-clearable='icon'";
                break;
            case 'event_name':
                $required = 1;
                $type     = 'text';
                break;
            case 'recaptcha':
            case 'hcaptcha':
            case 'cfcaptcha':
            case 'captcha':
                $type = $selected_captcha;
                break;
            case 'event_image_url':
            case 'event_url':
                $type = ( $type !== 'url' ) ? 'text' : 'url';
                break;
        }
    }

    if ( $required ) {
        $more .= " required='required'";
    }

    // Sanitize and escape the full $more attribute string, merging in the base class
    $safe_more = eme_sanitize_attr_string( $more, 'eme_formfield' );

    $field_id = $field_id ? $field_id : $field;

    // Pre-escaped identifiers used in sprintf calls
    $esc_field_id           = esc_attr( $field_id );
    $esc_field              = esc_attr( $field );
    $esc_localized_field_id = esc_attr( $localized_field_id );

    // Templates use %1$s=id, %2$s=name-suffix, %3$s=attrs
    $html_by_type = [
        'number'           => '<input type="number" id="%1$s" name="event[%2$s]" min="0" step="any" %3$s/>',
        'text'             => '<input type="text" id="%1$s" name="event[%2$s]" %3$s/>',
        'search'           => '<input type="search" id="%1$s" name="event[%2$s]" %3$s/>',
        'url'              => '<input type="url" id="%1$s" name="event[%2$s]" %3$s/>',
        'localized_time'   => '<input type="text" id="%1$s" name="%2$s" %3$s/>',
        'datetime'         => '<input type="text" id="%1$s" name="event[%2$s]" %3$s/>',
        'textarea'         => '<textarea id="%1$s" name="event[%2$s]" %3$s></textarea>',
        'hidden'           => '<input type="hidden" id="%1$s" name="event[%2$s]" %3$s/>',
        'attr-textarea'    => '<textarea id="%1$s" name="event_attributes[%2$s]" %3$s></textarea>',
        'attr-text'        => '<input type="text" id="%1$s" name="event_attributes[%2$s]" %3$s/>',
        'attr-tel'         => '<input type="tel" id="%1$s" name="event_attributes[%2$s]" %3$s/>',
        'attr-email'       => '<input type="email" id="%1$s" name="event_attributes[%2$s]" %3$s/>',
        'attr-hidden'      => '<input type="hidden" id="%1$s" name="event_attributes[%2$s]" %3$s/>',
        'prop-text'        => '<input type="text" id="%1$s" name="event_properties[%2$s]" %3$s/>',
        'prop-hidden'      => '<input type="hidden" id="%1$s" name="event_properties[%2$s]" %3$s/>',
        'prop-textarea'    => '<textarea id="%1$s" name="event_properties[%2$s]" %3$s></textarea>',
    ];

    $res = '';
    switch ( $type ) {
        case 'wysiwyg_textarea':
            if ( !empty($eme_fs_options['allow_upload']) && is_user_logged_in() ) {
                $editor_settings = [ 'media_buttons' => true, 'textarea_name' => "event[$field]" ];
                $allow_upload    = 'yes';
            } else {
                $editor_settings = [ 'media_buttons' => false, 'textarea_name' => "event[$field]" ];
                $allow_upload    = 'no';
            }
            $editor_settings['editor_class'] = 'eme_fs_wysiwig_editor_width';
            if ( get_option( 'eme_htmleditor' ) === 'tinymce' ) {
                ob_start();
                wp_editor( '', $field_id, $editor_settings );
                $res = ob_get_clean();
            }
            if ( get_option( 'eme_htmleditor' ) === 'jodit' ) {
                $res = sprintf(
                    "<textarea class='eme-fs-editor' name='%s' id='%s' rows='6' data-allowupload='%s'></textarea>",
                    $esc_field_id,
                    $esc_field_id,
                    esc_attr( $allow_upload )
                );
            }
            break;

        case 'datetime':
            // Hidden input for the raw value, visible input for the localized display
            $res = sprintf(
                $html_by_type['datetime'],
                $esc_field_id,
                $esc_field,
                $safe_more
            );
            break;

        case 'status_select':
            $res = eme_fs_getstatusselect( $more );
            break;

        case 'category_select':
            $res = eme_fs_getcategoriesselect( $more );
            break;

        case 'category_radio':
            $res = eme_fs_getcategoriesradio( $more );
            break;

        case 'recaptcha':
        case 'hcaptcha':
        case 'cfcaptcha':
        case 'captcha':
            $res = eme_generate_captchas_html();
            break;

        case 'binary':
            $res = eme_fs_getbinaryselect( "event[$field]", $field_id, 0 );
            break;

        case 'prop-binary':
            $res = eme_fs_getbinaryselect( "event_properties[$field_id]", $field_id, 0 );
            break;

        default:
            if ( isset( $html_by_type[ $type ] ) ) {
                $res = sprintf( $html_by_type[ $type ], $esc_field_id, $esc_field_id, $safe_more );
            } else {
                // Unknown type: escape the type itself and fall back to a text-like input
                $res = sprintf(
                    '<input type="%s" id="%s" name="event[%s]" %s/>',
                    esc_attr( $type ),
                    $esc_field_id,
                    $esc_field_id,
                    $safe_more
                );
            }
            break;
    }

    return $res;
}

function eme_fs_getcategories() {
    $categories = eme_get_categories();
    if (has_filter('eme_fs_categories_filter')) $categories=apply_filters('eme_fs_categories_filter',$categories);
    return($categories);
}

function eme_fs_getcategoriesradio( $more ) {
    $safe_more      = eme_sanitize_attr_string( $more );
    $categories     = eme_fs_getcategories();
    $category_radios = [];
    if ( $categories ) {
        $category_radios[] = '<input type="hidden" name="event[event_category_ids]" value="0" ' . $safe_more . '/>';
        foreach ( $categories as $category ) {
            $cat_id   = esc_attr( $category['category_id'] );
            $cat_name = esc_html( $category['category_name'] );
            $category_radios[] = sprintf(
                '<input type="radio" id="event_category_ids_%1$s" value="%1$s" name="event[event_category_ids]" />',
                $cat_id
            );
            $category_radios[] = sprintf(
                '<label for="event_category_ids_%s">%s</label><br/>',
                $cat_id,
                $cat_name
            );
        }
    }
    return implode( "\n", $category_radios );
}

function eme_fs_getcategoriesselect( $more ) {
    $safe_more       = eme_sanitize_attr_string( $more, 'eme_snapselect' );
    $category_select = [];
    $category_select[] = '<select id="event_category_ids" name="event[event_category_ids]" ' . $safe_more . '>';
    $categories = eme_fs_getcategories();
    if ( $categories ) {
        // the first value should be empty, so if it is required, the browser can require it ...
        $category_select[] = '<option value="">&nbsp;</option>';
        foreach ( $categories as $category ) {
            $category_select[] = sprintf(
                '<option value="%s">%s</option>',
                esc_attr( $category['category_id'] ),
                esc_html( $category['category_name'] )
            );
        }
    }
    $category_select[] = '</select>';
    return implode( "\n", $category_select );
}

function eme_fs_getstatusselect( $more ) {
    $safe_more          = eme_sanitize_attr_string( $more, 'eme_snapselect' );
    $eme_fs_options     = get_option( 'eme_fs' );
    $event_status_array = eme_status_array();
    // don't show statuses that are not to be set manually in FS submit
    unset( $event_status_array[ EME_EVENT_STATUS_FS_DRAFT ], $event_status_array[ EME_EVENT_STATUS_TRASH ] );
    // users without publish rights can only choose the configured auto_publish status or draft
    if ( ! current_user_can( get_option( 'eme_cap_publish_event' ) ) ) {
        foreach ( array_keys( $event_status_array ) as $event_status_key ) {
            if ( $event_status_key != $eme_fs_options['auto_publish'] && $event_status_key != EME_EVENT_STATUS_DRAFT ) {
                unset( $event_status_array[ $event_status_key ] );
            }
        }
    }
    $status_select     = [];
    $status_select[]   = '<select id="event_status" name="event[event_status]" ' . $safe_more . '>';
    // the first value should be empty, so if it is required, the browser can require it ...
    $status_select[]   = '<option value="">' . esc_html__( 'Event Status', 'events-made-easy' ) . '</option>';
    foreach ( $event_status_array as $event_status_key => $event_status_value ) {
        $status_select[] = sprintf(
            '<option value="%s">%s</option>',
            esc_attr( $event_status_key ),
            esc_html( $event_status_value )
        );
    }
    $status_select[] = '</select>';
    return implode( "\n", $status_select );
}

function eme_fs_getbinaryselect( $name, $field_id, $default ) {
    $selected_yes = $default == 1 ? "selected='selected'" : '';
    $selected_no  = $default != 1 ? "selected='selected'" : '';
    $val  = "<select name='" . esc_attr( $name ) . "' id='" . esc_attr( $field_id ) . "' class='eme_snapselect'>";
    $val .= "<option value='0' $selected_no>"  . esc_html__( 'No',  'events-made-easy' ) . '</option>';
    $val .= "<option value='1' $selected_yes>" . esc_html__( 'Yes', 'events-made-easy' ) . '</option>';
    $val .= '</select>';
    return $val;
}

function eme_fs_process_newevent() {
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $eme_fs_options = get_option('eme_fs');
    $captcha_res = eme_check_captcha( $eme_fs_options );
    if (empty($eme_fs_options['success_message']))
        $eme_fs_options['success_message'] = __('New event succesfully created.','events-made-easy');
    if (empty($_POST['event'])) {
        $event_data = [];
    } else {
        $preserved_notes = $_POST['event']['event_notes'] ?? null;
        $preserved_single_event_format = $_POST['event']['event_single_event_format'] ?? null;
        $preserved_location_description = $_POST['event']['location_description'] ?? null;
        $event_data = eme_kses_request($_POST['event']);
        if ( ! is_array( $event_data ) ) {
            $event_data = [];
        }
        foreach ( [ 'event_attributes', 'event_properties' ] as $key ) {
            if ( isset( $event_data[ $key ] ) && ! is_array( $event_data[ $key ] ) ) {
                unset( $event_data[ $key ] );
            }
        }
        if ( $preserved_notes !== null ) {
            $event_data['event_notes'] = eme_kses_request_maybe_unfiltered( $preserved_notes );
        }
        if ( $preserved_single_event_format !== null ) {
            $event_data['event_single_event_format'] = eme_kses_request_maybe_unfiltered( $preserved_single_event_format );
        }
        if ( $preserved_location_description !== null ) {
            $event_data['location_description'] = eme_kses_request_maybe_unfiltered( $preserved_location_description );
        }
    }
    // add in the event_attributes and properties
    if (isset($_POST['event_attributes']) && !empty($_POST['event_attributes']) && is_array($_POST['event_attributes'])) {
        $event_data['event_attributes'] = eme_kses_request($_POST['event_attributes']);
    }
    if (isset($_POST['event_properties']) && !empty($_POST['event_properties']) && is_array($_POST['event_properties'])) {
        $event_data['event_properties'] = eme_kses_request($_POST['event_properties']);
        // validate wp_page_template against the theme's allow-list
        if ( ! empty( $event_data['event_properties']['wp_page_template'] ) ) {
            $allowed_templates = array_values( wp_get_theme()->get_page_templates() );
            if ( ! in_array( $event_data['event_properties']['wp_page_template'], $allowed_templates, true ) ) {
                $event_data['event_properties']['wp_page_template'] = '';
            }
        }
    }

    if ( ! is_user_logged_in() ) {
        // guests: some limitations
        foreach ( [ 'event_contactperson_id', 'event_status',
            'event_page_title_format', 'event_single_event_format',
            'event_contactperson_email_body', 'event_respondent_email_body',
            'event_registration_pending_email_body', 'event_registration_updated_email_body',
            'event_registration_cancelled_email_body', 'event_registration_trashed_email_body',
            'event_registration_paid_email_body', 'event_registration_form_format',
            'event_cancel_form_format', 'event_registration_recorded_ok_html'
        ] as $col ) {
            unset( $event_data[ $col ] );
        }
        if ( is_array( $event_data['event_properties'] ?? null ) ) {
            unset( $event_data['event_properties']['rsvp_addpersontogroup'] );
            // guests do not have access to the media gallery, so block attaching media altogether
            unset( $event_data['event_properties']['booking_attach_ids'] );
            unset( $event_data['event_properties']['pending_attach_ids'] );
            unset( $event_data['event_properties']['paid_attach_ids'] );
        }
        $event_data = eme_neutralize_template_syntax( $event_data, 'text' ); // recursive: attributes, properties, notes, ...
    }
    // event_properties attach ids: only allow numeric ids from frontend submit
    if ( is_array( $event_data['event_properties'] ?? null ) ) {
        foreach ( [ 'booking_attach_ids', 'pending_attach_ids', 'paid_attach_ids' ] as $key ) {
            if ( ! isset( $event_data['event_properties'][ $key ] ) ) {
                continue;
            }
            $value = $event_data['event_properties'][ $key ];
            if ( ! eme_is_list_of_int( $value ) ) {
                unset( $event_data['event_properties'][ $key ] );
                continue;
            }
            $ids = array_filter( $ids, function ( $id ) {
                return get_post_type( $id ) === 'attachment' && current_user_can( 'read_post', (int) $id );
            } );
            $event_data['event_properties'][ $key ] = implode( ',', array_values( $ids ) );
        }
    }
    // things nobody should touch in FS submit
    unset( $event_data[ 'recurrence_id' ] );
    unset( $event_data[ 'event_author' ] );

    if (isset($event_data['event_properties']['all_day']) && $event_data['event_properties']['all_day']==1)
        $all_day=1;
    else
        $all_day=0;

    $eme_fs_event_errors = [];
    if ( !isset($event_data['event_name']) || empty($event_data['event_name']) ) {
        $eme_fs_event_errors[] = __('Please enter a name for the event', 'events-made-easy');
    }
    if ( !isset($event_data['event_start_date']) || empty($event_data['event_start_date']) ) {
        $eme_fs_event_errors[] = __('Enter the event\'s start date', 'events-made-easy');
    }
    if ( !isset($event_data['event_end_date']) || empty($event_data['event_end_date']) ) {
        $event_data['event_end_date'] = $event_data['event_start_date'];
    }
    if ( isset( $event_data['event_category_ids'] ) && eme_is_integer_array( eme_sanitize_request( $event_data['event_category_ids'] ) ) ) {
        $event_data['event_category_ids'] = join( ',', eme_sanitize_request( $event_data['event_category_ids'] ) );
    }
    if ($all_day) {
        $event_start_time = '00:00';
        $event_end_time = "23:59";
    } else {
        if ( ! empty( $event_data['event_start_time'] ) ) {
            $event_start_time = $event_data['event_start_time'];
        } else {
            $event_start_time = '00:00:00';
        }
        if ( ! empty( $event_data['event_end_time'] ) ) {
            $event_end_time = $event_data['event_end_time'];
        } else {
            $event_end_time = '23:59:59';
        }
    }

    $event_data['event_start']=$event_data['event_start_date'].' '.$event_start_time;
    $event_data['event_end']=$event_data['event_end_date'].' '.$event_end_time;
    if ($event_data['event_start'] > $event_data['event_end']) {
        $eme_fs_event_errors[] =  __('The end date/time must occur <strong>after</strong> the start date/time', 'events-made-easy');
    }

    $res = [
        'htmlmessage' => '',
        'waitperiod' => '',
        'redirect' => ''
    ];
    $event = '';
    if ( empty($eme_fs_event_errors) ) {
        $force=0;
        if (!empty($eme_fs_options['force_location_creation']))
            $force=1;
        if (empty($event_data['location_id']))
            $event_data['location_id'] = eme_fs_processlocation($event_data, $force);
        if (!isset($event_data['event_category_ids']) && !empty($eme_fs_options['default_cat']))
            $event_data['event_category_ids']=$eme_fs_options['default_cat'];

        // make sure all event properties are set as expected
        if (!empty($event_data['event_properties'])) {
            // the not-set properties need to be treated as if a new event, so set use_new_event_defaults param to 1
            $event_data['event_properties'] = eme_init_event_props($event_data['event_properties'], 1);
        }

        // set correct status if not enough rights or not present
        $allowed_states = array_values( array_diff( array_keys( eme_status_array() ), [ EME_EVENT_STATUS_FS_DRAFT, EME_EVENT_STATUS_TRASH ] ) );
        $auto_publish   = intval( $eme_fs_options['auto_publish'] );
        // the next should not happen, but to be sure
        if ( ! in_array( $auto_publish, $allowed_states, true ) ) {
            $auto_publish = EME_EVENT_STATUS_DRAFT;
        }
        $event_status = isset( $event_data['event_status'] ) && is_scalar( $event_data['event_status'] ) ? intval( $event_data['event_status'] ) : 0;
        if ( empty( $event_data['event_status'] ) || ! in_array( $event_status, $allowed_states, true ) ) {
            $event_data['event_status'] = $auto_publish;
        } elseif ( $event_status != $auto_publish && ! current_user_can( get_option( 'eme_cap_publish_event' ) ) ) {
            $event_data['event_status'] = EME_EVENT_STATUS_DRAFT;
        }

        $new_event = eme_new_event();
        $event_data = array_merge($new_event,$event_data);

        $pg_count = eme_fs_event_count_pgs( );
        if ($eme_fs_options['price']>0 && $pg_count>0) {
            $event_data['event_status'] = EME_EVENT_STATUS_FS_DRAFT;
        }
        $event_data = eme_normalize_event($event_data);
        $validation_result = '';
        if (has_filter('eme_fs_validate_event_filter')) {
            $validation_result = apply_filters( 'eme_fs_validate_event_filter', $event_data );
        }
        if (empty($validation_result)) {
            $validation_result = eme_validate_event ( $event_data );
        }

        if (empty($validation_result)) { // meaning all is ok
            if (has_filter('eme_fs_event_insert_filter')) $event_data=apply_filters('eme_fs_event_insert_filter',$event_data);
            $event_id = eme_db_insert_event($event_data);
            if ($event_id) {
                eme_captcha_remove( $captcha_res );
                eme_event_store_answers($event_id);
                eme_upload_files( $event_id, 'events' );
                $event = eme_get_event($event_id);
                eme_email_fs_event_action( $event, 'newevent' );
                if (has_action('eme_fs_submit_event_action')) {
                    do_action('eme_fs_submit_event_action',$event);
                }
                if ($eme_fs_options['price']>0 && $pg_count>0) {
                    $payment_id  = eme_create_fs_event_payment($event_id);
                    $payment     = eme_get_payment( $payment_id );
                    $res['redirect'] = eme_payment_url($payment);
                    $res['waitperiod'] = $eme_fs_options['redirect_timeout'];
                    if ($eme_fs_options['redirect_timeout'] != 0) {
                        $res['htmlmessage'] = eme_replace_event_placeholders($eme_fs_options['success_message'], $event);
                    }
                } elseif (!empty($eme_fs_options['always_success_message'])) {
                    $res['htmlmessage'] = eme_replace_event_placeholders($eme_fs_options['success_message'], $event);
                } elseif ((is_user_logged_in() && !in_array($event['event_status'], [ EME_EVENT_STATUS_DRAFT, EME_EVENT_STATUS_FS_DRAFT])) ||
                          $event['event_status'] == EME_EVENT_STATUS_PUBLIC) {
                    $res['redirect'] = eme_event_url($event);
                    $res['waitperiod'] = $eme_fs_options['redirect_timeout'];
                    if ($eme_fs_options['redirect_timeout'] != 0) {
                        $res['htmlmessage'] = eme_replace_event_placeholders($eme_fs_options['success_message'], $event);
                    }
                } else {
                    $res['htmlmessage'] = eme_replace_event_placeholders($eme_fs_options['success_message'], $event);
                }
            } else {
                $eme_fs_event_errors[] = __('Database insert failed!','events-made-easy');
            }
        } else {
            $eme_fs_event_errors[] = $validation_result;
        }
    }

    if (empty($eme_fs_event_errors)) {
        if (has_filter('eme_fs_event_insert_return_filter')) $res=apply_filters('eme_fs_event_insert_return_filter',$event, $res);
        $res['Result'] = 'OK';
        return $res;
    } else {
        return [
            'Result'      => 'NOK',
            'htmlmessage' => join('<br>',$eme_fs_event_errors)
        ];
    }
}

function eme_fs_processlocation( $event_data, $force=0 ) {
    $location = eme_new_location();
    // for backwards compatibility
    if (isset($event_data['location_address'])) {
        $location['location_address1'] = $event_data['location_address1'];
    }
    if (isset($event_data['location_town'])) {
        $location['location_city'] = $event_data['location_town'];
    }
    $location['location_name'] = $event_data['location_name'] ?? '';
    $location['location_description'] = $event_data['location_description'] ?? '';
    $location['location_address1'] = $event_data['location_address1'] ?? '';
    $location['location_address2'] = $event_data['location_address2'] ?? '';
    $location['location_city'] = $event_data['location_city'] ?? '';
    $location['location_state'] = $event_data['location_state'] ?? '';
    $location['location_zip'] = $event_data['location_zip'] ?? '';
    $location['location_country'] = $event_data['location_country'] ?? '';
    $location['location_latitude'] = $event_data['location_latitude'] ?? '';
    $location['location_longitude'] = $event_data['location_longitude'] ?? '';
    if (empty($location['location_name']) && empty($location['location_address1']) && empty($location['location_latitude']) && empty($location['location_longitude'])) {
        return 0;
    }
    $location = eme_normalize_location($location);
    $location_id=eme_get_identical_location_id($location);
    if (!$location_id ) {
        $validation_result = eme_validate_location ( $location );
        if ($validation_result == "OK") {
            $location_id = eme_insert_location($location, $force);
            eme_location_store_answers($location_id);
        }
    }
    return $location_id;
}

add_action( 'wp_ajax_eme_frontend_submit', 'eme_frontend_submit_ajax' );
add_action( 'wp_ajax_nopriv_eme_frontend_submit', 'eme_frontend_submit_ajax' );
function eme_frontend_submit_ajax() {
    eme_mark_frontend_request();
    // check for spammers as early as possible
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
    if ( ! isset( $_POST['eme_frontend_nonce'] ) || ! wp_verify_nonce( eme_sanitize_request($_POST['eme_frontend_nonce']), 'eme_frontend' ) ) {
        $form_html = __( "Form tampering detected. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' );
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }

    if ( ! eme_fs_can_submit_event() ) {
        $form_html = __("Sorry, but you're not allowed to submit new events.","events-made-easy");
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }

    echo wp_json_encode(eme_fs_process_newevent());
    wp_die();
}
