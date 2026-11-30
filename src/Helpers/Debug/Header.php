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

namespace Splash\Core\Helpers\Debug;

use Splash\Core\Client\Splash;
use Splash\Core\Helpers\System\ServerInfos;

/**
 * Top of the debug page: Splash icon, module name & version
 */
class Header
{
    /**
     * Splash icon, relative to the package root
     */
    const ICON_PATH = "/img/Splash-ico.png";

    /**
     * Top bar: icon, module name & version
     */
    public static function getNavbar(): string
    {
        $name = Safe::toString(function () {
            return Splash::getName();
        }, "Splash Module");
        $version = Safe::toString(function () {
            return Splash::getVersion();
        }, "");
        $icon = self::getIcon();

        return '<nav class="navbar border-bottom border-secondary bg-body-tertiary mb-3" data-bs-theme="dark">'
            .'<div class="container-fluid px-3">'
            .'<span class="navbar-brand d-flex align-items-center gap-2 text-white fw-semibold fs-4 mb-0">'
            .($icon ? '<img src="'.$icon.'" alt="Splash" width="36" height="36">' : '')
            .Html::escape($name)
            .'<span class="badge bg-secondary fs-6 fw-normal">'.Html::escape($version).'</span></span>'
            .'<span class="badge bg-info text-dark">Debug</span>'
            .'</div></nav>'
        ;
    }

    /**
     * Browser tab icon, empty when the icon is missing
     */
    public static function getFavicon(): string
    {
        $icon = self::getIcon();

        return $icon ? '<link rel="icon" type="image/png" href="'.$icon.'">' : '';
    }

    /**
     * Splash icon as a data URI, shipped with the package: no url to guess, null when missing
     */
    private static function getIcon(): ?string
    {
        $icon = Safe::value(function () {
            $path = ServerInfos::getModulePath().self::ICON_PATH;
            $content = is_file($path) ? file_get_contents($path) : false;

            return $content ? "data:image/png;base64,".base64_encode($content) : null;
        }, null);

        return is_string($icon) ? $icon : null;
    }
}
