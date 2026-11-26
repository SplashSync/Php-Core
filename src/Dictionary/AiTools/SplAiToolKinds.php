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

namespace Splash\Core\Dictionary\AiTools;

use Splash\Core\Dictionary\SplFields;

/**
 * Kinds of Tools a Splash server may expose, with the inputs each kind accepts
 *
 * @phpstan-type AiToolKind value-of<self::ALL>
 */
class SplAiToolKinds
{
    /**
     * Reads data of the node
     */
    public const READ = 'read';

    /**
     * Returns totals & counts
     */
    public const AGGREGATE = 'aggregate';

    /**
     * Triggers an operation carrying no data
     */
    public const ACTION = 'action';

    /**
     * Creates a business object as a draft, from references & quantities
     */
    public const CREATE = 'create';

    /**
     * Changes an existing business object, designated by its reference: a simple, bounded change
     */
    public const UPDATE = 'update';

    /**
     * Deletes an existing business object, designated by its reference
     */
    public const DELETE = 'delete';

    /**
     * Reference data of the node: no input, cacheable (languages, currencies, warehouses...)
     */
    public const RESOURCE = 'resource';

    /**
     * Content addressed by its inputs, as the variables of an url (a document page, a record sheet...)
     */
    public const RESOURCE_TEMPLATE = 'resource_template';

    /**
     * List of All Kinds
     */
    public const ALL = array(
        self::READ,
        self::AGGREGATE,
        self::ACTION,
        self::CREATE,
        self::UPDATE,
        self::DELETE,
        self::RESOURCE,
        self::RESOURCE_TEMPLATE,
    );

    /**
     * Kinds that are resources rather than calls
     */
    public const RESOURCES = array(
        self::RESOURCE,
        self::RESOURCE_TEMPLATE,
    );

    /**
     * Input field types a resource template accepts: they build its address
     */
    public const TEMPLATE_INPUTS = array(
        SplFields::VARCHAR,
        SplFields::INT,
        SplFields::BOOL,
        SplFields::DATE,
        SplFields::LANG,
        SplFields::COUNTRY,
        SplFields::CURRENCY,
    );

    /**
     * Kinds that change something on the node
     */
    public const WRITING = array(
        self::ACTION,
        self::CREATE,
        self::UPDATE,
        self::DELETE,
    );

    /**
     * Kinds that act on one existing object: a required input has to designate it
     */
    public const TARGETED = array(
        self::UPDATE,
        self::DELETE,
    );

    /**
     * Kinds whose effect cannot be undone
     */
    public const DESTRUCTIVE = array(
        self::DELETE,
    );

    /**
     * Input field types a writing tool may never declare: copyable values
     */
    public const WRITING_FORBIDDEN_INPUTS = array(
        SplFields::TEXT,
        SplFields::M_VARCHAR,
        SplFields::M_TEXT,
        SplFields::PRICE,
        SplFields::DOUBLE,
        SplFields::FILE,
        SplFields::IMG,
        SplFields::STREAM,
        SplFields::INLINE,
        SplFields::URL,
        SplFields::EMAIL,
        SplFields::PHONE,
    );
}
