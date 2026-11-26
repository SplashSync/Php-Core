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

use Exception;
use Splash\Core\Models\AiTools\AiToolDescription;
use Splash\Core\Models\AiTools\AiToolResponse;

/**
 * A Tool exposed by a Splash server: a definition, inputs, outputs, an execution
 */
interface AiToolInterface
{
    /**
     * Get the Tool Type: its unique name on the server, the one an AI agent calls
     */
    public function getType(): string;

    /**
     * Get the Tool Definition: type, kind, capability, inputs, outputs, limits, fingerprint
     *
     * @throws Exception When the definition breaks the rules of its kind
     */
    public function description(): AiToolDescription;

    /**
     * Execute the Tool: a response is always returned, success or not
     *
     * @param array<string, mixed> $inputs Tool Inputs, by input field id
     */
    public function execute(array $inputs = array()): AiToolResponse;

    /**
     * Is this Tool Disabled
     */
    public static function isDisabled(): bool;
}
