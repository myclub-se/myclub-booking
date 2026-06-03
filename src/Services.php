<?php

namespace MyClub\MyClubBooking;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

use MyClub\MyClubBooking\Services\Admin;
use MyClub\MyClubBooking\Services\Api;
use MyClub\MyClubBooking\Services\Blocks;

class Services
{
    const SERVICES = [
        Admin::class,
        Api::class,
        Blocks::class,
    ];

    /**
     * Iterates through a collection of service classes defined in the SERVICES constant,
     * instantiates each class, and calls its `register` method if it exists.
     *
     * @return void
     * @since 1.0.0
     */
    public static function registerServices()
    {
        foreach ( self::SERVICES as $class ) {
            $service = new $class();
            if ( method_exists( $service, 'register' ) ) {
                $service->register();
            }
        }
    }
}