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
 * Dummy Resource Template: a content addressed by its inputs
 */
class DummyPage extends AbstractAiTool
{
    /**
     * @inheritDoc
     */
    protected static string $name = "Dummy page";

    /**
     * @inheritDoc
     */
    protected static string $description = "A fake documentation page, by section and page number.";

    /**
     * @inheritDoc
     */
    protected static string $kind = SplAiToolKinds::RESOURCE_TEMPLATE;

    /**
     * @inheritDoc
     */
    protected function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "section", "Section")->isRequired();
        $factory->create(SplFields::INT, "page", "Page number")->isRequired();
    }

    /**
     * @inheritDoc
     */
    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "title", "Title")->isReadOnly();
        $factory->create(SplFields::TEXT, "contents", "Contents")->isReadOnly();
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $page = is_numeric($inputs["page"]) ? (int) $inputs["page"] : 0;
        $section = is_scalar($inputs["section"]) ? (string) $inputs["section"] : "";

        return array(array(
            "title" => sprintf("%s, page %d", $section, $page),
            "contents" => sprintf("Contents of page %d of section %s.", $page, $section),
        ));
    }
}
