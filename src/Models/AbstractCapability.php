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

namespace Splash\Core\Models;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Interfaces\AiTools\CapabilityInterface;

/**
 * Base Class for Capabilities: standard Tools contracts
 *
 * @phpstan-import-type AiToolKind from SplAiToolKinds
 */
abstract class AbstractCapability implements CapabilityInterface
{
    /**
     * @inheritDoc
     */
    public static function getVersion(): int
    {
        return 1;
    }

    /**
     * @inheritDoc
     */
    public static function getKind(): string
    {
        return SplAiToolKinds::READ;
    }

    /**
     * @inheritDoc
     */
    public function getMaxItems(): int
    {
        return 20;
    }

    /**
     * @inheritDoc
     */
    public function getCacheTtl(): int
    {
        return 0;
    }

    /**
     * @inheritDoc
     */
    public function buildInputs(FieldsFactory $factory): void
    {
    }

    /**
     * @inheritDoc
     */
    public function buildOutputs(FieldsFactory $factory): void
    {
    }
}
