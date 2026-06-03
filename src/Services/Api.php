<?php

namespace MyClub\MyClubBooking\Services;

if (!defined('ABSPATH')) exit; // Exit if accessed directly

use MyClub\MyClubBooking\Api\RestApi;
use WP_REST_Request;
use WP_REST_Response;

class Api
{
    /**
     * Registers the necessary actions to initialize the REST API routes.
     *
     * @return void
     * @since 1.0.0
     */
    public function register()
    {
        add_action('rest_api_init', [
            $this,
            'registerRoutes'
        ]);
    }

    /**
     * Registers custom REST API routes for the application.
     * This method defines various endpoints for managing options, bookables,
     * bookable slots, and performing batch and individual slot booking operations.
     *
     * @return void
     * @since 1.0.0
     */
    public function registerRoutes()
    {
        register_rest_route('myclub/v1', '/options', [
            'methods' => 'GET',
            'callback' => [
                $this,
                'returnOptions'
            ],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            }
        ]);

        register_rest_route('myclub/v1', '/bookables', [
            'methods' => 'GET',
            'callback' => [
                $this,
                'returnBookables'
            ],
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            }
        ]);

        register_rest_route('myclub/v1', '/bookables/(?P<id>\w+)/slots', [
            'methods' => 'GET',
            'callback' => [
                $this,
                'returnBookableSlots'
            ],
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    }
                ),
            )
        ]);

        register_rest_route('myclub/v1', '/bookables/(?P<id>\w+)/slots/(?P<slot_id>\w+)', [
            'methods' => 'GET',
            'callback' => [
                $this,
                'returnBookableSlot'
            ],
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    }
                ),
                'slot_id' => array(
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    }
                ),
            )
        ]);

        register_rest_route('myclub/v1', '/bookables/sessions/bulk', [
            'methods' => 'POST',
            'callback' => [
                $this,
                'bookSlotsBulk'
            ],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('myclub/v1', '/bookables/(?P<id>\w+)/slots/(?P<slot_id>\w+)/book', [
            'methods' => 'POST',
            'callback' => [
                $this,
                'bookSlot'
            ],
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    }
                ),
                'slot_id' => array(
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    }
                ),
            )
        ]);
    }

    /**
     * Retrieves a list of bookable items from the RestApi and returns them as a REST response.
     *
     * @return WP_REST_Response The response containing the list of bookable items and an HTTP status code of 200.
     * @since 1.0.0
     */
    public function returnBookables(): WP_REST_Response
    {
        $rest_api = new RestApi();
        $myclub_bookables = $rest_api->loadBookables()->result;

        return new WP_REST_Response($myclub_bookables, 200);
    }

    /**
     * Retrieves bookable slots for a specified bookable item within a date range.
     *
     * @param WP_REST_Request $request The REST API request object containing:
     *                                 - 'id': The ID of the bookable item.
     *                                 - 'start_date': The start date of the booking range.
     *                                 - 'end_date': The end date of the booking range.
     *
     * @return WP_REST_Response A response object containing the bookable slots data and a status code of 200.
     * @since 1.0.0
     */
    public function returnBookableSlots( WP_REST_Request $request): WP_REST_Response
    {
        $bookable_id = sanitize_text_field( $request['id'] );
        $start_date = sanitize_text_field( $request['start_date'] );
        $end_date = sanitize_text_field( $request['end_date'] );

        $rest_api = new RestApi();
        $myclub_bookable_slots = $rest_api->loadBookableSlots($bookable_id, $start_date, $end_date)->result;

        return new WP_REST_Response($myclub_bookable_slots, 200);
    }

    /**
     * Retrieves a specific bookable slot for a given bookable item.
     *
     * @param WP_REST_Request $request The REST API request object containing:
     *                                 - 'id': The ID of the bookable item.
     *                                 - 'slot_id': The ID of the specific bookable slot.
     *
     * @return WP_REST_Response A response object containing the bookable slot data and a status code of 200.
     * @since 1.0.0
     */
    public function returnBookableSlot( WP_REST_Request $request): WP_REST_Response
    {
        $bookable_id = sanitize_text_field( $request['id'] );
        $slot_id = sanitize_text_field( $request['slot_id'] );

        $rest_api = new RestApi();
        $myclub_bookable_slots = $rest_api->loadBookableSlot($bookable_id, $slot_id)->result;

        return new WP_REST_Response($myclub_bookable_slots, 200);
    }

    /**
     * Books a specified time slot for a bookable item based on the provided request data.
     *
     * @param WP_REST_Request $request The REST API request object containing:
     *                                 - 'id': The ID of the bookable item.
     *                                 - 'slot_id': The ID of the time slot to be booked.
     *                                 - 'email': The email address of the user booking the slot.
     *                                 - 'first_name': The first name of the user booking the slot (optional).
     *                                 - 'last_name': The last name of the user booking the slot (optional).
     *                                 - 'start_time': The start time of the slot.
     *                                 - 'end_time': The end time of the slot.
     *                                 - Nonce validation via 'X-WP-Nonce' header for security.
     *
     * @return WP_REST_Response A response object containing the booked session data and a status code of 200,
     *                          or a status code of 403 if nonce validation fails.
     * @since 1.0.0
     */
    public function bookSlot( WP_REST_Request $request): WP_REST_Response
    {
        if ( wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) === false ) {
            return new WP_REST_Response( [ 'message' => __( 'Invalid nonce.', 'myclub-booking' ) ], 403 );
        }

        $bookable_id = sanitize_text_field( $request['id'] );
        $slot_id = sanitize_text_field( $request['slot_id'] );
        $email = sanitize_email( $request['email'] );
        $first_name = sanitize_text_field( $request['first_name'] );
        $last_name = sanitize_text_field( $request['last_name'] );
        $start_time = sanitize_text_field( $request['start_time'] );
        $end_time = sanitize_text_field( $request['end_time'] );
        if (empty($first_name) || $first_name === 'null' || $first_name === 'undefined') {
            $first_name = null;
        }
        if (empty($last_name) || $last_name === 'null' || $last_name === 'undefined') {
            $last_name = null;
        }

        $rest_api = new RestApi();
        $myclub_booked_session = $rest_api->bookSlot($bookable_id, $slot_id, $start_time, $end_time, $email, $first_name, $last_name)->result;

        return new WP_REST_Response($myclub_booked_session, 200);
    }

    /**
     * Processes a bulk booking of multiple slots for a user.
     *
     * @param WP_REST_Request $request The REST API request object containing:
     *                                 - 'email': The email address of the user making the booking.
     *                                 - 'first_name': (Optional) The first name of the user.
     *                                 - 'last_name': (Optional) The last name of the user.
     *                                 - 'sessions': An array of session objects, each containing:
     *                                   - 'slot_id': The ID of the slot to be booked.
     *                                   - 'start_time': The start time of the slot.
     *                                   - 'end_time': The end time of the slot.
     *                                   - 'bookable_id': The ID of the related bookable item.
     *
     * @return WP_REST_Response A response object containing the result of the bulk booking operation and a status code of 200.
     * @since 1.0.0
     */
    public function bookSlotsBulk( WP_REST_Request $request): WP_REST_Response
    {
        if ( wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) === false ) {
            return new WP_REST_Response( [ 'message' => __( 'Invalid nonce.', 'myclub-booking' ) ], 403 );
        }

        $email = sanitize_email( $request['email'] );
        $first_name = sanitize_text_field( $request['first_name'] );
        $last_name = sanitize_text_field( $request['last_name'] );
        $sessions = array_map( function ( $session ) {
            return [
                'slot_id'     => sanitize_text_field( $session['slot_id'] ),
                'start_time'  => sanitize_text_field( $session['start_time'] ),
                'end_time'    => sanitize_text_field( $session['end_time'] ),
                'bookable_id' => sanitize_text_field( $session['bookable_id'] ),
            ];
        }, $request['sessions'] );
        if (empty($first_name) || $first_name === 'null' || $first_name === 'undefined') {
            $first_name = null;
        }
        if (empty($last_name) || $last_name === 'null' || $last_name === 'undefined') {
            $last_name = null;
        }

        $rest_api = new RestApi();
        $result = $rest_api->bookSlotsBulk($email, $sessions, $first_name, $last_name)->result;

        return new WP_REST_Response($result, 200);
    }

    /**
     * Retrieves configuration options for the booking calendar.
     *
     * @return WP_REST_Response A response object containing the booking calendar's title and height options, with a status code of 200.
     * @since 1.0.0
     */
    public function returnOptions(): WP_REST_Response
    {
        return new WP_REST_Response([
            'myclub_booking_calendar_title'  => esc_attr(get_option('myclub_booking_calendar_title')),
            'myclub_booking_calendar_height' => esc_attr(get_option('myclub_booking_calendar_height', '')),
        ], 200);
    }
}