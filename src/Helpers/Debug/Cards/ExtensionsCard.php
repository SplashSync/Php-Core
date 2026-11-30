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

use Splash\Core\Components\ExtensionsManager;
use Splash\Core\Helpers\Debug\Html;

/**
 * Local extensions, read from the Extensions Manager instead of its log lines
 */
class ExtensionsCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     */
    public function getTitle(): string
    {
        return "Extensions";
    }

    /**
     * {@inheritDoc}
     */
    protected function getBody(): string
    {
        return Html::table(array(
            "Extension files" => (string) count(ExtensionsManager::getAll()),
            "Custom objects" => self::listKeys(ExtensionsManager::getObjects()),
            "Objects extensions" => self::listKeys(ExtensionsManager::getObjectExtensions()),
            "Objects filters" => self::listKeys(ExtensionsManager::getObjectFilters()),
            "Configurators" => self::listKeys(ExtensionsManager::getConfigurators()),
        ));
    }

    /**
     * List the keys of a map, or a dash when empty
     *
     * @param array<string, mixed> $map
     */
    private static function listKeys(array $map): string
    {
        return empty($map) ? "-" : implode(", ", array_keys($map));
    }
}
