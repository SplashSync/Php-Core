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

namespace Splash\Core\Tests\T200Helpers;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use Splash\Core\Helpers\ShipmentContentsHelper as Contents;

/**
 * Helpers Test Suite - Shipment Contents Buffer
 */
class T207ShipmentContentsHelperTest extends TestCase
{
    /**
     * Reset the buffer before each test
     */
    protected function setUp(): void
    {
        Contents::reset();
    }
    /**
     * Test building contents line by line: merged by SKU, sorted, serials merged
     */
    public function testAddMergesAndSorts(): void
    {
        Assert::assertTrue(Contents::add("SKU-B", 2));
        Assert::assertTrue(Contents::add("SKU-A", 1, array("456")));
        Assert::assertTrue(Contents::add(" SKU-A ", 1.0, array(" 123", "456", "")));
        Assert::assertTrue(Contents::add("SKU-A", 8));
        Assert::assertTrue(Contents::add("SKU-C"));

        Assert::assertSame(
            '["SKU-A | Qty: 10 | SN: 123,456","SKU-B | Qty: 2","SKU-C | Qty: 1"]',
            Contents::toInline()
        );
        Assert::assertSame(array("SKU-A", "SKU-B", "SKU-C"), Contents::getSkus());
        Assert::assertSame(10.0, Contents::getQuantity("SKU-A"));
        Assert::assertSame(array("123", "456"), Contents::getSerials("SKU-A"));
        Assert::assertEmpty(Contents::getErrors());
    }

    /**
     * Test decimal quantities: kept as given, integers without decimals
     */
    public function testDecimalQuantities(): void
    {
        Contents::add("FABRIC", 1.5);
        Contents::add("RIBBON", 0.65);
        Contents::add("LACE", 1.02);
        Contents::add("THREAD", 0.1);
        Contents::add("THREAD", 0.2);
        Contents::add("BUTTON", 1.0);

        Assert::assertSame(
            '["BUTTON | Qty: 1","FABRIC | Qty: 1.5","LACE | Qty: 1.02","RIBBON | Qty: 0.65","THREAD | Qty: 0.3"]',
            Contents::toInline()
        );
        Assert::assertSame(0.3, Contents::getQuantity("THREAD"));
    }

    /**
     * Test serial numbers: one unit per serial number
     */
    public function testSerials(): void
    {
        //====================================================================//
        // One line per unit
        Contents::addSerials("SKU", array("SN1"));
        Contents::addSerials("SKU", array("SN2"));
        Assert::assertSame('["SKU | Qty: 2 | SN: SN1,SN2"]', Contents::toInline());
        //====================================================================//
        // Known serial numbers are not counted twice
        Assert::assertFalse(Contents::addSerials("SKU", array("SN1")));
        Assert::assertSame(2.0, Contents::getQuantity("SKU"));
        //====================================================================//
        // Serials added to counted units: one more unit each
        Contents::add("QTY", 5);
        Contents::addSerials("QTY", array("Y", "X", "X"));
        Assert::assertSame(7.0, Contents::getQuantity("QTY"));
        Assert::assertSame(array("X", "Y"), Contents::getSerials("QTY"));
        //====================================================================//
        // More serials than given quantity: quantity is raised
        Contents::add("RAISE", 1, array("A", "B", "C"));
        Assert::assertSame(3.0, Contents::getQuantity("RAISE"));
    }

    /**
     * Test invalid entries are skipped and reported
     */
    public function testInvalidEntries(): void
    {
        Assert::assertFalse(Contents::add("  ", 1));
        Assert::assertFalse(Contents::add("SKU", 0));
        Assert::assertFalse(Contents::add("SKU", -2));
        Assert::assertFalse(Contents::add("SKU", 0.0000001));
        Assert::assertFalse(Contents::addSerials(" ", array("A")));
        Assert::assertTrue(Contents::isEmpty());
        Assert::assertSame("[]", Contents::toInline());
        Assert::assertCount(5, Contents::getErrors());
        //====================================================================//
        // Reset clears errors
        Contents::reset();
        Assert::assertEmpty(Contents::getErrors());
    }

    /**
     * Test parcels are kept apart, with a default one
     */
    public function testParcels(): void
    {
        Contents::add("SKU-A");
        Contents::add("SKU-A", 2, null, "P1");
        Contents::add("SKU-B", 3, null, "P2");
        Assert::assertSame(
            array(Contents::DEFAULT_PARCEL, "P1", "P2"),
            Contents::getParcels()
        );
        Assert::assertSame('["SKU-A | Qty: 1"]', Contents::toInline());
        Assert::assertSame('["SKU-A | Qty: 2"]', Contents::toInline("P1"));
        Assert::assertSame('["SKU-B | Qty: 3"]', Contents::toInline("P2"));
        Assert::assertTrue(Contents::isEmpty("P3"));
    }

    /**
     * Test removing quantities, whole SKUs & serial numbers
     */
    public function testRemove(): void
    {
        Contents::add("SKU", 3, array("A", "B", "C"));
        Contents::add("OTHER", 2.5);
        //====================================================================//
        // Removing units drops last serials
        Assert::assertTrue(Contents::remove("SKU", 1));
        Assert::assertSame(2.0, Contents::getQuantity("SKU"));
        Assert::assertSame(array("A", "B"), Contents::getSerials("SKU"));
        Assert::assertFalse(Contents::remove("SKU", 0));
        //====================================================================//
        // Removing serials removes one unit each
        Assert::assertTrue(Contents::removeSerials("SKU", array("A")));
        Assert::assertSame(1.0, Contents::getQuantity("SKU"));
        Assert::assertFalse(Contents::removeSerials("SKU", array("Z")));
        //====================================================================//
        // Decimal removal
        Assert::assertTrue(Contents::remove("OTHER", 0.75));
        Assert::assertSame(1.75, Contents::getQuantity("OTHER"));
        //====================================================================//
        // Removing all units removes the SKU
        Assert::assertTrue(Contents::remove("SKU", 5));
        Assert::assertTrue(Contents::remove("OTHER"));
        Assert::assertFalse(Contents::remove("UNKNOWN"));
        Assert::assertTrue(Contents::isEmpty());
    }

    /**
     * Test rows import & export share the same shape
     */
    public function testRows(): void
    {
        Assert::assertTrue(Contents::importRows(array(
            array("sku" => "SKU-B", "qty" => 1.5),
            array("sku" => "SKU-A", "qty" => 2, "serials" => array("X")),
            array("sku" => "SKU-C", "qty" => 1, "serials" => null),
        )));
        $rows = Contents::toRows();
        Assert::assertSame(
            array(
                array("sku" => "SKU-A", "qty" => 2.0, "serials" => array("X")),
                array("sku" => "SKU-B", "qty" => 1.5, "serials" => array()),
                array("sku" => "SKU-C", "qty" => 1.0, "serials" => array()),
            ),
            $rows
        );
        //====================================================================//
        // Export then import gives the same contents
        $inline = Contents::toInline();
        Contents::reset();
        Assert::assertTrue(Contents::importRows($rows, "COPY"));
        Assert::assertSame($inline, Contents::toInline("COPY"));
        //====================================================================//
        // Invalid rows are skipped
        Assert::assertFalse(Contents::importRows(array(
            array("sku" => "", "qty" => 1),
            array("sku" => "SKU-D", "qty" => 1),
        ), "P"));
        Assert::assertSame(array("SKU-D"), Contents::getSkus("P"));
    }

    /**
     * Test importing inline contents, merged with the buffer
     */
    public function testImportInline(): void
    {
        Assert::assertTrue(Contents::importInline('["SKU-A|Qty:2|SN:1,2", "SKU-B | qty: 1.50 | Lot: L42"]'));
        Assert::assertTrue(Contents::importInline('["SKU-A | Qty: 1", "1234 | Qty: 1"]'));
        Assert::assertTrue(Contents::importInline('["SKU-C | SN: X,Y"]'));
        Assert::assertSame(
            '["1234 | Qty: 1","SKU-A | Qty: 3 | SN: 1,2","SKU-B | Qty: 1.5","SKU-C | Qty: 2 | SN: X,Y"]',
            Contents::toInline()
        );
        //====================================================================//
        // Invalid lines are skipped
        Assert::assertFalse(Contents::importInline('["| Qty: 2", "SKU-E | Qty: 0", "SKU-F | Qty: 1", 12]', "P"));
        Assert::assertSame('["SKU-F | Qty: 1"]', Contents::toInline("P"));
        Assert::assertCount(3, Contents::getErrors());
        Assert::assertFalse(Contents::importInline("not json", "P"));
        Assert::assertTrue(Contents::importInline("[]", "P"));
        Assert::assertTrue(Contents::importInline("", "P"));
    }

    /**
     * Test special characters are escaped and read back
     */
    public function testEscaping(): void
    {
        Contents::add("A|B\\C:D, E", 2, array("S,1", "S|2"));
        $inline = Contents::toInline();
        Assert::assertSame('["A\\\\|B\\\\\\\\C:D, E | Qty: 2 | SN: S\\\\,1,S\\\\|2"]', $inline);

        Contents::reset();
        Assert::assertTrue(Contents::importInline($inline));
        Assert::assertSame(array("A|B\\C:D, E"), Contents::getSkus());
        Assert::assertSame(array("S,1", "S|2"), Contents::getSerials("A|B\\C:D, E"));
        Assert::assertSame($inline, Contents::toInline());
        Assert::assertTrue(Contents::isValid($inline));
    }

    /**
     * Test stateless normalization does not touch the buffer
     */
    public function testNormalize(): void
    {
        Contents::add("KEEP");
        Assert::assertSame(
            '["A | Qty: 3 | SN: 1","B | Qty: 1.25"]',
            Contents::normalize('["B|Qty:1.250", "A | Qty: 1 | SN: 1", "A | Qty: 2.0"]')
        );
        Assert::assertSame("[]", Contents::normalize(null));
        Assert::assertSame("[]", Contents::normalize(""));
        Assert::assertSame(array("KEEP"), Contents::getSkus());
    }

    /**
     * Test strict validation of received contents
     */
    public function testValidate(): void
    {
        Assert::assertTrue(Contents::isValid(null));
        Assert::assertTrue(Contents::isValid("[]"));
        Assert::assertTrue(Contents::isValid('["A | Qty: 2 | SN: 1,2", "B|Qty:1.5"]'));
        //====================================================================//
        // Invalid contents
        Assert::assertFalse(Contents::isValid("not json"));
        Assert::assertFalse(Contents::isValid('{"A": "A | Qty: 1"}'));
        Assert::assertFalse(Contents::isValid('[12]'));
        Assert::assertFalse(Contents::isValid('["A"]'));
        Assert::assertFalse(Contents::isValid('["A | Qty: 1,5"]'));
        Assert::assertFalse(Contents::isValid('["A | Qty: -1"]'));
        Assert::assertFalse(Contents::isValid('["A | Qty: 0"]'));
        Assert::assertFalse(Contents::isValid('["A | SN: 1,2"]'));
        Assert::assertFalse(Contents::isValid('["A | Qty: 1 | SN: 1,2"]'));
        Assert::assertFalse(Contents::isValid('["| Qty: 1"]'));
        Assert::assertFalse(Contents::isValid('["A | Qty: 1", "A | Qty: 1"]'));
        Assert::assertCount(1, Contents::validate('["A | Qty: 1", "A | Qty: 1"]'));
        //====================================================================//
        // Validation does not touch the buffer
        Assert::assertTrue(Contents::isEmpty());
        Assert::assertEmpty(Contents::getErrors());
    }
}
