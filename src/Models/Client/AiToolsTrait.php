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

namespace Splash\Core\Models\Client;

use Exception;
use Splash\Core\Components\FilesLoader;
use Splash\Core\Dictionary\SplDefinition;
use Splash\Core\Interfaces\AiTools\AiToolInterface;
use Splash\Core\Interfaces\Local\AiToolsProviderInterface;

/**
 * Core Functions for Access to Splash Tools
 *
 * Tools come from the Local class when it implements AiToolsProviderInterface,
 * else from the classes found in the Tools folder of the local module.
 */
trait AiToolsTrait
{
    /**
     * Splash Tools Class Buffer, by tool type
     *
     * @var null|array<string, AiToolInterface>
     */
    protected ?array $localAiTools = null;

    /**
     * Get a Tool by Type
     *
     * @throws Exception
     */
    public static function aiTool(string $toolType): AiToolInterface
    {
        //====================================================================//
        // Check if Tools Manager is Override
        $local = self::local();
        if ($local instanceof AiToolsProviderInterface) {
            if (!in_array($toolType, $local->aiTools(), true)) {
                throw new Exception('You requested access to an Invalid Tool Type : '.$toolType);
            }

            return $local->aiTool($toolType);
        }
        //====================================================================//
        // Load from Local Tools Path
        $tools = self::localAiTools();
        if (!isset($tools[$toolType])) {
            throw new Exception('You requested access to an Invalid Tool Type : '.$toolType);
        }

        return $tools[$toolType];
    }

    /**
     * Get List of Available Tools Types
     *
     * @return string[]
     */
    public static function aiTools(): array
    {
        //====================================================================//
        // Check if Tools Manager has Overrides
        try {
            $local = self::local();
        } catch (Exception $exception) {
            return array();
        }
        if ($local instanceof AiToolsProviderInterface) {
            return $local->aiTools();
        }

        return array_keys(self::localAiTools());
    }

    /**
     * Load the Tools found in the Tools folder of the local module
     *
     * @return array<string, AiToolInterface>
     */
    private static function localAiTools(): array
    {
        if (isset(self::core()->localAiTools)) {
            return self::core()->localAiTools;
        }
        $tools = array();
        $files = FilesLoader::load(self::getLocalPath().'/AiTools', 'php', 0);
        foreach (array_keys($files) as $fileName) {
            //====================================================================//
            // Verify Class is a Valid, Enabled Tool
            $className = SplDefinition::AI_TOOLS_PREFIX.$fileName;
            if (!class_exists($className) || !is_subclass_of($className, AiToolInterface::class)) {
                continue;
            }
            if ($className::isDisabled()) {
                continue;
            }
            $tool = new $className();
            $tools[$tool->getType()] = $tool;
        }

        //====================================================================//
        // Files order depends on the filesystem: keep the list stable
        ksort($tools);

        return self::core()->localAiTools = $tools;
    }
}
