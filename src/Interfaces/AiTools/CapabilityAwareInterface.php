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

namespace Splash\Core\Interfaces\AiTools;

/**
 * A Tool implementing a standard Capability: its whole definition comes from the Capability
 *
 * A Tool carrying this interface is a Capability of the server, any other Tool is specific to it.
 */
interface CapabilityAwareInterface extends AiToolInterface
{
    /**
     * Get the Capability implemented by this Tool
     *
     * @return class-string<CapabilityInterface>
     */
    public function getCapability(): string;
}
