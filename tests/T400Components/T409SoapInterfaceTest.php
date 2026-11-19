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

namespace Splash\Core\Tests\T400Components;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use SoapClient;
use Splash\Core\Components\SOAP\SOAPInterface;

/**
 * Test the SOAP client lifecycle of the SOAP communication interface.
 *
 * A process making sequential calls must share one client, so the HTTP
 * connection is kept alive between them, while any change of options
 * must produce a new client.
 */
class T409SoapInterfaceTest extends TestCase
{
    /**
     * Building the client again with the same options keeps the same client.
     */
    public function testClientIsReusedWithSameOptions(): void
    {
        $interface = new TestableSoapInterface();

        $client = $interface->buildClient("https://www.example.com/ws")->getClient();
        Assert::assertSame($client, $interface->buildClient("https://www.example.com/ws")->getClient());
        Assert::assertSame($client, $interface->buildClient("https://www.example.com/ws")->getClient());
    }

    /**
     * A new target or new credentials produce a new client.
     */
    public function testClientIsRebuiltWhenOptionsChange(): void
    {
        $interface = new TestableSoapInterface();

        $client = $interface->buildClient("https://www.example.com/ws")->getClient();
        $otherUrl = $interface->buildClient("https://www.example.org/ws")->getClient();
        Assert::assertNotSame($client, $otherUrl);

        $withAuth = $interface->buildClient("https://www.example.org/ws", "user", "secret")->getClient();
        Assert::assertNotSame($otherUrl, $withAuth);
        Assert::assertSame($withAuth, $interface->buildClient("https://www.example.org/ws", "user", "secret")->getClient());

        $otherPwd = $interface->buildClient("https://www.example.org/ws", "user", "other")->getClient();
        Assert::assertNotSame($withAuth, $otherPwd);

        Assert::assertNotSame($client, $interface->buildClient("https://www.example.com/ws")->getClient());
    }
}

/**
 * Expose the SOAP client for tests.
 */
class TestableSoapInterface extends SOAPInterface
{
    /**
     * Get the current SOAP client.
     */
    public function getClient(): SoapClient
    {
        return $this->client;
    }
}
