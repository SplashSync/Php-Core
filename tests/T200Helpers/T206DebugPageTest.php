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

namespace Splash\Core\Tests\T200Helpers;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use Splash\Core\Client\Splash;
use Splash\Core\Helpers\Debug\DebugPage;

/**
 * Helpers Test Suite - Test of the Module Debug Page
 */
class T206DebugPageTest extends TestCase
{
    /**
     * Test the page structure: a full HTML page with every block
     */
    public function testPageStructure(): void
    {
        $html = DebugPage::render(false);

        Assert::assertStringStartsWith("<!DOCTYPE html>", $html);
        Assert::assertStringContainsString('data-bs-theme="dark"', $html);
        Assert::assertStringContainsString(DebugPage::STYLESHEET, $html);
        foreach (array("Server", "Module", "Features", "Extensions", "Logs") as $title) {
            Assert::assertStringContainsString('<div class="card-header fw-bold">'.$title.'</div>', $html);
        }
        Assert::assertStringEndsWith("</html>", $html);
    }

    /**
     * Test features are listed by name
     */
    public function testFeaturesNames(): void
    {
        $html = DebugPage::render(false);

        Assert::assertStringNotContainsString('<div class="card-header fw-bold">AI tools</div>', $html);
        Assert::assertStringContainsString('<th scope="row">Objects</th>', $html);
        foreach (Splash::aiTools() as $type) {
            $name = Splash::aiTool($type)->description()->getName();
            Assert::assertStringContainsString(htmlspecialchars($name, ENT_QUOTES), $html);
        }
    }

    /**
     * Test logs are shown by level, escaped, then cleaned
     */
    public function testLogsAreEscaped(): void
    {
        Splash::log()->cleanLog();
        Splash::log()->err("Error with <script>alert(1)</script> inside");
        Splash::log()->war("Plain warning");

        $html = DebugPage::render(false);

        Assert::assertStringNotContainsString("<script>", $html);
        Assert::assertStringContainsString("Error with alert(1) inside", $html);
        Assert::assertStringContainsString("Plain warning", $html);
        Assert::assertStringContainsString('<span class="badge bg-danger">Errors ', $html);
        Assert::assertStringContainsString('<span class="badge bg-warning">Warnings ', $html);
        //====================================================================//
        // Logs are consumed by the page
        Assert::assertEmpty(Splash::log()->getRawLog()["err"]);
    }

    /**
     * Test a failing block: left out of the page, its error in the logs
     */
    public function testFailingBlock(): void
    {
        Splash::log()->cleanLog();
        $block = new ReflectionMethod(DebugPage::class, "block");
        $block->setAccessible(true);

        $html = $block->invoke(null, "Broken", function () {
            throw new RuntimeException("Broken card");
        });

        Assert::assertSame("", $html);
        $errors = Splash::log()->getRawLog()["err"];
        Assert::assertIsArray($errors);
        Assert::assertStringContainsString("Broken block failed: Broken card", (string) end($errors));
        //====================================================================//
        // The page still renders, with the error in its logs
        Assert::assertStringContainsString("Broken block failed: Broken card", DebugPage::render(false));
    }

    /**
     * Test no key nor identifier of the module is ever shown
     */
    public function testNoSecrets(): void
    {
        $config = Splash::configuration();
        $html = DebugPage::render(false);

        foreach (array("WsIdentifier", "WsEncryptionKey") as $key) {
            $value = (string) ($config->{$key} ?? "");
            if (strlen($value) > 3) {
                Assert::assertStringNotContainsString($value, $html, $key." is shown on the debug page");
            }
        }
    }
}
