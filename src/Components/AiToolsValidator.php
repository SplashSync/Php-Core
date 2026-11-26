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

use Exception;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Helpers\ListsHelper;

/**
 * Enforces the rules each kind of AI Tool has to follow
 */
class AiToolsValidator
{
    /**
     * Validate the definition of an AI Tool against the rules of its kind
     *
     * @param array<int, array<string, mixed>> $inputs Declared inputs
     *
     * @throws Exception
     */
    public static function validate(string $type, string $kind, array $inputs, int $maxItems, int $cacheTtl): void
    {
        if (!in_array($kind, SplAiToolKinds::ALL, true)) {
            throw new Exception(sprintf("Tool %s: unknown kind %s", $type, $kind));
        }
        if ($maxItems < 1) {
            throw new Exception(sprintf("Tool %s: a max. number of items is required", $type));
        }
        if (SplAiToolKinds::RESOURCE === $kind) {
            self::validateResource($type, $inputs, $cacheTtl);
        }
        if (SplAiToolKinds::RESOURCE_TEMPLATE === $kind) {
            self::validateResourceTemplate($type, $inputs);
        }
        if (in_array($kind, SplAiToolKinds::WRITING, true)) {
            self::validateWritingTool($type, $kind, $inputs);
        }
        if (in_array($kind, SplAiToolKinds::TARGETED, true)) {
            self::validateTargetedTool($type, $kind, $inputs);
        }
    }

    /**
     * A resource is reference data: no input, and a cache lifetime
     *
     * @param array<int, array<string, mixed>> $inputs Declared inputs
     *
     * @throws Exception
     */
    private static function validateResource(string $type, array $inputs, int $cacheTtl): void
    {
        if (!empty($inputs)) {
            throw new Exception(sprintf("Tool %s: a resource takes no input. Use a resource template.", $type));
        }
        if ($cacheTtl < 1) {
            throw new Exception(sprintf("Tool %s: a resource requires a cache lifetime", $type));
        }
    }

    /**
     * A resource template is addressed by its inputs: all required, all of a simple type
     *
     * @param array<int, array<string, mixed>> $inputs Declared inputs
     *
     * @throws Exception
     */
    private static function validateResourceTemplate(string $type, array $inputs): void
    {
        if (empty($inputs)) {
            throw new Exception(sprintf("Tool %s: a resource template requires inputs. Use a resource.", $type));
        }
        foreach ($inputs as $input) {
            if (empty($input["required"]) || !in_array($input["type"], SplAiToolKinds::TEMPLATE_INPUTS, true)) {
                throw new Exception(sprintf(
                    "Tool %s: input %s of a resource template must be required and of a simple type",
                    $type,
                    self::toString($input["id"] ?? null)
                ));
            }
        }
    }

    /**
     * A writing tool takes references & quantities, never copyable values
     *
     * @param array<int, array<string, mixed>> $inputs Declared inputs
     *
     * @throws Exception
     */
    private static function validateWritingTool(string $type, string $kind, array $inputs): void
    {
        foreach ($inputs as $input) {
            $fieldType = self::toString($input["type"] ?? null);
            $base = (string) (ListsHelper::fieldName($fieldType) ?: $fieldType);
            if (in_array($base, SplAiToolKinds::WRITING_FORBIDDEN_INPUTS, true)) {
                throw new Exception(sprintf(
                    "Tool %s: a %s tool cannot take a %s input (%s). References & quantities only.",
                    $type,
                    $kind,
                    $base,
                    self::toString($input["id"] ?? null)
                ));
            }
        }
    }

    /**
     * An update or a delete acts on one existing object: a required input designates it
     *
     * @param array<int, array<string, mixed>> $inputs Declared inputs
     *
     * @throws Exception
     */
    private static function validateTargetedTool(string $type, string $kind, array $inputs): void
    {
        foreach ($inputs as $input) {
            if (!empty($input["required"])) {
                return;
            }
        }

        throw new Exception(sprintf(
            "Tool %s: a %s tool requires a required input designating its target",
            $type,
            $kind
        ));
    }

    /**
     * Safe cast of a field property to string
     *
     * @param mixed $value
     */
    private static function toString($value): string
    {
        return is_scalar($value) ? (string) $value : "";
    }
}
