<?php

namespace MyClub\MyClubBooking\Services;

if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

use MyClub\MyClubBooking\Api\RestApi;

class Admin extends Base
{
    public function register()
    {
        add_action( 'admin_menu', [
            $this,
            'addAdminMenu'
        ] );
        add_action( 'admin_init', [
            $this,
            'addMyclubBookingSettings'
        ] );
        add_action( 'admin_enqueue_scripts', [
            $this,
            'enqueueAdminJS'
        ] );
        add_filter( "plugin_action_links_" . plugin_basename( $this->plugin_path . '/myclub-booking.php' ), [
            $this,
            'addPluginSettingsLink'
        ] );
    }

    /**
     * Adds an admin menu for the MyClub Booking plugin settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function addAdminMenu()
    {
        add_options_page(
            __( 'MyClub Booking plugin settings', 'myclub-booking' ),
            __( 'MyClub Booking', 'myclub-booking' ),
            'manage_options',
            'myclub-booking-settings',
            [
                $this,
                'adminSettings'
            ]
        );
    }

    /**
     * Registers and configures settings and fields for the MyClub Booking plugin.
     *
     * This method sets up the plugin's options by registering settings with specific
     * sanitization callbacks and default values. It also defines the settings
     * section and fields for the plugin's settings page.
     *
     * @return void
     * @since 1.0.0
     */
    public function addMyclubBookingSettings()
    {
        register_setting( 'myclub_booking_settings_tab1', 'myclub_booking_api_key', [
            'sanitize_callback' => [
                $this,
                'sanitizeApiKey'
            ],
            'default'           => NULL
        ] );

        register_setting( 'myclub_booking_settings_tab1', 'myclub_booking_calendar_title', [
            'sanitize_callback' => [
                $this,
                'sanitizeBookingCalendarTitle'
            ],
            'default'           => __( 'MyClub Booking Calendar title', 'myclub-booking' ),
        ]);

        register_setting( 'myclub_booking_settings_tab1', 'myclub_booking_calendar_height', [
            'sanitize_callback' => [
                $this,
                'sanitizeCalendarHeight'
            ],
            'default'           => '',
        ]);

        add_settings_section( 'myclub_booking_main', __( 'MyClub Booking Main Settings', 'myclub-booking' ), function () {
        }, 'myclub_booking_settings_tab1' );

        add_settings_field( 'myclub_booking_api_key', __( 'MyClub API Key', 'myclub-booking' ), [
            $this,
            'renderApiKey'
        ], 'myclub_booking_settings_tab1', 'myclub_booking_main', [ 'label_for' => 'myclub_booking_api_key' ] );
        add_settings_field( 'myclub_booking_calendar_title', __( 'Booking Calendar title', 'myclub-booking' ), [
            $this,
            'renderBookingCalendarTitle'
        ], 'myclub_booking_settings_tab1', 'myclub_booking_main', [ 'label_for' => 'myclub_booking_calendar_title' ] );

        add_settings_field( 'myclub_booking_calendar_height', __( 'Calendar height', 'myclub-booking' ), [
            $this,
            'renderCalendarHeight'
        ], 'myclub_booking_settings_tab1', 'myclub_booking_main', [
            'label_for' => 'myclub_booking_calendar_height',
            'help_text' => __( 'Set the calendar height. Leave empty to use the default aspect ratio (1.35). Valid values: a positive number (pixels), "auto", or a percentage like "100%".', 'myclub-booking' )
        ] );
    }

    /**
     * Adds a settings link to the plugin's action links on the plugins page.
     *
     * @param array $links An array of existing action links for the plugin.
     * @return array The modified array of action links with the settings link added.
     * @since 1.0.0
     */
    public function addPluginSettingsLink( array $links ): array
    {
        $settings_link = '<a href="options-general.php?page=myclub-booking-settings">' . __( 'Settings', 'myclub-booking' ) . '</a>';
        $links[] = $settings_link;
        return $links;
    }

    /**
     * Loads the admin settings page for the plugin.
     *
     * @return mixed Requires and outputs the admin settings template.
     * @since 1.0.0
     */
    public function adminSettings()
    {
        return require_once( "$this->plugin_path/templates/admin/admin_settings.php" );
    }

    /**
     * Enqueues JavaScript and CSS files for the MyClub Booking plugin settings page in the admin area.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueueAdminJS()
    {
        $current_page = get_current_screen();

        if ( $current_page->base === 'settings_page_myclub-booking-settings' ) {
            wp_register_script( 'myclub_booking_settings_js', $this->plugin_url . 'resources/javascript/myclub_booking_settings.js', [], MYCLUB_BOOKING_PLUGIN_VERSION, true );
            wp_register_style( 'myclub_booking_settings_css', $this->plugin_url . 'resources/css/myclub_booking_settings.css', [], MYCLUB_BOOKING_PLUGIN_VERSION );
            wp_set_script_translations( 'myclub_booking_settings_js', 'myclub-booking', $this->plugin_path . 'languages' );

            wp_enqueue_script( 'jquery-ui-sortable' );
            wp_enqueue_script( 'myclub_booking_settings_js' );
            wp_enqueue_style( 'myclub_booking_settings_css' );
        }
    }

    /**
     * Renders an input field for the API key in the settings page.
     *
     * @param array $args Arguments used for rendering the input field, including the label identifier.
     * @return void
     * @since 1.0.0
     */
    public function renderApiKey( array $args )
    {
        echo '<input type="text" id="' . esc_attr( $args[ 'label_for' ] ) . '" name="myclub_booking_api_key" value="' . esc_attr( get_option( 'myclub_booking_api_key' ) ) . '" />';
    }

    /**
     * Renders the HTML input field for the booking calendar title setting.
     *
     * @param array $args {
     *     An array of arguments for rendering the field.
     *
     * @type string $label_for The ID attribute for the input field.
     * }
     * @return void
     * @since 1.0.0
     */
    public function renderBookingCalendarTitle( array $args )
    {
        echo '<input type="text" id="' . esc_attr( $args[ 'label_for' ] ) . '" name="myclub_booking_calendar_title" value="' . esc_attr( get_option( 'myclub_booking_calendar_title' ) ) . '" />';
    }

    /**
     * Renders the HTML input field for the booking calendar height setting.
     *
     * @param array $args {
     *     An array of arguments for rendering the field.
     *
     * @type string $label_for The ID attribute for the input field.
     * @type string $help_text Optional. Additional description or help text displayed below the input field.
     * }
     * @return void
     * @since 1.1.0
     */
    public function renderCalendarHeight( array $args )
    {
        $height = get_option( 'myclub_booking_calendar_height', '' );
        echo '<input type="text" id="' . esc_attr( $args[ 'label_for' ] ) . '" name="myclub_booking_calendar_height" value="' . esc_attr( $height ) . '" placeholder="' . esc_attr__( 'e.g. auto, 100%, 600', 'myclub-booking' ) . '" />';
        if ( isset( $args[ 'help_text' ] ) ) {
            echo '<p class="description">' . wp_kses_post( $args[ 'help_text' ] ) . '</p>';
        }
    }

    /**
     * Sanitizes the calendar height input.
     *
     * @param string $input The raw input value for the calendar height.
     * @return string The sanitized calendar height value. Returns the input if it is empty, 'auto',
     *                a positive integer (pixels), or a percentage (e.g., '100%'). Returns an empty
     *                string if the input is invalid and adds an error to the settings errors list.
     * @since 1.1.0
     */
    public function sanitizeCalendarHeight( string $input ): string
    {
        $input = sanitize_text_field( wp_unslash( $input ) );

        if ( $input === '' || $input === 'auto' ) {
            return $input;
        }

        if ( ctype_digit( $input ) && (int) $input > 0 ) {
            return $input;
        }

        if ( preg_match( '/^\d+(\.\d+)?%$/', $input ) ) {
            return $input;
        }

        add_settings_error( 'myclub_booking_calendar_height', 'invalid-value', __( 'Invalid calendar height. Leave empty, or use a positive number (pixels), "auto", or a percentage like "100%".', 'myclub-booking' ) );
        return '';
    }

    /**
     * Sanitizes and validates the provided API key.
     *
     * @param string $input The API key input provided by the user.
     * @return string The sanitized and valid API key, or the previously saved key if validation fails.
     * @since 1.0.0
     */
    public function sanitizeApiKey( string $input ): string
    {
        $input = sanitize_text_field($input);

        $api = new RestApi($input);
        if ($api->loadBookables()->status !== 200) {
            add_settings_error('myclub_booking_api_key', 'invalid-api-key', __('Invalid API key entered', 'myclub-booking'));
            return get_option('myclub_booking_api_key');
        } else {
            return $input;
        }
    }

    /**
     * Sanitizes the input for the booking calendar title.
     *
     * @param string $input The raw input string to be sanitized.
     * @return string The sanitized version of the input string.
     * @since 1.0.0
     */
    public function sanitizeBookingCalendarTitle( string $input ): string
    {
        return sanitize_text_field($input);
    }
}