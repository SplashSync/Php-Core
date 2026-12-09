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

namespace Splash\Core\Helpers;

/**
 * Shipments (Parcels) Contents Buffer
 *
 * Builds the standard contents of shipments, whatever the way a platform
 * gives them: declare SKUs, quantities & serial numbers on the fly, then
 * read the normalized result. Contents are stored per parcel, then per SKU.
 *
 * Standard format is a Splash inline field: one string per SKU
 *      ["SKU-A | Qty: 10 | SN: 123,456,789", "SKU-B | Qty: 1.5"]
 * - first block is the SKU, then "Key: value" blocks separated by " | "
 * - "Qty" is required, a strictly positive decimal number: "1", "1.5", "0.65"
 * - "SN" is optional, comma separated serial numbers, count <= Qty
 * - "\", "|" (and "," in serial numbers) are escaped with a backslash
 * - one string per SKU, sorted by SKU: two contents compare as strings
 * - unknown keys are ignored when reading: the format may grow
 *
 * Typical use, for each document:
 *      ShipmentContentsHelper::reset();
 *      foreach ($lines as $line) {
 *          ShipmentContentsHelper::add($line->sku, $line->qty, $line->serials, $line->parcelId);
 *      }
 *      $inline = ShipmentContentsHelper::toInline($parcelId);
 *
 * @phpstan-type ContentsRow array{sku: string, qty: float, serials?: null|string[]}
 * @phpstan-type ContentsItem array{qty: float, serials: string[]}
 * @phpstan-type ContentsBuffer array<string, ContentsItem>
 *
 * @SuppressWarnings(TooManyPublicMethods)
 */
class ShipmentContentsHelper
{
    /**
     * Quantity Block Key
     */
    const QTY = "Qty";

    /**
     * Serial Numbers Block Key
     */
    const SN = "SN";

    /**
     * Row Key for SKU, in rows arrays
     */
    const ROW_SKU = "sku";

    /**
     * Row Key for Quantity, in rows arrays
     */
    const ROW_QTY = "qty";

    /**
     * Row Key for Serial Numbers, in rows arrays
     */
    const ROW_SERIALS = "serials";

    /**
     * Parcel used when none is given: single parcel documents
     */
    const DEFAULT_PARCEL = "default";

    /**
     * Max Decimals of Quantities
     */
    const PRECISION = 6;

    /**
     * Blocks Separator
     */
    const BLOCKS_SEPARATOR = "|";

    /**
     * Key / Value Separator
     */
    const KEY_SEPARATOR = ":";

    /**
     * Serial Numbers Separator
     */
    const SERIALS_SEPARATOR = ",";

    /**
     * Escape Character
     */
    const ESCAPE = "\\";

    /**
     * Buffered Contents: parcel => sku => [qty, serials]
     *
     * @var array<string, ContentsBuffer>
     */
    private static array $parcels = array();

    /**
     * Errors met since last reset: skipped lines or values
     *
     * @var string[]
     */
    private static array $errors = array();

    //====================================================================//
    // BUFFER MANAGEMENT
    //====================================================================//

    /**
     * Clear all buffered parcels & errors: call it before parsing a new document
     */
    public static function reset(): void
    {
        self::$parcels = array();
        self::$errors = array();
    }

    /**
     * Add a quantity of a SKU to a parcel, with optional serial numbers
     *
     * Quantities of a same SKU are summed, serial numbers merged. When more
     * serial numbers than units are given, the quantity is raised to match.
     *
     * @param string        $sku      Shipped Product SKU
     * @param float         $quantity Shipped Quantity, strictly positive
     * @param null|string[] $serials  Serial Numbers
     * @param null|string   $parcel   Parcel ID
     *
     * @return bool False if SKU or quantity is invalid
     */
    public static function add(string $sku, float $quantity = 1.0, ?array $serials = null, ?string $parcel = null): bool
    {
        $buffer = self::getBuffer($parcel);
        $result = self::addTo($buffer, $sku, $quantity, $serials ?? array(), self::$errors);
        self::$parcels[self::parcel($parcel)] = $buffer;

        return $result;
    }

    /**
     * Add units of a SKU to a parcel, identified by their serial numbers
     *
     * Each new serial number is one unit: quantity grows by one per serial
     * number not already in this parcel.
     *
     * @param string      $sku     Shipped Product SKU
     * @param string[]    $serials Serial Numbers
     * @param null|string $parcel  Parcel ID
     *
     * @return bool False if SKU is invalid or no new serial number was given
     */
    public static function addSerials(string $sku, array $serials, ?string $parcel = null): bool
    {
        $sku = trim($sku);
        $known = self::getSerials($sku, $parcel);
        $added = array_values(array_diff(self::toSerials($serials), $known));
        if (empty($added)) {
            return false;
        }

        return self::add($sku, (float) count($added), $added, $parcel);
    }

    /**
     * Remove a quantity of a SKU from a parcel, or the whole SKU
     *
     * When fewer units than serial numbers remain, last serial numbers are dropped.
     *
     * @param string      $sku      Shipped Product SKU
     * @param null|float  $quantity Quantity to remove, null for all
     * @param null|string $parcel   Parcel ID
     *
     * @return bool False if SKU is not in this parcel, or quantity is invalid
     */
    public static function remove(string $sku, ?float $quantity = null, ?string $parcel = null): bool
    {
        $sku = trim($sku);
        $current = self::getBuffer($parcel)[$sku] ?? null;
        if (null === $current) {
            return false;
        }
        if ((null !== $quantity) && !self::isValidQuantity($sku, $quantity, self::$errors)) {
            return false;
        }
        self::setItem($parcel, $sku, $current["qty"] - ($quantity ?? $current["qty"]), $current["serials"]);

        return true;
    }

    /**
     * Remove units of a SKU from a parcel, identified by their serial numbers
     *
     * Each removed serial number is one unit: quantity drops by one per serial
     * number found in this parcel.
     *
     * @param string      $sku     Shipped Product SKU
     * @param string[]    $serials Serial Numbers
     * @param null|string $parcel  Parcel ID
     *
     * @return bool False if none of these serial numbers is in this parcel
     */
    public static function removeSerials(string $sku, array $serials, ?string $parcel = null): bool
    {
        $sku = trim($sku);
        $current = self::getBuffer($parcel)[$sku] ?? null;
        if (null === $current) {
            return false;
        }
        $kept = array_values(array_diff($current["serials"], self::toSerials($serials)));
        $removed = count($current["serials"]) - count($kept);
        if (!$removed) {
            return false;
        }
        self::setItem($parcel, $sku, $current["qty"] - $removed, $kept);

        return true;
    }

    /**
     * Import inline contents into a parcel, merged with contents already buffered
     *
     * Invalid lines are skipped and reported in errors.
     *
     * @param string      $contents Inline Contents, as received from a server
     * @param null|string $parcel   Parcel ID
     *
     * @return bool False if some lines were skipped
     */
    public static function importInline(string $contents, ?string $parcel = null): bool
    {
        $errors = array();
        $buffer = self::getBuffer($parcel);
        self::parseInline($buffer, $contents, false, $errors);
        self::$parcels[self::parcel($parcel)] = $buffer;
        self::$errors = array_merge(self::$errors, $errors);

        return empty($errors);
    }

    /**
     * Import rows into a parcel, merged with contents already buffered
     *
     * Invalid rows are skipped and reported in errors.
     *
     * @param ContentsRow[] $rows   Contents Rows, as returned by toRows()
     * @param null|string   $parcel Parcel ID
     *
     * @return bool False if some rows were skipped
     */
    public static function importRows(array $rows, ?string $parcel = null): bool
    {
        $result = true;
        foreach ($rows as $row) {
            $result = self::add(
                $row[self::ROW_SKU],
                $row[self::ROW_QTY],
                $row[self::ROW_SERIALS] ?? null,
                $parcel
            ) && $result;
        }

        return $result;
    }

    //====================================================================//
    // BUFFER READING
    //====================================================================//

    /**
     * Get the normalized inline contents of a parcel
     *
     * @param null|string $parcel Parcel ID
     *
     * @return string
     */
    public static function toInline(?string $parcel = null): string
    {
        return self::encode(self::getBuffer($parcel));
    }

    /**
     * Get the contents of a parcel as rows, sorted by SKU
     *
     * Same shape as accepted by importRows().
     *
     * @param null|string $parcel Parcel ID
     *
     * @return array<int, array{sku: string, qty: float, serials: string[]}>
     */
    public static function toRows(?string $parcel = null): array
    {
        $rows = array();
        foreach (self::sorted(self::getBuffer($parcel)) as $sku => $item) {
            $rows[] = array(
                self::ROW_SKU => (string) $sku,
                self::ROW_QTY => $item["qty"],
                self::ROW_SERIALS => $item["serials"],
            );
        }

        return $rows;
    }

    /**
     * Get IDs of all buffered parcels
     *
     * @return string[]
     */
    public static function getParcels(): array
    {
        return array_map('strval', array_keys(self::$parcels));
    }

    /**
     * Get sorted SKUs of a parcel
     *
     * @param null|string $parcel Parcel ID
     *
     * @return string[]
     */
    public static function getSkus(?string $parcel = null): array
    {
        return array_map('strval', array_keys(self::sorted(self::getBuffer($parcel))));
    }

    /**
     * Get the quantity of a SKU in a parcel
     *
     * @param string      $sku    Shipped Product SKU
     * @param null|string $parcel Parcel ID
     *
     * @return float
     */
    public static function getQuantity(string $sku, ?string $parcel = null): float
    {
        return self::getBuffer($parcel)[trim($sku)]["qty"] ?? 0.0;
    }

    /**
     * Get the sorted serial numbers of a SKU in a parcel
     *
     * @param string      $sku    Shipped Product SKU
     * @param null|string $parcel Parcel ID
     *
     * @return string[]
     */
    public static function getSerials(string $sku, ?string $parcel = null): array
    {
        return self::getBuffer($parcel)[trim($sku)]["serials"] ?? array();
    }

    /**
     * Check if a parcel is empty
     *
     * @param null|string $parcel Parcel ID
     *
     * @return bool
     */
    public static function isEmpty(?string $parcel = null): bool
    {
        return empty(self::getBuffer($parcel));
    }

    /**
     * Get errors met since last reset
     *
     * @return string[]
     */
    public static function getErrors(): array
    {
        return self::$errors;
    }

    //====================================================================//
    // STATELESS TOOLS (BUFFER IS NOT USED)
    //====================================================================//

    /**
     * Normalize inline contents: merge, sort & re-encode, invalid lines are dropped
     *
     * @param null|string $contents Inline Contents, null for an empty parcel
     *
     * @return string
     */
    public static function normalize(?string $contents): string
    {
        $buffer = array();
        $errors = array();
        self::parseInline($buffer, $contents ?? "", false, $errors);

        return self::encode($buffer);
    }

    /**
     * Strictly validate inline contents, as received from a server
     *
     * @param null|string $contents Inline Contents, null for an empty parcel
     *
     * @return string[] Errors, empty if contents are valid
     */
    public static function validate(?string $contents): array
    {
        $buffer = array();
        $errors = array();
        self::parseInline($buffer, $contents ?? "", true, $errors);

        return $errors;
    }

    /**
     * Check if inline contents are strictly valid
     *
     * @param null|string $contents Inline Contents, null for an empty parcel
     *
     * @return bool
     */
    public static function isValid(?string $contents): bool
    {
        return empty(self::validate($contents));
    }

    //====================================================================//
    // PRIVATE METHODS
    //====================================================================//

    /**
     * Resolve Parcel ID
     */
    private static function parcel(?string $parcel): string
    {
        return (null === $parcel || "" === $parcel) ? self::DEFAULT_PARCEL : $parcel;
    }

    /**
     * Get buffered contents of a parcel
     *
     * @return ContentsBuffer
     */
    private static function getBuffer(?string $parcel): array
    {
        return self::$parcels[self::parcel($parcel)] ?? array();
    }

    /**
     * Add a quantity & serial numbers of a SKU to a buffer
     *
     * @param ContentsBuffer $buffer
     * @param string[]       $serials
     * @param string[]       $errors
     */
    private static function addTo(array &$buffer, string $sku, float $quantity, array $serials, array &$errors): bool
    {
        $sku = trim($sku);
        if (!self::isValidSku($sku, $errors) || !self::isValidQuantity($sku, $quantity, $errors)) {
            return false;
        }
        $current = $buffer[$sku] ?? array("qty" => 0.0, "serials" => array());
        $merged = self::toSerials(array_merge($current["serials"], $serials));
        $buffer[$sku] = array(
            "qty" => max(self::round($current["qty"] + $quantity), (float) count($merged)),
            "serials" => $merged,
        );

        return true;
    }

    /**
     * Update the quantity of a SKU in a parcel, removing it when empty
     *
     * @param string[] $serials
     */
    private static function setItem(?string $parcel, string $sku, float $quantity, array $serials): void
    {
        $quantity = self::round($quantity);
        if ($quantity <= 0) {
            unset(self::$parcels[self::parcel($parcel)][$sku]);

            return;
        }
        self::$parcels[self::parcel($parcel)][$sku] = array(
            "qty" => $quantity,
            "serials" => array_slice($serials, 0, (int) floor($quantity)),
        );
    }

    /**
     * Parse inline contents into a buffer
     *
     * @param ContentsBuffer $buffer
     * @param string[]       $errors
     */
    private static function parseInline(array &$buffer, string $contents, bool $strict, array &$errors): void
    {
        if ("" === trim($contents)) {
            return;
        }
        $lines = json_decode($contents, true);
        if (!is_array($lines) || ($strict && (array_values($lines) !== $lines))) {
            $errors[] = "Shipment contents are not a valid inline (JSON list) string";

            return;
        }
        foreach ($lines as $line) {
            $row = self::parseLine($line, $strict, $errors);
            if (null === $row) {
                continue;
            }
            if ($strict && isset($buffer[$row[self::ROW_SKU]])) {
                $errors[] = sprintf("Shipment contents: SKU %s is listed twice", $row[self::ROW_SKU]);
            }
            self::addTo($buffer, $row[self::ROW_SKU], $row[self::ROW_QTY], $row[self::ROW_SERIALS], $errors);
        }
    }

    /**
     * Parse an inline line: "SKU | Qty: 2 | SN: A,B"
     *
     * Lenient mode: missing quantity is the count of serial numbers.
     *
     * @param mixed    $line
     * @param string[] $errors
     *
     * @return null|array{sku: string, qty: float, serials: string[]}
     */
    private static function parseLine($line, bool $strict, array &$errors): ?array
    {
        if (!is_string($line)) {
            $errors[] = "Shipment contents: a line is not a string";

            return null;
        }
        $blocks = self::split($line, self::BLOCKS_SEPARATOR);
        $sku = self::unescape((string) array_shift($blocks));
        $values = self::parseBlocks($blocks);
        $serials = self::toSerials(array_map(
            function (string $serial): string {
                return self::unescape($serial);
            },
            self::split($values[self::SN] ?? "", self::SERIALS_SEPARATOR)
        ));
        $quantity = $values[self::QTY] ?? (($strict || empty($serials)) ? null : (string) count($serials));
        if (!self::isValidQuantityString($sku, $quantity, $errors)) {
            return null;
        }
        if ($strict && (count($serials) > (float) $quantity)) {
            $errors[] = sprintf("Shipment contents: %s has more serial numbers than units", $sku);
        }

        return array(self::ROW_SKU => $sku, self::ROW_QTY => (float) $quantity, self::ROW_SERIALS => $serials);
    }

    /**
     * Parse "Key: value" blocks: known keys only, values still escaped
     *
     * @param string[] $blocks
     *
     * @return array<string, string>
     */
    private static function parseBlocks(array $blocks): array
    {
        $values = array();
        foreach ($blocks as $block) {
            $position = strpos($block, self::KEY_SEPARATOR);
            if (false === $position) {
                continue;
            }
            $key = strtolower(trim(substr($block, 0, $position)));
            foreach (array(self::QTY, self::SN) as $known) {
                if (strtolower($known) === $key) {
                    $values[$known] = trim(substr($block, $position + 1));
                }
            }
        }

        return $values;
    }

    /**
     * Check a received quantity is a positive decimal number: "1", "1.5"
     *
     * @param string[] $errors
     */
    private static function isValidQuantityString(string $sku, ?string $quantity, array &$errors): bool
    {
        if ((null !== $quantity) && preg_match('/^[0-9]+(\.[0-9]+)?$/', $quantity)) {
            return true;
        }
        $errors[] = sprintf(
            "Shipment contents: %s quantity must be a positive number, got %s",
            $sku,
            $quantity ?? "nothing"
        );

        return false;
    }

    /**
     * Check a SKU is not empty
     *
     * @param string[] $errors
     */
    private static function isValidSku(string $sku, array &$errors): bool
    {
        if ("" === trim($sku)) {
            $errors[] = "Shipment contents: line without SKU skipped";

            return false;
        }

        return true;
    }

    /**
     * Check a quantity is strictly positive, once rounded
     *
     * @param string[] $errors
     */
    private static function isValidQuantity(string $sku, float $quantity, array &$errors): bool
    {
        if (self::round($quantity) > 0) {
            return true;
        }
        $errors[] = sprintf(
            "Shipment contents: %s quantity must be strictly positive, got %s",
            trim($sku),
            self::formatQuantity($quantity)
        );

        return false;
    }

    /**
     * Round a quantity to the max precision
     */
    private static function round(float $quantity): float
    {
        return round($quantity, self::PRECISION);
    }

    /**
     * Format a quantity: dot decimal separator, no trailing zeros ("1", "1.5", "0.65")
     */
    private static function formatQuantity(float $quantity): string
    {
        $formatted = sprintf("%.".self::PRECISION."F", self::round($quantity));

        return rtrim(rtrim($formatted, "0"), ".");
    }

    /**
     * Clean serial numbers: sorted list of unique, non-empty strings
     *
     * @param string[] $serials
     *
     * @return string[]
     */
    private static function toSerials(array $serials): array
    {
        $serials = array_filter(array_map('trim', $serials), function (string $serial): bool {
            return "" !== $serial;
        });
        $serials = array_values(array_unique($serials));
        sort($serials, SORT_STRING);

        return $serials;
    }

    /**
     * Sort contents by SKU
     *
     * @param ContentsBuffer $contents
     *
     * @return ContentsBuffer
     */
    private static function sorted(array $contents): array
    {
        ksort($contents, SORT_STRING);

        return $contents;
    }

    /**
     * Encode contents to a normalized inline string
     *
     * @param ContentsBuffer $contents
     */
    private static function encode(array $contents): string
    {
        $lines = array();
        foreach (self::sorted($contents) as $sku => $item) {
            $blocks = array(
                self::escape((string) $sku, false),
                self::QTY.self::KEY_SEPARATOR." ".self::formatQuantity($item["qty"]),
            );
            if (!empty($item["serials"])) {
                $blocks[] = self::SN.self::KEY_SEPARATOR." ".implode(
                    self::SERIALS_SEPARATOR,
                    array_map(function (string $serial): string {
                        return self::escape($serial, true);
                    }, $item["serials"])
                );
            }
            $lines[] = implode(" ".self::BLOCKS_SEPARATOR." ", $blocks);
        }

        return InlineHelper::fromArray($lines);
    }

    /**
     * Escape a value: backslash & blocks separator, and serials separator for lists
     */
    private static function escape(string $value, bool $inList): string
    {
        $specials = array(self::ESCAPE, self::BLOCKS_SEPARATOR);
        if ($inList) {
            $specials[] = self::SERIALS_SEPARATOR;
        }
        $escaped = "";
        foreach (str_split($value) as $char) {
            $escaped .= (in_array($char, $specials, true) ? self::ESCAPE : "").$char;
        }

        return $escaped;
    }

    /**
     * Remove escape characters from a value, and trim it
     */
    private static function unescape(string $value): string
    {
        return trim((string) preg_replace('/\\\\(.)/s', '$1', $value));
    }

    /**
     * Split a string on a separator, ignoring escaped separators
     *
     * Parts are returned still escaped, to be split again or unescaped.
     *
     * @return string[]
     */
    private static function split(string $value, string $separator): array
    {
        $parts = array();
        $current = "";
        $length = strlen($value);
        for ($index = 0; $index < $length; $index++) {
            $char = $value[$index];
            if ((self::ESCAPE === $char) && ($index + 1 < $length)) {
                $current .= $char.$value[++$index];
            } elseif ($separator === $char) {
                $parts[] = $current;
                $current = "";
            } else {
                $current .= $char;
            }
        }
        $parts[] = $current;

        return $parts;
    }
}
