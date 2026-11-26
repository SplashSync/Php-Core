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

namespace Splash\Local\AiTools;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Models\AbstractAiTool;

/**
 * Dummy raw Tool: one normalized item plus a raw record holding a secret
 */
class DummyRaw extends AbstractAiTool
{
    /**
     * @inheritDoc
     */
    protected static string $name = "Dummy raw";

    /**
     * @inheritDoc
     */
    protected static string $description = "Returns one fake record, normalized in data and whole in raw.";

    /**
     * @inheritDoc
     */
    protected static array $raw = array("enabled" => true, "maxBytes" => 512);

    /**
     * @inheritDoc
     */
    protected function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "name", "Name")->isRequired();
        $factory->create(SplFields::INT, "padding", "Size of an extra raw value, to overflow the limit");
    }

    /**
     * @inheritDoc
     */
    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "name", "Name")->isReadOnly();
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        return array(
            "data" => array(
                array("name" => $inputs["name"]),
                array("name" => "a second item a raw tool must never return"),
            ),
            "raw" => array(
                "name" => $inputs["name"],
                "nested" => array("api_token" => "secret-value", "label" => "visible"),
                "Password" => "secret-value",
                "padding" => str_repeat("x", is_numeric($inputs["padding"] ?? null) ? (int) $inputs["padding"] : 0),
            ),
        );
    }
}
