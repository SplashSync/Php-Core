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
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Models\AbstractAiTool;

/**
 * Dummy Resource: reference data, no input, cacheable
 */
class DummyLanguages extends AbstractAiTool
{
    /**
     * @inheritDoc
     */
    protected static string $name = "Dummy languages";

    /**
     * @inheritDoc
     */
    protected static string $description = "Languages available on the fake server.";

    /**
     * @inheritDoc
     */
    protected static string $kind = SplAiToolKinds::RESOURCE;

    /**
     * @inheritDoc
     */
    protected static int $cacheTtl = 3600;

    /**
     * @inheritDoc
     */
    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::LANG, "code", "Language code")->isReadOnly();
        $factory->create(SplFields::VARCHAR, "name", "Language name")->isReadOnly();
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        return array(
            array("code" => "en_US", "name" => "English"),
            array("code" => "fr_FR", "name" => "French"),
        );
    }
}
