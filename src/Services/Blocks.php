<?php

namespace MyClub\MyClubBooking\Services;

if (!defined('ABSPATH')) exit; // Exit if accessed directly

class Blocks extends Base
{
    const BLOCKS = [
        'calendar',
    ];

    private array $block_args = [];
    private array $handles = [];

    /**
     * Enqueues and sets up script translations for each handle in the handles array.
     *
     * Iterates through the list of script handles and assigns their translations
     * using the specified text domain and path to the language files.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueueScripts()
    {
        foreach ($this->handles as $handle) {
            wp_set_script_translations($handle, 'myclub-booking', $this->plugin_path . 'languages');
        }
    }

    /**
     * Renders the calendar block by enqueuing necessary scripts and including the associated PHP template.
     *
     * @param array $attributes An array of attributes passed to the block.
     * @param string $content Optional content passed to the block.
     * @return string The HTML output of the rendered calendar.
     * @since 1.0.0
     */
    public function renderCalendar( array $attributes, string $content = ''): string
    {
        wp_enqueue_script('fullcalendar-js');

        ob_start();
        require($this->plugin_path . 'blocks/build/calendar/render.php');
        return ob_get_clean();
    }

    /**
     * Registers custom functionality for the plugin, including block registration, script enqueuing, and block category addition.
     *
     * This method hooks into WordPress actions and filters to:
     * - Register custom blocks via the 'init' action.
     * - Enqueue JavaScript scripts for translations via the 'admin_enqueue_scripts' action.
     * - Add a custom block category to the block chooser via the 'block_categories_all' filter.
     *
     * @return void
     * @since 1.0.0
     */
    public function register()
    {
        // Register custom MyClub blocks
        add_action('init', [
            $this,
            'registerBlocks'
        ]);
        // Enqueue js scripts for translations
        add_action('admin_enqueue_scripts', [
            $this,
            'enqueueScripts'
        ]);
        // Add custom category to blocks chooser
        add_filter('block_categories_all', [
            $this,
            'registerMyclubCategory'
        ]);
    }


    /**
     * Registers the blocks used in the plugin along with their associated attributes,
     * callback methods, and required scripts.
     *
     * @return void
     * @since 1.0.0
     */
    public function registerBlocks()
    {
        $this->block_args = [
            'calendar' => [
                'description' => __('Display calendar for a selected bookable item', 'myclub-booking'),
                'render_callback' => [
                    $this,
                    'renderCalendar'
                ],
                'title' => __('MyClub Booking Calendar', 'myclub-booking')
            ],
        ];

        foreach (Blocks::BLOCKS as $block) {
            $this->registerBlock($block);
        }

        wp_register_script('fullcalendar-js', $this->plugin_url . 'resources/javascript/fullcalendar.6.1.20.min.js', [], '6.1.20', true);
    }

    /**
     * Adds a custom category to the provided array of Gutenberg block categories.
     *
     * @param array $categories The existing block categories.
     * @return array The modified array of block categories including the new MyClub category.
     * @since 1.0.0
     */
    public function registerMyclubCategory( array $categories): array
    {
        $categories[] = array(
            'slug' => 'myclub',
            'title' => 'MyClub'
        );

        return $categories;
    }

    /**
     * Registers a single block with its configuration and scripts.
     *
     * @param string $block The identifier of the block being registered.
     * @return void
     * @since 1.0.0
     */
    private function registerBlock( string $block)
    {
        $block_type = register_block_type($this->plugin_path . 'blocks/build/' . $block, $this->block_args[$block]);

        if (!$block_type) {
            error_log("Unable to register block $block");
        } else {
            array_push($this->handles, ...$block_type->view_script_handles, ...$block_type->editor_script_handles);
        }
    }
}