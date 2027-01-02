=== Events Made Easy ===  
Contributors: liedekef
Donate link: https://www.e-dynamics.be/wordpress
Tags: events, memberships, bookings, maps, payment gateways
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 3.4.8
Requires PHP: 8.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage and display (recurring) events, memberships, locations and maps, volunteers, widgets, RSVP, ICAL and RSS feeds, payment gateways. SEO ready.
             
== Description ==

To try it out on your free dummy site, [Click here](https://tastewp.org/plugins/events-made-easy/) (courtesy of TasteWP)

Events Made Easy is a full-featured event and membership management solution for Wordpress and ClassicPress. Events Made Easy supports public, private, draft and recurring events, membership and locations management, RSVP (+ optional approval), several payment gateways (Paypal, FirstData, Mollie and others) and OpenStreetMap integration. With Events Made Easy you can plan and publish your event, let people book spaces for your weekly meetings or manage volunteers and memberships. You can add events list, calendars and description to your blog using multiple sidebar widgets or shortcodes; if you are a web designer you can simply employ the placeholders provided by Events Made Easy. 

Main features:
* Public, private, draft and recurring events with custom and dynamic fields in the RSVP form
* Allow people to create events from the frontend using a specific shortcode
* Membership management with custom and dynamic fields
* Volunteer management for events (using event tasks)
* Attendance reporting for events and memberships if the rsvp or member qrcode is scanned by someone with enough rights
* Page and post content protection through memberships or via shortcodes
* Drip content via memberships
* People and groups with custom fields per person
* PDF creation for membership, bookings and people info
* Membership card or booking ticket can be sent as PDF via mail automatically, with optional QR code to scan for attendance/payment info
* RSS and ICAL feeds
* Calendar management, with holidays integration
* Several widgets for event listings and calendar
* Location management, with optional OpenStreetMap integration
* RSVP bookings with custom fields and dynamic fields, payment tracking, optional approval, discounts, optional seatmap
* Protection of forms with internal captcha, Google reCaptcha or hCaptcha
* Templating for emails, event lists, single events, feeds, RSVP forms, ... with specific placeholders for each
* Lots of shortcodes and options
* Payment gateways: Paypal, FirstData, Mollie, Payconiq, Worldpay, Stripe, Braintree, Instamojo, Mercado Pago, Fondy, SumUp, Opayo
* Send emails to registered people, automatically send reminders for payments
* Automatically send reminders for memberships that are about to expire or have expired
* Mail queueing and newsletter functionality
* Mailings can be planned in the future, cancelled ... and can include extra attacments
* IMAP bounce management
* Multi-site compatible
* Several GDPR assistance features (request, view and edit personal info via link; delete old records for mailings, attendances, bookings)
* Fully localisable and already fully localised in German, Swedish, French and Dutch. Also fully compatible with polylang and qtranslate-xf: most of the settings allow for language tags so you can show your events in different languages to different people. The booking emails also take the choosen language into account. For other multi-lingual plugins, EME provides its own in-text language tags and takes the current chosen language into account.

For documentation on all shortcodes and placeholders, visit the [Official site](https://www.e-dynamics.be/wordpress/eme-docs/) .

== Installation ==

Always take a backup of your db before doing the upgrade, just in case ...  

1. Download the zip "events-made-easy.zip" from the Wordpress plugin repo or [latest release on github](https://github.com/liedekef/events-made-easy/releases). The nuance is that the github version will upgrade from github, not Wordpress.
2. Go in the Wordpress 'Plugins' menu, and click on "Add new"
3. Select the zip you downloaded
   If the file is too big, or you need to use FTP/SSH: use your favorite upload tool to upload the contents of the zip file to the `/wp-content/plugins/events-made-easy` directory (remove the old files first)
4. Activate the plugin through the 'Plugins' menu in WordPress (make sure your configured database user has the right to create/modify tables and columns) 
5. Add events list or calendars following the instructions in the Usage section.  

= Usage =

After the installation, Events Made Easy add a top level "Events" menu to your Wordpress Administration.

*  The *Events* page lets you manage your events. The *Add new* page lets you insert a new event.
   Generic EME settings concerning RSVP emails and templates can be overriden per event.
*  The *Locations* page lets you add, delete and edit locations directly. Locations are automatically added with events if not present, but this interface lets you customise your locations data and add a picture.
*  The *Categories* page lets you add, delete and edit categories (if Categories are activated in the Settings page).
*  The *Holidays* page is used to define and manage holiday lists used in a calendar
*  The *Custom fields* page lets you manage custom fields that can be used for events, locations, people, members, memberships and RSVP definitions
*  The *Template* page lets you manage templates for events, memberships, emails, pdf creation, ...
*  The *Discounts* page lets you manage discounts and discount groups used in RSVP or membership definitions
*  The *People* page serves as a gathering point for the information about the people who booked a space for one of your events or for members personal info.
   It can also be used to add custom info for a person based on the group he's in, so as to reflect the structure of an organization or just store extra info
*  The *Groups* page
*  The *Pending bookings* page is used to manage bookings for events that require approval.
*  The *Change bookings* page is used to change bookings for events.
*  The *Members* page is used to manage all your members (e.g. membership status, custom member info).
*  The *Memberships* page is used to define and manage your memberships. 
*  The *Countries/states* page can be used to define countries and states (in different languages) for personal info in membership and RSVP forms
*  The *Send emails* page allows the planning, creation and management of mailings for events or generic info (many options possible)
*  The *Scheduled actions* page is used to plan automated EME tasks (like sending reminders, cancel unpaid bookings, newsletter)).
*  The *Cleanup actions* page
*  The *Settings* page is used to set generic EME defaults for events, payment gateways, emailserver info, mail templates, ...
*  Fine-grainded configurable access control (ACL) for managing events, locations, bookings, members, ...

Events list and calendars can be added to your blogs through widgets, shortcodes and placeholders. See the full documentation at the [Official site](https://www.e-dynamics.be/wordpress/eme-docs/).
 
== Frequently Asked Questions ==

See the FAQ section at the [Official site](https://www.e-dynamics.be/wordpress/eme-docs/).

= Why are square brackets in plain-text output shown with extra spaces? =

To prevent user-provided text from being executed as a shortcode or EME placeholder, EME neutralizes `[` and `]` by inserting a space after `[` and before `]`, and `#_` as `# `, when rendering plain-text templates. HTML and HTML email output use character entities, so the original brackets remain visible there without extra spaces.

== Screenshots ==

1. A map with a pin and popup
2. A view on the list of events
3. Part of the admin menu
4. Recurrence editing of an event

== Changelog ==
= 3.4.8 (2027/01/02) =
* Security: neutralize user-controlled placeholder output to prevent shortcode injection from booking, member and task data, and from event/location/category/membership names. Security issue reported by bali0531, via Patchstack
* Unpaid cleanup action could trash bookings that just left the waiting list

= 3.4.7 (2027/01/02) =
* Fix for GHSA-rm5m-2vqq-x84h
  Credit goes to MExoLOW4ik

= 3.4.6 (2026/12/28) =
* Stricter security checks for managing bookings
  Credit goes to Agit Dut
* Stricter security checks for sending event mails

= 3.4.5 (2026/12/28) =
* make #_CONTACTPERSON placeholder work in gdpr mail
* better internal security checks

= 3.4.4 (2026/12/27) =
* Use wp_send_json* calls where possible
* More checks when adding family members from frontend
  Credit goes to: Ugur Celik (ucsurf)
* Remove old unused functions

= 3.4.3 (2026/12/25) =
* Fix typo

= 3.4.2 (2026/12/25) =
* Fix for GHSA-rw7x-fcpm-8pjr
  Credit for flagging: errnex
* Fix for extra charge issue, credit goes to PhantomTee

= 3.4.1 (2026/12/25) =
* Small payment gateway fixes
* Make sure no shortcodes can get injected and interpreted via input
  Credit for flagging: Locutus
* Added pagination support to locations

= 3.4.0 (2026/12/23) =
* Simplified Stripe API (the php SDK became too large)
  WARNING: if using the old example from the docs to create your own stripe gateway, update your code (see the doc: https://www.e-dynamics.be/wordpress/eme-docs/adding-eme-extensions/)
* Simplified Mollie API (the php SDK became too large)
* Simplified Sumup API
* Simplified Fondy API
* Simplified Braintree API
* Simplified and corrected Mercadopago API
* Simplified and corrected Instamojo API
* For now no php-translations (mo-files need to be explicitely loaded anyway for not-wp hosted plugins)
* Payment failures now show generic, user-friendly messages; full error details remain in the server error log
* Stale payment links now show a clear "payment link is no longer valid" message on the events page
* Added rate-limited email notifications to the site admin for payment gateway/API errors (default once every hour, configurable via the eme_payment_error_mail_interval and eme_payment_error_mail_recipient filters)

= 3.3.20 (2026/12/21) =
* While only for logged in users, #_CANCELBOOKINGFORM shows the form always (as it used to) and #_CANCELBOOKINGFORM_IF_REGISTERED only if the user already had bookings on his name for the relevant event

= 3.3.19 (2026/12/21) =
* Explicitly allow/disable cancel rsvp per event
* Stripe API update to 24.0
* Cancel all bookings for one event in 1 go is now only possible for logged in users (and even then it can be considered redundant since the cancel links are in the user profile). This means: #_CANCELBOOKINGFORM and #_CANCELBOOKINGFORM_IF_REGISTERED are now identical too and the shortcode [eme_cancel_all_bookings_form] is only valid for logged in users. While originally it was the intention, the cancel links per booking are safer and recommended 
  Credit for flagging: Zen

= 3.3.18 (2026/12/19) =
* Fix for GHSA-h25h-9qj6-73qf

= 3.3.17 (2026/12/19) =
* RTL fixes in the calendar, ftable, snapselect and fdatepicker
* Small CSS fixes for the div-layout of the calendar

= 3.3.16 (2026/12/15) =
* Braintree payments are now submitted for settlement; refunds follow transaction status.
* Security: fix for CVE-2026-152858 (reported by Wordfence)

= 3.3.15  (2026/12/08) =
* Be more strict in payments: currency and amount must now be what is expected or the payment will be refused
* Fix a borderline case in Paypal (pending captures now handled). You need to recreate the paypal webhook for this to work.

= 3.3.14  (2026/12/01) =
* Memberships: the "one extra free period" option can now require a configurable percentage of the current period to have passed, and is only available for fixed startdate memberships
* Added options to simplify the title of event/location searches in WP search results

= 3.3.13  (2026/11/30) =
* Searching events showed trashed/private events too, fixed
* Added options to simplify event/location searches in WP search results

= 3.3.12  (2026/11/29) =
* Added the possibility to schedule an event status change at a certain time
* Better help-indications

= 3.3.11  (2026/11/24) =
* Location edit now uses the configured balloon format live (also frontend)
* New: seat maps. Define a seat layout per event (RSVP tab, "Seat layout") and add #_SEATMAP to the booking form (it replaces #_SEATS, also with multiple prices); the selected seats define the number of seats and the price per category. #_SEATLABELS shows the seats of a booking. Not available for recurrences, multibooking or waiting lists.

= 3.3.10  (2026/11/18) =
* The eme_if shortcode now supports an "inrange" attribute, which matches when the tag value is numeric and lies between two numeric bounds (inclusive). The range is split on "..", for example: [eme_if tag="#_FIELD{5}" inrange="10..20"]In range![/eme_if]
* Updated Stripe API to 23.0
* More general imap client, so other plugins can use it too
* Only add wp user for memberships if the user is actually active

= 3.3.9  (2026/11/12) =
* Fix all payment methods to check for valid payment method too
* Security: fix for CVE-2026-127112 (reported by Wordfence)
* Custom field filtering (event/location/task lists and signups) now only uses the first 20 selected values per field
* Removed the deprecated functions eme_strip_js() and eme_apply_output_filters(); use eme_kses_request() and eme_sanitize_placeholder_output() instead
* Renamed eme_sanitize_event()/eme_sanitize_location() to eme_normalize_event()/eme_normalize_location() to reflect that they do not filter HTML; the old names remain as backwards-compatible wrappers

= 3.3.8  (2026/11/11) =
* Frontend submit: only show and accept event statuses the submitter is allowed to set. Users without publish rights can only submit with the configured "Status for new event" or as Draft, so a requested Draft/Private event can no longer get published by accident. Reported by kudo3228@gmail.com.
* Frontend submit: the "Status for new event" setting no longer offers Frontend Draft or Trashed
* Frontend submit: the event author is now always the submitting user (or nobody for guests) and can no longer be set via the form. Reported by kudo3228@gmail.com.

= 3.3.7  (2026/11/10) =
* Keep square brackets visible when neutralizing shortcode syntax in plain-text output by inserting spaces instead of replacing them with parentheses
* Neutralize shortcode syntax from person first/last names on save (and others when saving events from frontend submut), so for example "Smith [Jr]" is stored as "Smith [ Jr ]", this avoids shortcode injection.
* Document #_PROP

= 3.3.6  (2026/11/07) =
* More consistent language filtering for states/countries
* Remove tests/examples from Fondy. Security issue reported by Pham Cong Lap (Clapboiz) of HPT Vietnam Corporation, via Patchstack
* Security: restrict #_WPUSERDATA and #_WPUSERMETA to allowlists, so sensitive fields like user_login and roles are no longer exposed. Use the filters eme_wpuserdata_allowed_fields and eme_wpuser_meta_allowed_fields to extend them
* Security: neutralize user-controlled placeholder output to prevent shortcode injection from booking, member and task data, and from event/location/category/membership names. Security issue reported by Pham Cong Lap (Clapboiz) of HPT Vietnam Corporation, via Patchstack

= 3.3.5  (2026/11/04) =
* Stripe payment methods are now only set via the Stripe dashboard, not in EME anymore

= 3.3.4  (2026/11/04) =
* Keep the mail queue schedule when the WP-Cron event is lost, self-heal it, and allow repairing it from the Scheduled actions page
* Better checking wether payment is still allowed, avoiding people to pay for a cancelled event
* Switched Stripe to composer, easier upgrade management

= 3.3.3  (2026/10/30) =
* Be more strict in urls for paging events and filtering
* Small bugfixes for undefined variables

= 3.3.2  (2026/10/29) =
* Security: fix for CVE-2026-118634 (reported by Wordfence)

= 3.3.1  (2026/10/28) =
* Fix a sql-bug preventing eme_mytasks to work

= 3.3.0  (2026/10/25) =
* Jodit update
* Switched SumUp to the new PHP library. This requires PHP 8.2+ and also a reconfiguration of your SumUp payment settings in EME
  THIS IS INCOMPATIBLE with earlier releases, SumUp changes are not dictated by me ...

= 3.2.26  (2026/10/17) =
* Extra headers were not shown due to strict type checking of event status, fixed

= 3.2.25  (2026/10/17) =
* The old api function eme_locations_search_ajax no longer html-escapes it's json output (was never the intention). If you use it, make sure to correct your code accordingly
* Fix possible header exploits if the admin allowed free text from user input in the settings

= 3.2.24  (2026/10/16) =
* Small fixes for browsers not supporting the Sanitizer API yet (notably Safari)
* Fix for balloons in global map, and allow a little more tags/attributes in the balloon 

= 3.2.23  (2026/10/15) =
* The eme_members shortcode now has an order param, so the members can be sorted (name, columns or custom fields like FIELD_4)
* The order param of eme_people now also works when asc/desc is not written in uppercase
* Security: the booking, membership and task signup forms no longer submit a wp id, it is now derived from the logged in user on the server
* Security: a person id coming from the frontend is only used when it belongs to the logged in user or when the visitor is allowed to book/register for somebody else (admins, event/membership editors)
* Security: a person linked to another WP account can never be used by a logged-in user who may not book/register for others. On guest-allowed forms they can still register other (unlinked) people, but on events/memberships/tasks restricted to WP users they can only register themselves
* Security: invite-only events are now also verified when the booking is submitted, and only for the invited person
* Security: invite-only discounts are now also bound to the invited person when the booking is submitted
* Behavior change: the GDPR approval checkbox on the frontend forms is now only informational; any rsvp, membership, task signup or mail subscription stores GDPR consent (gdpr=1) in the backend
* Behavior change: booking for others now requires the registrations rights (eme_cap_registrations, or eme_cap_author_registrations as author/contact) instead of event-edit rights. Task signups use eme_cap_manage_task_signups.
* Seurity: fix for CVE-2026-107649 (reported by Wordfence)
* Jodit update

= 3.2.22  (2026/10/07) =
* Membership statistics are now stored per month, so they no longer change when members are removed
* New "Statistics" tab on the Memberships page
* Solve a php warning for task submits done via the backend
* Avoid a frontend button submit flicker in some cases

= 3.2.21  (2026/10/01) =
* Mollie API update
* Frontend submit form suppports generic placeholders inside the form format too
* Make the map work also in frontend submit (again)
* Allow location autocomplete field to be cleared

= 3.2.20  (2026/09/26) =
* Use setHTML in some cases, improvement in security over innerHTML
* Fix csv/print reports from within the booking screen

= 3.2.19  (2026/09/22) =
* Fdatepicker update
* Make old #_EVENTPRINTBOOKINGSURL/LINK and CSV placeholders work again
* Small escape fixes

= 3.2.18  (2026/09/12) =
* Don't escape custom field answers for fields of type events/locations/memberships

= 3.2.17  (2026/09/05) =
* Fix for assigning a per-event page template (error on frontend, see https://github.com/liedekef/events-made-easy/issues/1057

= 3.2.16  (2026/09/05) =
* Fix a filtering for options

= 3.2.15  (2026/08/31) =
* Mercadopago update
* Make sure we show the issue of required checkboxes, prevent form submit
* Fix filtering on multiple cats

= 3.2.14  (2026/08/26) =
* Be strict during csv import too
* Default contact person now works as before for events (fall back to author)

= 3.2.13  (2026/08/25) =
* Escape all possible strings in filter form, avoiding any possible unexpected input

= 3.2.12  (2026/08/25) =
* Allow 0 as reminder day too
* Change DB structure to be more aligned internally (int unsigned for primary keys) and with WP (bigint for user/image ids)
* Accept Belgiam Lambert72 coordinates too (lx/ly) during location import
* Allow default (fixed) filters in filter form (see doc)
* New argument to the filterform shortcode: filter_type. Can be 'events', 'locations' or don't mention it. If present, the fields shown will restrict themselves to the possible values of the matching events/locations

= 3.2.11  (2026/08/24) =
* Bugfix for recursing empty-string check

= 3.2.10  (2026/08/24) =
* All fields go in export for events/people/locations
* Export of events can directly be used for import now
* br-fix for templates

= 3.2.9  (2026/08/23) =
* Internal code changes
* Better export
* event urls had a language added in admin list interface

= 3.2.8  (2026/08/22) =
* Fix for people using dynamic groups with custom field filtering

= 3.2.7  (2026/08/22) =
* Export/import fixes, with controlled bulk resolving of lat/long coordinates after import
* Major rewrite in the admin interface to filter on custom fields

= 3.2.6  (2026/08/19) =
* Add inline qrcode payment possibility for BancontactWero
* Fixed multiple-setting for fields (the #SINGLE and #MULTIPLE overrides were changing it for all fields)
* The location export did not contain all custom attributes or fields
* Renamed function eme_apply_output_filters to eme_sanitize_placeholder_output
* Fix for CVE-2026-75934 (reported by Wordfence researcher prism)
* Fix for CVE-2026-75963 (reported by Wordfence researcher prism)

= 3.2.5  (2026/08/16) =
* Filter fixes
* Added filter #_FILTER_STATES
* Simplify filter code, remove an rarely used param (old_select), used to bypass the snapselect way of doing things

= 3.2.4  (2026/08/14) =
* Refactored "Remember Me" functionality: now works automatically when #_REMEMBERME is present; no option needed.
* Removed eme_use_is_page_for_title option; title filter now always uses standard WordPress behavior (add filter 'eme_use_is_page_for_title' to restore old behavior).
* Fixed admin notice CSS class inconsistencies.
* Added "Send generic email" bulk action to trashed bookings.

= 3.2.3  (2026/08/11) =
* Bugfix for editing events

= 3.2.2  (2026/08/10) =
* Allow transfer from booking to other person when editing a booking
* Permalinks are now activated if WP has them activated, no longer an option on its own
* Rework the language propagation: work around a polylang bug in admin ajax requests
* Feedback from bulk actions in the admin interface is now shown more directly to the user (popup), it was not always clear before and not always handled in a similar manner

= 3.2.1  (2026/08/02) =
* Lang updates
* Make task filtering work & show datetime of task in task filtering too
* Fix for edit recurring mailings

= 3.2.0  (2026/08/01) =
* Update MercadoPago
* Update Jodit
* Improve bounce detection
* Add the option to add task signups in the backend
* If tasks/todos are activated for an event, you're required to enter at least 1 task/todo
* If using the function eme_search_events (you shouldn't): the signature has changed, see the code
* Allow cleanup of people based on last_seen date
* Added placeholder #_LASTSEEN for people
* Fix sending of cancel mails after deleting an event
* When deleting events or the automatic cleanup of unpaid bookings, the wrong email template was used: the cancel-email was being sent, while it should be the trashed-email. Per the doc, the cancel-email is user-initiated, the trash-email is admin-initiated

= 3.1.10  (2026/07/26) =
* Upgrade dompdf to fix security advisories
* include missing eme-import.php

= 3.1.9  (2026/07/26) =
* Fix showing group detail members when editing a group
* Add a cancel button to edit events/recurrences/people/groups
* Make it so that eme_csv_tasksignups_report, eme_csv_booking_report and eme_printable_booking_report can be called from hooks

= 3.1.8  (2026/07/25) =
* Allow mailings to be recurring too
* Overhaul of some admin pages (more tabs)
* Import/export as a new submenu

= 3.1.7  (2026/07/16) =
* removed a json file from the release zip

= 3.1.6  (2026/07/16) =
* fix some php warnings in frontend submit
* a regex filter improvement for js removal
* language updates

= 3.1.5  (2026/07/11) =
* Added IMAP bounce handling
* bugfix: authors were not able to delete/manage their own events
* bugfix: a php warning got fixed

= 3.1.4  (2026/07/06) =
* Security: Unauthenticated Person Data Modification (IDOR) fix (reported by WPScan, Haitam Lazaar)
* Add the option to exclude people with bookings from other events
* Jodit editor update
* bugfix: a group is allowed to contain no members
* bugfix: make attendance checkbox work as advertised again

= 3.1.3  (2026/06/23) =
* Make sure to regenerate extension signatures on first upgrade (and only then)

= 3.1.2  (2026/06/23) =
* price checks added for payment charging/notification
* security added: signature now needs to be generated/verified for EME extension files (see new Extensions tab in the EME settings)
* yet more cap checks :-)
* Fix case where the github-installer could reactivate network-wide EME installation

= 3.1.1  (2026/06/21) =
* Jodit update
* ftable update
* Typo fixes, more cap checks
* dompdf now only loads remote sources if from the same site to prevent injection
* account for the fact that some people block the datepicker

= 3.1.0  (2026/06/11) =
* Migrated Google reCaptcha to their new Cloud Enterprise method.
  WARNING: old recaptcha keys will need to be migrated and the cloud keys need to be used,
           together with your cloud project. You need to change your recaptcha option settings.
  THIS IS INCOMPATIBLE with earlier releases (blame Google). I recommend to not use reCaptcha or migrate your keys per Google instructions
* Make sure #REQ_SEATS respects the required setting (meaning you need to select at least 1 seat, even if 0 is set as minimum number of seats to book)
* Support #_TASKSIGNUPCOMMENT (alias for #_TASKCOMMENT)
* Fix showing categories for locations when using #_CATEGORIES placeholders
* Event scopes including dates will now ignore the scope if the dates are not valid (so "2026-06-31" as any date-scope value will cause the scope to be ignored)
* Fix #_DAYS_TILL_START, #_DAYS_TILL_END, #_DAYS_FROM_START, #_NIGHTS_TILL_START, #_NIGHTS_TILL_END placeholders

= 3.0.75  (2026/06/05) =
* Make captcha work for cancel booking form too
* Fix message when permanently deleting a booking

= 3.0.74  (2026/06/02) =
* Make sure eme_get_events can return all events during cron, important when searching for task submits
* Make the placeholder #REQ_SEATS (with REQ prefix) work too

= 3.0.73  (2026/06/01) =
* fix value for add/cancel booking form placeholders if rsvp is not active

= 3.0.72  (2026/05/30) =
* add contact mails to delayed logic too if possible

= 3.0.71  (2026/05/29) =
* Code refactor for mailing, forms and placeholders
* Make cancel task mail work when cancelling own tasks

= 3.0.69  (2026/05/13) =
* ftable/fdatepicker updates
* for frontend submit: start time is no longer required. Add REQ to the field if needed
* allow #_PROP{xx} placeholders to access event/location properties in mails/...

= 3.0.68  (2026/04/30) =
* fixes in JS for todo-lists
* better discount date filtering

= 3.0.67  (2026/04/21) =
* make people autocomplete work again
* snapselect update to allow keyboard nav in searched results too

= 3.0.66  (2026/04/18) =
* snapselect and ftable updates

= 3.0.65  (2026/04/16) =
* Make redirect after frontend submit work again
* Add filter eme_fs_event_insert_return_filter. Has 2 params: $event (the newly created event), $res (the return array given to the calling ajax function)
  The result of this filter should be an array like $res. The default empty array is:
    $res = [
        'htmlmessage' => '',
        'waitperiod' => '',
        'redirect' => ''
    ];
* no wp_add_inline_script for ajax, this caused some payment gateways to not work if they were the only one and automatic redirection was requested

= 3.0.64  (2026/04/12) =
* Bancontact update
* Allow dyndata group delete in the backend
* Fix some PHP warnings
* CSS cleanup

= 3.0.63  (2026/04/10) =
* Fix EME updater class

= 3.0.62  (2026/04/10) =
* Fix missing event scopes
* Less inline JS, better for caching/optimizing plugins
* Don't require event_notes and location description in frontend submit form
* Use correct wpdb-calls (update/insert/delete) where possible

= 3.0.61  (2026/04/08) =
* Improve event and booking list loading time by optimizing sql a bit
* Fix frontend submit form fields with third param
* Fix delete of uploaded files

= 3.0.60  (2026/04/06) =
* wp_cache delete fixes, better for caching plugins
* fix empty strings as value for answers and show tag in bookings/events/locations/... ajax lists
* make sure current event is filtered out when moving a booking
* fix link to site explaining pdf margins
* event status can not be set to deleted when editing an event
* language updates

= 3.0.59  (2026/04/03) =
* Table query speedup

= 3.0.58  (2026/04/02) =
* Fix for pending query

= 3.0.57  (2026/04/01) =
* 100% WP compliant

= 3.0.56  (2026/03/20) =
* Move files in subdirs
* Fix some url escaping being done too much

= 3.0.55  (2026/03/17) =
* Bring minimal required WP version back down to 6.0

= 3.0.54  (2026/03/15) =
* Fix getting contacts/authors from wp (wrongly excluded too much)

= 3.0.53  (2026/03/13) =
* Several small html fixes

= 3.0.52  (2026/03/10) =
* Correct snapselect CSS

= 3.0.51  (2026/03/10) =
* Update Stripe API to 19.4.1
* Update Mollie API to 3.9.0
* Update Braintree API to 6.32.0
* Update DomPDF API to 3.1.5
* Fix custom fields for events/locations/memberships

= 3.0.50  (2026/03/05) =
* ftable update
* snapselect update
* Add bulk action to send configured reminder mails for approved/pending bookings
* Fix sending reminder mails for pending bookings where the body was defined in the event settings
* more code edits to become compliant with WP coding style (ongoing, thanks to TommsNL)

= 3.0.49  (2026/02/27) =
* snapselect update
* more code edits to become compliant with WP coding style (ongoing, thanks to TommsNL)

= 3.0.48  (2026/02/24) =
* fix edit for people with empty country but filled out state
* snapselect update
* many code edits to become compliant with WP coding style (ongoing, thanks to TommsNL)

= 3.0.47  (2026/02/19) =
* Allow attendance scans per day

= 3.0.46  (2026/02/18) =
* Allow different field html attributes for the admin backend
* Start rename Payconiq to Bancontact-Wero (not visible to users yet)
* Fix a small select-issue for single selects

= 3.0.45  (2026/02/17) =
* Make manual add of attendances work again
* More usage of snapselect for autocomplete fields, caching, members ...
* Small internal fixes

= 3.0.44  (2026/02/14) =
* fix select-caching for event-related emails 
* More intelligent caching for state/country
* Fix total record count for people in ajax search result

= 3.0.43  (2026/02/14) =
* fix snapselect paging arguments and some JS simplications

= 3.0.42  (2026/02/13) =
* fix some select dropdowns

= 3.0.41  (2026/02/13) =
* Use modified snapselect instead of tomselect
* Fix country and state names when editing a person

= 3.0.40  (2026/02/08) =
* Fix csv and printable reports if there's an older discount present

= 3.0.39  (2026/02/05) =
* Payconiq code updates
* Jodit update to 4.8.3
* Allow balloon format per location

= 3.0.38  (2026/01/23) =
* Some class fixes for adding existing person as member via admin interface
* Membership javascript fixes to hide irrelevant fields when appropriate

= 3.0.37  (2026/01/22) =
* Small update because the zip contained unwanted files

= 3.0.36  (2026/01/22) =
* Use native WP filters to update from github (and include screenshots in the plugin 'View details' popup)
* Fix discount print in booking csv and print report

= 3.0.35  (2026/01/08) =
* Better copy/paste for word when jodit is the html editor

= 3.0.34  (2026/01/03) =
* Reintroduce payconiq refunding
* Fix editing bookings with discounts

= 3.0.33  (2026/01/02) =
* Payconiq fix for paid checks

= 3.0.32  (2025/12/31) =
* Braintree API update to 6.31.0
* Fix discount min/max seats logic
* Introduce discount voucher mode

= 3.0.31  (2025/12/15) =
* Ftable update
* fix deleting categories and discounts via mass action

= 3.0.30  (2025/12/12) =
* Really Payconiq update
* Ftable update
* Fdatepicker update
* make bulk action to delete discounts work
* fix for fdatepicker onselect racecondition in start/end for events

= 3.0.29  (2025/12/11) =
* Payconiq update
* Ftable update
* Fix for unselecting date in datepicker for events
* Small newsletter improv if only 1 newsletter exists
* Small CSS fix

= 3.0.28  (2025/12/04) =
* Make sure that bookings moving from waiting list are still in PENDING, not DELETED status
* Fix bulk actions for bookings

= 3.0.27  (2025/12/03) =
* Fix bulk actions for discounts
* Small color improv for eme captcha
* Fix an access setting not being saved
* Fix first day of week for some datepickers

= 3.0.26  (2025/11/14) =
* Fix event scopes this_year--today and this_year--yesterday
* Mollie update to 3.6.0
* ftable update
* small payconiq code simplification

= 3.0.25  (2025/11/09) =
* Payconiq fix

= 3.0.24  (2025/11/04) =
* Mollie update to 3.5.0
* mercadopago update to 3.7.1
* DomPDF update to 3.1.4
* Update jodit to 4.7.4
* Braintree API update to 6.30.0
* Update Paypal API to use direct API calls, no more dependency on any SDK

= 3.0.23  (2025/10/25) =
* DomPDF update to 3.1.3
* Braintree API update to 6.29.0
* Fix tinymce using templates

= 3.0.22  (2025/10/18) =
* Make bulk actions for mailings work again
* FTable and FDatepicker updates

= 3.0.21  (2025/10/05) =
* Autocomplete in frontend now includes birthday
* fix sending mail from within bookings overview

= 3.0.20  (2025/09/29) =
* DomPDF update to 3.1.2
* Show RSVP cutoff calculated date

= 3.0.19  (2025/09/25) =
* DomPDF update to 3.1.1
* More task template choices added per event
* Make task offset work again
* Update fdatepicker
* Add notasks_template_id to shortcode eme_tasks_signupform

= 3.0.18  (2025/09/18) =
* Mercado API update to 3.7.0
* More fields added to task csv export
* Show RSVP start/end calculated date

= 3.0.17  (2025/09/14) =
* Add tom-select maps for js and css
* Fix waiting list visual warning when editing booking in the backend
* Added eme_move_from_waitinglist_rsvp_action action hook, executed after a booking has been moved from the waiting list to pending or approved.
  One argument: the updated booking
* Allow custom fields in the task signup form

= 3.0.16  (2025/09/03) =
* payconiq API switch is rescheduled to Oct 19
* ftable update

= 3.0.15  (2025/08/31) =
* typo fix for first day of the week when using the JS datepicker
* code correction for title of page in admin backend when editing event
* remove unused images
* ftable update to increase pageSizes
* fdatepicker update to correct weekend coloring

= 3.0.14  (2025/08/24) =
* fix frontend submit start/end time

= 3.0.13  (2025/08/24) =
* update datepicker to account for escaped characters

= 3.0.12  (2025/08/23) =
* Make frontend submit work again (due to empty time and a wrong option the datepicker bailed out)

= 3.0.11  (2025/08/22) =
* code fix to redirect immediately to payment gateway (for memberships too and for braintree also)

= 3.0.10  (2025/08/22) =
* code fix to redirect immediately to payment gateway
* fix for time-select in events

= 3.0.9  (2025/08/22) =
* ftable and fdatepicker updates
* fix JS selectors for form ids too

= 3.0.8  (2025/08/21) =
* better admin feedback for missing input
* fix JS selectors and a possible case with captcha id

= 3.0.7  (2025/08/19) =
* Braintree API update
* Mollie API update
* Fix when editing a booking (javascript error blocked certain actions)

= 3.0.6  (2025/08/17) =
* CSV button fix (it exported too much columns)
* Make sure datepicker works for newly added tasks too

= 3.0.5  (2025/08/16) =
* Avoid clashing of $ with other scripts, using own namespace now
* Fix a small issue with captcha image selector

= 3.0.4  (2025/08/15) =
= 3.0.3  (2025/08/15) =
* the custom fields overview in tables was not correct, fixed (due to jquery migration)

= 3.0.2  (2025/08/14) =
* time_js custom field fix
* datetime format was set to default, not user preferences
* datepicker update to prevent paste/drop but allow people to tab in/out for keyboard users

= 3.0.1  (2025/08/14) =
* Small JS typo fix when wanting to see the bookings via the event list
* Improvement for the select-boxes (if not multiple: lose focus after selection)

= 3.0.0  (2025/08/13) =
* Huge JS code rewrite to remove jquery dependency from EME, fdatepicker and ftable
* Added the possibility to give a "Maximum usage count per user" for a discount (applies and requires users to be logged in).
* Mollie update
* Updater-code update to account for php 8.4
* javascript and jtable updates to more reliable check for checked status of checkboxes
* also fdatepicker code updates and other javascript improvements
* Added the possibility to give a "Maximum usage count per user" for a discount (applies and requires users to be logged in).

= Older changes =
See [changelog.txt on github](https://github.com/liedekef/events-made-easy/blob/main/changelog.txt)
