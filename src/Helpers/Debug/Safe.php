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
 * Fail-safe reads for the debug page: a failure is logged as a warning, a default value is returned
 */
class Safe
{
    /**
     * Run a reader, its result or the default value on failure
     *
     * @param callable $reader
     * @param mixed    $default
     *
     * @return mixed
     */
    public static function value(callable $reader, $default)
    {
        try {
            return $reader();
        } catch (Throwable $throwable) {
            Splash::log()->war("Debug page: ".$throwable->getMessage());

            return $default;
        }
    }

    /**
     * Run a reader expecting a text, the default value on failure
     */
    public static function toString(callable $reader, string $default): string
    {
        $result = self::value($reader, $default);

        return is_scalar($result) ? (string) $result : $default;
    }

    /**
     * Run a reader expecting an array, null on failure
     *
     * @return null|array<string, mixed>
     */
    public static function toArray(callable $reader): ?array
    {
        $result = self::value($reader, null);

        return is_array($result) ? $result : null;
    }
}
