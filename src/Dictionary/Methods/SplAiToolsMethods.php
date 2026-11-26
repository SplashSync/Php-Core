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

namespace Splash\Core\Dictionary\Methods;

/**
 * List of Available Webservice Client Methods for Tools Service
 */
class SplAiToolsMethods
{
    /**
     * Get List of Available Tools
     */
    public const LIST = 'AiToolsList';

    /**
     * Get Tool Definition
     */
    public const DEFINITION = 'Description';

    /**
     * Execute a Tool
     */
    public const EXECUTE = 'Execute';

    /**
     * List of All Available Methods
     */
    public const ALL = array(
        self::LIST,
        self::DEFINITION,
        self::EXECUTE,
    );
}
