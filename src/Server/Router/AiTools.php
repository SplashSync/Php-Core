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

namespace Splash\Core\Server\Router;

use Splash\Core\Client\Splash;
use Splash\Core\Components\Router;
use Splash\Core\Dictionary\Methods\SplAiToolsMethods as Methods;
use Splash\Core\Interfaces\Server\RouterInterface;

/**
 * Server AI Tools Router: list, describe & execute the Tools of the server
 */
class AiTools implements RouterInterface
{
    /**
     * @inheritDoc
     */
    public static function action(array $task): ?array
    {
        Splash::log()->trace();
        Splash::log()->deb("AiTools => ".$task['name']);
        //====================================================================//
        // Initial Response
        $response = Router::getEmptyResponse($task);
        $toolType = (string) ($task['params']['type'] ?? "None");

        switch ($task['name']) {
            case Methods::LIST:
                $response['data'] = Splash::aiTools();
                $response['result'] = true;

                return $response;
            case Methods::DEFINITION:
                $response['data'] = Splash::aiTool($toolType)->description()->toArray();

                break;
            case Methods::EXECUTE:
                $inputs = is_array($task['params']['inputs'] ?? null)
                    ? $task['params']['inputs']
                    : array()
                ;
                //====================================================================//
                // A failed execution is still a response: it carries its error
                $response['data'] = Splash::aiTool($toolType)->execute($inputs)->toArray();

                break;
            default:
                Splash::log()->err(
                    "AiTools Router - Requested task was not found => ".$task['name']." (".$task['desc'].")"
                );

                break;
        }
        $response['result'] = !empty($response['data']);

        return $response;
    }
}
