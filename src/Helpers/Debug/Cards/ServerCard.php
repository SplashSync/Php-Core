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

use Splash\Core\Helpers\Debug\Html;
use Splash\Core\Helpers\Debug\Safe;
use Splash\Core\Helpers\System\ServerInfos;

/**
 * Server information, without file system paths
 */
class ServerCard extends AbstractCard
{
    /**
     * Server information shown, among ServerInfos::getInfos(): label => key
     */
    const INFOS = array(
        "Server type" => "ServerType",
        "PHP version" => "ServerVersion",
        "Protocol version" => "ProtocolVersion",
        "Host" => "ServerHost",
        "IP address" => "ServerIP",
        "Webservice path" => "ServerPath",
        "Current script" => "Self",
        "User agent" => "UserAgent",
    );

    /**
     * {@inheritDoc}
     */
    public function getTitle(): string
    {
        return "Server";
    }

    /**
     * {@inheritDoc}
     */
    protected function getBody(): string
    {
        $infos = Safe::toArray(function () {
            return ServerInfos::getInfos();
        }) ?? array();
        $rows = array();
        foreach (self::INFOS as $label => $key) {
            $rows[$label] = is_scalar($infos[$key] ?? null) ? (string) $infos[$key] : "";
        }

        return Html::table($rows);
    }
}
