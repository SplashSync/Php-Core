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

namespace Splash\Core\Dictionary\AiTools;

/**
 * Error codes of an AI Tool response
 */
class SplAiToolErrors
{
    /**
     * The requested server does not exist
     */
    public const SERVER_NOT_FOUND = 'server_not_found';

    /**
     * The requested tool does not exist on this server
     */
    public const TOOL_NOT_FOUND = 'tool_not_found';

    /**
     * Inputs do not match the tool definition
     */
    public const INVALID_INPUTS = 'invalid_inputs';

    /**
     * The tool failed while executing
     */
    public const EXECUTION_FAILED = 'execution_failed';

    /**
     * The response received from the server is not readable
     */
    public const INVALID_RESPONSE = 'invalid_response';
}
