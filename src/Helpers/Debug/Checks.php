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
use Throwable;

/**
 * Module checks of the debug page: system, SOAP method, self-test, connection to Splash
 */
class Checks
{
    /**
     * Run the checks & render their results as badges
     */
    public static function render(): string
    {
        $badges = array();
        foreach (self::run() as $name => $result) {
            if (null === $result) {
                $badges[$name." ?"] = "secondary";

                continue;
            }
            $badges[$name.($result ? " OK" : " KO")] = $result ? "success" : "danger";
        }

        return Html::badges($badges);
    }

    /**
     * Run the module checks, each on its own: an exception fails the check, never the page
     *
     * @return array<string, null|bool> Check name => result, null when it could not run
     */
    private static function run(): array
    {
        $checks = array(
            "System" => function () {
                return Splash::validate()->isValidSystem();
            },
            "SOAP method" => function () {
                return Splash::validate()->isValidSOAPMethod();
            },
            "Self-test" => function () {
                return Splash::selfTest();
            },
            "Connect" => function () {
                return Splash::ws()->selfTest();
            },
        );
        $results = array();
        foreach ($checks as $name => $check) {
            try {
                $results[$name] = (bool) $check();
            } catch (Throwable $throwable) {
                Splash::log()->err(sprintf("%s check failed: %s", $name, $throwable->getMessage()));
                $results[$name] = null;
            }
        }

        return $results;
    }
}
