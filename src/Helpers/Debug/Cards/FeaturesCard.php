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
use Splash\Core\Helpers\Debug\Html;
use Splash\Core\Helpers\Debug\Safe;

/**
 * Features served by the module: counts & names
 *
 * Each feature is read on its own: a failing one shows "?" and its error goes to the logs.
 */
class FeaturesCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     */
    public function getTitle(): string
    {
        return "Features";
    }

    /**
     * {@inheritDoc}
     */
    protected function getBody(): string
    {
        $badges = array();
        $rows = array();
        foreach ($this->getFeatures() as $name => $names) {
            if (!is_array($names)) {
                $badges[$name." ?"] = "secondary";

                continue;
            }
            $badges[$name." ".count($names)] = count($names) ? "info" : "secondary";
            if (!empty($names)) {
                $rows[$name] = implode(", ", array_filter($names, 'is_scalar'));
            }
        }

        return Html::badges($badges).Html::table($rows);
    }

    /**
     * Names of each feature, null when it could not be read
     *
     * @return array<string, null|array<string, mixed>>
     */
    private function getFeatures(): array
    {
        return array(
            "Objects" => Safe::toArray(function () {
                return array_map(function ($type) {
                    return self::getNameOf(Splash::object($type), $type);
                }, Splash::objects());
            }),
            "Widgets" => Safe::toArray(function () {
                return array_map(function ($type) {
                    return self::getNameOf(Splash::widget($type), $type);
                }, Splash::widgets());
            }),
            "AI tools" => Safe::toArray(function () {
                return array_map(function ($type) {
                    return Splash::aiTool($type)->description()->getName();
                }, Splash::aiTools());
            }),
            "Scopes" => Safe::toArray(function () {
                return array_map(function ($scope) {
                    return $scope->getName();
                }, Splash::scopes());
            }),
        );
    }

    /**
     * Name of an object or widget, when its class gives one, its type otherwise
     */
    private static function getNameOf(object $item, string $type): string
    {
        $name = method_exists($item, "getName") ? $item->getName() : null;

        return (is_string($name) && !empty($name)) ? $name : $type;
    }
}
