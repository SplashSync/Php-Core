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

namespace Splash\Tests\Managers;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Splash\Components\ExtensionsManager;

/**
 * Components Test Suite - Extensions Manager Class Files Detection
 */
class C90ExtensionsManagerTest extends TestCase
{
    /**
     * Classes Requested to the Spy Autoloader
     *
     * @var string[]
     */
    private $autoloaded = array();

    /**
     * Spy Autoloader, Registered for Each Test
     *
     * @var null|callable
     */
    private $autoloader;

    /**
     * Register a Spy Autoloader
     */
    protected function setUp(): void
    {
        $this->autoloaded = array();
        $this->autoloader = function (string $className): void {
            $this->autoloaded[] = $className;
        };
        spl_autoload_register($this->autoloader);
    }

    /**
     * Unregister the Spy Autoloader
     */
    protected function tearDown(): void
    {
        if ($this->autoloader) {
            spl_autoload_unregister($this->autoloader);
        }
    }

    /**
     * A Missing Class is Rejected without Calling Autoloaders
     */
    public function testMissingClassSkipsAutoload(): void
    {
        $className = "Splash\\Local\\Objects\\Filters\\NotAnExtension";

        $this->assertNull($this->isClassFile($className, __FILE__));
        $this->assertNotContains($className, $this->autoloaded);
    }

    /**
     * A Class Declared in the Given File is Detected
     */
    public function testClassDeclaredInFile(): void
    {
        $this->assertSame(self::class, $this->isClassFile(self::class, __FILE__));
    }

    /**
     * A Class Declared in Another File is Rejected
     */
    public function testClassDeclaredInOtherFile(): void
    {
        $this->assertNull($this->isClassFile(ExtensionsManager::class, __FILE__));
    }

    /**
     * Call Protected Extensions Manager Class File Detection
     */
    private function isClassFile(string $className, string $fullPath): ?string
    {
        $method = new ReflectionMethod(ExtensionsManager::class, "isClassFile");
        $method->setAccessible(true);
        $result = $method->invoke(null, $className, $fullPath);

        return is_string($result) ? $result : null;
    }
}
