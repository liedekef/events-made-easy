<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

function eme_new_membership() {
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $today            = $eme_date_obj_now->getDate();

    $membership = [
        'name'            => '',
        'description'     => '',
        'type'            => '', // fixed/rolling
        'status'          => 1, // active
        'start_date'      => $today, // only for fixed
        'duration_count'  => 1,
        'duration_period' => 'years',
    ];
    $membership['properties'] = eme_init_membership_props( );

    return $membership;
}

function eme_new_member() {
    $member = [
        'membership_id'     => 0,
        'person_id'         => 0,
        'related_member_id' => 0,
        'status'            => 0,
        'paid'              => 0,
        'pg'                => '',
        'pg_pid'            => '',
        'extra_charge'      => 0,
        'status_automatic'  => 1,
        'start_date'        => '0000-00-00',
        'end_date'          => '0000-00-00',
        'previous_start'    => '0000-00-00',
        'previous_end'      => '0000-00-00',
        'payment_date'      => '0000-00-00 00:00',
        'reminder'          => 0,
        'reminder_date'     => '0000-00-00 00:00',
        'discount'          => '',
        'discountids'       => '',
        'dcodes_entered'    => [],
        'dcodes_used'       => [],
        'dgroupid'          => 0,
    ];
    $member['properties'] = eme_init_member_props();
    return $member;
}

function eme_init_member_props( $props = [] ) {
    if ( ! isset( $props['usage_count'] ) ) {
        $props['usage_count'] = 0;
    }

    $numbers = [ 'usage_count' ];
    foreach ( $numbers as $opt ) {
        $props[$opt]=intval($props[$opt]);
    }

    return $props;
}

function eme_init_membership_props( $props = [], $new_membership = 0 ) {
    if (empty($props)) {
        $new_membership = 1;
    }

    if ( ! isset( $props['reminder_days'] ) ) {
        $props['reminder_days'] = '';
    } else {
        if ( ! eme_is_list_of_int( $props['reminder_days'] ) ) {
            $props['reminder_days'] = '';
        }
    }
    if ( ! isset( $props['max_usage_count'] ) ) {
        $props['max_usage_count'] = 0;
    }
    if ( ! isset( $props['remove_pending_days'] ) ) {
        $props['remove_pending_days'] = 0;
    }
    if ( ! isset( $props['registration_wp_users_only'] ) ) {
        $props['registration_wp_users_only'] = 0;
    }
    if ( ! isset( $props['grace_period'] ) ) {
        $props['grace_period'] = 0;
    }
    if ( ! isset( $props['one_free_period'] ) ) {
        $props['one_free_period'] = 0;
    }
    if ( ! isset( $props['one_free_period_pct'] ) ) {
        $props['one_free_period_pct'] = 0;
    }
    if ( ! isset( $props['price'] ) ) {
        $props['price'] = 0;
    }
    if ( ! isset( $props['extra_charge'] ) ) {
        $props['extra_charge'] = 0;
    }
    if ( ! isset( $props['contact_id'] ) ) {
        $props['contact_id'] = 0;
    }
    if ( ! isset( $props['member_template_id'] ) ) {
        $props['member_template_id'] = 0;
    }
    if ( ! isset( $props['family_membership'] ) ) {
        $props['family_membership'] = 0;
    }
    if ( ! isset( $props['family_maxmembers'] ) ) {
        $props['family_maxmembers'] = 10;
    }
    if ( ! isset( $props['addpersontogroup'] ) ) {
        $props['addpersontogroup'] = [];
    }
    if ( ! isset( $props['dyndata'] ) ) {
        $props['dyndata'] = [];
    }
    if ( ! isset( $props['dyndata_all_fields'] ) ) {
        $props['dyndata_all_fields'] = 0;
    }
    if ( ! isset( $props['currency'] ) ) {
        $props['currency'] = get_option( 'eme_default_currency' );
    }
    if ( ! isset( $props['vat_pct'] ) ) {
        $props['vat_pct'] = get_option( 'eme_default_vat' );
    }
    if ( ! isset( $props['selected_captcha'] ) ) {
        if ($new_membership) {
            $configured_captchas = eme_get_configured_captchas();
            if ( ! empty( $configured_captchas ) )
                $props['selected_captcha'] = array_key_first($configured_captchas);
            else
                $props['selected_captcha'] = '';
        } else {
            $props['selected_captcha'] = eme_get_selected_captcha($props);
            unset($props['use_captcha']);
            unset($props['use_reptcha']);
            unset($props['use_cfptcha']);
            unset($props['use_hptcha']);
        }
    }
    if ( ! isset( $props['captcha_only_logged_out'] ) ) {
        $props['captcha_only_logged_out'] = get_option( 'eme_captcha_only_logged_out' ) && $new_membership ? 1 : 0;
    }
    if ( ! isset( $props['create_wp_user'] ) ) {
        $props['create_wp_user'] = 0;
    }
    if ( ! isset( $props['newmember_attach_ids'] ) ) {
        $props['newmember_attach_ids'] = '';
    }
    if ( ! isset( $props['extended_attach_ids'] ) ) {
        $props['extended_attach_ids'] = '';
    }
    if ( ! isset( $props['paid_attach_ids'] ) ) {
        $props['paid_attach_ids'] = '';
    }
    if ( ! isset( $props['newmember_attach_tmpl_ids'] ) ) {
        $props['newmember_attach_tmpl_ids'] = [];
    }
    if ( ! isset( $props['extended_attach_tmpl_ids'] ) ) {
        $props['extended_attach_tmpl_ids'] = [];
    }
    if ( ! isset( $props['paid_attach_tmpl_ids'] ) ) {
        $props['paid_attach_tmpl_ids'] = [];
    }
    if ( ! isset( $props['renewal_cutoff_days'] ) ) {
        $props['renewal_cutoff_days'] = 0;
    }
    if ( ! isset( $props['allow_renewal'] ) ) {
        $props['allow_renewal'] = 1;
    }
    if ( ! isset( $props['attendancerecord'] ) ) {
        $props['attendancerecord'] = 0;
    }
    if ( ! isset( $props['discount'] ) ) {
        $props['discount'] = '';
    }
    if ( ! isset( $props['discountgroup'] ) ) {
        $props['discountgroup'] = '';
    }
    if ( ! isset( $props['skippaymentoptions'] ) ) {
        $props['skippaymentoptions'] = 0;
    }

    // for sure integers
    $numbers = [ 'max_usage_count', 'remove_pending_days', 'registration_wp_users_only', 'one_free_period', 'one_free_period_pct', 'contact_id', 'member_template_id', 'dyndata_all_fields', 'captcha_only_logged_out', 'create_wp_user', 'renewal_cutoff_days', 'allow_renewal', 'attendancerecord', 'skippaymentoptions', 'family_membership', 'family_maxmembers', 'grace_period' ];
    foreach ( $numbers as $opt ) {
        $props[$opt]=intval($props[$opt]);
    }
    if ( $props['one_free_period_pct'] < 0 ) {
        $props['one_free_period_pct'] = 0;
    } elseif ( $props['one_free_period_pct'] > 99 ) {
        $props['one_free_period_pct'] = 99;
    }

    $payment_gateways = eme_get_configured_pgs();
    if (isset($props['payment_gateways'])) {
        $props['payment_gateways'] = array_intersect($props['payment_gateways'],$payment_gateways);
    } else {
        $props['payment_gateways'] = [];
        foreach ( $payment_gateways as $pg ) {
            if ( ! empty( $props[ 'use_' . $pg ] ) )
                $props['payment_gateways'][] = $pg;
            // remove old-style pg
            if ( isset( $props[ 'use_' . $pg ] ))
                unset( $props[ 'use_' . $pg ]);
        }
        if ($new_membership && count($payment_gateways) == 1 )
            $props['payment_gateways'] = [$payment_gateways[0]];
    }

    if ( ! isset( $props['new_subject_format'] ) ) {
        $props['new_subject_format'] = __( 'Welcome #_FIRSTNAME', 'events-made-easy' );
    }
    if ( ! isset( $props['extended_subject_format'] ) ) {
        $props['extended_subject_format'] = __( 'Membership extended', 'events-made-easy' );
    }
    if ( ! isset( $props['updated_subject_format'] ) ) {
        $props['updated_subject_format'] = __( 'Membership updated', 'events-made-easy' );
    }
    if ( ! isset( $props['paid_subject_format'] ) ) {
        $props['paid_subject_format'] = __( 'Payment received', 'events-made-easy' );
    }
    if ( ! isset( $props['reminder_subject_format'] ) ) {
        $props['reminder_subject_format'] = __( 'Expiration reminder for #_MEMBERSHIPNAME', 'events-made-easy' );
    }
    if ( ! isset( $props['stop_subject_format'] ) ) {
        $props['stop_subject_format'] = __( 'Goodbye #_FIRSTNAME', 'events-made-easy' );
    }
    if ( ! isset( $props['contact_new_subject_format'] ) ) {
        $props['contact_new_subject_format'] = __( 'New member signed up', 'events-made-easy' );
    }
    if ( ! isset( $props['contact_stop_subject_format'] ) ) {
        $props['contact_stop_subject_format'] = __( 'Member stopped', 'events-made-easy' );
    }
    if ( ! isset( $props['contact_deleted_subject_format'] ) ) {
        $props['contact_deleted_subject_format'] = __( 'Member deleted', 'events-made-easy' );
    }
    if ( ! isset( $props['contact_ipn_subject_format'] ) ) {
        $props['contact_ipn_subject_format'] = __( 'Member IPN received', 'events-made-easy' );
    }
    if ( ! isset( $props['contact_paid_subject_format'] ) ) {
        $props['contact_paid_subject_format'] = __( 'Member payment received', 'events-made-easy' );
    }

    $templates = [ 'member_form_tpl', 'familymember_form_tpl', 'payment_form_header_tpl', 'payment_form_footer_tpl', 'new_body_format_tpl', 'updated_body_format_tpl', 'extended_body_format_tpl', 'paid_body_format_tpl', 'reminder_body_format_tpl', 'stop_body_format_tpl', 'contact_new_body_format_tpl', 'contact_stop_body_format_tpl', 'contact_deleted_body_format_tpl', 'contact_ipn_body_format_tpl', 'contact_paid_body_format_tpl', 'offline_payment_tpl', 'member_added_tpl', 'payment_success_tpl' ];
    foreach ( $templates as $template ) {
        if ( ! isset( $props[ $template ] ) ) {
            $props[ $template ] = 0;
        } else {
            $props[ $template ] = intval( $props[ $template ] );
        }
    }
    $template_texts = [ 'member_form_text', 'familymember_form_text', 'payment_form_header_text', 'payment_form_footer_text', 'payment_success_text', 'offline_payment_text', 'new_body_text', 'contact_new_body_text', 'updated_body_text', 'extended_body_text', 'paid_body_text', 'contact_paid_body_text', 'reminder_body_text', 'stop_body_text', 'contact_stop_body_text', 'contact_deleted_body_text', 'contact_ipn_body_text', 'member_added_text' ];
    foreach ( $template_texts as $template_text ) {
        if ( ! isset( $props[ $template_text ] ) ) {
            $props[ $template_text ] = '';
        }
    }
    return $props;
}

// reminder days: 0 used to mean "no reminder", now '' means "no reminder" and 0 is a valid reminder day
function eme_migrate_membership_reminder_days_options() {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;

    // only fetch memberships storing a 0 (int or string) for reminder_days
    $like_conditions = [
        $wpdb->prepare( 'properties LIKE %s', '%' . $wpdb->esc_like( '"reminder_days":0' ) . '%' ),
        $wpdb->prepare( 'properties LIKE %s', '%' . $wpdb->esc_like( '"reminder_days":"0"' ) . '%' ),
        // legacy php serialized format
        $wpdb->prepare( 'properties LIKE %s', '%' . $wpdb->esc_like( '"reminder_days";i:0;' ) . '%' ),
        $wpdb->prepare( 'properties LIKE %s', '%' . $wpdb->esc_like( '"reminder_days";s:1:"0";' ) . '%' ),
    ];
    $sql = "SELECT membership_id FROM $table WHERE " . implode( ' OR ', $like_conditions );
    $ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared

    foreach ( $ids as $id ) {
        $membership = eme_get_membership( $id );
        if ( empty( $membership ) ) {
            continue;
        }
        $val = $membership['properties']['reminder_days'] ?? null;
        if ( $val === 0 || $val === '0' ) {
            $membership['properties']['reminder_days'] = '';
            // only update the properties column, so modif_date stays untouched
            $wpdb->update( $table, [ 'properties' => eme_json_encode_safe( $membership['properties'] ) ], [ 'membership_id' => intval( $id ) ] );
            wp_cache_delete( "eme_membership $id" );
        }
    }
}

function eme_db_insert_membership( $membership ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    if ( ! eme_is_serialized( $membership['properties'] ) ) {
        $membership['properties'] = eme_json_encode_safe( $membership['properties'] );
    }
    $membership['modif_date'] = current_time( 'mysql', false );
    if ( ! $wpdb->insert( $table, $membership ) ) {
        return false;
    } else {
        return $wpdb->insert_id;
    }
}

function eme_member_maybe_create_wp_user( $member_id ) {
    $member = eme_get_member( $member_id );
    if ( empty( $member ) || ! eme_is_active_member( $member ) ) {
        return;
    }
    $membership = eme_get_membership( $member['membership_id'] );
    if ( empty( $membership['properties']['create_wp_user'] ) ) {
        return;
    }
    $person = eme_get_person( $member['person_id'] );
    if ( ! empty( $person ) && empty( $person['wp_id'] ) && ! email_exists( $person['email'] ) ) {
        eme_create_wp_user( $person );
    }
}

function eme_db_insert_member( $line, $membership, $member_id = 0 ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    $tmp_member = eme_new_member();
    // we only want the columns that interest us
    // we need to do this since this function is also called for csv import
    $keys   = array_intersect_key( $line, $tmp_member );
    $member = array_merge( $tmp_member, $keys );
    if ( $membership['duration_period'] == 'forever' ) {
        $member['end_date'] = '0000-00-00';
    }

    if ( has_filter( 'eme_insert_member_filter' ) ) {
        $member = apply_filters( 'eme_insert_member_filter', $member );
    }

    $member['creation_date'] = current_time( 'mysql', false );
    $member['modif_date']    = $member['creation_date'];
    $member['membership_id'] = $membership['membership_id'];

    // eme_json_encode_safe if needed
    $member['dcodes_entered'] = eme_json_encode_safe( $member['dcodes_entered'] );
    $member['dcodes_used']    = eme_json_encode_safe( $member['dcodes_used'] );
    $member['properties']     = eme_json_encode_safe( $member['properties'] );

    // add the memberid if wanted
    if ( ! empty( $member_id ) ) {
        $member['member_id'] = intval( $member_id );
    }

    if ( $wpdb->insert( $table, $member ) === false ) {
        return false;
    } else {
        if ( empty( $member_id ) ) {
            $member_id           = $wpdb->insert_id;
            $member['member_id'] = $member_id;
        }
        eme_update_person_lastseen( $member['person_id'] );
        eme_store_member_answers( member: $member, original_post_memberdata: $line );
        eme_member_maybe_create_wp_user( $member_id );
        return $member_id;
    }
}

function eme_db_update_member( $member_id, $line, $membership, $update_answers = 1 ) {
    global $wpdb;
    $table              = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $where              = [];
    $where['member_id'] = intval( $member_id );

    $tmp_member = eme_get_member( $member_id );
    // we only want the columns that interest us
    // we need to do this since this function is also called for csv import
    $keys   = array_intersect_key( $line, $tmp_member );
    $member = array_merge( $tmp_member, $keys );

    // make sure to have a good end_date for forever-memberships
    if ( $membership['duration_period'] == 'forever' ) {
        $member['end_date'] = '0000-00-00';
    }

    // if not a family membership, make sure this member is not related
    if ( empty( $membership['properties']['family_membership'] ) ) {
        $member['related_member_id'] = 0;
    }

    $member['modif_date'] = current_time( 'mysql', false );
    // make sure we always have the correct membership id
    $member['membership_id'] = $membership['membership_id'];

    // eme_json_encode_safe if needed
    $member['dcodes_entered'] = eme_json_encode_safe( $member['dcodes_entered'] );
    $member['dcodes_used']    = eme_json_encode_safe( $member['dcodes_used'] );
    $member['properties']     = eme_json_encode_safe( $member['properties'] );

    if ( ! empty( $member ) && $wpdb->update( $table, $member, $where ) === false ) {
        return false;
    } else {
        eme_member_recalculate_status( $member_id );
        // now get the updated member before doing other actions
        $member = eme_get_member( $member_id );
        eme_member_maybe_create_wp_user( $member_id );
        // in case we edit a head of family, $update_answers is 0 for the family members (in the function eme_add_update_member), otherwise those will get the same answers as the head, which is not the intention
        if ( $update_answers ) {
            eme_store_member_answers( member: $member, original_post_memberdata: $line );
        }
        // only for accounts that are not family members, we calc discount
        if ( $member['related_member_id'] == 0 ) {
            eme_check_member_discount( $member );
        }
        return $member_id;
    }
}

function eme_db_update_membership( $membership_id, $line ) {
    global $wpdb;
    $table                  = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $where                  = [];
    $where['membership_id'] = intval( $membership_id );

    $line['modif_date']     = current_time( 'mysql', false );
    $membership = eme_get_membership( $membership_id );
    wp_cache_delete( "eme_membership $membership_id" );
    unset( $membership['membership_id'] );
    // we only want the columns that interest us
    // we need to do this since this function is also called for csv import
    $keys     = array_intersect_key( $line, $membership );
    $new_line = array_merge( $membership, $keys );

    if ( ! eme_is_serialized( $new_line['properties'] ) ) {
        $new_line['properties'] = eme_json_encode_safe( $new_line['properties'] );
    }

    if ( ! empty( $new_line ) && $wpdb->update( $table, $new_line, $where ) === false ) {
        return false;
    } else {
        return $membership_id;
    }
}

function eme_update_member_lastseen( $member_id ) {
    global $wpdb;
    $table              = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $where              = [];
    $where['member_id'] = intval( $member_id );

    $fields              = [];
    $fields['last_seen'] = current_time( 'mysql', false );
    $wpdb->update( $table, $fields, $where );
}

function eme_update_member_usage_count( $member ) {
    $membership = eme_get_membership( $member['membership_id'] );
    if ( $membership['properties']['max_usage_count'] == 0 ) {
        // in case the usage count was > 0, set it to 0
        if ( $member['properties']['usage_count'] > 0 ) {
            $member['properties']['usage_count'] = 0;
            eme_db_update_member( $member['member_id'], $member, $membership );
        }
    } else {
        $member['properties']['usage_count'] ++;
        eme_db_update_member( $member['member_id'], $member, $membership );
        eme_member_recalculate_status ( $member['member_id'] );
    }
}

function eme_get_members( $member_ids, $extra_search = '', $offset = 0, $pagesize = 0, $order = '' ) {
    global $wpdb;
    eme_clear_orderby_error();
    $people_table      = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $answers_table     = EME_DB_PREFIX . EME_ANSWERS_TBNAME;

    // we can provide our own order statements
    $order                  = preg_replace( '/,$|ORDER BY /i', '', (string) $order );
    // allow ASC/DESC to be given in any case
    if ( strcasecmp( $order, 'ASC' ) === 0 || strcasecmp( $order, 'DESC' ) === 0 ) {
        $order = strtoupper( $order );
    }
    $orderby                = '';
    $order_on_custom_fields = 0;
    $used_custom_order      = false;
    if ( $order == 'ASC' || $order == 'DESC' ) {
        // order as the full name dictates, like eme_get_persons() does
        $orderby = eme_get_name_orderby( $order, 'member_id' );
    } elseif ( ! eme_is_empty_string( $order ) ) {
        if ( eme_sanitize_sql_orderby( $order ) ) {
            $used_custom_order      = true;
            $orderby                = 'ORDER BY ' . $order;
            $order_on_custom_fields = (bool) preg_match( '/FIELD_\d+/', $order );
        } else {
            $orderby = eme_get_name_orderby( 'ASC', 'member_id' );
        }
    }

    // if ordering on a custom field is requested, load in that custom field too
    $sql_join = '';
    if ( $order_on_custom_fields ) {
        $formfields_searchable = eme_get_searchable_formfields( 'members', 1 );
        $group_concat_sql      = '';
        foreach ( $formfields_searchable as $formfield ) {
            $field_id          = intval( $formfield['field_id'] );
            $group_concat_sql .= "GROUP_CONCAT(CASE WHEN field_id = $field_id THEN answer END) AS 'FIELD_$field_id',"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $field_id is intval-sanitized database value
        }
        if ( ! empty( $group_concat_sql ) ) {
            $sql_join = "
               LEFT JOIN (SELECT $group_concat_sql related_id FROM $answers_table
                 WHERE related_id>0 AND type='member'
                 GROUP BY related_id
                ) ans
               ON members.member_id=ans.related_id";
        }
    }

    $member_ids_int = [];
    $have_ids = ! empty( $member_ids ) && eme_is_integer_array( $member_ids );
    if ( $have_ids ) {
        $member_ids_int = array_map( 'intval', $member_ids );
        $placeholders   = implode( ',', array_fill( 0, count( $member_ids_int ), '%d' ) );
        $sql     = $wpdb->prepare( "SELECT members.*, people.lastname, people.firstname, people.email, memberships.name AS membership_name
            FROM $members_table AS members
            LEFT JOIN $memberships_table AS memberships ON members.membership_id=memberships.membership_id
            LEFT JOIN $people_table AS people ON members.person_id=people.person_id
            $sql_join
            WHERE members.member_id IN ($placeholders)", ...$member_ids_int ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( ! empty( $extra_search ) ) {
            $sql .= " AND $extra_search";
        }
    } else {
        $sql = "SELECT members.*, people.lastname, people.firstname, people.email, memberships.name AS membership_name
            FROM $members_table AS members
            LEFT JOIN $memberships_table AS memberships ON members.membership_id=memberships.membership_id
            LEFT JOIN $people_table AS people ON members.person_id=people.person_id
            $sql_join
";
        if ( ! empty( $extra_search ) ) {
            $sql .= " WHERE $extra_search";
        }
    }
    // no ordering requested: keep the order of the ids we received
    if ( empty( $orderby ) && $have_ids ) {
        $orderby = 'ORDER BY FIELD(members.member_id,' . implode( ',', $member_ids_int ) . ')';
    }
    if ( ! empty( $orderby ) ) {
        $sql .= " $orderby";
    }
    if ( $pagesize > 0 ) {
        $limit  = intval( $pagesize );
        $offset = max( 0, intval( $offset ) );
        $sql   .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $limit, $offset );
    }
    $members = $wpdb->get_results( $sql, ARRAY_A ) ?? []; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
    if ( $used_custom_order && ! empty( $wpdb->last_error ) ) {
        error_log( 'EME: SQL error in ' . __FUNCTION__ . ' with custom order parameters' );
        eme_mark_orderby_error();
    }
    foreach ( $members as $key => $member ) {
        $members[ $key ] = eme_get_extra_member_data( $member );
    }
    return $members;
}

function eme_get_memberships( $exclude_id = 0 ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $sql   = "SELECT * FROM $table WHERE status=1";
    if ( ! empty( $exclude_id ) ) {
        $sql .= ' AND membership_id <> ' . intval( $exclude_id );
    }
    $memberships = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    foreach ( $memberships as $key => $membership ) {
        $membership['properties'] = eme_init_membership_props( eme_json_decode_safe( $membership['properties'] ) );
        $memberships[ $key ]      = $membership;
    }
    return $memberships;
}

function eme_get_membership( $id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    if ( empty( $id ) ) {
        return false;
    }
    if ( ! is_numeric( $id ) ) {
        $prepared_sql = $wpdb->prepare( "SELECT * FROM $table WHERE name=%s", $id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    } else {
        $prepared_sql = $wpdb->prepare( "SELECT * FROM $table WHERE membership_id=%d", $id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    $membership = wp_cache_get( "eme_membership $id" );
    if ( $membership === false ) {
        $membership = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        if ( $membership ) {
            $membership['properties'] = eme_init_membership_props( eme_json_decode_safe( $membership['properties'] ) );
            wp_cache_set( "eme_membership $id", $membership, '', 15 );
        }
    }

    if ( $membership ) {
        return $membership;
    } else {
        return false;
    }
}

function eme_member_stats_current_period() {
    $eme_date_obj = new emeExpressiveDate( 'now', EME_TIMEZONE );
    return $eme_date_obj->format( 'Y-m' );
}

// the months (YYYY-MM) we can still calculate from the members table, current month included
function eme_member_stats_periods() {
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $eme_date_obj = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $remove_expired_days = get_option( 'eme_gdpr_remove_expired_member_days' );
    if ( ! empty( $remove_expired_days ) ) {
        $eme_date_obj->minusDays( $remove_expired_days )->startOfMonth()->addOneMonth();
        $difference = $eme_date_obj->getDifferenceInMonths($eme_date_obj_now);
    } else {
        $eme_date_obj->startOfMonth()->modifyMonths(-12);
        $difference = 12;
    }
    $periods = [];
    for ( $counter = 0; $counter <= $difference; $counter++ ) {
        $periods[] = $eme_date_obj->format( 'Y-m' );
        $eme_date_obj->startOfMonth()->modifyMonths(+1);
    }
    return $periods;
}

// the figures of one month, per membership
function eme_member_stats_calc_period( $period ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $limit_start = "$period-01";
    $limit_end   = date( 'Y-m-t', strtotime( $limit_start ) );
    $queries = [
        // sql for new members
        'new_nbr'     => [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE COALESCE(NULLIF(DATE(payment_date), '0000-00-00'), start_date)>=%s AND COALESCE(NULLIF(DATE(payment_date), '0000-00-00'), start_date) <= %s AND renewal_count=0 AND status<>0 GROUP BY membership_id", [ $limit_start, $limit_end ] ],
        // sql for expired members: the current term ended in this month (a member in the grace period is already out of the total, so count it too),
        // or the previous term ended in this month and the member only came back after the month was over
        // (so a late renewal doesn't change the figures of a month that is already closed)
        'expired_nbr' => [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE status<>0 AND ( (end_date>=%s AND end_date <= %s AND status IN (%d,%d)) OR (previous_end>=%s AND previous_end <= %s AND start_date>%s) ) GROUP BY membership_id", [ $limit_start, $limit_end, EME_MEMBER_STATUS_GRACE, EME_MEMBER_STATUS_EXPIRED, $limit_start, $limit_end, $limit_end ] ],
        // sql for renewed members
        'renewed_nbr' => [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE DATE(payment_date)>=%s AND DATE(payment_date) <= %s AND renewal_count>0 GROUP BY membership_id", [ $limit_start, $limit_end ] ],
        // sql for reactivated members: a new term starts in this month, but the previous term ended in an earlier month
        // (so they were counted as expired back then and are not in the total of the previous month)
        'reactivated_nbr' => [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE start_date>=%s AND start_date <= %s AND previous_end<>'0000-00-00' AND previous_end<%s AND status<>0 GROUP BY membership_id", [ $limit_start, $limit_end, $limit_start ] ],
    ];
    if ( $period == eme_member_stats_current_period() ) {
        // for current month: just count active members
        $queries['total_nbr'] = [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE status=1 GROUP BY membership_id", [] ];
    } else {
        // for previous months: take members whose current term (or else their previous term) covers the last day of the month
        // Always ignore pending (a member could've signed up months ago and still not paid)
        $queries['total_nbr'] = [ "SELECT membership_id,COUNT(*) AS nbr FROM $table WHERE ( (start_date<=%s AND (end_date > %s OR end_date = '0000-00-00') ) OR (previous_start<=%s AND previous_end>%s)) AND status<>0 GROUP BY membership_id", [ $limit_end, $limit_end, $limit_end, $limit_end ] ];
    }
    $stats = [];
    foreach ( $queries as $key => $query ) {
        $sql = $query[1] ? $wpdb->prepare( $query[0], $query[1] ) : $query[0]; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $id = intval( $row['membership_id'] );
            $stats[ $id ] ??= [ 'new_nbr' => 0, 'expired_nbr' => 0, 'renewed_nbr' => 0, 'reactivated_nbr' => 0, 'total_nbr' => 0 ];
            $stats[ $id ][ $key ] = intval( $row['nbr'] );
        }
    }
    return $stats;
}

function eme_member_stats_store_period( $period ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBER_STATS_TBNAME;
    foreach ( eme_member_stats_calc_period( $period ) as $membership_id => $val ) {
        $wpdb->replace( $table, [ 'membership_id' => $membership_id, 'period' => $period ] + $val );
    }
}

// for CRON: refresh the current month, and write the final figures of a month once it is over
// (done after the status recalculation, so members that expired on the last days are included)
function eme_member_stats_update() {
    if ( ! get_option( 'eme_members_enabled' ) ) {
        return;
    }
    $current = eme_member_stats_current_period();
    $last    = get_option( 'eme_member_stats_period' );
    if ( $last && $last != $current ) {
        eme_member_stats_store_period( $last );
    }
    update_option( 'eme_member_stats_period', $current );
    eme_member_stats_store_period( $current );
}

// on upgrade: store what we can still calculate now
function eme_member_stats_baseline() {
    if ( ! get_option( 'eme_members_enabled' ) ) {
        return;
    }
    foreach ( eme_member_stats_periods() as $period ) {
        eme_member_stats_store_period( $period );
    }
    update_option( 'eme_member_stats_period', eme_member_stats_current_period() );
}

function eme_get_membership_stats( $ids = '' ) {
    global $wpdb;
    $table   = EME_DB_PREFIX . EME_MEMBER_STATS_TBNAME;
    $current = eme_member_stats_current_period();

    // no ids means all memberships (the stats of a removed membership are removed with it)
    $ids_arr = [];
    $where   = $wpdb->prepare( 'period<>%s', $current );
    if ( $ids !== '' ) {
        if ( ! eme_is_list_of_int( $ids ) ) {
            return false;
        }
        $ids_arr = array_map( 'intval', explode( ',', $ids ) );
        $where  .= ' AND membership_id IN (' . implode( ',', $ids_arr ) . ')';
    }

    // the stored months, the current month is always calculated live
    $rows = $wpdb->get_results( "SELECT period,SUM(new_nbr) AS new_nbr,SUM(expired_nbr) AS expired_nbr,SUM(renewed_nbr) AS renewed_nbr,SUM(reactivated_nbr) AS reactivated_nbr,SUM(total_nbr) AS total_nbr FROM $table WHERE $where GROUP BY period ORDER BY period", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- $where is prepared, the ids are integers
    $now  = [ 'period' => $current, 'new_nbr' => 0, 'expired_nbr' => 0, 'renewed_nbr' => 0, 'reactivated_nbr' => 0, 'total_nbr' => 0 ];
    foreach ( eme_member_stats_calc_period( $current ) as $membership_id => $val ) {
        if ( ! $ids_arr || in_array( $membership_id, $ids_arr, true ) ) {
            foreach ( $val as $key => $nbr ) {
                $now[ $key ] += $nbr;
            }
        }
    }
    $rows[] = $now;

    $res = '<table class="eme_admin_table">';
    $res .= "<tr><td>".__('Period','events-made-easy')."</td><td>".__('New','events-made-easy')."</td><td>".__('Expired','events-made-easy')."</td><td>".__('Renewed','events-made-easy')."</td><td>".__('Reactivated','events-made-easy')."</td><td>".__('Total','events-made-easy')."</td></tr>";
    foreach ( $rows as $row ) {
        $res .= "<tr><td>{$row['period']}</td><td>{$row['new_nbr']}</td><td>{$row['expired_nbr']}</td><td>{$row['renewed_nbr']}</td><td>{$row['reactivated_nbr']}</td><td>{$row['total_nbr']}</td></tr>";
    }
    $res .= '</table>';
    return $res;
}

function eme_membership_types() {
    $type_array = [
        'fixed'   => __( 'Fixed startdate', 'events-made-easy' ),
        'rolling' => __( 'Rolling period', 'events-made-easy' ),
    ];
    return $type_array;
}

function eme_membership_status() {
    $status_array = [
        0   => __( 'Inactive', 'events-made-easy' ),
        1 => __( 'Active', 'events-made-easy' ),
    ];
    return $status_array;
}

function eme_membership_durations() {
    $duration_array = [
        ''        => '',
        'days'    => __( 'Days', 'events-made-easy' ),
        'weeks'   => __( 'Weeks', 'events-made-easy' ),
        'months'  => __( 'Months', 'events-made-easy' ),
        'years'   => __( 'Years', 'events-made-easy' ),
        'forever' => __( 'Forever', 'events-made-easy' ),
    ];
    return $duration_array;
}

function eme_get_member( $id ) {
    global $wpdb;
    $table  = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT * FROM $table WHERE member_id=%d", $id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $member = eme_get_extra_member_data( $member );
    return $member;
}

function eme_get_active_member_by_personid_membershipid( $person_id, $membership_id ) {
    global $wpdb;
    $table         = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT * FROM $table WHERE person_id=%d AND membership_id=%d AND status IN (%d,%d) LIMIT 1", $person_id, $membership_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member        = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $member        = eme_get_extra_member_data( $member );
    return $member;
}

function eme_get_member_by_wpid_membershipid( $wp_id, $membership_id, $status = EME_MEMBER_STATUS_ACTIVE.','.EME_MEMBER_STATUS_GRACE ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $people_table = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    if (empty($wp_id)) {
        return '';
    }
    if ( $status == 'all' ) {
        $cond_status = '';
    } else {
        $status_arr = array_map( 'intval', explode( ',', $status ) );
        if ( count( $status_arr ) > 1 ) {
            $status_ph   = implode( ',', array_fill( 0, count( $status_arr ), '%d' ) );
            $cond_status = $wpdb->prepare( "AND members.status IN ($status_ph)", ...$status_arr ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        } else {
            $cond_status = $wpdb->prepare( "AND members.status = %d", $status_arr[0] );
        }
    }
    $prepared_sql = $wpdb->prepare( "SELECT members.* FROM $members_table AS members, $people_table AS people WHERE members.membership_id=%d $cond_status AND members.person_id=people.person_id AND people.wp_id=%d LIMIT 1", $membership_id, $wp_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $member = eme_get_extra_member_data( $member );

    return $member;
}

function eme_get_activemembership_names_by_personid( $person_id ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $prepared_sql      = $wpdb->prepare( "SELECT DISTINCT memberships.name FROM $memberships_table AS memberships,$members_table AS members WHERE memberships.membership_id=members.membership_id AND members.person_id = %d AND members.status IN (%d,%d)", $person_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $res = $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    if ( ! empty( $res ) ) {
        $memberships_list = join( ', ', $res );
    } else {
        $memberships_list = '';
    }
    $memberships_list = apply_filters( 'eme_general', $memberships_list );
    return $memberships_list;
}

function eme_get_linked_activemembership_names_by_personid( $person_id ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $prepared_sql      = $wpdb->prepare( "SELECT DISTINCT memberships.name, members.member_id FROM $memberships_table AS memberships,$members_table AS members WHERE memberships.membership_id=members.membership_id AND members.person_id = %d AND members.status IN (%d,%d)", $person_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $rows = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $memberships_list = '';
    foreach ($rows as $item) {
        $memberships_list .= "<a href='" . esc_url( admin_url( 'admin.php?page=eme-members&eme_admin_action=edit_member&member_id=' . $item['member_id'] ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( $item['name'] ) . '</a><br>';
    }
    return $memberships_list;
}

function eme_get_active_membershipids_by_wpid( $wp_id ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $people_table  = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT DISTINCT members.membership_id FROM $members_table AS members, $people_table AS people WHERE members.status IN (%d,%d) AND members.person_id=people.person_id AND people.wp_id=%d", EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE, $wp_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_active_membershipids_by_personid( $person_id ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $prepared_sql      = $wpdb->prepare( "SELECT DISTINCT memberships.membership_id FROM $memberships_table AS memberships,$members_table AS members WHERE memberships.membership_id=members.membership_id AND members.person_id = %d AND members.status IN (%d,%d)", $person_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_memberids_by_wpid( $wp_id ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $people_table = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT DISTINCT members.member_id FROM $members_table AS members, $people_table AS people WHERE members.person_id=people.person_id AND people.wp_id=%d", $wp_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_membership_memberids( $membership_id ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT member_id from $members_table WHERE membership_id = %d", $membership_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_member_by_paymentid( $id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT * FROM $table WHERE payment_id=%d AND related_member_id=0", $id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $member = eme_get_extra_member_data( $member );
    return $member;
}

function eme_get_member_by_personid_membershipid( $person_id, $membership_id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT * FROM $table WHERE person_id=%d AND membership_id=%d", $person_id, $membership_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member = $wpdb->get_row( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $member = eme_get_extra_member_data( $member );

    return $member;
}

function eme_get_extra_member_data( $member ) {
    if ( ! empty( $member ) ) {
        if ( eme_is_serialized( $member['dcodes_used'] ) ) {
            $member['dcodes_used'] = eme_json_decode_safe( $member['dcodes_used'] );
        } else {
            $member['dcodes_used'] = [];
        }
        if ( eme_is_serialized( $member['dcodes_entered'] ) ) {
            $member['dcodes_entered'] = eme_json_decode_safe( $member['dcodes_entered'] );
        } else {
            $member['dcodes_entered'] = [];
        }
        $member['properties'] = eme_init_member_props( eme_json_decode_safe( $member['properties'] ) );
    }
    return $member;
}

function eme_delete_member( $member_id, $send_mail=0 ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    if ( ! empty( $member_id ) ) {
        $member = eme_get_member($member_id);
        if (empty($member))
            return;
        // we send the mail first, so we still have all the member answers that can then be used in the mail
        if ($send_mail) {
            eme_email_member_action( $member, 'deleteMember' );
        }
        if ( has_action( 'eme_delete_member_action' ) ) {
            do_action( 'eme_delete_member_action', $member );
        }
        // do the related member ids before deletion the head of the family
        $related_member_ids = eme_get_family_member_ids( $member_id );
        if ( ! empty( $related_member_ids ) ) {
            foreach ( $related_member_ids as $related_member_id ) {
                eme_delete_member( $related_member_id, $send_mail );
            }
        }

        // first we delete the answers
        eme_delete_member_answers( $member_id );
        // then we delete the member itself
        $wpdb->delete(
            $members_table,
            [ 'member_id' => $member_id ],
            [ '%d' ]
        );
        // also delete any uploaded files
        eme_delete_uploaded_files( $member_id, 'members' );
        // remove the linked payment too, but only for the head of the family, not related members
        // this is just for a bit of efficiency
        if ( ! empty($member['payment_id'] ) && empty( $member['related_member_id'] ) ) {
            $member_ids = eme_get_payment_member_ids( $member['payment_id'] );
            if ( empty( $member_ids ) ) {
                eme_delete_payment( $member['payment_id'] );
            }
        }
    }
}

function eme_delete_membership( $membership_id ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $answers_table     = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    // first get all existing memberids, so we can delete the uploaded files
    $member_ids = eme_get_membership_memberids( $membership_id );
    foreach ( $member_ids as $member_id ) {
        eme_delete_uploaded_files( $member_id, 'members' );
    }
    $prepared_sql = $wpdb->prepare( "DELETE FROM $answers_table WHERE type='member' AND related_id IN (SELECT member_id from $members_table WHERE membership_id = %d)", $membership_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $wpdb->delete( $members_table, [ 'membership_id' => $membership_id ], [ '%d' ]);
    $wpdb->delete( $answers_table, [ 'related_id' => $membership_id, 'type' => 'membership' ], [ '%d', '%s' ]);
    $wpdb->delete( $memberships_table, [ 'membership_id' => $membership_id ], [ '%d' ]);
    $wpdb->delete( EME_DB_PREFIX . EME_MEMBER_STATS_TBNAME, [ 'membership_id' => $membership_id ], [ '%d' ]);
    eme_delete_membership_attendances( $membership_id );
    eme_delete_membership_answers( $membership_id );
    eme_delete_uploaded_files( $membership_id, 'memberships' );
    wp_cache_delete( "eme_membership $membership_id" );
}

// the next function returns the price for a specific member
function eme_get_total_member_price( $member, $ignore_extras = 0 ) {
    $membership = eme_get_membership( $member['membership_id'] );
    $price      = $membership['properties']['price'];

    if ( ! $ignore_extras ) {
        if ( ! empty( $member['extra_charge'] ) ) {
            $price += $member['extra_charge'];
        }
        if ( ! empty( $member['discount'] ) ) {
            $price -= $member['discount'];
        }
    }
    // we add the extra cost for new members
    if ( $member['status'] == EME_MEMBER_STATUS_PENDING && ! empty( $membership['properties']['extra_charge'] ) ) {
        $price += $membership['properties']['extra_charge'];
    }

    if ( $price < 0 ) {
        $price = 0;
    }
    return $price;
}

function eme_members_page() {
    $message        = '';
    $current_userid = get_current_user_id();

    if ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'do_addmember' ) {
        if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
            $res = eme_add_update_member();
            if ( $res[2] ) {
                $message = eme_message_ok_div( $res[0], 1 );
            } else {
                $message = eme_message_error_div( $res[0], 1 );
            }
        } else {
            $message = eme_message_error_div(__( 'You have no right to manage members!', 'events-made-easy' ), 1);
        }
    } elseif ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'do_editmember' ) {
        $member_id = intval( $_POST['member_id'] );
        $send_mail = intval( $_POST['send_mail'] ?? 0 );
        $member    = eme_get_member( $member_id );
        $wp_id     = eme_get_wpid_by_personid( $member['person_id'] );
        if ( $member && ( current_user_can( get_option( 'eme_cap_edit_members' ) ) || ( current_user_can( get_option( 'eme_cap_author_member' ) ) && $wp_id == $current_userid ) ) ) {
            check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
            $res = eme_add_update_member( $member_id, $send_mail );
            if ( $res[2] ) {
                $message = eme_message_ok_div( $res[0], 1 );
            } else {
                $message = eme_message_error_div( $res[0], 1 );
            }
        } else {
            $message = eme_message_error_div(__( 'You have no right to edit this member!', 'events-made-easy' ), 1);
        }
    } elseif ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'add_member' ) {
        if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
            $member = eme_new_member();
            eme_member_edit_layout( $member );
            return;
        } else {
            $message = eme_message_error_div(__( 'You have no right to manage members!', 'events-made-easy' ), 1);
        }
    } elseif ( isset( $_GET['eme_admin_action'] ) && $_GET['eme_admin_action'] == 'edit_member' && isset( $_GET['member_id'] ) ) {
        $member_id = intval( $_GET['member_id'] );
        $member    = eme_get_member( $member_id );
        $wp_id     = eme_get_wpid_by_personid( $member['person_id'] );
        if ( $member && ( current_user_can( get_option( 'eme_cap_edit_members' ) ) || ( current_user_can( get_option( 'eme_cap_author_member' ) ) && $wp_id == $current_userid ) ) ) {
            if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
                eme_member_edit_layout( $member );
            } else {
                eme_member_edit_layout( $member, 1 );
            }
            return;
        } else {
            $message = eme_message_error_div(__( 'You have no right to manage members!', 'events-made-easy' ), 1);
        }
    }
    eme_manage_members_layout( $message );
}

function eme_memberships_page() {
    $message = '';
    if ( ! current_user_can( get_option( 'eme_cap_edit_members' ) ) && isset( $_REQUEST['eme_admin_action'] ) ) {
        $message = eme_message_error_div(__( 'You have no right to manage memberships!', 'events-made-easy' ), 1);
    } elseif ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'do_addmembership' ) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        [$membership_id, $res_text] = eme_add_update_membership();
        if ( $membership_id ) {
            $message = __( 'Membership added', 'events-made-easy' );
            if ( ! empty( $res_text ) ) {
                $message .= '<br>' . $res_text;
            }
            $message = eme_message_ok_div( $message, 1 );
            if ( get_option( 'eme_stay_on_edit_page' ) || ! empty( $res_text ) ) {
                $membership = eme_get_membership( $membership_id );
                eme_membership_edit_layout( $membership, $message );
                return;
            }
        } else {
            $message = eme_message_error_div(__( 'Problem detected while adding membership', 'events-made-easy' ), 1);
        }
    } elseif ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'do_editmembership' ) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        $membership_id       = intval( $_POST['membership_id'] );
        [$res, $res_text] = eme_add_update_membership( $membership_id );
        if ( $res ) {
            $message = __( 'Membership updated', 'events-made-easy' );
            if ( ! empty( $res_text ) ) {
                $message .= '<br>' . $res_text;
            }
            $message = eme_message_ok_div( $message, 1 );
            if ( get_option( 'eme_stay_on_edit_page' ) || ! empty( $res_text ) ) {
                $membership = eme_get_membership( $membership_id );
                eme_membership_edit_layout( $membership, $message );
                return;
            }
        } else {
            $message    = eme_message_error_div(__( 'Problem detected while updating membership', 'events-made-easy' ), 1);
            $membership = eme_get_membership( $membership_id );
            eme_membership_edit_layout( $membership, $message );
            return;
        }
    } elseif ( isset( $_POST['eme_admin_action'] ) && $_POST['eme_admin_action'] == 'add_membership' ) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        $membership = eme_new_membership();
        eme_membership_edit_layout( $membership );
        return;
    } elseif ( isset( $_GET['eme_admin_action'] ) && $_GET['eme_admin_action'] == 'edit_membership' ) {
        $membership_id = intval( $_GET['membership_id'] );
        $membership    = eme_get_membership( $membership_id );
        if ( $membership ) {
            eme_membership_edit_layout( $membership );
            return;
        }
    }
    eme_manage_memberships_layout( $message );
}

function eme_add_update_member( $member_id = 0, $send_mail = 1 ) {
    $member        = [];
    $payment_id    = 0;
    $membership_id = 0;
    $transfer      = 0;
    $ok            = 0;
    if ( ! empty( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
    } else {
        $res = [
            0 => __( 'No valid membership selected!', 'events-made-easy' ),
            1 => 0,
            2 => $ok
        ];
        return $res;
    }
    if ( ! empty( $_POST['transferto_membershipid'] ) ) {
        $orig_membership_id = $membership_id;
        $membership_id      = intval( $_POST['transferto_membershipid'] );
        // move all data from the original membership in $_POST to the new membership id too, so other membership code (like eme_store_member_answers) can work as expected with the new membership id
        foreach ( array_keys($_POST) as $key ) {
            $key = eme_sanitize_request( $key );
            if ( is_array( $_POST[ $key ] ) && isset( $_POST[ $key ][ $orig_membership_id ] ) ) {
                $_POST[ $key ][ $membership_id ] = eme_sanitize_request( $_POST[ $key ][ $orig_membership_id ] );
            }
        }
        $transfer = 1;
    }

    $eme_is_admin_request = eme_is_admin_request();
    if ( $eme_is_admin_request) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );

        if ( isset( $_POST['status'] ) ) {
            $member['status'] = intval( $_POST['status'] );
        }
        if ( ! empty( $_POST['transferto_personid'] ) ) {
            $member['person_id'] = intval( $_POST['transferto_personid'] );
        }
        if ( isset( $_POST['status_automatic'] ) ) {
            $member['status_automatic'] = intval( $_POST['status_automatic'] );
        }
        $post_start_date = sanitize_text_field( wp_unslash( $_POST['start_date'] ) );
        $post_end_date = sanitize_text_field( wp_unslash( $_POST['end_date'] ?? '' ) );
        if ( eme_is_date( $post_start_date ) ) {
            $member['start_date'] = $post_start_date;
        }
        if ($_POST['status'] != EME_MEMBER_STATUS_EXPIRED) {
            if ( $transfer && ! eme_is_date( $post_start_date ) && eme_is_empty_date( $post_end_date ) ) {
                $membership         = eme_get_membership( $membership_id );
                $member['end_date'] = eme_get_next_end_date( $membership, $post_start_date );
            } elseif ( eme_is_date( $post_end_date ) ) {
                $member['end_date'] = $post_end_date;
            } elseif ( eme_is_date( $post_start_date ) ) {
                $membership         = eme_get_membership( $membership_id );
                $member['end_date'] = eme_get_next_end_date( $membership, $post_start_date );
            }
        } else {
            if ( eme_is_date( $post_start_date ) ) {
                $member['start_date'] = $post_start_date;
            } else {
                $member['start_date'] = '0000-00-00';
            }
            if ( eme_is_date( $post_end_date ) ) {
                $member['end_date'] = $post_end_date;
            } else {
                $member['end_date'] = "0000-00-00";
            }
        }
        if ( isset( $_POST['properties'] ) ) {
            $member['properties'] = eme_kses_request( $_POST['properties'] );
        }
        // usage_count needs to be an int
        if ( isset( $member['properties']['usage_count'] ) ) {
            $member['properties']['usage_count'] = intval( $member['properties']['usage_count'] );
        }

        if ( isset( $_POST['paid'] ) ) {
            $member['paid'] = intval( $_POST['paid'] );
        }
        $post_payment_date = sanitize_text_field( wp_unslash( $_POST['payment_date'] ) );
        if ( eme_is_datetime( $post_payment_date ) ) {
            $member['payment_date'] = $post_payment_date;
        }
        if ( empty( $membership['properties']['family_membership'] ) ) {
            $member['related_member_id'] = 0;
        } elseif ( isset( $_POST['related_member_id'] ) ) {
            // for a family member, we take the info from the head of the family (except the payment id, that needs to be uniquely linked to 1 member)
            $member['related_member_id'] = intval( $_POST['related_member_id'] );
            if ( $member['related_member_id'] > 0 ) {
                // make sure we don't link to ourselves
                if ( $member_id && $member['related_member_id'] == $member_id ) {
                    $res = [
                        0 => __( 'Linking to yourself is not allowed.', 'events-made-easy' ),
                        1 => 0,
                        2 => 0
                    ];
                    return $res;
                }
                $related_member = eme_get_member( $member['related_member_id'] );
                // if the related member is also already related to someone else: stop here
                if ( ! empty( $related_member['related_member_id'] ) ) {
                    $res = [
                        0 => __( "The related family member you're trying to set already belongs to another family account, so this is not allowed.", 'events-made-easy' ),
                        1 => 0,
                        2 => 0
                    ];
                    return $res;
                }
                $membership_id        = $related_member['membership_id'];
                $member['start_date'] = $related_member['start_date'];
                $member['end_date']   = $related_member['end_date'];
                if ( eme_is_empty_date( $member['payment_date'] ) ) {
                    $member['payment_date'] = $related_member['payment_date'];
                }
                $member['paid']             = $related_member['paid'];
                $member['status']           = $related_member['status'];
                $member['status_automatic'] = $related_member['status_automatic'];
            }
        }
    } else {
        // when coming from the frontend, also check the frontend nonce
        if ( ! isset( $_POST['eme_frontend_nonce'] ) ||
            ( isset( $_POST['eme_frontend_nonce'] ) && ! wp_verify_nonce( eme_sanitize_request($_POST['eme_frontend_nonce']), 'eme_frontend' ) ) ) {
            $res = [
                0 => __( "Form tampering detected. If you believe you've received this message in error please contact the site owner.", "events-made-easy" ),
                1 => 0,
                2 => $ok
            ];
            return $res;
        }
    }
    // even though we got the membership in the previous if-structure, the membership id could've been changed if the person was designated as being a family member
    // so we get the membership here again, to be sure we have the correct one
    $membership = eme_get_membership( $membership_id );
    if ( $member_id ) {
        // existing member, all person info remains unchanged
        $res = eme_db_update_member( $member_id, $member, $membership );
        if ( $res ) {
            $ok              = 1;
            $member          = eme_get_member( $member_id );
            $upload_failures = eme_upload_files( $member_id, 'members' );
            // upload failures: in the backend, just show them, in the frontend: only show them and delete the member again
            if ( ! empty( $upload_failures ) ) {
                $result  = __( 'Member updated, but there were some problems uploading files', 'events-made-easy' );
                $result .= $upload_failures;
            } else {
                $result = __( 'Member updated', 'events-made-easy' );
                if ( $send_mail ) {
                    eme_email_member_action( $member, 'updateMember' );
                }
            }
            $payment_id = $member['payment_id'];
            // if we're updaing the head of the family, change the family members
            $related_member_ids = eme_get_family_member_ids( $member_id );
            if ( ! empty( $related_member_ids ) ) {
                $fields_to_copy = [ 'start_date', 'end_date', 'paid', 'payment_date', 'status', 'status_automatic', 'reminder', 'reminder_date', 'pg', 'pg_pid' ];
                foreach ( $related_member_ids as $related_member_id ) {
                    $related_member = [];
                    foreach ( $fields_to_copy as $field_to_copy ) {
                        $related_member[ $field_to_copy ] = $member[ $field_to_copy ];
                    }
                    // just to be sure, the next 2 fields only need to be present for the master account, not family members
                    $related_member['payment_id'] = 0;
                    $related_member['unique_nbr'] = '';
                    // for the update of an existing master account, we will not update the answers for family members of course
                    $update_answers = 0;
                    eme_db_update_member( $related_member_id, $related_member, $membership, $update_answers );
                    if ( $send_mail ) {
                        eme_email_member_action( $related_member, 'updateMember' );
                    }
                }
            }
        } else {
            $result = __( 'Problem detected while updating member', 'events-made-easy' );
        }
    } elseif ( ! empty( $_POST['person_id'] ) || ( isset( $_POST['lastname'] ) && isset( $_POST['firstname'] ) && isset( $_POST['email'] ) ) ) {
        if ( isset( $_POST['send_mail'] ) && $_POST['send_mail'] == 1 ) {
            $send_mail = 1;
        } else {
            $send_mail = 0;
        }
        $err       = '';
        $person_id = 0;
        // who is allowed to register somebody else as a member (author members may only manage their
        // own member info, that's covered by the ownership check on the submitted person id below)
        $allow_book_for_others = $eme_is_admin_request || current_user_can( get_option( 'eme_cap_edit_members' ) );
        $submitted_person      = false;
        if ( ! empty( $_POST['person_id'] ) ) {
            $submitted_person = eme_get_person( intval( $_POST['person_id'] ) );
        }
        // the frontend form doesn't know better than the logged in user, so only trust the submitted
        // person id in the backend, for our own person or when we may register somebody else
        if ( $submitted_person && ( $allow_book_for_others ||
            ( is_user_logged_in() && intval( $submitted_person['wp_id'] ) === get_current_user_id() ) ) ) {
            $person_id = $submitted_person['person_id'];
        } elseif ( ! isset( $_POST['lastname'] ) || eme_is_empty_string( $_POST['lastname'] ) ) {
            if ( ! empty( $_POST['person_id'] ) && ! $submitted_person ) {
                $err = __( 'No such person found', 'events-made-easy' );
            } elseif ( ! empty( $_POST['person_id'] ) ) {
                $err = __( 'The name and email address you entered do not match your account.', 'events-made-easy' );
            } else {
                // we need at least lastname
                $err = __( 'Please enter at least the last name for a new member', 'events-made-easy' );
            }
        } elseif ( ! isset( $_POST['email'] ) || ( ! $eme_is_admin_request && ! eme_is_email_frontend( eme_sanitize_email( $_POST['email'] ) ) ) ) {
            // we need an email
            $err = __( 'Please enter a valid email address', 'events-made-easy' );
        } elseif ( $membership['properties']['create_wp_user'] && ! eme_is_email( eme_sanitize_email( $_POST['email'] ) ) ) {
            // we need an email
            $err = __( 'Please enter a valid email address', 'events-made-easy' );
        } else {
            // only the backend can pass a wp id (to link a NEW person to the selected wp user): for the frontend
            // eme_add_update_person_from_form decides (our own wp id for a new person, never for an existing one)
            $wp_id = $eme_is_admin_request ? eme_get_wpid_by_post() : 0;
            $bookerLastName = eme_sanitize_request( $_POST['lastname'] );
            if ( isset( $_POST['firstname'] ) ) {
                $bookerFirstName = eme_sanitize_request( $_POST['firstname'] );
            } else {
                $bookerFirstName = '';
            }
            $bookerEmail = eme_sanitize_email( $_POST['email'] );

            if ( ! $eme_is_admin_request && ! $allow_book_for_others && $membership['properties']['registration_wp_users_only'] &&
                ! eme_person_is_own_or_new_for_user( $bookerLastName, $bookerFirstName, $bookerEmail ) ) {
                // for wp users only memberships, those who may not register somebody else can only use their own person
                $err = __( 'The name and email address you entered do not match your account.', 'events-made-easy' );
            } else {
                $res       = eme_add_update_person_from_form( 0, $bookerLastName, $bookerFirstName, $bookerEmail, $wp_id, $membership['properties']['create_wp_user'], 0, $allow_book_for_others );
                $person_id = $res[0];
                $err       = $res[1];
            }
        }
        if ( ! $person_id ) {
            $result = $err;
        } else {
            // if it is an existing member (pending, active, grace or expired)
            // we include expired so we can also redirect those to the payment info page
            $member_id = eme_is_member( $person_id, $membership_id, 1 );
            if ( $member_id ) {
                $existing_member = eme_get_member( $member_id );
                if ( eme_is_active_member( $existing_member ) ) {
                    // if it is an active member (active, grace)
                    $result = __( 'This person is already a member', 'events-made-easy' );
                } else {
                    // else it is pending
                    $payment_id = $existing_member['payment_id'];
                    // no payment id yet? Then let's create a payment (can be old members, older imports, ...)
                    if ( empty( $payment_id ) ) {
                        $payment_id = eme_create_member_payment( $member_id );
                    }
                    $payment = eme_get_payment( $payment_id );
                    if ( ! empty( $payment ) ) {
                        $payment_url = esc_url( eme_payment_url( $payment ) );
                    } else {
                        $payment_url = '';
                    }
                    if ( empty( $payment_url ) ) {
                        $result = __( 'Payment not possible for this member.', 'events-made-easy' );
                    } elseif ( eme_is_expired_member( $existing_member ) ) {
                        // translators: %s is the payment URL
                        $result = sprintf( __( 'This person is already a member, but the membership has expired. No updates have been done. Please click <a href="%s">here</a> to complete the payment process and reactivate the membership.', 'events-made-easy' ), $payment_url );
                    } else {
                        // translators: %s is the payment URL
                        $result = sprintf( __( 'This person is already a member, but has not paid yet. Please click <a href="%s">here</a> to complete the payment process.', 'events-made-easy' ), $payment_url );
                    }
                }
            } else {
                $new_member              = eme_member_from_form( $membership );
                $new_member['person_id'] = $person_id;
                // now merge the new member info (as it is taken like if from frontend) with the extra info added in the backend (if the member was added via the backend)
                if ( empty( $member ) ) {
                    $member = $new_member;
                } else {
                    $member = array_merge( $new_member, $member );
                }
                $member_id = eme_db_insert_member( $member, $membership );
                if ( $member_id ) {
                    $ok              = 1;
                    $upload_failures = eme_upload_files( $member_id, 'members' );
                    // upload failures: in the backend, just show them, in the frontend: only show them and delete the member again
                    if ( ! empty( $upload_failures ) ) {
                        if ( $eme_is_admin_request ) {
                            $result  = __( 'Member added, but there were some problems uploading files', 'events-made-easy' );
                            $result .= $upload_failures;
                        } else {
                            $result  = __( 'There were some problems uploading files, please try again', 'events-made-easy' );
                            $result .= $upload_failures;
                            eme_delete_member( $member_id );
                        }
                    } else {
                        // make sure to update the discount count and any other discount info if applied
                        if ( ! $eme_is_admin_request && ! empty( $member['discountids'] ) ) {
                            eme_update_member_discounts( $member );
                        }

                        // now for the familymembers, we need to do this before we send out the newMember mail, otherwise the info
                        // concerning related family members (#_FAMILYCOUNT and #_FAMILYMEMBERS) is not correctly replaced
                        $fields_to_copy          = [ 'start_date', 'end_date', 'paid', 'payment_date', 'status', 'status_automatic', 'reminder', 'reminder_date', 'pg', 'pg_pid' ];
                        if ( isset( $_POST['familymember'] ) ) {
                            foreach ( wp_unslash( $_POST['familymember'] ) as $familymember ) {
                                $familymember = eme_sanitize_request($familymember);
                                $familymember_person_id = eme_add_familymember_from_frontend( $person_id, $familymember );
                                $familymember_id = eme_is_member( $familymember_person_id, $membership_id );
                                if ( $familymember_id ) {
                                    $familymember['member_id']         = $familymember_id;
                                    $familymember['related_member_id'] = $member_id;
                                    foreach ( $fields_to_copy as $field_to_copy ) {
                                        $familymember[ $field_to_copy ] = $member[ $field_to_copy ];
                                    }
                                    // just to be sure, the next 2 fields only need to be present for the master account, not family members
                                    $familymember['payment_id'] = 0;
                                    $familymember['unique_nbr'] = '';
                                    eme_db_update_member( $familymember_id, $familymember, $membership );
                                } else {
                                    $familymember['person_id']         = $familymember_person_id;
                                    $familymember['related_member_id'] = $member_id;
                                    foreach ( $fields_to_copy as $field_to_copy ) {
                                        $familymember[ $field_to_copy ] = $member[ $field_to_copy ];
                                    }
                                    eme_db_insert_member( $familymember, $membership );
                                }
                            }
                        }

                        // now handle the rest
                        $payment_id = eme_create_member_payment( $member_id );
                        $member     = eme_get_member( $member_id );
                        // send mail if either from the frontend or from backend if send_mail=1, but not if the member is a familymember
                        if ( ( ! $eme_is_admin_request || $send_mail == 1 ) && ! $member['related_member_id'] ) {
                            $res2 = eme_email_member_action( $member, 'newMember' );
                            if ( $member['paid'] ) {
                                $res2 = eme_email_member_action( $member, 'markPaid' );
                            }
                        } else {
                            $res2 = 1;
                        }
                        if ( ! eme_is_empty_string( $membership['properties']['member_added_text'] ) ) {
                            $added_format = $membership['properties']['member_added_text'];
                        } else {
                            $added_format = eme_get_template_format( $membership['properties']['member_added_tpl'] );
                        }
                        if ( isset( $added_format ) ) {
                            $result = eme_replace_member_placeholders( $added_format, $membership, $member );
                            if ( ! $res2 ) {
                                $result .= __( 'Member added, but there were some problems sending out the mail', 'events-made-easy' );
                            }
                        } elseif ( $res2 ) {
                            $result = __( 'Member added', 'events-made-easy' );
                        } else {
                            $result = __( 'Member added, but there were some problems sending out the mail', 'events-made-easy' );
                        }
                        // now that everything is (or should be) correctly entered in the db, execute possible actions for the new member
                        if ( has_action( 'eme_insert_member_action' ) ) {
                            do_action( 'eme_insert_member_action', $member );
                        }
                    }
                } else {
                    $result = __( 'Problem detected while adding member', 'events-made-easy' );
                }
            }
        }
    } else {
        $result = __( 'Problem detected while adding personal info: at least last name, first name and email need to be present', 'events-made-easy' );
    }
    $res = [
        0 => $result,
        1 => $payment_id,
        2 => $ok
    ];
    return $res;
}

function eme_is_active_member( $member ) {
    if ( $member['status'] == EME_MEMBER_STATUS_ACTIVE || $member['status'] == EME_MEMBER_STATUS_GRACE ) {
        return 1;
    } else {
        return 0;
    }
}

function eme_is_expired_member( $member ) {
    if ( $member['status'] == EME_MEMBER_STATUS_EXPIRED ) {
        return 1;
    } else {
        return 0;
    }
}

function eme_is_active_memberid( $member_id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE member_id=%d AND status IN (%d,%d)", $member_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $res   = $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    if ( $res > 0 ) {
        return 1;
    } else {
        return 0;
    }
}

function eme_is_member( $person_id, $membership_id, $include_expired = 0 ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    if ( $include_expired ) {
        $prepared_sql = $wpdb->prepare( "SELECT member_id FROM $table WHERE membership_id=%d AND person_id=%d", $membership_id, $person_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    } else {
        $prepared_sql = $wpdb->prepare( "SELECT member_id FROM $table WHERE membership_id=%d AND person_id=%d AND status!=%d", $membership_id, $person_id, EME_MEMBER_STATUS_EXPIRED ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_check_member_allowed_to_pay( $member, $membership ) {
    if ( $membership['properties']['allow_renewal'] && $member['status'] != EME_MEMBER_STATUS_PENDING ) {
        if ( eme_is_empty_date( $member['end_date'] ) ) {
            return "<div class='eme-message-success eme-already-paid'>" . __( 'This has already been paid for', 'events-made-easy' ) . '</div>';
        } else {
            if ( $member['status'] == EME_MEMBER_STATUS_ACTIVE && ! empty( $membership['properties']['renewal_cutoff_days'] ) ) {
                $end_date_obj     = emeExpressiveDate::createFromFormat( 'Y-m-d', $member['end_date'], emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
                $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
                $diff             = $eme_date_obj_now->getDifferenceInDays( $end_date_obj );
                if ( $diff > $membership['properties']['renewal_cutoff_days'] ) {
                    // too soon to pay, show that as info
                    $end_date   = eme_localized_date( $member['end_date'], EME_TIMEZONE );
                    // translators: %s is the membership end date
                    $ret_string = "<div class='eme-message-success eme-rsvp-message-success'>" . sprintf( __( 'Your membership is currently active until %s. It is not allowed to extend the membership yet (too soon).', 'events-made-easy' ), $end_date ) . '</div>';
                    return $ret_string;
                }
            }
        }
    }
    if ( ! $membership['properties']['allow_renewal'] && $member['status'] == EME_MEMBER_STATUS_EXPIRED ) {
        $contact      = eme_get_contact( $membership['properties']['contact_id'] );
        $contact_name = $contact->display_name;
        // translators: %s is the contact person name
        $ret_string   = "<div class='eme-message-error eme-rsvp-message-error'>" . sprintf( __( 'Your membership has expired but renewal is not allowed, please contact %s.', 'events-made-easy' ), $contact_name ) . '</div>';
        return $ret_string;
    }

    return '';
}

function eme_membership_exists( $id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE membership_id=%d", $id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_memberships_exists( $ids_arr ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    if ( ! empty( $ids_arr ) && eme_is_integer_array( $ids_arr ) ) {
        $ids_arr_int  = array_map( 'intval', $ids_arr );
        $placeholders = implode( ',', array_fill( 0, count( $ids_arr_int ), '%d' ) );
        $prepared_sql = $wpdb->prepare( "SELECT DISTINCT membership_id FROM $table WHERE membership_id IN ($placeholders)", ...$ids_arr_int ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    } else {
        return false;
    }
}

function eme_add_update_membership( $membership_id = 0 ) {
    $membership = [];
    $message    = '';

    $membership['name']            = eme_sanitize_request( $_POST['name'] ?? '' );
    $membership['description']     = eme_sanitize_request( $_POST['description'] ?? '' );
    $membership['duration_count']  = intval( $_POST['duration_count'] ?? 0 );
    $membership['duration_period'] = eme_sanitize_request( $_POST['duration_period'] ?? '' );
    $membership['type']            = eme_sanitize_request( $_POST['type'] ?? '' );
    $membership['status']          = isset( $_POST['status'] ) ? eme_sanitize_request( $_POST['status'] ) : 1;
    $membership_properties = [];
    if ( isset( $_POST['properties'] ) ) {
        foreach ( wp_unslash( $_POST['properties'] ) as $key => $value ) {
            if ( preg_match( '/password/', $key ) ) {
                $membership_properties[ $key ] = $value;
            } else {
                $membership_properties[ $key ] = eme_kses_request( $value );
            }
        }
        $membership['properties'] = $membership_properties;
    }

    if ( isset( $_POST['start_date'] ) && eme_is_date( $_POST['start_date'] ) ) {
        $membership['start_date'] = eme_sanitize_request( $_POST['start_date'] );
    } else {
        $membership['start_date'] = '';
    }

    $eme_dyndata = eme_handle_dyndata_post_adminform();
    if ( ! empty( $eme_dyndata ) ) {
        $membership['properties']['dyndata'] = $eme_dyndata;
    }

    // some common sense logic
    if ( empty( $membership['duration_period'] ) ) {
        $membership['duration_count'] = 0;
    }
    if ( $membership['duration_period'] == 'forever' ) {
        $membership['properties']['reminder_days'] = '';
    }

    if ( isset( $membership['properties']['price'] ) ) {
        if ( ! is_numeric( $membership['properties']['price'] ) ) {
            $membership['properties']['price'] = 0;
            $message                          .= __( 'The membership price is not a valid price and has been reset to 0', 'events-made-easy' ) . '<br>';
        }
    } else {
        $membership['properties']['price'] = 0;
    }
    if ( isset( $membership['properties']['extra_charge'] ) ) {
        if ( ! is_numeric( $membership['properties']['extra_charge'] ) ) {
            $membership['properties']['extra_charge'] = 0;
            $message                                 .= __( 'The extra charge for the membership is not a valid price and has been reset to 0', 'events-made-easy' ) . '<br>';
        }
    } else {
        $membership['properties']['extra_charge'] = 0;
    }

    // the next takes care of all missing properties (like unchecked checkboxes), integers ...
    $membership['properties'] = eme_init_membership_props( $membership['properties'] );

    if ( $membership_id ) {
        $membership_id = eme_db_update_membership( $membership_id, $membership );
    } else {
        $membership_id = eme_db_insert_membership( $membership );
    }
    if ( $membership_id ) {
        eme_membership_store_answers( $membership_id );
        eme_upload_files( $membership_id, 'memberships' );
    }
    return [ $membership_id, $message ];
}

function eme_member_edit_layout( $member, $limited = 0 ) {
    if ( ! isset( $member['member_id'] ) ) {
        $action = 'add';
    } else {
        $action = 'edit';
    }
?>
    <div class="wrap">
        <div id="poststuff">

<?php
    if ( $action == 'add' && ! empty( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
        eme_admin_edit_memberform( $member, $membership_id );
    }
    if ( $action == 'edit' ) {
        $membership_id = $member['membership_id'];
        eme_admin_edit_memberform( $member, $membership_id, $limited );
    }
?>
        </div>
    </div>
<?php
}

function eme_admin_edit_memberform( $member, $membership_id, $limited = 0 ) {
    global $plugin_page;
    $eme_member_status_array = eme_member_status_array();

    $membership = eme_get_membership( $membership_id );
    if ( ! empty( $membership['properties']['family_membership'] ) && ! empty( $member['related_member_id'] ) ) {
        $limited = 1;
    }
    // if limited, then a number of fields are read-only
    $disabled = $limited ? 'disabled="disabled"' : '';

    if ( ! isset( $member['member_id'] ) ) {
        $action               = 'add';
        $h1_message           = __( 'Add member', 'events-made-easy' );
        $member['start_date'] = eme_get_start_date( $membership, $member );
        $member['end_date']   = eme_get_next_end_date( $membership, $member['start_date'] );
    } else {
        $action     = 'edit';
        $h1_message = __( 'Edit member', 'events-made-easy' );
        if ( eme_is_empty_date( $member['start_date'] ) && $member['status'] != EME_MEMBER_STATUS_EXPIRED ) {
            $member['start_date'] = eme_get_start_date( $membership, $member );
            $member['end_date']   = eme_get_next_end_date( $membership, $member['start_date'] );
        }
        if ( ! empty( $member['related_member_id'] ) ) {
            $related_member = eme_get_member( $member['related_member_id'] );
            if ( $related_member ) {
                $related_person = eme_get_person( $related_member['person_id'] );
            } else {
                $related_person = null;
            }
        } else {
            $related_person = null;
        }
        if ( ! empty( $related_person ) ) {
            // $related_person data used in the SnapSelect pre-populated option below
        } else {
            $related_person = null;
        }
    }
    echo '<h1>' . esc_html( $h1_message ) . ' </h1>';
    if ( $action == 'edit' ) {
        echo "<a href='" . esc_url( admin_url( 'admin.php?page=eme-people&eme_admin_action=edit_person&person_id=' . $member['person_id'] ) ) . "' title='" . esc_attr__( 'Click on this link to edit the corresponding person info', 'events-made-easy' ) . "'>" . esc_html__( 'Click on this link to edit the corresponding person info', 'events-made-easy' ) . '</a><br><br>';
    }
?>
    <form name="eme-member-adminform" id="eme-member-adminform" method="post" autocomplete="off" action="<?php echo esc_url( admin_url( "admin.php?page=$plugin_page" ) ); ?>" enctype='multipart/form-data'>
<?php
    wp_nonce_field( 'eme_admin', 'eme_admin_nonce' );
    if ( $action == 'add' ) {
?>
        <input type='hidden' name='eme_admin_action' value='do_addmember'>
        <input type='hidden' name='person_id' id='person_id' value=''>
    <?php } else { ?>
        <input type='hidden' name='eme_admin_action' value='do_editmember'>
        <input type='hidden' name='person_id' id='person_id' value='<?php echo intval( $member['person_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>'>
        <input type='hidden' name='member_id' id='member_id' value='<?php echo intval( $member['member_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>'>
    <?php } ?>
    <table>
<?php
        if ( $action == 'add' ) {
?>
<?php
            // we'll present the option to send a mail only if the membership is configured to do so
            $member_subject = $membership['properties']['new_subject_format'];
            if ( ! eme_is_empty_string( $membership['properties']['new_body_text'] ) ) {
                $member_body = $membership['properties']['new_body_text'];
            } else {
                $member_body = eme_get_template_format_plain( $membership['properties']['new_body_format_tpl'] );
            }
            if ( ! empty ( $member_subject ) && ! empty ( $member_body ) ) {
?>
        <tr><td><?php esc_html_e( 'Send mail to new member?', 'events-made-easy' ); ?>
        </td><td>
        <?php echo eme_ui_select_binary( 1, 'send_mail', 0, 'nodynamicupdates' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        </td></tr>
        <?php } ?>
        <tr><td>
        <?php esc_html_e( 'If you want, select an existing person to become a member', 'events-made-easy' ); ?>
        </td><td>
            <select id='chooseperson' name='chooseperson'
                data-placeholder="<?php esc_attr_e( 'Select a person', 'events-made-easy' ); ?>"
                class="eme_snapselect_autocompletememberperson nodynamicupdates">
            </select>
        </td></tr>
    <?php } else { ?>
<?php
                // we'll present the option to send a mail only if the membership is configured to do so
                $member_subject = $membership['properties']['updated_subject_format'];
                if ( ! eme_is_empty_string( $membership['properties']['updated_body_text'] ) ) {
                    $member_body = $membership['properties']['updated_body_text'];
                } else {
                    $member_body = eme_get_template_format_plain( $membership['properties']['updated_body_format_tpl'] );
                }
                if ( ! empty ( $member_subject ) && ! empty ( $member_body ) ) {
?>
        <tr><td><?php esc_html_e( 'Send mail for changed member?', 'events-made-easy' ); ?>
        </td><td>
        <?php echo eme_ui_select_binary( 1, 'send_mail', 0, 'nodynamicupdates' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        </td></tr>
        <?php } ?>
        <?php if ( empty( $membership['properties']['family_membership'] ) || ( ! empty( $membership['properties']['family_membership'] ) && empty( $member['related_member_id'] ) ) ) { ?>
        <tr><td>
            <?php esc_html_e( 'If you want, select an existing person to transfer this member to', 'events-made-easy' ); ?><br>
        </td><td>
            <select id='transferto_personid' name='transferto_personid'
                data-placeholder="<?php esc_attr_e( 'Select a person', 'events-made-easy' ); ?>"
                data-member-id="<?php echo intval( $member['member_id'] ?? 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>"
                data-membership-id="<?php echo intval( $membership['membership_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>"
                data-person-id="<?php echo intval( $member['person_id'] ?? 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>"
                class="eme_snapselect_transferperson nodynamicupdates">
            </select>
        </td></tr>
        <tr><td>
            <?php esc_html_e( 'If you want, select a different membership to transfer this member to: ', 'events-made-easy' ); ?>
        </td><td>
<?php
                    $memberships = eme_get_memberships( $membership['membership_id'] );
                    echo eme_ui_select_key_value( '', 'transferto_membershipid', $memberships, 'membership_id', 'name', '&nbsp;', 0, 'nodynamicupdates' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select()
?>
        <br>
<?php
                    echo "<img style='vertical-align: middle;' src='" . esc_url(EME_PLUGIN_URL) . "images/warning.png' alt='warning'>";
                    esc_html_e( 'Warning: if you transfer a member from one membership to another, make sure both memberships have the same index values for dynamic fields, otherwise the answers to those fields will either get mixed up or become empty.', 'events-made-easy' );
?>
        </td></tr>
        <?php } ?>
    <?php } ?>
        <tr><td><?php esc_html_e( 'Membership', 'events-made-easy' ); ?></td>
        <td>
<?php
                    echo esc_html( $membership['name'] );
?>
    </td></tr>
    <?php if ( ! empty( $membership['properties']['family_membership'] ) ) { ?>
    <tr>
        <td style="vertical-align:top"><label for="related_member_id"><?php esc_html_e( "'Head of the family' account", 'events-made-easy' ); ?></label></td>
        <td>
<?php
             if ( isset( $member['member_id'] ) ) {
                 $related_member_ids = eme_get_family_member_ids( $member['member_id'] );
             } else {
                 $related_member_ids = [];
             }
             if ( $action == 'edit' && ! empty( $related_member_ids ) ) {
                 esc_html_e( 'This member is head of the family for other members.', 'events-made-easy' );
                 print '<br>' . esc_html__( 'Family members:', 'events-made-easy' );
                 foreach ( $related_member_ids as $related_member_id ) {
                     $related_member = eme_get_member( $related_member_id );
                     if ( $related_member ) {
                         $related_person = eme_get_person( $related_member['person_id'] );
                         if ( $related_person ) {
                             print "<br><a href='" . esc_url( admin_url( "admin.php?page=eme-members&eme_admin_action=edit_member&member_id=$related_member_id" ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( eme_format_full_name( $related_person['firstname'], $related_person['lastname'], $related_person['email'] ) ) . '</a>';
                         }
                     }
                 }
             } else {
                 // Pre-populate the option for the currently linked member so SnapSelect shows it on load
                 $preselected_option = '';
                 if ( ! empty( $member['related_member_id'] ) ) {
                     $related_member = eme_get_member( $member['related_member_id'] );
                     if ( $related_member ) {
                         $related_person = eme_get_person( $related_member['person_id'] );
                         if ( $related_person ) {
                             $preselected_text = esc_html( eme_format_full_name( $related_person['firstname'], $related_person['lastname'], $related_person['email'] ) );
                             $preselected_option = '<option value="' . intval( $member['related_member_id'] ) . '" selected>' . $preselected_text . '</option>';
                         }
                     }
                 }
?>
                 <select id='related_member_id' name='related_member_id'
                     data-placeholder="<?php esc_attr_e( 'Select a member', 'events-made-easy' ); ?>"
                     data-member-id="<?php echo intval( $member['member_id'] ?? 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>"
                     data-membership-id="<?php echo intval( $membership['membership_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>"
                     class="eme_snapselect_relatedmember">
                     <?php echo $preselected_option; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML option element ?>
                 </select>
                 <br><?php esc_html_e( "You can link this member to a 'head of the family' account, after which this member's start/end date and status are linked to the values of the head of the family and the below values for those fields are then ignored. This person will then no longer be charged for his membership too.", 'events-made-easy' ); ?>
<?php
                 if ( ! empty( $member['related_member_id'] ) ) {
                     echo "<br><img style='vertical-align: middle;' src='" . esc_url(EME_PLUGIN_URL) . "images/warning.png' alt='warning'>";
                     esc_html_e( "Since this member relates to another family member, you can't edit the basic membership info. Please first remove the relationship (by emptying this field) and press save if you want to do that.", 'events-made-easy' );
                 }
             }
?>
        </td>
    </tr>
    <?php } ?>
        <tr><td><?php esc_html_e( 'Start date', 'events-made-easy' ); ?></td>
        <td>
<?php
            if ( $limited ) {
                echo esc_html( eme_localized_date( $member['start_date'], EME_TIMEZONE, 1 ) );
            } else {
?>
                 <input type='text' readonly='readonly' name='start_date' id='start_date' data-date='<?php echo esc_attr( eme_js_datetime( $member['start_date'] ) ); ?>' class='eme_formfield_fdate'>
<?php       } ?>
    </td></tr>
    <tr><td><?php esc_html_e( 'End date', 'events-made-easy' ); ?></td>
        <td>
<?php
            if ( $limited ) {
                echo esc_html( eme_localized_date( $member['end_date'], EME_TIMEZONE, 1 ) );
            } else {
?>
                <input type='text' readonly='readonly' name='end_date' id='end_date' data-date='<?php echo esc_attr( eme_js_datetime( $member['end_date'] ) ); ?>' class='eme_formfield_fdate'>
<?php       } ?>
    </td></tr>
<?php if ( $membership['properties']['max_usage_count'] > 0 ) { ?>
    <tr>
    <td><label for="properties[usage_count]"><?php esc_html_e( 'Usage count', 'events-made-easy' ); ?></label></td>
    <td><input type="number" id="properties[usage_count]" name="properties[usage_count]" value="<?php echo esc_attr( $member['properties']['usage_count'] ); ?>" size="40">
        <br><p class='eme_smaller'><?php esc_html_e( 'This indicates the amount of times this member has RSVP-ed to an event that requires this membership.', 'events-made-easy' ); ?>
<?php 
        if ( $member['properties']['usage_count'] >= $membership['properties']['max_usage_count'] ) {
            echo "<br><img style='vertical-align: middle;' src='" . esc_url(EME_PLUGIN_URL) . "images/warning.png' alt='warning'>" . esc_html__( 'Warning: usage count is at its maximum, the status will therefore always be set to Expired!', 'events-made-easy' );
        }
?>
        </p>
    </td>
    </tr>
<?php } ?>
    <tr><td><?php esc_html_e( 'Member status calculated automatically', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-status-automatic', __( 'Member status calculated automatically', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select_binary( $member['status_automatic'], 'status_automatic', 0, 'nodynamicupdates', $disabled ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
        if ( $member['status_automatic'] && ! $member['paid'] && $action == 'edit' && empty( $member['related_member_id'] ) ) {
            echo "<img style='vertical-align: middle;' src='" . esc_url(EME_PLUGIN_URL) . "images/warning.png' alt='warning'>" . esc_html__( 'Warning: membership is not paid for, so automatic status calculation will not happen!', 'events-made-easy' );
        }
        eme_help(
            'eme-help-members-status-automatic',
            __( 'Member status calculated automatically', 'events-made-easy' ),
            [ __( 'If set to automatic and the membership is paid for, the status will be recalculated on a daily basis.', 'events-made-easy' ) ],
            false
        );
?>
        </td></tr>
        <tr><td><?php esc_html_e( 'Member status', 'events-made-easy' ); ?></td>
    <td><?php echo eme_ui_select( $member['status'], 'status', $eme_member_status_array, '', 0, 'nodynamicupdates', $disabled ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    </td></tr>
        <tr><td><?php esc_html_e( 'Has the member paid?', 'events-made-easy' ); ?></td>
    <td><?php echo eme_ui_select_binary( $member['paid'], 'paid', 0, 'nodynamicupdates', $disabled ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    </td></tr>
    <tr><td><?php esc_html_e( 'Last payment received date', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-payment-date', __( 'Last payment received date', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
        <td>
<?php
            if ( $limited ) {
                echo esc_html( eme_localized_datetime( $member['payment_date'], EME_TIMEZONE, 1 ) );
            } else {
?>
                <input type='text' readonly='readonly' name='payment_date' id='payment_date' data-date='<?php echo esc_attr( eme_js_datetime( $member['payment_date'] ) ); ?>' class='eme_formfield_fdatetime'>
<?php       } ?>
<?php
    eme_help(
        'eme-help-members-payment-date',
        __( 'Last payment received date', 'events-made-easy' ),
        [ __( 'This indicates the last date a payment was received. Changing this will only change that date, no new payment will actually be processed and the membership state is not influenced by this.', 'events-made-easy' ) ],
        false
    );
?>
    </td></tr>
    </table><br><br>
<?php
    echo eme_member_form( $member, $membership_id, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML form output
?>
    </form>
<?php
}

function eme_member_form( $member, $membership_id, $from_backend = 0 ) {
    $form_html  = '';
    $membership = eme_get_membership( $membership_id );

    // we sleep for 2 microseconds, to be sure that uniqid gives another value
    usleep( 2 );
	$form_id   = "eme_".eme_random_id(); // JS selectors need to start with a letter, so to be sure we prefix it

    if ( empty( $membership ) ) {
        $form_html  = "<div id='eme-member-addmessage-error-$form_id' class='eme-message-error eme-member-message-error'>";
        // translators: %d is the membership ID
        $form_html .= sprintf( __( 'No membership with ID %d found', 'events-made-easy' ), $membership_id );
        $form_html .= '</div>';
        return $form_html;
    }
    if ( $membership['properties']['registration_wp_users_only'] && ! is_user_logged_in() ) {
        $form_html  = "<div id='eme-member-addmessage-error-$form_id' class='eme-message-error eme-member-message-error'>";
        $format     = get_option( 'eme_membership_login_required_string' );
        $form_html .= eme_replace_membership_placeholders( $format, $membership );
        $form_html .= '</div>';
        return $form_html;
    }
    $wp_id      = 0;
    if ( $member['person_id'] ) {
        $person = eme_get_person( $member['person_id'] );
        $wp_id  = $person['wp_id'];
    } elseif ( ! $from_backend ) {
        $wp_id = get_current_user_id();
        if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            $search_tables = get_option( 'eme_autocomplete_sources' );
            if ( $search_tables != 'none' ) {
                wp_enqueue_script( 'eme-autocomplete-form' );
            }
        }
    }
    // to make sure wp_id has a valid value for non-logged users
    if ( ! $wp_id ) {
        $wp_id = 0;
    }
    if ( ! $from_backend ) {
        $form_html  = "<noscript><div class='eme-noscriptmsg'>" . __( 'Javascript is required for this form to work properly', 'events-made-easy' ) . "</div></noscript>
            <div id='eme-member-addmessage-ok-$form_id' class='eme-message-success eme-member-message eme-member-message-success eme-hidden'></div><div id='eme-member-addmessage-error-$form_id' class='eme-message-error eme-member-message eme-member-message-error eme-hidden'></div><div id='div_eme-payment-form-$form_id' class='eme-payment-form'></div><div id='div_eme-member-form-$form_id' class='eme-showifjs eme-hidden'><form name='eme-member-form' id='$form_id' method='post' action='#'>";
        $form_html .= wp_nonce_field( 'eme_frontend', 'eme_frontend_nonce', false, false );
        $form_html .= "<span id='honeypot_check'><input type='text' name='honeypot_check' value='' autocomplete='off'></span>";
    }
    $form_html .= "<input type='hidden' id='membership_id' name='membership_id' value='$membership_id'>";
    if ( $from_backend ) {
        // only the backend form may submit a wp id, the frontend deduces it from the logged in user
        $form_html .= "<input type='hidden' name='wp_id' value='$wp_id'>";
    }

    // in the backend start/end/status is already mentioned, so no need to that again
    if ( ! $from_backend && ! empty( $member['member_id'] ) ) {
        $format_prefix = "<table class='eme-rsvp-form'>
            <tr><th scope='row'>" . esc_html__( 'Start date', 'events-made-easy' ) . ":</th><td>#_STARTDATE</td></tr>
            <tr><th scope='row'>" . esc_html__( 'End date', 'events-made-easy' ) . ":</th><td>#_ENDDATE</td></tr>
            <tr><th scope='row'>" . esc_html__( 'Status', 'events-made-easy' ) . ":</th><td>#_STATUS</td></tr>
            </table>";
        $format_prefix = eme_replace_member_placeholders( $format_prefix, $membership, $member);
    } else {
        $format_prefix = '';
    }

    if ( ! eme_is_empty_string( $membership['properties']['member_form_text'] ) ) {
        $format = $membership['properties']['member_form_text'];
    } elseif ( ! empty( $membership['properties']['member_form_tpl'] ) ) {
        $format = eme_get_template_format( $membership['properties']['member_form_tpl'] );
    }
    if ( eme_is_empty_string( $format ) ) {
        $format = "<table class='eme-rsvp-form'>
            <tr><th scope='row'>" . esc_html__( 'Last name', 'events-made-easy' ) . "*:</th><td>#_LASTNAME</td></tr>
            <tr><th scope='row'>" . esc_html__( 'First name', 'events-made-easy' ) . "*:</th><td>#REQ_FIRSTNAME</td></tr>
            <tr><th scope='row'>" . esc_html__( 'Email', 'events-made-easy' ) . "*:</th><td>#_EMAIL</td></tr>
            </table>
            #_SUBMIT
";
    }

    $form_html .= eme_replace_membership_formfields_placeholders( $form_id, $membership, $member, $format_prefix.$format );

    if ( ! $from_backend ) {
        if ( ! empty( $member['member_id'] ) ) {
            $form_html .= "<input type='hidden' name='member_id' value='".$member['member_id']."' >";
        }
        $form_html .= '</form></div>';
    }
    return $form_html;
}

function eme_membership_edit_layout( $membership, $message = '' ) {
    global $plugin_page;

    if ( ! isset( $membership['membership_id'] ) ) {
        $is_new_membership = 1;
    } else {
        $is_new_membership = 0;
    }
?>
    <div class="wrap">
        <h1>
<?php
    if ( $is_new_membership == 1 ) {
        esc_html_e( 'Add a membership definition', 'events-made-easy' );
    } else {
        // translators: %s is the membership name
        printf( esc_html__( "Edit membership '%s'", 'events-made-easy' ), esc_html( $membership['name'] ) );
    }
?>
        </h1>
        <?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message already escaped ?>

        <form name="membershipForm" id="membershipForm" method="post" autocomplete="off" action="<?php echo esc_url( admin_url( "admin.php?page=$plugin_page" ) ); ?>"  enctype="multipart/form-data" class="validate">
        <?php wp_nonce_field( 'eme_admin', 'eme_admin_nonce' ); ?>
        <?php if ( $is_new_membership == 1 ) { ?>
        <input type="hidden" name="eme_admin_action" value="do_addmembership">
        <?php } else { ?>
        <input type="hidden" name="eme_admin_action" value="do_editmembership">
        <input type="hidden" name="membership_id" value="<?php echo intval( $membership['membership_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intval() always returns safe integer ?>">
        <?php } ?>

        <!-- we need titlediv and title for qtranslate as ID -->
        <div id="poststuff">
        <div id="post-body" class="metabox-holder">
            <div id="post-body-content">
                <div class="eme-tabs">
                    <div class="eme-tab" data-tab="tab-membershipdetails"><?php esc_html_e( 'Membership details', 'events-made-easy' ); ?></div>
                    <div class="eme-tab" data-tab="tab-mailformats"><?php esc_html_e( 'Mail format settings', 'events-made-easy' ); ?></div>
                    <div class="eme-tab" data-tab="tab-customfields"><?php esc_html_e( 'Custom fields', 'events-made-easy' ); ?></div>
                </div>
                <div class="eme-tab-content" id="tab-membershipdetails">
                    <?php eme_meta_box_div_membershipdetails( $membership, $is_new_membership ); ?>
                </div>
                <div class="eme-tab-content" id="tab-mailformats">
                    <?php eme_meta_box_div_membershipmailformats( $membership ); ?>
                </div>
                <div class="eme-tab-content" id="tab-customfields">
                    <?php eme_meta_box_div_membershipcustomfields( $membership ); ?>
                </div>
                <p class="submit"><input type="submit" class="button-primary eme_submit_button" name="submit" value="<?php if ( $is_new_membership == 1 ) { esc_html_e( 'Add membership', 'events-made-easy' ); } else { esc_html_e( 'Update membership', 'events-made-easy' ); } ?>"></p>
            </div>
        </div>
        </div>
        </form>
    </div>
<?php
}

function eme_meta_box_div_membershipdetails( $membership, $is_new_membership ) {
    $templates_array            = eme_get_templates_array_by_id( 'membershipform' );
    $templates_array2           = eme_get_templates( 'membershipform' );
    $currency_array             = eme_currency_array();
    $type_array                 = eme_membership_types();
    $duration_array             = eme_membership_durations();
    $status_array               = eme_membership_status();
    $selected_captcha           = $membership['properties']['selected_captcha'];
    $membership_discount        = ( $membership['properties']['discount'] ) ? $membership['properties']['discount'] : '';
    $membership_discountgroup   = ( $membership['properties']['discountgroup'] ) ? $membership['properties']['discountgroup'] : '';
    $discount_arr               = [];
    $dgroup_arr                 = [];
    if ( ! empty( $membership_discount ) ) {
        $discount_arr = [ $membership_discount => eme_get_discount_name( $membership_discount ) ];
    }
    if ( ! empty( $membership_discountgroup ) ) {
        $dgroup_arr = [ $membership_discountgroup => eme_get_dgroup_name( $membership_discountgroup ) ];
    }

?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Name', 'events-made-easy' ); ?></label></td>
    <td><input required='required' id="name" name="name" type="text" value="<?php echo esc_html( $membership['name'] ); ?>" size="40"></td>
    </tr>
    <tr>
    <td><label for="description"><?php esc_html_e( 'Description', 'events-made-easy' ); ?></label></td>
    <td><input id="description" name="description" type="text" value="<?php echo esc_html( $membership['description'] ); ?>" size="40"></td>
    </tr>
    <tr>
    <td><label for="type"><?php esc_html_e( 'Type', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['type'], 'type', $type_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?></td>
    </tr>
    <tr>
    <td><label for="status"><?php esc_html_e( 'Status', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['status'], 'status', $status_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br><p class='eme_smaller'><?php esc_html_e( 'Inactive memberships will not be shown in membership selection lists.', 'events-made-easy' ); ?></p>
    </td>
    </tr>
    <tr id='startdate'>
    <td><label for="start_date"><?php esc_html_e( 'Start date', 'events-made-easy' ); ?></label></td>
    <td><input type='text' readonly='readonly' name='start_date' id='start_date' data-date='<?php echo esc_attr( eme_js_datetime( $membership['start_date'] ) ); ?>' class='eme_formfield_fdate'>
    </td>
    </tr>
    <tr>
    <td><label for="duration_count"><?php esc_html_e( 'Duration period', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-duration-period', __( 'Duration period', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="number" id="duration_count" name="duration_count" value="<?php echo esc_attr( $membership['duration_count'] ); ?>" size="4"><?php echo eme_ui_select( $membership['duration_period'], 'duration_period', $duration_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select()  ?>
<?php
    eme_help(
        'eme-help-members-duration-period',
        __( 'Duration period', 'events-made-easy' ),
        [ __( 'Once this duration period has passed, the membership start date for new members will be increased by the passed period.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id='freeperiod'>
    <td><label for="properties[one_free_period]"><?php esc_html_e( 'One extra free period', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-one-free-period', __( 'One extra free period', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select_binary( $membership['properties']['one_free_period'], 'properties[one_free_period]', 0 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-one-free-period',
        __( 'One extra free period', 'events-made-easy' ),
        [
            __( 'When someone becomes a member, the end date is the end date of the current period calculated for this membership.', 'events-made-easy' ),
            __( 'If you want new members to get one extra membership period for free, set this option.', 'events-made-easy' ),
            __( 'This option is only available for memberships with a fixed start date.', 'events-made-easy' ),
        ],
        false
    );
?>
    </td>
    </tr>
    <tr id='one_free_period_pct'>
    <td><label for="properties[one_free_period_pct]"><?php esc_html_e( 'Extra free period: minimum passed percentage', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-one-free-period-pct', __( 'Extra free period: minimum passed percentage', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="number" min="0" max="99" step="1" id="properties[one_free_period_pct]" name="properties[one_free_period_pct]" value="<?php echo esc_attr( $membership['properties']['one_free_period_pct'] ); ?>" size="4">%
<?php
    eme_help(
        'eme-help-members-one-free-period-pct',
        __( 'Extra free period: minimum passed percentage', 'events-made-easy' ),
        [
            __( 'The percentage of the current period that must have passed before the extra free period is granted.', 'events-made-easy' ),
            __( 'Set to 0 to always grant the extra free period. Set to e.g. 92 for a 1-year membership to only grant the extra free period to people subscribing in the last month of the current period.', 'events-made-easy' ),
        ],
        false
    );
?>
    </td>
    </tr>
    <tr id='graceperiod'>
    <td><label for="properties[grace_period]"><?php esc_html_e( 'Grace period', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-grace-period', __( 'Grace period', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="text" id="properties[grace_period]" name="properties[grace_period]" value="<?php echo esc_attr( $membership['properties']['grace_period'] ); ?>" size="40">
<?php
    eme_help(
        'eme-help-members-grace-period',
        __( 'Grace period', 'events-made-easy' ),
        [
            __( 'After a membership has expired, people can still be considered as a member until this many days have passed.', 'events-made-easy' ),
            __( 'After the mentioned number of days have passed, the membership will be set to expired.', 'events-made-easy' ),
        ],
        false
    );
?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[max_usage_count]"><?php esc_html_e( 'Maximum usage', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-max-usage', __( 'Maximum usage', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="number" id="properties[max_usage_count]" name="properties[max_usage_count]" value="<?php echo esc_attr( $membership['properties']['max_usage_count'] ); ?>" size="40">
<?php
    eme_help(
        'eme-help-members-max-usage',
        __( 'Maximum usage', 'events-made-easy' ),
        [ __( 'If set to something bigger than 0, this will indicate the maximum times a member can RSVP to an event that requires this membership.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id='reminder'>
    <td><label for="properties[reminder_days]"><?php esc_html_e( 'Reminder', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-reminder-days', __( 'Reminder', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="text" id="properties[reminder_days]" name="properties[reminder_days]" value="<?php echo esc_attr( $membership['properties']['reminder_days'] ); ?>" size="40">
<?php
    eme_help(
        'eme-help-members-reminder-days',
        __( 'Reminder', 'events-made-easy' ),
        [
            __( 'Set the number of days before membership expiration a reminder will be sent out.', 'events-made-easy' ),
            __( 'If you want to send out multiple reminders, seperate the days here by commas. This can contain negative numbers too, if you want to send out a reminder past the membership end date, e.g. during the grace period. Leave empty for no reminders.', 'events-made-easy' ),
        ],
        false
    );
?>
    </td>
    </tr>
    <tr id='remove_pending'>
    <td><label for="properties[remove_pending_days]"><?php esc_html_e( 'Automatically remove pending members', 'events-made-easy' ); ?></label></td>
    <td><input type="text" id="properties[remove_pending_days]" name="properties[remove_pending_days]" value="<?php echo esc_attr( $membership['properties']['remove_pending_days'] ); ?>" size="40">
        <br><p class='eme_smaller'><?php esc_html_e( 'Set the number of days after which pending members are automatically removed. Leave empty or 0 for no automatic removal.', 'events-made-easy' ); ?></p>
    </td>
    </tr>
    <tr>
    <td><label for="allow_renewal"><?php esc_html_e( 'Allow membership renewal', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-allow-renewal', __( 'Allow membership renewal', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input id="allow_renewal" name="properties[allow_renewal]" type="checkbox" value="1" <?php checked( $membership['properties']['allow_renewal'] ); ?>>
<?php
    eme_help(
        'eme-help-members-allow-renewal',
        __( 'Allow membership renewal', 'events-made-easy' ),
        [ __( 'Select this option if you want members to be able to renew/extend the membership after payment via the unique payment url generated by the member placeholder #_PAYMENT_URL or the generic placeholder #_MEMBERSHIP_PAYMENT_URL{xx} (with xx being the membership id, see the doc).', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id='tr_renewal_cutoff_days'>
    <td><label for="properties[renewal_cutoff_days]"><?php esc_html_e( 'Renewal for active members based on end date', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-renewal-cutoff-days', __( 'Renewal for active members based on end date', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input type="text" id="properties[renewal_cutoff_days]" name="properties[renewal_cutoff_days]" value="<?php echo esc_attr( $membership['properties']['renewal_cutoff_days'] ); ?>" size="40">
<?php
    eme_help(
        'eme-help-members-renewal-cutoff-days',
        __( 'Renewal for active members based on end date', 'events-made-easy' ),
        [ __( 'Allow active members to pay for a renewal only if the membership end date is less than the mentioned number of days away. This prevents people from payment many times in a row. Enter 0 or nothing to disable this (the default).', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
<?php 
    $configured_captchas = eme_get_configured_captchas();
    if ( ! empty( $configured_captchas ) )
        eme_options_select (__('Select a captcha to use','events-made-easy'), eme_get_field_name('properties','selected_captcha'), $configured_captchas, '', $selected_captcha, __('None','events-made-easy') );
?>
    <tr>
    <td><label for="captcha_only_logged_out"><?php esc_html_e( 'Only use captcha for logged out users?', 'events-made-easy' ); ?></label></td>
    <td><input id="captcha_only_logged_out" name="properties[captcha_only_logged_out]" type="checkbox" value='1' <?php checked( $membership['properties']['captcha_only_logged_out'] ); ?>>
        <br><p class='eme_smaller'><?php esc_html_e( 'If this option is checked, the captcha will only be used for logged out users.', 'events-made-easy' ); ?></p>
    </td>
    </tr>
    <tr>
    <td><label for="create_wp_user"><?php esc_html_e( 'Create WP user after signup', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-create-wp-user', __( 'Create WP user after signup', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input id="create_wp_user" name="properties[create_wp_user]" type="checkbox" value='1' <?php checked( $membership['properties']['create_wp_user'] ); ?>>
<?php
    eme_help(
        'eme-help-members-create-wp-user',
        __( 'Create WP user after signup', 'events-made-easy' ),
        [ __( 'This will create a WP user after the membership signup is completed, as if the person registered in WP itself. This will only create a user if the person signing up was not logged in and the email is not yet taken by another WP user.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr>
    <td><label for="price"><?php esc_html_e( 'Price', 'events-made-easy' ); ?></label></td>
    <td><input id="price" name="properties[price]" type="text" value="<?php echo esc_html( $membership['properties']['price'] ); ?>" size="4">
    <span class="eme_smaller"><br><?php esc_html_e( 'Use the point as decimal separator', 'events-made-easy' ); ?></span>
    </td>
    </tr>
    <tr>
    <td><label for="extra_charge"><?php esc_html_e( 'Extra charge for new members', 'events-made-easy' ); ?></label></td>
    <td><input id="extra_charge" name="properties[extra_charge]" type="text" value="<?php echo esc_html( $membership['properties']['extra_charge'] ); ?>" size="4">
    <span class="eme_smaller"><br><?php esc_html_e( 'Use the point as decimal separator', 'events-made-easy' ); ?></span>
    </td>
    </tr>
    <tr>
    <td><label for="properties[currency]"><?php esc_html_e( 'Currency', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['currency'], 'properties[currency]', $currency_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?></td>
    </tr>
    <tr>
    <td><label for="vat_pct"><?php esc_html_e( 'VAT percentage', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-vat', __( 'VAT percentage', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input id="vat_pct" name="properties[vat_pct]" type="text" value="<?php echo esc_html( $membership['properties']['vat_pct'] ); ?>" size="4">%
<?php
    eme_help(
        'eme-help-members-vat',
        __( 'VAT percentage', 'events-made-easy' ),
        [ __( 'The price you indicate for memberships is VAT included, special placeholders are foreseen to indicate the price without VAT.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id='row_discount'>
    <td><label for='properties[discount]'><?php esc_html_e( 'Discount to apply', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-discount-precedence', __( 'Discount to apply', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['discount'], 'properties[discount]', $discount_arr, '', 0, 'eme_snapselect_discounts_class' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?></td>
    </tr>
    <tr id='row_discountgroup'>
    <td><label for='properties[discountgroup]'><?php esc_html_e( 'Discount group to apply', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-discount-precedence', __( 'Discount group to apply', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['discountgroup'], 'properties[discountgroup]', $dgroup_arr, '', 0, 'eme_snapselect_dgroups_class' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-discount-precedence',
        __( 'Discount precedence', 'events-made-easy' ),
        [
            __( 'The discount name you want to apply (is overridden by discount group if used).', 'events-made-easy' ),
            __( 'The discount group name you want applied (overrides the discount).', 'events-made-easy' ),
        ],
        false
    );
?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[contact_id]"><?php esc_html_e( 'Contact person', 'events-made-easy' ); ?></label></td>
    <td>
<?php
    wp_dropdown_users(
        [
            'name'             => 'properties[contact_id]',
            'show_option_none' => __( 'WP Admin', 'events-made-easy' ),
            'selected'         => $membership['properties']['contact_id'],
        ]
    );
?>
        </td>
    </tr>
    <tr>
    <td><label for="registration_wp_users_only"><?php esc_html_e( 'Logged-in users only', 'events-made-easy' ); ?></label></td>
    <td><input id="registration_wp_users_only" name='properties[registration_wp_users_only]' value='1' type='checkbox' <?php checked( $membership['properties']['registration_wp_users_only'] ); ?>>
        <br><p class='eme_smaller'><?php esc_html_e( 'Require users to be logged-in before being able to sign up for this membership.', 'events-made-easy' ); ?></p>
    </td>
    </tr>
    <tr id='tr_attendancerecord'>
    <td><label for="attendancerecord"><?php esc_html_e( 'Keep attendance records?', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-attendance-record', __( 'Keep attendance records?', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input id="attendancerecord" name="properties[attendancerecord]" type="checkbox" value='1' <?php checked( $membership['properties']['attendancerecord'] ); ?>>
<?php
    eme_help(
        'eme-help-members-attendance-record',
        __( 'Keep attendance records?', 'events-made-easy' ),
        [ __( 'Select this option if you want an attendance record to be kept every time the member QRCODE is scanned by an EME admin.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id="tr_member_form_tpl">
    <td><label for="properties[member_form_tpl]"><?php esc_html_e( 'Member Form:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-member-form', __( 'Member Form:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select_key_value( $membership['properties']['member_form_tpl'], 'properties[member_form_tpl]', $templates_array2, 'id', 'name', __( 'Please select a template', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-member-form',
        __( 'Member Form:', 'events-made-easy' ),
        [
            __( 'This is the form that will be shown when a new member wants to sign up for this membership.', 'events-made-easy' ),
            __( 'The template should at least contain the placeholders #_LASTNAME, #_FIRSTNAME, #_EMAIL and #_SUBMIT. If not, the form will not be shown. If empty, a simple default will be used.', 'events-made-easy' ),
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_member_form_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['member_form_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_member_form_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[member_form_text]', $membership['properties']['member_form_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="family_membership"><?php esc_html_e( 'Ask for family member info when someone signs up', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-family-membership', __( 'Ask for family member info when someone signs up', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><input id="family_membership" name="properties[family_membership]" type="checkbox" value='1' <?php checked( $membership['properties']['family_membership'] ); ?>>
<?php
    eme_help(
        'eme-help-members-family-membership',
        __( 'Ask for family member info when someone signs up', 'events-made-easy' ),
        [ __( 'Select this option if you want to ask for extra info for each family member of the person that signs up. These will also become a member but payment will only be handled by the initial member that signs up. The membership member form must include the placeholder "#_FAMILYCOUNT" to ask for the number of extra family members and "#_FAMILYMEMBERS" to ask for the extra family members info.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id="tr_family_maxmembers">
    <td><label for="family_maxmembers"><?php esc_html_e( 'Maximum number of family members', 'events-made-easy' ); ?></label></td>
    <td><input id="family_maxmembers" name="properties[family_maxmembers]" type="number" value="<?php echo esc_attr( $membership['properties']['family_maxmembers'] ); ?>" size="4">
        <br><p class='eme_smaller'><?php esc_html_e( 'The maximum number of family members allowed to sign up.', 'events-made-easy' ); ?></p>
    </td>
    </tr>
    <tr id="tr_familymember_form_tpl">
    <td><label for="properties[familymember_form_tpl]"><?php esc_html_e( 'Family Member Form:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-family-member-form', __( 'Family Member Form:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select_key_value( $membership['properties']['familymember_form_tpl'], 'properties[familymember_form_tpl]', $templates_array2, 'id', 'name', __( 'Please select a template', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-family-member-form',
        __( 'Family Member Form:', 'events-made-easy' ),
        [
            __( 'This is the form that will be shown/repeated for the family members when a new member wants to sign up for this membership.', 'events-made-easy' ),
            __( 'The template should at least contain the placeholders #_LASTNAME, #_FIRSTNAME, #_EMAIL. If not, the form will not be shown. If empty, a simple default will be used.', 'events-made-easy' ),
            __( 'The template may contain the person placeholders #_LASTNAME, #_FIRSTNAME, #_EMAIL, #_OPT_IN (or #_OPT_OUT), #_BIRTHDATE, #_BIRTHPLACE, #_PHONE and placeholders referring to custom person fields, nothing else. #_LASTNAME, #_FIRSTNAME are required. If #_EMAIL, #_PHONE, #_OPT_IN (or #_OPT_OUT) is not set, it is copied over from the person signing up. The address info is always copied over from the person signing up.', 'events-made-easy' ),
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_familymember_form_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['familymember_form_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_familymember_form_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[familymember_form_text]', $membership['properties']['familymember_form_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="properties[member_added_tpl]"><?php esc_html_e( 'Member Added Message:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-member-added-message', __( 'Member Added Message:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['member_added_tpl'], 'properties[member_added_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-member-added-message',
        __( 'Member Added Message:', 'events-made-easy' ),
        [
            __( 'The format of the text shown after someone subscribed. If left empty, a default message will be shown.', 'events-made-easy' ),
            __( 'For all possible placeholders, see ', 'events-made-easy' ) . "<a target='_blank' rel='noopener noreferrer' href='https://www.e-dynamics.be/wordpress/eme-docs/member-placeholders/'>" . __( 'the documentation', 'events-made-easy' ) . '</a>',
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_member_added_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['member_added_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_member_added_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[member_added_text]', $membership['properties']['member_added_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="properties[payment_form_header_tpl]"><?php esc_html_e( 'Payment Form Header:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-payment-form-header', __( 'Payment Form Header:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['payment_form_header_tpl'], 'properties[payment_form_header_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-payment-form-header',
        __( 'Payment Form Header:', 'events-made-easy' ),
        [
            __( 'The format of the text shown above the payment buttons. If left empty, a default message will be shown.', 'events-made-easy' ),
            __( 'For all possible placeholders, see ', 'events-made-easy' ) . "<a target='_blank' rel='noopener noreferrer' href='https://www.e-dynamics.be/wordpress/eme-docs/member-placeholders/'>" . __( 'the documentation', 'events-made-easy' ) . '</a>',
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_payment_form_header_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['payment_form_header_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_payment_form_header_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[payment_form_header_text]', $membership['properties']['payment_form_header_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="properties[payment_form_footer_tpl]"><?php esc_html_e( 'Payment Form Footer:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-payment-form-footer', __( 'Payment Form Footer:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['payment_form_footer_tpl'], 'properties[payment_form_footer_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-payment-form-footer',
        __( 'Payment Form Footer:', 'events-made-easy' ),
        [
            __( 'The format of the text shown below the payment buttons. Default: empty.', 'events-made-easy' ),
            __( 'For all possible placeholders, see ', 'events-made-easy' ) . "<a target='_blank' rel='noopener noreferrer' href='https://www.e-dynamics.be/wordpress/eme-docs/member-placeholders/'>" . __( 'the documentation', 'events-made-easy' ) . '</a>',
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_payment_form_footer_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['payment_form_footer_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_payment_form_footer_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[payment_form_footer_text]', $membership['properties']['payment_form_footer_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="properties[payment_success_tpl]"><?php esc_html_e( 'Payment Success Message:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-payment-success', __( 'Payment Success Message:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['payment_success_tpl'], 'properties[payment_success_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-payment-success',
        __( 'Payment Success Message:', 'events-made-easy' ),
        [
            __( 'The message shown when the payment is succesfull for membership signup. Default: see global EME settings for payments, subsection "General options".', 'events-made-easy' ),
            __( 'For all possible placeholders, see ', 'events-made-easy' ) . "<a target='_blank' rel='noopener noreferrer' href='https://www.e-dynamics.be/wordpress/eme-docs/member-placeholders/'>" . __( 'the documentation', 'events-made-easy' ) . '</a>',
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_payment_success_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['payment_success_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_payment_success_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[payment_success_text]', $membership['properties']['payment_success_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for='properties[addpersontogroup]'><?php esc_html_e( 'Group to add people to', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_multiselect_key_value( $membership['properties']['addpersontogroup'], 'properties[addpersontogroup]', eme_get_static_groups(), 'group_id', 'name', 5, '', 0, 'eme_snapselect' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect_key_value() ?><br><p class='eme_smaller'><?php esc_html_e( 'The group you want people to automatically become a member of when they subscribe.', 'events-made-easy' ); ?></p></td>
    </tr>
    <tr>
    <td><label for='properties[member_template_id]'><?php esc_html_e( 'Membership card PDF template', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-membership-card-pdf', __( 'Membership card PDF template', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select_key_value( $membership['properties']['member_template_id'], 'properties[member_template_id]', eme_get_templates( 'pdf', 1 ), 'id', 'name', '&nbsp;' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-membership-card-pdf',
        __( 'Membership card PDF template', 'events-made-easy' ),
        [ __( 'This optional template is used to send a PDF attachment in the mail when the membership is paid for.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr>
    <td><label for='properties[payment_gateways]'><?php esc_html_e( 'Payment methods', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-payment-methods', __( 'Payment methods', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td>
<?php
    esc_html_e( 'If no payment method is selected, the "Member Added Message" will be shown. Otherwise the "Member Added Message" will be shown and after some seconds the user gets redirected to the payment page (see the generic EME settings on the redirection timeout and more payment settings).', 'events-made-easy' );
    echo '<br>';
    echo eme_ui_multiselect( $membership['properties']['payment_gateways'], eme_get_field_name('properties','payment_gateways'), eme_configured_pgs_descriptions(), 5, '', 0, 'eme_snapselect' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect()

    $configured_pgs = eme_get_configured_pgs();
    if ( empty( $configured_pgs ) ) {
        esc_html_e( 'No payment methods configured yet. Go in the EME payment settings and configure some.', 'events-made-easy' );
    }
    eme_help(
        'eme-help-members-payment-methods',
        __( 'Payment methods', 'events-made-easy' ),
        [ __( 'If one or more payment methods are selected, the person signing up will be redirected to a payment page. In that case, make sure to check the different payment templates defined for this membership.', 'events-made-easy' ) ],
        false
    );
?>
    </td>
    </tr>
    <tr id="tr_offline">
    <td><label for="properties[offline_payment_tpl]"><?php esc_html_e( 'Offline Payment Format:', 'events-made-easy' ); ?></label><?php echo eme_help_button( 'eme-help-members-offline-payment', __( 'Offline Payment Format:', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></td>
    <td><?php echo eme_ui_select( $membership['properties']['offline_payment_tpl'], 'properties[offline_payment_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
<?php
    eme_help(
        'eme-help-members-offline-payment',
        __( 'Offline Payment Format:', 'events-made-easy' ),
        [
            __( 'The format of the text shown for the offline payment method. Default: empty.', 'events-made-easy' ),
            __( 'For all possible placeholders, see ', 'events-made-easy' ) . "<a target='_blank' rel='noopener noreferrer' href='https://www.e-dynamics.be/wordpress/eme-docs/member-placeholders/'>" . __( 'the documentation', 'events-made-easy' ) . '</a>',
        ],
        false
    );
?>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_offline_payment_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['offline_payment_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_offline_payment_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[offline_payment_text]', $membership['properties']['offline_payment_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr id="tr_skippaymentoptions">
    <td><label for="properties[skippaymentoptions]"><?php esc_html_e( 'Skip payment methods after registration:', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_checkbox_binary( $membership['properties']['skippaymentoptions'], 'properties[skippaymentoptions]', __( 'Skip payment methods', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_checkbox_binary()
    echo "<br>";
    esc_html_e( 'If you want to skip the possibility to pay immediately after registration, select this option. This might be useful if you for example want to approve unpaid members internally and only then send them the payment link using #_PAYMENT_URL (for example via the Reminder template).', 'events-made-easy' ); ?>
    </td>
    </tr>
    </table>
    <br>
    <br>
<?php

    $templates_array = eme_get_templates_array_by_id( 'membershipform' );
    // for new memberships there's no membership id
    if ( isset( $membership['membership_id'] ) ) {
        $used_groupingids = eme_get_membership_cf_answers_groupingids( $membership['membership_id'] );
    } else {
        $used_groupingids = [];
    }
    eme_dyndata_adminform( $membership['properties']['dyndata'], $templates_array, $used_groupingids );
?>
    <div>
        <br>
        <b><?php esc_html_e( 'Dynamic data check on every field', 'events-made-easy' ); ?></b><?php echo eme_help_button( 'eme-help-members-dynamic-data', __( 'Dynamic data check on every field', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?>
        <input id="properties[dyndata_all_fields]" name='properties[dyndata_all_fields]' value='1' type='checkbox' <?php checked( $membership['properties']['dyndata_all_fields'] ); ?>>
<?php
    eme_help(
        'eme-help-members-dynamic-data',
        __( 'Dynamic data check on every field', 'events-made-easy' ),
        [
            __( 'By default the dynamic data check only happens for the fields mentioned in your dynamic data condition if those are present in your membership form definition. Using this option, you can use all membership placeholders, even if not defined in your membership form. The small disadvantage is that more requests will be made to the backend, so use only when absolutely needed.', 'events-made-easy' ),
            __( 'If your membership uses a discount of type code and you want the dynamic price (using #_DYNAMICPRICE) to be updated taking that discount into account too, then also check this option.', 'events-made-easy' ),
        ],
        false
    );
?>
    </div>
<?php
}

function eme_meta_box_div_membershipmailformats( $membership ) {
    $templates_array = eme_get_templates_array_by_id( 'membershipmail' );
?>
<div id="div-mailformats">
    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'New member email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-new-member-email', __( 'New member email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <img style='vertical-align: middle;' src='<?php echo esc_url(EME_PLUGIN_URL); ?>images/warning.png' alt='warning'><?php esc_html_e( 'Warning: when the membership is configured to ask for family member info, this mail is NOT sent to each of the family members, just the member that is signing up.', 'events-made-easy' ); ?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="properties[new_subject_format]"><?php esc_html_e( 'New member email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[new_subject_format]" name="properties[new_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['new_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="properties[new_body_format_tpl]"><?php esc_html_e( 'New member email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['new_body_format_tpl'], 'properties[new_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_new_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['new_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_new_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[new_body_text]', $membership['properties']['new_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr><td><?php esc_html_e( 'New member mail attachments', 'events-made-easy' ); ?></td>
    <td>
<span id="newmember_attach_links">
<?php
    $attachment_ids = $membership['properties']['newmember_attach_ids'];
    if ( ! empty( $attachment_ids ) ) {
        $attachment_id_arr = array_unique( explode( ',', $attachment_ids ));
        foreach ( $attachment_id_arr as $attachment_id ) {
            $attach_link = eme_get_attachment_link( $attachment_id );
            if ( ! empty( $attach_link ) ) {
                echo $attach_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_get_attachment_link()
                echo '<br \>';
            }
        }
    } else {
        $attachment_ids = '';
    }
?>
</span>
    <input type="hidden" name="properties[newmember_attach_ids]" id="eme_newmember_attach_ids" value="<?php echo esc_attr( $attachment_ids ); ?>">
    <input type="button" name="newmember_attach_button" id="newmember_attach_button" value="<?php esc_html_e( 'Add attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <input type="button" name="newmember_remove_attach_button" id="newmember_remove_attach_button" value="<?php esc_html_e( 'Remove attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <br><?php esc_html_e( 'Optionally add attachments to the mail when a new member signs up.', 'events-made-easy' ); ?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[newmember_attach_tmpl_ids]"><?php esc_html_e( 'PDF templates as attachments', 'events-made-easy' ); ?></label></td>
    <td>
<?php
    $pdftemplates = eme_get_templates_array_by_id( 'pdf', 1 );
    if ( ! empty( $pdftemplates ) ) {
        $name  = 'properties[newmember_attach_tmpl_ids]';
        $description = __( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
        echo eme_ui_multiselect( $membership['properties']['newmember_attach_tmpl_ids'],$name, $pdftemplates, 3,'', 0, 'eme_snapselect' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect()
        echo '<br>';
        esc_html_e( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
    } else {
        esc_html_e( 'No PDF templates defined yet.', 'events-made-easy' );
    }
?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[contact_new_subject_format]"><?php esc_html_e( 'Contactperson new member email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[contact_new_subject_format]" name="properties[contact_new_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['contact_new_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson new member email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['contact_new_body_format_tpl'], 'properties[contact_new_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_contact_new_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['contact_new_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_contact_new_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[contact_new_body_text]', $membership['properties']['contact_new_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-new-member-email',
        __( 'New member email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the person signing up as a member.', 'events-made-easy' ),
            __( 'The body of the mail sent to the person signing up as a member.', 'events-made-easy' ),
            __( 'The subject of the mail sent to the contactperson when someone signes up as a member.', 'events-made-easy' ),
            __( 'The body of the mail sent to the contactperson when someone signes up as a member.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Member updated Email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-member-updated-email', __( 'Member updated Email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Updated member email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[updated_subject_format]" name="properties[updated_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['updated_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Updated member email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['updated_body_format_tpl'], 'properties[updated_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_updated_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['updated_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_updated_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[updated_body_text]', $membership['properties']['updated_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-member-updated-email',
        __( 'Member updated Email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the member upon changes.', 'events-made-easy' ),
            __( 'Currently only used when a member is manually marked as unpaid.', 'events-made-easy' ),
            __( 'The body of the mail sent to the member upon changes.', 'events-made-easy' ),
            __( 'Currently only used when a member is manually marked as unpaid.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Membership extended email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-extended-email', __( 'Membership extended email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <img style='vertical-align: middle;' src='<?php echo esc_url(EME_PLUGIN_URL); ?>images/warning.png' alt='warning'><?php esc_html_e( 'Warning: when the membership is configured to ask for family member info, this mail is ALSO sent to each of the family members.', 'events-made-easy' ); ?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership extended email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[extended_subject_format]" name="properties[extended_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['extended_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership extended email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['extended_body_format_tpl'], 'properties[extended_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_extended_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['extended_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_extended_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[extended_body_text]', $membership['properties']['extended_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr><td><?php esc_html_e( 'Mail attachments', 'events-made-easy' ); ?></td>
    <td>
<span id="extended_attach_links">
<?php
    $attachment_ids = $membership['properties']['extended_attach_ids'];
    if ( ! empty( $attachment_ids ) ) {
        $attachment_id_arr = array_unique( explode( ',', $attachment_ids ));
        foreach ( $attachment_id_arr as $attachment_id ) {
            $attach_link = eme_get_attachment_link( $attachment_id );
            if ( ! empty( $attach_link ) ) {
                echo $attach_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_get_attachment_link()
                echo '<br \>';
            }
        }
    } else {
        $attachment_ids = '';
    }
?>
</span>
    <input type="hidden" name="properties[extended_attach_ids]" id="eme_extended_attach_ids" value="<?php echo esc_attr( $attachment_ids ); ?>">
    <input type="button" name="extended_attach_button" id="extended_attach_button" value="<?php esc_html_e( 'Add attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <input type="button" name="extended_remove_attach_button" id="extended_remove_attach_button" value="<?php esc_html_e( 'Remove attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <br><?php esc_html_e( 'Optionally add attachments to the mail when a member extends its membership.', 'events-made-easy' ); ?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[extended_attach_tmpl_ids]"><?php esc_html_e( 'PDF templates as attachments', 'events-made-easy' ); ?></label></td>
    <td>
<?php
    $pdftemplates = eme_get_templates_array_by_id( 'pdf', 1 );
    if ( ! empty( $pdftemplates ) ) {
        $name  = 'properties[extended_attach_tmpl_ids]';
        $description = __( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
        echo eme_ui_multiselect( $membership['properties']['extended_attach_tmpl_ids'],$name, $pdftemplates, 3,'', 0, 'eme_snapselect' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect()
        echo '<br>';
        esc_html_e( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
    } else {
        esc_html_e( 'No PDF templates defined yet.', 'events-made-easy' );
    }
?>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-extended-email',
        __( 'Membership extended email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the member when the membership is extended.', 'events-made-easy' ),
            __( 'The body of the mail sent to the member when the membership is extended.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Membership paid email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-paid-email', __( 'Membership paid email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <img style='vertical-align: middle;' src='<?php echo esc_url(EME_PLUGIN_URL); ?>images/warning.png' alt='warning'><?php esc_html_e( 'Warning: when the membership is configured to ask for family member info, this mail is ALSO sent to each of the family members.', 'events-made-easy' ); ?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership paid email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[paid_subject_format]" name="properties[paid_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['paid_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership paid email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['paid_body_format_tpl'], 'properties[paid_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_paid_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['paid_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_paid_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[paid_body_text]', $membership['properties']['paid_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr><td><?php esc_html_e( 'Mail attachments', 'events-made-easy' ); ?></td>
    <td>
<span id="paid_attach_links">
<?php
    $attachment_ids = $membership['properties']['paid_attach_ids'];
    if ( ! empty( $attachment_ids ) ) {
        $attachment_id_arr = array_unique( explode( ',', $attachment_ids ));
        foreach ( $attachment_id_arr as $attachment_id ) {
            $attach_link = eme_get_attachment_link( $attachment_id );
            if ( ! empty( $attach_link ) ) {
                echo $attach_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_get_attachment_link()
                echo '<br \>';
            }
        }
    } else {
        $attachment_ids = '';
    }
?>
</span>
    <input type="hidden" name="properties[paid_attach_ids]" id="eme_paid_attach_ids" value="<?php echo esc_attr( $attachment_ids ); ?>">
    <input type="button" name="paid_attach_button" id="paid_attach_button" value="<?php esc_html_e( 'Add attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <input type="button" name="paid_remove_attach_button" id="paid_remove_attach_button" value="<?php esc_html_e( 'Remove attachments', 'events-made-easy' ); ?>" class="button-secondary action">
    <br><?php esc_html_e( 'Optionally add attachments to the mail when a member has paid for the membership.', 'events-made-easy' ); ?>
    </td>
    </tr>
    <tr>
    <td><label for="properties[paid_attach_tmpl_ids]"><?php esc_html_e( 'PDF templates as attachments', 'events-made-easy' ); ?></label></td>
    <td>
<?php
    $pdftemplates = eme_get_templates_array_by_id( 'pdf', 1 );
    if ( ! empty( $pdftemplates ) ) {
        $name  = 'properties[paid_attach_tmpl_ids]';
        $description = __( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
        echo eme_ui_multiselect( $membership['properties']['paid_attach_tmpl_ids'],$name, $pdftemplates, 3,'', 0, 'eme_snapselect' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect()
        echo '<br>';
        esc_html_e( 'Optionally add PDF templates as attachments to the mail.', 'events-made-easy' );
    } else {
        esc_html_e( 'No PDF templates defined yet.', 'events-made-easy' );
    }
?>
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson membership paid email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[contact_paid_subject_format]" name="properties[contact_paid_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['contact_paid_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson membership paid email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['contact_paid_body_format_tpl'], 'properties[contact_paid_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_contact_paid_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['contact_paid_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_contact_paid_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[contact_paid_body_text]', $membership['properties']['contact_paid_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-paid-email',
        __( 'Membership paid email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the member when marked as paid.', 'events-made-easy' ),
            __( 'The body of the mail sent to the member when marked as paid.', 'events-made-easy' ),
            __( 'The subject of the mail sent to the contactperson after a member is marked as paid.', 'events-made-easy' ),
            __( 'The body of the mail sent to the contactperson after a member is marked as paid.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Membership reminder email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-reminder-email', __( 'Membership reminder email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <img style='vertical-align: middle;' src='<?php echo esc_url(EME_PLUGIN_URL); ?>images/warning.png' alt='warning'><?php esc_html_e( 'Warning: when the membership is configured to ask for family member info, this mail is NOT sent to each of the family members, just the head of the family.', 'events-made-easy' ); ?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership reminder email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[reminder_subject_format]" name="properties[reminder_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['reminder_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership reminder email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['reminder_body_format_tpl'], 'properties[reminder_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_reminder_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['reminder_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_reminder_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[reminder_body_text]', $membership['properties']['reminder_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-reminder-email',
        __( 'Membership reminder email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the member when membership is about to expire. These reminders will be sent once a day, based on the reminder settings of the defined membership.', 'events-made-easy' ),
            __( 'This reminder email does NOT take into account an optional grace period.', 'events-made-easy' ),
            __( 'The body of the mail sent to the member when membership is about to expire. These reminders will be sent once a day, based on the reminder settings of the defined membership.', 'events-made-easy' ),
            __( 'This reminder email does NOT take into account an optional grace period.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Membership stopped email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-stopped-email', __( 'Membership stopped email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <img style='vertical-align: middle;' src='<?php echo esc_url(EME_PLUGIN_URL); ?>images/warning.png' alt='warning'><?php esc_html_e( 'Warning: when the membership is configured to ask for family member info, this mail is ALSO sent to each of the family members.', 'events-made-easy' ); ?>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership stopped email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[stop_subject_format]" name="properties[stop_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['stop_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Membership stopped email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['stop_body_format_tpl'], 'properties[stop_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_stop_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['stop_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_stop_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[stop_body_text]', $membership['properties']['stop_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson membership stopped email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[contact_stop_subject_format]" name="properties[contact_stop_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['contact_stop_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson membership stopped email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['contact_stop_body_format_tpl'], 'properties[contact_stop_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_contact_stop_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['contact_stop_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_contact_stop_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[contact_stop_body_text]', $membership['properties']['contact_stop_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-stopped-email',
        __( 'Membership stopped email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the member when a membership has expired or is marked as stopped.', 'events-made-easy' ),
            __( 'If a grace period is defined for the membership, the expiry email is only sent at the end of the grace period.', 'events-made-easy' ),
            __( 'The body of the mail sent to the member when a membership has expired or is marked as stopped.', 'events-made-easy' ),
            __( 'If a grace period is defined for the membership, the expiry email is only sent at the end of the grace period.', 'events-made-easy' ),
            __( 'The subject of the mail sent to the contactperson when a membership has expired or is stopped.', 'events-made-easy' ),
            __( 'If a grace period is defined for the membership, the expiry email is only sent at the end of the grace period.', 'events-made-easy' ),
            __( 'The body of the mail sent to the contactperson when a membership has expired or is stopped.', 'events-made-easy' ),
            __( 'If a grace period is defined for the membership, the expiry email is only sent at the end of the grace period.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Member deleted email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-deleted-email', __( 'Member deleted email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson member deleted email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[contact_deleted_subject_format]" name="properties[contact_deleted_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['contact_deleted_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson member deleted email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['contact_deleted_body_format_tpl'], 'properties[contact_deleted_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_contact_deleted_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['contact_deleted_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_contact_deleted_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[contact_deleted_body_text]', $membership['properties']['contact_deleted_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-deleted-email',
        __( 'Member deleted email', 'events-made-easy' ),
        [
            __( 'The subject of the mail sent to the contactperson just before a member is deleted.', 'events-made-easy' ),
            __( 'The body of the mail sent to the contactperson just before a member is deleted.', 'events-made-easy' ),
        ],
        false
    );
?>

    <details name='eme_details_memberships' class="eme_accordion">
    <summary><?php esc_html_e( 'Contactperson payment notification email', 'events-made-easy' ); ?><?php echo eme_help_button( 'eme-help-members-contact-ipn-email', __( 'Contactperson payment notification email', 'events-made-easy' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button() ?></summary>
    <div>
    <table class="eme_membership_admin_table">
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson payment notification email subject', 'events-made-easy' ); ?></label></td>
    <td><input id="properties[contact_ipn_subject_format]" name="properties[contact_ipn_subject_format]" type="text" value="<?php echo esc_html( $membership['properties']['contact_ipn_subject_format'] ); ?>" size="40">
    </td>
    </tr>
    <tr>
    <td><label for="name"><?php esc_html_e( 'Contactperson payment notification email body', 'events-made-easy' ); ?></label></td>
    <td><?php echo eme_ui_select( $membership['properties']['contact_ipn_body_format_tpl'], 'properties[contact_ipn_body_format_tpl]', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
        <br>
        <?php esc_html_e( 'No template shown in the list? Then go in the section Templates and create a template of type "Membership related mail".', 'events-made-easy' ); ?>
        <br>
        <?php esc_html_e( 'Or enter your own (if anything is entered here, it takes precedence over the selected template): ', 'events-made-easy' ); ?>
        <img src="<?php echo esc_url(EME_PLUGIN_URL); ?>images/showhide.png" class="showhidebutton" alt="show/hide" data-showhide="div_membership_properties_contact_ipn_body_text" style="cursor: pointer; vertical-align: middle; ">
<?php
    if ( eme_is_empty_string( $membership['properties']['contact_ipn_body_text'] ) ) {
        $showhide_style = 'class="eme-hidden" style="width:100%;"';
    } else {
        $showhide_style = 'style="width:100%;"';
    }
?>
        <div id="div_membership_properties_contact_ipn_body_text" <?php echo $showhide_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded CSS class/style string ?>>
        <?php eme_wysiwyg_textarea( 'properties[contact_ipn_body_text]', $membership['properties']['contact_ipn_body_text'], 1, 1 ); ?>
        </div>
    </td>
    </tr>
    </table>
    </div>
    </details>
<?php
    eme_help(
        'eme-help-members-contact-ipn-email',
        __( 'Contactperson payment notification email', 'events-made-easy' ),
        [
            __( 'The subject of the email that will be sent to the contact person when a payment notification is received via a payment gateway.', 'events-made-easy' ),
            __( 'The body of the email that will be sent to the contact person when a payment notification is received via a payment gateway.', 'events-made-easy' ),
        ],
        false
    );
?>
</div>
<?php
}

function eme_meta_box_div_membershipcustomfields( $membership ) {
    $formfields = eme_get_formfields( '', 'memberships' );
    $formfields = apply_filters( 'eme_membership_formfields', $formfields );
?>
<div id="div_membership_customfields">
    <br><b>
<?php
    echo esc_html__( 'Custom fields', 'events-made-easy' );
?>
    </b>
    <p><?php echo esc_html__( "Here custom fields of type 'Membership' are shown.", 'events-made-easy' ); ?></p>
<?php
    if ( current_user_can( 'unfiltered_html' ) && ! empty( $formfields ) ) {
        echo "<div class='eme_notice_unfiltered_html'>";
        esc_html_e( 'Your account has the ability to post unrestricted HTML content here, except javascript.', 'events-made-easy' );
        echo '</div>';
    }
?>
    <table style='width: 100%;'>
<?php
    if ( ! empty( $membership['membership_id'] ) ) {
        $answers = eme_get_membership_answers( $membership['membership_id'] );
        $files = eme_get_uploaded_files( $membership['membership_id'], 'memberships' );
    } else {
        $answers = [];
    }
    foreach ( $formfields as $formfield ) {
        $field_name     = esc_html( eme_translate( $formfield['field_name'] ) );
        $field_id       = $formfield['field_id'];
        $postfield_name = 'FIELD' . $field_id;
        $entered_val    = '';
        foreach ( $answers as $answer ) {
            if ( $answer['field_id'] == $field_id ) {
                $entered_val = $answer['answer'];
            }
        }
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
        if ( $formfield['field_type'] == 'hidden' ) {
            $field_html = esc_html__( "Custom fields of type 'hidden' are useless here and of course won't be shown.", 'events-made-easy' );
        } else {
            $field_html = eme_get_formfield_html( $formfield, $postfield_name, $entered_val, $required );
        }
        echo "<tr><td>" . esc_html( $field_name ) . "</td><td style='width: 100%;'>" . $field_html . "</td></tr>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted plugin HTML
    }
?>
    </table>
</div>
<?php
}

function eme_render_member_table_and_filters ($limit_to_group = 0 ) {
    $memberships     = eme_get_memberships();
    $pdftemplates    = eme_get_templates( 'pdf', 1 );
    $htmltemplates   = eme_get_templates( 'html', 1 );
    $membertemplates = eme_get_templates( 'membershipmail' );
?>
    <form id="eme-admin-regsearchform" name="eme-admin-regsearchform" action="#" method="post">
<?php
    eme_render_members_searchfields( limit_to_group: $limit_to_group);
?>
    <button id="MembersLoadRecordsButton" class="button-primary action eme_admin_button_middle"><?php esc_html_e( 'Filter members', 'events-made-easy' ); ?></button>
<?php
    if (empty($limit_to_group)) {
?>
    <button id="StoreQueryButton" class="button action eme_admin_button_middle"><?php esc_html_e( 'Store result as dynamic group', 'events-made-easy' ); ?></button>
    <div id="StoreQueryDiv"><?php esc_html_e( 'Enter a name for this dynamic group', 'events-made-easy' ); ?> <input type="search" id="dynamicgroupname" name="dynamicgroupname" size=20>
        <button id="StoreQuerySubmitButton" class="button action"><?php esc_html_e( 'Store dynamic group', 'events-made-easy' ); ?></button>
    </div>
<?php
    }
?>

<?php
    $formfields_searchable = eme_get_searchable_formfields( 'members', 1 );
    if ( empty($limit_to_group) &&! empty( $formfields_searchable ) ) {
?>
    <div id="hint">
        <?php esc_html_e( 'Hint: pick a custom field and enter a value to filter on. Click "+ Add custom field filter" to filter on multiple fields at once (all conditions must match); use the × to remove a filter.', 'events-made-easy' ); ?><br>
    </div>
<?php
    }
?>
    </form>

    <div class="bulkactions">
    <form id='members-form' action="#" method="post">
    <?php wp_nonce_field( 'eme_admin', 'eme_admin_nonce' ); ?>
    <select id="eme_admin_action_members" name="eme_admin_action_members">
    <option value="" selected="selected"><?php esc_html_e( 'Bulk Actions', 'events-made-easy' ); ?></option>
    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
    <option value="acceptPayment"><?php esc_html_e( 'Accept membership payment', 'events-made-easy' ); ?></option>
    <option value="markUnpaid"><?php esc_html_e( 'Set membership unpaid', 'events-made-easy' ); ?></option>
    <option value="stopMembership"><?php esc_html_e( 'Stop membership', 'events-made-easy' ); ?></option>
    <option value="deleteMembers"><?php esc_html_e( 'Delete selected members', 'events-made-easy' ); ?></option>
    <option value="resendPendingMember"><?php esc_html_e( 'Resend the mail for pending members', 'events-made-easy' ); ?></option>
    <option value="resendPaidMember"><?php esc_html_e( 'Resend the mail for paid members', 'events-made-easy' ); ?></option>
    <option value="resendExpirationReminders"><?php esc_html_e( 'Resend the expiration reminder mail', 'events-made-easy' ); ?></option>
    <option value="sendMails"><?php esc_html_e( 'Send generic email to selected persons', 'events-made-easy' ); ?></option>
    <option value="memberMails"><?php esc_html_e( 'Send membership related email to selected members', 'events-made-easy' ); ?></option>
    <?php endif; ?>
    <option value="pdf"><?php esc_html_e( 'PDF output', 'events-made-easy' ); ?></option>
    <option value="html"><?php esc_html_e( 'HTML output', 'events-made-easy' ); ?></option>
    </select>
    <span id="span_sendmails">
<?php
    esc_html_e( 'Send emails to members upon changes being made?', 'events-made-easy' );
    echo eme_ui_select_binary( 1, 'send_mail' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select()
?>
    </span>
    <span id="span_trashperson">
<?php
    esc_html_e( 'Move corresponding persons to the trash bin?', 'events-made-easy' );
    echo eme_ui_select_binary( 0, 'trash_person' ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select()
?>
    </span>
    <span id="span_membermailtemplate">
    <?php echo eme_ui_select_key_value( '', 'membermail_template_subject', $membertemplates, 'id', 'name', __( 'Select a subject template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    <?php echo eme_ui_select_key_value( '', 'membermail_template', $membertemplates, 'id', 'name', __( 'Please select a body template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    </span>
    <span id="span_pdftemplate">
    <?php echo eme_ui_select_key_value( '', 'pdf_template_header', $pdftemplates, 'id', 'name', __( 'Select an optional header template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    <?php echo eme_ui_select_key_value( '', 'pdf_template', $pdftemplates, 'id', 'name', __( 'Please select a template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    <?php echo eme_ui_select_key_value( '', 'pdf_template_footer', $pdftemplates, 'id', 'name', __( 'Select an optional footer template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    </span>
    <span id="span_htmltemplate">
    <?php echo eme_ui_select_key_value( '', 'html_template_header', $htmltemplates, 'id', 'name', __( 'Select an optional header template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    <?php echo eme_ui_select_key_value( '', 'html_template', $htmltemplates, 'id', 'name', __( 'Please select a template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    <?php echo eme_ui_select_key_value( '', 'html_template_footer', $htmltemplates, 'id', 'name', __( 'Select an optional footer template', 'events-made-easy' ), 1 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select() ?>
    </span>
    <button id="MembersActionsButton" class="button-secondary action"><?php esc_html_e( 'Apply', 'events-made-easy' ); ?></button>
    <?php eme_rightclickhint(); ?>
    </form>
    </div>
<?php
    $extrafields_arr          = [];
    $extrafieldnames_arr      = [];
    $extrafieldsearchable_arr = [];
    if ( get_option( 'eme_members_show_people_info' ) ) {
        $formfields = eme_get_formfields( '', 'members,people,generic' );
    } else {
        $formfields = eme_get_formfields( '', 'members,generic' );
    }
    if ( ! empty( $formfields ) ) {
        $extrafields_arr[]          = 'SEPARATOR';
        $extrafieldnames_arr[]      = __('Member fields','events-made-easy');
        $extrafieldsearchable_arr[] = 0;
        foreach ( $formfields as $formfield ) {
            $extrafields_arr[]      = $formfield['field_id'];
            $extrafieldnames_arr[]  = str_replace(',','&sbquo;',eme_translate( $formfield['field_name'] ));
            $extrafieldsearchable_arr[] = $formfield['searchable'];
        }
    }
    // these 2 values are used as data-fields to the container-div, and are used by the js to create extra columns
    $extrafields          = join( ',', $extrafields_arr );
    $extrafieldnames      = join( ',', $extrafieldnames_arr );
    $extrafieldsearchable = join( ',', $extrafieldsearchable_arr );
?>
    <div id="MembersTableContainer" data-extrafields='<?php echo esc_attr( $extrafields ); ?>' data-extrafieldnames='<?php echo esc_attr( $extrafieldnames ); ?>' data-extrafieldsearchable='<?php echo esc_attr( $extrafieldsearchable ); ?>'></div>
<?php
}

function eme_render_members_searchfields( $limit_to_group = 0, $group_to_edit = [] ) {
    $eme_member_status_array = eme_member_status_array();
    $memberships             = eme_get_memberships();
    $value                   = '';
    $search_terms            = [];
    if ( ! empty( $group_to_edit ) ) {
        $edit_group   = 1;
        $id_prefix = "edit_";
        $search_terms = $group_to_edit['search_terms'];
    } else {
        $edit_group = 0;
        $id_prefix = "";
        if ($limit_to_group) {
            $tmp_group = eme_get_group($limit_to_group);
            $search_terms = $tmp_group['search_terms'];
        }
    }

    if ($limit_to_group) {
        echo '<input type="hidden" name="search_groups" id="'.esc_attr($id_prefix).'search_groups" value="' . esc_attr($limit_to_group) . '">';
        // currently we don't show the other filters anymore (double id's, need to fix that first)
        //return;
    }

    if ( $edit_group ) {
        echo '<tr><td>' . esc_html__( 'Select memberships', 'events-made-easy' ) . '</td><td>';
    }
    if ( isset( $search_terms['search_membershipids'] ) ) {
        $value = $search_terms['search_membershipids'];
    } else {
        $value = '';
    }
    $extra_attributes = ' data-placeholder="' . esc_attr__( 'Filter on membership', 'events-made-easy' ) . '"';
    echo eme_ui_multiselect_key_value( $value, 'search_membershipids', $memberships, 'membership_id', 'name', 5, '', 0, 'eme_snapselect', $extra_attributes, id_prefix: $id_prefix ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect_key_value()
    if ( $edit_group ) {
        echo '</td></tr><tr><td>' . esc_html__( 'Select member status', 'events-made-easy' ) . '</td><td>';
    }
    if ( isset( $search_terms['search_memberstatus'] ) ) {
        $value = $search_terms['search_memberstatus'];
    } else {
        $value = '';
    }
    $extra_attributes = ' data-placeholder="' . esc_attr__( 'Filter on member status', 'events-made-easy' ) . '"';
    echo eme_ui_multiselect( $value, 'search_memberstatus', $eme_member_status_array, 5, '', 0, 'eme_snapselect', $extra_attributes, id_prefix: $id_prefix ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_multiselect()
    if ( $edit_group ) {
        echo '</td></tr><tr><td>' . esc_html__( 'Filter on person', 'events-made-easy' ) . '</td><td>';
    }
    if ( isset( $search_terms['search_person'] ) ) {
        $value = $search_terms['search_person'];
    } else {
        $value = '';
    }
    echo '<input type="search" value="' . esc_attr($value) . '" name="search_person" id="'.esc_attr($id_prefix).'search_person" placeholder="' . esc_attr__( 'Filter on person', 'events-made-easy' ) . '" class="eme_searchfilter" size=15>';

    if ( $edit_group ) {
        echo '</td></tr><tr><td>' . esc_html__( 'Filter on member ID', 'events-made-easy' ) . '</td><td>';
    }
    if ( isset( $search_terms['search_memberid'] ) ) {
        $value = $search_terms['search_memberid'];
    } else {
        $value = '';
    }
    echo '<input type="number" value="' . esc_attr($value) . '" name="search_memberid" id="'.esc_attr($id_prefix).'search_memberid" placeholder="' . esc_attr__( 'Filter on member ID', 'events-made-easy' ) . '" class="eme_searchfilter" size=15>';
    echo '<input type="search" name="search_paymentid" id="'.esc_attr($id_prefix).'search_paymentid" placeholder="' . esc_attr__( 'Filter on payment id', 'events-made-easy' ) . '" class="eme_searchfilter">';
    echo '<input type="search" name="search_pg_pid" id="'.esc_attr($id_prefix).'search_pg_pid" placeholder="' . esc_attr__( 'Filter on payment GW id', 'events-made-easy' ) . '" class="eme_searchfilter" size=15>';

    $formfields_searchable = eme_get_searchable_formfields( 'members', 1 );
    if ( ! empty( $formfields_searchable ) ) {
        if ( $edit_group ) {
            echo '</td></tr><tr><td>' . esc_html__( 'Custom field filters', 'events-made-easy' ) . '</td><td>';
        }
        eme_render_customfield_filter_rows( $formfields_searchable, $search_terms, $id_prefix );
    }
}

function eme_get_sql_members_searchfields( $search_terms, $count = 0, $memberids_only = 0, $peopleids_only = 0, $emails_only = 0, $where_arr = [] ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $people_table      = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $answers_table     = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;

    $formfields_searchable = eme_get_searchable_formfields( 'members', 1 );

    $limit   = eme_get_ftable_limit();
    $orderby = eme_get_ftable_orderby();
    if (preg_match('/membership_name/', $orderby ) ) {
        $orderby = str_replace( 'membership_name', 'memberships.name', $orderby );
        $membership_join = "LEFT JOIN $memberships_table AS memberships ON members.membership_id=memberships.membership_id";
    } else {
        $membership_join = "";
    }
    $people_join = "LEFT JOIN $people_table AS people ON members.person_id=people.person_id";
    if ( ! empty( $search_terms['search_person'] ) ) {
        $like = '%' . $wpdb->esc_like( trim( $search_terms['search_person'] ) ) . '%';
        $where_arr[]   = $wpdb->prepare("(people.lastname LIKE %s OR people.firstname LIKE %s OR people.email LIKE %s)", $like, $like, $like);
    }

    $used_field_id = intval( $search_terms['used_field_id'] ?? 0 );
    if ( $used_field_id ) {
        $where_arr[] = $wpdb->prepare( "members.member_id IN (SELECT related_id FROM $answers_table WHERE type='member' AND field_id=%d)", $used_field_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    if ( ! empty( $search_terms['search_groups'] ) && is_numeric( $search_terms['search_groups'] ) ) {
        $tmp_group = eme_get_group($search_terms['search_groups'] );
        if ( $tmp_group['type'] == "dynamic_members" ) {
            $person_ids_arr = eme_get_groups_person_ids($search_terms['search_groups'] );
            if ( ! empty( $person_ids_arr ) ) {
                $ids_arr_int = array_map('intval', $person_ids_arr);
                $placeholders = implode(',', array_fill(0, count($ids_arr_int), '%d'));
                $where_arr[] = $wpdb->prepare( "people.person_id IN ($placeholders)", ...$ids_arr_int );
            }
        }
    }

    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        $wp_id          = get_current_user_id();
        $member_ids_arr = eme_get_memberids_by_wpid( $wp_id );
        if ( empty( $member_ids_arr ) ) {
            $where_arr[] = '(members.member_id = -1)';
        } else {
            $ids_arr_int = array_map('intval', $member_ids_arr);
            $placeholders = implode(',', array_fill(0, count($ids_arr_int), '%d'));
            $where_arr[] = $wpdb->prepare( "(members.member_id IN ($placeholders))", ...$ids_arr_int ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }
    } elseif ( ! empty( $search_terms['search_memberid'] ) ) {
        $where_arr[] = $wpdb->prepare( "(members.member_id = %d)", intval( $search_terms['search_memberid'] ) );
    }
    if ( ! empty( $search_terms['search_membershipids'] ) && eme_is_integer_array( $search_terms['search_membershipids'] ) ) {
        $ids_arr_int = array_map('intval', $search_terms['search_membershipids']);
        $placeholders = implode(',', array_fill(0, count($ids_arr_int), '%d'));
        $where_arr[] = $wpdb->prepare( "(members.membership_id IN ($placeholders))", ...$ids_arr_int ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }
    if ( ! empty( $search_terms['search_memberstatus'] ) && eme_is_integer_array( $search_terms['search_memberstatus'] ) ) {
        $ids_arr_int = array_map('intval', $search_terms['search_memberstatus']);
        $placeholders = implode(',', array_fill(0, count($ids_arr_int), '%d'));
        $where_arr[] = $wpdb->prepare( "(members.status IN ($placeholders))", ...$ids_arr_int ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }
    if ( ! empty( $search_terms['search_paymentid'] ) ) {
        $where_arr[] = $wpdb->prepare( "(payment_id = %d)", intval( $search_terms['search_paymentid'] ) );
    }
    if ( ! empty( $search_terms['search_pg_pid'] ) ) {
        $like = '%' . $wpdb->esc_like( $search_terms['search_pg_pid'] ) . '%';
        $where_arr[]   = $wpdb->prepare("pg_pid LIKE %s", $like );
    }

    // custom field filters: each row is an independent, AND'd EXISTS condition
    $legacy_has_value    = isset( $search_terms['search_customfields'] ) && $search_terms['search_customfields'] !== '';
    $legacy_has_fieldids = ! empty( $search_terms['search_customfieldids'] ) && is_array( $search_terms['search_customfieldids'] ) && ! isset( $search_terms['search_customfieldvalues'] );

    $cf_ids   = $search_terms['search_customfieldids'] ?? [];
    $cf_vals  = $search_terms['search_customfieldvalues'] ?? [];
    $cf_exact = $search_terms['search_customfieldexact'] ?? [];

    if ( ! empty( $formfields_searchable ) && ( $legacy_has_value || $legacy_has_fieldids ) ) {
        $legacy_value     = $search_terms['search_customfields'] ?? '';
        $legacy_field_ids = $legacy_has_fieldids
            ? array_map( 'intval', $search_terms['search_customfieldids'] )
            : array_map( 'intval', wp_list_pluck( $formfields_searchable, 'field_id' ) );

        if ( count( $legacy_field_ids ) <= 1 ) {
            // 0 or 1 field: OR-of-one-thing is lossless, convert into the shared per-row shape below
            $cf_ids   = $legacy_field_ids;
            $cf_vals  = array_fill( 0, count( $legacy_field_ids ), $legacy_value );
            $cf_exact = array_fill( 0, count( $legacy_field_ids ), ! empty( $search_terms['search_exactmatch'] ) ? 1 : 0 );
        } else {
            // 2+ fields: legacy semantics is OR-across-fields, which the AND-across-rows loop below
            // can't express — build that one OR'd condition directly instead, then skip the shared loop
            $cmp_sql = $legacy_value === ''
                ? "answer = ''"
                : ( ! empty( $search_terms['search_exactmatch'] )
                ? $wpdb->prepare( 'answer = %s', $legacy_value )
                : $wpdb->prepare( 'answer LIKE %s', '%' . $wpdb->esc_like( $legacy_value ) . '%' ) );
            $placeholders = implode( ',', array_fill( 0, count( $legacy_field_ids ), '%d' ) );
            $where_arr[]  = $wpdb->prepare( "EXISTS (SELECT 1 FROM $answers_table WHERE related_id=members.member_id AND type='member' AND field_id IN ($placeholders) AND $cmp_sql)", ...$legacy_field_ids ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $cf_ids = [];
        }
    }

    // shared per-row loop — handles new-format submissions as-is, and the 0-1-field legacy conversion above
    if ( ! empty( $formfields_searchable ) && is_array( $cf_ids ) && ! empty( $cf_ids ) ) {
        $searchable_ids = array_map( 'intval', wp_list_pluck( $formfields_searchable, 'field_id' ));
        foreach ( $cf_ids as $idx => $field_id ) {
            $field_id = intval( $field_id );
            if ( ! $field_id || ! in_array( $field_id, $searchable_ids, true ) ) {
                continue; // ignore empty/unselected rows and non-searchable fields
            }
            $value = isset( $cf_vals[ $idx ] ) ? trim( (string) $cf_vals[ $idx ] ) : '';
            if ( $value === '' ) {
                $where_arr[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM $answers_table WHERE related_id=members.member_id AND type='member' AND field_id=%d AND answer='')", $field_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            } elseif ( ! empty( $cf_exact[ $idx ] ) ) {
                $where_arr[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM $answers_table WHERE related_id=members.member_id AND type='member' AND field_id=%d AND answer=%s)", $field_id, $value ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            } else {
                $where_arr[] = $wpdb->prepare( "EXISTS (SELECT 1 FROM $answers_table WHERE related_id=members.member_id AND type='member' AND field_id=%d AND answer LIKE %s)", $field_id, '%' . $wpdb->esc_like( $value ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
        }
    }

    $where_arr = eme_array_remove_empty_elements($where_arr);
    if ( ! empty( $where_arr ) ) {
        $where = 'WHERE ' . join( ' AND ', $where_arr );
    } else {
        $where = '';
    }

    // GROUP_CONCAT purely for the FIELD_x display/sort columns now — filtering happens above
    $group_concat_sql = '';
    foreach ( $formfields_searchable as $formfield ) {
        if ( ! ( $memberids_only || $peopleids_only || $emails_only ) ) {
            $field_id          = intval( $formfield['field_id'] );
            $group_concat_sql .= "GROUP_CONCAT(CASE WHEN field_id = $field_id THEN answer END) AS 'FIELD_$field_id',"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $field_id is intval-sanitized database value
        }
    }

    $sql_join = "
       LEFT JOIN (SELECT $group_concat_sql related_id FROM $answers_table
         WHERE related_id>0 AND type='member'
         GROUP BY related_id
        ) ans
       ON members.member_id=ans.related_id";

    if ( $count ) {
        $sql = "SELECT COUNT(*) FROM $members_table AS members $people_join $membership_join $sql_join $where";
    } elseif ( $memberids_only ) {
        $sql = "SELECT members.member_id FROM $members_table AS members $people_join $membership_join $sql_join $where $orderby";
    } elseif ( $peopleids_only ) {
        $sql = "SELECT people.person_id FROM $members_table AS members $people_join $membership_join $sql_join $where $orderby";
    } elseif ( $emails_only ) {
        $sql = "SELECT people.email FROM $members_table AS members $people_join $membership_join $sql_join $where $orderby";
    } else {
        $sql = "SELECT members.*, people.lastname, people.firstname, people.email, people.birthdate, people.birthplace, people.address1, people.address2, people.zip, people.city, people.state_code, people.country_code, people.wp_id
            FROM $members_table AS members $people_join $membership_join $sql_join $where $orderby $limit";
    }
    return $sql;
}

function eme_manage_members_layout( $message ) {
    global $plugin_page;

    $memberships     = eme_get_memberships();
?>
<div class="wrap nosubsub">
<div id="poststuff">
    <h1 style="padding: 0;"></h1> <!-- empty h1 to anchor any (admin) notices to, these are rendered by WP js below the first h1 -->
    <?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message already escaped ?>
    <?php
        $used_field_id = intval( $_GET['used_field_id'] ?? 0 );
        eme_render_used_field_notice($used_field_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message already escaped
    ?>

    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
        <h1><?php esc_html_e( 'Add a new member', 'events-made-easy' ); ?></h1>
        <div class="wrap">
        <?php if ( ! empty( $memberships ) ) { ?>
        <form id="members-filter" method="post" action="<?php echo esc_url( admin_url( "admin.php?page=$plugin_page" ) ); ?>">
            <input type="hidden" name="eme_admin_action" value="add_member">
<?php
    wp_nonce_field( 'eme_admin', 'eme_admin_nonce' );
    echo eme_ui_select_key_value( '', 'membership_id', $memberships, 'membership_id', 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML helper
?>
            <input type="submit" class="button-primary" name="submit" value="<?php esc_attr_e( 'Add member', 'events-made-easy' ); ?>">
        </form>
        </div>
<?php
    } else {
        esc_html_e( 'No memberships defined yet!', 'events-made-easy' );
    }
?>
    <?php endif; ?>

        <h1><?php esc_html_e( 'Manage members', 'events-made-easy' ); ?></h1>

<?php
    eme_render_member_table_and_filters();
?>

</div>
</div>
<?php
}

function eme_manage_memberships_layout( $message ) {
    global $plugin_page;

?>
    <div class="wrap nosubsub">
    <div id="poststuff">
    <h1 style="padding: 0;"></h1> <!-- empty h1 to anchor any (admin) notices to, these are rendered by WP js below the first h1 -->

    <?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message already escaped ?>

    <div class="eme-tabs">
    <div class="eme-tab" data-tab="tab-memberships"><?php esc_html_e( 'Memberships', 'events-made-easy' ); ?></div>
    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
    <div class="eme-tab" data-tab="tab-stats"><?php esc_html_e( 'Statistics', 'events-made-easy' ); ?></div>
    <?php endif; ?>
    </div>

    <!-- ==================== MEMBERSHIPS TAB ==================== -->
    <div class="eme-tab-content" id="tab-memberships">
    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
        <h1><?php esc_html_e( 'Add a new membership definition', 'events-made-easy' ); ?></h1>
        <div class="wrap">
        <form id="memberships-filter" method="post" action="<?php echo esc_url( admin_url( "admin.php?page=$plugin_page" ) ); ?>">
            <?php wp_nonce_field( 'eme_admin', 'eme_admin_nonce' ); ?>
            <input type="hidden" name="eme_admin_action" value="add_membership">
            <input type="submit" class="button-primary" name="submit" value="<?php esc_html_e( 'Add membership', 'events-made-easy' ); ?>">
        </form>
        </div>
    <?php endif; ?>

    <h1><?php esc_html_e( 'Manage memberships', 'events-made-easy' ); ?></h1>
    <?php
        $used_field_id = intval( $_GET['used_field_id'] ?? 0 );
        eme_render_used_field_notice($used_field_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- message already escaped
    ?>

    <div class="bulkactions">
    <form id='memberships-form' action="#" method="post">
    <?php wp_nonce_field( 'eme_admin', 'eme_admin_nonce' ); ?>
    <select id="eme_admin_action_memberships" name="eme_admin_action_memberships">
    <option value="" selected="selected"><?php esc_html_e( 'Bulk Actions', 'events-made-easy' ); ?></option>
    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
    <option value="deleteMemberships"><?php esc_html_e( 'Delete selected memberships', 'events-made-easy' ); ?></option>
    <?php endif; ?>
    </select>
    <button id="MembershipsActionsButton" class="button-secondary action"><?php esc_html_e( 'Apply', 'events-made-easy' ); ?></button>
    <?php eme_rightclickhint(); ?>
    </form>
    </div>
<?php
    $extrafields_arr          = [];
    $extrafieldnames_arr      = [];
    $extrafieldsearchable_arr = [];
    $formfields               = eme_get_formfields( '', 'memberships' );
    if ( ! empty( $formfields ) ) {
        $extrafields_arr[]          = 'SEPARATOR';
        $extrafieldnames_arr[]      = __('Membership fields','events-made-easy');
        $extrafieldsearchable_arr[] = 0;
        foreach ( $formfields as $formfield ) {
            $extrafields_arr[]          = $formfield['field_id'];
            $extrafieldnames_arr[]      = str_replace(',','&sbquo;',eme_translate( $formfield['field_name'] ));
            $extrafieldsearchable_arr[] = $formfield['searchable'];
        }
    }
    // these 2 values are used as data-fields to the container-div, and are used by the js to create extra columns
    $extrafields          = join( ',', $extrafields_arr );
    $extrafieldnames      = join( ',', $extrafieldnames_arr );
    $extrafieldsearchable = join( ',', $extrafieldsearchable_arr );
?>
    <div id="MembershipsTableContainer" data-extrafields='<?php echo esc_attr( $extrafields ); ?>' data-extrafieldnames='<?php echo esc_attr( $extrafieldnames ); ?>' data-extrafieldsearchable='<?php echo esc_attr( $extrafieldsearchable ); ?>'></div>
    </div>

    <!-- ==================== STATISTICS TAB ==================== -->
    <?php if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) : ?>
    <div class="eme-tab-content" id="tab-stats">
    <h1><?php esc_html_e( 'Membership statistics', 'events-made-easy' ); ?></h1>
    <?php $memberships = eme_get_memberships(); ?>
    <?php if ( empty( $memberships ) ) : ?>
        <p><?php esc_html_e( 'There are no memberships yet.', 'events-made-easy' ); ?></p>
    <?php else : ?>
        <select id="eme_membership_stats_ids" multiple class="eme_snapselect" data-select-all-option="true">
        <?php foreach ( $memberships as $membership ) : ?>
            <option value="<?php echo esc_attr( $membership['membership_id'] ); ?>" selected="selected"><?php echo esc_html( $membership['name'] ); ?></option>
        <?php endforeach; ?>
        </select>
        <button type="button" id="MembershipStatsButton" class="button-primary"><?php esc_html_e( 'Show statistics', 'events-made-easy' ); ?></button>
        <div id="MembershipStatsContainer" style="padding-top: 10px;"></div>
    <?php endif; ?>
    </div>
    <?php endif; ?>
    </div>
    </div>
<?php
}

function eme_fake_member( $membership ) {
    $member = eme_member_from_form( $membership );
    // indicate a negative person ID, so we can check on that later on if needed
    $member['person_id'] = -1;
    return $member;
}

function eme_member_from_form( $membership ) {
    $member                  = eme_new_member();
    $member['member_id']     = 0;
    $membership_id           = $membership['membership_id'];
    $member['membership_id'] = $membership_id;

    $member['extra_charge'] = eme_store_member_answers( $member, 0 );

    $dcodes_entered = [];
    if ( isset( $_POST['members'] ) ) {
        foreach ( wp_unslash( $_POST['members'][ $membership_id ] ) as $key => $value ) {
            if ( preg_match( '/^DISCOUNT/', $key ) ) {
                $dcode_entered = eme_sanitize_request( $value );
                if ( ! empty( $value ) ) {
                    $dcodes_entered[] = $dcode_entered;
                }
            }
        }
    }

    $member['dcodes_entered'] = $dcodes_entered;
    $calc_discount            = eme_member_discount( $membership, $member );
    $member['discount']       = $calc_discount['discount'];
    $member['dcodes_used']    = $calc_discount['dcodes_used'];
    $member['discountids']    = $calc_discount['discountids'];
    $member['dgroupid']       = $calc_discount['dgroupid'];

    return $member;
}

function eme_calc_price_fake_member( $membership ) {
    $member = eme_fake_member( $membership );
    return eme_get_total_member_price( $member );
}

add_action( 'wp_ajax_eme_calc_memberprice', 'eme_calc_memberprice_ajax' );
add_action( 'wp_ajax_nopriv_eme_calc_memberprice', 'eme_calc_memberprice_ajax' );
function eme_calc_memberprice_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );
    if ( isset( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
    }
    if ( isset( $_POST['member_id'] ) ) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        $member        = eme_get_member( intval( $_POST['member_id'] ) );
        $membership_id = $member['membership_id'];
    }
    if ( ! $membership_id ) {
        echo wp_json_encode( [ 'total' => '' ] );
        return;
    }
    $membership = eme_get_membership( $membership_id );
    if ( ! $membership ) {
        echo wp_json_encode( [ 'total' => '' ] );
        return;
    }
    $total  = eme_calc_price_fake_member( $membership );
    $cur    = $membership['properties']['currency'];
    $result = eme_localized_price( $total, $cur );
    echo wp_json_encode( [ 'total' => $result ] );
    wp_die();
}

add_action( 'wp_ajax_eme_calc_memberprice_detail', 'eme_calc_memberprice_detail_ajax' );
add_action( 'wp_ajax_nopriv_eme_calc_memberprice_detail', 'eme_calc_memberprice_detail_ajax' );
function eme_calc_memberprice_detail_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );
    if ( isset( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
    }
    if ( isset( $_POST['member_id'] ) ) {
        check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        $member        = eme_get_member( intval( $_POST['member_id'] ) );
        $membership_id = $member['membership_id'];
    }
    if ( ! $membership_id ) {
        echo wp_json_encode( [ 'total' => '' ] );
        return;
    }
    $membership = eme_get_membership( $membership_id );
    if ( ! $membership ) {
        echo wp_json_encode( [ 'total' => '' ] );
        return;
    }
    $total  = eme_calc_price_fake_member( $membership );
    $cur    = $membership['properties']['currency'];
    $result = "";
    $pgs    = eme_configured_pgs_descriptions();
    if ($total > 0) {
        foreach ( $pgs as $pg => $value ) {
            if ( isset($membership['properties']['payment_gateways']) && in_array($pg, $membership['properties']['payment_gateways']) ) {
                $charge = eme_payment_gateway_extra_charge( $total, $pg);
                $new_total = eme_localized_price( $total + $charge, $cur );
                $result .= "$value: $new_total<br>";
            }
        }
    } else {
        $result .= eme_localized_price( $total, $cur );
    }

    echo wp_json_encode( [ 'total' => $result ] );
    wp_die();
}

add_action( 'wp_ajax_eme_dyndata_familymember', 'eme_dyndata_familymember_ajax' );
add_action( 'wp_ajax_nopriv_eme_dyndata_familymember', 'eme_dyndata_familymember_ajax' );
function eme_dyndata_familymember_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    header( 'Content-type: application/json; charset=utf-8' );
    if ( isset( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
    } else {
        return;
    }
    $count      = intval( $_POST['familycount'] ?? 0 );
    $form_html  = '';
    $membership = eme_get_membership( $membership_id );
    if ( ! eme_is_empty_string( $membership['properties']['familymember_form_text'] ) ) {
        $format = $membership['properties']['familymember_form_text'];
    } else {
        $format = eme_get_template_format( $membership['properties']['familymember_form_tpl'] );
    }
    if ( eme_is_empty_string( $format ) ) {
        $format = "<table class='eme-rsvp-form'>
            <tr><th scope='row'>" . esc_html__( 'Last name', 'events-made-easy' ) . "*:</th><td>#_LASTNAME</td></tr>
            <tr><th scope='row'>" . esc_html__( 'First name', 'events-made-easy' ) . "*:</th><td>#REQ_FIRSTNAME</td></tr>
            <tr><th scope='row'>" . esc_html__( 'Email', 'events-made-easy' ) . "*:</th><td>#_EMAIL</td></tr>
            </table>
";
    }
    for ( $i = 1;$i <= $count;$i++ ) {
        $form_html .= eme_replace_membership_familyformfields_placeholders( $format, $i );
    }
    echo wp_json_encode( [ 'Result' => do_shortcode( $form_html ) ] );
    wp_die();
}

add_action( 'wp_ajax_eme_dyndata_member', 'eme_dyndata_member_ajax' );
add_action( 'wp_ajax_nopriv_eme_dyndata_member', 'eme_dyndata_member_ajax' );
function eme_dyndata_member_ajax() {
    // has an extra frontend nonce set (even if executed in the backend)
    check_ajax_referer( 'eme_frontend', 'eme_frontend_nonce' );

    // the backend forms post an admin nonce, the frontend forms don't: without it this is a frontend
    // request, whatever the (forgeable) referer says
    if ( ! isset( $_POST['eme_admin_nonce'] ) ) {
        eme_mark_frontend_request();
    }

    header( 'Content-type: application/json; charset=utf-8' );
    $membership_id = 0;
    if ( ! empty( $_POST['membership_id'] ) ) {
        $membership_id = intval( $_POST['membership_id'] );
    }

    if ( ! empty( $_POST['member_id'] ) ) {
        if (eme_is_admin_request()) {
            check_admin_referer( 'eme_admin', 'eme_admin_nonce' );
        }
        if ( ! current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            wp_die();
        }
        $member        = eme_get_member( intval( $_POST['member_id'] ) );
        $membership_id = $member['membership_id'];
    } else {
        $member = [];
    }

    $form_html = '';
    if ( $membership_id ) {
        $membership = eme_get_membership( $membership_id );
        if ( empty( $member ) ) {
            $member = eme_fake_member( $membership );
        }
        if ( isset( $membership['properties']['dyndata'] ) ) {
            $conditions = $membership['properties']['dyndata'];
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
                    $group_person = eme_get_usable_person_by_post( current_user_can( get_option( 'eme_cap_edit_members' ) ) );
                    $group_names  = $group_person ? eme_get_persongroup_names( $group_person['person_id'] ) : [];
                    $entered_val  = join( ',', array_map( 'esc_html', $group_names ) );
                } else {
                    // indicate "1" to make sure the answers are taken from the POST, and not from the existing member
                    $entered_val = eme_replace_member_placeholders( $condition['field'], $membership, $member, 'html', '', 1 );
                }

                if ( $condition['condition'] == 'eq' && $entered_val == $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'ne' && $entered_val != $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'contains' && strpos( $entered_val, $condition['condval'] ) !== false ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'notcontains' && strpos( $entered_val, $condition['condval'] ) === false ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'incsv' && ( in_array( $condition['condval'], explode( ',', $entered_val ) ) || in_array( $condition['condval'], explode( ', ', $entered_val ) ) ) ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'notincsv' && ! ( in_array( $condition['condval'], explode( ',', $entered_val ) ) || in_array( $condition['condval'], explode( ', ', $entered_val ) ) ) ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
                if ( $condition['condition'] == 'lt' && $entered_val < $condition['condval'] ) {
                    $template   = eme_get_template_format( $condition['template_id'] );
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_header'] ) );
                    if ( $condition['repeat'] ) {
                        $entered_val          = intval( $entered_val );
                        $condition['condval'] = intval( $condition['condval'] );
                        for ( $i = $entered_val;$i < $condition['condval'];$i++ ) {
                            $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping, $i - $entered_val );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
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
                            $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping, $i - $condition['condval'] );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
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
                            $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping, $i - $condition['condval'] );
                        }
                    } else {
                        $form_html .= eme_replace_dynamic_membership_formfields_placeholders( $membership, $member, $template, $grouping );
                    }
                    $form_html .= eme_replace_generic_placeholders( eme_get_template_format( $condition['template_id_footer'] ) );
                }
            }
        }
    }
    echo wp_json_encode( [ 'Result' => do_shortcode( $form_html ) ] );
    wp_die();
}

function eme_get_member_post_answers( $member, $include_dynamicdata = 1, $original_post_memberdata=[] ) {
    $answers = [];
    $membership_id = $member['membership_id'];

    // do the dynamic answers if any
    // this is a little tricky: dynamic answers are in fact grouped by a seat condition when filled out, and there can be more than 1 of the same group
    // so we need a little more looping here ...
    if ( $include_dynamicdata && isset( $_POST['dynamic_member'][ $membership_id ] ) ) {
        foreach ( wp_unslash( $_POST['dynamic_member'][ $membership_id ] ) as $group_id => $group_value ) {
            foreach ( $group_value as $occurence_id => $occurence_value ) {
                foreach ( $occurence_value as $key => $value ) {
                    if ( preg_match( '/^FIELD(\d+)$/', $key, $matches ) ) {
                        $field_id = intval( $matches[1] );
                        // we don't store the field ids seen here, reason: you can and are allowed to use the same fields in the main form and in dynamic fields too
                        $formfield = eme_get_formfield( $field_id );
                        if ( ! empty( $formfield ) ) {
                            // for multivalue fields like checkbox, the value is in fact an array
                            // to store it, we make it a simple "multi" string using eme_convert_array2multi, so later on when we need to parse the values
                            // (when editing a member), we can re-convert it to an array with eme_convert_multi2array (see eme_formfields.php)
                            // for extra_charge fields that return an array, verify the values
                            if ( $formfield['extra_charge'] && eme_is_multifield( $formfield['field_type'] ) ) {
                                if (!is_array($value)) {
                                    $values  = [ $value ];
                                } else {
                                    $values  = $value;
                                }
                                if ( ! empty( array_diff( $values, eme_convert_multi2array( $formfield['field_values'] ) ) ) ) {
                                    // values found that are not defined: use the max!
                                    $value = max( eme_convert_multi2array( $formfield['field_values'] ) );
                                }
                            }

                            if ( is_array( $value ) ) {
                                $value = eme_convert_array2multi( $value );
                            }
                            if ( $formfield['field_type'] == 'time_js' ) {
                                $value = eme_convert_localized_time( $formfield['field_attributes'], eme_sanitize_request( $value ) );
                            } else {
                                $value = eme_sanitize_request( $value );
                            }
                            //         type varchar(20) DEFAULT NULL,
                            //         related_id mediumint(9) DEFAULT 0,

                            if ($formfield['field_purpose'] == 'people') {
                                $type = 'person';
                                $related_id = $member['person_id'] ?? 0;
                            } else {
                                $type = 'member';
                                $related_id = $member['member_id'] ?? 0;
                            }
                            // some extra fields are added, so people can use these to check things: field_name, field_purpose, extra_charge (also used in code), grouping_id and occurence_id
                            $answer    = [
                                'field_name'    => $formfield['field_name'],
                                'field_id'      => $field_id,
                                'field_purpose' => $formfield['field_purpose'],
                                'extra_charge'  => $formfield['extra_charge'],
                                'answer'        => $value,
                                'grouping_id'   => $group_id,
                                'occurence_id'  => $occurence_id,
                                'eme_grouping'  => $group_id,
                                'occurence'     => $occurence_id,
                                'type'          => $type,
                                'related_id'    => $related_id,
                            ];
                            $answers[] = $answer;
                        }
                    }
                }
            }
        }
    }


    $fields_seen = [];
    // for family members, we check the entry per family member too
    if ( ! empty( $member['related_member_id'] ) ) {
        foreach ( $original_post_memberdata as $key => $value ) {
            if ( preg_match( '/^FIELD(\d+)$/', $key, $matches ) ) {
                $field_id = intval( $matches[1] );
                // keep the found field id, so we have it for the family member if it is present (and won't take it from the parent)
                $fields_seen[] = $field_id;
                $formfield = eme_get_formfield( $field_id );
                if ( ! empty( $formfield ) ) {
                    // for multivalue fields like checkbox, the value is in fact an array
                    // to store it, we make it a simple "multi" string using eme_convert_array2multi, so later on when we need to parse the values
                    // (when editing a booking), we can re-convert it to an array with eme_convert_multi2array (see eme_formfields.php)
                    // for extra_charge fields that return an array, verify the values
                    if ( $formfield['extra_charge'] && eme_is_multifield( $formfield['field_type'] ) ) {
                        if (!is_array($value)) {
                            $values  = [ $value ];
                        } else {
                            $values  = $value;
                        }
                        if ( ! empty( array_diff( $values, eme_convert_multi2array( $formfield['field_values'] ) ) ) ) {
                            // values found that are not defined: use the max!
                            $value = max( eme_convert_multi2array( $formfield['field_values'] ) );
                        }
                    }
                    if ( is_array( $value ) ) {
                        $value = eme_convert_array2multi( $value );
                    }
                    if ( $formfield['field_type'] == 'time_js' ) {
                        $value = eme_convert_localized_time( $formfield['field_attributes'], eme_sanitize_request( $value ) );
                    } else {
                        $value = eme_sanitize_request( $value );
                    }
                    if ($formfield['field_purpose'] == 'people') {
                        $type = 'person';
                        $related_id = $member['person_id'] ?? 0;
                    } else {
                        $type = 'member';
                        $related_id = $member['member_id'] ?? 0;
                    }
                    // some extra fields are added, so people can use these to check things: field_name, field_purpose, extra_charge (also used in code), grouping_id and occurence_id
                    $answer    = [
                        'field_name'    => $formfield['field_name'],
                        'field_id'      => $field_id,
                        'field_purpose' => $formfield['field_purpose'],
                        'extra_charge'  => $formfield['extra_charge'],
                        'answer'        => $value,
                        'grouping_id'   => 0,
                        'occurence_id'  => 0,
                        'eme_grouping'  => 0,
                        'occurence'     => 0,
                        'type'          => $type,
                        'related_id'    => $related_id,
                    ];
                    $answers[] = $answer;
                }
            }
        }
    }
    foreach ( $_POST as $key => $value ) {
        if ( preg_match( '/^FIELD(\d+)$/', $key, $matches ) ) {
            $field_id = intval( $matches[1] );
            // the value was already stored for a family member, so don't do it again
            if (in_array($field_id,$fields_seen))
                continue;
            $formfield = eme_get_formfield( $field_id );
            if ( ! empty( $formfield ) ) {
                // for multivalue fields like checkbox, the value is in fact an array
                // to store it, we make it a simple "multi" string using eme_convert_array2multi, so later on when we need to parse the values
                // (when editing a booking), we can re-convert it to an array with eme_convert_multi2array (see eme_formfields.php)
                // for extra_charge fields that return an array, verify the values
                if ( $formfield['extra_charge'] && eme_is_multifield( $formfield['field_type'] ) ) {
                    if (!is_array($value)) {
                        $values  = [ $value ];
                    } else {
                        $values  = $value;
                    }
                    if ( ! empty( array_diff( $values, eme_convert_multi2array( $formfield['field_values'] ) ) ) ) {
                        // values found that are not defined: use the max!
                        $value = max( eme_convert_multi2array( $formfield['field_values'] ) );
                    }
                }
                if ( is_array( $value ) ) {
                    $value = eme_convert_array2multi( $value );
                }
                if ( $formfield['field_type'] == 'time_js' ) {
                    $value = eme_convert_localized_time( $formfield['field_attributes'], eme_sanitize_request( $value ) );
                } else {
                    $value = eme_sanitize_request( $value );
                }
                if ($formfield['field_purpose'] == 'people') {
                    $type = 'person';
                    $related_id = $member['person_id'] ?? 0;
                } else {
                    $type = 'member';
                    $related_id = $member['member_id'] ?? 0;
                }
                // some extra fields are added, so people can use these to check things: field_name, field_purpose, extra_charge (also used in code), grouping_id and occurence_id
                $answer    = [
                    'field_name'    => $formfield['field_name'],
                    'field_id'      => $field_id,
                    'field_purpose' => $formfield['field_purpose'],
                    'extra_charge'  => $formfield['extra_charge'],
                    'answer'        => $value,
                    'grouping_id'   => 0,
                    'occurence_id'  => 0,
                    'eme_grouping'  => 0,
                    'occurence'     => 0,
                    'type'          => $type,
                    'related_id'    => $related_id,
                ];
                $answers[] = $answer;
            }
        }
    }

    return $answers;
}

function eme_member_answers( $member, $membership, $do_update = 1 ) {
    return eme_store_member_answers( $member, $do_update );
}
function eme_store_member_answers( $member, $do_update = 1, $original_post_memberdata=[] ) {
    global $wpdb;

    $extra_charge   = 0;
    $member_answers = [];
    $person_answers = [];
    $all_answers    = [];
    if ( $do_update ) {
        $member_id = $member['member_id'];
        if ( $member_id > 0 ) {
            $member_answers = eme_get_member_answers( $member_id );
            $person_answers = eme_get_person_answers( $member['person_id'] );
            wp_cache_delete( 'eme_person_answers ' . $member['person_id'] );
            $all_answers = array_merge( $member_answers, $person_answers );
        }
    } else {
        $member_id = 0;
    }
    $person_id = $member['person_id'];

    $answer_ids_seen = [];
    $found_answers   = eme_get_member_post_answers( member: $member, original_post_memberdata: $original_post_memberdata );
    foreach ( $found_answers as $answer ) {
        if ( $answer['extra_charge'] && is_numeric( $answer['answer'] ) ) {
            $extra_charge += $answer['answer'];
        }
        if ( $do_update ) {
            $answer_id = eme_get_answerid( $all_answers, $answer['related_id'], $answer['type'], $answer['field_id'], $answer['eme_grouping'], $answer['occurence'] );
            if ( $answer_id ) {
                eme_update_answer( $answer_id, $answer['answer'] );
                $answer_ids_seen[] = $answer_id;
            } elseif ($answer['related_id']) {
                $answer_id = eme_insert_answer( $answer['type'], $answer['related_id'], $answer['field_id'], $answer['answer'], $answer['grouping_id'], $answer['occurence'] );
            }
        }
    }

    if ( $do_update && $member_id > 0 ) {
        // put the extra charge found in the member
        $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
        $wpdb->update( $members_table, ['extra_charge'=>$extra_charge], ['member_id'=>$member_id] );

        // delete old answer_ids
        foreach ( $all_answers as $answer ) {
            if ( ! in_array( $answer['answer_id'], $answer_ids_seen ) && $answer['type'] == 'member' && $answer['related_id'] == $member_id ) {
                eme_delete_answer( $answer['answer_id'] );
            }
        }
    }
    return $extra_charge;
}

function eme_get_person_ids_from_member_ids( $member_ids ) {
    global $wpdb;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $member_ids_arr = array_map( 'intval', explode( ',', $member_ids ) );
    $placeholders   = implode( ',', array_fill( 0, count( $member_ids_arr ), '%d' ) );
    $prepared_sql   = $wpdb->prepare( "SELECT person_id from $members_table WHERE member_id IN ($placeholders)", ...$member_ids_arr ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_member_answers( $member_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT * FROM $answers_table WHERE related_id=%d AND type='member'", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_nodyndata_member_answers( $member_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT * FROM $answers_table WHERE related_id=%d AND eme_grouping=0 AND type='member'", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_dyndata_member_answers( $member_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT * FROM $answers_table WHERE related_id=%d AND eme_grouping>0 AND type='member' ORDER BY eme_grouping,occurence,field_id", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}
function eme_get_dyndata_member_answer( $member_id, $grouping = 0, $occurence = 0 ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $prepared_sql  = $wpdb->prepare( "SELECT * FROM $answers_table WHERE related_id=%d AND eme_grouping=%d AND occurence=%d AND type='member'", $member_id, $grouping, $occurence ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_delete_member_answers( $member_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $wpdb->delete(
        $answers_table,
        [ 'related_id' => $member_id, 'type' => 'member' ],
        [ '%d', '%s' ]
    );
}
function eme_delete_membership_answers( $membership_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $wpdb->delete(
        $answers_table,
        [ 'related_id' => $membership_id, 'type' => 'membership' ],
        [ '%d', '%s' ]
    );
    wp_cache_delete( "eme_membership_cf $membership_id" );
}

// for backwards compatibility
function eme_get_next_start_date( $membership, $member, $renew_expired = 0 ) {
    return eme_get_start_date( $membership, $member, $renew_expired );
}

// function is only called for new or renew_expired
function eme_get_start_date( $membership, $member, $renew_expired = 0 ) {
    if ( ! $membership ) {
        return;
    }

    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    if ( $membership['type'] == 'rolling' ) {
        if ( $renew_expired ) {
            // expired members that want a renewal? Base it on today
            return $eme_date_obj_now->getDate();
            //} elseif ((empty($member['start_date']) || $member['start_date']=="0000-00-00") && ! empty($member['creation_date'])) {
        } else {
            // new members have an empty start date, so base it on the creation date if set (start date is never set for new members)
            if ( empty( $member['creation_date'] ) ) {
                return $eme_date_obj_now->getDate();
            } else {
                $eme_date_obj = emeExpressiveDate::createFromFormat( 'Y-m-d H:i:s', $member['creation_date'], emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
                // check the return code to make sure we can return something sensible
                if ( $eme_date_obj !== false ) {
                    return $eme_date_obj->getDate();
                } else {
                    return $eme_date_obj_now->getDate();
                }
            }
        }
    } else {
        $base_date_obj = emeExpressiveDate::createFromFormat( 'Y-m-d', $membership['start_date'], emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
        if ( $membership['duration_period'] == 'forever' ) {
            $start_date_obj = $eme_date_obj_now->copy();
        } else {
            $interval       = DateInterval::createFromDateString( $membership['duration_count'] . ' ' . $membership['duration_period'] );
            $start_date_obj = $base_date_obj->copy();
            while ( $start_date_obj < $eme_date_obj_now ) {
                $start_date_obj->add( $interval );
            }
            // Now the next start date will be in the future, but for new or renewing expired members this should be the current period
            // So we take 1 interval of again
            $start_date_obj->sub( $interval );
        }
        // now make sure we don't allow something to start before the actual defined membership start date
        if ( $start_date_obj < $base_date_obj ) {
            return $base_date_obj->getDate();
        } else {
            return $start_date_obj->getDate();
        }
    }
}

function eme_get_next_end_date( $membership, $start_date, $new_member = 0 ) {
    if ( ! $membership ) {
        return;
    }
    if ( $membership['duration_period'] == 'forever' ) {
        return '';
    }

    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    // set at midnight from today
    $eme_date_obj_now->today();
    $base_date_obj    = emeExpressiveDate::createFromFormat( 'Y-m-d', $start_date, emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
    $period_start_obj = $base_date_obj->copy();
    $interval         = DateInterval::createFromDateString( $membership['duration_count'] . ' ' . $membership['duration_period'] );
    $base_date_obj->add( $interval );
    while ( $base_date_obj < $eme_date_obj_now ) {
        $base_date_obj->add( $interval );
        $period_start_obj->add( $interval );
    }
    // for new members, if they get 1 free period, then add another interval
    // the extra free period is only available for memberships with a fixed start date
    if ( $new_member && $membership['type'] == 'fixed' && $membership['properties']['one_free_period'] ) {
        $one_free_period_pct = intval( $membership['properties']['one_free_period_pct'] ?? 0 );
        $grant_free_period   = true;
        if ( $one_free_period_pct > 0 ) {
            // only grant the extra free period once enough of the current period has passed
            $period_days  = intval( $period_start_obj->getDifferenceInDays( $base_date_obj ) );
            $elapsed_days = intval( $period_start_obj->getDifferenceInDays( $eme_date_obj_now ) );
            if ( $period_days > 0 ) {
                $elapsed_pct       = $elapsed_days * 100 / $period_days;
                $grant_free_period = $elapsed_pct >= $one_free_period_pct;
            }
        }
        if ( $grant_free_period ) {
            $base_date_obj->add( $interval );
        }
    }
    return $base_date_obj->getDate();
}

// for CRON
function eme_member_recalculate_status( $member_id = 0 ) {
    global $wpdb;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    // we only recalculate member status if status_automatic=1 and the member has paid
    if ( $member_id ) {
        $sql = $wpdb->prepare( "SELECT a.member_id, a.status, a.start_date, a.end_date, a.properties as memberprops, b.duration_period, b.properties FROM $members_table a LEFT JOIN $memberships_table b ON a.membership_id=b.membership_id WHERE b.status=1 AND a.member_id=%d AND a.status_automatic=1 AND a.paid=1 AND a.related_member_id=0", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    } else {
        $sql = "SELECT a.member_id, a.status, a.start_date, a.end_date, a.properties as memberprops, b.duration_period, b.properties FROM $members_table a LEFT JOIN $memberships_table b ON a.membership_id=b.membership_id WHERE b.status=1 AND a.status_automatic=1 AND a.paid=1 AND a.related_member_id=0"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    $rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    foreach ( $rows as $item ) {
        $properties        = eme_init_membership_props( eme_json_decode_safe( $item['properties'] ) );
        $status_calculated = eme_member_calc_status( $item['start_date'], $item['end_date'], $item['duration_period'], $properties['grace_period'] );
        if ($properties['max_usage_count'] > 0 ) {
            $memberprops = eme_json_decode_safe( $item['memberprops'] );
            if ($memberprops['usage_count'] >= $properties['max_usage_count'] ) {
                $status_calculated = EME_MEMBER_STATUS_EXPIRED;
            }
        }

        if ( $item['status'] != $status_calculated ) {
            $related_member_ids = eme_get_family_member_ids( $item['member_id'] );
            if ( $status_calculated == EME_MEMBER_STATUS_EXPIRED ) {
                // stop member also stops familiy members
                $res = eme_stop_member( $item['member_id'] );
                if ($res) {
                    $member = eme_get_member( $item['member_id'] );
                    eme_email_member_action( $member, 'stopMember' );
                    if ( ! empty( $related_member_ids ) ) {
                        // the family members are also stopped when calling eme_stop_member, but we still need to send the mail
                        foreach ( $related_member_ids as $related_member_id ) {
                            $member = eme_get_member( $related_member_id );
                            eme_email_member_action( $member, 'stopMember' );
                        }
                    }
                }
            } else {
                eme_member_set_status( $item['member_id'], $status_calculated );
                if ( ! empty( $related_member_ids ) ) {
                    foreach ( $related_member_ids as $related_member_id ) {
                        eme_member_set_status( $related_member_id, $status_calculated );
                    }
                }
            }
        }
    }
}

// for CRON
function eme_member_remove_pending() {
    global $wpdb;
    $table            = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql     = $wpdb->prepare( "SELECT member_id,membership_id,creation_date from $table WHERE status=%d", EME_MEMBER_STATUS_PENDING ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $members          = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    foreach ( $members as $member ) {
        $membership = eme_get_membership( $member['membership_id'] );
        if ( ! empty( $membership['properties']['remove_pending_days'] ) ) {
            $datetime = new emeExpressiveDate( $member['creation_date'], EME_TIMEZONE );
            $diff     = $datetime->getDifferenceInDays( $eme_date_obj_now );
            if ( $diff > $membership['properties']['remove_pending_days'] ) {
                eme_delete_member( $member['member_id'] );
            }
        }
    }
}

// for GDPR CRON
function eme_member_anonymize_expired() {
    global $wpdb;
    $table               = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $anonymize_expired_days = get_option( 'eme_gdpr_anonymize_expired_member_days' );
    if ( empty( $anonymize_expired_days ) ) {
        return;
    }

    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $today            = $eme_date_obj_now->getDate();

    $prepared_sql = $wpdb->prepare( "UPDATE $table SET person_id=0 WHERE status=%d AND DATEDIFF(%s,end_date)>%d", EME_MEMBER_STATUS_EXPIRED, $today, $anonymize_expired_days ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_member_remove_expired() {
    global $wpdb;
    $table               = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $remove_expired_days = get_option( 'eme_gdpr_remove_expired_member_days' );
    $anonymize_expired_days = get_option( 'eme_gdpr_anonymize_expired_member_days' );
    if ( empty( $remove_expired_days ) ) {
        return;
    }
    if ( ! empty( $anonymize_expired_days ) ) {
        if ($remove_expired_days<=$anonymize_expired_days)
            $remove_expired_days = $anonymize_expired_days+1;
    }

    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $today            = $eme_date_obj_now->getDate();

    $prepared_sql = $wpdb->prepare( "SELECT member_id from $table WHERE status=%d AND DATEDIFF(%s,end_date)>%d", EME_MEMBER_STATUS_EXPIRED, $today, $remove_expired_days ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $member_ids = $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    foreach ( $member_ids as $member_id ) {
        eme_delete_member( $member_id );
    }
}

// for CRON
function eme_member_send_expiration_reminders() {
    global $wpdb;
    $table            = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships      = eme_get_memberships();
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $today            = $eme_date_obj_now->getDate();
    foreach ( $memberships as $membership ) {
        $membership_id = $membership['membership_id'];
        if ( $membership['duration_period'] == 'forever' ) {
            continue;
        }
        if ( ! eme_is_empty_string( $membership['properties']['reminder_days'] ) ) {
            $reminder_days = explode( ',', $membership['properties']['reminder_days'] );
            foreach ( $reminder_days as $reminder_day ) {
                $day = intval( $reminder_day );
                // only send a reminder if really needed, and reminder can be negative (meaning the membership is in 'grace' state)
                $prepared_sql = $wpdb->prepare( "SELECT member_id from $table WHERE membership_id=%d AND related_member_id=0 AND status IN (%d,%d) AND DATEDIFF(end_date,%s)=%d", $membership_id, EME_MEMBER_STATUS_ACTIVE, EME_MEMBER_STATUS_GRACE, $today, $day ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $member_ids = $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                foreach ( $member_ids as $member_id ) {
                    eme_member_send_expiration_reminder( $member_id );
                }
            }
        }
    }
}

function eme_count_pending_members() {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT COUNT(*) from $table WHERE status=%d", EME_MEMBER_STATUS_PENDING ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_member_send_expiration_reminder( $member_id ) {
    global $wpdb;
    $table            = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    $today            = $eme_date_obj_now->getDate();
    $member           = eme_get_member( $member_id );
    eme_email_member_action( $member, 'expiration_reminder' );
    $prepared_sql = $wpdb->prepare( "UPDATE $table SET reminder=reminder+1,reminder_date=%s WHERE member_id=%d", $today, $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_member_calc_status( $start_date, $end_date, $duration = '', $grace_period = 0 ) {
    $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
    // set at midnight from today
    $eme_date_obj_now->today();
    $start_date_obj = emeExpressiveDate::createFromFormat( 'Y-m-d', $start_date, emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
    if ( $start_date_obj === false ) {
        // a default return
        return EME_MEMBER_STATUS_PENDING;
    }
    $start_date_obj->setTime( 0, 0, 0 );

    if ( ! empty( $start_date ) && $start_date_obj <= $eme_date_obj_now && $duration == 'forever' ) {
        return EME_MEMBER_STATUS_ACTIVE;
    }

    if ( ! empty( $end_date ) ) {
        $end_date_obj = emeExpressiveDate::createFromFormat( 'Y-m-d', $end_date, emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
        if ( $end_date_obj === false ) {
            // a default return
            return EME_MEMBER_STATUS_PENDING;
        }
        $end_date_obj->setTime( 0, 0, 0 );
        if ( ! empty( $grace_period ) ) {
            $grace_date_obj = $end_date_obj->copy()->addDays( $grace_period );
            if ( $grace_date_obj < $eme_date_obj_now ) {
                return EME_MEMBER_STATUS_EXPIRED;
            }
            if ( $end_date_obj < $eme_date_obj_now && $eme_date_obj_now <= $grace_date_obj ) {
                return EME_MEMBER_STATUS_GRACE;
            }
        } elseif ( $end_date_obj < $eme_date_obj_now ) {
            return EME_MEMBER_STATUS_EXPIRED;
        }
    }
    if ( ! empty( $start_date ) && $start_date_obj <= $eme_date_obj_now ) {
        return EME_MEMBER_STATUS_ACTIVE;
    }
    if ( ! empty( $start_date ) && $eme_date_obj_now < $start_date_obj ) {
        return EME_MEMBER_STATUS_PENDING;
    }

    // a default return
    return EME_MEMBER_STATUS_PENDING;
}

function eme_member_set_paid( $member, $pg = '', $pg_pid = '' ) {
    global $wpdb;
    $table      = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $membership = eme_get_membership( $member['membership_id'] );

    if ( ! empty( $member['related_member_id'] ) ) {
        return 0;
    }

    $where                   = [];
    $fields                  = [];
    $where['member_id']      = $member['member_id'];
    $fields['paid']          = 1;
    $fields['reminder']      = 0;
    $fields['reminder_date'] = '0000-00-00 00:00:00';
    if ( ! empty( $pg ) )
        $fields['pg']            = $pg;
    if ( ! empty( $pg_pid ) )
        $fields['pg_pid']        = $pg_pid;
    $fields['payment_date']  = current_time( 'mysql', false );

    // if a membership is paid, set the start and end date if need be
    // and recalc the status in case of automatic
    if ( eme_is_empty_date( $member['start_date'] ) ) {
        $fields['start_date'] = eme_get_start_date( $membership, $member );
        $new_member           = 1;
        $fields['end_date']   = eme_get_next_end_date( $membership, $fields['start_date'], $new_member );
        if ( $member['status_automatic'] ) {
            $fields['status'] = eme_member_calc_status( $fields['start_date'], $fields['end_date'], $membership['duration_period'], $membership['properties']['grace_period'] );
        }
    } elseif ( eme_is_empty_date( $member['end_date'] ) ) {
        $new_member         = 1;
        $fields['end_date'] = eme_get_next_end_date( $membership, $member['start_date'], $new_member );
        if ( $member['status_automatic'] ) {
            $fields['status'] = eme_member_calc_status( $member['start_date'], $fields['end_date'], $membership['duration_period'], $membership['properties']['grace_period'] );
        }
    } elseif ( $member['status_automatic'] ) {
        $fields['status'] = eme_member_calc_status( $member['start_date'], $member['end_date'], $membership['duration_period'], $membership['properties']['grace_period'] );
    }

    $res                = $wpdb->update( $table, $fields, $where );
    $related_member_ids = eme_get_family_member_ids( $member['member_id'] );
    if ( ! empty( $related_member_ids ) ) {
        foreach ( $related_member_ids as $related_member_id ) {
            $where['member_id'] = $related_member_id;
            $wpdb->update( $table, $fields, $where );
        }
    }
    eme_update_person_lastseen( $member['person_id'] );
    return $res;
}

function eme_member_set_unpaid( $member ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    // do nothing if not paid or if a family member
    if ( ! $member['paid'] || ! empty( $member['related_member_id'] ) ) {
        return true;
    }

    $where                  = [];
    $fields                 = [];
    $where['member_id']     = $member['member_id'];
    $fields['paid']         = 0;
    $fields['payment_date'] = '';
    // reset the status to pending if calc was automatic (otherwise you could have active paid => active unpaid which would be weird)
    if ( $member['status_automatic'] ) {
        $fields['status'] = EME_MEMBER_STATUS_PENDING;
    }

    $res                = $wpdb->update( $table, $fields, $where );
    $related_member_ids = eme_get_family_member_ids( $member['member_id'] );
    if ( ! empty( $related_member_ids ) ) {
        foreach ( $related_member_ids as $related_member_id ) {
            $where['member_id'] = $related_member_id;
            $wpdb->update( $table, $fields, $where );
        }
    }
    return $res;
}

function eme_extend_member( $member, $pg = '', $pg_pid = '' ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    if ( empty( $member['end_date'] ) ) {
        return eme_member_set_paid( $member, $pg, $pg_pid );
    }
    if ( ! empty( $member['related_member_id'] ) ) {
        return 0;
    }
    $membership              = eme_get_membership( $member['membership_id'] );
    $where                   = [];
    $fields                  = [];
    $where['member_id']      = $member['member_id'];
    $fields['paid']          = 1;
    $fields['pg']            = $pg;
    $fields['pg_pid']        = $pg_pid;
    $fields['reminder']      = 0;
    $fields['reminder_date'] = '0000-00-00 00:00:00';
    $fields['renewal_count'] = $member['renewal_count'] + 1;
    // the function is called for active or grace status, so let's set to active if needed
    if ( $member['status'] == EME_MEMBER_STATUS_GRACE ) {
        $fields['status'] = EME_MEMBER_STATUS_ACTIVE;
    }
    $fields['payment_date'] = current_time( 'mysql', false );
    $fields['end_date']     = eme_get_next_end_date( $membership, $member['end_date'] );
    $res                    = $wpdb->update( $table, $fields, $where );
    $related_member_ids     = eme_get_family_member_ids( $member['member_id'] );
    if ( ! empty( $related_member_ids ) ) {
        foreach ( $related_member_ids as $related_member_id ) {
            $where['member_id'] = $related_member_id;
            $wpdb->update( $table, $fields, $where );
        }
    }
    eme_update_person_lastseen( $member['person_id'] );
    return $res;
}

function eme_renew_expired_member( $member, $pg = '', $pg_pid = '' ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    if ( ! empty( $member['related_member_id'] ) ) {
        return 0;
    }
    $membership             = eme_get_membership( $member['membership_id'] );
    $where                  = [];
    $fields                 = [];
    $where['member_id']     = $member['member_id'];
    $fields['paid']         = 1;
    $fields['pg']           = $pg;
    $fields['pg_pid']       = $pg_pid;
    $fields['payment_date'] = current_time( 'mysql', false );
    // store previous start/end (useful for statistics)
    $fields['previous_start']   = $member['start_date'];
    $fields['previous_end']     = $member['end_date'];
    // set the third option to eme_get_start_date to 1, to force a new startdate (only has an effect for rolling-type memberships)
    $fields['start_date']       = eme_get_start_date( $membership, $member, 1 );
    $fields['end_date']         = eme_get_next_end_date( $membership, $fields['start_date'] );
    // we still set the renewal count +1, so we know this was a member in the past too
    $fields['renewal_count'] = $member['renewal_count'] + 1;
    $fields['status_automatic'] = 1;
    $fields['status']           = eme_member_calc_status( $fields['start_date'], $fields['end_date'], $membership['duration_period'], $membership['properties']['grace_period'] );

    // also set the usage_count propertie to 0
    $member['properties']['usage_count'] = 0;
    $fields['properties'] = eme_json_encode_safe( $member['properties'] );

    // now update
    $res = $wpdb->update( $table, $fields, $where );

    // do the family members too
    $related_member_ids = eme_get_family_member_ids( $member['member_id'] );
    if ( ! empty( $related_member_ids ) ) {
        foreach ( $related_member_ids as $related_member_id ) {
            $where['member_id'] = $related_member_id;
            $wpdb->update( $table, $fields, $where );
        }
    }
    eme_update_person_lastseen( $member['person_id'] );
    return $res;
}

function eme_get_family_member_ids( $member_id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    if ( empty( $member_id ) ) {
        return false;
    }
    $prepared_sql = $wpdb->prepare( "SELECT member_id FROM $table WHERE related_member_id=%d", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_member_set_status( $member_id, $status ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    $where              = [];
    $fields             = [];
    $where['member_id'] = $member_id;

    $fields['status'] = $status;
    $res = $wpdb->update( $table, $fields, $where );
    $member = eme_get_member( $member_id );
    if ( ! empty( $member ) ) {
        eme_update_person_lastseen( $member['person_id'] );
    }
    eme_member_maybe_create_wp_user( $member_id );
    if ( has_action( 'eme_member_status_change_action' ) ) {
        do_action( 'eme_member_status_change_action', $member_id, $status );
    }
    return $res;
}

function eme_member_get_status( $member_id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    $prepared_sql = $wpdb->prepare( "SELECT status FROM $table WHERE member_id=%d", $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_stop_member( $member_id ) {
    global $wpdb;
    $table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    $where              = [];
    $fields             = [];
    $where['member_id'] = $member_id;
    // first we work on the main account
    $where['related_member_id'] = 0;

    $member = eme_get_member( $member_id );

    // only for member with active or grace status
    if ( $member['status'] != EME_MEMBER_STATUS_ACTIVE && $member['status'] != EME_MEMBER_STATUS_GRACE ) {
        return false;
    }

    // when we stop the member, make sure the end date reflects this too
    // this is more relevant when manually marking a member as stopped
    if ( ! eme_is_empty_date( $member['end_date'] ) ) {
        $eme_date_obj_now = new emeExpressiveDate( 'now', EME_TIMEZONE );
        // set at midnight from today
        $eme_date_obj_now->today();
        $end_date_obj = emeExpressiveDate::createFromFormat( 'Y-m-d', $member['end_date'], emeExpressiveDate::parseSuppliedTimezone( EME_TIMEZONE ) );
        if ( $end_date_obj > $eme_date_obj_now ) {
            $fields['end_date'] = $eme_date_obj_now->getDate();
        }
    }

    $fields['status_automatic'] = 0;
    $fields['status']           = EME_MEMBER_STATUS_EXPIRED;
    // we set the paid status to 0 so a call to eme_member_payment_url will show the payment form again for an expired member too
    $fields['paid'] = 0;
    $res = $wpdb->update( $table, $fields, $where );
    if ( has_action( 'eme_member_status_change_action' ) ) {
        do_action( 'eme_member_status_change_action', $member_id, EME_MEMBER_STATUS_EXPIRED );
    }

    // now that this is done, work on the family members
    if ( $res === false ) {
        return false;
    } else {
        eme_update_person_lastseen( $member['person_id'] );
        $related_member_ids = eme_get_family_member_ids( $member_id );
        if ( ! empty( $related_member_ids ) ) {
            $where2 = [];
            foreach ( $related_member_ids as $related_member_id ) {
                $where2['member_id'] = $related_member_id;
                $wpdb->update( $table, $fields, $where2 );
                if ( has_action( 'eme_member_status_change_action' ) ) {
                    do_action( 'eme_member_status_change_action', $related_member_id, EME_MEMBER_STATUS_EXPIRED );
                }
            }
        }
        return true;
    }
}

function eme_email_member_action( $member, $action ) {
    $person       = eme_get_person( $member['person_id'] );
    $person_email = $person['email'];
    $person_name  = eme_format_full_name( $person['firstname'], $person['lastname'], $person['email'] );

    $membership     = eme_get_membership( $member['membership_id'] );
    $contact        = eme_get_contact( $membership['properties']['contact_id'] );
    $contact_email  = $contact->user_email;
    $contact_name   = $contact->display_name;
    $mail_text_html = get_option( 'eme_mail_send_html' ) ? 'htmlmail' : 'text';

    // first get the initial values
    $member_subject  = '';
    $member_body     = '';
    $contact_subject = '';
    $contact_body    = '';
    $atts            = [];
    $attachment_tmpl_ids_arr = [];
    if ( $action == 'expiration_reminder' ) {
        $member_subject = $membership['properties']['reminder_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['reminder_body_text'] ) ) {
            $member_body = $membership['properties']['reminder_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['reminder_body_format_tpl'] );
        }
    } elseif ( $action == 'markPaid' ) {
        $member_subject = $membership['properties']['paid_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['paid_body_text'] ) ) {
            $member_body = $membership['properties']['paid_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['paid_body_format_tpl'] );
        }
        $contact_subject = $membership['properties']['contact_paid_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['contact_paid_body_text'] ) ) {
            $contact_body = $membership['properties']['contact_paid_body_text'];
        } else {
            $contact_body = eme_get_template_format_plain( $membership['properties']['contact_paid_body_format_tpl'] );
        }
        $attachment_ids = $membership['properties']['paid_attach_ids'];
        if ( ! empty( $attachment_ids ) ) {
            $atts = array_unique(explode( ',', $attachment_ids ));
        }
        $template_id = $membership['properties']['member_template_id'];
        if ( $template_id ) {
            $atts[] = eme_generate_member_pdf( $member, $membership, $template_id );
        }
        $attachment_tmpl_ids_arr = $membership['properties']['paid_attach_tmpl_ids'];
    } elseif ( $action == 'resendPaidMember' ) {
        $member_subject = $membership['properties']['paid_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['paid_body_text'] ) ) {
            $member_body = $membership['properties']['paid_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['paid_body_format_tpl'] );
        }
        $attachment_ids = $membership['properties']['paid_attach_ids'];
        if ( ! empty( $attachment_ids ) ) {
            $atts = array_unique(explode( ',', $attachment_ids ));
        }
        $template_id = $membership['properties']['member_template_id'];
        if ( $template_id ) {
            $atts[] = eme_generate_member_pdf( $member, $membership, $template_id );
        }
        $attachment_tmpl_ids_arr = $membership['properties']['paid_attach_tmpl_ids'];

    } elseif ( $action == 'extendMember' ) {
        $member_subject = $membership['properties']['extended_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['extended_body_text'] ) ) {
            $member_body = $membership['properties']['extended_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['extended_body_format_tpl'] );
        }
        $attachment_ids = $membership['properties']['extended_attach_ids'];
        if ( ! empty( $attachment_ids ) ) {
            $atts = array_unique(explode( ',', $attachment_ids ));
        }
        $template_id = $membership['properties']['member_template_id'];
        if ( $template_id ) {
            $atts[] = eme_generate_member_pdf( $member, $membership, $template_id );
        }
        $attachment_tmpl_ids_arr = $membership['properties']['extended_attach_tmpl_ids'];
    } elseif ( $action == 'updateMember' ) {
        $member_subject = $membership['properties']['updated_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['updated_body_text'] ) ) {
            $member_body = $membership['properties']['updated_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['updated_body_format_tpl'] );
        }
    } elseif ( $action == 'stopMember' ) {
        $member_subject = $membership['properties']['stop_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['stop_body_text'] ) ) {
            $member_body = $membership['properties']['stop_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['stop_body_format_tpl'] );
        }
        $contact_subject = $membership['properties']['contact_stop_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['contact_stop_body_text'] ) ) {
            $contact_body = $membership['properties']['contact_stop_body_text'];
        } else {
            $contact_body = eme_get_template_format_plain( $membership['properties']['contact_stop_body_format_tpl'] );
        }
    } elseif ( $action == 'deleteMember' ) {
        $contact_subject = $membership['properties']['contact_deleted_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['contact_deleted_body_text'] ) ) {
            $contact_body = $membership['properties']['contact_deleted_body_text'];
        } else {
            $contact_body = eme_get_template_format_plain( $membership['properties']['contact_deleted_body_format_tpl'] );
        }
    } elseif ( $action == 'ipnReceived' ) {
        $contact_subject = $membership['properties']['contact_ipn_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['contact_ipn_body_text'] ) ) {
            $contact_body = $membership['properties']['contact_ipn_body_text'];
        } else {
            $contact_body = eme_get_template_format_plain( $membership['properties']['contact_ipn_body_format_tpl'] );
        }
    } elseif ( $action == 'newMember' || $action == 'resendPendingMember' || empty( $action ) ) {
        $member_subject = $membership['properties']['new_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['new_body_text'] ) ) {
            $member_body = $membership['properties']['new_body_text'];
        } else {
            $member_body = eme_get_template_format_plain( $membership['properties']['new_body_format_tpl'] );
        }
        $contact_subject = $membership['properties']['contact_new_subject_format'];
        if ( ! eme_is_empty_string( $membership['properties']['contact_new_body_text'] ) ) {
            $contact_body = $membership['properties']['contact_new_body_text'];
        } else {
            $contact_body = eme_get_template_format_plain( $membership['properties']['contact_new_body_format_tpl'] );
        }
        $attachment_ids = $membership['properties']['newmember_attach_ids'];
        if ( ! empty( $attachment_ids ) ) {
            $atts = array_unique(explode( ',', $attachment_ids ));
        }
        $attachment_tmpl_ids_arr = $membership['properties']['newmember_attach_tmpl_ids'];
    }

    // replace needed placeholders for the member and the contact
    if ( ! empty( $member_subject ) ) {
        $member_subject = eme_replace_member_placeholders( $member_subject, $membership, $member, 'text' );
    }
    if ( ! empty( $member_body ) ) {
        $member_body = eme_replace_member_placeholders( $member_body, $membership, $member, $mail_text_html );
    }
    if ( ! empty( $contact_subject ) ) {
        $contact_subject = eme_replace_member_placeholders( $contact_subject, $membership, $member, 'text' );
    }
    if ( ! empty( $contact_body ) ) {
        $contact_body = eme_replace_member_placeholders( $contact_body, $membership, $member, $mail_text_html );
    }

    // create and add the needed pdf attachments too
    if ( ! empty( $attachment_tmpl_ids_arr ) ) {
        foreach ($attachment_tmpl_ids_arr as $attachment_tmpl_id) {
            $atts[] = eme_generate_member_pdf( $member, $membership, $attachment_tmpl_id );
        }
    }

    // now an action, so you can hook into everything
    if ( has_action( 'eme_member_email_action' ) ) {
        do_action( 'eme_member_email_action', $member, $action, $member_subject, $member_body );
    }

    $mail_res = true; // make sure we return true if no mail is sent due to empty subject or body
    // first send the mail to the contact person, including all attachments for the member
    if ( ! empty( $contact_subject ) && ! empty( $contact_body ) ) {
        $mail_res = eme_queue_mail( $contact_subject, $contact_body, $contact_email, $contact_name, $contact_email, $contact_name, $contact_email, $contact_name, 0, 0, 0, $atts );
    }

    // we overwrite mail_res if a member mail is sent too, because then that result is what interests us
    if ( ! empty( $member_subject ) && ! empty( $member_body ) ) {
        $mail_res = eme_queue_mail( $member_subject, $member_body, $contact_email, $contact_name, $person_email, $person_name, $contact_email, $contact_name, 0, 0, $member['member_id'], $atts );
    }

    return $mail_res;
}

function eme_add_member_form_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'id'   => 0,
            'name' => '',
        ],
        $atts
    );
    $id = intval($atts['id']);
    $name = eme_sanitize_request($atts['name']);
    if ( ! empty( $name ) ) {
        $membership = eme_get_membership( $name );
        $id         = empty( $membership ) ? 0 : intval( $membership['membership_id'] );
    }
    $member = eme_new_member();
    if ( $id ) {
        return eme_member_form( $member, $id );
    }
}

function eme_edit_member_form_shortcode( ) {
    if ( ! is_user_logged_in() ) {
        // url not empty, so we redirect to it
        $page_body = eme_js_redirect( wp_login_url(get_permalink()) );
        return $page_body;
    }
    if ( ! current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
        return;
    }
    eme_enqueue_frontend();
    $member_id = intval( $_POST['id'] ?? 0 );
    if ( empty( $member_id ) ) {
        $nonce = wp_nonce_field( 'eme_frontend', 'eme_frontend_nonce', false, false );
        return '
            <form action="#" method="post"><input name="id" type="number" placeholder="member ID">
            <input name="eme_submit_button" class="eme_submit_button" type="submit">
            ' . $nonce .'
            </form>
            ';
    } else {
        if ( ! isset( $_POST['eme_frontend_nonce'] ) || ! wp_verify_nonce( eme_sanitize_request($_POST['eme_frontend_nonce']), 'eme_frontend' ) ) {
            echo esc_html( __( "Form tampering detected. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' ));
            wp_die();
        }

        $member = eme_get_member( $member_id );
        if ( ! empty( $member ) ) {
            return eme_member_form( $member, $member['membership_id'] );
        }
    }
}

function eme_mymemberships_list_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'template_id'        => 0,
            'template_id_header' => 0,
            'template_id_footer' => 0,
        ],
        $atts
    );

    $template_id = $atts['template_id'];
    $template_id_header = $atts['template_id_header'];
    $template_id_footer = $atts['template_id_footer'];

    if ( is_user_logged_in() ) {
        $wp_id = get_current_user_id();
        if ( $wp_id ) {
            $format = eme_get_template_format( $template_id );
            $header = ! empty( $template_id_header ) ? eme_replace_generic_placeholders( eme_get_template_format( $template_id_header ) ) : "";
            $footer = ! empty( $template_id_footer ) ? eme_replace_generic_placeholders( eme_get_template_format( $template_id_footer ) ) : "";
            $ids_arr = eme_get_memberids_by_wpid( $wp_id );

            $result = $header;
            $lang   = eme_detect_lang();
            foreach ( $ids_arr as $member_id ) {
                $member     = eme_get_member( $member_id );
                $membership = eme_get_membership( $member['membership_id'] );
                $result    .= eme_replace_member_placeholders( $format, $membership, $member, 'html', $lang );
            }
            $result .= $footer;
            return $result;
        } else {
            return '';
        }
    }
}

function eme_members_report_link_shortcode( $atts ) {
    global $post;
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'group_id'           => 0,
            'membership_id'      => 0,
            'template_id'        => 0,
            'template_id_header' => 0,
            'link_text'          => __( 'Members CSV', 'events-made-easy' ),
            'public_access'      => 0,
        ],
        $atts
    );
    $atts['public_access'] = filter_var( $atts['public_access'], FILTER_VALIDATE_BOOLEAN );

    if ( ( ! is_user_logged_in() || ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) && ! $atts['public_access'] ) {
        return;
    }
    // public access? Then page needs to be password protected
    if ( $atts['public_access'] && empty( $post->post_password ) ) {
        return;
    }

    $template_id = intval( $atts['template_id'] );
    if ( empty( $template_id ) ) {
        return '';
    }
    $args                = $atts;
    unset($args['link_text']);
    $args['eme_members'] = 'report';
    $url                 = eme_current_page_url( $args );
    // add nonce, so public access can't be faked
    if ( $atts['public_access'] ) {
        $public_access = intval($atts['public_access']);
        $url = wp_nonce_url( $url, "eme_members $public_access", 'eme_members_nonce' );
    }
    return "<a href='" . esc_url( $url ) . "' title='" . esc_attr( $atts['link_text'] ) . "'>" . esc_html( $atts['link_text'] ) . '</a>';
}

function eme_members_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'group_id'           => 0,
            'membership_id'      => 0,
            'order'              => '',
            'template_id'        => 0,
            'template_id_header' => 0,
            'template_id_footer' => 0,
        ],
        $atts
    );

    $group_id           = eme_sanitize_request($atts['group_id']);
    $membership_id      = eme_sanitize_request($atts['membership_id']);
    $order              = eme_sanitize_request($atts['order']);
    $template_id        = intval($atts['template_id']);
    $template_id_header = intval($atts['template_id_header']);
    $template_id_footer = intval($atts['template_id_footer']);

    if ( ! empty( $group_id ) ) {
        $member_ids = eme_get_groups_member_ids( $group_id );
    } elseif ( ! empty( $membership_id ) ) {
        $member_ids = eme_get_memberships_member_ids( $membership_id );
    } else {
        return '';
    }

    // no members found (or an invalid group/membership id), don't fall back to listing all members
    if ( empty( $member_ids ) || ! eme_is_integer_array( $member_ids ) ) {
        return '';
    }

    if ( empty( $template_id ) ) {
        return '';
    }

    $format            = '';
    $eme_format_header = '';
    $eme_format_footer = '';
    $format            = eme_get_template_format( $template_id );
    if ( $template_id_header ) {
        $eme_format_header = eme_replace_generic_placeholders( eme_get_template_format( $template_id_header ) );
    }
    if ( $template_id_footer ) {
        $eme_format_footer = eme_replace_generic_placeholders( eme_get_template_format( $template_id_footer ) );
    }
    $output = '';
    $lang   = eme_detect_lang();
    $members = eme_get_members( $member_ids, '', 0, 0, $order );
    if ( eme_get_orderby_error() ) {
        eme_clear_orderby_error();
        return eme_message_error_div( __( 'The shortcode parameters are not correct.', 'events-made-easy' ) );
    }
    foreach ( $members as $member ) {
        $membership = eme_get_membership( $member['membership_id'] );
        $output    .= eme_replace_member_placeholders( $format, $membership, $member, 'html', $lang );
    }
    $output = $eme_format_header . $output . $eme_format_footer;
    return $output;
}

function eme_person_memberinfo_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'person_id'   => 0,
            'membership_id' => 0,
            'template_id' => 0,
        ],
        $atts
    );

    $person_id = $atts['person_id'];
    $membership_id = $atts['membership_id'];
    $template_id = $atts['template_id'];

    if ( empty( $membership_id ) || empty( $template_id ) || empty( $person_id ) ) {
        return '';
    }

    $output = '';
    $member = eme_get_member_by_personid_membershipid( $person_id, $membership_id );
    if ( ! empty( $member ) ) {
        $format     = eme_get_template_format( $template_id );
        $membership = eme_get_membership( $membership_id );
        $output     = eme_replace_member_placeholders( $format, $membership, $member );
    }

    return $output;
}

function eme_mymemberinfo_shortcode( $atts ) {
    eme_enqueue_frontend();
    // normalize attribute keys, lowercase
    $atts = array_change_key_case( (array) $atts, CASE_LOWER );

    $atts = shortcode_atts(
        [
            'membership_id' => 0,
            'template_id'   => 0,
        ],
        $atts
    );

    $membership_id = $atts['membership_id'];
    $template_id   = $atts['template_id'];

    if ( empty( $membership_id ) || empty( $template_id ) ) {
        return '';
    }

    $wp_id = get_current_user_id();
    if ( $wp_id ) {
        $member = eme_get_member_by_wpid_membershipid( $wp_id, intval($membership_id) );
        if ( ! empty( $member ) ) {
            $format     = eme_get_template_format( $template_id );
            $membership = eme_get_membership( $membership_id );
            $lang       = eme_detect_lang();
            $output     = eme_replace_member_placeholders( $format, $membership, $member, 'html', $lang );
            return $output;
        } 
    }

    return '';
}

function eme_members_frontend_csv_report( $group_id, $membership_id, $template_id, $template_id_header ) {
    if ( ! empty( $group_id ) ) {
        $member_ids = eme_get_groups_member_ids( $group_id );
    } elseif ( ! empty( $membership_id ) ) {
        $member_ids = eme_get_memberships_member_ids( $membership_id );
    } else {
        return '';
    }

    if ( empty( $template_id ) ) {
        return '';
    }

    $delimiter = get_option( 'eme_csv_delimiter' );
    if ( eme_is_empty_string( $delimiter ) ) {
        $delimiter = ';';
    }

    $format            = '';
    $eme_format_header = '';
    // no nl2br for csv output
    $format = eme_get_template_format( $template_id, 0 );

    header( 'Content-type: text/csv; charset=UTF-8' );
    header( 'Content-Encoding: UTF-8' );
    header( 'Content-Disposition: attachment; filename=report-' . gmdate( 'Ymd-His' ) . '.csv' );
    eme_nocache_headers();

    // echo "\xEF\xBB\xBF"; // UTF-8 BOM, Excell otherwise doesn't show the characters correctly ...
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV export
    $fp = fopen( 'php://output', 'w' );
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CSV export
    fwrite($fp, $bom =( chr(0xEF) . chr(0xBB) . chr(0xBF) )); // UTF-8 BOM, Excell otherwise doesn't show the characters correctly

    if ( $template_id_header ) {
        // no nl2br for csv output
        $eme_format_header = eme_replace_generic_placeholders( eme_get_template_format( $template_id_header, 0 ) );
        $headers           = explode( ',', $eme_format_header );
        eme_fputcsv( $fp, $headers, $delimiter );
    }

    $lang = eme_detect_lang();
    foreach ( $member_ids as $member_id ) {
        $member     = eme_get_member( $member_id );
        $membership = eme_get_membership( $member['membership_id'] );
        $line       = [];
        $format_arr = explode( ',', $format );
        $line_count = 1;
        foreach ( $format_arr as $single_format ) {
            #$line[]=eme_replace_member_placeholders($single_format, $membership, $member, "text");
            $el       = eme_replace_member_placeholders( $single_format, $membership, $member, 'text', $lang );
            $el_arr   = preg_split( '/\R/', $el );
            $el_count = count( $el_arr );
            if ( $el_count > $line_count ) {
                $line_count = $el_count;
            }
            $line[] = $el_arr;
        }
        // now we have a line that contains arrays on every position, with $line_count indicating the max size of an arr in the line
        // so let's use that to output multiple lines
        for ( $i = 0;$i < $line_count;$i++ ) {
            $output = [];
            foreach ( $line as $el_arr ) {
                if ( isset( $el_arr[ $i ] ) ) {
                    $output[] = $el_arr[ $i ];
                } else {
                    $output[] = '';
                }
            }
            eme_fputcsv( $fp, $output, $delimiter );
        }
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- CSV export
    fclose( $fp );
    exit;
}

add_action( 'add_meta_boxes', 'eme_access_meta_box' );
function eme_access_meta_box() {
    // side, normal or advanced (normal and advanced put it below the editor
    add_meta_box( 'eme_access-meta-box', 'EME Access check', 'eme_access_meta_box_cb', 'page', 'normal' );
    add_meta_box( 'eme_access-meta-box', 'EME Access check', 'eme_access_meta_box_cb', 'post', 'normal' );
}

function eme_access_meta_box_cb( $post ) {
    $custom_values          = get_post_custom( $post->ID );
    $selected_membershipids = isset( $custom_values['eme_membershipids'] ) ? $custom_values['eme_membershipids'][0] : '';
    $selected_groupids      = isset( $custom_values['eme_groupids'] ) ? $custom_values['eme_groupids'][0] : '';
    $access_denied_tpl      = ! empty( $custom_values['eme_access_denied'] ) ? intval( $custom_values['eme_access_denied'][0] ) : 0;
    $drip_counter           = ! empty( $custom_values['eme_drip_counter'] ) ? intval( $custom_values['eme_drip_counter'][0] ) : 0;
    if ( eme_is_serialized( $selected_membershipids ) ) {
        $selected_membershipids_arr = eme_json_decode_safe( $selected_membershipids );
    } else {
        $selected_membershipids_arr = [ $selected_membershipids ];
    }
    if ( eme_is_serialized( $selected_groupids ) ) {
        $selected_groupids_arr = eme_json_decode_safe( $selected_groupids );
    } else {
        $selected_groupids_arr = [ $selected_groupids ];
    }
    $all_memberships = eme_get_memberships();
    $all_groups      = eme_get_static_groups();
    echo "<label for='eme_membershipids'>" . esc_html__( 'Limit access to EME members of', 'events-made-easy' ) . '</label><br>';
    $memberships_arr = [];
    foreach ( $all_memberships as $membership ) {
        $memberships_arr[ $membership['membership_id'] ] = $membership['name'];
    }
    echo eme_ui_checkbox( $selected_membershipids_arr, 'eme_membershipids', $memberships_arr, false, 0 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_checkbox()
    echo "<br><label for='eme_drip_counter'>" . esc_html__( 'Allow access after the membership has been active for this many days (drip content):', 'events-made-easy' ) . '</label>&nbsp;';
    echo "<input type='number' id='eme_drip_counter' name='eme_drip_counter' value='" . esc_attr( $drip_counter ) . "'>";
    echo '<br><br>';
    echo "<label for='eme_membershipids'>" . esc_html__( 'Limit access to EME people that are members of the following groups', 'events-made-easy' ) . '</label><br>';
    $groups_arr = [];
    foreach ( $all_groups as $group ) {
        $groups_arr[ $group['group_id'] ] = $group['name'];
    }
    echo eme_ui_checkbox( $selected_groupids_arr, 'eme_groupids', $groups_arr, false, 0 ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_checkbox()

    echo "<br><label for='eme_access_denied'>" . esc_html__( 'Access denied message template', 'events-made-easy' ) . '</label>' . eme_help_button( 'eme-help-members-access-denied-message', __( 'Access denied message template', 'events-made-easy' ) ) . '&nbsp;'; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_help_button()
    #echo "<input type='text' name='eme_access_denied' id='eme_access_denied' value='$text'>";
    $templates_array = eme_get_templates_array_by_id();
    echo eme_ui_select( $access_denied_tpl, 'eme_access_denied', $templates_array ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML from eme_ui_select()
    eme_help(
        'eme-help-members-access-denied-message',
        __( 'Access denied message template', 'events-made-easy' ),
        [ __( 'The format of the text shown if access to the page is denied. If left empty, a default message will be shown.', 'events-made-easy' ) ],
        false
    );

    wp_nonce_field( 'eme_meta_box', 'eme_meta_box_nonce' );
}

add_action( 'save_post', 'eme_access_meta_box_save' );
function eme_access_meta_box_save( $post_id ) {
    // Bail if we're doing an auto save
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // if our nonce isn't there, or we can't verify it, bail
    if ( ! isset( $_POST['eme_meta_box_nonce'] ) || ! wp_verify_nonce( eme_sanitize_request($_POST['eme_meta_box_nonce']), 'eme_meta_box' ) ) {
        return;
    }

    // if our current user can't edit this post, bail
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( isset( $_POST['eme_membershipids'] ) && eme_is_integer_array( $_POST['eme_membershipids'] ) ) {
        update_post_meta( $post_id, 'eme_membershipids', array_map( 'intval', $_POST['eme_membershipids'] ) );
    } else {
        delete_post_meta( $post_id, 'eme_membershipids' );
    }
    if ( isset( $_POST['eme_groupids'] ) && eme_is_integer_array( $_POST['eme_groupids'] ) ) {
        update_post_meta( $post_id, 'eme_groupids', array_map( 'intval', $_POST['eme_groupids'] ) );
    } else {
        delete_post_meta( $post_id, 'eme_groupids' );
    }

    if ( isset( $_POST['eme_access_denied'] ) ) {
        #$allowed=[
        #   'a' => [ // on allow a tags
        #       'href' => [] // and those anchors can only have href attribute
        #   ]
        #];
        update_post_meta( $post_id, 'eme_access_denied', wp_kses_post( $_POST['eme_access_denied'] ) );
    }
    if ( isset( $_POST['eme_drip_counter'] ) ) {
        update_post_meta( $post_id, 'eme_drip_counter', intval( $_POST['eme_drip_counter'] ) );
    }
}

add_action( 'wp_ajax_eme_add_member', 'eme_add_member_ajax' );
add_action( 'wp_ajax_nopriv_eme_add_member', 'eme_add_member_ajax' );
function eme_add_member_ajax() {
    eme_mark_frontend_request();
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

    if ( ! isset( $_POST['eme_frontend_nonce'] ) || 
        ! wp_verify_nonce( eme_sanitize_request($_POST['eme_frontend_nonce']), 'eme_frontend') ) {
        $form_html = __( "Form tampering detected. If you believe you've received this message in error please contact the site owner.", 'events-made-easy' );
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    }

    if ( ! isset( $_POST['membership_id'] ) ) {
        $form_html = __( 'No membership selected', 'events-made-easy' );
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_html,
            ]
        );
        wp_die();
    } else {
        $membership = eme_get_membership( intval( $_POST['membership_id'] ) );
    }

    $captcha_res = eme_check_captcha( $membership['properties'] );

    // check for wrong discount codes
    $tmp_member     = eme_member_from_form( $membership );
    $dcodes_entered = $tmp_member['dcodes_entered'];
    $dcodes_used    = $tmp_member['dcodes_used'];
    if ( ! empty( $dcodes_entered ) ) {
        if ( ! $tmp_member['discount'] || empty( $dcodes_used ) || count( $dcodes_used ) != count( $dcodes_entered ) ) {
            $result = __( 'You did not enter a valid discount code', 'events-made-easy' );
            echo wp_json_encode(
                [
                    'Result'      => 'NOK',
                    'htmlmessage' => $result,
                ]
            );
            wp_die();
        }
    }

    if ( has_filter( 'eme_eval_member_form_post_filter' ) ) {
        $eval_filter_return = apply_filters( 'eme_eval_member_form_post_filter', $membership );
    } else {
        $eval_filter_return = [
            0 => 1,
            1 => '',
        ];
    }

    if (isset($_POST['member_id']) && current_user_can(get_option( 'eme_cap_edit_members' ))) {
        $member_id = intval( $_POST['member_id'] );
    } else {
        $member_id = 0;
    }
    if ( is_array( $eval_filter_return ) && ! $eval_filter_return[0] ) {
        // the result of own eval rules failed, so let's use that as a result
        $form_result_message = $eval_filter_return[1];
        $payment_id          = 0;
    } else {
        $member_res          = eme_add_update_member( $member_id );
        $form_result_message = $member_res[0];
        $payment_id          = $member_res[1];
    }

    // let's decide for the first event wether or not payment is needed, but not when editing a member in the frontend
    if ( !$member_id && $payment_id && eme_membership_has_pgs_configured( $membership ) && !$membership['properties']['skippaymentoptions']) {
        eme_captcha_remove( $captcha_res );
        $total_price = eme_get_payment_price( $payment_id );

        // count the payment gateways active for this membership
        $pg_count = eme_membership_count_pgs( $membership );

        if ( $total_price > 0 ) {
            if ( $pg_count == 1 && get_option( 'eme_pg_submit_immediately' ) ) {
                $payment_form = eme_payment_form( $payment_id );
                echo wp_json_encode(
                    [
                        'Result'      => 'OK',
                        'htmlmessage' => $form_result_message,
                        'paymentform' => $payment_form,
                    ]
                );
            } elseif ( get_option( 'eme_payment_redirect' ) ) {
                $payment      = eme_get_payment( $payment_id );
                $payment_url  = eme_payment_url( $payment );
                $waitperiod   = intval( get_option( 'eme_payment_redirect_wait' ) ) * 1000;
                $redirect_msg = get_option( 'eme_payment_redirect_msg' );
                if ( ! empty( $redirect_msg ) ) {
                    $redirect_msg         = str_replace( '#_PAYMENT_URL', $payment_url, $redirect_msg );
                    $form_result_message .= '<br>' . $redirect_msg;
                }
                echo wp_json_encode(
                    [
                        'Result'          => 'OK',
                        'htmlmessage'     => $form_result_message,
                        'waitperiod'      => $waitperiod,
                        'redirect'        => $payment_url,
                    ]
                );
            } else {
                $payment_form = eme_payment_form( $payment_id );
                echo wp_json_encode(
                    [
                        'Result'      => 'OK',
                        'htmlmessage' => $form_result_message,
                        'paymentform' => $payment_form,
                    ]
                );
            }
        } else {
            // price=0
            echo wp_json_encode(
                [
                    'Result'      => 'OK',
                    'htmlmessage' => $form_result_message,
                ]
            );
        }
    } elseif ( $member_id || $payment_id ) {
        eme_captcha_remove( $captcha_res );
        echo wp_json_encode(
            [
                'Result'      => 'OK',
                'htmlmessage' => $form_result_message,
            ]
        );
    } else {
        // failed
        echo wp_json_encode(
            [
                'Result'      => 'NOK',
                'htmlmessage' => $form_result_message,
            ]
        );
    }
    wp_die();
}

function eme_get_member_placeholder_handler_definitions() {
    static $handlers = [];
    if ( ! empty( $handlers ) ) {
        return $handlers;
    }

    $handlers = [
        '/#_ID/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['member']['member_id'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_TOTALDISCOUNT$/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            if ( $ctx['need_escape'] ) {
                return $member['discount'];
            }
            return eme_localized_price( $member['discount'], $ctx['membership']['properties']['currency'], $ctx['target'] );
        },
        '/#_APPLIEDDISCOUNTNAMES$/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $replacement = '';
            if ( ! empty( $member['discountids'] ) ) {
                if ( eme_is_serialized( $member['discountids'] ) ) {
                    $applied_discounts = eme_json_decode_safe( $member['discountids'] );
                    $applied_discountids = array_keys($applied_discounts);
                } else {
                    $applied_discountids = explode( ',', $member['discountids'] );
                }
                $discount_names = [];
                foreach ( $applied_discountids as $discount_id ) {
                    $discount = eme_get_discount( $discount_id );
                    if ( $discount && isset( $discount['name'] ) ) {
                        $discount_names[] = esc_html( $discount['name'] );
                    } else {
                        $discount_names[] = sprintf( __( 'Applied discount %d no longer exists', 'events-made-easy' ), $discount_id );
                    }
                }
                $replacement = join( ', ', $discount_names );
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'] );
            }
            return '';
        },
        '/#_DISCOUNTCODES_ENTERED$/' => function( $result, $matches, $ctx ) {
            $dcodes_entered = $ctx['member']['dcodes_entered'];
            return eme_sanitize_placeholder_output( join( ', ', $dcodes_entered ), $ctx['target'], true );
        },
        '/#_DISCOUNTCODES_VALID|#_DISCOUNTCODES_USED$/' => function( $result, $matches, $ctx ) {
            $dcodes_used = $ctx['member']['dcodes_used'];
            return eme_sanitize_placeholder_output( join( ', ', $dcodes_used ), $ctx['target'], true );
        },
        '/#_PRICE$/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_price( $ctx['total_member_price'], $ctx['membership']['properties']['currency'], $ctx['target'] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE_NO_VAT/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $ctx['total_member_price'] / ( 1 + $membership['properties']['vat_pct'] / 100 );
            $replacement = eme_localized_price( $price, $membership['properties']['currency'], $ctx['target'] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE_VAT_ONLY/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $ctx['total_member_price'] - $ctx['total_member_price'] / ( 1 + $membership['properties']['vat_pct'] / 100 );
            $replacement = eme_localized_price( $price, $membership['properties']['currency'], $ctx['target'] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_CURRENCY$/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['membership']['properties']['currency'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'] );
        },
        '/#_CURRENCYSYMBOL$/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_currencysymbol( $ctx['membership']['properties']['currency'] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'] );
        },
        '/#_TRANSFER_NBR_BE97|UNIQUE_NBR/' => function( $result, $matches, $ctx ) {
            $replacement = eme_unique_nbr_formatted( $ctx['member']['unique_nbr'] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_LASTSEEN/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            if ( ! eme_is_empty_datetime( $member['last_seen'] ) ) {
                $replacement = eme_localized_datetime( $member['last_seen'], EME_TIMEZONE );
            } else {
                $replacement = __( 'Never', 'events-made-easy' );
            }
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_CREATIONDATE\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_date( $ctx['member']['creation_date'], EME_TIMEZONE, $matches[1] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_STARTDATE\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_date( $ctx['member']['start_date'], EME_TIMEZONE, $matches[1] );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_ENDDATE\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $need_escape = $ctx['need_escape'];
            if ( eme_is_expired_member( $member ) && $need_escape ) {
                $replacement = 'expired';
            } elseif ( eme_is_active_member( $member ) && ( $ctx['membership']['duration_period'] == 'forever' ) ) {
                if ( $need_escape ) {
                    $replacement = 'forever';
                } else {
                    $replacement = __( 'no end date', 'events-made-easy' );
                }
            } elseif ( ! eme_is_empty_date( $member['end_date'] ) ) {
                $replacement = eme_localized_date( $member['end_date'], EME_TIMEZONE, $matches[1] );
            } else {
                $replacement = '';
            }
            if ( isset($replacement) && $replacement !== '' ) {
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return '';
        },
        '/#_NEXTENDDATE\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $membership = $ctx['membership'];
            $need_escape = $ctx['need_escape'];
            if ( eme_is_expired_member( $member ) && $need_escape ) {
                $replacement = 'expired';
            } elseif ( eme_is_active_member( $member ) && ( $membership['duration_period'] == 'forever' ) ) {
                if ( $need_escape ) {
                    $replacement = 'forever';
                } else {
                    $replacement = __( 'no end date', 'events-made-easy' );
                }
            } elseif ( ! eme_is_empty_date( $member['end_date'] ) ) {
                $next_end_date = eme_get_next_end_date( $membership, $member['end_date'] );
                $replacement   = eme_localized_date( $next_end_date, EME_TIMEZONE, $matches[1] );
            } elseif ( eme_is_empty_date( $member['end_date'] ) ) {
                $start_date    = eme_get_start_date( $membership, $member );
                $next_end_date = eme_get_next_end_date( $membership, $start_date );
                $replacement       = eme_localized_date( $next_end_date, EME_TIMEZONE, $matches[1] );
            } else {
                $replacement = '';
            }
            if ( isset($replacement) && $replacement !== '' ) {
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return '';
        },
        '/#_CREATIONDATE$/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_date( $ctx['member']['creation_date'], EME_TIMEZONE );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_STARTDATE$/' => function( $result, $matches, $ctx ) {
            $replacement = eme_localized_date( $ctx['member']['start_date'], EME_TIMEZONE );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_ENDDATE$/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $need_escape = $ctx['need_escape'];
            if ( eme_is_expired_member( $member ) && $need_escape ) {
                $replacement = 'expired';
            } elseif ( eme_is_active_member( $member ) && ( $ctx['membership']['duration_period'] == 'forever' ) ) {
                if ( $need_escape ) {
                    $replacement = 'forever';
                } else {
                    $replacement = __( 'no end date', 'events-made-easy' );
                }
            } elseif ( ! eme_is_empty_date( $member['end_date'] ) ) {
                $replacement = eme_localized_date( $member['end_date'], EME_TIMEZONE );
            } else {
                $replacement = '';
            }
            if ( isset($replacement) && $replacement !== '' ) {
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return '';
        },
        '/#_NEXTENDDATE$/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $membership = $ctx['membership'];
            $need_escape = $ctx['need_escape'];
            if ( eme_is_expired_member( $member ) ) {
                if ( $need_escape ) {
                    $replacement = 'expired';
                } else {
                    $replacement = __( 'expired', 'events-made-easy' );
                }
            } elseif ( eme_is_active_member( $member ) && ( $membership['duration_period'] == 'forever' ) ) {
                if ( $need_escape ) {
                    $replacement = 'forever';
                } else {
                    $replacement = __( 'no end date', 'events-made-easy' );
                }
            } elseif ( ! eme_is_empty_date( $member['end_date'] ) ) {
                $next_end_date = eme_get_next_end_date( $membership, $member['end_date'] );
                $replacement   = eme_localized_date( $next_end_date, EME_TIMEZONE );
            } elseif ( eme_is_empty_date( $member['end_date'] ) ) {
                $start_date    = eme_get_start_date( $membership, $member );
                $next_end_date = eme_get_next_end_date( $membership, $start_date );
                $replacement       = eme_localized_date( $next_end_date, EME_TIMEZONE );
            } else {
                $replacement = '';
            }
            if ( isset($replacement) && $replacement !== '' ) {
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return '';
        },
        '/#_PAYMENTDATE\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            return eme_localized_date( $ctx['member']['payment_date'], EME_TIMEZONE, $matches[1] );
        },
        '/#_PAYMENTDATE/' => function( $result, $matches, $ctx ) {
            return eme_localized_date( $ctx['member']['payment_date'], EME_TIMEZONE );
        },
        '/#_PAYMENTTIME\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            return eme_localized_time( $ctx['member']['payment_date'], EME_TIMEZONE, $matches[1] );
        },
        '/#_PAYMENTTIME/' => function( $result, $matches, $ctx ) {
            return eme_localized_time( $ctx['member']['payment_date'], EME_TIMEZONE );
        },
        '/#_STATUS$/' => function( $result, $matches, $ctx ) {
            $eme_member_status_array = eme_member_status_array();
            return $eme_member_status_array[ $ctx['member']['status'] ];
        },
        '/#_IS_MEMBER_PENDING$/' => function( $result, $matches, $ctx ) {
            if ( $ctx['member']['status'] == EME_MEMBER_STATUS_PENDING ) {
                return 1;
            }
            return 0;
        },
        '/#_IS_MEMBER_ACTIVE$/' => function( $result, $matches, $ctx ) {
            if ( $ctx['member']['status'] == EME_MEMBER_STATUS_ACTIVE ) {
                return 1;
            }
            return 0;
        },
        '/#_IS_MEMBER_GRACE$/' => function( $result, $matches, $ctx ) {
            if ( $ctx['member']['status'] == EME_MEMBER_STATUS_GRACE ) {
                return 1;
            }
            return 0;
        },
        '/#_IS_MEMBER_EXPIRED$/' => function( $result, $matches, $ctx ) {
            if ( $ctx['member']['status'] == EME_MEMBER_STATUS_EXPIRED ) {
                return 1;
            }
            return 0;
        },
        '/#_FAMILYCOUNT/' => function( $result, $matches, $ctx ) {
            $related_member_ids = eme_get_family_member_ids( $ctx['member']['member_id'] );
            if ( ! empty( $related_member_ids ) ) {
                return count( $related_member_ids );
            }
            return 0;
        },
        '/#_FAMILYMEMBERS/' => function( $result, $matches, $ctx ) {
            $replacement = '';
            $related_member_ids = eme_get_family_member_ids( $ctx['member']['member_id'] );
            if ( ! empty( $related_member_ids ) ) {
                $replacement = "<table style='border-collapse: collapse;border: 1px solid black;' class='eme_dyndata_table'>";
                foreach ( $related_member_ids as $related_member_id ) {
                    $related_member = eme_get_member( $related_member_id );
                    if ( $related_member ) {
                        $related_person = eme_get_person( $related_member['person_id'] );
                        if ( $related_person ) {
                            $replacement .= "<tr class='eme_dyndata_row'><td style='border: 1px solid black;padding: 5px;' class='eme_dyndata_column_left'>" . esc_html( eme_format_full_name( $related_person['firstname'], $related_person['lastname'], $related_person['email'] ) ) . "</td><td style='border: 1px solid black;padding: 5px;' class='eme_dyndata_column_right'>" . esc_html( $related_person['email'] ) . '</td></tr>';
                        }
                    }
                }
                $replacement .= '</table>';
            }
            return eme_neutralize_template_syntax( $replacement, $ctx['target'] );
        },
        '/#_PDF_URL\{(\d+)\}/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            $template_id = intval( $matches[1] );
            $generated_pdf = eme_generate_member_pdf( $member, $ctx['membership'], $template_id );
            if ( ! empty( $generated_pdf ) ) {
                return EME_UPLOAD_URL . '/members/' . $member['member_id'] . '/' . basename( $generated_pdf[1] );
            }
            return '';
        },
        '/#_PAYMENTID/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['member']['payment_id'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PAYMENT_URL/' => function( $result, $matches, $ctx ) {
            $payment = eme_get_payment( $ctx['member']['payment_id'] );
            if ( $payment ) {
                $replacement = eme_payment_url( $payment );
                if ( $ctx['target'] == 'html' ) {
                    $replacement = esc_url( $replacement );
                }
                return $replacement;
            }
            return '';
        },
        '/#_QRCODE(\{.+?\})?$/' => function( $result, $matches, $ctx ) {
            $member = $ctx['member'];
            if ( isset( $matches[1] ) ) {
                $size = substr( $matches[1], 1, -1 );
            } else {
                $size = 'medium';
            }
            $targetBasePath = EME_UPLOAD_DIR . '/members/' . $member['member_id'];
            $targetBaseUrl  = EME_UPLOAD_URL . '/members/' . $member['member_id'];
            $url_to_encode  = eme_member_checkurl( $member );
            [$target_file, $target_url] = eme_generate_qrcode( $url_to_encode, $targetBasePath, $targetBaseUrl, $size );
            if ( is_file( $target_file ) ) {
                [$width, $height, $type, $attr] = getimagesize( $target_file );
                return "<img width='$width' height='$height' src='$target_url'>";
            }
            return '';
        },
        '/#_DYNAMICFIELD\{(.+?)\}$/' => function( $result, $matches, $ctx ) {
            $target = $ctx['target'];
            $dyn_answers = $ctx['dyn_answers'];
            $field_key = $matches[1];
            $formfield = eme_get_formfield( $field_key );
            $replacement = '';
            if ( ! empty( $dyn_answers ) ) {
                foreach ( $dyn_answers as $answer ) {
                    if ( $answer['field_id'] != $formfield['field_id'] ) {
                        continue;
                    }
                    if ( $target == 'html' ) {
                        $replacement .= eme_answer2readable( $answer['answer'], $formfield, 1, '<br>', $target );
                    } else {
                        $replacement .= eme_answer2readable( $answer['answer'], $formfield, 1, '||', $target ) . "\n";
                    }
                }
                $replacement = eme_translate( $replacement, $ctx['lang'] );
                return eme_sanitize_placeholder_output( $replacement, $target, false );
            }
            return '';
        },
        '/#_DYNAMICDATA$/' => function( $result, $matches, $ctx ) {
            $target = $ctx['target'];
            $dyn_answers = $ctx['dyn_answers'];
            $replacement = '';
            if ( ! empty( $dyn_answers ) ) {
                if ( $target == 'html' ) {
                    $replacement = "<table style='border-collapse: collapse;border: 1px solid black;' class='eme_dyndata_table'>";
                }
                $old_grouping = 1;
                $old_occurence = 0;
                foreach ( $dyn_answers as $answer ) {
                    $grouping      = $answer['eme_grouping'];
                    $occurence     = $answer['occurence'];
                    $tmp_formfield = eme_get_formfield( $answer['field_id'] );
                    if ( ! empty( $tmp_formfield ) ) {
                        if ( $target == 'html' ) {
                            if ( $old_grouping != $grouping || $old_occurence != $occurence ) {
                                $replacement  .= "</table><br><table style='border-collapse: collapse;border: 1px solid black;' class='eme_dyndata_table'>";
                                $old_grouping  = $grouping;
                                $old_occurence = $occurence;
                            }
                            $replacement .= "<tr class='eme_dyndata_row'><td style='border: 1px solid black;padding: 5px;' class='eme_dyndata_column_left'>" . esc_html( $tmp_formfield['field_name'] ) . ":</td><td style='border: 1px solid black;padding: 5px;' class='eme_dyndata_column_right'> " . eme_answer2readable( $answer['answer'], $tmp_formfield, 1, '<br>', $target ) . '</td></tr>';
                        } else {
                            $replacement .= $tmp_formfield['field_name'] . ': ' . eme_answer2readable( $answer['answer'], $tmp_formfield, 1, '||', $target ) . "\n";
                        }
                    }
                }
                if ( $target == 'html' ) {
                    $replacement .= '</table>';
                }
                $replacement = eme_translate( $replacement, $ctx['lang'] );
                return eme_sanitize_placeholder_output( $replacement, $target, false );
            }
            return '';
        },
        '/#_FILES/' => function( $result, $matches, $ctx ) {
            $res_files = [];
            foreach ( $ctx['files'] as $file ) {
                if ( $ctx['target'] == 'html' ) {
                    $res_files[] = eme_get_uploaded_file_html( $file );
                } else {
                    $res_files[] = eme_neutralize_template_syntax( $file['name'], $ctx['target'] ) . ' [' . $file['url'] . ']';
                }
            }
            if ( $ctx['target'] == 'html' ) {
                return join( '<br>', $res_files );
            }
            return join( "\n", $res_files );
        },
        '/#_PERSONAL_FILES/' => function( $result, $matches, $ctx ) {
            $res_files = [];
            $person_files = eme_get_uploaded_files( $ctx['member']['person_id'], 'people' );
            foreach ( $person_files as $file ) {
                if ( $ctx['target'] == 'html' ) {
                    $res_files[] = eme_get_uploaded_file_html( $file );
                } else {
                    $res_files[] = eme_neutralize_template_syntax( $file['name'], $ctx['target'] ) . ' [' . $file['url'] . ']';
                }
            }
            if ( $ctx['target'] == 'html' ) {
                return join( '<br>', $res_files );
            }
            return join( "\n", $res_files );
        },
        '/#_FIELDNAME\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $field_key = $matches[1];
            $formfield = eme_get_formfield( $field_key );
            if ( ! empty( $formfield ) ) {
                $replacement = eme_translate( $formfield['field_name'], $ctx['lang'] );
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return null;
        },
        '/#_FIELD(VALUE)?\{(.+?)\}(\{.+?\})?/' => function( $result, $matches, $ctx ) {
            $target = $ctx['target'];
            $dyn_answers = $ctx['dyn_answers'];
            $take_answers_from_post = $ctx['take_answers_from_post'];
            $field_key = $matches[2];
            if ( isset( $matches[3] ) ) {
                $sep = substr( $matches[3], 1, -1 );
            } else {
                $sep = '||';
                if ( $target == 'html' ) {
                    $eol_sep = '<br>';
                } else {
                    $eol_sep = "\n";
                }
            }
            $formfield = eme_get_formfield( $field_key );
            if ( ! empty( $formfield ) ) {
                $matched_answers = [];
                foreach ( $ctx['answers'] as $answer ) {
                    if ( $answer['field_id'] == $formfield['field_id'] ) {
                        if ( $matches[1] == 'VALUE' || $take_answers_from_post ) {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 0, $sep, $target );
                        } else {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 1, $sep, $target );
                        }
                        $matched_answers[] = eme_sanitize_placeholder_output( $field_replace, $target, false );
                        break;
                    }
                }
                foreach ( $ctx['files'] as $file ) {
                    if ( $file['field_id'] == $formfield['field_id'] ) {
                        if ( $matches[1] == 'VALUE' && $formfield['field_type'] == 'file' ) {
                            if ( $target == 'html' ) {
                                $matched_answers[] = esc_url($file['url']) ;
                            } else {
                                $matched_answers[] = $file['url'] ;
                            }
                        } else {
                            if ( $target == 'html' ) {
                                $matched_answers[] = eme_get_uploaded_file_html( $file );
                            } else {
                                $matched_answers[] = eme_neutralize_template_syntax( $file['name'], $target ) . ' [' . $file['url'] . ']';
                            }
                        }
                    }
                }
                if ( empty( $matched_answers) && ! empty( $dyn_answers ) ) {
                    foreach ( $dyn_answers as $answer ) {
                        if ( $answer['field_id'] != $formfield['field_id'] ) {
                            continue;
                        }
                        if ( $matches[1] == 'VALUE' || $take_answers_from_post ) {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 0, $sep, $target );
                        } else {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 1, $sep, $target );
                        }
                        $matched_answers[] = eme_sanitize_placeholder_output( $field_replace, $target, false );
                    }
                }
                $replacement = join($eol_sep, $matched_answers);
                return eme_translate( $replacement, $ctx['lang'] );
            }
            return null;
        },
    ];

    return $handlers;
}

function eme_replace_member_placeholders( $format, $membership, $member, $target = 'html', $lang = '', $take_answers_from_post = 0 ) {
    $orig_target  = $target;
    if ( $target == 'htmlmail' ) {
        $target = 'html';
    }

    if (empty($format) || empty($membership)) return '';
    // replace EME language tags as early as possible
    $format = eme_translate_string( $format );

    if ( $member['person_id'] == -1 ) {
        // -1 ? then this is from a fake member
        $person         = eme_add_update_person_from_form( 0, '', '', '', 0, 0, 1 );
        $person_answers = [];
        $member_answers = eme_get_member_post_answers( $member, 0 ); // add the 0-option to exclude dynamic answers
        $dyn_answers    = [];
        $files          = [];
    } else {
        $person         = eme_get_person( $member['person_id'] );
        $person_answers = eme_get_person_answers( $member['person_id'] );
        if ( $take_answers_from_post ) {
            $member_answers = eme_get_member_post_answers( $member, 0 ); // add the 0-option to exclude dynamic answers
        } else {
            $member_answers = eme_get_nodyndata_member_answers( $member['member_id'] );
        }
        $dyn_answers = ( isset( $membership['properties']['dyndata'] ) ) ? eme_get_dyndata_member_answers( $member['member_id'] ) : [];
        $files       = eme_get_uploaded_files( $member['member_id'], 'members' );
    }
    $answers = array_merge( $member_answers, $person_answers );
    if ( empty( $lang ) && ! empty( $person['lang'] ) ) {
        $lang = $person['lang'];
    }
    if ( empty( $lang ) ) {
        $lang = eme_detect_lang();
    }

    $total_member_price = eme_get_total_member_price( $member );

    // no payment id yet? let's create one (can be old members, older imports, ...)
    if ( empty( $member['payment_id'] ) ) {
        $member['payment_id'] = eme_create_member_payment( $member['member_id'] );
    }

    // replace the generic placeholders
    $format = eme_replace_generic_placeholders( $format, $orig_target );

    $ph_handlers = eme_get_member_placeholder_handler_definitions();

    $needle_offset = 0;
    preg_match_all( '/#(ESC|URL)?@?_?[A-Za-z0-9_]+(\{(?>[^{}]+|(?2))*\})*+/', $format, $placeholders, PREG_OFFSET_CAPTURE );
    foreach ( $placeholders[0] as $orig_result ) {
        $result             = $orig_result[0];
        $orig_result_needle = $orig_result[1] - $needle_offset;
        $orig_result_length = strlen( $orig_result[0] );
        $replacement        = '';
        $found              = 0;
        $need_escape        = 0;

        # support for #_MEMBERxxx and #_MEMBER_xxx
        $result = preg_replace( '/#_MEMBER(_)?/', '#_', $result );

        if ( strstr( $result, '#ESC' ) ) {
            $result      = str_replace( '#ESC', '#', $result );
            $need_escape = 1;
        }

        $ctx = [
            'member' => $member,
            'membership' => $membership,
            'target' => $target,
            'orig_target' => $orig_target,
            'lang' => $lang,
            'answers' => $answers,
            'files' => $files,
            'dyn_answers' => $dyn_answers,
            'total_member_price' => $total_member_price,
            'need_escape' => $need_escape,
            'take_answers_from_post' => $take_answers_from_post,
        ];
        foreach ( $ph_handlers as $pattern => $handler ) {
            if ( preg_match( $pattern, $result, $matches ) ) {
                $replacement = $handler( $result, $matches, $ctx );
                if ( $replacement !== null ) {
                    $found = 1;
                    break;
                }
            }
        }
        if ( $found ) {
            // to be sure
            if ($replacement === null) {
                $replacement = "";
            }
            $format     = substr_replace( $format, $replacement, $orig_result_needle, $orig_result_length );
            $needle_offset += $orig_result_length - strlen( $replacement );
        }
    }

    $do_shortcode = 0;
    $format       = eme_replace_payment_gateway_placeholders( $format, $member['pg'], $total_member_price, $membership['properties']['currency'], $membership['properties']['vat_pct'], $orig_target, $lang, $do_shortcode );

    $format = eme_replace_membership_placeholders( $format, $membership, $orig_target, $lang, $do_shortcode );
    if ( $member['person_id'] != -1 ) {
        $format = eme_replace_people_placeholders( $format, $person, $orig_target, $lang, $do_shortcode );
    }

    // now some html
    if ( $target == 'html' ) {
        $format = eme_nl2br_save_html( $format );
    }

    return do_shortcode( $format );
}

function eme_get_membership_placeholder_handler_definitions() {
    static $handlers = [];
    if ( ! empty( $handlers ) ) {
        return $handlers;
    }

    $handlers = [
        '/#_NAME/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['membership']['name'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_DESCRIPTION/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['membership']['description'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true, false );
        },
        '/#_PRICE$/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $membership['properties']['price'];
            $currency = $membership['properties']['currency'];
            $replacement = eme_localized_price( $price, $currency );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE_NO_VAT/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $membership['properties']['price'] / ( 1 + $membership['properties']['vat_pct'] / 100 );
            $currency = $membership['properties']['currency'];
            $replacement = eme_localized_price( $price, $currency );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE_VAT_ONLY/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $membership['properties']['price'];
            $price = $price - $price / ( 1 + $membership['properties']['vat_pct'] / 100 );
            $currency = $membership['properties']['currency'];
            $replacement = eme_localized_price( $price, $currency );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE_VAT_PCT/' => function( $result, $matches, $ctx ) {
            $replacement = $ctx['membership']['properties']['vat_pct'];
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_PRICE{{.+}}$/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $membership['properties']['price'];
            $currency = $membership['properties']['currency'];
            $charge = eme_payment_gateway_extra_charge( $price, $matches[1] );
            $replacement = eme_localized_price( $price+$charge, $currency );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_CHARGE{{.+}}$/' => function( $result, $matches, $ctx ) {
            $membership = $ctx['membership'];
            $price = $membership['properties']['price'];
            $currency = $membership['properties']['currency'];
            $charge = eme_payment_gateway_extra_charge( $price, $matches[1] );
            $replacement = eme_localized_price( $charge, $currency );
            return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
        },
        '/#_CONTACT/' => function( $result, $matches, $ctx ) {
            $contact = eme_get_contact( $ctx['membership']['properties']['contact_id'] );
            if ( $contact ) {
                if ( $result == '#_CONTACTPERSON' ) {
                    $t_format = '#_NAME';
                } elseif ( $result == '#_CONTACTEMAIL' ) {
                    $t_format = '#_EMAIL';
                } else {
                    $t_format = $result;
                }
                $t_format = str_replace( '#_CONTACT', '#_', $t_format );
                $t_format = str_replace( '#_AUTHOR', '#_', $t_format );
                $person   = eme_get_person_by_wp_id( $contact->ID );
                if (empty($person)) {
                    $person = eme_fake_person_by_wp_id( $contact->ID );
                }
                if ( $t_format == '#_NAME' ) {
                    $t_format = '#_FULLNAME';
                }
                return eme_replace_people_placeholders( $t_format, $person, $ctx['target'], $ctx['lang'], 0 );
            }
            return '';
        },
        '/#_FIELDNAME\{(.+?)\}/' => function( $result, $matches, $ctx ) {
            $field_key = $matches[1];
            $formfield = eme_get_formfield( $field_key );
            if ( ! empty( $formfield ) ) {
                $replacement = eme_translate( $formfield['field_name'], $ctx['lang'] );
                return eme_sanitize_placeholder_output( $replacement, $ctx['target'], true );
            }
            return null;
        },
        '/#_FIELD(VALUE)?\{(.+?)\}(\{.+?\})?/' => function( $result, $matches, $ctx ) {
            $field_key = $matches[2];
            if ( isset( $matches[3] ) ) {
                $sep = substr( $matches[3], 1, -1 );
            } else {
                $sep = '||';
            }
            $formfield = eme_get_formfield( $field_key );
            if ( ! empty( $formfield ) && $formfield['field_purpose'] == 'memberships' ) {
                $field_id      = $formfield['field_id'];
                $field_replace = '';
                foreach ( $ctx['answers'] as $answer ) {
                    if ( $answer['field_id'] == $field_id ) {
                        if ( $matches[1] == 'VALUE' ) {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 0, $sep, $ctx['target'] );
                        } else {
                            $field_replace = eme_answer2readable( $answer['answer'], $formfield, 1, $sep, $ctx['target'] );
                        }
                        $field_replace = eme_sanitize_placeholder_output( $field_replace, $ctx['target'], false );
                    }
                }
                foreach ( $ctx['files'] as $file ) {
                    if ( $file['field_id'] == $field_id ) {
                        if ( $matches[1] == 'VALUE' && $formfield['field_type'] == 'file' ) {
                            if ( $ctx['target'] == 'html' ) {
                                $field_replace .= esc_url($file['url']) ;
                            } else {
                                $field_replace .= $file['url'] ;
                            }
                        } else {
                            if ( $ctx['target'] == 'html' ) {
                                $field_replace .= eme_get_uploaded_file_html( $file ) . '<br>';
                            } else {
                                $field_replace .= eme_neutralize_template_syntax( $file['name'], $ctx['target'] ) . ' [' . $file['url'] . ']' . "\n";
                            }
                        }
                    }
                }
                return eme_translate( $field_replace, $ctx['lang'] );
            }
            return null;
        },
    ];

    return $handlers;
}

function eme_replace_membership_placeholders( $format, $membership, $target = 'html', $lang = '', $do_shortcode = 1, $recursion_level = 0 ) {
    // replace EME language tags as early as possible
    $format = eme_translate_string( $format );

    $orig_target  = $target;
    if ( $target == 'htmlmail' ) {
        $target = 'html';
    }

    if ( ! empty( $membership ) && isset( $membership['membership_id'] ) ) {
        $answers = eme_get_membership_answers( $membership['membership_id'] );
        $files   = eme_get_uploaded_files( $membership['membership_id'], 'memberships' );
    } else {
        $answers = [];
        $files   = [];
    }

    // replace what we can inside curly brackets
    if ( $recursion_level <= 1 ) {
        $needle_offset = 0;
        preg_match_all( '/#(ESC|URL)?@?_?[A-Za-z0-9_]+(\{(?>[^{}]+|(?2))*\})(\{(?>[^{}]+|(?2))*\})?/', $format, $placeholders, PREG_OFFSET_CAPTURE );
        $curlies = array_merge( $placeholders[2], $placeholders[3] );
        foreach ( $curlies as $orig_result ) {
            if ( empty( $orig_result[0] ) ) {
                continue; // don't even handle empty results, avoid php warning
            }
            $orig_result_length = strlen( $orig_result[0] );
            if ( $orig_result_length <= 2 ) {
                continue; // strlen 2 is the empty {}, so no need to handle
            }
            $orig_result_needle = $orig_result[1] - $needle_offset;
            $replacement        = '';
            $found              = 1;
            if ( strstr( $orig_result[0], '#' ) ) {
                $replacement = eme_replace_membership_placeholders( $orig_result[0], $membership, $target, $lang, $do_shortcode, $recursion_level + 1 );
            } else {
                $found = 0;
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
    }

    if ( $recursion_level == 0 ) {
        // replace the generic placeholders
        $format = eme_replace_generic_placeholders( $format, $orig_target );
    }

    $ph_handlers = eme_get_membership_placeholder_handler_definitions();

    $needle_offset = 0;
    preg_match_all( '/#(ESC|URL)?@?_?[A-Za-z0-9_]+(\{(?>[^{}]+|(?2))*\})*+/', $format, $placeholders, PREG_OFFSET_CAPTURE );
    foreach ( $placeholders[0] as $orig_result ) {
        $result             = $orig_result[0];
        $orig_result_needle = $orig_result[1] - $needle_offset;
        $orig_result_length = strlen( $orig_result[0] );
        $replacement        = '';
        $found              = 0;

        # support for #_MEMBERSHIPxxx and #_MEMBERSHIP_xxx
        $result = preg_replace( '/#_MEMBERSHIP(_)?/', '#_', $result );

        $ctx = [
            'membership' => $membership,
            'target' => $target,
            'orig_target' => $orig_target,
            'lang' => $lang,
            'answers' => $answers,
            'files' => $files,
        ];
        foreach ( $ph_handlers as $pattern => $handler ) {
            if ( preg_match( $pattern, $result, $matches ) ) {
                $replacement = $handler( $result, $matches, $ctx );
                if ( $replacement !== null ) {
                    $found = 1;
                    break;
                }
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

    if ( $recursion_level == 0 ) {
        // replace leftover generic placeholders
        $format = eme_replace_generic_placeholders( $format, $orig_target );

        // now translate the format itself
        $format = eme_translate( $format, $lang );

        // now some html
        if ( $target == 'html' ) {
            $format = eme_nl2br_save_html( $format );
        }

        if ( $do_shortcode ) {
            $format = do_shortcode( $format );
        }
    }
    return $format;
}

function eme_import_csv_members() {
    if ( ! current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
        return __( 'Access denied', 'events-made-easy' );
    }

    //validate whether uploaded file is a csv file
    $csvMimes = [ 'text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain' ];
    if ( empty( $_FILES['eme_csv']['name'] ) || ! in_array( $_FILES['eme_csv']['type'], $csvMimes ) ) {
        return esc_html__( 'Invalid file type. Please upload a CSV file.', 'events-made-easy' );
    }
    if ( ! is_uploaded_file( $_FILES['eme_csv']['tmp_name'] ) ) {
        return __( 'Problem detected while uploading the file', 'events-made-easy' );
    }
    $updated   = 0;
    $inserted  = 0;
    $errors    = 0;
    $error_msg = '';
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV import
    $handle    = fopen( $_FILES['eme_csv']['tmp_name'], 'r' );
    if ( ! $handle ) {
        return __( 'Problem accessing the uploaded the file, maybe some security issue?', 'events-made-easy' );
    }
    // BOM as a string for comparison.
    $bom = "\xef\xbb\xbf";
    // Progress file pointer and get first 3 characters to compare to the BOM string.
    if ( fgets( $handle, 4 ) !== $bom ) {
        // BOM not found - rewind pointer to start of file.
        rewind( $handle );
    }
    if ( ! eme_is_empty_string( $_POST['enclosure'] ) ) {
        $enclosure = eme_sanitize_request( $_POST['enclosure'] );
        $enclosure = substr( $enclosure, 0, 1 );
    } else {
        $enclosure = '"';
    }
    if ( ! eme_is_empty_string( $_POST['delimiter'] ) ) {
        $delimiter = eme_sanitize_request( $_POST['delimiter'] );
    } else {
        $delimiter = ',';
    }

    // the things to sanitize differently, all the others get eme_sanitize_request
    $intval_fields = [ 'membership_id', 'person_id', 'related_member_id', 'status', 'paid', 'status_automatic', 'reminder', 'dgroupid', 'related_person_id', 'massmail', 'newsletter', 'gdpr' ];

    // get the first row as keys and lowercase them
    $headers = array_map( 'strtolower', fgetcsv( stream: $handle, separator: $delimiter, enclosure: $enclosure, escape: '') );

    // check required columns: membership, start_date and at least lastname or email
    if ( ! ( in_array( 'lastname', $headers ) || in_array( 'email', $headers ) ) || ! in_array( 'membership', $headers ) || ! in_array( 'start_date', $headers ) ) {
        return __( 'Not all required fields present.', 'events-made-easy' );
    } else {
        $empty_props = eme_init_person_props();
        // now loop over the rest
        while ( ( $row = fgetcsv( stream: $handle, separator: $delimiter, enclosure: $enclosure, escape: '') ) !== false ) {
            $line = array_combine( $headers, $row );
            // remove columns with empty values
            $line = eme_array_remove_empty_elements( $line );
            foreach ( $line as $key => $value ) {
                if ( preg_match( '/^(att|prop|answer)_/', $key ) ) {
                    continue; // raw value gets sanitized at insert — not free text
                }
                if ( in_array( $key, $intval_fields, true ) ) {
                    $line[ $key ] = intval( $value );
                } else {
                    $line[ $key ] = eme_sanitize_request( $value );
                }
            }
            if ( ! isset( $line['email'] ) ) {
                $line['email']    = '';
                $line['massmail'] = 0;
            }
            // if email empty: at least lastname is needed
            if (empty($line['email'] ) && !isset( $line['lastname'] ) ) {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (both email and lastname are empty): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                continue;
            }
            // also allow empty firstname
            if ( !isset( $line['firstname'] ) ) {
                $line['firstname'] = '';
            }
            if ( !isset( $line['lastname'] ) ) {
                $line['lastname'] = '';
            }
            if ( ! isset( $line['membership'] ) || ! isset( $line['start_date'] ) ) {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (not all required fields are present): %s', 'events-made-easy' ), print_r( $line, true ) ) );
                continue;
            }
            if ( ! empty( $line['email'] ) && ! eme_is_email( $line['email'] ) ) {
                ++$errors;
                // translators: %1$s is the field name, %2$s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (field %1$s not valid): %2$s', 'events-made-easy' ), 'email', implode( ',', $row ) ) );
                continue;
            }
            if ( isset( $line['start_date'] ) && ! eme_is_date( $line['start_date'] ) ) {
                ++$errors;
                // translators: %1$s is the field name, %2$s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (field %1$s not valid): %2$s', 'events-made-easy' ), 'start_date', implode( ',', $row ) ) );
                continue;
            }
            if ( isset( $line['end_date'] ) && ! eme_is_date( $line['end_date'] ) ) {
                ++$errors;
                // translators: %1$s is the field name, %2$s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (field %1$s not valid): %2$s', 'events-made-easy' ), 'end_date', implode( ',', $row ) ) );
                continue;
            }
            if ( isset( $line['creation_date'] ) && ! ( eme_is_date( $line['creation_date'] ) || eme_is_datetime( $line['creation_date'] ) ) ) {
                ++$errors;
                // translators: %1$s is the field name, %2$s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (field %1$s not valid): %2$s', 'events-made-easy' ), 'creation_date', implode( ',', $row ) ) );
                continue;
            }
            // also import properties
            foreach ( $line as $key => $value ) {
                if ( preg_match( '/^prop_(.*)$/', $key, $matches ) ) {
                    $prop = $matches[1];
                    if ( ! isset( $line['properties'] ) ) {
                        $line['properties'] = [];
                    }
                    if ( array_key_exists( $prop, $empty_props ) ) {
                        $line['properties'][ $prop ] = eme_kses( $value );
                    }
                }
            }

            $person_id  = 0;
            $membership = eme_get_membership( $line['membership'] );
            if ( $membership ) {
                // if the person already exists: update him
                $person = eme_get_matching_person( $line['lastname'], $line['firstname'], $line['email'] );
                if ( $person ) {
                    $person_id = $person['person_id'];
                } else {
                    $person = $line;
                    // status should be active, but it can also be provided for members, so we override it in case it was present
                    if ( isset( $person['status'] ) ) {
                        $person['status'] = EME_PEOPLE_STATUS_ACTIVE;
                    }
                    $person_id = eme_db_insert_person( $person );
                    if ( ! $person_id ) {
                        ++$errors;
                        // translators: %s is the CSV row data
                        $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (problem updating the person in the db): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                    }
                }
            } else {
                // if membership doesn't exist
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (membership does not exist): %s', 'events-made-easy' ), implode( ',', $row ) ) );
            }
            if ( $membership && $person_id ) {
                if ( isset( $line['start_date'] ) ) {
                    if ( ! isset( $line['end_date'] ) ) {
                        $line['end_date'] = eme_get_next_end_date( $membership, $line['start_date'] );
                    }
                } else {
                    $line['start_date'] = '';
                    $line['end_date']   = '';
                }
                $line['status']           = intval( $line['status'] ?? EME_MEMBER_STATUS_PENDING );
                $line['status_automatic'] = intval( $line['status_automatic'] ?? 1 );
                $line['paid']             = intval( $line['paid'] ?? 1 );
                $member_id                = eme_is_member( $person_id, $membership['membership_id'] );
                if ( $member_id ) {
                    eme_db_update_member( $member_id, $line, $membership );
                    ++$updated;
                } else {
                    $line['person_id'] = $person_id;
                    // if the memberid is present as value to import, do that too if the memberid doesn't exist yet
                    if ( ! empty( $line['member_id'] ) && empty( eme_get_member( $line['member_id'] ) ) ) {
                        $member_id = eme_db_insert_member( $line, $membership, $line['member_id'] );
                    } else {
                        $member_id = eme_db_insert_member( $line, $membership );
                    }
                    if ( $member_id ) {
                        // create/update the payment id, so an imported pending member can pay too
                        $payment_id = eme_create_member_payment( $member_id );
                        ++$inserted;
                    }
                }
                if ( $member_id ) {
                    // now handle all the extra info, in the CSV they need to be named like 'answer_XX_fieldname' (with XX being a number starting from 0, e.g. answer_0_myfieldname)
                    foreach ( $line as $key => $value ) {
                        if ( preg_match( '/^answer_(.*)$/', $key, $matches ) ) {
                            $field_name = $matches[1];
                            $formfield  = eme_get_formfield( $field_name );
                            if ( ! empty( $formfield ) && in_array( $formfield['field_purpose'], [ 'generic', 'members', 'people' ]) ) {
                                $field_id = $formfield['field_id'];
                                if ($formfield['field_purpose'] == 'people') {
                                    $type = 'person';
                                    $related_id = $person_id;
                                } else {
                                    $type = 'member';
                                    $related_id = $member_id;
                                }
                                eme_delete_answer_by_field( $type, $related_id, $field_id );
                                eme_insert_answer( $type, $related_id, $field_id, eme_sanitize_request( $value ) );
                            }
                        }
                    }
                } else {
                    ++$errors;
                    // translators: %s is the CSV row data
                    $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (problem inserting the member in the db): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                }
            }
        }
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- CSV import
    fclose( $handle );
    // translators: %1$d is the number of inserts, %2$d is the number of updates, %3$d is the number of errors
    $result = sprintf( __( 'Import finished: %1$d inserts, %2$d updates, %3$d errors', 'events-made-easy' ), $inserted, $updated, $errors );
    if ( $errors ) {
        $result .= '<br>' . $error_msg;
    }
    eme_member_recalculate_status();
    return $result;
}

function eme_import_csv_member_dynamic_answers() {
    if ( ! current_user_can( get_option( 'eme_cap_cleanup' ) ) ) {
        return __( 'Access denied', 'events-made-easy' );
    }

    //validate whether uploaded file is a csv file
    $csvMimes = [ 'text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain' ];
    if ( empty( $_FILES['eme_csv']['name'] ) || ! in_array( $_FILES['eme_csv']['type'], $csvMimes ) ) {
        return esc_html__( 'Invalid file type. Please upload a CSV file.', 'events-made-easy' );
    }
    if ( ! is_uploaded_file( $_FILES['eme_csv']['tmp_name'] ) ) {
        return __( 'Problem detected while uploading the file', 'events-made-easy' );
    }
    $inserted  = 0;
    $errors    = 0;
    $error_msg = '';
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV import
    $handle    = fopen( $_FILES['eme_csv']['tmp_name'], 'r' );
    if ( ! $handle ) {
        return __( 'Problem accessing the uploaded the file, maybe some security issue?', 'events-made-easy' );
    }
    // BOM as a string for comparison.
    $bom = "\xef\xbb\xbf";
    // Progress file pointer and get first 3 characters to compare to the BOM string.
    if ( fgets( $handle, 4 ) !== $bom ) {
        // BOM not found - rewind pointer to start of file.
        rewind( $handle );
    }
    if ( ! eme_is_empty_string( $_POST['enclosure'] ) ) {
        $enclosure = eme_sanitize_request( $_POST['enclosure'] );
        $enclosure         = substr( $enclosure, 0, 1 );
    } else {
        $enclosure = '"';
    }
    if ( ! eme_is_empty_string( $_POST['delimiter'] ) ) {
        $delimiter = eme_sanitize_request( $_POST['delimiter'] );
    } else {
        $delimiter = ',';
    }

    // the things to sanitize differently, all the others get eme_sanitize_request
    $intval_fields = [ 'membership_id', 'person_id', 'related_member_id', 'status', 'paid', 'status_automatic', 'reminder', 'dgroupid', 'related_person_id', 'massmail', 'newsletter', 'gdpr' ];

    // get the first row as keys and lowercase them
    $headers = array_map( 'strtolower', fgetcsv( stream: $handle, separator: $delimiter, enclosure: $enclosure, escape: '') );

    // check required columns
    if ( ! ( in_array( 'lastname', $headers ) || in_array( 'email', $headers ) ) || ! in_array( 'firstname', $headers ) || ! in_array( 'email', $headers ) || ! in_array( 'membership', $headers ) ) {
        return __( 'Not all required fields present.', 'events-made-easy' );
    } else {
        // now loop over the rest
        // a simple array to be able to increase occurence counter based on memberid and grouping
        $occurences = [];
        while ( ( $row = fgetcsv( stream: $handle, separator: $delimiter, enclosure: $enclosure, escape: '') ) !== false ) {
            $line = array_combine( $headers, $row );
            // remove columns with empty values
            $line = eme_array_remove_empty_elements( $line );
            foreach ( $line as $key => $value ) {
                if ( preg_match( '/^(att|prop|answer)_/', $key ) ) {
                    continue; // raw value gets sanitized at insert — not free text
                }
                if ( in_array( $key, $intval_fields, true ) ) {
                    $line[ $key ] = intval( $value );
                } else {
                    $line[ $key ] = eme_sanitize_request( $value );
                }
            }
            if ( ! isset( $line['email'] ) ) {
                $line['email']    = '';
                $line['massmail'] = 0;
            }
            // if email empty: at least lastname is needed
            if (empty($line['email'] ) && !isset( $line['lastname'] ) ) {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (both email and lastname are empty): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                continue;
            }
            // also allow empty firstname
            if ( !isset( $line['firstname'] ) ) {
                $line['firstname'] = '';
            }
            if ( !isset( $line['lastname'] ) ) {
                $line['lastname'] = '';
            }
            if ( !isset( $line['membership'] ) ) {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (not all required fields are present): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                continue;
            }

            $person_id  = 0;
            $membership = eme_get_membership( $line['membership'] );
            if ( $membership ) {
                $person = eme_get_matching_person( $line['lastname'], $line['firstname'], $line['email'] );
                if ( $person ) {
                    $person_id = $person['person_id'];
                } else {
                    ++$errors;
                    // translators: %s is the CSV row data
                    $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (person does not exist): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                    continue;
                }
            } else {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (membership does not exist): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                continue;
            }
            if ( $person_id ) {
                $member_id = eme_is_member( $person_id, $membership['membership_id'] );
                if ( $member_id ) {
                    if ( ! isset( $occurences[ $member_id ] ) ) {
                        $occurences[ $member_id ] = [];
                    }
                    // make sure grouping_id contains a sensible value (we call it "index" now, but keep "grouping" for backwards compat)
                    if ( isset( $line['index'] ) ) {
                        $grouping_id = intval( $line['index'] );
                        if ( $grouping_id < 1 ) {
                            $grouping_id = 1;
                        }
                    } elseif ( isset( $line['grouping'] ) ) {
                        $grouping_id = intval( $line['grouping'] );
                        if ( $grouping_id < 1 ) {
                            $grouping_id = 1;
                        }
                    } else {
                        $grouping_id = 1;
                    }
                    if ( ! isset( $occurences[ $member_id ][ $grouping_id ] ) ) {
                        $occurence = 0;
                    } else {
                        $occurence = $occurences[ $member_id ][ $grouping_id ];
                        ++$occurence;
                    }
                    $occurences[ $member_id ][ $grouping_id ] = $occurence;
                    // handle all the extra info, in the CSV they need to be named like 'answer_XX_fieldname' (with XX being a number starting from 0, e.g. answer_0_myfieldname)
                    foreach ( $line as $key => $value ) {
                        if ( preg_match( '/^answer_(.*)$/', $key, $matches ) ) {
                            $field_name = $matches[1];
                            $formfield  = eme_get_formfield( $field_name );
                            if ( ! empty( $formfield ) && $formfield['field_purpose'] == 'members' ) {
                                $field_id = $formfield['field_id'];
                                $type = 'member';
                                eme_delete_answer_by_field( $type, $member_id, $field_id, $grouping_id, $occurence );
                                eme_insert_answer( $type, $member_id, $field_id, eme_sanitize_request( $value ), $grouping_id, $occurence );
                                ++$inserted;
                            }
                        }
                    }
                } else {
                    ++$errors;
                    // translators: %s is the CSV row data
                    $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (member does not exist): %s', 'events-made-easy' ), implode( ',', $row ) ) );
                }
            } else {
                ++$errors;
                // translators: %s is the CSV row data
                $error_msg .= '<br>' . esc_html( sprintf( __( 'Not imported (no matching person found): %s', 'events-made-easy' ), implode( ',', $row ) ) );
            }
        }
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- CSV import
    fclose( $handle );
    // translators: %1$d is the number of inserts, %2$d is the number of errors
    $result = sprintf( __( 'Import finished: %1$d inserts, %2$d errors', 'events-made-easy' ), $inserted, $errors );
    if ( $errors ) {
        $result .= '<br>' . $error_msg;
    }
    return $result;
}

/**
 * SnapSelect-compatible endpoint for the "transfer to person" field.
 * Returns { Records:[{id, text}], TotalRecordCount } with paging support.
 * Extra POST params: exclude_personid, membership_id, related_member_id.
 */
function eme_ajax_memberperson_snapselect() {
    global $wpdb;
    $people_table  = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;

    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        wp_die();
    }

    $q                 = strtolower( eme_sanitize_request( $_REQUEST['q'] ?? '' ) );
    $exclude_personid  = intval( $_REQUEST['exclude_personid'] ?? 0 );
    $membership_id     = intval( $_REQUEST['membership_id'] ?? 0 );
    $related_member_id = intval( $_REQUEST['related_member_id'] ?? 0 );
    $pagesize          = intval( $_REQUEST['pagesize'] ?? 20 );
    $mysql_pagesize    = $pagesize +1;
    $page              = max( 1, intval( $_REQUEST['page'] ?? 1 ) );
    $start             = ( $page - 1 ) * $pagesize;

    if (!empty($q)) {
        $like = '%' . $wpdb->esc_like( $q ) . '%';
        $search = $wpdb->prepare("(people.lastname LIKE %s OR people.firstname LIKE %s OR people.email LIKE %s)", $like, $like, $like);
    } else {
        $search = '(1=1)';
    }

    if ( $exclude_personid > 0 ) {
        $search .= $wpdb->prepare(" AND people.person_id != %d", $exclude_personid);
    }
    if ( $related_member_id > 0 ) {
        $search .= $wpdb->prepare(" AND members.member_id != %d", $related_member_id);
    }
    if ( $membership_id > 0 ) {
        $search .= $wpdb->prepare(" AND (members.membership_id != %d OR members.membership_id IS NULL OR members.status = %d OR members.status IS NULL)", $membership_id, EME_MEMBER_STATUS_EXPIRED);
    }

    $sql       = "SELECT people.person_id, people.lastname, people.firstname, people.email
        FROM $people_table AS people
        LEFT JOIN $members_table AS members ON members.person_id = people.person_id
        WHERE $search ORDER BY people.lastname, people.firstname LIMIT $start, $mysql_pagesize"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

    $records     = [];
    foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $item ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $records[] = [
            'id'   => intval( $item['person_id'] ),
            'text' => eme_format_full_name( $item['firstname'], $item['lastname'], $item['email'] ),
        ];
    }
    $hasMore = count($records) > $pagesize;
    if ($hasMore)
        $records = array_slice($records, 0, $pagesize);
    print wp_json_encode( [ 'Records' => $records, 'hasMore' => $hasMore ] );
    wp_die();
}

/**
 * SnapSelect-compatible endpoint for the "related member / head of family" field.
 * Returns { Records:[{id, text}], TotalRecordCount } with paging support.
 * Extra POST params: member_id, membership_id.
 */
function eme_ajax_membermainaccount_snapselect() {
    global $wpdb;
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        wp_die();
    }

    $q             = strtolower( eme_sanitize_request( $_REQUEST['q'] ?? '' ) );
    $member_id     = intval( $_REQUEST['member_id'] ?? 0 );
    $membership_id = intval( $_REQUEST['membership_id'] ?? 0 );
    $pagesize      = intval( $_REQUEST['pagesize'] ?? 20 );
    $page          = max( 1, intval( $_REQUEST['page'] ?? 1 ) );
    $offset        = ( $page - 1 ) * $pagesize;

    $like = '%' . $wpdb->esc_like( $q ) . '%';
    $search = $wpdb->prepare("(lastname LIKE %s OR firstname LIKE %s OR email LIKE %s) AND members.related_member_id=0", $like, $like, $like);
    if ( $member_id > 0 ) {
        $search .= $wpdb->prepare(" AND members.member_id != %d", $member_id);
    }
    if ( $membership_id > 0 ) {
        $search .= $wpdb->prepare(" AND members.membership_id != %d", $membership_id);
    }

    $paged   = eme_get_members( '', $search, $offset, $pagesize + 1 ); // get 1 element more so the hasMore calc works
    $records = [];
    foreach ( $paged as $item ) {
        $records[] = [
            'id'   => intval( $item['member_id'] ),
            'text' => eme_format_full_name( $item['firstname'], $item['lastname'], $item['email'] ),
        ];
    }
    $hasMore = count($records) > $pagesize;
    if ($hasMore)
        $records = array_slice($records, 0, $pagesize);
    print wp_json_encode( [ 'Records' => $records, 'hasMore' => $hasMore ] );

    wp_die();
}

add_action( 'wp_ajax_eme_memberperson_snapselect',     'eme_ajax_memberperson_snapselect' );
add_action( 'wp_ajax_eme_membermainaccount_snapselect', 'eme_ajax_membermainaccount_snapselect' );

add_action( 'wp_ajax_eme_members_list', 'eme_ajax_members_list' );
add_action( 'wp_ajax_eme_members_snapselect', 'eme_ajax_members_snapselect' );
add_action( 'wp_ajax_eme_memberships_list', 'eme_ajax_memberships_list' );
add_action( 'wp_ajax_eme_manage_members', 'eme_ajax_manage_members' );
add_action( 'wp_ajax_eme_manage_memberships', 'eme_ajax_manage_memberships' );
add_action( 'wp_ajax_eme_store_members_query', 'eme_ajax_store_members_query' );

function eme_ajax_memberships_list() {
    global $wpdb;
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        $ajaxResult['Result']      = 'ERROR';
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) );
        print wp_json_encode( $ajaxResult );
        wp_die();
    }
    $status_active = EME_MEMBER_STATUS_ACTIVE;
    $status_grace  = EME_MEMBER_STATUS_GRACE;
    $table         = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $ajaxResult    = [];

    $formfields = eme_get_formfields( '', 'memberships' );
    $membership_status_array = eme_membership_status();
    $where_arr   = [];
    $used_field_id = intval( $_POST['used_field_id'] ?? 0 );
    if ( $used_field_id ) {
        $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
        $where_arr[] = $wpdb->prepare( "membership_id IN (SELECT related_id FROM $answers_table WHERE type='membership' AND field_id=%d)", $used_field_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    $where = '';
    if ( $where_arr ) {
        $where = 'WHERE ' . implode( ' AND ', $where_arr );
    }

    $prepared_sql = "SELECT COUNT(*) FROM $table $where"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $recordCount = $wpdb->get_var( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $limit       = eme_get_ftable_limit();
    $orderby     = eme_get_ftable_orderby('status DESC') ?: 'ORDER BY status DESC, name ASC';

    $prepared_sql = $wpdb->prepare("SELECT membership_id,COUNT(*) AS familymembercount FROM $members_table WHERE status IN (%d,%d) AND related_member_id>0 GROUP BY membership_id", $status_active, $status_grace); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $res         = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $familymembercount = [];
    foreach ( $res as $val ) {
        $familymembercount[ $val['membership_id'] ] = $val['familymembercount'];
    }
    $prepared_sql = $wpdb->prepare("SELECT membership_id,COUNT(*) AS mainmembercount FROM $members_table WHERE status IN (%d,%d) AND related_member_id=0 GROUP BY membership_id", $status_active, $status_grace); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $res         = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $mainmembercount = [];
    foreach ( $res as $val ) {
        $mainmembercount[ $val['membership_id'] ] = $val['mainmembercount'];
    }

    $prepared_sql = "SELECT * FROM $table $where $orderby $limit"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $rows    = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $records = [];
    foreach ( $rows as $item ) {
        if ( empty( $item['name'] ) ) {
            $item['name'] = __( 'No name', 'events-made-easy' );
        }
        $item['properties'] = eme_init_membership_props( eme_json_decode_safe( $item['properties'] ) );
        $contact            = eme_get_contact( $item['properties']['contact_id'] );
        $contact_email      = $contact->user_email;
        $contact_name       = $contact->display_name;

        $record                  = [];
        $record['membership_id'] = $item['membership_id'];
        $record['name'] = "";
        if ($item['status']==0) {
            $record['name'] = "<s>";
        }
        if ( current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            $record['name'] .= "<a href='" . esc_url( admin_url( 'admin.php?page=eme-memberships&eme_admin_action=edit_membership&membership_id=' . $item['membership_id'] ) ) . "' title='" . esc_attr__( 'Edit membership', 'events-made-easy' ) . "'>" . esc_html( $item['name'] ) . '</a>';
        } else {
            $record['name'] .= esc_html( $item['name'] );
        }
        if ($item['status']==0) {
            $record['name'] .= "</s>";
        }

        if ( eme_is_empty_string( $item['properties']['member_form_text'] ) && empty( $item['properties']['member_form_tpl'] ) ) {
            $record['name'] .= "&nbsp;<img style='vertical-align: middle;' src='" . esc_url(EME_PLUGIN_URL) . "images/warning.png' alt='warning' title='" . esc_attr__( 'No membership form has been defined for this membership, a simple default will be used.', 'events-made-easy' ) . "'>";
        }

        $record['description'] = esc_html( $item['description'] );
        $record['status'] = esc_html( $membership_status_array[$item['status']] );
        if ( ! isset( $familymembercount[ $item['membership_id'] ] ) ) {
            $familymembercount[ $item['membership_id'] ] = 0;
        }
        if ( ! isset( $mainmembercount[ $item['membership_id'] ] ) ) {
            $mainmembercount[ $item['membership_id'] ] = 0;
        }
        $total = $mainmembercount[ $item['membership_id'] ] + $familymembercount[ $item['membership_id'] ];
        if ( ! empty( $item['properties']['family_membership'] ) ) {
            // translators: %1$d is the number of head-of-family accounts, %2$d is the number of family members
            $record['membercount'] = $total . ' (' . sprintf( esc_html__( '%1$d head of the family accounts + %2$d family members', 'events-made-easy' ), $mainmembercount[ $item['membership_id'] ], $familymembercount[ $item['membership_id'] ] ) . ')';
        } else {
            $record['membercount'] = $total;
        }
        $record['contact'] = esc_html( "$contact_name ($contact_email)" );
        $answers           = eme_get_membership_answers( $item['membership_id'] );
        foreach ( $formfields as $formfield ) {
            foreach ( $answers as $val ) {
                if ( $val['field_id'] == $formfield['field_id']) {
                    $tmp_answer = eme_answer2readable( $val['answer'], $formfield, 1, ',', 'html', 1 );
                    // the 'FIELD_' value is used by the container-js
                    $key = 'FIELD_' . $val['field_id'];
                    if ( isset( $record[ $key ] ) ) {
                        $record[ $key ] .= "<br>$tmp_answer";
                    } else {
                        $record[ $key ] = $tmp_answer;
                    }
                }
            }
        }
        $files = eme_get_uploaded_files( $item['membership_id'], 'memberships' );
        foreach ( $files as $file ) {
            $key = 'FIELD_' . $file['field_id'];
            $record[$key] = ($record[$key] ?? '') . eme_get_uploaded_file_html( $file );
        }

        $records[] = $record;
    }
    $ajaxResult['Result']           = 'OK';
    $ajaxResult['Records']          = $records;
    $ajaxResult['TotalRecordCount'] = $recordCount;
    print wp_json_encode( $ajaxResult );
    wp_die();
}

function eme_ajax_members_list( ) {
    global $wpdb;
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    $eme_member_status_array = eme_member_status_array();
    $pgs                     = eme_payment_gateways();
    $ajaxResult              = [];

    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        $ajaxResult['Result']      = 'ERROR';
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) );
        print wp_json_encode( $ajaxResult );
        wp_die();
    }

    $search_terms = eme_json_decode_safe(eme_sanitize_request($_POST));
    $count_sql = eme_get_sql_members_searchfields( $search_terms, 1 );
    $sql       = eme_get_sql_members_searchfields( $search_terms);

    $recordCount = $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $rows        = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $wp_users    = eme_get_indexed_users();
    if ( get_option( 'eme_members_show_people_info' ) ) {
        $formfields = eme_get_formfields( '', 'members,people,generic' );
    } else {
        $formfields = eme_get_formfields( '', 'members,generic' );
    }
    $records = [];
    foreach ( $rows as $item ) {
        $record     = [];
        $item = eme_get_extra_member_data( $item );
        $membership = eme_get_membership( $item['membership_id'] );
        // we can sort on member_id, but in our constructed sql , we have members.member_id and ans.member_id
        // some mysql databases don't like it if you then just sort on member_id, so we'll change it to members.member_id
        $record['members.member_id'] = $item['member_id'];
        $record['related_member_id'] = '';
        if ( $item['related_member_id'] ) {
            $familytext     = esc_html( __( '(family member)', 'events-made-easy' ) );
            $related_member = eme_get_member( $item['related_member_id'] );
            if ( $related_member ) {
                $related_person              = eme_get_person( $related_member['person_id'] );
                $record['related_member_id'] = "<a href='" . esc_url( admin_url( 'admin.php?page=eme-members&eme_admin_action=edit_member&member_id=' . $item['related_member_id'] ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( eme_format_full_name( $related_person['firstname'], $related_person['lastname'], $related_person['email'] ) ) . '</a>';
                $familytext                 .= '<br>' . esc_html__( 'Head of the family: ', 'events-made-easy' ) . $record['related_member_id'];
            }
        } elseif ( ! empty( $membership['properties']['family_membership'] ) ) {
            $familytext = '<br>' . esc_html__( '(head of the family)', 'events-made-easy' );
        } else {
            $familytext = '';
        }

        $record['lastname']   = "<a href='" . esc_url( admin_url( 'admin.php?page=eme-members&eme_admin_action=edit_member&member_id=' . $item['member_id'] ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( $item['lastname'] ) . '</a> ' . $familytext;
        $record['firstname']  = "<a href='" . esc_url( admin_url( 'admin.php?page=eme-members&eme_admin_action=edit_member&member_id=' . $item['member_id'] ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( $item['firstname'] ) . '</a> ' . $familytext;
        $record['email']      = "<a href='" . esc_url( admin_url( 'admin.php?page=eme-members&eme_admin_action=edit_member&member_id=' . $item['member_id'] ) ) . "' title='" . esc_attr__( 'Edit member', 'events-made-easy' ) . "'>" . esc_html( $item['email'] ) . '</a> ' . $familytext;
        $record['birthdate']  = eme_localized_date( $item['birthdate'], EME_TIMEZONE, 1 );
        $record['birthplace'] = esc_html( $item['birthplace'] );
        $record['address1']   = esc_html( $item['address1'] );
        $record['address2']   = esc_html( $item['address2'] );
        $record['city']       = esc_html( $item['city'] );
        $record['zip']        = esc_html( $item['zip'] );
        if ( ! empty( $item['state_code'] ) ) {
            $record['state'] = esc_html( eme_get_state_name( $item['state_code'], $item['country_code'] ) );
        } else {
            $record['state'] = '';
        }
        if ( ! empty( $item['country_code'] ) ) {
            $record['country'] = esc_html( eme_get_country_name( $item['country_code'] ) );
        } else {
            $record['country'] = '';
        }
        if ( $membership ) {
            $record['membership_name'] = esc_html( $membership['name'] );
        } else {
            $record['membership_name'] = '';
        }
        $record['start_date']      = eme_localized_date( $item['start_date'], EME_TIMEZONE, 1 );
        $record['end_date']        = eme_localized_date( $item['end_date'], EME_TIMEZONE, 1 );
        $record['usage_count']     = $item['properties']['usage_count'] .' ('. __( 'Max:', 'events-made-easy' ) .' '.$membership['properties']['max_usage_count']. ')';
        $record['creation_date']   = eme_localized_datetime( $item['creation_date'], EME_TIMEZONE, 1 );
        $record['last_seen']       = eme_localized_datetime( $item['last_seen'], EME_TIMEZONE, 1 );
        $record['payment_date']    = eme_localized_datetime( $item['payment_date'], EME_TIMEZONE, 1 );
        $record['reminder']        = intval( $item['reminder'] );
        $record['reminder_date']   = eme_localized_datetime( $item['reminder_date'], EME_TIMEZONE, 1 );
        $record['membershipprice'] = eme_localized_price( $membership['properties']['price'], $membership['properties']['currency'] );
        $record['totalprice']      = eme_localized_price( eme_get_total_member_price( $item ), $membership['properties']['currency'] );
        $record['discount']        = eme_localized_price( $item['discount'], $membership['properties']['currency'] );
        // dcodes_used is still eme_json_encode_safed here
        $record['dcodes_used']   = eme_esc_html( eme_json_decode_safe( $item['dcodes_used'] ) );
        $record['renewal_count'] = intval( $item['renewal_count'] );
        $record['paid']          = ( $item['paid'] == 1 ) ? esc_html__( 'Yes', 'events-made-easy' ) : esc_html__( 'No', 'events-made-easy' );
        $record['payment_id']    = esc_html( $item['payment_id'] );
        // translators: %d is the payment ID
        $record['unique_nbr']    = "<span title='" . esc_attr( sprintf( __( 'This is based on the payment ID of the member: %d', 'events-made-easy' ), $item['payment_id'] ) ) . "'>" . esc_html( eme_unique_nbr_formatted( $item['unique_nbr'] ) ) . '</span>';
        $record['status']        = $eme_member_status_array[ $item['status'] ];
        $record['wp_id']         = esc_html( $item['wp_id'] );
        if ( $item['wp_id'] && isset( $wp_users[ $record['wp_id'] ] ) ) {
            $record['wp_user'] = esc_html( $wp_users[ $record['wp_id'] ] );
        } else {
            $record['wp_user'] = '';
        }

        if ( ! empty( $item['pg'] ) ) {
            if ( isset( $pgs[ $item['pg'] ] ) ) {
                $record['pg'] = esc_html( $pgs[ $item['pg'] ] );
            } else {
                $record['pg'] = 'UNKNOWN';
            }
            if ( ($item['pg'] == 'payconiq'||$item['pg'] == 'bancontactwero') && ! empty( $item['pg_pid'] ) ) {
                $record['pg'] .= "<br><button id='button_".$item['payment_id']."' class='button action eme_iban_button norowselectonclick' data-pg_pid='".$item['pg_pid']."'>".esc_html__('Get IBAN', 'events-made-easy')."</button><span id='bancontactwero_".$item['payment_id']."'></span>";
            }
        } else {
            $record['pg'] = '';
        }
        $record['pg_pid'] = esc_html( $item['pg_pid'] );
        $answers          = eme_get_member_answers( $item['member_id'] );
        foreach ( $formfields as $formfield ) {
            foreach ( $answers as $val ) {
                if ( $val['field_id'] == $formfield['field_id']) {
                    $tmp_answer = eme_answer2readable( $val['answer'], $formfield, 1, ',', 'html', 1 );
                    // the 'FIELD_' value is used by the container-js
                    $key = 'FIELD_' . $val['field_id'];
                    if ( isset( $record[ $key ] ) ) {
                        $record[ $key ] .= "<br>$tmp_answer";
                    } else {
                        $record[ $key ] = $tmp_answer;
                    }
                }
            }
        }
        $files1 = eme_get_uploaded_files( $item['member_id'], 'members' );
        $files2 = eme_get_uploaded_files( $item['person_id'], 'people' );
        $files  = array_merge( $files1, $files2 );
        foreach ( $files as $file ) {
            $key = 'FIELD_' . $file['field_id'];
            $record[$key] = ($record[$key] ?? '') . eme_get_uploaded_file_html( $file );
        }
        $records[] = $record;
    }
    $ajaxResult['Result']           = 'OK';
    $ajaxResult['Records']          = $records;
    $ajaxResult['TotalRecordCount'] = $recordCount;
    print wp_json_encode( $ajaxResult );
    wp_die();
}

function eme_ajax_members_snapselect() {
    global $wpdb;

    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        print wp_json_encode( [ 'Result' => 'ERROR', 'htmlmessage' => eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) ) ] );
        wp_die();
    }

    $people_table      = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
    $members_table     = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $memberships_table = EME_DB_PREFIX . EME_MEMBERSHIPS_TBNAME;
    $q                 = strtolower( eme_sanitize_request( $_REQUEST['q'] ?? '' ) );
    if (!empty($q)) {
        $like = '%' . $wpdb->esc_like( $q ) . '%';
        $where = $wpdb->prepare("(people.lastname LIKE %s OR people.firstname LIKE %s OR people.email LIKE %s)", $like, $like, $like);
    } else {
        $where = '(1=1)';
    }
	$pagesize = intval( $_REQUEST['pagesize'] ?? 20 );
    $mysql_pagesize = $pagesize+1;
    $start     = ( isset( $_REQUEST['page'] ) && intval( $_REQUEST['page'] ) > 0 ) ? ( intval( $_REQUEST['page'] ) - 1 ) * $pagesize : 0;
    $sql       = "SELECT members.member_id, people.lastname, people.firstname, people.email, people.wp_id, memberships.name AS membership_name
        FROM $members_table AS members
        LEFT JOIN $memberships_table AS memberships ON members.membership_id=memberships.membership_id
        LEFT JOIN $people_table as people ON members.person_id=people.person_id
        WHERE $where ORDER BY people.lastname, people.firstname LIMIT $start,$mysql_pagesize"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

    $records     = [];
    $members     = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    foreach ( $members as $member ) {
        $records[] = [
            'id'   => $member['member_id'],
            'text' => eme_format_full_name( $member['firstname'], $member['lastname'], $member['email'] ) . ' (' . $member['membership_name'] . ')'
        ];
    }
    $hasMore = count($records) > $pagesize;
    if ($hasMore)
        $records = array_slice($records, 0, $pagesize);
    print wp_json_encode( [ 'Records' => $records, 'hasMore' => $hasMore ] );
    wp_die();
}

function eme_ajax_store_members_query() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( ! current_user_can( get_option( 'eme_cap_list_members' ) ) ) {
        wp_die();
    }
    if ( ! empty( $_POST['dynamicgroupname'] ) ) {
        $group         = [];
        $group['type'] = 'dynamic_members';
        $group['name']     = eme_sanitize_request( $_POST['dynamicgroupname'] ) . ' ' . __( '(Dynamic)', 'events-made-easy' );
        $search_terms      = [];
        // the same as in add_update_group
        $search_fields = [ 'search_membershipids', 'search_memberstatus', 'search_person', 'search_groups', 'search_memberid', 'search_customfieldids', 'search_customfieldvalues', 'search_customfieldexact' ];
        //$search_fields = [ 'search_membershipids', 'search_memberstatus', 'search_person', 'search_groups', 'search_memberid', 'search_customfields', 'search_customfieldids', 'search_exactmatch'];
        foreach ( $search_fields as $search_field ) {
            if ( isset( $_POST[ $search_field ] ) ) {
                $search_terms[ $search_field ] = eme_sanitize_request( $_POST[ $search_field ] );
            }
        }
        $group['search_terms'] = eme_json_encode_safe( $search_terms );
        $new_group_id = eme_db_insert_group($group);
        if ($new_group_id) {
            $fTableResult['htmlmessage'] = eme_message_ok_div( __( 'Dynamic group added', 'events-made-easy' ) );
        } else {
            $fTableResult['htmlmessage'] = eme_message_error_div( __( 'There was a problem adding the group', 'events-made-easy' ) );
        }
    } else {
        $fTableResult['htmlmessage'] = eme_message_error_div( __( 'Please enter a name for the group', 'events-made-easy' ) );
    }
    print wp_json_encode( $fTableResult );
    wp_die();
}

function eme_ajax_manage_members() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    if ( isset( $_POST['do_action'] ) ) {
        $do_action    = eme_sanitize_request( $_POST['do_action'] );
        $send_mail    = intval( $_POST['send_mail'] ?? 1 );
        $trash_person = intval( $_POST['trash_person'] ?? 0 );

        $ids     = eme_sanitize_request($_POST['member_id']);
        $ids_arr = explode( ',', $ids );
        if ( ! eme_is_integer_array( $ids_arr ) || ! current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            $fTableResult['Result']      = 'ERROR';
            $fTableResult['htmlmessage'] = eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) );
            print wp_json_encode( $fTableResult );
            wp_die();
        }

        switch ( $do_action ) {
        case 'deleteMembers':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_delete_members( $ids_arr, $trash_person );
            break;
        case 'acceptPayment':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_payment_membership( $ids_arr, $send_mail );
            break;
        case 'markUnpaid':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_set_member_unpaid( $ids_arr, 'updateMember', $send_mail );
            break;
        case 'stopMembership':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_stop_membership( $ids_arr, 'stopMember', $send_mail );
            break;
        case 'resendPendingMember':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_resend_pending_member( $ids_arr, $do_action );
            break;
        case 'resendPaidMember':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_resend_paid_member( $ids_arr, $do_action );
            break;
        case 'resendExpirationReminders':
            header( 'Content-type: application/json; charset=utf-8' );
            eme_ajax_action_resend_member_reminders( $ids_arr );
            break;
        case 'memberMails':
            header( 'Content-type: application/json; charset=utf-8' );
            $template_id_subject = intval( $_POST['membermail_template_subject'] ?? 0 );
            $template_id         = intval( $_POST['membermail_template'] ?? 0 );
            if ( $template_id_subject && $template_id ) {
                eme_ajax_action_send_member_mails( $ids_arr, $template_id_subject, $template_id );
            } else {
                $ajaxResult                = [];
                $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'Content of subject or body was empty, no mail has been sent.', 'events-made-easy' ) );
                $ajaxResult['Result']      = 'ERROR';
                print wp_json_encode( $ajaxResult );
                wp_die();
            }
            break;
        case 'pdf':
            $template_id        = intval( $_POST['pdf_template'] ?? 0 );
            $template_id_header = intval( $_POST['pdf_template_header'] ?? 0 );
            $template_id_footer = intval( $_POST['pdf_template_footer'] ?? 0 );
            if ( $template_id ) {
                eme_ajax_generate_member_pdf( $ids_arr, $template_id, $template_id_header, $template_id_footer );
            }
            break;
        case 'html':
            $template_id        = intval( $_POST['html_template'] ?? 0 );
            $template_id_header = intval( $_POST['html_template_header'] ?? 0 );
            $template_id_footer = intval( $_POST['html_template_footer'] ?? 0 );
            if ( $template_id ) {
                eme_ajax_generate_member_html( $ids_arr, $template_id, $template_id_header, $template_id_footer );
            }
            break;
        }
    }
    wp_die();
}

function eme_ajax_manage_memberships() {
    $ajaxResult = [];
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    header( 'Content-type: application/json; charset=utf-8' );
    if ( isset( $_POST['do_action'] ) ) {
        $do_action = eme_sanitize_request( $_POST['do_action'] );

        $ids     = eme_sanitize_request( $_POST['membership_id'] ?? '' );
        $ids_arr = explode( ',', $ids );
        // no ids is only valid for the statistics: that means all memberships
        $ids_ok  = ( $ids === '' ) ? ( $do_action == 'showMembershipStats' ) : eme_is_integer_array( $ids_arr );
        if ( ! $ids_ok || ! current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
            $ajaxResult['Result']      = 'ERROR';
            $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'Access denied!', 'events-made-easy' ) );
            print wp_json_encode( $ajaxResult );
            wp_die();
        }
        switch ( $do_action ) {
        case 'showMembershipStats':
            $ajaxResult['Result']      = 'OK';
            $ajaxResult['htmlmessage'] = eme_get_membership_stats( $ids );
            print wp_json_encode( $ajaxResult );
            break;
        case 'deleteMemberships':
            foreach ( $ids_arr as $membership_id ) {
                eme_delete_membership( $membership_id );
            }
            $ajaxResult['Result']      = 'OK';
            $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'Memberships deleted.', 'events-made-easy' ) );
            print wp_json_encode( $ajaxResult );
            break;
        }
    }
    wp_die();
}

function eme_ajax_action_send_member_mails( $ids_arr, $subject_template_id, $body_template_id ) {
    $mail_ok        = 1;
    $mail_text_html = get_option( 'eme_mail_send_html' ) ? 'html' : 'text';
    $subject        = eme_get_template_format_plain( $subject_template_id );
    $body           = eme_get_template_format_plain( $body_template_id );
    $ajaxResult     = [];
    if ( eme_is_empty_string( $subject ) || eme_is_empty_string( $body ) ) {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'Content of subject or body was empty, no mail has been sent.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
        print wp_json_encode( $ajaxResult );
        return;
    }
    foreach ( $ids_arr as $member_id ) {
        $member     = eme_get_member( $member_id );
        $person     = eme_get_person( $member['person_id'] );
        $membership = eme_get_membership( $member['membership_id'] );
        if ( $person && is_array( $person ) ) {
            $contact       = eme_get_contact( $membership['properties']['contact_id'] );
            $contact_email = $contact->user_email;
            $contact_name  = $contact->display_name;
            $tmp_subject   = eme_replace_member_placeholders( $subject, $membership, $member, $mail_text_html );
            $tmp_message   = eme_replace_member_placeholders( $body, $membership, $member, $mail_text_html );
            $person_name   = eme_format_full_name( $person['firstname'], $person['lastname'], $person['email'] );
            $mail_res      = eme_queue_mail( $tmp_subject, $tmp_message, $contact_email, $contact_name, $person['email'], $person_name, $contact_email, $contact_name, 0, 0, $member['member_id'] );
            if ( ! $mail_res ) {
                $mail_ok = 0;
            }
        }
    }
    $ajaxResult = [];
    if ( $mail_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The mail has been sent.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'OK';
    } else {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'There were some problems while sending mail.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
    }
    print wp_json_encode( $ajaxResult );
}

function eme_ajax_action_delete_members( $ids_arr, $trash_person = 0 ) {
    if ( $trash_person ) {
        $ids        = join( ',', $ids_arr );
        $person_ids = eme_get_person_ids_from_member_ids( $ids );
        if ( ! empty( $person_ids ) ) {
            eme_ajax_action_trash_people( join( ',', $person_ids ) );
        } else {
            $ajaxResult['Result']      = 'ERROR';
            $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'No corresponding persons found.', 'events-made-easy' ) );
            print wp_json_encode( $ajaxResult );
        }
    } else {
        $ajaxResult = [];
        foreach ( $ids_arr as $member_id ) {
            // we set the second param to 1, in which case emails will be sent for deleting members
            eme_delete_member( $member_id, 1 );
        }
        $ajaxResult['Result']      = 'OK';
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'Members deleted.', 'events-made-easy' ) );
        print wp_json_encode( $ajaxResult );
    }
}

function eme_ajax_action_set_member_unpaid( $ids_arr, $action, $send_mail ) {
    $action_ok = 1;
    $mails_ok  = 1;

    foreach ( $ids_arr as $member_id ) {
        $member = eme_get_member( $member_id );
        $res    = eme_member_set_unpaid( $member );
        if ( $res ) {
            if ( $send_mail ) {
                $member = eme_get_member( $member_id );
                $res2   = eme_email_member_action( $member, $action );
                if ( ! $res2 ) {
                    $mails_ok = 0;
                }
            }
        } else {
            $action_ok = 0;
        }
    }
    $ajaxResult = [];
    if ( $mails_ok && $action_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'OK';
    } elseif ( $action_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_warning_div( __( 'The action has been executed successfully but there were some problems while sending mail.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'WARNING';
    } else {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'There was a problem executing the desired action, please check your logs.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
    }
    print wp_json_encode( $ajaxResult );
}

function eme_ajax_action_resend_paid_member( $ids_arr, $action ) {
    $mails_ok = 1;
    foreach ( $ids_arr as $member_id ) {
        $member = eme_get_member( $member_id );
        // we resend only for paid members
        if ( $member['status'] == EME_MEMBER_STATUS_ACTIVE && $member['paid'] ) {
            $res2 = eme_email_member_action( $member, $action );
            if ( ! $res2 ) {
                $mails_ok = 0;
            }
        }
    }
    $ajaxResult = [];
    if ( $mails_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'OK';
    } else {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'There were some problems while sending mail.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
    }
    print wp_json_encode( $ajaxResult );
}

add_action( 'wp_ajax_eme_delete_dyndata_occurence', 'eme_delete_dyndata_occurence_ajax' );
function eme_delete_dyndata_occurence_ajax() {
    check_ajax_referer( 'eme_admin', 'eme_admin_nonce' );
    if ( ! current_user_can( get_option( 'eme_cap_edit_members' ) ) ) {
        wp_send_json( [ 'Result' => 'ERROR', 'htmlmessage' => eme_message_error_div( __( 'No permission', 'events-made-easy' ) ) ] );
    }

    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;

    $member_id = intval( $_POST['member_id'] ?? 0 );
    $grouping  = intval( $_POST['grouping']  ?? 0 );
    $occurence = intval( $_POST['occurence'] ?? 0 );

    if ( ! $member_id || ! $grouping ) {
        wp_send_json( [ 'Result' => 'ERROR', 'htmlmessage' => eme_message_error_div( __( 'Invalid parameters', 'events-made-easy' ) ) ] );
    }

    // 1. Delete all answers for this (member, grouping, occurence)
    $wpdb->delete(
        $answers_table,
        [ 'related_id' => $member_id, 'type' => 'member', 'eme_grouping' => $grouping, 'occurence' => $occurence ],
        [ '%d', '%s', '%d', '%d' ]
    );

    // 2. Shift higher occurrences down by 1 so there are no gaps
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $answers_table SET occurence = occurence - 1 WHERE related_id = %d AND type = 'member' AND eme_grouping = %d AND occurence > %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $member_id, $grouping, $occurence
        )
    );

    wp_cache_delete( "eme_member $member_id" );
    wp_send_json( [ 'Result' => 'OK', 'htmlmessage' => eme_message_ok_div( __( 'Occurrence deleted and remaining occurrences renumbered.', 'events-made-easy' ) ) ] );
}

function eme_accept_member_payment( $payment_id, $pg = '', $pg_pid = '' ) {
    $member = eme_get_member_by_paymentid( $payment_id );
    // we don't accept payments for family members, only the head of the family
    if ( ! empty( $member['related_member_id'] ) ) {
        return;
    }
    $res = 0;
    switch ( $member['status'] ) {
    case EME_MEMBER_STATUS_EXPIRED:
        $res    = eme_renew_expired_member( $member, $pg, $pg_pid );
        $action = 'extendMember';
        break;
    case EME_MEMBER_STATUS_PENDING:
        $res    = eme_member_set_paid( $member, $pg, $pg_pid );
        $action = 'markPaid';
        break;
    case EME_MEMBER_STATUS_ACTIVE:
    case EME_MEMBER_STATUS_GRACE:
        $res    = eme_extend_member( $member, $pg, $pg_pid );
        $action = 'extendMember';
        break;
    default:
        // currently not possible: all states are handled, but we want to make sure
        return;
    }
    if ( $res ) {
        $membership = eme_get_membership( $member['membership_id'] );
        if ( ! empty( $membership['properties']['addpersontogroup'] ) ) {
            eme_add_persongroups( $member['person_id'], $membership['properties']['addpersontogroup'] );
        }
        $member = eme_get_member( $member['member_id'] );
        eme_member_maybe_create_wp_user( $member['member_id'] );
        eme_email_member_action( $member, $action );
        $related_member_ids = eme_get_family_member_ids( $member['member_id'] );
        if ( ! empty( $related_member_ids ) ) {
            foreach ( $related_member_ids as $related_member_id ) {
                $related_member = eme_get_member( $related_member_id );
                if ( ! empty( $membership['properties']['addpersontogroup'] ) ) {
                    eme_add_persongroups( $related_member['person_id'], $membership['properties']['addpersontogroup'] );
                }
                eme_member_maybe_create_wp_user( $related_member_id );
                eme_email_member_action( $related_member, $action );
            }
        }
    }
    return $res;
}

function eme_ajax_action_payment_membership( $ids_arr, $send_mail ) {
    foreach ( $ids_arr as $member_id ) {
        $member = eme_get_member( $member_id );
        // no payment id yet? let's create one (can be old members, older imports, ...)
        if ( empty( $member['payment_id'] ) ) {
            $member['payment_id'] = eme_create_member_payment( $member_id );
        }
        eme_mark_payment_paid( $member['payment_id'], 0 );
    }

    $ajaxResult                = [];
    $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
    $ajaxResult['Result']      = 'OK';
    print wp_json_encode( $ajaxResult );
}

function eme_ajax_action_stop_membership( $ids_arr, $action, $send_mail ) {
    $action_ok = 1;
    $mails_ok  = 1;
    foreach ( $ids_arr as $member_id ) {
        $res = eme_stop_member( $member_id );
        if ( $res ) {
            if ( $send_mail ) {
                $member = eme_get_member( $member_id );
                $res2   = eme_email_member_action( $member, $action );
                if ( ! $res2 ) {
                    $mails_ok = 0;
                }
            }
            $related_member_ids = eme_get_family_member_ids( $member_id );
            if ( ! empty( $related_member_ids ) ) {
                foreach ( $related_member_ids as $related_member_id ) {
                    $member = eme_get_member( $related_member_id );
                    eme_email_member_action( $member, $action );
                }
            }
        } else {
            $action_ok = 0;
        }
    }
    $ajaxResult = [];
    if ( $mails_ok && $action_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'OK';
    } elseif ( $action_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_warning_div( __( 'The action has been executed successfully but there were some problems while sending mail.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'WARNING';
    } else {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'There was a problem executing the desired action, please check your logs.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
    }
    print wp_json_encode( $ajaxResult );
}

function eme_ajax_action_resend_pending_member( $ids_arr, $action ) {
    $mails_ok = 1;
    foreach ( $ids_arr as $member_id ) {
        $member = eme_get_member( $member_id );
        if ( $member['status'] == EME_MEMBER_STATUS_PENDING && ! $member['related_member_id'] ) {
            $res2 = eme_email_member_action( $member, $action );
            if ( ! $res2 ) {
                $mails_ok = 0;
            }
        }
    }
    $ajaxResult = [];
    if ( $mails_ok ) {
        $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'OK';
    } else {
        $ajaxResult['htmlmessage'] = eme_message_error_div( __( 'There were some problems while sending mail.', 'events-made-easy' ) );
        $ajaxResult['Result']      = 'ERROR';
    }
    print wp_json_encode( $ajaxResult );
}

function eme_ajax_action_resend_member_reminders( $ids_arr ) {
    foreach ( $ids_arr as $member_id ) {
        $member = eme_get_member( $member_id );
        if ( ( $member['status'] == EME_MEMBER_STATUS_ACTIVE || $member['status'] == EME_MEMBER_STATUS_GRACE ) && ! $member['related_member_id'] ) {
            eme_member_send_expiration_reminder( $member_id );
        }
    }
    $ajaxResult                = [];
    $ajaxResult['htmlmessage'] = eme_message_ok_div( __( 'The action has been executed successfully.', 'events-made-easy' ) );
    $ajaxResult['Result']      = 'OK';
    print wp_json_encode( $ajaxResult );
}

function eme_generate_member_pdf( $member, $membership, $template_id ) {
    $template = eme_get_template( $template_id );

    // if the template is not meant for pdf, return
    if ( $template['type'] != "pdf" ) {
        return;
    }

    $pdf_attach_format = $template['properties']['pdf_attach_format'];
    if (!eme_is_empty_string($pdf_attach_format)) {
        $pdf_attach_name = eme_replace_member_placeholders( $pdf_attach_format, $membership, $member );
        if (!preg_match( '/\.pdf$/i', $pdf_attach_name)) {
            $pdf_attach_name .= '.pdf';
        }
        $pdf_attach_name = eme_sanitize_attach_filename(basename($pdf_attach_name));
    } else {
        $pdf_attach_name = '';
    }

    $targetPath  = EME_UPLOAD_DIR . '/members/' . $member['member_id'];
    $pdf_path    = '';
    if ( is_dir( $targetPath ) ) {
        foreach ( glob( "$targetPath/member-$template_id-*.pdf" ) as $filename ) {
            $pdf_path = $filename;
        }
    }

    // we found a generated pdf, let's check the pdf creation time against the modif time of the event/booking/template
    if ( ! empty( $pdf_path ) ) {
        $pdf_mtime      = filemtime( $pdf_path );
        $pdf_mtime_obj  = new emeExpressiveDate( 'now', EME_TIMEZONE );
        $pdf_mtime_obj->setTimestamp($pdf_mtime);
        $member_mtime_obj     = new emeExpressiveDate( $member['modif_date'], EME_TIMEZONE );
        $membership_mtime_obj = new emeExpressiveDate( $membership['modif_date'], EME_TIMEZONE );
        $template_mtime_obj   = new emeExpressiveDate( $template['modif_date'], EME_TIMEZONE );
        if ($member_mtime_obj<$pdf_mtime_obj && $membership_mtime_obj<$pdf_mtime_obj && $template_mtime_obj<$pdf_mtime_obj) {
            return [ $pdf_attach_name, $pdf_path ];
        }
    }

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
    $font_info   = 'font-family: ' . get_option( 'eme_pdf_font' );
    $orientation = $template['properties']['pdf_orientation'];
    $pagesize    = $template['properties']['pdf_size'];
    if ( $pagesize == 'custom' ) {
        $pagesize = [ 0, 0, $template['properties']['pdf_width'], $template['properties']['pdf_height'] ];
    }

    $dompdf->setPaper( $pagesize, $orientation );
    $css          = "\n<link rel='stylesheet' id='eme-css'  href='" . esc_url(EME_PLUGIN_URL) . "css/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
    $eme_css_name = get_stylesheet_directory() . '/eme.css';
    if ( file_exists( $eme_css_name ) ) {
        $css  .= "\n<link rel='stylesheet' id='eme-css-extra'  href='" . get_stylesheet_directory_uri() . "/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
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
    // avoid a loop between eme_replace_member_placeholders and eme_generate_member_pdf
    $format = str_replace( '#_MEMBERPDF_URL', '', $format );

    $html .= eme_replace_member_placeholders( $format, $membership, $member );
    $html .= '</body></html>';
    $dompdf->loadHtml( $html, get_bloginfo( 'charset' ) );
    $dompdf->render();
    // now we know where to store it, so create the dir
    eme_mkdir_with_index( $targetPath );
    // unlink old pdf
    array_map( 'wp_delete_file', glob( "$targetPath/member-$template_id-*.pdf" ) );
    // now put new one
    $rand_id     = eme_random_id();
    $target_file = $targetPath . "/member-$template_id-$rand_id.pdf";
    file_put_contents( $target_file, $dompdf->output() );
    return [ $pdf_attach_name, $target_file ];
}

function eme_ajax_generate_member_pdf( $ids_arr, $template_id, $template_id_header = 0, $template_id_footer = 0 ) {
    $template = eme_get_template( $template_id );
    // the template format needs br-handling, so lets use a handy function
    $format = eme_get_template_format( $template_id );
    $header = eme_replace_generic_placeholders( eme_get_template_format( $template_id_header ) );
    $footer = eme_replace_generic_placeholders( eme_get_template_format( $template_id_footer ) );

    require_once EME_INCLUDE_DIR . 'dompdf/vendor/autoload.php';
    // instantiate and use the dompdf class
    $options = new Dompdf\Options();
    $options->set( 'isRemoteEnabled', true );
    $options->set( 'allowedRemoteHosts', [ wp_parse_url( site_url(), PHP_URL_HOST ) ] );
    $options->set( 'isHtml5ParserEnabled', true );
    $dompdf      = new Dompdf\Dompdf( $options );
    $margin_info = 'margin: ' . $template['properties']['pdf_margins'];
    $font_info   = 'font-family: ' . get_option( 'eme_pdf_font' );
    $orientation = $template['properties']['pdf_orientation'];
    $pagesize    = $template['properties']['pdf_size'];
    if ( $pagesize == 'custom' ) {
        $pagesize = [ 0, 0, $template['properties']['pdf_width'], $template['properties']['pdf_height'] ];
    }

    $dompdf->setPaper( $pagesize, $orientation );
    $css          = "\n<link rel='stylesheet' id='eme-css'  href='" . esc_url(EME_PLUGIN_URL) . "css/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
    $eme_css_name = get_stylesheet_directory() . '/eme.css';
    if ( file_exists( $eme_css_name ) ) {
        $css  .= "\n<link rel='stylesheet' id='eme-css-extra'  href='" . get_stylesheet_directory_uri() . "/eme.css' type='text/css' media='all'>"; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for PDF creation, not html
    }
    $extra_html_header = get_option( 'eme_html_header' );
    $extra_html_header = trim( preg_replace( '/\r\n/', "\n", $extra_html_header ) );
    $html  = "<html>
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
    $header
";
    $total = count( $ids_arr );
    $i     = 1;
    foreach ( $ids_arr as $member_id ) {
        $member     = eme_get_member( $member_id );
        $membership = eme_get_membership( $member['membership_id'] );
        $html      .= eme_replace_member_placeholders( $format, $membership, $member );
        if ( $i < $total ) {
            // dompdf uses a style to detect forced page breaks
            $html .= '<div class="page-break"></div>';
            ++$i;
        }
    }
    $html .= "$footer</body></html>";

    $dompdf->loadHtml( $html, get_bloginfo( 'charset' ) );
    $dompdf->render();
    $dompdf->stream();
}

function eme_ajax_generate_member_html( $ids_arr, $template_id, $template_id_header = 0, $template_id_footer = 0 ) {
    // the template format needs br-handling, so lets use a handy function
    $format = eme_get_template_format( $template_id );
    $header = eme_replace_generic_placeholders( eme_get_template_format( $template_id_header ) );
    $footer = eme_replace_generic_placeholders( eme_get_template_format( $template_id_footer ) );
    $extra_html_header = get_option( 'eme_html_header' );
    $extra_html_header = trim( preg_replace( '/\r\n/', "\n", $extra_html_header ) );
    $html  = "<html><head>$extra_html_header</head><body>$header";
    $lang  = eme_detect_lang();
    foreach ( $ids_arr as $member_id ) {
        $member     = eme_get_member( $member_id );
        $membership = eme_get_membership( $member['membership_id'] );
        $html      .= eme_replace_member_placeholders( $format, $membership, $member, 'html', $lang );
    }
    $html .= "$footer</body></html>";
    print $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- full membership print view HTML
}

function eme_get_membership_post_answers() {
    $answers = [];
    foreach ( $_POST as $key => $value ) {
        if ( preg_match( '/^FIELD(\d+)$/', $key, $matches ) ) {
            $field_id  = intval( $matches[1] );
            $formfield = eme_get_formfield( $field_id );
            if ( ! empty( $formfield ) && $formfield['field_purpose'] == 'memberships' ) {
                $value = eme_kses_request_maybe_unfiltered( $value );
                // for multivalue fields like checkbox, the value is in fact an array
                // to store it, we make it a simple "multi" string using eme_convert_array2multi, so later on when we need to parse the values
                // (when editing), we can re-convert it to an array with eme_convert_multi2array (see eme_formfields.php)
                if ( is_array( $value ) ) {
                    $value = eme_convert_array2multi( $value );
                }
                $answer    = [
                    'field_name'   => $formfield['field_name'],
                    'field_id'     => $field_id,
                    'extra_charge' => $formfield['extra_charge'],
                    'answer'       => $value,
                ];
                $answers[] = $answer;
            }
        }
    }
    return $answers;
}

function eme_get_membership_answers( $membership_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $cf            = wp_cache_get( "eme_membership_cf $membership_id" );
    if ( $cf === false ) {
        $prepared_sql = $wpdb->prepare( "SELECT * FROM $answers_table WHERE related_id=%d AND type='membership'", $membership_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $cf  = $wpdb->get_results( $prepared_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        wp_cache_set( "eme_membership_cf $membership_id", $cf, '', 60 );
    }
    return $cf;
}

function eme_membership_store_answers( $membership_id ) {
    $answer_ids_seen = [];

    $all_answers   = eme_get_membership_answers( $membership_id );
    $found_answers = eme_get_membership_post_answers();
    foreach ( $found_answers as $answer ) {
        $formfield = eme_get_formfield( $answer['field_id'] );
        if ( ! empty( $formfield ) && $formfield['field_purpose'] == 'memberships' ) {
            $answer_id = eme_get_answerid( $all_answers, $membership_id, 'membership', $answer['field_id'] );
            if ( $answer_id ) {
                eme_update_answer( $answer_id, $answer['answer'] );
            } else {
                $answer_id = eme_insert_answer( 'membership', $membership_id, $answer['field_id'], $answer['answer'] );
            }
            $answer_ids_seen[] = $answer_id;
        }
    }

    // delete old answer_ids
    foreach ( $all_answers as $answer ) {
        if ( ! in_array( $answer['answer_id'], $answer_ids_seen ) && $answer['type'] == 'membership' && $answer['related_id'] == $membership_id ) {
            eme_delete_answer( $answer['answer_id'] );
        }
    }
    wp_cache_delete( "eme_membership_cf $membership_id" );
}

function eme_get_cf_membership_ids( $val, $field_id, $is_multi = 0 ) {
    global $wpdb;

    // Sanitize input
    $field_id = absint( $field_id );
    $val      = eme_kses( $val );
    $is_multi = absint( $is_multi );

    // Ensure val is an array for consistent processing
    if ( ! is_array( $val ) ) {
        $val = [ $val ];
    }

    // Filter out empty values
    $val = array_filter( $val, static function ( $v ) {
        return ! empty( $v );
    });

    if ( empty( $val ) ) {
        return [];
    }

    $table = $wpdb->prefix . 'eme_answers';

    // Build the query using proper prepared statements
    $base_query = "SELECT DISTINCT related_id FROM {$table} WHERE field_id = %d AND type = %s";
    $query_vars = [ $field_id, 'membership' ];

    // Build WHERE conditions for answer values
    if ( $is_multi ) {
        // For multi-value fields, use REGEXP to match values separated by pipe characters
        $conditions   = [];
        $regex_values = [];

        foreach ( $val as $search_val ) {
            // Sanitize each value for use in regex
            $sanitized_val = preg_quote( $search_val, '/' );
            // Match value at start, middle, or end of pipe-separated string
            $regex_values[] = '(^' . $sanitized_val . '(\\||$)|\\|' . $sanitized_val . '(\\||$))';
        }

        if ( ! empty( $regex_values ) ) {
            $regex_pattern = implode( '|', $regex_values );
            $base_query   .= ' AND answer REGEXP %s';
            $query_vars[]  = $regex_pattern;
        }
    } else {
        // For single-value fields, use LIKE for substring matching
        $like_conditions = [];
        foreach ( $val as $search_val ) {
            $like_conditions[] = $wpdb->prepare( 'answer LIKE %s', '%' . $wpdb->esc_like( $search_val ) . '%' );
        }

        if ( ! empty( $like_conditions ) ) {
            $base_query .= ' AND (' . implode( ' OR ', $like_conditions ) . ')';
        }
    }

    // Execute the query
    if ( $is_multi ) {
        // For regex patterns, we need to build the full query manually since REGEXP can't use %s placeholders
        $prepared_sql = $wpdb->prepare( $base_query, ...$query_vars ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    } else {
        $prepared_sql = $base_query;
        // Build query variables array and prepare the statement
        $prepared_sql = $wpdb->prepare( $prepared_sql, ...$query_vars ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

function eme_get_membership_cf_answers_groupingids( $membership_id ) {
    global $wpdb;
    $answers_table = EME_DB_PREFIX . EME_ANSWERS_TBNAME;
    $members_table = EME_DB_PREFIX . EME_MEMBERS_TBNAME;
    $prepared_sql = $wpdb->prepare( "SELECT DISTINCT a.eme_grouping FROM $answers_table a LEFT JOIN $members_table m ON m.member_id=a.related_id WHERE m.membership_id=%d AND a.type='member'", $membership_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    return $wpdb->get_col( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

?>
