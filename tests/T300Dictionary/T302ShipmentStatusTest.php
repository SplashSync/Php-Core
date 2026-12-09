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

namespace Splash\Core\Tests\T300Dictionary;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use Splash\Core\Dictionary\Objects\Shipment\Status;

/**
 * Dictionary Test Suite - Shipment Normalized Status & Cumulative Flags
 */
class T302ShipmentStatusTest extends TestCase
{
    /**
     * Test every status has a choice, and only known codes are valid
     */
    public function testChoices(): void
    {
        Assert::assertCount(9, Status::getAll());
        Assert::assertSame(Status::getAll(), array_keys(Status::getAllChoices()));
        foreach (Status::getAll() as $status) {
            Assert::assertTrue(Status::isValid($status));
        }
        Assert::assertFalse(Status::isValid(Status::UNKNOWN));
        Assert::assertFalse(Status::isValid("OrderDelivered"));
    }

    /**
     * Test flags of each status
     *
     * @dataProvider flagsProvider
     */
    public function testFlags(string $status, bool $ready, bool $shipped, bool $delivered): void
    {
        Assert::assertSame($ready, Status::isReady($status), "isReady ".$status);
        Assert::assertSame($shipped, Status::isShipped($status), "isShipped ".$status);
        Assert::assertSame($delivered, Status::isDelivered($status), "isDelivered ".$status);
        Assert::assertSame(Status::CANCELED === $status, Status::isCanceled($status));
        Assert::assertSame(Status::RETURNED === $status, Status::isReturned($status));
        Assert::assertSame(Status::PROBLEM === $status, Status::isProblem($status));
    }

    /**
     * Test flags are cumulative: delivered => shipped, shipped & not returned => ready
     */
    public function testFlagsAreCumulative(): void
    {
        foreach (Status::getDelivered() as $status) {
            Assert::assertTrue(Status::isShipped($status));
        }
        foreach (Status::getShipped() as $status) {
            Assert::assertSame(!Status::isReturned($status), Status::isReady($status));
        }
    }

    /**
     * Expected flags: status, isReady, isShipped, isDelivered
     *
     * @return array<string, array{string, bool, bool, bool}>
     */
    public function flagsProvider(): array
    {
        return array(
            "Pending" => array(Status::PENDING, false, false, false),
            "Processing" => array(Status::PROCESSING, false, false, false),
            "Ready" => array(Status::READY, true, false, false),
            "InTransit" => array(Status::IN_TRANSIT, true, true, false),
            "Pickup" => array(Status::PICKUP, true, true, false),
            "Delivered" => array(Status::DELIVERED, true, true, true),
            "Canceled" => array(Status::CANCELED, false, false, false),
            "Returned" => array(Status::RETURNED, false, true, false),
            "Problem" => array(Status::PROBLEM, false, false, false),
            "Unknown" => array(Status::UNKNOWN, false, false, false),
        );
    }
}
