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

namespace Splash\Core\Dictionary\Fields;

/**
 * Dictionary of Field Options: Constraints on Test Data Generation & Comparison
 *
 * Set on a field with addOption(), or in a template with SplFieldProps::OPTIONS.
 * Used by the Validator: data generators follow them, read back comparison
 * honours UNORDERED_ITEMS.
 */
class SplFieldConstraints
{
    /**
     * Code of Field template to use for configuring this Field
     */
    public const TEMPLATE = "tmpl";

    /**
     * Alternate auto-mapping tags of the field, as an INLINE list of md5 tags.
     *
     * The field keeps its own tag, but also connects with fields carrying one
     * of these tags: used when a field moves to another microdata without
     * breaking existing connections.
     */
    public const ALT_TAGS = "altTags";

    /**
     * Apply a Min Length Constraint to Varchar Fields
     */
    public const LENGTH_MIN = "minLength";

    /**
     * Apply a Max Length Constraint to Varchar, Phone & Url Fields
     */
    public const LENGTH_MAX = "maxLength";

    /**
     * Apply a Lower Case Constraint to Varchar Field
     */
    public const CASE_LOWER = "isLowerCase";

    /**
     * Apply an Upper Case Constraint to Varchar Field
     */
    public const CASE_UPPER = "isUpperCase";

    /**
     * Apply an HTML Constraint to Varchar Field
     */
    public const HTML = "isHtml";

    /**
     * Sort Generated Values of Inline Fields, Ascending
     */
    public const SORT_ASC = "isOrdered";

    /**
     * Sort Generated Values of Inline Fields, Descending
     */
    public const SORT_DESC = "isOrderedReverse";

    /**
     * Apply a Unique Items Constraint to List Fields
     *
     * A value may appear only once in the list: the application merges or
     * refuses duplicates (e.g. the same component twice in a kit).
     * Generators must then never produce the same value twice.
     * List fields only. Read back is still compared in order: add
     * UNORDERED_ITEMS when the application does not keep the items order.
     */
    public const UNIQUE_ITEMS = "isUniqueItems";

    /**
     * Apply an Unordered Items Constraint to List Fields
     *
     * The application may read the list items back in any order (e.g. links
     * to categories stored without position). Set on any sub-field of a list,
     * it applies to the whole list: read back rows are paired with written
     * rows regardless of their order, and each pair must match on every
     * compared sub-field. Independent of UNIQUE_ITEMS: an unordered list
     * may hold duplicates, an unique items list may keep its order.
     */
    public const UNORDERED_ITEMS = "isUnorderedItems";

    /**
     * Constraints Allowed on List Fields Only
     */
    public const LIST_ONLY = array(
        self::UNIQUE_ITEMS,
        self::UNORDERED_ITEMS,
    );
}
