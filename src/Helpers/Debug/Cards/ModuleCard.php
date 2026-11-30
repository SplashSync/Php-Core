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

namespace Splash\Core\Helpers\Debug\Cards;

use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplDefinition;
use Splash\Core\Helpers\Debug\Html;

/**
 * Module & Splash configuration, without keys nor identifiers
 */
class ModuleCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     */
    public function getTitle(): string
    {
        return "Module";
    }

    /**
     * {@inheritDoc}
     */
    protected function getBody(): string
    {
        $config = Splash::configuration();

        return Html::table(array(
            "Module" => Splash::getName(),
            "Description" => Splash::getDesc(),
            "Version" => Splash::getVersion(),
            "Splash server" => (string) ($config->WsHost ?? ""),
            "Webservice method" => (string) ($config->WsMethod ?? ""),
            "Protocol" => SplDefinition::PROTOCOL,
            "Debug mode" => Splash::isDebugMode() ? "Yes" : "No",
        ));
    }
}
