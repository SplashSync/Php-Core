<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\Core\Dictionary\Objects\Shipment;

/**
 * Shipments (Parcels) Normalized Status List
 *
 * Unlike Order status groups, Shipment flags are CUMULATIVE:
 * a delivered parcel is also shipped, and a shipped parcel is also ready.
 */
class Status
{
    /**
     * @var string Shipment is Created, Waiting
     */
    const PENDING = "ShipmentPending";

    /**
     * @var string Shipment is Being Prepared
     */
    const PROCESSING = "ShipmentProcessing";

    /**
     * @var string Shipment is Ready to Leave
     */
    const READY = "ShipmentReady";

    /**
     * @var string Shipment is Shipped, In Transit
     */
    const IN_TRANSIT = "ShipmentInTransit";

    /**
     * @var string Shipment is Waiting for Pickup (Relay Point, Store)
     */
    const PICKUP = "ShipmentPickupAvailable";

    /**
     * @var string Shipment is Delivered
     */
    const DELIVERED = "ShipmentDelivered";

    /**
     * @var string Shipment is Canceled
     */
    const CANCELED = "ShipmentCanceled";

    /**
     * @var string Shipment is Returned
     */
    const RETURNED = "ShipmentReturned";

    /**
     * @var string Shipment has a Delivery Issue
     */
    const PROBLEM = "ShipmentProblem";

    /**
     * @var string Shipment Status is Unknown
     */
    const UNKNOWN = "";

    /**
     * Get a List of All Possible Shipment Status Codes
     *
     * @return string[]
     */
    public static function getAll(): array
    {
        return array(
            self::PENDING,
            self::PROCESSING,
            self::READY,
            self::IN_TRANSIT,
            self::PICKUP,
            self::DELIVERED,
            self::CANCELED,
            self::RETURNED,
            self::PROBLEM,
        );
    }

    /**
     * Get All Shipment Status Choices, as Code => Label
     *
     * @return array<string, string>
     */
    public static function getAllChoices(): array
    {
        return array(
            self::PENDING => "Pending",
            self::PROCESSING => "Processing",
            self::READY => "Ready",
            self::IN_TRANSIT => "In Transit",
            self::PICKUP => "Pickup Available",
            self::DELIVERED => "Delivered",
            self::CANCELED => "Canceled",
            self::RETURNED => "Returned",
            self::PROBLEM => "In Error",
        );
    }

    /**
     * Check if a Code is a Known Shipment Status
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isValid(string $status): bool
    {
        return in_array($status, self::getAll(), true);
    }

    /**
     * Get a List of Ready Shipment Status Codes (Ready to leave, or further)
     *
     * @return string[]
     */
    public static function getReady(): array
    {
        return array(
            self::READY,
            self::IN_TRANSIT,
            self::PICKUP,
            self::DELIVERED,
        );
    }

    /**
     * Check if Shipment Status Code is Ready (Ready to leave, or further)
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isReady(string $status): bool
    {
        return in_array($status, self::getReady(), true);
    }

    /**
     * Get a List of Shipped Shipment Status Codes (Has left, or further)
     *
     * @return string[]
     */
    public static function getShipped(): array
    {
        return array(
            self::IN_TRANSIT,
            self::PICKUP,
            self::DELIVERED,
            self::RETURNED,
        );
    }

    /**
     * Check if Shipment Status Code is Shipped (Has left, or further)
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isShipped(string $status): bool
    {
        return in_array($status, self::getShipped(), true);
    }

    /**
     * Get a List of Delivered Shipment Status Codes
     *
     * @return string[]
     */
    public static function getDelivered(): array
    {
        return array(
            self::DELIVERED,
        );
    }

    /**
     * Check if Shipment Status Code is Delivered
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isDelivered(string $status): bool
    {
        return in_array($status, self::getDelivered(), true);
    }

    /**
     * Check if Shipment Status Code is Canceled
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isCanceled(string $status): bool
    {
        return self::CANCELED === $status;
    }

    /**
     * Check if Shipment Status Code is Returned
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isReturned(string $status): bool
    {
        return self::RETURNED === $status;
    }

    /**
     * Check if Shipment Status Code is a Delivery Problem
     *
     * @param string $status Shipment Status Code
     *
     * @return bool
     */
    public static function isProblem(string $status): bool
    {
        return self::PROBLEM === $status;
    }
}
