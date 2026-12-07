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

namespace Splash\Core\Components;

use Splash\Core\Client\Splash;
use Splash\Core\Models\Extensions;

/**
 * Manage Objects User Extensions
 */
class ExtensionsManager
{
    use Extensions\ConfiguratorsTrait;
    use Extensions\SplashObjectsTrait;
    use Extensions\ObjectExtensionsTrait;
    use Extensions\ObjectFiltersTrait;

    /**
     * List of all Extensions Files
     *
     * @var array<string, string>
     */
    private static array $extensions = array();

    /**
     * Self Tests of Splash Extensions Configuration
     *
     * @return bool
     */
    public static function selfTest(): bool
    {
        //====================================================================//
        // Check Extensions Files
        if (count(self::getAll())) {
            Splash::log()->war(sprintf(
                "%d Splash Extension Files Detected",
                count(self::getAll())
            ));
        }
        //====================================================================//
        // Check Custom Local Objects
        if (count(self::getObjects())) {
            Splash::log()->war(sprintf(
                "%d Custom Objects Detected: %s",
                count(self::getObjects()),
                implode(", ", array_keys(self::getObjects()))
            ));
        }
        //====================================================================//
        // Check Local Objects Extensions
        if (count(self::getObjectExtensions())) {
            Splash::log()->war(sprintf(
                "%d Objects Extensions Detected: %s",
                count(self::getObjectExtensions()),
                implode(", ", array_keys(self::getObjectExtensions()))
            ));
        }
        //====================================================================//
        // Check Local Objects Filters
        if (count(self::getObjectFilters())) {
            Splash::log()->war(sprintf(
                "%d Objects Filters Detected: %s",
                count(self::getObjectFilters()),
                implode(", ", array_keys(self::getObjectFilters()))
            ));
        }
        //====================================================================//
        // Check Local Configurators
        if (count(self::getConfigurators())) {
            Splash::log()->war(sprintf(
                "%d Local Configurators Detected: %s",
                count(self::getConfigurators()),
                implode(", ", array_keys(self::getConfigurators()))
            ));
        }

        return true;
    }

    /**
     * Get List of All Extensions Files
     *
     * @return array<string, string>
     */
    public static function getAll(): array
    {
        self::loadExtensionsByPath();

        return self::$extensions;
    }

    /**
     * Load All Local Extensions Files
     */
    protected static function loadExtensionsByPath(): void
    {
        static $loaded;
        //====================================================================//
        // Already Done
        if (isset($loaded)) {
            return;
        }
        $loaded = true;
        //====================================================================//
        // Walk on Paths
        foreach (self::getExtensionsFilenames() as $filename => $fullPath) {
            //====================================================================//
            // Register File
            self::$extensions[$filename] = $fullPath;
            //====================================================================//
            // Load PHP File
            require_once $fullPath;
            //====================================================================//
            // Load Custom Splash Object
            self::registerSplashObjectFile($filename, $fullPath);
            //====================================================================//
            // Load Splash Object Extension
            self::registerObjectExtensionFile($filename, $fullPath);
            //====================================================================//
            // Load Splash Object Filter
            self::registerObjectFilterFile($filename, $fullPath);
            //====================================================================//
            // Load Splash Configurators
            self::registerConfiguratorFile($filename, $fullPath);
        }
    }

    //====================================================================//
    //  PRIVATE - LOW LEVEL METHODS
    //====================================================================//

    /**
     * Check if File as an Object Filter
     *
     * @param string $className
     * @param string $fullPath
     *
     * @return null|class-string
     */
    protected static function isClassFile(string $className, string $fullPath): ?string
    {
        //====================================================================//
        // Check if Class Exists, without Autoload:
        // the file was already loaded, and third party autoloaders
        // may fail on missing classes (i.e. Restler on Dolibarr API)
        if (!class_exists($className, false)) {
            return null;
        }
        //====================================================================//
        // Check if Class is this File
        $classFile = (new \ReflectionClass($className))->getFileName();
        if (!$classFile) {
            return null;
        }

        return self::isSameFile($fullPath, $classFile) ? $className : null;
    }

    /**
     * Get List of Local Extensions Files
     *
     * @return array<string, string>
     */
    private static function getExtensionsFilenames(): array
    {
        $filenames = array();
        //====================================================================//
        // Get List of Extensions Paths
        $extDirs = Splash::configuration()->ExtensionsPath;
        if (empty($extDirs) || (!is_scalar($extDirs) && !is_array($extDirs))) {
            return $filenames;
        }
        //====================================================================//
        // Walk on Paths
        $extDirs = is_scalar($extDirs) ? array((string) $extDirs) : $extDirs;
        foreach ($extDirs as $extDir) {
            $filenames = array_merge($filenames, FilesLoader::load($extDir, 'php'));
        }

        return $filenames;
    }

    /**
     * Check if two Paths Point to the Same File
     *
     * Paths are resolved before comparison: the loader builds them from the
     * configured folder, while PHP returns resolved paths with the system
     * directory separator (backslashes on Windows).
     *
     * @param string $pathA
     * @param string $pathB
     *
     * @return bool
     */
    private static function isSameFile(string $pathA, string $pathB): bool
    {
        $realA = realpath($pathA) ?: $pathA;
        $realB = realpath($pathB) ?: $pathB;

        return str_replace('\\', '/', $realA) === str_replace('\\', '/', $realB);
    }
}
