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
 * Dummy reading Tool: lists fake items, more than its limit, with an undeclared key
 */
class DummyList extends AbstractAiTool
{
    /**
     * @inheritDoc
     */
    protected static string $name = "Dummy list";

    /**
     * @inheritDoc
     */
    protected static string $description = "Lists fake items whose name starts with the given prefix.";

    /**
     * @inheritDoc
     */
    protected static int $maxItems = 5;

    /**
     * @inheritDoc
     */
    protected function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "prefix", "Prefix")->isRequired();
        $factory->create(SplFields::INT, "count", "Number of items to generate");
    }

    /**
     * @inheritDoc
     */
    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "name", "Name")->isReadOnly();
        $factory->create(SplFields::INT, "rank", "Rank")->isReadOnly();
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $items = array();
        $count = is_numeric($inputs["count"] ?? null) ? (int) $inputs["count"] : 8;
        for ($rank = 1; $rank <= $count; ++$rank) {
            $items[] = array(
                "name" => $inputs["prefix"]."-".$rank,
                "rank" => $rank,
                "secret" => "must-never-leave-the-server",
            );
        }

        return $items;
    }
}
