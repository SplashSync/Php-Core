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

namespace Splash\Core\Tests\T100Core\T100Framework;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Models\AbstractCapability;

/**
 * Sample Capability for Tools tests
 */
class SampleCapability extends AbstractCapability
{
    /**
     * @inheritDoc
     */
    public static function getCode(): string
    {
        return "Splash.Capabilities.Sample.Check";
    }

    /**
     * @inheritDoc
     */
    public static function getVersion(): int
    {
        return 2;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return "Sample check";
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return "Returns a quantity by reference.";
    }

    /**
     * @inheritDoc
     */
    public function getMaxItems(): int
    {
        return 3;
    }

    /**
     * @inheritDoc
     */
    public function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "reference", "Reference")->isRequired();
    }

    /**
     * @inheritDoc
     */
    public function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "reference", "Reference")->isReadOnly();
        $factory->create(SplFields::INT, "quantity", "Quantity")->isReadOnly();
    }
}
