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

namespace Splash\Core\Interfaces\Local;

use Splash\Core\Interfaces\AiTools\AiToolInterface;

/**
 * Local Class provides the Tools of the server
 */
interface AiToolsProviderInterface
{
    /**
     * Get List of Available Tools Types
     *
     * @return string[]
     */
    public function aiTools(): array;

    /**
     * Get a Tool by Type
     */
    public function aiTool(string $toolType): AiToolInterface;
}
