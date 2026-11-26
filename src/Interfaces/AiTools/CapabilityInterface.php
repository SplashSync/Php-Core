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

namespace Splash\Core\Interfaces\AiTools;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;

/**
 * A Capability: the standard definition of a Tool, shared by every server implementing it
 *
 * @phpstan-import-type AiToolKind from SplAiToolKinds
 */
interface CapabilityInterface
{
    /**
     * Stable Code of the Capability, i.e. Splash.Capabilities.Stock.Check
     */
    public static function getCode(): string;

    /**
     * Type of the Tools implementing this capability: the same name on every server,
     * whatever the server calls its own implementation.
     */
    public static function getType(): string;

    /**
     * Version of the contract: a removal or a type change bumps it
     */
    public static function getVersion(): int;

    /**
     * Kind of Tools implementing this capability
     *
     * @return AiToolKind
     */
    public static function getKind(): string;

    /**
     * Capability Name
     */
    public function getName(): string;

    /**
     * Capability Description, written for AI agents
     */
    public function getDescription(): string;

    /**
     * Max. number of items returned by a call
     */
    public function getMaxItems(): int;

    /**
     * Seconds a response may be kept in cache by the caller. Required for a resource.
     */
    public function getCacheTtl(): int;

    /**
     * Declare the Inputs of the capability
     */
    public function buildInputs(FieldsFactory $factory): void;

    /**
     * Declare the Outputs of the capability: fields of each returned item
     */
    public function buildOutputs(FieldsFactory $factory): void;
}
